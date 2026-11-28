<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Post;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /** Newest threads first. Replies inside a thread are oldest first. */
    public function index(Request $request, Post $post): AnonymousResourceCollection
    {
        Gate::authorize('view', $post);

        $comments = Comment::with([
            'user.role',
            'replies' => fn ($q) => $q->where('visibility', 'room')->orderBy('id'),
            'replies.user.role',
        ])
            ->where('post_id', $post->id)
            ->whereNull('parent_id')
            ->where('visibility', 'room')
            ->orderByDesc('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)));

        return CommentResource::collection($comments);
    }

    public function store(CommentRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('interact', $post);

        $comment = new Comment(['body' => $request->validated('body')]);
        $comment->post_id = $post->id;
        $comment->user_id = $request->user()->id;   // never from the client
        $comment->parent_id = $request->validated('parent_id');
        $comment->visibility = 'room';              // public comments arrive in Phase 6
        $comment->save();

        return response()->json(['comment' => new CommentResource($comment->refresh()->load('user.role'))], 201);
    }

    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $comment->loadMissing('post.room');

        Gate::authorize($comment->visibility === 'public' ? 'viewPublic' : 'view', $comment->post); // outsiders: 404
        Gate::authorize('delete', $comment);       // not the author or the supervisor: 403

        Audit::log('comment.deleted', $request->user(), $comment, [
            'post_id' => $comment->post_id,
            'by_moderator' => $request->user()->id !== $comment->user_id,
        ]);
        $comment->delete(); // replies are deleted with it

        return response()->json(['message' => 'Comment deleted.']);
    }
}