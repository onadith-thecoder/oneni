<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PolicyAcknowledgement;
use App\Support\Audit;
use App\Support\PolicyNotice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PolicyNoticeController extends Controller
{
    /** Does this person need to see the notice? The web app asks when it opens, on focus and every two minutes. */
    public function status(Request $request): JsonResponse
    {
        $update = PolicyNotice::latest();
        $needs = PolicyNotice::needs($request->user(), $update);

        return response()->json([
            'needs_notice' => $needs,
            'update' => $needs ? [
                'id' => $update->id,
                'version' => $update->policy_version,
                'reviewed' => $update->policy_reviewed->toDateString(),
                'summary' => $update->summary,
                'announced_at' => $update->announced_at,
            ] : null,
        ]);
    }

    /** "I agree". Saved as proof and written to the audit log. Pressing it twice is harmless. */
    public function acknowledge(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['update_id' => ['required', 'integer']]);

        $update = PolicyNotice::latest();
        abort_unless($update && $update->id === (int) $data['update_id'], 422, 'This notice is out of date. Please reload the page.');
        abort_unless($user->account_status === 'approved', 403, 'Only approved accounts can do this.');

        $already = PolicyAcknowledgement::where(['user_id' => $user->id, 'policy_update_id' => $update->id])->exists();

        if (! $already) {
            try {
                PolicyAcknowledgement::forceCreate([
                    'user_id' => $user->id,
                    'policy_update_id' => $update->id,
                    'accepted_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                ]);
            } catch (UniqueConstraintViolationException) {
                $already = true; // a double click
            }
        }

        if (! $already) {
            Audit::log('policy.acknowledged', $user, $user, [
                'policy_update_id' => $update->id,
                'policy_version' => $update->policy_version,
                'policy_reviewed' => $update->policy_reviewed->toDateString(),
            ]);
        }

        return response()->json(['message' => 'Thank you. Your agreement was recorded.'], $already ? 200 : 201);
    }
}
