<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LikeController extends Controller
{
    public function store(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('interact', $post);
        abort_if($post->author_id === $request->user()->id, 422, 'You cannot like your own post.');

        // INSERT IGNORE: the unique index (post_id, user_id) makes repeated likes harmless
        PostLike::insertOrIgnore([[
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'created_at' => now(),
        ]]);

        return $this->state($post, $request->user()->id);
    }

    /** Unliking stays possible even in an archived room. */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('view', $post);

        PostLike::where('post_id', $post->id)->where('user_id', $request->user()->id)->delete();

        return $this->state($post, $request->user()->id);
    }

    private function state(Post $post, int $userId): JsonResponse
    {
        return response()->json([
            'liked' => PostLike::where('post_id', $post->id)->where('user_id', $userId)->exists(),
            'likes_count' => $post->likes()->count(),
        ]);
    }
}