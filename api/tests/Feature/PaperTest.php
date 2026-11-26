<?php

namespace Tests\Feature;

use App\Models\PaperSubmission;
use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use App\Notifications\PaperSubmitted;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;
use Illuminate\Routing\Middleware\ThrottleRequests;

class PaperTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $author;
    private User $other;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->sup = User::factory()->role('supervisor')->create();
        $this->author = User::factory()->role('student')->create();
        $this->other = User::factory()->role('student')->create();
        $room = $this->makeRoom($this->sup);
        $room->members()->attach([$this->author->id, $this->other->id]);
        $this->post = $this->makePost($room, $this->author);
    }

    private function send(User $user, array $data)
    {
        return $this->asUser($user)->post("/api/posts/{$this->post->id}/paper", $data);
    }

    private function drive(string $url = 'https://drive.google.com/file/d/abc123/view'): array
    {
        return ['method' => 'drive_link', 'drive_link' => $url];
    }

    public function test_an_attached_paper_is_emailed_and_never_stored(): void
    {
        Notification::fake();
        $filesBefore = count(Storage::disk('local')->allFiles());

        $this->send($this->author, ['method' => 'attachment', 'file' => UploadedFile::fake()->create('My Paper (final).pdf', 300, 'application/pdf')])
            ->assertCreated()->assertJsonPath('submission.delivery_status', 'sent');

        Notification::assertSentTo($this->sup, PaperSubmitted::class);
        $this->assertSame('my-paper-final.pdf', PaperSubmission::first()->file_name);
        $this->assertCount($filesBefore, Storage::disk('local')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['action' => 'paper.sent']);
    }

    public function test_zip_and_drive_link_are_accepted(): void
    {
        Notification::fake();

        $this->send($this->author, ['method' => 'zip', 'file' => UploadedFile::fake()->create('code.zip', 500, 'application/zip')])
            ->assertCreated();
        $this->send($this->author, $this->drive())->assertCreated()
            ->assertJsonPath('submission.drive_link', 'https://drive.google.com/file/d/abc123/view');

        $this->assertDatabaseCount('paper_submissions', 2);
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Notification::fake();

        $this->send($this->author, [])->assertJsonValidationErrors('method');
        $this->send($this->author, ['method' => 'attachment'])->assertJsonValidationErrors('file');
        $this->send($this->author, ['method' => 'attachment', 'file' => UploadedFile::fake()->create('x.exe', 10)])
            ->assertJsonValidationErrors('file');
        $this->send($this->author, ['method' => 'zip', 'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertJsonValidationErrors('file');
        $this->send($this->author, ['method' => 'attachment', 'file' => UploadedFile::fake()->create('big.pdf', 11000, 'application/pdf')])
            ->assertJsonValidationErrors('file');
        $this->send($this->author, $this->drive('http://drive.google.com/file/d/1'))->assertJsonValidationErrors('drive_link');
        $this->send($this->author, $this->drive('https://evil.com/drive.google.com/'))->assertJsonValidationErrors('drive_link');
        $this->send($this->author, $this->drive('https://drive.google.com.evil.com/file'))->assertJsonValidationErrors('drive_link');
        $this->send($this->author, $this->drive() + ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertJsonValidationErrors('file');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('paper_submissions', 0);
    }

    public function test_only_the_author_can_send_a_paper(): void
    {
        Notification::fake();
        $outsider = User::factory()->role('student')->create();

        $this->send($this->other, $this->drive())->assertForbidden();
        $this->send($outsider, $this->drive())->assertNotFound();
        $this->send($this->sup, $this->drive())->assertForbidden();

        $this->assertDatabaseCount('paper_submissions', 0);
    }

    public function test_a_mail_failure_is_logged_as_failed(): void
    {
        $this->mock(Dispatcher::class, fn ($mock) => $mock->shouldReceive('send')->andThrow(new \RuntimeException('smtp down')));

        $this->send($this->author, $this->drive())
            ->assertStatus(502)->assertJsonPath('submission.delivery_status', 'failed');

        $this->assertSame('failed', PaperSubmission::first()->delivery_status);
    }

    public function test_paper_emails_are_throttled(): void
    {
        Notification::fake();

        $this->send($this->author, $this->drive())->assertCreated();
        $this->send($this->author, $this->drive())->assertCreated();
        $this->send($this->author, $this->drive())->assertStatus(429);
    }

    public function test_paper_log_is_visible_to_the_author_and_supervisor_only(): void
    {
        Notification::fake();
        $this->send($this->author, $this->drive())->assertCreated();
        $url = "/api/posts/{$this->post->id}/paper-submissions";

        $this->asUser($this->author)->getJson($url)->assertOk()->assertJsonCount(1, 'submissions');
        $this->asUser($this->sup)->getJson($url)->assertOk()->assertJsonCount(1, 'submissions');
        $this->asUser($this->other)->getJson($url)->assertForbidden();
    }
}