<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use App\Models\PostLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PublicInteractionController extends Controller
{
    public function comments(Request $request, Post $post): AnonymousResourceCollection
    {
        Gate::authorize('viewPublic', $post);

        $comments = Comment::with([
            'user.role',
            'replies' => fn ($q) => $q->where('visibility', 'public')->orderBy('id'),
            'replies.user.role',
        ])
            ->where('post_id', $post->id)
            ->whereNull('parent_id')
            ->where('visibility', 'public')
            ->orderByDesc('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)));

        return CommentResource::collection($comments);
    }

    public function comment(PublicCommentRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('viewPublic', $post);

        $comment = new Comment(['body' => $request->validated('body')]);
        $comment->post_id = $post->id;
        $comment->user_id = $request->user()->id;  // never from the client
        $comment->parent_id = $request->validated('parent_id');
        $comment->visibility = 'public';           // never from the client
        $comment->save();

        return response()->json(['comment' => new CommentResource($comment->refresh()->load('user.role'))], 201);
    }

    public function like(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('viewPublic', $post);
        abort_if($post->author_id === $request->user()->id, 422, 'You cannot like your own post.');

        PostLike::insertOrIgnore([[
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'created_at' => now(),
        ]]);

        return $this->state($post, $request->user()->id);
    }

    public function unlike(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('viewPublic', $post);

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