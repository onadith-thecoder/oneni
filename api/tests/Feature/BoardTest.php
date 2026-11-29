<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $otherSup;
    private User $author;
    private User $member;
    private User $outsider;
    private User $expert;
    private Room $room;
    private Post $p1;
    private Post $p2;
    private Post $p3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->sup = User::factory()->role('supervisor')->create();
        $this->otherSup = User::factory()->role('supervisor')->create();
        $this->author = User::factory()->role('student')->create();
        $this->member = User::factory()->role('student')->create();
        $this->outsider = User::factory()->role('student')->create();
        $this->expert = User::factory()->role('industry_expert')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->members()->attach([$this->author->id, $this->member->id]);

        $this->p1 = $this->makePost($this->room, $this->author, 'Solar study');
        $this->p2 = $this->makePost($this->room, $this->member, 'Plant growth');
        $this->p3 = $this->makePost($this->room, $this->author, 'Unrated work');
        $this->rate($this->p1, 9);
        $this->rate($this->p2, 7);
    }

    private function rate(Post $post, int $score): void
    {
        $this->asUser($this->sup)->putJson("/api/posts/{$post->id}/rating", ['score' => $score])->assertOk();
    }

    private function month(): string
    {
        return now()->format('Y-m');
    }

    private function boardsUrl(?Room $room = null): string
    {
        return '/api/rooms/'.($room ?? $this->room)->id.'/boards';
    }

    private function payload(?array $entries = null, ?string $month = null): array
    {
        return [
            'month' => $month ?? $this->month(),
            'entries' => $entries ?? [
                ['post_id' => $this->p1->id, 'rank' => 1],
                ['post_id' => $this->p2->id, 'rank' => 2],
            ],
        ];
    }

    private function publish(): int
    {
        return $this->asUser($this->sup)->postJson($this->boardsUrl(), $this->payload())->assertCreated()->json('board.id');
    }

    public function test_supervisor_publishes_a_board_with_a_score_snapshot(): void
    {
        $res = $this->asUser($this->sup)->postJson($this->boardsUrl(), $this->payload())
            ->assertCreated()
            ->assertJsonPath('board.month', $this->month())
            ->assertJsonPath('board.entries.0.rank', 1)
            ->assertJsonPath('board.entries.0.score', 9)
            ->assertJsonPath('board.entries.0.post.title', 'Solar study')
            ->assertJsonPath('board.entries.1.rank', 2);

        $this->assertDatabaseCount('monthly_board_entries', 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'board.published']);

        $this->rate($this->p1, 3); // a later rating change must not move the board
        $this->asUser($this->sup)->getJson('/api/boards/'.$res->json('board.id'))
            ->assertJsonPath('board.entries.0.score', 9);
    }

    public function test_publish_validation(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->asUser($this->sup);
        $url = $this->boardsUrl();

        $this->postJson($url, [])->assertJsonValidationErrors(['month', 'entries']);
        $this->postJson($url, $this->payload(null, '2026/11'))->assertJsonValidationErrors('month');
        $this->postJson($url, $this->payload(null, now()->startOfMonth()->addMonth()->format('Y-m')))
            ->assertJsonValidationErrors('month'); // future month
        $this->postJson($url, $this->payload([
            ['post_id' => $this->p1->id, 'rank' => 1], ['post_id' => $this->p2->id, 'rank' => 3],
        ]))->assertJsonValidationErrors('entries'); // gap in ranks
        $this->postJson($url, $this->payload([
            ['post_id' => $this->p1->id, 'rank' => 1], ['post_id' => $this->p1->id, 'rank' => 2],
        ]))->assertUnprocessable(); // same post twice
        $this->postJson($url, $this->payload([
            ['post_id' => $this->p1->id, 'rank' => 1], ['post_id' => $this->p2->id, 'rank' => 1],
        ]))->assertUnprocessable(); // same rank twice

        $this->assertDatabaseCount('monthly_boards', 0);
    }

    public function test_posts_must_be_active_rated_and_from_this_room(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $other = $this->makeRoom($this->sup);
        $other->members()->attach($this->author->id);
        $elsewhere = $this->makePost($other, $this->author, 'Other room');
        $this->rate($elsewhere, 8);
        $gone = $this->makePost($this->room, $this->author, 'Gone');
        $this->rate($gone, 8);
        $gone->forceFill(['status' => 'removed'])->save();

        $this->asUser($this->sup);
        foreach ([$this->p3, $elsewhere, $gone] as $bad) {
            $this->postJson($this->boardsUrl(), $this->payload([['post_id' => $bad->id, 'rank' => 1]]))->assertUnprocessable();
        }

        $this->assertDatabaseCount('monthly_boards', 0);
    }

    public function test_only_one_board_per_room_and_month(): void
    {
        $this->publish();

        $this->asUser($this->sup)->postJson($this->boardsUrl(), $this->payload())->assertUnprocessable();

        $this->assertDatabaseCount('monthly_boards', 1);
    }

    public function test_only_the_owning_supervisor_can_publish(): void
    {
        $this->asUser($this->otherSup)->postJson($this->boardsUrl(), $this->payload())->assertNotFound();
        $this->asUser($this->member)->postJson($this->boardsUrl(), $this->payload())->assertForbidden();
        $this->asUser($this->expert)->postJson($this->boardsUrl(), $this->payload())->assertForbidden();

        $this->assertDatabaseCount('monthly_boards', 0);
    }

    public function test_members_read_boards_but_only_the_supervisor_sees_scores(): void
    {
        $id = $this->publish();

        $this->asUser($this->member)->getJson($this->boardsUrl())
            ->assertOk()->assertJsonCount(1, 'boards')->assertJsonPath('boards.0.entries_count', 2);
        $this->asUser($this->member)->getJson("/api/boards/$id")
            ->assertOk()->assertJsonPath('board.entries.0.rank', 1)->assertJsonMissingPath('board.entries.0.score');
        $this->asUser($this->sup)->getJson("/api/boards/$id")->assertJsonPath('board.entries.0.score', 9);

        $this->asUser($this->outsider)->getJson("/api/boards/$id")->assertNotFound();
        $this->asUser($this->outsider)->getJson($this->boardsUrl())->assertNotFound();
        $this->asUser($this->otherSup)->getJson("/api/boards/$id")->assertNotFound();
        $this->asUser($this->expert)->getJson("/api/boards/$id")->assertForbidden();
    }

    public function test_candidates_are_rated_posts_highest_first(): void
    {
        $url = '/api/rooms/'.$this->room->id.'/board-candidates?month=';

        $this->asUser($this->sup)->getJson($url.$this->month())
            ->assertOk()->assertJsonCount(2, 'candidates')
            ->assertJsonPath('candidates.0.post_id', $this->p1->id)
            ->assertJsonPath('candidates.0.score', 9);
        $this->asUser($this->sup)->getJson($url.now()->startOfMonth()->subMonths(2)->format('Y-m'))
            ->assertJsonCount(0, 'candidates');
        $this->asUser($this->sup)->getJson($url.'bad')->assertJsonValidationErrors('month');

        $this->asUser($this->member)->getJson($url.$this->month())->assertForbidden();
        $this->asUser($this->otherSup)->getJson($url.$this->month())->assertNotFound();
    }

    public function test_a_mistaken_board_can_be_deleted_and_published_again(): void
    {
        $id = $this->publish();

        $this->asUser($this->otherSup)->deleteJson("/api/boards/$id")->assertNotFound();
        $this->asUser($this->member)->deleteJson("/api/boards/$id")->assertForbidden();
        $this->asUser($this->sup)->deleteJson("/api/boards/$id")->assertOk();

        $this->assertDatabaseCount('monthly_boards', 0);
        $this->assertDatabaseCount('monthly_board_entries', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'board.deleted']);

        $this->publish();
    }

    public function test_a_removed_post_is_hidden_on_the_board(): void
    {
        $id = $this->publish();
        $this->p1->forceFill(['status' => 'removed'])->save();

        $this->asUser($this->member)->getJson("/api/boards/$id")
            ->assertJsonPath('board.entries.0.post.removed', true)
            ->assertJsonPath('board.entries.0.post.title', null);
    }
}