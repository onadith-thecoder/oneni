<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MessageRequest;
use App\Models\Room;
use App\Models\RoomMessage;
use App\Support\Moderation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    /**
     * Without parameters: the latest messages (oldest first).
     * ?after_id=N  : only messages newer than N (this is what the front end polls)
     * ?before_id=N : older messages, for "load earlier"
     * ?limit=1..100 (default 50)
     */
    public function index(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
            'before_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $limit = max(1, min((int) $request->query('limit', 50), 100));

        $query = RoomMessage::where('room_id', $room->id)->with('user.role');

        if ($request->filled('after_id')) {
            $rows = $query->where('id', '>', (int) $request->query('after_id'))
                ->orderBy('id')->limit($limit)->get();
        } else {
            if ($request->filled('before_id')) {
                $query->where('id', '<', (int) $request->query('before_id'));
            }
            $rows = $query->orderByDesc('id')->limit($limit)->get()->reverse()->values();
        }

        $me = $request->user()->id;

        return response()->json([
            'room_status' => $room->status, // the front end disables the input when archived
            'messages' => $rows->map(fn ($m) => $this->item($m, $me)),
        ]);
    }

    public function store(MessageRequest $request, Room $room): JsonResponse
    {
        Gate::authorize('chat', $room);

        $message = new RoomMessage;
        $message->room_id = $room->id;                // never from the client
        $message->user_id = $request->user()->id;     // never from the client
        $message->message = $request->validated('message');
        $message->save();

        $message->refresh()->load('user.role');

        return response()->json(['message' => $this->item($message, $request->user()->id)], 201);
    }

    public function destroy(Request $request, Room $room, RoomMessage $message): JsonResponse
    {
        Gate::authorize('view', $room);
        abort_unless($message->room_id === $room->id, 404); // a message of another room does not exist here

        $user = $request->user();

        if ($message->user_id === $user->id) {
            $message->delete(); // my own message
        } else {
            Gate::authorize('manage', $room); // otherwise only the room's supervisor
            Moderation::removeMessage($message, $user);
        }

        return response()->json(['message' => 'The message was deleted.']);
    }

    private function item(RoomMessage $m, int $me): array
    {
        return [
            'id' => $m->id,
            'message' => $m->message,
            'sent_at' => $m->sent_at,
            'mine' => $m->user_id === $me,
            'user' => ['display_name' => $m->user->display_name, 'role' => $m->user->role?->name], // never an email
        ];
    }
}