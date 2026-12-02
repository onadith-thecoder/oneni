<?php

namespace Tests\Feature;

use App\Mail\GuardianConsentMail;
use App\Models\User;
use App\Support\Consent;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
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

    private function minorPayload(array $override = []): array
    {
        return $this->payload(array_merge([
            'email' => 'minor@example.com',
            'institution_type' => 'school',
            'institution_name' => 'Demo College',
            'age_declaration' => 'under_16',
            'guardian_name' => 'Mrs Perera',
            'guardian_email' => 'guardian@example.com',
        ], $override));
    }

    /** Registers an under-16 student and returns the plain guardian token from the (faked) email. */
    private function registerMinor(): string
    {
        Mail::fake();
        $this->postJson('/api/register', $this->minorPayload())->assertCreated();

        $token = null;
        Mail::assertSent(GuardianConsentMail::class, function ($mail) use (&$token) {
            $token = Str::after($mail->url, 'token=');

            return $mail->hasTo('guardian@example.com');
        });

        return $token;
    }

    private function makeRoom(int $supervisorId, string $status = 'active'): int
    {
        return DB::table('rooms')->insertGetId([
            'supervisor_id' => $supervisorId,
            'name' => 'Test room',
            'institute' => 'Demo',
            'batch' => '2026',
            'subject' => 'Research',
            'room_code' => Str::upper(Str::random(8)),
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_policy_endpoint_returns_the_current_text(): void
    {
        $this->getJson('/api/privacy-policy')
            ->assertOk()
            ->assertJsonPath('version', '1.0')
            ->assertJsonStructure(['version', 'last_reviewed', 'markdown']);
    }

    public function test_register_stores_two_consent_records_with_the_policy_version(): void
    {
        $this->postJson('/api/register', $this->payload())->assertCreated();

        $user = User::where('email', 'nimal.test@example.com')->first();
        $this->assertSame('16_or_over', $user->age_declaration);
        $this->assertDatabaseHas('consent_records', [
            'user_id' => $user->id, 'purpose' => 'privacy_policy', 'policy_version' => '1.0', 'method' => 'signup',
        ]);
        $this->assertDatabaseHas('consent_records', [
            'user_id' => $user->id, 'purpose' => 'verification_files', 'policy_version' => '1.0',
        ]);
        $this->assertTrue(Consent::hasCurrent($user, Consent::PRIVACY));
        $this->assertTrue(Consent::hasCurrent($user, Consent::FILES));
    }

    public function test_register_rejects_missing_consent_wrong_version_and_missing_age(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->postJson('/api/register', $this->payload(['consent' => false]))->assertJsonValidationErrors('consent');
        $this->postJson('/api/register', $this->payload(['consent_files' => false]))->assertJsonValidationErrors('consent_files');
        $this->postJson('/api/register', $this->payload(['policy_version' => '0.9']))->assertJsonValidationErrors('policy_version');
        $this->postJson('/api/register', $this->payload(['age_declaration' => null]))->assertJsonValidationErrors('age_declaration');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_under_16_needs_guardian_details_and_must_be_a_student(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->postJson('/api/register', $this->payload(['age_declaration' => 'under_16']))
            ->assertJsonValidationErrors(['guardian_name', 'guardian_email']);

        $this->postJson('/api/register', $this->minorPayload(['role' => 'supervisor', 'institution_type' => 'university']))
            ->assertJsonValidationErrors('age_declaration');

        $this->postJson('/api/register', $this->minorPayload(['guardian_email' => 'minor@example.com']))
            ->assertJsonValidationErrors('guardian_email');

        // An adult who sends guardian fields anyway: they are ignored, nothing is stored
        $this->postJson('/api/register', $this->payload(['guardian_name' => 'X Y', 'guardian_email' => 'g@example.com']))
            ->assertCreated();
        $this->assertDatabaseCount('guardian_consents', 0);
    }

    public function test_under_16_registration_emails_a_link_and_stores_only_its_hash(): void
    {
        $token = $this->registerMinor();

        $row = DB::table('guardian_consents')->first();
        $this->assertSame(48, strlen($token));
        $this->assertSame(hash('sha256', $token), $row->token_hash);
        $this->assertNotSame($token, $row->token_hash);
        $this->assertNull($row->consented_at);
        $this->assertDatabaseHas('users', ['email' => 'minor@example.com', 'age_declaration' => 'under_16']);
    }

    public function test_guardian_can_view_and_consent_once_and_unknown_tokens_are_404(): void
    {
        $token = $this->registerMinor();

        $show = $this->getJson("/api/guardian-consent/{$token}")
            ->assertOk()
            ->assertJsonPath('status', 'waiting')
            ->assertJsonPath('child_first_name', 'Nimal');
        $this->assertStringNotContainsString('minor@example.com', $show->getContent());

        $this->postJson("/api/guardian-consent/{$token}", ['accept' => false])->assertJsonValidationErrors('accept');
        $this->postJson("/api/guardian-consent/{$token}", ['accept' => true])
            ->assertOk()->assertJsonPath('status', 'consented');
        $this->postJson("/api/guardian-consent/{$token}", ['accept' => true])
            ->assertOk()->assertJsonPath('status', 'already_consented');

        $this->assertDatabaseHas('consent_records', ['method' => 'guardian', 'purpose' => 'privacy_policy']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'guardian.consented']);

        $this->getJson('/api/guardian-consent/wrongtoken')->assertNotFound();
    }

    public function test_guardian_link_expires(): void
    {
        $token = $this->registerMinor();

        $this->travel(8)->days();

        $this->getJson("/api/guardian-consent/{$token}")->assertStatus(410)->assertJsonPath('code', 'expired');
        $this->postJson("/api/guardian-consent/{$token}", ['accept' => true])->assertStatus(410);
    }

    public function test_admin_cannot_approve_an_under_16_account_without_guardian_consent(): void
    {
        $admin = User::factory()->role('admin')->create();
        $minor = User::factory()->role('student')->status('pending')->create(['age_declaration' => 'under_16']);

        $this->withToken($admin->createToken('t')->plainTextToken)
            ->postJson("/api/admin/users/{$minor->id}/approve")
            ->assertStatus(422)
            ->assertJsonPath('message', 'The parent or guardian has not given consent yet.');

        $this->assertSame('pending', $minor->fresh()->account_status);
    }

    public function test_data_export_contains_my_data_and_nobody_elses(): void
    {
        $me = User::factory()->role('student')->create(['first_name' => 'Amal']);
        $other = User::factory()->role('student')->create();
        $roomId = $this->makeRoom(User::factory()->role('supervisor')->create()->id);
        DB::table('room_messages')->insert([
            ['room_id' => $roomId, 'user_id' => $me->id, 'message' => 'my-own-message', 'sent_at' => now()],
            ['room_id' => $roomId, 'user_id' => $other->id, 'message' => 'someone-elses-secret', 'sent_at' => now()],
        ]);
        Consent::record($me, Consent::PRIVACY);

        $response = $this->withToken($me->createToken('t')->plainTextToken)
            ->getJson('/api/me/data-export')
            ->assertOk()
            ->assertJsonPath('profile.first_name', 'Amal')
            ->assertJsonStructure(['profile', 'consents', 'verification_documents', 'posts', 'comments', 'messages']);

        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('my-own-message', $response->getContent());
        $this->assertStringNotContainsString('someone-elses-secret', $response->getContent());
        $this->assertStringNotContainsString('"password"', $response->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'data.exported']);
    }

    public function test_delete_needs_the_right_password_and_is_blocked_for_admins_and_active_rooms(): void
    {
        $student = User::factory()->role('student')->create();
        $this->withToken($student->createToken('t')->plainTextToken)
            ->deleteJson('/api/me', ['password' => 'wrong-password'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertNull($student->fresh()->deleted_at);

        $this->app['auth']->forgetGuards();
        $admin = User::factory()->role('admin')->create();
        $this->withToken($admin->createToken('t')->plainTextToken)
            ->deleteJson('/api/me', ['password' => 'Password12345'])
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $supervisor = User::factory()->role('supervisor')->create();
        $this->makeRoom($supervisor->id, 'active');
        $this->withToken($supervisor->createToken('t')->plainTextToken)
            ->deleteJson('/api/me', ['password' => 'Password12345'])
            ->assertStatus(422);
        $this->assertNull($supervisor->fresh()->deleted_at);
    }

    public function test_delete_account_erases_personal_data_but_keeps_consent_proof(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('verification/doc.jpg', 'x');

        $student = User::factory()->role('student')->create(['email' => 'erase.me@example.com']);
        $roomId = $this->makeRoom(User::factory()->role('supervisor')->create()->id);
        DB::table('room_members')->insert(['room_id' => $roomId, 'user_id' => $student->id]);
        DB::table('room_approved_emails')->insert(['room_id' => $roomId, 'email' => 'erase.me@example.com']);
        DB::table('room_messages')->insert(['room_id' => $roomId, 'user_id' => $student->id, 'message' => 'private words', 'sent_at' => now()]);
        DB::table('verification_documents')->insert([
            'user_id' => $student->id, 'doc_type' => 'university_id',
            'file_path' => 'verification/doc.jpg', 'status' => 'submitted', 'submitted_at' => now(),
        ]);
        Consent::record($student, Consent::PRIVACY);

        $token = $student->createToken('t')->plainTextToken;
        $this->withToken($token)
            ->deleteJson('/api/me', ['password' => 'Password12345', 'reason' => 'withdraw_consent'])
            ->assertOk();

        $fresh = $student->fresh();
        $this->assertSame('deleted-'.$student->id.'@deleted.invalid', $fresh->email);
        $this->assertSame('Deleted U.', $fresh->display_name);
        $this->assertNotNull($fresh->deleted_at);
        $this->assertSame(0, $fresh->tokens()->count());

        $this->assertDatabaseHas('room_messages', ['user_id' => $student->id, 'message' => '[deleted]']);
        $this->assertDatabaseMissing('room_messages', ['message' => 'private words']);
        $this->assertDatabaseMissing('room_members', ['user_id' => $student->id]);
        $this->assertDatabaseMissing('room_approved_emails', ['email' => 'erase.me@example.com']);
        $this->assertDatabaseMissing('verification_documents', ['user_id' => $student->id]);
        Storage::disk('local')->assertMissing('verification/doc.jpg');

        // consent proof is kept, but marked withdrawn
        $this->assertDatabaseHas('consent_records', ['user_id' => $student->id, 'purpose' => 'privacy_policy']);
        $this->assertFalse(Consent::hasCurrent($fresh, Consent::PRIVACY));
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.deleted']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'erase.me@example.com', 'password' => 'Password12345'])->assertStatus(401);
    }

    public function test_audit_purge_removes_only_logs_older_than_the_retention_period(): void
    {
        DB::table('audit_logs')->insert([
            ['action' => 'old.event', 'created_at' => now()->subMonths(13)],
            ['action' => 'recent.event', 'created_at' => now()->subMonths(2)],
        ]);

        $this->artisan('audit:purge')->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['action' => 'old.event']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'recent.event']);
    }
}