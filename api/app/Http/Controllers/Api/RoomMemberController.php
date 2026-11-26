<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberViewResource;
use App\Models\Room;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RoomMemberController extends Controller
{
    public function index(Room $room): AnonymousResourceCollection
    {
        Gate::authorize('view', $room);

        return MemberViewResource::collection($room->members()->orderBy('first_name')->paginate(50));
    }

    /** Removes the student and their approved email, so they cannot simply rejoin. */
    public function destroy(Request $request, Room $room, User $user): JsonResponse
    {
        Gate::authorize('manage', $room);
        abort_unless($room->members()->where('users.id', $user->id)->exists(), 404);

        DB::transaction(function () use ($room, $user) {
            $room->members()->detach($user->id);
            $room->approvedEmails()->where('email', Str::lower($user->email))->delete();
        });

        Audit::log('room.member_removed', $request->user(), $room, ['user_id' => $user->id]);

        return response()->json(['message' => 'Member removed. They cannot rejoin unless you add their email again.']);
    }
}