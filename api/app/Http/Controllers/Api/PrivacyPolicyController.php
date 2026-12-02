<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PrivacyPolicyController extends Controller
{
    public function show(): JsonResponse
    {
        $version = config('privacy.policy_version');
        $path = resource_path("privacy/policy-{$version}.md");

        abort_unless(is_file($path), 404);

        return response()->json([
            'version' => $version,
            'last_reviewed' => config('privacy.policy_reviewed'),
            'markdown' => file_get_contents($path),
        ])->header('Cache-Control', 'public, max-age=3600');
    }
}