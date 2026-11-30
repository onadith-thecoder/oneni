<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerificationVideo;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class VideoController extends Controller
{
    /** Details and a 10-minute signed link. Every viewing is audited. */
    public function show(Request $request, User $user): JsonResponse
    {
        $video = VerificationVideo::where('user_id', $user->id)->whereNotNull('path')->first();
        abort_unless($video, 404, 'This user has no verification video.');

        Audit::log('video.viewed', $request->user(), $user);

        return response()->json(['video' => [
            'status' => $video->status,
            'submitted_at' => $video->submitted_at,
            'size_kb' => $video->size_kb,
            'mime' => $video->mime,
            'auto_status' => $video->auto_status,
            'auto_check' => $video->auto_check,
            'file_url' => URL::temporarySignedRoute('admin.video-file', now()->addMinutes(10), ['video' => $video->id]),
        ]]);
    }

    /** Streams the file. Reached only through a valid signed link (the browser video tag cannot send a token). */
    public function file(VerificationVideo $video)
    {
        abort_unless($video->path && Storage::disk('local')->exists($video->path), 404);

        return response()->file(Storage::disk('local')->path($video->path), [
            'Content-Type' => $video->mime ?: 'video/mp4',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}