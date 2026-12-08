<?php

namespace Tests\Feature;

use App\Mail\PolicyUpdatedMail;
use App\Models\ConsentRecord;
use App\Models\PolicyAcknowledgement;
use App\Models\PolicyUpdate;
use App\Models\PolicyUpdateEmail;
use App\Models\User;
use App\Support\Consent;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Privacy Policy update notice (F9e): announce, popup status, "I agree" proof, emails, retention. */
class PolicyUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function person(string $role = 'student', array $attrs = []): User
    {
        return User::factory()->role($role)->create(array_merge(['account_status' => 'approved', 'email_verified_at' => now()], $attrs));
    }

    private function asUser(User $u): static
    {
        Sanctum::actingAs($u);

        return $this;
    }

    private function consented(User $u, $when): void
    {
        ConsentRecord::forceCreate([
            'user_id' => $u->id, 'purpose' => Consent::PRIVACY, 'policy_version' => config('privacy.policy_version'),
            'method' => 'signup', 'accepted_at' => $when,
        ]);
    }

    private function announce(string $summary = 'We added how reported chat messages are handled.'): PolicyUpdate
    {
        return PolicyUpdate::forceCreate([
            'policy_version' => '1.0', 'policy_reviewed' => '2026-12-08', 'summary' => $summary, 'announced_at' => now(),
        ]);
    }

    // ---------- status ----------

    public function test_nobody_sees_a_notice_until_an_update_is_announced(): void
    {
        $u = $this->person();
        $this->consented($u, now()->subDays(5));

        $this->asUser($u)->getJson('/api/policy/status')->assertOk()->assertJsonPath('needs_notice', false)->assertJsonPath('update', null);
    }

    public function test_an_announced_update_shows_for_approved_accounts_with_the_summary(): void
    {
        $u = $this->person();
        $this->consented($u, now()->subDays(5));
        $update = $this->announce();

        $this->asUser($u)->getJson('/api/policy/status')->assertOk()
            ->assertJsonPath('needs_notice', true)
            ->assertJsonPath('update.id', $update->id)
            ->assertJsonPath('update.reviewed', '2026-12-08')
            ->assertJsonPath('update.summary', 'We added how reported chat messages are handled.');
    }

    public function test_pending_accounts_are_not_shown_the_notice(): void
    {
        $this->announce();
        $pending = $this->person('student', ['account_status' => 'pending']);

        $this->asUser($pending)->getJson('/api/policy/status')->assertOk()->assertJsonPath('needs_notice', false);
    }

    public function test_guests_cannot_use_the_policy_routes(): void
    {
        $this->announce();

        $this->getJson('/api/policy/status')->assertUnauthorized();
        $this->postJson('/api/policy/acknowledge', ['update_id' => 1])->assertUnauthorized();
    }

    public function test_someone_who_accepted_the_policy_after_the_announcement_is_not_asked(): void
    {
        $this->announce();
        $newcomer = $this->person();
        $this->consented($newcomer, now()->addMinute());

        $this->asUser($newcomer)->getJson('/api/policy/status')->assertOk()->assertJsonPath('needs_notice', false);
    }

    // ---------- I agree ----------

    public function test_i_agree_is_saved_as_proof_logged_and_stops_the_notice(): void
    {
        $u = $this->person();
        $this->consented($u, now()->subDays(5));
        $update = $this->announce();

        $this->asUser($u)->withHeader('User-Agent', 'TestBrowser/1.0')
            ->postJson('/api/policy/acknowledge', ['update_id' => $update->id])->assertCreated();

        $row = PolicyAcknowledgement::firstOrFail();
        $this->assertSame($u->id, $row->user_id);
        $this->assertSame($update->id, $row->policy_update_id);
        $this->assertNotNull($row->ip_address);
        $this->assertSame('TestBrowser/1.0', $row->user_agent);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'policy.acknowledged')->where('user_id', $u->id)->count());
        $this->asUser($u)->getJson('/api/policy/status')->assertOk()->assertJsonPath('needs_notice', false);
    }

    public function test_pressing_i_agree_twice_saves_one_proof_and_one_log_line(): void
    {
        $u = $this->person();
        $update = $this->announce();

        $this->asUser($u)->postJson('/api/policy/acknowledge', ['update_id' => $update->id])->assertCreated();
        $this->asUser($u)->postJson('/api/policy/acknowledge', ['update_id' => $update->id])->assertOk();

        $this->assertSame(1, PolicyAcknowledgement::count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'policy.acknowledged')->count());
    }

    public function test_an_old_or_made_up_update_id_is_refused_and_nobody_can_agree_for_someone_else(): void
    {
        $u = $this->person();
        $old = $this->announce('Old change for the test.');
        $new = $this->announce('A newer change for the test.');

        $this->asUser($u)->postJson('/api/policy/acknowledge', ['update_id' => $old->id])->assertStatus(422);
        $this->asUser($u)->postJson('/api/policy/acknowledge', ['update_id' => 9999])->assertStatus(422);
        $this->asUser($u)->postJson('/api/policy/acknowledge', [])->assertStatus(422);
        $this->asUser($u)->postJson('/api/policy/acknowledge', ['update_id' => $new->id, 'user_id' => 999])->assertCreated();
        $this->assertSame($u->id, PolicyAcknowledgement::firstOrFail()->user_id); // the client cannot choose the user
    }

    public function test_a_pending_account_cannot_agree(): void
    {
        $update = $this->announce();
        $pending = $this->person('student', ['account_status' => 'pending']);

        $this->asUser($pending)->postJson('/api/policy/acknowledge', ['update_id' => $update->id])->assertForbidden();
        $this->assertSame(0, PolicyAcknowledgement::count());
    }

    // ---------- the announce command ----------

    public function test_announce_saves_the_update_and_emails_only_approved_verified_accounts(): void
    {
        Mail::fake();
        $a = $this->person();
        $b = $this->person('supervisor');
        $this->person('student', ['account_status' => 'pending']);
        $this->person('student', ['account_status' => 'suspended']);
        $this->person('student', ['email_verified_at' => null]);

        $this->artisan('policy:announce', ['--summary' => 'We added how reported chat messages are handled.'])->assertExitCode(0);

        $update = PolicyUpdate::firstOrFail();
        $this->assertSame('We added how reported chat messages are handled.', $update->summary);
        Mail::assertSent(PolicyUpdatedMail::class, 2);
        Mail::assertSent(PolicyUpdatedMail::class, fn ($m) => $m->hasTo($a->email) && str_contains($m->policyUrl, '/privacy'));
        Mail::assertSent(PolicyUpdatedMail::class, fn ($m) => $m->hasTo($b->email));
        $this->assertSame(2, PolicyUpdateEmail::count());
    }

    public function test_announce_needs_a_clean_summary_and_a_dry_run_changes_nothing(): void
    {
        Mail::fake();
        $this->person();

        $this->artisan('policy:announce')->assertExitCode(1);
        $this->artisan('policy:announce', ['--summary' => 'short'])->assertExitCode(1);
        $this->artisan('policy:announce', ['--summary' => 'Contains <b>tags</b> which are not allowed'])->assertExitCode(1);
        $this->artisan('policy:announce', ['--summary' => 'A fine summary of the change.', '--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, PolicyUpdate::count());
        Mail::assertNothingSent();
    }

    public function test_resume_emails_only_people_not_reached_yet(): void
    {
        Mail::fake();
        $a = $this->person();
        $b = $this->person();
        $update = $this->announce();
        PolicyUpdateEmail::forceCreate(['policy_update_id' => $update->id, 'user_id' => $a->id, 'sent_at' => now()]);

        $this->artisan('policy:announce', ['--resume' => true])->assertExitCode(0);

        Mail::assertSent(PolicyUpdatedMail::class, 1);
        Mail::assertSent(PolicyUpdatedMail::class, fn ($m) => $m->hasTo($b->email));
        $this->assertSame(1, PolicyUpdate::count());          // no new announcement
        $this->artisan('policy:announce', ['--resume' => true])->assertExitCode(0);
        Mail::assertSent(PolicyUpdatedMail::class, 1);        // still only the one: a third run sends nothing more
    }

    public function test_announce_makes_the_popup_start_for_a_logged_in_user(): void
    {
        Mail::fake();
        $u = $this->person();
        $this->consented($u, now()->subDay());
        $this->asUser($u)->getJson('/api/policy/status')->assertJsonPath('needs_notice', false);

        $this->artisan('policy:announce', ['--summary' => 'We added how reported chat messages are handled.'])->assertExitCode(0);

        $this->asUser($u)->getJson('/api/policy/status')->assertJsonPath('needs_notice', true);
    }

    // ---------- retention ----------

    public function test_the_purge_clears_old_ip_and_browser_details_but_keeps_the_proof(): void
    {
        $u = $this->person();
        $update = $this->announce();
        $old = PolicyAcknowledgement::forceCreate(['user_id' => $u->id, 'policy_update_id' => $update->id, 'accepted_at' => now()->subMonths(13), 'ip_address' => '10.0.0.1', 'user_agent' => 'Old']);
        $u2 = $this->person();
        $new = PolicyAcknowledgement::forceCreate(['user_id' => $u2->id, 'policy_update_id' => $update->id, 'accepted_at' => now()->subDays(3), 'ip_address' => '10.0.0.2', 'user_agent' => 'New']);

        $this->artisan('moderation:purge')->assertExitCode(0);

        $this->assertNull($old->fresh()->ip_address);
        $this->assertNull($old->fresh()->user_agent);
        $this->assertNotNull($old->fresh()->accepted_at);     // the proof stays
        $this->assertSame('10.0.0.2', $new->fresh()->ip_address);
    }
}
