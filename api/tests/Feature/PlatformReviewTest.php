<?php

namespace Tests\Feature;

use App\Models\PlatformReview;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class PlatformReviewTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private const BODY = 'A clear and friendly place to share research.';

    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->role('admin')->create();
        $this->student = User::factory()->role('student')->create();
    }

    private function review(User $user, string $status = 'pending', int $rating = 5): PlatformReview
    {
        return PlatformReview::forceCreate(['user_id' => $user->id, 'rating' => $rating, 'body' => self::BODY, 'status' => $status]);
    }

    public function test_a_user_writes_and_edits_one_review(): void
    {
        $this->asUser($this->student)->putJson('/api/my-review', ['rating' => 5, 'body' => self::BODY])
            ->assertCreated()->assertJsonPath('review.status', 'pending');
        $this->asUser($this->student)->getJson('/api/my-review')->assertOk()->assertJsonPath('review.rating', 5);

        PlatformReview::first()->forceFill(['status' => 'approved'])->save();

        // editing an approved review sends it back for approval
        $this->asUser($this->student)->putJson('/api/my-review', ['rating' => 4, 'body' => 'Edited review about the platform.'])
            ->assertOk()->assertJsonPath('review.status', 'pending');

        $this->assertDatabaseCount('platform_reviews', 1);
    }

    public function test_review_validation(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // this test sends many requests on purpose

        $this->asUser($this->student);

        $this->putJson('/api/my-review', [])->assertJsonValidationErrors(['rating', 'body']);
        foreach ([0, 6, 'x', 3.5] as $bad) {
            $this->putJson('/api/my-review', ['rating' => $bad, 'body' => self::BODY])->assertJsonValidationErrors('rating');
        }
        $this->putJson('/api/my-review', ['rating' => 5, 'body' => 'short'])->assertJsonValidationErrors('body');
        $this->putJson('/api/my-review', ['rating' => 5, 'body' => '<script>alert(1)</script>'])->assertJsonValidationErrors('body');
        $this->putJson('/api/my-review', ['rating' => 5, 'body' => str_repeat('a', 601)])->assertJsonValidationErrors('body');

        $this->assertDatabaseCount('platform_reviews', 0);
    }

    public function test_only_approved_users_with_a_member_role_can_review(): void
    {
        $pending = User::factory()->role('student')->status('pending')->create();
        $data = ['rating' => 5, 'body' => self::BODY];

        $this->putJson('/api/my-review', $data)->assertUnauthorized();
        $this->asUser($pending)->putJson('/api/my-review', $data)->assertForbidden();
        $this->asUser($this->admin)->putJson('/api/my-review', $data)->assertForbidden();
        $this->asUser(User::factory()->role('industry_expert')->create())->putJson('/api/my-review', $data)->assertCreated();

        $this->assertDatabaseCount('platform_reviews', 1);
    }

    public function test_admin_approves_and_rejects_reviews(): void
    {
        $review = $this->review($this->student);

        $this->asUser($this->student)->getJson('/api/admin/reviews')->assertForbidden();

        $res = $this->asUser($this->admin)->getJson('/api/admin/reviews')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.display_name', $this->student->display_name);
        $this->assertStringNotContainsString($this->student->email, $res->getContent()); // no email for admins either

        $this->asUser($this->admin)->postJson("/api/admin/reviews/{$review->id}/approve")->assertOk()->assertJsonPath('review.status', 'approved');
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.approved']);
        $this->asUser($this->admin)->postJson("/api/admin/reviews/{$review->id}/approve")->assertUnprocessable(); // already approved

        $this->asUser($this->admin)->postJson("/api/admin/reviews/{$review->id}/reject")->assertOk();           // can be taken down later
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.rejected']);
        $this->asUser($this->admin)->postJson("/api/admin/reviews/{$review->id}/reject")->assertUnprocessable();
        $this->asUser($this->admin)->getJson('/api/admin/reviews?status=rejected')->assertJsonCount(1, 'data');
        $this->assertSame($this->admin->id, $review->fresh()->reviewed_by);
    }

    public function test_a_user_can_delete_their_review(): void
    {
        $this->review($this->student);

        $this->asUser($this->student)->deleteJson('/api/my-review')->assertOk();

        $this->asUser($this->student)->getJson('/api/my-review')->assertOk()->assertJsonPath('review', null);
        $this->assertDatabaseCount('platform_reviews', 0);
    }

    public function test_reviews_are_throttled(): void
    {
        $this->asUser($this->student);

        for ($i = 0; $i < 5; $i++) {
            $this->putJson('/api/my-review', ['rating' => 5, 'body' => self::BODY])->assertSuccessful();
        }

        $this->putJson('/api/my-review', ['rating' => 5, 'body' => self::BODY])->assertStatus(429);
    }
}