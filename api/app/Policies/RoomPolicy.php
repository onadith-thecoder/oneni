<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RoomPolicy
{
    private function isOwner(User $user, Room $room): bool
    {
        return $user->role?->name === 'supervisor' && $user->id === $room->supervisor_id;
    }

    private function isMember(User $user, Room $room): bool
    {
        return $room->members()->where('users.id', $user->id)->exists();
    }

    /** Owner or member can view. Everyone else sees "not found". */
    public function view(User $user, Room $room): Response
    {
        return ($this->isOwner($user, $room) || $this->isMember($user, $room))
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Only the owning supervisor can manage. */
    public function manage(User $user, Room $room): Response
    {
        if ($this->isOwner($user, $room)) {
            return Response::allow();
        }

        return $this->isMember($user, $room) ? Response::deny() : Response::denyAsNotFound();
    }

    /** Only members of an active room can publish posts. */
    public function post(User $user, Room $room): Response
    {
        if (! $this->isMember($user, $room)) {
            return Response::denyAsNotFound();
        }

        return $room->status === 'active' ? Response::allow() : Response::deny('This room is archived.');
    }

    /** The owner and the members can write in the room chat; archived rooms are read-only. */
    public function chat(User $user, Room $room): Response
    {
        if (! ($this->isOwner($user, $room) || $this->isMember($user, $room))) {
            return Response::denyAsNotFound();
        }

        return $room->status === 'active' ? Response::allow() : Response::deny('This room is archived.');
    }
}