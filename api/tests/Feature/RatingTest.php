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

class RatingTest extends TestCase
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
        return "/api/posts/{$this->post->id}/rating";
    }

    public function test_supervisor_rates_and_can_change_the_rating(): void
    {
        $this->asUser($this->sup)->putJson($this->url(), ['score' => 8, 'feedback' => 'Good method'])
            ->assertOk()->assertJsonPath('rating.score', 8);
        $this->asUser($this->sup)->putJson($this->url(), ['score' => 9])
            ->assertOk()->assertJsonPath('rating.score', 9);

        $this->assertDatabaseCount('ratings', 1);
        $this->assertDatabaseHas('ratings', ['post_id' => $this->post->id, 'supervisor_id' => $this->sup->id, 'score' => 9]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'rating.set']);
    }

    public function test_score_must_be_a_whole_number_from_zero_to_ten(): void
    {
        $this->asUser($this->sup)->putJson($this->url(), ['score' => 0])->assertOk();
        $this->asUser($this->sup)->putJson($this->url(), ['score' => 10])->assertOk();

        foreach ([11, -1, 7.5, 'abc', null] as $bad) {
            $this->asUser($this->sup)->putJson($this->url(), ['score' => $bad])->assertJsonValidationErrors('score');
        }
        $this->asUser($this->sup)->putJson($this->url(), ['score' => 5, 'feedback' => '<b>x</b>'])
            ->assertJsonValidationErrors('feedback');

        $this->assertSame(10, (int) $this->post->rating()->first()->score);
    }

    public function test_only_the_owning_supervisor_can_rate(): void
    {
        $otherSup = User::factory()->role('supervisor')->create();

        $this->asUser($otherSup)->putJson($this->url(), ['score' => 5])->assertNotFound();
        $this->asUser($this->author)->putJson($this->url(), ['score' => 10])->assertForbidden();
        $this->asUser($this->other)->putJson($this->url(), ['score' => 1])->assertForbidden();

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_the_rating_is_private_to_the_author_and_the_supervisor(): void
    {
        $this->asUser($this->sup)->putJson($this->url(), ['score' => 8, 'feedback' => 'Good method'])->assertOk();
        $show = "/api/posts/{$this->post->id}";

        $this->asUser($this->author)->getJson($show)->assertJsonPath('post.rating.score', 8);
        $this->asUser($this->sup)->getJson($show)->assertJsonPath('post.rating.feedback', 'Good method');

        $res = $this->asUser($this->other)->getJson($show)->assertOk()->assertJsonMissingPath('post.rating');
        $this->assertStringNotContainsString('Good method', $res->getContent());
    }

    public function test_supervisor_can_still_rate_in_an_archived_room(): void
    {
        $this->room->forceFill(['status' => 'archived'])->save();

        $this->asUser($this->sup)->putJson($this->url(), ['score' => 7])->assertOk();
    }
}