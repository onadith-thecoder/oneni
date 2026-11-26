<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostVersion;
use App\Models\Room;
use App\Models\User;
use App\Notifications\VersionReviewed;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class VersionTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $author;
    private User $other;
    private Room $room;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->sup = User::factory()->role('supervisor')->create();
        $this->author = User::factory()->role('student')->create();
        $this->other = User::factory()->role('student')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->members()->attach([$this->author->id, $this->other->id]);
        $this->post = $this->makePost($this->room, $this->author);
    }

    private function edit(User $user, array $data = ['title' => 'Better title', 'short_description' => 'New text'])
    {
        return $this->asUser($user)->post("/api/posts/{$this->post->id}/versions", $data);
    }

    public function test_edit_creates_a_pending_version_and_keeps_the_current_one(): void
    {
        $this->edit($this->author)->assertCreated()
            ->assertJsonPath('version.version_no', 2)->assertJsonPath('version.status', 'submitted');

        $post = $this->post->fresh();
        $this->assertSame(1, $post->currentVersion->version_no);

        $v1 = PostVersion::where('version_no', 1)->first();
        $v2 = PostVersion::where('version_no', 2)->first();
        $this->assertSame($v1->abstract_path, $v2->abstract_path); // carried over
        $this->assertSame($v1->images->pluck('image_path')->all(), $v2->images->pluck('image_path')->all());
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.version_submitted']);
    }

    public function test_edit_with_new_files_stores_them(): void
    {
        $this->edit($this->author, [
            'title' => 'With files', 'short_description' => 'New files',
            'images' => [UploadedFile::fake()->image('n.jpg', 100, 100)],
            'abstract' => UploadedFile::fake()->create('n.pdf', 100, 'application/pdf'),
        ])->assertCreated();

        $v1 = PostVersion::where('version_no', 1)->first();
        $v2 = PostVersion::where('version_no', 2)->first();
        $this->assertNotSame($v1->abstract_path, $v2->abstract_path);
        $this->assertCount(1, $v2->images);
        Storage::disk('local')->assertExists($v2->abstract_path);
    }

    public function test_only_one_version_can_wait_for_review(): void
    {
        $this->edit($this->author)->assertCreated();
        $this->edit($this->author)->assertUnprocessable();

        $this->assertSame(2, PostVersion::count());
    }

    public function test_only_the_author_can_edit(): void
    {
        $outsider = User::factory()->role('student')->create();

        $this->edit($this->other)->assertForbidden();
        $this->edit($outsider)->assertNotFound();
        $this->edit($this->sup)->assertForbidden();

        $this->room->forceFill(['status' => 'archived'])->save();
        $this->edit($this->author)->assertForbidden();

        $this->assertSame(1, PostVersion::count());
    }

    public function test_supervisor_approves_a_version(): void
    {
        Notification::fake();
        $v2 = $this->makeVersion($this->post, 2, 'submitted', 'Edited title');

        $this->asUser($this->sup)->postJson("/api/posts/{$this->post->id}/versions/{$v2->id}/approve")
            ->assertOk()->assertJsonPath('version.status', 'approved');

        $this->assertSame($v2->id, $this->post->fresh()->current_version_id);
        $this->assertSame($this->sup->id, $v2->fresh()->reviewed_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.version_approved']);
        Notification::assertSentTo($this->author, VersionReviewed::class);

        $this->asUser($this->other)->getJson("/api/posts/{$this->post->id}")
            ->assertJsonPath('post.version.title', 'Edited title');
    }

    public function test_rejection_needs_a_reason_and_the_author_can_try_again(): void
    {
        Notification::fake();
        $v2 = $this->makeVersion($this->post, 2, 'submitted', 'Edited title');
        $url = "/api/posts/{$this->post->id}/versions/{$v2->id}/reject";

        $this->asUser($this->sup)->postJson($url, [])->assertJsonValidationErrors('reason');
        $this->asUser($this->sup)->postJson($url, ['reason' => 'Please add the method section.'])->assertOk();

        $v2->refresh();
        $this->assertSame('rejected', $v2->status);
        $this->assertSame('Please add the method section.', $v2->review_note);
        $this->assertSame(1, $this->post->fresh()->currentVersion->version_no); // unchanged
        Notification::assertSentTo($this->author, VersionReviewed::class);

        $this->edit($this->author)->assertCreated()->assertJsonPath('version.version_no', 3);
    }

    public function test_only_the_owning_supervisor_can_review(): void
    {
        $v2 = $this->makeVersion($this->post, 2, 'submitted');
        $otherSup = User::factory()->role('supervisor')->create();
        $url = "/api/posts/{$this->post->id}/versions/{$v2->id}/approve";

        $this->asUser($otherSup)->postJson($url)->assertNotFound();
        $this->asUser($this->author)->postJson($url)->assertForbidden();
        $this->asUser($this->other)->postJson($url)->assertForbidden();

        $this->assertSame('submitted', $v2->fresh()->status);
    }

    public function test_review_rejects_mismatched_or_finished_versions(): void
    {
        $otherPost = $this->makePost($this->room, $this->other, 'Another post');
        $foreign = $this->makeVersion($otherPost, 2, 'submitted');
        $approvedV1 = $this->post->currentVersion;

        $this->asUser($this->sup)->postJson("/api/posts/{$this->post->id}/versions/{$foreign->id}/approve")->assertNotFound();
        $this->asUser($this->sup)->postJson("/api/posts/{$this->post->id}/versions/{$approvedV1->id}/approve")->assertUnprocessable();
    }

    public function test_review_queue_and_history_permissions(): void
    {
        $this->makeVersion($this->post, 2, 'submitted');
        $otherSup = User::factory()->role('supervisor')->create();
        $queue = "/api/rooms/{$this->room->id}/pending-versions";
        $history = "/api/posts/{$this->post->id}/versions";

        $this->asUser($this->sup)->getJson($queue)->assertOk()->assertJsonCount(1, 'data');
        $this->asUser($otherSup)->getJson($queue)->assertNotFound();
        $this->asUser($this->author)->getJson($queue)->assertForbidden();

        $this->asUser($this->author)->getJson($history)->assertOk()->assertJsonCount(2, 'versions');
        $this->asUser($this->sup)->getJson($history)->assertOk();
        $this->asUser($this->other)->getJson($history)->assertForbidden();
    }
}