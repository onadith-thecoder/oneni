<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\PlatformReview;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $review = PlatformReview::where('user_id', $request->user()->id)->first();

        return response()->json(['review' => $review ? $this->own($review) : null]);
    }

    /** Creates or edits my review. Every change goes back to "pending" for the admin. */
    public function upsert(ReviewRequest $request): JsonResponse
    {
        $user = $request->user();
        $review = PlatformReview::where('user_id', $user->id)->first() ?? new PlatformReview;
        $isNew = ! $review->exists;

        $review->user_id = $user->id;           // never from the client
        $review->rating = (int) $request->validated('rating');
        $review->body = $request->validated('body');
        $review->status = 'pending';            // never from the client
        $review->reviewed_by = null;
        $review->reviewed_at = null;

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            abort(422, 'Please try again.'); // two clicks at the same moment
        }

        return response()->json(['review' => $this->own($review->refresh())], $isNew ? 201 : 200);
    }

    public function destroy(Request $request): JsonResponse
    {
        PlatformReview::where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => 'Your review was deleted.']);
    }

    private function own(PlatformReview $review): array
    {
        return [
            'rating' => $review->rating,
            'body' => $review->body,
            'status' => $review->status,
            'updated_at' => $review->updated_at,
        ];
    }
}