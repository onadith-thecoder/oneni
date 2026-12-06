<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PostVersionRequest;
use App\Http\Requests\RejectVersionRequest;
use App\Http\Resources\PostVersionResource;
use App\Models\Post;
use App\Models\PostVersion;
use App\Models\Room;
use App\Notifications\VersionReviewed;
use App\Support\Audit;
use App\Support\PostVersions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PostVersionController extends Controller
{
    /** Full history: the author and the room's supervisor only. */
    public function index(Post $post): JsonResponse
    {
        Gate::authorize('history', $post);

        $versions = $post->versions()->with('images')->orderByDesc('version_no')->get()
            ->map(fn ($version) => new PostVersionResource($version, true));

        return response()->json(['versions' => $versions]);
    }

    /** The author submits an edit. It waits for the supervisor. */
    public function store(PostVersionRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('edit', $post);

        $version = PostVersions::create(
            $post->room,
            $request->user(),
            $post,
            $request->safe()->only(['title', 'short_description']),
            $request->file('images'),
            $request->file('abstract'),
        );

        Audit::log('post.version_submitted', $request->user(), $post, ['version_no' => $version->version_no]);

        return response()->json(['version' => new PostVersionResource($version->load('images'), true)], 201);
    }

    /** The supervisor's review queue for one room. */
    public function pending(Request $request, Room $room): AnonymousResourceCollection
    {
        Gate::authorize('manage', $room);

        $versions = PostVersion::with(['post.author', 'images'])
            ->where('status', 'submitted')
            ->whereHas('post', fn ($q) => $q->where('room_id', $room->id)->where('status', 'active'))
            ->orderBy('submitted_at')
            ->paginate(max(1, min((int) $request->query('per_page', 15), 50)));

        return PostVersionResource::collection($versions);
    }

    public function approve(Request $request, Post $post, PostVersion $version): JsonResponse
    {
        Gate::authorize('review', $post);
        abort_unless($version->post_id === $post->id, 404);
        abort_unless($version->status === 'submitted', 422, 'Only versions waiting for review can be approved.');

        DB::transaction(function () use ($request, $post, $version) {
            $version->status = 'approved';
            $version->reviewed_by = $request->user()->id;
            $version->reviewed_at = now();
            $version->review_note = null;
            $version->save();

            $post->current_version_id = $version->id;
            $post->save();
        });

        Audit::log('post.version_approved', $request->user(), $post, ['version_no' => $version->version_no]);
        $this->tell($post, 'approved', $version->title);

        return response()->json(['version' => new PostVersionResource($version->load('images'), true)]);
    }

    public function reject(RejectVersionRequest $request, Post $post, PostVersion $version): JsonResponse
    {
        Gate::authorize('review', $post);
        abort_unless($version->post_id === $post->id, 404);
        abort_unless($version->status === 'submitted', 422, 'Only versions waiting for review can be rejected.');

        $reason = $request->validated('reason');
        $version->status = 'rejected';
        $version->reviewed_by = $request->user()->id;
        $version->reviewed_at = now();
        $version->review_note = $reason;
        $version->save();

        Audit::log('post.version_rejected', $request->user(), $post, ['version_no' => $version->version_no]);
        $this->tell($post, 'rejected', $version->title, $reason);

        return response()->json(['version' => new PostVersionResource($version->load('images'), true)]);
    }

    /** The email is sent after the answer is returned, and a failed email must not undo the decision. */
    private function tell(Post $post, string $status, string $title, ?string $reason = null): void
    {
        defer(function () use ($post, $status, $title, $reason) {
            try {
                $post->author->notify(new VersionReviewed($status, $title, $reason));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}