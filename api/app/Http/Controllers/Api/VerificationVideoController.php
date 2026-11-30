<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VerificationVideo;
use App\Support\Audit;
use App\Support\VideoChecker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VerificationVideoController extends Controller
{
    private const EXTENSIONS = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/x-matroska' => 'webm',
        'video/quicktime' => 'mov',
    ];

    /** The user's own status. The code is shown only while a challenge is open. */
    public function show(Request $request): JsonResponse
    {
        $video = VerificationVideo::where('user_id', $request->user()->id)->first();

        return response()->json(['video' => $video ? $this->own($video) : null]);
    }

    /** Gives a new random code. Any earlier video of this user is deleted. */
    public function challenge(Request $request): JsonResponse
    {
        $user = $this->eligible($request);

        $video = VerificationVideo::where('user_id', $user->id)->first() ?? new VerificationVideo;
        if ($video->path) {
            Storage::disk('local')->delete($video->path);
        }

        $video->user_id = $user->id;
        $video->challenge_code = (string) random_int(100000, 999999);
        $video->challenge_expires_at = now()->addMinutes(config('verification.challenge_minutes'));
        $video->status = 'challenged';
        foreach (['path', 'mime', 'size_kb', 'auto_status', 'auto_check', 'consent_at', 'submitted_at'] as $field) {
            $video->{$field} = null;
        }

        try {
            $video->save();
        } catch (UniqueConstraintViolationException) {
            abort(422, 'Please try again.'); // two clicks at the same moment
        }

        return response()->json(['video' => $this->own($video)], 201);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->eligible($request);

        $request->validate([
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska', 'max:'.config('verification.max_size_kb')],
            'consent' => ['required', 'accepted'],
        ]);

        $row = VerificationVideo::where('user_id', $user->id)
            ->where('status', 'challenged')
            ->where('challenge_expires_at', '>', now())
            ->first();
        abort_unless($row, 422, 'Request a new code first, then record your video.');

        // one atomic step: the same code cannot be used twice
        $claimed = VerificationVideo::where('id', $row->id)->where('status', 'challenged')->update(['status' => 'processing']);
        abort_if($claimed === 0, 422, 'This code was already used. Request a new one.');

        $file = $request->file('video');
        $mime = $file->getMimeType();
        $sizeKb = (int) ceil($file->getSize() / 1024);

        try {
            $name = Str::uuid().'.'.(self::EXTENSIONS[$mime] ?? 'mp4'); // never the client's file name
            $path = $file->storeAs('verification-videos', $name, 'local');

            $check = VideoChecker::run(Storage::disk('local')->path($path));

            $row->path = $path;
            $row->mime = $mime;
            $row->size_kb = $sizeKb;
            $row->auto_status = $check['status'];
            $row->auto_check = $check['details'];
            $row->consent_at = now();
            $row->submitted_at = now();
            $row->status = 'submitted';
            $row->save();
        } catch (\Throwable $e) {
            if (isset($path)) {
                Storage::disk('local')->delete($path);
            }
            VerificationVideo::where('id', $row->id)->update(['status' => 'challenged']);
            throw $e;
        }

        Audit::log('video.submitted', $user, $user, ['auto_status' => $row->auto_status]);

        return response()->json(['video' => $this->own($row)], 201);
    }

    private function eligible(Request $request): User
    {
        $user = $request->user();
        abort_if($user->email_verified_at === null, 403, 'Verify your email first.');
                abort_unless(in_array($user->account_status, ['pending', 'rejected'], true), 403, 'Your account does not need a verification video.');

        return $user;
    }

    /** What the user may see. The automatic check result stays hidden from them. */
    private function own(VerificationVideo $video): array
    {
        $open = $video->status === 'challenged' && $video->challenge_expires_at->isFuture();

        return [
            'status' => $video->status,
            'submitted_at' => $video->submitted_at,
            'challenge' => $open ? [
                'code' => $video->challenge_code,
                'phrase' => 'My ONENI code is '.$video->challenge_code,
                'expires_at' => $video->challenge_expires_at,
            ] : null,
        ];
    }
}