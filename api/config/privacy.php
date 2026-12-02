<?php

return [
    'policy_version' => '1.0',
    'policy_reviewed' => '2026-12-01',
    'child_age_limit' => 16,          // PDPA s.56: a child is under 16
    'guardian_link_days' => 7,
    'audit_retention_months' => 12,
    // The React page that shows the guardian consent screen
    'guardian_page_url' => rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/').'/guardian-consent',
];