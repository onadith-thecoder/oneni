<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostVersion;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;
use Illuminate\Routing\Middleware\ThrottleRequests;

class PostTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $author;
    private User $other;
    private Room $room;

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
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'title' => 'Plant growth study',
            'short_description' => 'How light colour affects bean growth.',
            'images' => [UploadedFile::fake()->image('a.jpg', 200, 200), UploadedFile::fake()->image('b.png', 200, 200)],
            'abstract' => UploadedFile::fake()->create('abstract.pdf', 200, 'application/pdf'),
        ], $over);
    }

    private function url(): string
    {
        return "/api/rooms/{$this->room->id}/posts";
    }

    public function test_member_publishes_version_one_immediately(): void
    {
        $res = $this->asUser($this->author)->post($this->url(), $this->payload())
            ->assertCreated()
            ->assertJsonPath('post.version.version_no', 1)
            ->assertJsonPath('post.version.status', 'approved')
            ->assertJsonCount(2, 'post.version.images');

        $post = Post::first();
        $version = PostVersion::first();
        $this->assertSame($version->id, $post->current_version_id);
        $this->assertSame($this->author->id, $post->author_id);
        Storage::disk('local')->assertExists($version->abstract_path);
        foreach ($version->images as $image) {
            Storage::disk('local')->assertExists($image->image_path);
        }
        $this->assertStringNotContainsString('post-images/', $res->getContent()); // no storage paths in the API
        $this->assertStringNotContainsString($version->abstract_path, $res->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.created']);
    }

    public function test_only_members_of_an_active_room_can_post(): void
    {
        $outsider = User::factory()->role('student')->create();

        $this->asUser($outsider)->post($this->url(), $this->payload())->assertNotFound();
        $this->asUser($this->sup)->post($this->url(), $this->payload())->assertForbidden();

        $this->room->forceFill(['status' => 'archived'])->save();
        $this->asUser($this->author)->post($this->url(), $this->payload())->assertForbidden();

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_post_validation(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // this test sends many requests; throttling has its own test
        $this->asUser($this->author);

        $this->post($this->url(), $this->payload(['images' => []]))->assertJsonValidationErrors('images');
        $this->post($this->url(), $this->payload(['images' => [
            UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg'),
            UploadedFile::fake()->image('3.jpg'), UploadedFile::fake()->image('4.jpg'),
        ]]))->assertJsonValidationErrors('images');
        $this->post($this->url(), $this->payload(['images' => [UploadedFile::fake()->create('x.exe', 10)]]))
            ->assertJsonValidationErrors('images.0');
        $this->post($this->url(), $this->payload(['images' => [UploadedFile::fake()->image('big.jpg')->size(4000)]]))
            ->assertJsonValidationErrors('images.0');
        $this->post($this->url(), $this->payload(['abstract' => UploadedFile::fake()->create('a.txt', 10, 'text/plain')]))
            ->assertJsonValidationErrors('abstract');
        $this->post($this->url(), $this->payload(['title' => '<script>alert(1)</script>']))
            ->assertJsonValidationErrors('title');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_file_links_are_signed_and_expire(): void
    {
        $post = $this->makePost($this->room, $this->author);

        $version = $this->asUser($this->other)->getJson("/api/posts/{$post->id}")->assertOk()->json('post.version');
        $imageUrl = $version['images'][0]['url'];

        $this->get($imageUrl)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($version['abstract_url'])->assertOk();
        $this->get($imageUrl.'x')->assertForbidden();

        $this->travel(31)->minutes();
        $this->get($imageUrl)->assertForbidden();
    }

    public function test_outsiders_and_removed_posts_are_not_found(): void
    {
        $post = $this->makePost($this->room, $this->author);
        $outsider = User::factory()->role('student')->create();
        $otherSup = User::factory()->role('supervisor')->create();

        $this->asUser($outsider)->getJson("/api/posts/{$post->id}")->assertNotFound();
        $this->asUser($otherSup)->getJson("/api/posts/{$post->id}")->assertNotFound();
        $this->asUser($outsider)->getJson("/api/rooms/{$this->room->id}/posts")->assertNotFound();

        $post->forceFill(['status' => 'removed'])->save();
        $this->asUser($this->author)->getJson("/api/posts/{$post->id}")->assertNotFound();
    }

    public function test_list_shows_only_active_posts_of_this_room(): void
    {
        $this->makePost($this->room, $this->author);
        $removed = $this->makePost($this->room, $this->author, 'Removed one');
        $removed->forceFill(['status' => 'removed'])->save();
        $otherRoom = $this->makeRoom($this->sup);
        $otherRoom->members()->attach($this->author->id);
        $this->makePost($otherRoom, $this->author, 'Other room');

        $this->asUser($this->other)->getJson("/api/rooms/{$this->room->id}/posts")
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_pending_version_is_visible_only_to_author_and_supervisor(): void
    {
        $post = $this->makePost($this->room, $this->author);
        $this->makeVersion($post, 2, 'submitted', 'Edited title');

        $this->asUser($this->author)->getJson("/api/posts/{$post->id}")->assertJsonPath('post.pending_version.title', 'Edited title');
        $this->asUser($this->sup)->getJson("/api/posts/{$post->id}")->assertJsonPath('post.pending_version.title', 'Edited title');

        $res = $this->asUser($this->other)->getJson("/api/posts/{$post->id}")->assertOk()->assertJsonMissingPath('post.pending_version');
        $this->assertStringNotContainsString('Edited title', $res->getContent());
    }
}