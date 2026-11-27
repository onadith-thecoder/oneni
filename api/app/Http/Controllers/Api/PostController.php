<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PostVersionRequest;
use App\Http\Resources\PostViewResource;
use App\Models\Post;
use App\Models\Room;
use App\Support\Audit;
use App\Support\PostVersions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    private const WITH = ['author', 'room', 'currentVersion.images', 'pendingVersion.images', 'rating'];

    public function index(Request $request, Room $room): AnonymousResourceCollection
    {
        Gate::authorize('view', $room);

        $posts = Post::withFeedback($request->user()->id)->with(self::WITH)
            ->where('room_id', $room->id)
            ->where('status', 'active')
            ->latest('id')
            ->paginate(max(1, min((int) $request->query('per_page', 15), 50)));

        return PostViewResource::collection($posts);
    }

    public function show(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('view', $post);

        $post = Post::withFeedback($request->user()->id)->with(self::WITH)->findOrFail($post->id);

        return response()->json(['post' => new PostViewResource($post)]);
    }

    public function store(PostVersionRequest $request, Room $room): JsonResponse
    {
        Gate::authorize('post', $room);

        $version = PostVersions::create(
            $room,
            $request->user(),
            null,
            $request->safe()->only(['title', 'short_description']),
            $request->file('images'),
            $request->file('abstract'),
        );

        Audit::log('post.created', $request->user(), $version->post);

        $post = Post::withFeedback($request->user()->id)->with(self::WITH)->findOrFail($version->post_id);

        return response()->json(['post' => new PostViewResource($post)], 201);
    }
}