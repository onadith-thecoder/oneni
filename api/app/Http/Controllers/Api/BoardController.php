<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublishBoardRequest;
use App\Http\Resources\BoardResource;
use App\Models\MonthlyBoard;
use App\Models\MonthlyBoardEntry;
use App\Models\Post;
use App\Models\Room;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BoardController extends Controller
{
    private const WITH = ['publisher', 'entries.post.currentVersion', 'entries.post.author'];

    /** Published boards of a room, newest month first. Members and the supervisor. */
    public function index(Room $room): JsonResponse
    {
        Gate::authorize('view', $room); // outsiders: 404

        $boards = MonthlyBoard::where('room_id', $room->id)
            ->withCount('entries')
            ->orderByDesc('month')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'month' => $b->month->format('Y-m'),
                'published_at' => $b->published_at,
                'entries_count' => $b->entries_count,
            ]);

        return response()->json(['boards' => $boards]);
    }

    public function show(Request $request, MonthlyBoard $board): JsonResponse
    {
        $room = $board->room;
        Gate::authorize('view', $room);

        $board->load(self::WITH);

        return response()->json(['board' => new BoardResource($board, $request->user()->can('manage', $room))]);
    }

    /** Helps the supervisor choose: rated, active posts of that month, highest score first. */
    public function candidates(Request $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);
        $request->validate(['month' => ['required', 'date_format:Y-m']]);

        $start = Carbon::createFromFormat('!Y-m', $request->query('month'));
        $end = $start->copy()->endOfMonth();

        $candidates = Post::where('room_id', $room->id)
            ->where('status', 'active')
            ->whereBetween('created_at', [$start, $end])
            ->whereHas('rating')
            ->with(['rating', 'currentVersion', 'author'])
            ->get()
            ->sortByDesc(fn ($p) => $p->rating->score)
            ->values()
            ->take(50)
            ->map(fn ($p) => [
                'post_id' => $p->id,
                'title' => $p->currentVersion?->title,
                'author' => $p->author->display_name,
                'score' => $p->rating->score,
            ]);

        return response()->json(['candidates' => $candidates]);
    }

    /** Publishes the board in one step. Only the room's supervisor. */
    public function store(PublishBoardRequest $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        $month = Carbon::createFromFormat('!Y-m', $request->validated('month'))->toDateString();
        $entries = collect($request->validated('entries'));

        abort_if(
            MonthlyBoard::where('room_id', $room->id)->where('month', $month)->exists(),
            422,
            'A board for this month already exists. Delete it first to publish a new one.'
        );

        // posts must be active, in THIS room (never trust ids from the client) and rated
        $posts = Post::where('room_id', $room->id)
            ->where('status', 'active')
            ->whereIn('id', $entries->pluck('post_id'))
            ->with('rating')
            ->get()
            ->keyBy('id');

        abort_if($posts->count() !== $entries->count(), 422, 'One or more posts cannot be used on this board.');
        abort_if($posts->contains(fn ($p) => $p->rating === null), 422, 'Every post on the board must be rated first.');

        try {
            $board = DB::transaction(function () use ($request, $room, $month, $entries, $posts) {
                $board = new MonthlyBoard;
                $board->room_id = $room->id;
                $board->month = $month;
                $board->published_by = $request->user()->id; // never from the client
                $board->published_at = now();
                $board->save();

                foreach ($entries as $row) {
                    $entry = new MonthlyBoardEntry;
                    $entry->board_id = $board->id;
                    $entry->post_id = (int) $row['post_id'];
                    $entry->rank = (int) $row['rank'];
                    $entry->score = $posts[(int) $row['post_id']]->rating->score; // snapshot
                    $entry->save();
                }

                return $board;
            });
        } catch (UniqueConstraintViolationException) {
            abort(422, 'A board for this month already exists.'); // double click
        }

        Audit::log('board.published', $request->user(), $room, ['month' => $month, 'entries' => $entries->count()]);

        $board->load(self::WITH);

        return response()->json(['board' => new BoardResource($board, true)], 201);
    }

    /** For a board published by mistake. Its entries are removed with it. */
    public function destroy(Request $request, MonthlyBoard $board): JsonResponse
    {
        $room = $board->room;
        Gate::authorize('manage', $room);

        $month = $board->month->format('Y-m');
        $board->delete();

        Audit::log('board.deleted', $request->user(), $room, ['month' => $month]);

        return response()->json(['message' => 'The board was deleted.']);
    }
}