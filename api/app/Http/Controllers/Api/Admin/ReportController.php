<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Support\Audit;
use App\Support\Moderation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    /** The queue: open reports by default, oldest first. ?status=open|resolved|dismissed */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:open,resolved,dismissed']]);

        $reports = Report::with('reporter')
            ->where('status', $request->query('status', 'open'))
            ->orderBy('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)))
            ->through(fn (Report $r) => [
                'id' => $r->id,
                'status' => $r->status,
                'reason' => $r->reason,
                'created_at' => $r->created_at,
                'reporter' => $r->reporter->display_name,   // never an email
                'target' => $this->target($r),               // null if it no longer exists
            ]);

        return response()->json($reports);
    }

    public function dismiss(Request $request, Report $report): JsonResponse
    {
        $this->close($request, $report, 'dismissed', false);

        return response()->json(['message' => 'The report was dismissed.']);
    }

    /** Marks the report as handled. With remove_content=true the post or comment is removed too. */
    public function resolve(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate(['remove_content' => ['nullable', 'boolean']]);

        $this->close($request, $report, 'resolved', (bool) ($data['remove_content'] ?? false));

        return response()->json(['message' => 'The report was resolved.']);
    }

    private function close(Request $request, Report $report, string $status, bool $removeContent): void
    {
        $admin = $request->user();

        DB::transaction(function () use ($report, $status, $removeContent, $admin) {
            // one atomic step: a double click or two admins cannot handle it twice
            $changed = Report::where('id', $report->id)->where('status', 'open')
                ->update(['status' => $status, 'handled_by' => $admin->id, 'handled_at' => now()]);
            abort_if($changed === 0, 422, 'This report was already handled.');

            if ($removeContent) {
                if ($report->target_type === 'post') {
                    $post = Post::find($report->target_id);
                    if ($post && $post->status !== 'removed') {
                        Moderation::removePost($post, $admin, 'Removed after a report');
                    }
                } else {
                    $comment = Comment::with('post')->find($report->target_id);
                    if ($comment) {
                        Moderation::removeComment($comment, $admin, 'Removed after a report');
                    }
                }
            }
        });

        Audit::log('report.'.$status, $admin, $admin, [
            'report_id' => $report->id,
            'target_type' => $report->target_type,
            'target_id' => $report->target_id,
            'content_removed' => $removeContent,
        ]);
    }

    private function target(Report $r): ?array
    {
        if ($r->target_type === 'post') {
            $post = Post::with(['currentVersion', 'author'])->find($r->target_id);

            return $post ? [
                'type' => 'post',
                'id' => $post->id,
                'title' => $post->currentVersion?->title,
                'author' => $post->author->display_name,
                'status' => $post->status,
            ] : null;
        }

        $comment = Comment::with('user')->find($r->target_id);

        return $comment ? [
            'type' => 'comment',
            'id' => $comment->id,
            'post_id' => $comment->post_id,
            'visibility' => $comment->visibility,
            'body' => Str::limit($comment->body, 200),
            'author' => $comment->user->display_name,
        ] : null;
    }
}