<?php

namespace App\Support;

use App\Models\ConsentRecord;
use App\Models\User;

class Consent
{
    public const PRIVACY = 'privacy_policy';
    public const FILES = 'verification_files';

    public static function record(User $user, string $purpose, string $method = 'signup'): ConsentRecord
    {
        return ConsentRecord::forceCreate([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'policy_version' => config('privacy.policy_version'),
            'method' => $method,
            'accepted_at' => now(),
        ]);
    }

    public static function hasCurrent(User $user, string $purpose): bool
    {
        return ConsentRecord::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->where('policy_version', config('privacy.policy_version'))
            ->whereNull('withdrawn_at')
            ->exists();
    }

    public static function withdraw(User $user, string $purpose): int
    {
        return ConsentRecord::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('withdrawn_at')
            ->update(['withdrawn_at' => now()]);
    }
}