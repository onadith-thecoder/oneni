<?php

namespace Tests\Feature;

use App\Models\NewsUpdate;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $admin;
    private User $sup;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->role('admin')->create();
        $this->sup = User::factory()->role('supervisor')->create();
        $this->student = User::factory()->role('student')->create();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'ONENI pilot begins',
            'summary' => 'The first pilot rooms open this month.',
            'body' => "We are starting the pilot.\nThank you for joining.",
        ], $override);
    }

    private function news(bool $published, ?string $title = null, $publishedAt = null): NewsUpdate
    {
        return NewsUpdate::forceCreate([
            'admin_id' => $this->admin->id,
            'title' => $title ?? 'A news title',
            'summary' => 'A short summary of this item.',
            'body' => 'The full text of this news item.',
            'published_at' => $published ? ($publishedAt ?? now()) : null,
        ]);
    }

    public function test_news_goes_from_draft_to_public_and_back(): void
    {
        $this->getJson('/api/public/news')->assertOk()->assertJsonCount(0, 'data'); // no login needed

        $id = $this->asUser($this->admin)->postJson('/api/admin/news', $this->payload())
            ->assertCreated()->assertJsonPath('news.status', 'draft')->json('news.id');
        $this->assertDatabaseHas('audit_logs', ['action' => 'news.created']);

        $this->getJson('/api/public/news')->assertJsonCount(0, 'data');        // still a draft
        $this->getJson("/api/public/news/$id")->assertNotFound();

        $this->putJson("/api/admin/news/$id", $this->payload(['title' => 'Pilot update']))
            ->assertOk()->assertJsonPath('news.title', 'Pilot update');

        $this->postJson("/api/admin/news/$id/publish")->assertOk()->assertJsonPath('news.status', 'published');
        $this->assertDatabaseHas('audit_logs', ['action' => 'news.published']);

        $this->getJson('/api/public/news')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Pilot update')
            ->assertJsonMissingPath('data.0.status')
            ->assertJsonMissingPath('data.0.body');
        $this->getJson("/api/public/news/$id")->assertOk()->assertJsonPath('news.body', $this->payload()['body']);

        $this->postJson("/api/admin/news/$id/unpublish")->assertOk();
        $this->getJson("/api/public/news/$id")->assertNotFound();

        $this->deleteJson("/api/admin/news/$id")->assertOk();
        $this->assertDatabaseCount('news_updates', 0);
    }

    public function test_news_validation_and_permissions(): void
    {
        $this->postJson('/api/admin/news', $this->payload())->assertUnauthorized();

        $this->asUser($this->student)->postJson('/api/admin/news', $this->payload())->assertForbidden();
        $this->asUser($this->sup)->postJson('/api/admin/news', $this->payload())->assertForbidden();

        $this->asUser($this->admin);
        $this->postJson('/api/admin/news', [])->assertJsonValidationErrors(['title', 'summary', 'body']);
        $this->postJson('/api/admin/news', $this->payload(['title' => '<b>Hi</b> there']))->assertJsonValidationErrors('title');
        $this->postJson('/api/admin/news', $this->payload(['summary' => str_repeat('a', 301)]))->assertJsonValidationErrors('summary');
        $this->postJson('/api/admin/news', $this->payload(['body' => str_repeat('a', 5001)]))->assertJsonValidationErrors('body');

        $this->assertDatabaseCount('news_updates', 0);
    }

    public function test_publish_and_unpublish_rules(): void
    {
        $draft = $this->news(false);
        $this->asUser($this->admin);

        $this->postJson("/api/admin/news/{$draft->id}/unpublish")->assertUnprocessable(); // not published
        $this->postJson("/api/admin/news/{$draft->id}/publish")->assertOk();
        $this->postJson("/api/admin/news/{$draft->id}/publish")->assertUnprocessable();   // already published
    }

    public function test_public_news_is_newest_first(): void
    {
        $this->news(true, 'Oldest', now()->subDays(3));
        $this->news(true, 'Newest', now()->subDay());
        $this->news(true, 'Middle', now()->subDays(2));
        $this->news(false, 'Hidden draft');

        $this->getJson('/api/public/news')
            ->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.title', 'Newest')
            ->assertJsonPath('data.2.title', 'Oldest');
    }

    public function test_admin_list_includes_drafts(): void
    {
        $this->news(false);
        $this->news(true);

        $this->asUser($this->admin)->getJson('/api/admin/news')->assertOk()->assertJsonCount(2, 'data');
        $this->asUser($this->admin)->getJson('/api/admin/news?status=draft')->assertJsonCount(1, 'data');
        $this->asUser($this->student)->getJson('/api/admin/news')->assertForbidden();
    }
}