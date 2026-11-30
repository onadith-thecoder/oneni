<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

class Moderation
{
    public static function removePost(Post $post, User $admin, ?string $reason = null): void
    {
        $post->status = 'removed'; // hidden everywhere, can be restored
        $post->save();

        Audit::log('post.removed', $admin, $post, ['reason' => $reason]);
    }

    public static function restorePost(Post $post, User $admin): void
    {
        $post->status = 'active';
        $post->save();

        Audit::log('post.restored', $admin, $post);
    }

    /** Deletes the comment; its replies go with it (foreign key cascade). */
    public static function removeComment(Comment $comment, User $admin, ?string $reason = null): void
    {
        $post = $comment->post;
        $commentId = $comment->id;
        $comment->delete();

        Audit::log('comment.removed', $admin, $post, ['comment_id' => $commentId, 'reason' => $reason]);
    }
}