<?php

return [
    // Admins cannot approve a user without a submitted video. Switched off in phpunit.xml.
    'video_required' => (bool) env('VERIFICATION_VIDEO_REQUIRED', true),

    'python' => env('PYTHON_BIN', 'python'),
    'script' => base_path('scripts/check_video.py'),

    'max_size_kb' => 25600,
    'challenge_minutes' => 15,
    'retention_days' => 30,
];