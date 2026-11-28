<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicPostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PublicPostController extends Controller
{
    private function relations(int $userId): array
    {
        return [
            'author',
            'room:id,subject',
            'currentVersion.images',
            'repost.supervisor',
            'repost.contactRequests' => fn ($q) => $q->where('requester_id', $userId),
        ];
    }

    /** Newest reposts first. Optional filters: ?q=text and ?subject=Biology */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:100'],
        ]);
        $userId = $request->user()->id;

        $query = Post::select('posts.*')
            ->join('reposts', 'reposts.post_id', '=', 'posts.id')
            ->where('posts.status', 'active')
            ->withPublicFeedback($userId)
            ->with($this->relations($userId))
            ->orderByDesc('reposts.reposted_at')
            ->orderByDesc('reposts.id');

        if ($term = $request->query('q')) {
            $like = '%'.addcslashes($term, '%_\\').'%'; // wildcards typed by the user are taken literally
            $query->whereHas('currentVersion', fn ($v) => $v->where(
                fn ($w) => $w->where('title', 'like', $like)->orWhere('short_description', 'like', $like)
            ));
        }

        if ($subject = $request->query('subject')) {
            $query->whereHas('room', fn ($r) => $r->where('subject', $subject));
        }

        return PublicPostResource::collection($query->paginate(max(1, min((int) $request->query('per_page', 15), 50))));
    }

    public function show(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('viewPublic', $post);

        $post = Post::withPublicFeedback($request->user()->id)
            ->with($this->relations($request->user()->id))
            ->findOrFail($post->id);

        return response()->json(['post' => new PublicPostResource($post)]);
    }
}