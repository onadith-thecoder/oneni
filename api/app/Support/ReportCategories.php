<?php

namespace App\Support;

/** The reasons a chat message can be reported (and removed) for. Keys match web/src/lib/moderation.js. */
final class ReportCategories
{
    public const LABELS = [
        'harassment' => 'Bullying or harassment',
        'inappropriate' => 'Inappropriate or unsafe',
        'spam' => 'Spam or advertising',
        'child_safety' => 'Child safety concern',
        'other' => 'Something else',
    ];

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(?string $key): string
    {
        return self::LABELS[$key] ?? 'Not given';
    }
}
