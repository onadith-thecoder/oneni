<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function signedUrl(User $user, ?string $hash = null, $expires = null): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            $expires ?? now()->addMinutes(60),
            ['id' => $user->id, 'hash' => $hash ?? sha1($user->email)]
        );
    }

    public function test_registration_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'role' => 'student', 'first_name' => 'Nimal', 'last_name' => 'Perera',
            'email' => 'nimal.verify@example.com',
            'password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123',
            'institution_name' => 'Demo University', 'institution_type' => 'university', 'consent' => true,
            'consent_files' => true, 'policy_version' => '1.0', 'age_declaration' => '16_or_over',
        ])->assertCreated()->assertJsonPath('user.email_verified', false);

        Notification::assertSentTo(User::first(), VerifyEmail::class);
    }

    public function test_valid_link_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->role('student')->status('pending')->create();

        $this->get($this->signedUrl($user))->assertRedirect();

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'email.verified']);
    }

    public function test_tampered_wrong_hash_and_expired_links_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->getJson($this->signedUrl($user).'x')->assertForbidden();
        $this->getJson($this->signedUrl($user, 'wronghash'))->assertForbidden();
        $this->getJson($this->signedUrl($user, null, now()->subMinute()))->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_user_can_request_a_new_link_and_verified_users_do_not_get_one(): void
    {
        Notification::fake();
        $unverified = User::factory()->unverified()->create();

        $this->withToken($unverified->createToken('t')->plainTextToken)
            ->postJson('/api/email/verification-notification')->assertOk();
        Notification::assertSentTo($unverified, VerifyEmail::class);

        $this->app['auth']->forgetGuards();
        $verified = User::factory()->create();
        $this->withToken($verified->createToken('t')->plainTextToken)
            ->postJson('/api/email/verification-notification')->assertOk();
        Notification::assertNotSentTo($verified, VerifyEmail::class);
    }
}