<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    /** Never pass passwords, tokens or ID images in $meta. */
    public static function log(string $action, ?User $user = null, ?Model $target = null, array $meta = []): void
    {
        AuditLog::forceCreate([
            'user_id' => $user?->id,
            'action' => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'ip_address' => request()->ip(),
            'metadata' => $meta ?: null,
        ]);
    }
}