<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request): JsonResponse
    {
        $user = $request->user();
        $type = $request->validated('target_type');
        $id = (int) $request->validated('target_id');

        // you can only report what you are allowed to see; everything else is a plain 404
        if ($type === 'post') {
            $target = Post::find($id);
            $post = $target;
            $visible = $target && ($user->can('view', $target) || $user->can('viewPublic', $target));
        } else {
            $target = Comment::with('post')->find($id);
            $post = $target?->post;
            $visible = $target && $user->can($target->visibility === 'public' ? 'viewPublic' : 'view', $target->post);
        }
        abort_unless($visible, 404, 'We could not find that item.');

        abort_if(
            Report::where(['reporter_id' => $user->id, 'target_type' => $type, 'target_id' => $id])->exists(),
            422,
            'You have already reported this.'
        );

        $report = new Report;
        $report->reporter_id = $user->id;           // never from the client
        $report->target_type = $type;
        $report->target_id = $id;
        $report->reason = $request->validated('reason');

        try {
            $report->save();
        } catch (UniqueConstraintViolationException) {
            abort(422, 'You have already reported this.'); // double click
        }

        Audit::log('report.created', $user, $post, ['target_type' => $type, 'target_id' => $id]);

        return response()->json(['message' => 'Thank you. An administrator will review your report.'], 201);
    }
}