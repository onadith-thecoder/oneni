<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class AdminConsoleTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $admin;
    private User $sup;
    private User $student;
    private User $pending;
    private User $expert;
    private Room $room;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->role('admin')->create();
        $this->sup = User::factory()->role('supervisor')->create();
        $this->student = User::factory()->role('student')->create();
        $this->pending = User::factory()->role('student')->status('pending')->create();
        $this->expert = User::factory()->role('industry_expert')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->members()->attach($this->student->id);
        $this->post = $this->makePost($this->room, $this->student);
    }

    public function test_admin_lists_users_with_filters(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
        $this->asUser($this->sup)->getJson('/api/admin/users')->assertForbidden();

        $this->asUser($this->admin);
        $this->getJson('/api/admin/users?status=pending')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->pending->id);
        $this->getJson('/api/admin/users?role=industry_expert')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.role', 'industry_expert');
        $this->getJson('/api/admin/users?q='.urlencode($this->student->email))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->student->id);
        $this->getJson('/api/admin/users?role=nonsense')->assertUnprocessable();
    }

    public function test_admin_suspends_and_unsuspends_an_account(): void
    {
        $this->student->createToken('t');
        $this->assertSame(1, $this->student->tokens()->count());

        $this->asUser($this->admin)->postJson("/api/admin/users/{$this->student->id}/suspend", ['reason' => 'Posted abusive comments'])
            ->assertOk()->assertJsonPath('user.account_status', 'suspended');

        $this->assertSame('suspended', $this->student->fresh()->account_status);
        $this->assertSame(0, $this->student->tokens()->count()); // sessions ended
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.suspended']);

        $this->asUser($this->admin)->postJson("/api/admin/users/{$this->student->id}/unsuspend")
            ->assertOk()->assertJsonPath('user.account_status', 'approved');
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.unsuspended']);
    }

    public function test_suspension_rules(): void
    {
        $url = fn (User $u, string $action) => "/api/admin/users/{$u->id}/{$action}";
        $other = User::factory()->role('admin')->create();

        $this->asUser($this->admin);
        $this->postJson($url($this->admin, 'suspend'), ['reason' => 'Testing the rules'])->assertUnprocessable();   // yourself
        $this->postJson($url($other, 'suspend'), ['reason' => 'Testing the rules'])->assertUnprocessable();         // another admin
        $this->postJson($url($this->pending, 'suspend'), ['reason' => 'Testing the rules'])->assertUnprocessable(); // not approved
        $this->postJson($url($this->student, 'suspend'), [])->assertJsonValidationErrors('reason');
        $this->postJson($url($this->student, 'suspend'), ['reason' => '<b>bad</b> reason'])->assertJsonValidationErrors('reason');
        $this->postJson($url($this->student, 'unsuspend'))->assertUnprocessable();                                    // not suspended

        $this->assertSame('approved', $this->student->fresh()->account_status);
        $this->assertSame('pending', $this->pending->fresh()->account_status);

        $this->asUser($this->sup)->postJson($url($this->student, 'suspend'), ['reason' => 'Testing the rules'])->assertForbidden();
    }

    public function test_admin_removes_and_restores_a_post(): void
    {
        $url = "/api/admin/posts/{$this->post->id}";

        $this->asUser($this->sup)->deleteJson($url)->assertForbidden();

        $this->asUser($this->admin)->deleteJson($url, ['reason' => 'Breaks the community rules'])->assertOk();
        $this->assertSame('removed', $this->post->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.removed']);
        $this->asUser($this->student)->getJson("/api/posts/{$this->post->id}")->assertNotFound();

        $this->asUser($this->admin)->deleteJson($url)->assertUnprocessable(); // already removed

        $this->asUser($this->admin)->postJson("$url/restore")->assertOk();
        $this->assertSame('active', $this->post->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.restored']);
        $this->asUser($this->student)->getJson("/api/posts/{$this->post->id}")->assertOk();

        $this->asUser($this->admin)->postJson("$url/restore")->assertUnprocessable(); // not removed
    }

    public function test_admin_removes_a_comment_with_its_replies(): void
    {
        $top = Comment::forceCreate(['post_id' => $this->post->id, 'user_id' => $this->student->id, 'body' => 'Top', 'visibility' => 'room']);
        Comment::forceCreate(['post_id' => $this->post->id, 'user_id' => $this->sup->id, 'body' => 'Reply', 'visibility' => 'room', 'parent_id' => $top->id]);

        $this->asUser($this->sup)->deleteJson("/api/admin/comments/{$top->id}")->assertForbidden();
        $this->asUser($this->admin)->deleteJson("/api/admin/comments/{$top->id}", ['reason' => 'Rude language'])->assertOk();

        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'comment.removed']);
    }

    public function test_a_removed_post_leaves_the_public_dashboard(): void
    {
        $this->makeRepost($this->post, $this->sup);
        $this->asUser($this->expert)->getJson('/api/public/posts')->assertJsonCount(1, 'data');

        $this->asUser($this->admin)->deleteJson("/api/admin/posts/{$this->post->id}")->assertOk();

        $this->asUser($this->expert)->getJson('/api/public/posts')->assertJsonCount(0, 'data');
    }
}