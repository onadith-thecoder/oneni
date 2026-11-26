<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApprovedEmailsRequest;
use App\Models\Room;
use App\Models\RoomApprovedEmail;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RoomApprovedEmailController extends Controller
{
    private const MAX_EMAILS_PER_ROOM = 500;

    public function index(Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        $joined = $room->members()->pluck('email')->map(fn ($e) => Str::lower($e))->flip();

        $emails = $room->approvedEmails()->orderBy('email')->get(['id', 'email', 'created_at'])
            ->map(fn ($e) => [
                'id' => $e->id,
                'email' => $e->email,
                'joined' => $joined->has($e->email),
                'added_at' => $e->created_at,
            ]);

        return response()->json(['approved_emails' => $emails, 'count' => $emails->count()]);
    }

    public function store(StoreApprovedEmailsRequest $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        $emails = array_values(array_unique($request->validated('emails')));
        $before = $room->approvedEmails()->count();

        abort_if($before + count($emails) > self::MAX_EMAILS_PER_ROOM, 422, 'A room can have at most '.self::MAX_EMAILS_PER_ROOM.' approved emails.');

        // INSERT IGNORE: emails already on the list are skipped silently
        RoomApprovedEmail::insertOrIgnore(array_map(
            fn ($email) => ['room_id' => $room->id, 'email' => $email, 'created_at' => now()],
            $emails
        ));

        $added = $room->approvedEmails()->count() - $before;
        Audit::log('room.emails_added', $request->user(), $room, ['added' => $added]); // counts only, no addresses

        return response()->json(['added' => $added, 'skipped' => count($emails) - $added]);
    }

    public function destroy(Request $request, Room $room, RoomApprovedEmail $approvedEmail): JsonResponse
    {
        Gate::authorize('manage', $room);
        abort_unless($approvedEmail->room_id === $room->id, 404);

        $approvedEmail->delete();
        Audit::log('room.email_removed', $request->user(), $room);

        return response()->json(['message' => 'Email removed. Students who already joined stay in the room.']);
    }
}