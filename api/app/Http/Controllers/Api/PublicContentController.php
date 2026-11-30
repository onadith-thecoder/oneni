<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsUpdate;
use App\Models\PlatformReview;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicContentController extends Controller
{
    /** Everything the landing page needs in one call. */
    public function landing(): JsonResponse
    {
        // only approved reviews from users who are still approved
        $reviews = fn () => PlatformReview::where('status', 'approved')
            ->whereHas('user', fn ($u) => $u->where('account_status', 'approved'));

        $members = User::where('users.account_status', 'approved')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->selectRaw('roles.name as role, count(*) as total')
            ->groupBy('roles.name')
            ->pluck('total', 'role');

        $average = $reviews()->avg('rating');

        return response()->json([
            'news' => $this->published()->limit(3)->get()->map(fn ($n) => $this->card($n)),
            'reviews' => $reviews()->with('user.role')
                ->latest('id')->limit(6)->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'display_name' => $r->user->display_name,   // "Nimal P." and nothing else about them
                    'role' => $r->user->role?->name,
                    'rating' => $r->rating,
                    'body' => $r->body,
                    'created_at' => $r->created_at,
                ]),
            'stats' => [
                'reviews_count' => $reviews()->count(),
                'average_rating' => $average ? round((float) $average, 1) : null,
                'students' => (int) ($members['student'] ?? 0),
                'supervisors' => (int) ($members['supervisor'] ?? 0),
                'industry_experts' => (int) ($members['industry_expert'] ?? 0),
                'posts' => Post::where('status', 'active')->count(),
            ],
        ]);
    }

    /** Published news, newest first. */
    public function news(Request $request): JsonResponse
    {
        $items = $this->published()
            ->paginate(max(1, min((int) $request->query('per_page', 10), 30)))
            ->through(fn ($n) => $this->card($n));

        return response()->json($items);
    }

    public function newsShow(NewsUpdate $newsItem): JsonResponse
    {
        abort_if($newsItem->published_at === null, 404); // drafts do not exist for the public

        return response()->json(['news' => $this->card($newsItem) + ['body' => $newsItem->body]]);
    }

    /** A draft is a row with no published_at. */
    private function published()
    {
        return NewsUpdate::whereNotNull('published_at')
            ->orderByDesc('published_at')->orderByDesc('id');
    }

    private function card(NewsUpdate $n): array
    {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'summary' => $n->summary,
            'published_at' => $n->published_at,
        ];
    }
}