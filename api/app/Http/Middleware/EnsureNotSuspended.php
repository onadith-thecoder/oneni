<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->account_status === 'suspended') {
            $user->tokens()->delete();

            return response()->json([
                'message' => 'Your account is suspended. Please contact the administrator.',
                'code' => 'account_suspended',
            ], 403);
        }

        return $next($request);
    }
}