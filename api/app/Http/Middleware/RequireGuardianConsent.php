<?php

namespace App\Http\Middleware;

use App\Models\GuardianConsent;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireGuardianConsent
{
    public function handle(Request $request, Closure $next): Response
    {
        $target = $request->route('user');
        $user = $target instanceof User ? $target : User::find((int) $target);

        if ($user && $user->isMinor()) {
            abort_unless(
                GuardianConsent::where('user_id', $user->id)->whereNotNull('consented_at')->exists(),
                422,
                'The parent or guardian has not given consent yet.'
            );
        }

        return $next($request);
    }
}