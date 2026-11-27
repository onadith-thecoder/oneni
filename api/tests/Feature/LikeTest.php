<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class LikeTest extends TestCase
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

    private function url(): string
    {
        return "/api/posts/{$this->post->id}/like";
    }

    public function test_like_is_idempotent_and_can_be_undone(): void
    {
        $this->asUser($this->other)->putJson($this->url())
            ->assertOk()->assertJsonPath('liked', true)->assertJsonPath('likes_count', 1);
        $this->asUser($this->other)->putJson($this->url())->assertOk()->assertJsonPath('likes_count', 1);
        $this->assertDatabaseCount('post_likes', 1);

        $this->asUser($this->other)->deleteJson($this->url())
            ->assertOk()->assertJsonPath('liked', false)->assertJsonPath('likes_count', 0);
    }

    public function test_the_supervisor_can_like_but_not_the_author(): void
    {
        $this->asUser($this->sup)->putJson($this->url())->assertOk()->assertJsonPath('likes_count', 1);
        $this->asUser($this->author)->putJson($this->url())->assertUnprocessable();

        $this->assertDatabaseCount('post_likes', 1);
    }

    public function test_only_people_in_an_active_room_can_like(): void
    {
        $outsider = User::factory()->role('student')->create();
        $expert = User::factory()->role('industry_expert')->create();

        $this->asUser($outsider)->putJson($this->url())->assertNotFound();
        $this->asUser($expert)->putJson($this->url())->assertForbidden();

        $this->room->forceFill(['status' => 'archived'])->save();
        $this->asUser($this->other)->putJson($this->url())->assertForbidden();

        $this->assertDatabaseCount('post_likes', 0);
    }

    public function test_post_shows_counts_and_my_own_like(): void
    {
        $this->asUser($this->other)->putJson($this->url())->assertOk();

        $this->asUser($this->author)->getJson("/api/posts/{$this->post->id}")
            ->assertJsonPath('post.likes_count', 1)->assertJsonPath('post.liked_by_me', false);
        $this->asUser($this->other)->getJson("/api/posts/{$this->post->id}")
            ->assertJsonPath('post.liked_by_me', true);
    }

    public function test_likes_are_throttled(): void
    {
        $this->asUser($this->other);

        for ($i = 0; $i < 30; $i++) {
            $this->putJson($this->url())->assertOk();
        }

        $this->putJson($this->url())->assertStatus(429);
    }
}