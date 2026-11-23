<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->account_status !== 'approved') {
            return response()->json([
                'message' => 'Your account is not approved.',
                'code' => 'account_not_approved',
                'account_status' => $user?->account_status,
            ], 403);
        }

        return $next($request);
    }
}