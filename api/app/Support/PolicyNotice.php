<?php

namespace App\Support;

use App\Models\ConsentRecord;
use App\Models\PolicyAcknowledgement;
use App\Models\PolicyUpdate;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Decides who must be shown the "Privacy Policy was updated" notice. */
final class PolicyNotice
{
    public static function latest(): ?PolicyUpdate
    {
        return PolicyUpdate::orderByDesc('id')->first();
    }

    /**
     * True when an update was announced and this approved person has not agreed to it yet.
     * Someone who accepted the policy at registration AFTER the announcement already saw the new text.
     */
    public static function needs(User $user, ?PolicyUpdate $update): bool
    {
        if (! $update || $user->account_status !== 'approved') {
            return false;
        }

        if (PolicyAcknowledgement::where(['user_id' => $user->id, 'policy_update_id' => $update->id])->exists()) {
            return false;
        }

        $lastConsent = ConsentRecord::where('user_id', $user->id)
            ->where('purpose', Consent::PRIVACY)
            ->whereNull('withdrawn_at')
            ->max('accepted_at');

        return ! $lastConsent || Carbon::parse($lastConsent)->lt($update->announced_at);
    }
}
