<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerificationVideo;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class VerificationVideoTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $pending;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        config(['verification.video_required' => true]); // off in phpunit.xml, on here
        $this->pending = User::factory()->role('student')->status('pending')->create(['email_verified_at' => now()]);
        $this->admin = User::factory()->role('admin')->create();
        $this->fakeChecker();
    }

    private function fakeChecker(bool $passed = true): void
    {
        Process::fake(['*' => Process::result(output: json_encode([
            'passed' => $passed, 'duration_s' => 9.5, 'frames_sampled' => 38, 'face_ratio' => 0.95,
            'crowd_ratio' => 0.0, 'motion' => 6.2, 'reasons' => $passed ? [] : ['There is almost no movement (a still picture?).'],
        ]))]);
    }

    private function video(string $name = 'me.mp4', int $kb = 2000, string $mime = 'video/mp4'): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, $mime);
    }

    private function challenge(?User $user = null): array
    {
        return $this->asUser($user ?? $this->pending)->postJson('/api/verification-video/challenge')
            ->assertCreated()->json('video.challenge');
    }

    private function upload(?User $user = null, ?UploadedFile $file = null, array $extra = ['consent' => '1'])
    {
        return $this->asUser($user ?? $this->pending)->post(
            '/api/verification-video',
            array_merge(['video' => $file ?? $this->video()], $extra),
            ['Accept' => 'application/json']
        );
    }

    public function test_pending_user_gets_a_random_code(): void
    {
        $challenge = $this->challenge();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $challenge['code']);
        $this->assertSame('My ONENI code is '.$challenge['code'], $challenge['phrase']);

        $this->asUser($this->pending)->getJson('/api/verification-video')
            ->assertOk()->assertJsonPath('video.challenge.code', $challenge['code']);
    }

    public function test_only_pending_or_rejected_users_with_verified_email_can_ask(): void
    {
        $approved = User::factory()->role('student')->create();
        $unverified = User::factory()->role('student')->status('pending')->create(['email_verified_at' => null]);

        $this->postJson('/api/verification-video/challenge')->assertUnauthorized();
        $this->asUser($approved)->postJson('/api/verification-video/challenge')->assertForbidden();
        $this->asUser($unverified)->postJson('/api/verification-video/challenge')->assertForbidden();
        $this->asUser($this->admin)->postJson('/api/verification-video/challenge')->assertForbidden();

        $this->assertDatabaseCount('verification_videos', 0);
    }

    public function test_upload_is_stored_privately_and_checked(): void
    {
        $this->challenge();

        $this->upload()->assertCreated()
            ->assertJsonPath('video.status', 'submitted')
            ->assertJsonMissingPath('video.auto_check')   // the user never sees the check details
            ->assertJsonMissingPath('video.path');

        $row = VerificationVideo::first();
        Storage::disk('local')->assertExists($row->path);
        $this->assertStringStartsWith('verification-videos/', $row->path);
        $this->assertStringNotContainsString('me', basename($row->path)); // random name, not the client's
        $this->assertSame('passed', $row->auto_status);
        $this->assertNotNull($row->consent_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'video.submitted']);
    }

    public function test_a_failing_or_missing_checker_never_blocks_the_upload(): void
    {
        $this->fakeChecker(false);
        $this->challenge();
        $this->upload()->assertCreated();
        $this->assertSame('flagged', VerificationVideo::first()->auto_status);

        Process::fake(['*' => Process::result(output: '', errorOutput: 'boom', exitCode: 1)]);
        $this->challenge();
        $this->upload()->assertCreated();
        $this->assertSame('not_run', VerificationVideo::first()->auto_status);
    }

    public function test_upload_validation(): void
    {
        $this->challenge();

        $this->upload(null, null, [])->assertJsonValidationErrors('consent');
        $this->upload(null, $this->video('x.pdf', 100, 'application/pdf'))->assertJsonValidationErrors('video');
        $this->upload(null, $this->video('big.mp4', 26000))->assertJsonValidationErrors('video');

        $this->assertSame('challenged', VerificationVideo::first()->status); // the code is still usable
    }

    public function test_a_code_is_needed_and_expires(): void
    {
        $this->upload()->assertUnprocessable(); // no code asked yet

        $this->challenge();
        $this->travel(16)->minutes();
        $this->upload()->assertUnprocessable();
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $this->challenge();
        $this->upload()->assertCreated();

        $this->upload()->assertUnprocessable();
    }

    public function test_asking_for_a_new_code_deletes_the_old_video(): void
    {
        $this->challenge();
        $this->upload()->assertCreated();
        $old = VerificationVideo::first()->path;

        $this->challenge();

        Storage::disk('local')->assertMissing($old);
        $this->assertSame('challenged', VerificationVideo::first()->status);
    }

    public function test_challenges_are_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->asUser($this->pending)->postJson('/api/verification-video/challenge')->assertCreated();
        }

        $this->asUser($this->pending)->postJson('/api/verification-video/challenge')->assertStatus(429);
    }

    public function test_admin_watches_through_a_signed_link_and_it_is_audited(): void
    {
        $this->challenge();
        $this->upload()->assertCreated();
        $url = "/api/admin/users/{$this->pending->id}/video";

        $res = $this->asUser($this->admin)->getJson($url)->assertOk()
            ->assertJsonPath('video.auto_status', 'passed')
            ->assertJsonPath('video.auto_check.passed', true);
        $this->assertDatabaseHas('audit_logs', ['action' => 'video.viewed']);

        $this->getJson($res->json('video.file_url'))->assertOk();                          // valid link
        $id = VerificationVideo::first()->id;
        $this->getJson("/api/admin/videos/{$id}/file")->assertForbidden();                 // no signature

        $this->asUser($this->pending)->getJson($url)->assertForbidden();                   // not an admin
        $other = User::factory()->role('student')->status('pending')->create();
        $this->asUser($this->admin)->getJson("/api/admin/users/{$other->id}/video")->assertNotFound();
    }

    public function test_approval_needs_a_submitted_video(): void
    {
        $url = "/api/admin/users/{$this->pending->id}/approve";
        $message = 'verification video';

        $this->asUser($this->admin)->postJson($url)->assertUnprocessable();
        $this->assertStringContainsString($message, $this->asUser($this->admin)->postJson($url)->getContent());

        $this->challenge();
        $this->upload()->assertCreated();

        // with a video the gate lets the request through (other approval rules may still apply)
        $this->assertStringNotContainsString($message, $this->asUser($this->admin)->postJson($url)->getContent());
    }


    public function test_old_videos_are_purged(): void
    {
        $this->challenge();
        $this->upload()->assertCreated();
        $path = VerificationVideo::first()->path;

        $this->travel(31)->days();
        $this->artisan('videos:purge')->assertSuccessful();

        Storage::disk('local')->assertMissing($path);
        $row = VerificationVideo::first();
        $this->assertNull($row->path);
        $this->assertSame('purged', $row->status);
    }
}