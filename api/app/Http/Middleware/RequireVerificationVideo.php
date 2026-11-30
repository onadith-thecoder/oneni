<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\VerificationVideo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireVerificationVideo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('verification.video_required')) {
            return $next($request);
        }

        $target = $request->route('user');
        $userId = $target instanceof User ? $target->id : (int) $target;

        abort_unless(
            VerificationVideo::where('user_id', $userId)->where('status', 'submitted')->exists(),
            422,
            'This user has not submitted a verification video.'
        );

        return $next($request);
    }
}