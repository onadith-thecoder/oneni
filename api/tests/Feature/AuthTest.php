<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->defineTestRoutes();    
    }

    private function defineTestRoutes(): void
    {
        Route::prefix('api')->middleware(['api', 'auth:sanctum', 'not.suspended', 'approved'])->group(function () {
            foreach (['admin' => 'admin', 'supervisor' => 'supervisor', 'student' => 'student', 'industry-expert' => 'industry_expert'] as $path => $role) {
                Route::middleware('role:'.$role)->get("/probe/{$path}", fn () => response()->json(['ok' => true]));
            }
        });
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'role' => 'student',
            'first_name' => 'Nimal',
            'last_name' => 'Perera',
            'email' => 'nimal.test@example.com',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'institution_name' => 'Demo University',
            'institution_type' => 'university',
            'consent' => true,
            'consent_files' => true,
            'policy_version' => '1.0',
            'age_declaration' => '16_or_over',
        ], $override);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    public function test_register_creates_pending_user_and_token(): void
    {
        $this->postJson('/api/register', $this->payload(['email' => 'Nimal.Test@Example.com']))
            ->assertCreated()
            ->assertJsonPath('user.account_status', 'pending')
            ->assertJsonPath('user.role', 'student')
            ->assertJsonPath('user.display_name', 'Nimal P.')
            ->assertJsonStructure(['token', 'expires_at']);

        $user = User::where('email', 'nimal.test@example.com')->first();
        $this->assertNotNull($user->consent_accepted_at);
        $this->assertSame('16_or_over', $user->age_declaration);
        $this->assertNotSame('StrongPass123', $user->password);
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertNotNull(PersonalAccessToken::first()->expires_at);
    }

    public function test_register_never_allows_admin_role(): void
    {
        $this->postJson('/api/register', $this->payload(['role' => 'admin']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_register_ignores_client_sent_role_id_and_status(): void
    {
        $this->postJson('/api/register', $this->payload([
            'role_id' => 1,
            'account_status' => 'approved',
            'email_verified_at' => now()->toDateTimeString(),
        ]))->assertCreated();

        $user = User::where('email', 'nimal.test@example.com')->first();
        $this->assertSame('pending', $user->account_status);
        $this->assertSame('student', $user->role->name);
        $this->assertNull($user->email_verified_at);
    }

    public function test_register_validation_rules(): void
    {
        $this->postJson('/api/register', $this->payload(['consent' => false]))->assertJsonValidationErrors('consent');
        $this->postJson('/api/register', $this->payload(['password' => 'short1', 'password_confirmation' => 'short1']))
            ->assertJsonValidationErrors('password');
        $this->postJson('/api/register', $this->payload(['institution_type' => 'company']))
            ->assertJsonValidationErrors('institution_type');
        $this->postJson('/api/register', $this->payload(['first_name' => '<script>']))
            ->assertJsonValidationErrors('first_name');
    }

    public function test_login_success_returns_token_for_pending_user_too(): void
    {
        User::factory()->role('student')->status('pending')->create(['email' => 'p@example.com']);

        $this->postJson('/api/login', ['email' => 'P@example.com', 'password' => 'Password12345'])
            ->assertOk()
            ->assertJsonPath('user.account_status', 'pending')
            ->assertJsonStructure(['token', 'expires_at']);
    }

    public function test_login_failure_is_generic_and_audited(): void
    {
        User::factory()->create(['email' => 'real@example.com']);

        $wrongPassword = $this->postJson('/api/login', ['email' => 'real@example.com', 'password' => 'wrong'])
            ->assertStatus(401);
        $unknownEmail = $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertStatus(401);

        $this->assertSame($wrongPassword->json('message'), $unknownEmail->json('message'));
        $this->assertDatabaseCount('audit_logs', 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login.failed']);
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::factory()->status('suspended')->create(['email' => 's@example.com']);

        $this->postJson('/api/login', ['email' => 's@example.com', 'password' => 'Password12345'])
            ->assertForbidden()
            ->assertJsonPath('code', 'account_suspended');
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertStatus(401);
        }

        $this->postJson('/api/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);

        $this->withToken($token)->getJson('/api/me')->assertOk();
        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->app['auth']->forgetGuards(); // the test app caches the logged-in user between requests
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_suspending_a_user_kills_existing_tokens(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);
        $user->account_status = 'suspended';
        $user->save();

        $this->withToken($token)->getJson('/api/me')->assertForbidden();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_pending_and_rejected_users_are_blocked_from_feature_routes(): void
    {
        foreach (['pending', 'rejected'] as $status) {
            $user = User::factory()->role('supervisor')->status($status)->create();

            $this->withToken($this->tokenFor($user))->getJson('/api/probe/supervisor')
                ->assertForbidden()
                ->assertJsonPath('code', 'account_not_approved');
            $this->app['auth']->forgetGuards();
        }
    }

    public function test_student_cannot_reach_admin_or_supervisor_routes(): void
    {
        $student = User::factory()->role('student')->create();
        $token = $this->tokenFor($student);

        $this->withToken($token)->getJson('/api/probe/admin')->assertForbidden();
        $this->withToken($token)->getJson('/api/probe/supervisor')->assertForbidden();
        $this->withToken($token)->getJson('/api/probe/industry-expert')->assertForbidden();
        $this->withToken($token)->getJson('/api/probe/student')->assertOk();
    }

    public function test_each_role_reaches_only_its_own_probe(): void
    {
        foreach (['admin' => 'admin', 'supervisor' => 'supervisor', 'industry_expert' => 'industry-expert'] as $role => $path) {
            $user = User::factory()->role($role)->create();
            $this->withToken($this->tokenFor($user))->getJson("/api/probe/{$path}")->assertOk();
            $this->app['auth']->forgetGuards();
        }
    }
}