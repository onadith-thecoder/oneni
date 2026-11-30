<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformReview;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** The queue: pending reviews by default, oldest first. ?status=pending|approved|rejected */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']]);

        $reviews = PlatformReview::with('user.role')
            ->where('status', $request->query('status', 'pending'))
            ->orderBy('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)))
            ->through(fn ($r) => [
                'id' => $r->id,
                'status' => $r->status,
                'rating' => $r->rating,
                'body' => $r->body,
                'created_at' => $r->created_at,
                'user' => ['display_name' => $r->user->display_name, 'role' => $r->user->role?->name], // never an email
            ]);

        return response()->json($reviews);
    }

    public function approve(Request $request, PlatformReview $review): JsonResponse
    {
        return $this->decide($request, $review, 'approved');
    }

    public function reject(Request $request, PlatformReview $review): JsonResponse
    {
        return $this->decide($request, $review, 'rejected');
    }

    private function decide(Request $request, PlatformReview $review, string $status): JsonResponse
    {
        $admin = $request->user();

        // one atomic step; an already approved review can still be rejected (and the other way round)
        $changed = PlatformReview::where('id', $review->id)->where('status', '<>', $status)
            ->update(['status' => $status, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
        abort_if($changed === 0, 422, "This review is already {$status}.");

        Audit::log('review.'.$status, $admin, $admin, ['review_id' => $review->id]);

        return response()->json(['review' => ['id' => $review->id, 'status' => $status]]);
    }
}