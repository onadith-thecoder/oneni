<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaperSubmissionRequest;
use App\Models\PaperSubmission;
use App\Models\Post;
use App\Notifications\PaperSubmitted;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PaperSubmissionController extends Controller
{
    /** The author sees their own sends. The room's supervisor sees all sends for the post. */
    public function index(Post $post): JsonResponse
    {
        Gate::authorize('history', $post);

        $rows = $post->hasMany(PaperSubmission::class)->latest('sent_at')->latest('id')->get()
            ->map(fn ($row) => $this->present($row));

        return response()->json(['submissions' => $rows]);
    }

    public function store(PaperSubmissionRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('sendPaper', $post);

        $student = $request->user();
        $supervisor = $post->room->supervisor;
        $file = $request->file('file');

        $name = null;
        if ($file) {
            $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'paper';
            $name = Str::limit($base, 60, '').'.'.$file->extension();
        }

        $row = new PaperSubmission($request->safe()->only(['method', 'drive_link']));
        $row->file_name = $name; // a cleaned name only; the file itself is never stored
        $row->post_id = $post->id;
        $row->student_id = $student->id;
        $row->supervisor_id = $supervisor->id;
        $row->delivery_status = 'queued';
        $row->save();

        try {
            $supervisor->notify(new PaperSubmitted(
                $post->currentVersion?->title ?? 'Untitled',
                $student->display_name,
                $student->email,
                $row->method,
                $row->drive_link,
                $file?->getRealPath(),
                $name,
                $file?->getMimeType(),
            ));
            $row->delivery_status = 'sent';
        } catch (\Throwable $e) {
            report($e);
            $row->delivery_status = 'failed';
        }
        $row->save();

        Audit::log('paper.sent', $student, $post, ['method' => $row->method, 'status' => $row->delivery_status]);

        if ($row->delivery_status === 'failed') {
            return response()->json([
                'message' => 'The email could not be sent. Please try again later.',
                'submission' => $this->present($row->refresh()),
            ], 502);
        }

        return response()->json(['submission' => $this->present($row->refresh())], 201);
    }

    private function present(PaperSubmission $row): array
    {
        return [
            'id' => $row->id,
            'method' => $row->method,
            'file_name' => $row->file_name,
            'drive_link' => $row->drive_link,
            'sent_at' => $row->sent_at,
            'delivery_status' => $row->delivery_status,
        ];
    }
}