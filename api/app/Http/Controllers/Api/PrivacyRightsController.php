<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\VerificationDocument;
use App\Models\VerificationVideo;
use App\Support\Audit;
use App\Support\Consent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrivacyRightsController extends Controller
{
    /** Right of access: everything ONENI holds about the logged-in user, as a downloadable JSON file. */
    public function export(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'guardianConsent']);
        $id = $user->id;

        $data = [
            'exported_at' => now()->toIso8601String(),
            'policy_version' => config('privacy.policy_version'),
            'profile' => [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'role' => $user->role?->name,
                'institution_name' => $user->institution_name,
                'institution_type' => $user->institution_type,
                'age_declaration' => $user->age_declaration,
                'account_status' => $user->account_status,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
            ],
            'consents' => $user->consents()->orderBy('id')
                ->get(['purpose', 'policy_version', 'method', 'accepted_at', 'withdrawn_at']),
            'guardian_consent' => $user->guardianConsent ? [
                'guardian_name' => $user->guardianConsent->guardian_name,
                'guardian_email' => $user->guardianConsent->guardian_email,
                'consented_at' => $user->guardianConsent->consented_at,
            ] : null,
            'verification_documents' => VerificationDocument::where('user_id', $id)
                ->get(['doc_type', 'status', 'submitted_at', 'delete_after']),
            'verification_video' => VerificationVideo::where('user_id', $id)
                ->first(['status', 'consent_at', 'submitted_at']),
            'rooms_joined' => $user->joinedRooms()->get()
                ->map(fn ($r) => ['room' => $r->name, 'joined_at' => $r->pivot->joined_at]),
            'rooms_owned' => Room::where('supervisor_id', $id)->get(['name', 'status']),
            'posts' => DB::table('posts')
                ->leftJoin('post_versions', 'posts.current_version_id', '=', 'post_versions.id')
                ->where('posts.author_id', $id)
                ->get(['posts.id', 'posts.room_id', 'posts.status', 'posts.created_at',
                    'post_versions.title', 'post_versions.short_description']),
            'comments' => DB::table('comments')->where('user_id', $id)
                ->get(['id', 'post_id', 'body', 'visibility', 'created_at']),
            'messages' => DB::table('room_messages')->where('user_id', $id)
                ->get(['id', 'room_id', 'message', 'sent_at']),
            'likes_given' => DB::table('post_likes')->where('user_id', $id)->count(),
            'platform_reviews' => DB::table('platform_reviews')->where('user_id', $id)
                ->get(['rating', 'body', 'status', 'created_at']),
            'reports_made' => DB::table('reports')->where('reporter_id', $id)
                ->get(['target_type', 'target_id', 'reason', 'status', 'created_at']),
            'contact_requests_sent' => DB::table('contact_requests')->where('requester_id', $id)
                ->get(['message', 'status', 'created_at', 'responded_at']),
            'paper_submissions' => DB::table('paper_submissions')->where('student_id', $id)
                ->get(['post_id', 'method', 'file_name', 'drive_link', 'sent_at', 'delivery_status']),
            'recent_activity' => DB::table('audit_logs')->where('user_id', $id)
                ->latest('id')->limit(200)->get(['action', 'ip_address', 'created_at']),
        ];

        Audit::log('data.exported', $user, $user);

        return response()->json($data)->withHeaders([
            'Content-Disposition' => 'attachment; filename="oneni-my-data.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Right to erasure and withdrawal of consent: closes the account and erases personal data. */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'reason' => ['nullable', Rule::in(['delete_account', 'withdraw_consent'])],
        ]);

        $user = $request->user()->loadMissing('role');

        abort_if($user->role?->name === 'admin', 403, 'The admin account cannot be closed here.');

        if (! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => 'The password is incorrect.']);
        }

        abort_if(
            $user->ownedRooms()->where('status', 'active')->exists(),
            422,
            'Archive your active rooms before closing your account.'
        );

        $reason = $request->input('reason', 'delete_account');
        $oldEmail = $user->email;
        $docPaths = VerificationDocument::where('user_id', $user->id)->pluck('file_path')->all();
        $videoPath = VerificationVideo::where('user_id', $user->id)->value('path');

        DB::transaction(function () use ($user, $oldEmail) {
            Consent::withdraw($user, Consent::PRIVACY);
            Consent::withdraw($user, Consent::FILES);

            // Content is blanked, not deleted, so other people's threads stay readable.
            DB::table('room_messages')->where('user_id', $user->id)->update(['message' => '[deleted]']);
            DB::table('comments')->where('user_id', $user->id)->update(['body' => '[deleted]']);
            DB::table('posts')->where('author_id', $user->id)->update(['status' => 'removed']);

            foreach ([
                'post_likes' => 'user_id',
                'platform_reviews' => 'user_id',
                'reports' => 'reporter_id',
                'room_members' => 'user_id',
                'guardian_consents' => 'user_id',
                'verification_documents' => 'user_id',
                'verification_videos' => 'user_id',
            ] as $table => $column) {
                DB::table($table)->where($column, $user->id)->delete();
            }
            DB::table('room_approved_emails')->where('email', $oldEmail)->delete();
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();

            $user->tokens()->delete();

            $user->forceFill([
                'first_name' => 'Deleted',
                'last_name' => 'User',
                'email' => 'deleted-'.$user->id.'@deleted.invalid',
                'password' => Str::random(40),      // hashed by the model cast; nobody knows it
                'institution_name' => 'Removed',
                'profile_photo_path' => null,
                'email_verified_at' => null,
                'account_status' => 'suspended',
                'deleted_at' => now(),
            ])->save();
        });

        // Files are removed after the database change succeeded.
        Storage::disk('local')->delete(array_values(array_filter([...$docPaths, $videoPath])));

        Audit::log('account.deleted', $user, $user, ['reason' => $reason]);

        return response()->json(['message' => 'Your account has been closed and your personal data erased.']);
    }
}