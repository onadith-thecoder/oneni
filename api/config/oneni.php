<?php

return [
    // Where people write to ask for a review of a removed message. Set PRIVACY_EMAIL in .env.
    'privacy_email' => env('PRIVACY_EMAIL'),

    // How long moderation data is kept (days). Matches the Privacy Policy, section 6.
    'report_text_days_after_close' => 30,
    'report_months_after_close' => 12,
];
