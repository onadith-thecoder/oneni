<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VerificationDocument;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    private function upload(User $user, string $type, UploadedFile $file)
    {
        return $this->withToken($user->createToken('t')->plainTextToken)
            ->post('/api/documents', ['doc_type' => $type, 'file' => $file]);
    }

    public function test_pending_student_can_upload_and_the_file_stays_private(): void
    {
        $user = User::factory()->role('student')->status('pending')->create();

        $this->upload($user, 'course_letter', UploadedFile::fake()->create('letter.pdf', 200, 'application/pdf'))
            ->assertCreated()
            ->assertJsonMissingPath('document.file_path');

        $document = VerificationDocument::first();
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertStringStartsWith('verification-documents/'.$user->id.'/', $document->file_path);
        $this->assertStringNotContainsString('letter', $document->file_path); // random name, not the client's
    }

    public function test_document_type_must_match_the_role(): void
    {
        $student = User::factory()->role('student')->status('pending')->create();

        $this->upload($student, 'appointment_letter', UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'))
            ->assertUnprocessable()->assertJsonValidationErrors('doc_type');
    }

    public function test_bad_file_types_and_big_files_are_rejected(): void
    {
        $user = User::factory()->role('student')->status('pending')->create();

        $this->upload($user, 'course_letter', UploadedFile::fake()->create('virus.exe', 100))
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload($user, 'course_letter', UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'))
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('verification_documents', 0);
    }

    public function test_approved_users_cannot_upload(): void
    {
        $user = User::factory()->role('student')->create();

        $this->upload($user, 'course_letter', UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'))
            ->assertForbidden();
    }

    public function test_rejected_user_who_uploads_again_goes_back_to_pending(): void
    {
        $user = User::factory()->role('student')->status('rejected')->create();

        $this->upload($user, 'course_letter', UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'))
            ->assertCreated();

        $this->assertSame('pending', $user->fresh()->account_status);
    }

    public function test_uploading_the_same_type_replaces_the_old_file(): void
    {
        $user = User::factory()->role('student')->status('pending')->create();

        $this->upload($user, 'course_letter', UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'));
        $oldPath = VerificationDocument::first()->file_path;
        $this->app['auth']->forgetGuards();
        $this->upload($user, 'course_letter', UploadedFile::fake()->create('b.pdf', 100, 'application/pdf'));

        $this->assertSame(1, VerificationDocument::count());
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_users_only_see_their_own_documents(): void
    {
        $mine = User::factory()->role('student')->status('pending')->create();
        $other = User::factory()->role('student')->status('pending')->create();
        VerificationDocument::forceCreate(['user_id' => $other->id, 'doc_type' => 'course_letter', 'file_path' => 'x/y.pdf', 'status' => 'submitted']);

        $this->withToken($mine->createToken('t')->plainTextToken)->getJson('/api/documents')
            ->assertOk()->assertJsonCount(0, 'documents');
    }
}