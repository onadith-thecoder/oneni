<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomRequest;
use App\Http\Resources\RoomViewResource;
use App\Models\Room;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RoomController extends Controller
{
    private const MAX_ACTIVE_ROOMS = 20;

    /** No I or O, no 0 or 1: easy to read out loud and type. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Supervisors see the rooms they own. Students see the rooms they joined. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $rooms = Room::with('supervisor')->withCount('members')
            ->when(
                $user->role?->name === 'supervisor',
                fn ($q) => $q->where('supervisor_id', $user->id),
                fn ($q) => $q->whereHas('members', fn ($m) => $m->where('users.id', $user->id))
            )
            ->latest()->latest('id')
            ->paginate(20);

        return RoomViewResource::collection($rooms);
    }

    public function show(Room $room): JsonResponse
    {
        Gate::authorize('view', $room);

        return response()->json(['room' => new RoomViewResource($room->load('supervisor')->loadCount('members'))]);
    }

    public function store(RoomRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_if(
            Room::where('supervisor_id', $user->id)->where('status', 'active')->count() >= self::MAX_ACTIVE_ROOMS,
            422,
            'You have reached the maximum number of active rooms. Archive one first.'
        );

        $room = new Room($request->validated()); // only name, institute, batch, class_name, subject
        $room->supervisor_id = $user->id;         // never from the client
        $room->room_code = $this->newCode();      // never from the client
        $room->status = 'active';
        $room->save();

        Audit::log('room.created', $user, $room);

        return response()->json(
            ['room' => new RoomViewResource($room->load('supervisor')->loadCount('members'))],
            201
        );
    }

    public function update(RoomRequest $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        $room->fill($request->validated())->save();
        Audit::log('room.updated', $request->user(), $room);

        return response()->json(['room' => new RoomViewResource($room->load('supervisor')->loadCount('members'))]);
    }

    public function archive(Request $request, Room $room): JsonResponse
    {
        return $this->setStatus($request, $room, 'archived');
    }

    public function unarchive(Request $request, Room $room): JsonResponse
    {
        abort_if(
            Room::where('supervisor_id', $request->user()->id)->where('status', 'active')->count() >= self::MAX_ACTIVE_ROOMS,
            422,
            'You have reached the maximum number of active rooms. Archive one first.'
        );

        return $this->setStatus($request, $room, 'active');
    }

    private function setStatus(Request $request, Room $room, string $status): JsonResponse
    {
        Gate::authorize('manage', $room);

        $room->status = $status;
        $room->save();
        Audit::log('room.'.($status === 'archived' ? 'archived' : 'unarchived'), $request->user(), $room);

        return response()->json(['room' => new RoomViewResource($room->load('supervisor')->loadCount('members'))]);
    }

    private function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (Room::where('room_code', $code)->exists());

        return $code;
    }
}