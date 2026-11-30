<?php

namespace Tests\Feature;

use App\Models\NewsUpdate;
use App\Models\PlatformReview;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->role('admin')->create();
    }

    private function review(User $user, string $status, int $rating): void
    {
        PlatformReview::forceCreate(['user_id' => $user->id, 'rating' => $rating, 'body' => 'A review of the platform.', 'status' => $status]);
    }

    private function news(bool $published, int $daysAgo = 0): void
    {
        NewsUpdate::forceCreate([
            'admin_id' => $this->admin->id,
            'title' => "News $daysAgo",
            'summary' => 'A short summary of this item.',
            'body' => 'The full text.',
            'published_at' => $published ? now()->subDays($daysAgo) : null,
        ]);
    }

    public function test_the_landing_page_is_public_and_shows_only_approved_content(): void
    {
        $s1 = User::factory()->role('student')->create();
        $s2 = User::factory()->role('student')->create();
        $sup = User::factory()->role('supervisor')->create();
        $expert = User::factory()->role('industry_expert')->create();
        $suspended = User::factory()->role('student')->status('suspended')->create();

        $this->review($s1, 'approved', 5);
        $this->review($s2, 'approved', 4);
        $this->review($sup, 'pending', 1);
        $this->review($expert, 'rejected', 1);
        $this->review($suspended, 'approved', 5); // its author is suspended, so it disappears

        foreach ([4, 3, 2, 1] as $days) {
            $this->news(true, $days);
        }
        $this->news(false, 9);

        $res = $this->getJson('/api/public/landing')->assertOk()
            ->assertJsonCount(3, 'news')                     // the 3 latest published
            ->assertJsonPath('news.0.title', 'News 1')
            ->assertJsonCount(2, 'reviews')
            ->assertJsonPath('reviews.0.display_name', $s2->display_name)
            ->assertJsonPath('reviews.0.role', 'student')
            ->assertJsonPath('stats.reviews_count', 2)
            ->assertJsonPath('stats.average_rating', 4.5);

        foreach ([$s1, $s2, $sup, $expert, $suspended] as $user) {
            $this->assertStringNotContainsString($user->email, $res->getContent());
        }
        $this->assertStringNotContainsString('institution', $res->getContent());
    }

    public function test_statistics_count_only_approved_members(): void
    {
        User::factory()->role('student')->count(2)->create();
        User::factory()->role('student')->status('pending')->create();
        User::factory()->role('student')->status('suspended')->create();
        User::factory()->role('supervisor')->create();
        User::factory()->role('industry_expert')->count(3)->create();

        $this->getJson('/api/public/landing')->assertOk()
            ->assertJsonPath('stats.students', 2)
            ->assertJsonPath('stats.supervisors', 1)
            ->assertJsonPath('stats.industry_experts', 3)
            ->assertJsonPath('stats.posts', 0);
    }

    public function test_an_empty_platform_still_returns_a_valid_page(): void
    {
        $this->getJson('/api/public/landing')->assertOk()
            ->assertJsonCount(0, 'news')
            ->assertJsonCount(0, 'reviews')
            ->assertJsonPath('stats.reviews_count', 0)
            ->assertJsonPath('stats.average_rating', null);
    }

    public function test_the_public_endpoints_are_throttled(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/public/landing')->assertOk();
        }

        $this->getJson('/api/public/landing')->assertStatus(429);
    }
}