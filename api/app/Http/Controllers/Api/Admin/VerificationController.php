<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectAccountRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Models\VerificationDocument;
use App\Notifications\AccountReviewed;
use App\Support\Audit;
use App\Support\DocumentRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerificationController extends Controller
{
    /** Queue: pending accounts whose email is verified (oldest first, page size capped). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::with('role')
            ->where('account_status', 'pending')
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at')
            ->paginate(min((int) $request->query('per_page', 15), 50));

        return AdminUserResource::collection($users);
    }

    public function show(User $user): JsonResponse
    {
        Gate::authorize('review', $user);

        return response()->json(['user' => new AdminUserResource($user->load(['role', 'documents']))]);
    }

    public function document(Request $request, VerificationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $document);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        Audit::log('document.viewed', $request->user(), $document, ['owner_id' => $document->user_id]);

        return Storage::disk('local')->response($document->file_path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function approve(Request $request, User $user): JsonResponse
    {
        Gate::authorize('review', $user);
        abort_unless($user->account_status === 'pending', 422, 'Only pending accounts can be approved.');
        abort_if($user->email_verified_at === null, 422, 'The user has not verified their email yet.');
        abort_unless(DocumentRules::isComplete($user), 422, 'The required documents are missing.');

        $this->decide($request->user(), $user, 'approved', null);
        Audit::log('account.approved', $request->user(), $user);
        $user->notify(new AccountReviewed('approved'));

        return response()->json(['user' => new AdminUserResource($user->fresh(['role', 'documents']))]);
    }

    public function reject(RejectAccountRequest $request, User $user): JsonResponse
    {
        Gate::authorize('review', $user);
        abort_unless($user->account_status === 'pending', 422, 'Only pending accounts can be rejected.');

        $reason = $request->validated('reason');
        $this->decide($request->user(), $user, 'rejected', $reason);
        Audit::log('account.rejected', $request->user(), $user, ['reason' => $reason]);
        $user->notify(new AccountReviewed('rejected', $reason));

        return response()->json(['user' => new AdminUserResource($user->fresh(['role', 'documents']))]);
    }

    private function decide(User $admin, User $user, string $status, ?string $reason): void
    {
        DB::transaction(function () use ($admin, $user, $status, $reason) {
            $user->account_status = $status;
            $user->reviewed_by = $admin->id;
            $user->reviewed_at = now();
            $user->rejection_reason = $reason;
            $user->save();

            // documents are deleted 30 days after the decision
            $user->documents()->update([
                'status' => $status,
                'delete_after' => now()->addDays(30)->toDateString(),
            ]);
        });
    }
}