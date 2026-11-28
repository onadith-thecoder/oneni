<?php

namespace Tests\Feature;

use App\Models\ContactRequest;
use App\Models\Post;
use App\Models\Repost;
use App\Models\Room;
use App\Models\User;
use App\Notifications\ContactAnswered;
use App\Notifications\ContactRequested;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;
use App\Notifications\ContactApproved;
use App\Notifications\PostRecognised;

class ContactRequestTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private const MESSAGE = 'We would like to discuss an internship on your research.';

    private User $sup;
    private User $otherSup;
    private User $author;
    private User $expert;
    private Room $room;
    private Post $post;
    private Repost $repost;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->sup = User::factory()->role('supervisor')->create();
        $this->otherSup = User::factory()->role('supervisor')->create();
        $this->author = User::factory()->role('student')->create();
        $this->expert = User::factory()->role('industry_expert')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->members()->attach($this->author->id);
        $this->post = $this->makePost($this->room, $this->author);
        $this->repost = $this->makeRepost($this->post, $this->sup);
    }

    private function url(?Post $post = null): string
    {
        return '/api/public/posts/'.($post ?? $this->post)->id.'/contact-requests';
    }

    private function makeRequest(): ContactRequest
    {
        return ContactRequest::forceCreate([
            'repost_id' => $this->repost->id, 'requester_id' => $this->expert->id,
            'supervisor_id' => $this->sup->id, 'message' => self::MESSAGE, 'status' => 'pending',
        ]);
    }

    public function test_expert_sends_a_request_and_the_supervisor_is_told_without_details(): void
    {
        Notification::fake();

        $res = $this->asUser($this->expert)->postJson($this->url(), ['message' => self::MESSAGE])
            ->assertCreated()->assertJsonPath('contact_request.status', 'pending');

        Notification::assertSentTo($this->sup, ContactRequested::class);
                Notification::assertSentTo($this->author, PostRecognised::class, function ($n) {
            $text = implode(' ', $n->toMail($this->author)->introLines);

            return ! str_contains($text, $this->expert->email)
                && ! str_contains($text, self::MESSAGE)
                && ! str_contains($text, $this->sup->email);
        });
        $this->assertDatabaseHas('contact_requests', ['requester_id' => $this->expert->id, 'supervisor_id' => $this->sup->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'contact.requested']);
        $this->assertStringNotContainsString($this->expert->email, $res->getContent());
        $this->assertStringNotContainsString($this->sup->email, $res->getContent());

    }

    public function test_duplicates_and_bad_messages_are_rejected(): void
    {
        Notification::fake();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->asUser($this->expert);

        $this->postJson($this->url(), ['message' => self::MESSAGE])->assertCreated();
        $this->postJson($this->url(), ['message' => self::MESSAGE])->assertUnprocessable(); // one per post
        $this->postJson($this->url(), ['message' => 'hi'])->assertJsonValidationErrors('message');
        $this->postJson($this->url(), ['message' => str_repeat('<b>x</b>', 10)])->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('contact_requests', 1);

                Notification::assertSentToTimes($this->author, PostRecognised::class, 1); // a rejected duplicate sends nothing
    }

    public function test_only_experts_can_send_and_only_for_reposted_posts(): void
    {
        Notification::fake();
        $plain = $this->makePost($this->room, $this->author, 'Private one');

        $this->asUser($this->author)->postJson($this->url(), ['message' => self::MESSAGE])->assertForbidden();
        $this->asUser($this->sup)->postJson($this->url(), ['message' => self::MESSAGE])->assertForbidden();
        $this->asUser($this->expert)->postJson($this->url($plain), ['message' => self::MESSAGE])->assertNotFound();

        $this->assertDatabaseCount('contact_requests', 0);
    }

    public function test_contact_requests_are_throttled(): void
    {
        Notification::fake();
        $this->asUser($this->expert);

        for ($i = 0; $i < 5; $i++) {
            $post = $this->makePost($this->room, $this->author, "Post $i");
            $this->makeRepost($post, $this->sup);
            $this->postJson($this->url($post), ['message' => self::MESSAGE])->assertCreated();
        }

        $sixth = $this->makePost($this->room, $this->author, 'Post 6');
        $this->makeRepost($sixth, $this->sup);
        $this->postJson($this->url($sixth), ['message' => self::MESSAGE])->assertStatus(429);
    }

    public function test_lists_are_private_and_emails_are_hidden_while_pending(): void
    {
        $this->makeRequest();

        $res = $this->asUser($this->sup)->getJson('/api/contact-requests')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.requester.display_name', $this->expert->display_name);
        $this->assertStringNotContainsString($this->expert->email, $res->getContent());

        $this->asUser($this->otherSup)->getJson('/api/contact-requests')->assertJsonCount(0, 'data');
        $this->asUser($this->expert)->getJson('/api/contact-requests')->assertJsonCount(1, 'data');
        $this->asUser($this->author)->getJson('/api/contact-requests')->assertForbidden();
        $this->asUser($this->sup)->getJson('/api/contact-requests?status=accepted')->assertJsonCount(0, 'data');
    }

    public function test_accepting_reveals_the_emails_to_the_other_side(): void
    {
        Notification::fake();
        $request = $this->makeRequest();

        $this->asUser($this->sup)->postJson("/api/contact-requests/{$request->id}/accept")
            ->assertOk()->assertJsonPath('contact_request.status', 'accepted')
            ->assertJsonPath('contact_request.requester.email', $this->expert->email);

        $this->asUser($this->expert)->getJson('/api/contact-requests')
            ->assertJsonPath('data.0.supervisor.email', $this->sup->email);
        Notification::assertSentTo($this->expert, ContactAnswered::class);

                Notification::assertSentTo($this->author, ContactApproved::class);

        $this->assertNotNull($request->fresh()->responded_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'contact.accepted']);
    }

    public function test_declining_keeps_the_emails_hidden(): void
    {
        Notification::fake();
        $request = $this->makeRequest();

        $this->asUser($this->sup)->postJson("/api/contact-requests/{$request->id}/decline")
            ->assertOk()->assertJsonPath('contact_request.status', 'declined')
            ->assertJsonMissingPath('contact_request.requester.email');

        $this->asUser($this->expert)->getJson('/api/contact-requests')->assertJsonMissingPath('data.0.supervisor.email');
                Notification::assertNotSentTo($this->author, ContactApproved::class);
    }

    public function test_a_request_can_only_be_answered_once(): void
    {
        Notification::fake();
        $request = $this->makeRequest();

        $this->asUser($this->sup)->postJson("/api/contact-requests/{$request->id}/accept")->assertOk();
        $this->asUser($this->sup)->postJson("/api/contact-requests/{$request->id}/decline")->assertUnprocessable();

        $this->assertSame('accepted', $request->fresh()->status);
    }

    public function test_only_the_addressed_supervisor_can_answer(): void
    {
        $request = $this->makeRequest();
        $url = "/api/contact-requests/{$request->id}/accept";

        $this->asUser($this->otherSup)->postJson($url)->assertNotFound();
        $this->asUser($this->expert)->postJson($url)->assertForbidden();
        $this->asUser($this->author)->postJson($url)->assertForbidden();

        $this->assertSame('pending', $request->fresh()->status);
    }
}