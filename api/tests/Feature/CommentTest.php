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

class CommentTest extends TestCase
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

    private function url(?Post $post = null): string
    {
        return '/api/posts/'.($post ?? $this->post)->id.'/comments';
    }

    private function comment(Post $post, User $user, string $body = 'Hi', ?int $parent = null, string $visibility = 'room'): Comment
    {
        return Comment::forceCreate([
            'post_id' => $post->id, 'user_id' => $user->id, 'parent_id' => $parent,
            'body' => $body, 'visibility' => $visibility,
        ]);
    }

    public function test_members_and_the_supervisor_can_comment_and_supervisor_comments_are_flagged(): void
    {
        $this->asUser($this->other)->postJson($this->url(), ['body' => 'Nice work'])
            ->assertCreated()->assertJsonPath('comment.is_supervisor', false)
            ->assertJsonPath('comment.author.display_name', $this->other->display_name);

        $this->asUser($this->sup)->postJson($this->url(), ['body' => 'Add your method section'])
            ->assertCreated()->assertJsonPath('comment.is_supervisor', true);

        $this->assertDatabaseCount('comments', 2);
    }

    public function test_client_cannot_set_user_or_visibility(): void
    {
        $this->asUser($this->other)->postJson($this->url(), [
            'body' => 'Sneaky', 'user_id' => $this->author->id, 'visibility' => 'public',
        ])->assertCreated();

        $comment = Comment::first();
        $this->assertSame($this->other->id, $comment->user_id);
        $this->assertSame('room', $comment->visibility);
    }

    public function test_only_people_in_the_room_can_comment(): void
    {
        $outsider = User::factory()->role('student')->create();
        $otherSup = User::factory()->role('supervisor')->create();
        $expert = User::factory()->role('industry_expert')->create();

        $this->asUser($outsider)->postJson($this->url(), ['body' => 'Hi'])->assertNotFound();
        $this->asUser($otherSup)->postJson($this->url(), ['body' => 'Hi'])->assertNotFound();
        $this->asUser($expert)->postJson($this->url(), ['body' => 'Hi'])->assertForbidden();

        $this->room->forceFill(['status' => 'archived'])->save();
        $this->asUser($this->other)->postJson($this->url(), ['body' => 'Hi'])->assertForbidden();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_validation(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $reply = $this->comment($this->post, $this->sup, 'Top');
        $nested = $this->comment($this->post, $this->other, 'Reply', $reply->id);
        $otherPost = $this->makePost($this->room, $this->other, 'Other post');
        $foreign = $this->comment($otherPost, $this->sup, 'Elsewhere');
        $this->asUser($this->author);

        $this->postJson($this->url(), [])->assertJsonValidationErrors('body');
        $this->postJson($this->url(), ['body' => str_repeat('a', 1001)])->assertJsonValidationErrors('body');
        $this->postJson($this->url(), ['body' => '<script>alert(1)</script>'])->assertJsonValidationErrors('body');
        $this->postJson($this->url(), ['body' => 'Hi', 'parent_id' => 99999])->assertJsonValidationErrors('parent_id');
        $this->postJson($this->url(), ['body' => 'Hi', 'parent_id' => $nested->id])->assertJsonValidationErrors('parent_id'); // reply to a reply
        $this->postJson($this->url(), ['body' => 'Hi', 'parent_id' => $foreign->id])->assertJsonValidationErrors('parent_id'); // another post
    }

    public function test_replies_appear_inside_their_thread(): void
    {
        $top = $this->asUser($this->other)->postJson($this->url(), ['body' => 'Nice'])->json('comment.id');
        $this->asUser($this->sup)->postJson($this->url(), ['body' => 'Thanks for reading', 'parent_id' => $top])
            ->assertCreated()->assertJsonPath('comment.parent_id', $top);

        $this->asUser($this->author)->getJson($this->url())->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.replies')
            ->assertJsonPath('data.0.replies.0.is_supervisor', true);
    }

    public function test_list_hides_public_comments_and_outsiders(): void
    {
        $this->comment($this->post, $this->other, 'Room comment');
        $this->comment($this->post, $this->sup, 'Public comment', null, 'public');

        $this->asUser($this->author)->getJson($this->url())->assertOk()->assertJsonCount(1, 'data');
        $this->asUser($this->author)->getJson("/api/posts/{$this->post->id}")->assertJsonPath('post.comments_count', 1);

        $outsider = User::factory()->role('student')->create();
        $this->asUser($outsider)->getJson($this->url())->assertNotFound();
    }

    public function test_who_can_delete_comments(): void
    {
        $mine = $this->comment($this->post, $this->other, 'Mine');
        $theirs = $this->comment($this->post, $this->author, 'Theirs');
        $outsider = User::factory()->role('student')->create();
        $otherSup = User::factory()->role('supervisor')->create();

        $this->asUser($this->other)->deleteJson("/api/comments/{$theirs->id}")->assertForbidden();
        $this->asUser($outsider)->deleteJson("/api/comments/{$theirs->id}")->assertNotFound();
        $this->asUser($otherSup)->deleteJson("/api/comments/{$theirs->id}")->assertNotFound();
        $this->assertDatabaseCount('comments', 2);

        $this->asUser($this->other)->deleteJson("/api/comments/{$mine->id}")->assertOk();
        $this->asUser($this->sup)->deleteJson("/api/comments/{$theirs->id}")->assertOk();

        $this->assertDatabaseCount('comments', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'comment.deleted']);
    }

    public function test_deleting_a_comment_deletes_its_replies(): void
    {
        $top = $this->comment($this->post, $this->other, 'Top');
        $this->comment($this->post, $this->sup, 'Reply', $top->id);

        $this->asUser($this->other)->deleteJson("/api/comments/{$top->id}")->assertOk();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comments_are_throttled(): void
    {
        $this->asUser($this->other);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson($this->url(), ['body' => "Comment $i"])->assertCreated();
        }

        $this->postJson($this->url(), ['body' => 'One too many'])->assertStatus(429);
    }
}