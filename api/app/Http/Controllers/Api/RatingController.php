<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RatingRequest;
use App\Models\Post;
use App\Models\Rating;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class RatingController extends Controller
{
    public function update(RatingRequest $request, Post $post): JsonResponse
    {
        Gate::authorize('rate', $post);

        $rating = Rating::where('post_id', $post->id)->where('supervisor_id', $request->user()->id)->first()
            ?? new Rating();

        $rating->fill($request->validated());           // score and feedback only
        $rating->post_id = $post->id;
        $rating->supervisor_id = $request->user()->id;  // never from the client
        $rating->save();

        Audit::log('rating.set', $request->user(), $post, ['score' => $rating->score]);

        return response()->json(['rating' => [
            'score' => $rating->score,
            'feedback' => $rating->feedback,
            'rated_at' => $rating->updated_at,
        ]]);
    }
}