<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Room;
use App\Models\RoomMessage;
use App\Support\Audit;
use App\Support\ReportCategories;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A room member reports a chat message written by someone else. */
class MessageReportController extends Controller
{
    public function store(Request $request, Room $room, RoomMessage $message): JsonResponse
    {
        $user = $request->user();

        // Only people who can read this room's chat may report in it. Anyone else gets "not found".
        abort_unless($message->room_id === $room->id && $user->can('view', $room), 404, 'We could not find that message.');
        abort_if($message->user_id === $user->id, 422, 'You cannot report your own message. You can delete it instead.');

        $data = $request->validate([
            'category' => ['required', 'string', Rule::in(ReportCategories::keys())],
            'reason' => ['nullable', 'string', 'max:500', 'not_regex:/<[^>]*>/'],
        ]);

        abort_if(
            Report::where(['reporter_id' => $user->id, 'target_type' => 'message', 'target_id' => $message->id])->exists(),
            422,
            'You have already reported this.'
        );

        $report = new Report();
        $report->reporter_id = $user->id;
        $report->target_type = 'message';
        $report->target_id = $message->id;
        $report->room_id = $room->id;
        $report->category = $data['category'];
        $report->reason = $data['reason'] ?? '';
        $report->target_author_id = $message->user_id;
        $report->target_snapshot = $message->message;   // kept until the report is closed + 30 days
        $report->target_sent_at = $message->sent_at;

        try {
            $report->save();
        } catch (UniqueConstraintViolationException) {
            abort(422, 'You have already reported this.'); // a double click
        }

        // The log records that a report was made, never the message text.
        Audit::log('report.created', $user, $room, [
            'target_type' => 'message',
            'target_id' => $message->id,
            'category' => $data['category'],
        ]);

        return response()->json(['message' => 'Thank you. The administrator will review your report.'], 201);
    }
}
