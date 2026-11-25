<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerificationDocument;
use App\Notifications\AccountReviewed;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->role('admin')->create();
    }

    private function token(User $user): string
    {
        return $user->createToken('t')->plainTextToken;
    }

    private function addDocument(User $user, string $type = 'course_letter'): VerificationDocument
    {
        $path = 'verification-documents/'.$user->id.'/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test');

        return VerificationDocument::forceCreate([
            'user_id' => $user->id, 'doc_type' => $type, 'file_path' => $path, 'status' => 'submitted',
        ]);
    }

    private function pendingStudent(bool $verified = true, bool $withDocument = true): User
    {
        $factory = User::factory()->role('student')->status('pending');
        $user = ($verified ? $factory : $factory->unverified())->create();
        if ($withDocument) {
            $this->addDocument($user);
        }

        return $user;
    }

    public function test_queue_lists_only_verified_pending_users(): void
    {
        $this->pendingStudent();
        $this->pendingStudent(verified: false);
        User::factory()->role('student')->create(); // already approved

        $this->withToken($this->token($this->admin))->getJson('/api/admin/verifications')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_unauthenticated_users_cannot_use_admin_endpoints(): void
    {
        $this->getJson('/api/admin/verifications')->assertUnauthorized();
    }

    public function test_students_and_supervisors_cannot_use_admin_endpoints(): void
    {
        $student = User::factory()->role('student')->create();
        $supervisor = User::factory()->role('supervisor')->create();
        $target = $this->pendingStudent();

        $this->withToken($this->token($student))->getJson('/api/admin/verifications')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token($supervisor))->postJson("/api/admin/users/{$target->id}/approve")->assertForbidden();
        $this->assertSame('pending', $target->fresh()->account_status);
    }

    public function test_admin_approves_an_account(): void
    {
        Notification::fake();
        $student = $this->pendingStudent();

        $this->withToken($this->token($this->admin))->postJson("/api/admin/users/{$student->id}/approve")
            ->assertOk()->assertJsonPath('user.account_status', 'approved');

        $student->refresh();
        $this->assertSame('approved', $student->account_status);
        $this->assertSame($this->admin->id, $student->reviewed_by);
        $this->assertNotNull($student->reviewed_at);
        $this->assertNotNull($student->documents()->first()->delete_after);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.approved']);
        Notification::assertSentTo($student, AccountReviewed::class);
    }

    public function test_approval_is_blocked_without_verified_email_or_documents_or_if_not_pending(): void
    {
        $token = $this->token($this->admin);
        $unverified = $this->pendingStudent(verified: false);
        $noDocs = $this->pendingStudent(withDocument: false);
        $approved = User::factory()->role('student')->create();

        $this->withToken($token)->postJson("/api/admin/users/{$unverified->id}/approve")->assertUnprocessable();
        $this->withToken($token)->postJson("/api/admin/users/{$noDocs->id}/approve")->assertUnprocessable();
        $this->withToken($token)->postJson("/api/admin/users/{$approved->id}/approve")->assertUnprocessable();
    }

    public function test_rejection_needs_a_reason_and_stores_it(): void
    {
        Notification::fake();
        $student = $this->pendingStudent();
        $token = $this->token($this->admin);

        $this->withToken($token)->postJson("/api/admin/users/{$student->id}/reject", [])
            ->assertJsonValidationErrors('reason');

        $this->withToken($token)->postJson("/api/admin/users/{$student->id}/reject", ['reason' => 'The photo is not readable.'])
            ->assertOk();

        $student->refresh();
        $this->assertSame('rejected', $student->account_status);
        $this->assertSame('The photo is not readable.', $student->rejection_reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.rejected']);
        Notification::assertSentTo($student, AccountReviewed::class);
    }

    public function test_admin_cannot_review_other_admins_or_themselves(): void
    {
        $otherAdmin = User::factory()->role('admin')->status('pending')->create();
        $token = $this->token($this->admin);

        $this->withToken($token)->postJson("/api/admin/users/{$otherAdmin->id}/approve")->assertForbidden();
        $this->withToken($token)->postJson("/api/admin/users/{$this->admin->id}/approve")->assertForbidden();
    }

    public function test_admin_can_open_a_document_and_the_view_is_audited(): void
    {
        $student = $this->pendingStudent();
        $document = $student->documents()->first();

        $this->withToken($this->token($this->admin))->get("/api/admin/documents/{$document->id}")
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertDatabaseHas('audit_logs', ['action' => 'document.viewed', 'target_id' => $document->id]);
    }

    public function test_a_student_cannot_open_documents_not_even_their_own(): void
    {
        $student = $this->pendingStudent();
        $document = $student->documents()->first();
        $student->account_status = 'approved';
        $student->save();

        $this->withToken($this->token($student))->get("/api/admin/documents/{$document->id}")->assertForbidden();
    }

    public function test_purge_command_deletes_only_expired_documents(): void
    {
        $user = User::factory()->role('student')->create();
        $expired = $this->addDocument($user);
        $expired->forceFill(['delete_after' => now()->subDay()->toDateString()])->save();
        $kept = $this->addDocument($user, 'university_id');
        $kept->forceFill(['delete_after' => now()->addDays(5)->toDateString()])->save();

        $this->artisan('documents:purge')->assertSuccessful();

        $this->assertDatabaseMissing('verification_documents', ['id' => $expired->id]);
        Storage::disk('local')->assertMissing($expired->file_path);
        $this->assertDatabaseHas('verification_documents', ['id' => $kept->id]);
        Storage::disk('local')->assertExists($kept->file_path);
    }
}