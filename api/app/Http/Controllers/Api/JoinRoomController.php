<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\JoinRoomRequest;
use App\Http\Resources\RoomViewResource;
use App\Models\Room;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class JoinRoomController extends Controller
{
    /** One message for every kind of failure, so codes and email lists cannot be probed. */
    private const DENIED = 'This room code is not valid for your account.';

    public function __invoke(JoinRoomRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Verify your email before joining a room.',
                'code' => 'email_not_verified',
            ], 403);
        }

        $room = Room::where('room_code', $request->validated('room_code'))->first();

        $reason = match (true) {
            $room === null => 'unknown_code',
            $room->status !== 'active' => 'archived',
            ! $room->approvedEmails()->where('email', Str::lower($user->email))->exists() => 'not_approved',
            default => null,
        };

        if ($reason !== null) {
            Audit::log('room.join_denied', $user, $room, ['reason' => $reason]);

            return response()->json(['message' => self::DENIED], 422);
        }

        if ($room->members()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'You are already a member of this room.',
                'room' => new RoomViewResource($room->load('supervisor')->loadCount('members')),
            ]);
        }

        try {
            $room->members()->attach($user->id);
        } catch (UniqueConstraintViolationException) {
            // double click: the unique index in the database already protected us
        }

        Audit::log('room.joined', $user, $room);

        return response()->json([
            'message' => 'You joined the room.',
            'room' => new RoomViewResource($room->load('supervisor')->loadCount('members')),
        ]);
    }
}