<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NewsRequest;
use App\Models\NewsUpdate;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    /** All news, drafts included. ?status=draft|published */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', 'in:draft,published']]);

        $items = NewsUpdate::query()
            ->when($request->query('status') === 'draft', fn ($q) => $q->whereNull('published_at'))
            ->when($request->query('status') === 'published', fn ($q) => $q->whereNotNull('published_at'))
            ->orderByDesc('id')
            ->paginate(max(1, min((int) $request->query('per_page', 20), 50)))
            ->through(fn ($n) => $this->full($n));

        return response()->json($items);
    }

    public function store(NewsRequest $request): JsonResponse
    {
        $news = new NewsUpdate;
        $news->admin_id = $request->user()->id;
        $news->title = $request->validated('title');
        $news->summary = $request->validated('summary');
        $news->body = $request->validated('body');
        $news->published_at = null; // publishing is a separate, deliberate step
        $news->save();

        $this->audit($request, 'news.created', $news);

        return response()->json(['news' => $this->full($news->refresh())], 201);
    }

    public function update(NewsRequest $request, NewsUpdate $newsItem): JsonResponse
    {
        $newsItem->title = $request->validated('title');
        $newsItem->summary = $request->validated('summary');
        $newsItem->body = $request->validated('body');
        $newsItem->save();

        $this->audit($request, 'news.updated', $newsItem);

        return response()->json(['news' => $this->full($newsItem->refresh())]);
    }

    public function destroy(Request $request, NewsUpdate $newsItem): JsonResponse
    {
        $newsItem->delete();

        $this->audit($request, 'news.deleted', $newsItem);

        return response()->json(['message' => 'The news item was deleted.']);
    }

    public function publish(Request $request, NewsUpdate $newsItem): JsonResponse
    {
        $changed = NewsUpdate::where('id', $newsItem->id)->whereNull('published_at')
            ->update(['published_at' => now()]);
        abort_if($changed === 0, 422, 'This news item is already published.');

        $this->audit($request, 'news.published', $newsItem);

        return response()->json(['news' => $this->full($newsItem->refresh())]);
    }

    public function unpublish(Request $request, NewsUpdate $newsItem): JsonResponse
    {
        $changed = NewsUpdate::where('id', $newsItem->id)->whereNotNull('published_at')
            ->update(['published_at' => null]);
        abort_if($changed === 0, 422, 'This news item is not published.');

        $this->audit($request, 'news.unpublished', $newsItem);

        return response()->json(['news' => $this->full($newsItem->refresh())]);
    }

    private function audit(Request $request, string $action, NewsUpdate $news): void
    {
        Audit::log($action, $request->user(), $request->user(), ['news_id' => $news->id]);
    }

    private function full(NewsUpdate $n): array
    {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'summary' => $n->summary,
            'body' => $n->body,
            'status' => $n->published_at ? 'published' : 'draft',
            'published_at' => $n->published_at,
            'created_at' => $n->created_at,
        ];
    }
}