<?php

namespace Tests\Feature;

use App\Models\ContactRequest;
use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class RepostTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $author;
    private User $other;
    private User $expert;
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
        $this->expert = User::factory()->role('industry_expert')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->members()->attach([$this->author->id, $this->other->id]);
        $this->post = $this->makePost($this->room, $this->author);
    }

    private function url(): string
    {
        return "/api/posts/{$this->post->id}/repost";
    }

    public function test_owner_reposts_a_post_once(): void
    {
        $this->asUser($this->sup)->postJson($this->url(), ['note' => 'Excellent method'])
            ->assertCreated()->assertJsonPath('repost.note', 'Excellent method');

        $this->assertDatabaseHas('reposts', ['post_id' => $this->post->id, 'supervisor_id' => $this->sup->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.reposted']);

        $this->asUser($this->sup)->postJson($this->url())->assertUnprocessable();
        $this->assertDatabaseCount('reposts', 1);
    }

    public function test_note_is_plain_text_and_short(): void
    {
        $this->asUser($this->sup)->postJson($this->url(), ['note' => '<b>great</b>'])->assertJsonValidationErrors('note');
        $this->asUser($this->sup)->postJson($this->url(), ['note' => str_repeat('a', 201)])->assertJsonValidationErrors('note');

        $this->assertDatabaseCount('reposts', 0);
    }

    public function test_only_the_owning_supervisor_can_repost(): void
    {
        $otherSup = User::factory()->role('supervisor')->create();

        $this->asUser($otherSup)->postJson($this->url())->assertNotFound();
        $this->asUser($this->author)->postJson($this->url())->assertForbidden();
        $this->asUser($this->expert)->postJson($this->url())->assertForbidden();

        $this->assertDatabaseCount('reposts', 0);
    }

    public function test_reposting_works_in_an_archived_room(): void
    {
        $this->room->forceFill(['status' => 'archived'])->save();

        $this->asUser($this->sup)->postJson($this->url())->assertCreated();
    }

    public function test_withdrawing_removes_the_repost_and_its_contact_requests(): void
    {
        $repost = $this->makeRepost($this->post, $this->sup);
        ContactRequest::forceCreate([
            'repost_id' => $repost->id, 'requester_id' => $this->expert->id, 'supervisor_id' => $this->sup->id,
            'message' => 'We would like to talk about this research.', 'status' => 'pending',
        ]);
        $otherSup = User::factory()->role('supervisor')->create();

        $this->asUser($otherSup)->deleteJson($this->url())->assertNotFound();
        $this->asUser($this->sup)->deleteJson($this->url())->assertOk();

        $this->assertDatabaseCount('reposts', 0);
        $this->assertDatabaseCount('contact_requests', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'post.unreposted']);
    }

    public function test_room_view_shows_whether_a_post_is_reposted(): void
    {
        $show = "/api/posts/{$this->post->id}";

        $this->asUser($this->other)->getJson($show)->assertJsonPath('post.reposted', false);
        $this->makeRepost($this->post, $this->sup);
        $this->asUser($this->other)->getJson($show)->assertJsonPath('post.reposted', true);
    }
}