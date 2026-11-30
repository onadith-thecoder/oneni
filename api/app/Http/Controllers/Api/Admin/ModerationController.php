<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Support\Moderation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    private function reason(Request $request): ?string
    {
        return $request->validate([
            'reason' => ['nullable', 'string', 'max:300', 'not_regex:/<[^>]*>/'],
        ])['reason'] ?? null;
    }

    public function removePost(Request $request, Post $post): JsonResponse
    {
        $reason = $this->reason($request);
        abort_if($post->status === 'removed', 422, 'This post is already removed.');

        Moderation::removePost($post, $request->user(), $reason);

        return response()->json(['message' => 'The post was removed.']);
    }

    public function restorePost(Request $request, Post $post): JsonResponse
    {
        abort_unless($post->status === 'removed', 422, 'This post is not removed.');

        Moderation::restorePost($post, $request->user());

        return response()->json(['message' => 'The post was restored.']);
    }

    public function removeComment(Request $request, Comment $comment): JsonResponse
    {
        $reason = $this->reason($request);

        Moderation::removeComment($comment, $request->user(), $reason);

        return response()->json(['message' => 'The comment was removed.']);
    }
}