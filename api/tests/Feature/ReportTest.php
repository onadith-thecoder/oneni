<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private const REASON = 'This content is rude and unkind to a classmate.';

    private User $sup;
    private User $author;
    private User $reporter;
    private User $outsider;
    private User $expert;
    private User $admin;
    private Room $room;
    private Post $post;
    private Comment $roomComment;
    private Comment $publicComment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->sup = User::factory()->role('supervisor')->create();
        $this->author = User::factory()->role('student')->create();
        $this->reporter = User::factory()->role('student')->create();
        $this->outsider = User::factory()->role('student')->create();
        $this->expert = User::factory()->role('industry_expert')->create();
        $this->admin = User::factory()->role('admin')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->members()->attach([$this->author->id, $this->reporter->id]);
        $this->post = $this->makePost($this->room, $this->author);
        $this->makeRepost($this->post, $this->sup);
        $this->roomComment = $this->comment('room', $this->author);
        $this->publicComment = $this->comment('public', $this->expert);
    }

    private function comment(string $visibility, User $by): Comment
    {
        return Comment::forceCreate(['post_id' => $this->post->id, 'user_id' => $by->id, 'body' => 'A comment', 'visibility' => $visibility]);
    }

    private function report(string $type, int $id, ?User $by = null)
    {
        return $this->asUser($by ?? $this->reporter)->postJson('/api/reports', [
            'target_type' => $type, 'target_id' => $id, 'reason' => self::REASON,
        ]);
    }

    public function test_members_report_a_room_post_and_comment(): void
    {
        $this->report('post', $this->post->id)->assertCreated();
        $this->report('comment', $this->roomComment->id)->assertCreated();

        $this->assertDatabaseCount('reports', 2);
        $this->assertDatabaseHas('reports', ['reporter_id' => $this->reporter->id, 'target_type' => 'comment', 'status' => 'open']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.created']);
    }

    public function test_experts_report_public_content(): void
    {
        $this->report('comment', $this->publicComment->id, $this->expert)->assertCreated();
        $this->report('post', $this->post->id, $this->expert)->assertCreated(); // it is on the dashboard
    }

        public function test_you_cannot_report_what_you_cannot_see(): void
    {
        $private = $this->makePost($this->room, $this->author, 'Not reposted');

        $this->report('post', $private->id, $this->outsider)->assertNotFound();          // not reposted, so an outsider cannot see it
        $this->report('comment', $this->roomComment->id, $this->outsider)->assertNotFound();
        $this->report('post', $private->id, $this->expert)->assertNotFound();
        $this->report('comment', $this->roomComment->id, $this->expert)->assertNotFound(); // a room comment on a reposted post
        $this->report('post', 999999)->assertNotFound();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_report_validation_and_duplicates(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->asUser($this->reporter);

        $this->postJson('/api/reports', [])->assertJsonValidationErrors(['target_type', 'target_id', 'reason']);
        $this->postJson('/api/reports', ['target_type' => 'user', 'target_id' => 1, 'reason' => self::REASON])->assertJsonValidationErrors('target_type');
        $this->postJson('/api/reports', ['target_type' => 'post', 'target_id' => $this->post->id, 'reason' => 'too short'])->assertJsonValidationErrors('reason');
        $this->postJson('/api/reports', ['target_type' => 'post', 'target_id' => $this->post->id, 'reason' => '<script>alert(1)</script>'])->assertJsonValidationErrors('reason');

        $this->report('post', $this->post->id)->assertCreated();
        $this->report('post', $this->post->id)->assertUnprocessable(); // one report per person per item

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_reports_are_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->report('comment', $this->comment('room', $this->author)->id)->assertCreated();
        }

        $this->report('comment', $this->comment('room', $this->author)->id)->assertStatus(429);
    }

    public function test_admin_reads_the_queue_and_dismisses(): void
    {
        $this->report('post', $this->post->id)->assertCreated();
        $id = Report::first()->id;

        $this->asUser($this->reporter)->getJson('/api/admin/reports')->assertForbidden();

        $this->asUser($this->admin)->getJson('/api/admin/reports')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reporter', $this->reporter->display_name)
            ->assertJsonPath('data.0.target.title', 'My Study');

        $this->asUser($this->admin)->postJson("/api/admin/reports/$id/dismiss")->assertOk();
        $this->assertSame('dismissed', Report::first()->status);
        $this->assertSame($this->admin->id, Report::first()->handled_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.dismissed']);

        $this->asUser($this->admin)->postJson("/api/admin/reports/$id/dismiss")->assertUnprocessable(); // already handled
        $this->asUser($this->admin)->getJson('/api/admin/reports')->assertJsonCount(0, 'data');
        $this->asUser($this->admin)->getJson('/api/admin/reports?status=dismissed')->assertJsonCount(1, 'data');
    }

    public function test_resolving_can_remove_the_content(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $keep = $this->comment('room', $this->author);
        $drop = $this->comment('room', $this->author);
        $this->report('comment', $keep->id)->assertCreated();
        $this->report('comment', $drop->id)->assertCreated();
        $this->report('post', $this->post->id)->assertCreated();
        [$r1, $r2, $r3] = Report::orderBy('id')->pluck('id')->all();

        $this->asUser($this->admin);
        $this->postJson("/api/admin/reports/$r1/resolve")->assertOk();                               // handled, nothing removed
        $this->assertDatabaseHas('comments', ['id' => $keep->id]);
        $this->postJson("/api/admin/reports/$r1/resolve")->assertUnprocessable();                    // only once

        $this->postJson("/api/admin/reports/$r2/resolve", ['remove_content' => true])->assertOk();
        $this->assertDatabaseMissing('comments', ['id' => $drop->id]);

        $this->postJson("/api/admin/reports/$r3/resolve", ['remove_content' => true])->assertOk();
        $this->assertSame('removed', $this->post->fresh()->status);
        $this->assertSame('resolved', Report::find($r3)->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.resolved']);
    }

    public function test_a_report_survives_when_its_target_is_gone(): void
    {
        $this->report('comment', $this->roomComment->id)->assertCreated();
        $this->roomComment->delete();

        $this->asUser($this->admin)->getJson('/api/admin/reports')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.target', null);
    }
}