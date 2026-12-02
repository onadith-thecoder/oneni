<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GuardianConsent;
use App\Support\Audit;
use App\Support\Consent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuardianConsentController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $record = $this->find($token);

        if ($record->consented_at) {
            return response()->json(['status' => 'already_consented']);
        }
        if ($record->expires_at->isPast()) {
            return response()->json(['message' => 'This link has expired.', 'code' => 'expired'], 410);
        }

        return response()->json([
            'status' => 'waiting',
            'child_first_name' => $record->user->first_name,   // never the email
            'policy_version' => config('privacy.policy_version'),
            'expires_at' => $record->expires_at->toIso8601String(),
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $request->validate(['accept' => ['accepted']], [
            'accept.accepted' => 'You must confirm that you are the parent or legal guardian and agree.',
        ]);

        $record = $this->find($token);

        if ($record->consented_at) {
            return response()->json(['status' => 'already_consented']);
        }
        if ($record->expires_at->isPast()) {
            return response()->json(['message' => 'This link has expired.', 'code' => 'expired'], 410);
        }

        $record->consented_at = now();
        $record->save();

        Consent::record($record->user, Consent::PRIVACY, 'guardian');
        Audit::log('guardian.consented', $record->user, $record->user);

        return response()->json(['status' => 'consented', 'message' => 'Thank you. Your consent has been recorded.']);
    }

    private function find(string $token): GuardianConsent
    {
        // Only the hash is stored, so a database leak does not expose working links.
        return GuardianConsent::with('user')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();
    }
}