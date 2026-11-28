<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class PublicDashboardTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $otherSup;
    private User $author;
    private User $outsider;
    private User $expert;
    private Room $room;
    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->sup = User::factory()->role('supervisor')->create();
        $this->otherSup = User::factory()->role('supervisor')->create();
        $this->author = User::factory()->role('student')->create();
        $this->outsider = User::factory()->role('student')->create(); // not in the room
        $this->expert = User::factory()->role('industry_expert')->create();
        $this->room = $this->makeRoom($this->sup, ['subject' => 'Biology']);
        $this->room->members()->attach($this->author->id);
        $this->post = $this->makePost($this->room, $this->author);
        $this->makeRepost($this->post, $this->sup, 'Excellent method');
    }

    private function show(?Post $post = null): string
    {
        return '/api/public/posts/'.($post ?? $this->post)->id;
    }

    public function test_login_is_required(): void
    {
        $this->getJson('/api/public/posts')->assertUnauthorized();
    }

    public function test_every_approved_role_can_read_but_nobody_else(): void
    {
        foreach ([$this->outsider, $this->expert, $this->otherSup, $this->author] as $user) {
            $this->asUser($user)->getJson('/api/public/posts')->assertOk()->assertJsonCount(1, 'data');
        }

        $admin = User::factory()->role('admin')->create();
        $pending = User::factory()->role('student')->status('pending')->create();
        $this->asUser($admin)->getJson('/api/public/posts')->assertForbidden();
        $this->asUser($pending)->getJson('/api/public/posts')->assertForbidden();
    }

    public function test_feed_shows_only_reposted_active_posts(): void
    {
        $this->makePost($this->room, $this->author, 'Not reposted');
        $removed = $this->makePost($this->room, $this->author, 'Removed one');
        $this->makeRepost($removed, $this->sup);
        $removed->forceFill(['status' => 'removed'])->save();

        $this->asUser($this->expert)->getJson('/api/public/posts')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->post->id);
    }

    public function test_the_public_view_leaks_nothing_private(): void
    {
        $this->asUser($this->sup)->putJson("/api/posts/{$this->post->id}/rating", ['score' => 8, 'feedback' => 'Secret feedback'])->assertOk();
        $this->makeVersion($this->post, 2, 'submitted', 'Secret pending edit');

        $res = $this->asUser($this->expert)->getJson($this->show())->assertOk()
            ->assertJsonPath('post.author', $this->author->display_name)
            ->assertJsonPath('post.reposted_by', $this->sup->display_name)
            ->assertJsonPath('post.subject', 'Biology')
            ->assertJsonPath('post.version.title', 'My Study')
            ->assertJsonMissingPath('post.rating');

        foreach ([$this->author->email, $this->sup->email, 'Secret feedback', 'Secret pending edit', $this->room->room_code, 'Demo School'] as $secret) {
            $this->assertStringNotContainsString($secret, $res->getContent());
        }
    }

    public function test_search_and_subject_filters(): void
    {
        $physics = $this->makeRoom($this->sup, ['subject' => 'Physics']);
        $physics->members()->attach($this->author->id);
        $solar = $this->makePost($physics, $this->author, 'Solar energy');
        $this->makeRepost($solar, $this->sup);
        $this->asUser($this->expert);

        $this->getJson('/api/public/posts?q=solar')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $solar->id);
        $this->getJson('/api/public/posts?subject=Physics')->assertJsonCount(1, 'data');
        $this->getJson('/api/public/posts?subject=Biology')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->post->id);
        $this->getJson('/api/public/posts?q=zzz')->assertJsonCount(0, 'data');
        $this->getJson('/api/public/posts?q=%25')->assertJsonCount(0, 'data'); // a typed % is not a wildcard
    }

    public function test_posts_that_are_not_reposted_are_not_found(): void
    {
        $plain = $this->makePost($this->room, $this->author, 'Private one');
        $this->asUser($this->expert);

        $this->getJson($this->show($plain))->assertNotFound();
        $this->getJson($this->show($plain).'/comments')->assertNotFound();
        $this->putJson($this->show($plain).'/like')->assertNotFound();
    }

    public function test_public_likes(): void
    {
        $this->asUser($this->expert)->putJson($this->show().'/like')->assertOk()->assertJsonPath('likes_count', 1);
        $this->asUser($this->outsider)->putJson($this->show().'/like')->assertOk()->assertJsonPath('likes_count', 2);
        $this->asUser($this->author)->putJson($this->show().'/like')->assertUnprocessable();

        $this->asUser($this->outsider)->getJson($this->show())->assertJsonPath('post.liked_by_me', true);
        $this->asUser($this->expert)->deleteJson($this->show().'/like')->assertOk()->assertJsonPath('likes_count', 1);
    }

    public function test_public_comments_are_separate_from_room_comments(): void
    {
        $url = $this->show().'/comments';
        $top = $this->asUser($this->expert)->postJson($url, ['body' => 'Interesting work'])
            ->assertCreated()->assertJsonPath('comment.author.role', 'industry_expert')->json('comment.id');

        $this->asUser($this->sup)->postJson($url, ['body' => 'Thank you', 'parent_id' => $top, 'visibility' => 'room'])
            ->assertCreated()->assertJsonPath('comment.is_supervisor', true);
        $this->assertSame(2, Comment::where('visibility', 'public')->count()); // the client could not choose "room"

        $this->asUser($this->outsider)->getJson($url)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonCount(1, 'data.0.replies');
        $this->asUser($this->author)->getJson("/api/posts/{$this->post->id}/comments")->assertJsonCount(0, 'data');
        $this->asUser($this->expert)->getJson($this->show())->assertJsonPath('post.comments_count', 2);
    }

    public function test_public_comment_validation(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $url = $this->show().'/comments';
        $roomComment = Comment::forceCreate(['post_id' => $this->post->id, 'user_id' => $this->sup->id, 'body' => 'Room only', 'visibility' => 'room']);
        $this->asUser($this->expert);

        $this->postJson($url, [])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => '<script>alert(1)</script>'])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => 'Hi', 'parent_id' => $roomComment->id])->assertJsonValidationErrors('parent_id');
    }

    public function test_who_can_delete_public_comments(): void
    {
        $mine = Comment::forceCreate(['post_id' => $this->post->id, 'user_id' => $this->expert->id, 'body' => 'Mine', 'visibility' => 'public']);
        $theirs = Comment::forceCreate(['post_id' => $this->post->id, 'user_id' => $this->outsider->id, 'body' => 'Theirs', 'visibility' => 'public']);

        $this->asUser($this->outsider)->deleteJson("/api/comments/{$mine->id}")->assertForbidden();
        $this->asUser($this->otherSup)->deleteJson("/api/comments/{$mine->id}")->assertForbidden();
        $this->asUser($this->expert)->deleteJson("/api/comments/{$mine->id}")->assertOk();
        $this->asUser($this->sup)->deleteJson("/api/comments/{$theirs->id}")->assertOk();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_withdrawn_repost_disappears(): void
    {
        $this->asUser($this->sup)->deleteJson("/api/posts/{$this->post->id}/repost")->assertOk();

        $this->asUser($this->expert)->getJson('/api/public/posts')->assertJsonCount(0, 'data');
        $this->asUser($this->expert)->getJson($this->show())->assertNotFound();
    }
}