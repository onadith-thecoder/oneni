<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordChanged;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_forgot_password_is_generic_and_only_sends_to_real_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'real@example.com']);

        $known = $this->postJson('/api/forgot-password', ['email' => 'real@example.com'])->assertOk();
        $unknown = $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk();

        $this->assertSame($known->json('message'), $unknown->json('message'));
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_suspended_accounts_get_no_reset_email_and_cannot_reset(): void
    {
        Notification::fake();
        $user = User::factory()->status('suspended')->create(['email' => 's@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 's@example.com'])->assertOk();
        Notification::assertNothingSent();

        $token = Password::createToken($user);
        $this->postJson('/api/reset-password', [
            'token' => $token, 'email' => 's@example.com',
            'password' => 'NewStrongPass123', 'password_confirmation' => 'NewStrongPass123',
        ])->assertUnprocessable();
    }

    public function test_reset_changes_password_revokes_tokens_and_is_single_use(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'r@example.com']);
        $user->createToken('old');
        $token = Password::createToken($user);
        $payload = [
            'token' => $token, 'email' => 'r@example.com',
            'password' => 'NewStrongPass123', 'password_confirmation' => 'NewStrongPass123',
        ];

        $this->postJson('/api/reset-password', $payload)->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        Notification::assertSentTo($user, PasswordChanged::class);
        $this->postJson('/api/login', ['email' => 'r@example.com', 'password' => 'NewStrongPass123'])->assertOk();
        $this->postJson('/api/reset-password', $payload)->assertUnprocessable(); // token already used
    }

    public function test_reset_with_a_bad_token_fails(): void
    {
        User::factory()->create(['email' => 'b@example.com']);

        $this->postJson('/api/reset-password', [
            'token' => 'not-a-real-token', 'email' => 'b@example.com',
            'password' => 'NewStrongPass123', 'password_confirmation' => 'NewStrongPass123',
        ])->assertUnprocessable();
    }

    public function test_change_password_requires_current_password_and_keeps_only_this_device(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $thisDevice = $user->createToken('this')->plainTextToken;
        $otherDevice = $user->createToken('other')->plainTextToken;

        $this->withToken($thisDevice)->postJson('/api/change-password', [
            'current_password' => 'wrong', 'password' => 'BrandNewPass123', 'password_confirmation' => 'BrandNewPass123',
        ])->assertUnprocessable();

        $this->withToken($thisDevice)->postJson('/api/change-password', [
            'current_password' => 'Password12345', 'password' => 'BrandNewPass123', 'password_confirmation' => 'BrandNewPass123',
        ])->assertOk();

        $this->assertSame(1, $user->tokens()->count());
        Notification::assertSentTo($user, PasswordChanged::class);

        $this->app['auth']->forgetGuards();
        $this->withToken($otherDevice)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_change_password_rejects_weak_or_unchanged_passwords(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/change-password', [
            'current_password' => 'Password12345', 'password' => 'short1', 'password_confirmation' => 'short1',
        ])->assertJsonValidationErrors('password');

        $this->withToken($token)->postJson('/api/change-password', [
            'current_password' => 'Password12345', 'password' => 'Password12345', 'password_confirmation' => 'Password12345',
        ])->assertJsonValidationErrors('password');
    }
}