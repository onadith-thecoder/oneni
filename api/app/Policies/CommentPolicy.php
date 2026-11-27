<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /** The comment's author, or the supervisor who owns the room, can delete it. */
    public function delete(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id
            || ($user->role?->name === 'supervisor' && $user->id === $comment->post->room->supervisor_id);
    }
}