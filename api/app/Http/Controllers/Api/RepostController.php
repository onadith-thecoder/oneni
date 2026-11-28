<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RepostRequest;
use App\Models\Post;
use App\Models\Repost;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RepostController extends Controller
{
    public function store(RepostRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('repost', $post);
        abort_if($post->repost()->exists(), 422, 'This post is already on the public dashboard.');

        $repost = new Repost(['note' => $request->validated('note')]);
        $repost->post_id = $post->id;
        $repost->supervisor_id = $request->user()->id; // never from the client

        try {
            $repost->save();
        } catch (UniqueConstraintViolationException) {
            abort(422, 'This post is already on the public dashboard.'); // double click
        }

        Audit::log('post.reposted', $request->user(), $post);

        $repost->refresh();

        return response()->json(['repost' => [
            'post_id' => $repost->post_id,
            'note' => $repost->note,
            'reposted_at' => $repost->reposted_at,
        ]], 201);
    }

    /** Withdraws the post from the dashboard. Its contact requests are removed with it. */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        Gate::authorize('repost', $post);

        $repost = $post->repost;
        abort_unless($repost, 404);

        $removed = $repost->contactRequests()->count();
        $repost->delete();

        Audit::log('post.unreposted', $request->user(), $post, ['contact_requests_removed' => $removed]);

        return response()->json(['message' => 'The post was removed from the public dashboard.']);
    }
}