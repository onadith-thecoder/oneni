<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PostPolicy
{
    private function isOwner(User $user, Post $post): bool
    {
        return $user->role?->name === 'supervisor' && $user->id === $post->room->supervisor_id;
    }

    private function isAuthor(User $user, Post $post): bool
    {
        return $user->id === $post->author_id;
    }

    private function isMember(User $user, Post $post): bool
    {
        return $post->room->members()->where('users.id', $user->id)->exists();
    }

    /** Removed posts and outsiders: "not found". */
    private function hidden(User $user, Post $post): bool
    {
        return $post->status !== 'active' || ! ($this->isOwner($user, $post) || $this->isMember($user, $post));
    }

    public function view(User $user, Post $post): Response
    {
        return $this->hidden($user, $post) ? Response::denyAsNotFound() : Response::allow();
    }

    /** Version history and paper log: the author and the room's supervisor only. */
    public function history(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }

        return ($this->isAuthor($user, $post) || $this->isOwner($user, $post)) ? Response::allow() : Response::deny();
    }

    /** Submit a new version. */
    public function edit(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }
        if (! $this->isAuthor($user, $post)) {
            return Response::deny();
        }

        return $post->room->status === 'active' ? Response::allow() : Response::deny('This room is archived.');
    }

    /** Email the full paper to the supervisor. */
    public function sendPaper(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }

        return $this->isAuthor($user, $post) ? Response::allow() : Response::deny();
    }

    /** Approve or reject versions. */
    public function review(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }

        return $this->isOwner($user, $post) ? Response::allow() : Response::deny();
    }

        /** Comment or like: owner or member, and the room must be active. */
    public function interact(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }

        return $post->room->status === 'active' ? Response::allow() : Response::deny('This room is archived.');
    }

    /** Only the room's supervisor can rate. */
    public function rate(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }

        return $this->isOwner($user, $post) ? Response::allow() : Response::deny();
    }

        /** Reposted, active posts are visible to every approved user (the routes check the roles). */
    public function viewPublic(User $user, Post $post): Response
    {
        return ($post->status === 'active' && $post->repost()->exists())
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Only the room's supervisor can repost or withdraw a repost. */
    public function repost(User $user, Post $post): Response
    {
        if ($this->hidden($user, $post)) {
            return Response::denyAsNotFound();
        }

        return $this->isOwner($user, $post) ? Response::allow() : Response::deny();
    }
}