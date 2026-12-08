<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\MessageRemovedMail;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\RoomMessage;
use App\Models\User;
use App\Support\Audit;
use App\Support\Moderation;
use App\Support\ReportCategories;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ReportController extends Controller
{
    /** The queue: open reports by default. Child-safety reports come first, then oldest first. ?status=open|resolved|dismissed */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:open,resolved,dismissed']]);

        $reports = Report::with('reporter')
            ->where('status', $request->query('status', 'open'))
            ->orderByRaw("(category = 'child_safety') desc")
            ->orderBy('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)))
            ->through(fn (Report $r) => [
                'id' => $r->id,
                'status' => $r->status,
                'reason' => $r->reason,
                'category' => $r->category,
                'created_at' => $r->created_at,
                'reporter' => $r->reporter->display_name,   // never an email
                'content_removed' => (bool) $r->content_removed,
                'removal_category' => $r->removal_category,
                'admin_note' => $r->admin_note,
                'target' => $this->target($r),               // null if it no longer exists
            ]);

        return response()->json($reports);
    }

    /**
     * Chat reports only: up to 2 messages before and 2 after the reported one, same room, read-only.
     * Loaded only when the admin asks, only while the report is open, and every view is written to the audit log.
     */
    public function context(Request $request, Report $report): JsonResponse
    {
        abort_unless($report->target_type === 'message' && $report->room_id, 404, 'This report has no chat messages to show.');
        abort_unless($report->status === 'open', 422, 'The surrounding messages can only be viewed while the report is open.');

        $admin = $request->user();

        $before = RoomMessage::with('user.role')
            ->where('room_id', $report->room_id)->where('id', '<', $report->target_id)
            ->orderByDesc('id')->limit(2)->get()->reverse()->values();
        $after = RoomMessage::with('user.role')
            ->where('room_id', $report->room_id)->where('id', '>', $report->target_id)
            ->orderBy('id')->limit(2)->get();

        $author = $report->targetAuthor;
        $reported = [
            'id' => $report->target_id,
            'author' => $author?->display_name,
            'role' => $author?->role?->name,
            'text' => $report->target_snapshot,   // the copy saved when it was reported
            'sent_at' => $report->target_sent_at,
            'reported' => true,
        ];

        $format = fn (RoomMessage $m) => [
            'id' => $m->id,
            'author' => $m->user?->display_name,
            'role' => $m->user?->role?->name,
            'text' => $m->message,
            'sent_at' => $m->sent_at,
            'reported' => false,
        ];

        // The log keeps who looked, at which report and when. It never keeps the message text.
        Audit::log('report.context_viewed', $admin, $admin, [
            'report_id' => $report->id,
            'room_id' => $report->room_id,
            'message_id' => $report->target_id,
        ]);

        return response()->json([
            'report_id' => $report->id,
            'room_id' => $report->room_id,
            'messages' => $before->map($format)->push($reported)->concat($after->map($format))->values(),
        ]);
    }

    public function dismiss(Request $request, Report $report): JsonResponse
    {
        $this->close($request, $report, 'dismissed', false);

        return response()->json(['message' => 'The report was dismissed.']);
    }

    /**
     * Marks the report as handled. With remove_content=true the post, comment or chat message is removed too.
     * Removing a chat message needs a reason category; the author is then told by email.
     */
    public function resolve(Request $request, Report $report): JsonResponse
    {
        $removing = $request->boolean('remove_content');

        $data = $request->validate([
            'remove_content' => ['nullable', 'boolean'],
            'category' => [Rule::requiredIf($removing && $report->target_type === 'message'), 'nullable', 'string', Rule::in(ReportCategories::keys())],
            'note' => ['nullable', 'string', 'max:300', 'not_regex:/<[^>]*>/'],
        ]);

        $outcome = $this->close($request, $report, 'resolved', $removing, $data['category'] ?? null, $data['note'] ?? null);

        if ($report->target_type === 'message' && $removing) {
            if ($outcome === 'already_gone') {
                $text = 'The message had already been deleted, so the report was resolved.';
            } elseif ($this->wasAuthorNotified($report)) {
                $text = 'The message was removed and the author was told by email.';
            } else {
                $text = 'The message was removed. The author could not be emailed.';
            }

            return response()->json(['message' => $text]);
        }

        return response()->json(['message' => 'The report was resolved.']);
    }

    /** Returns 'removed' or 'already_gone' for a chat message, otherwise null. */
    private function close(Request $request, Report $report, string $status, bool $removeContent, ?string $category = null, ?string $note = null): ?string
    {
        $admin = $request->user();
        $outcome = null;
        $removedMessage = null;

        DB::transaction(function () use ($report, $status, $removeContent, $admin, $category, $note, &$outcome, &$removedMessage) {
            // one atomic step: a double click or two admins cannot handle it twice
            $changed = Report::where('id', $report->id)->where('status', 'open')
                ->update(['status' => $status, 'handled_by' => $admin->id, 'handled_at' => now()]);
            abort_if($changed === 0, 422, 'This report was already handled.');

            if (! $removeContent) {
                return;
            }

            if ($report->target_type === 'post') {
                $post = Post::find($report->target_id);
                if ($post && $post->status !== 'removed') {
                    Moderation::removePost($post, $admin, 'Removed after a report');
                }
            } elseif ($report->target_type === 'message') {
                $message = RoomMessage::with('room')->find($report->target_id);
                if ($message) {
                    $reason = ReportCategories::label($category).($note ? ': '.$note : '');
                    Moderation::removeMessage($message, $admin, Str::limit($reason, 190, ''));
                    $removedMessage = $message->message;
                    $outcome = 'removed';
                } else {
                    $outcome = 'already_gone';
                }
                Report::where('id', $report->id)->update([
                    'content_removed' => $outcome === 'removed',
                    'removal_category' => $category,
                    'admin_note' => $note,
                ]);
            } else {
                $comment = Comment::with('post')->find($report->target_id);
                if ($comment) {
                    Moderation::removeComment($comment, $admin, 'Removed after a report');
                }
            }
        });

        // Tell the author (a decision about their message should not be silent). A mail problem never undoes the removal.
        if ($outcome === 'removed') {
            $this->tellAuthor($report, $removedMessage, $category, $note);
        }

        Audit::log('report.'.$status, $admin, $admin, [
            'report_id' => $report->id,
            'target_type' => $report->target_type,
            'target_id' => $report->target_id,
            'content_removed' => $removeContent && $outcome !== 'already_gone',
            'category' => $category,
        ]);

        return $outcome;
    }

    private function tellAuthor(Report $report, ?string $text, ?string $category, ?string $note): void
    {
        $author = $report->target_author_id ? User::find($report->target_author_id) : null;
        if (! $author || ! $author->email) {
            return;
        }

        try {
            Mail::to($author->email)->send(new MessageRemovedMail(
                authorName: (string) $author->display_name,
                messageText: Str::limit((string) $text, 300),
                categoryLabel: ReportCategories::label($category),
                note: $note,
                privacyEmail: (string) (config('oneni.privacy_email') ?: config('mail.from.address')),
            ));
            Report::where('id', $report->id)->update(['author_notified_at' => now()]);
        } catch (Throwable $e) {
            Log::warning('Could not email the author of a removed message.', ['report_id' => $report->id, 'error' => $e->getMessage()]);
        }
    }

    private function wasAuthorNotified(Report $report): bool
    {
        return Report::where('id', $report->id)->whereNotNull('author_notified_at')->exists();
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

        if ($r->target_type === 'message') {
            return [
                'type' => 'message',
                'id' => $r->target_id,
                'room_id' => $r->room_id,
                // the copy saved when it was reported; empty once the retention period has passed
                'body' => $r->target_snapshot !== null ? Str::limit($r->target_snapshot, 1000) : '(The text was deleted after the retention period.)',
                'author' => $r->targetAuthor?->display_name,
                'sent_at' => $r->target_sent_at,
                'still_exists' => RoomMessage::whereKey($r->target_id)->exists(),
            ];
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
