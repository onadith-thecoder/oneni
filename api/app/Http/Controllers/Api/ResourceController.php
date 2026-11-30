<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResourceRequest;
use App\Models\Room;
use App\Models\RoomResource;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ResourceController extends Controller
{
    private const MAX_PER_ROOM = 100;

    public function index(Room $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $items = $room->resources()->with('uploader')->orderByDesc('id')->get()
            ->map(fn ($r) => $this->item($r));

        return response()->json(['resources' => $items]);
    }

    public function store(ResourceRequest $request, Room $room): JsonResponse
    {
        Gate::authorize('manage', $room);

        abort_if($room->resources()->count() >= self::MAX_PER_ROOM, 422, 'This room already has the maximum number of resources.');

        $resource = new RoomResource;
        $resource->room_id = $room->id;                 // never from the client
        $resource->uploaded_by = $request->user()->id;  // never from the client
        $resource->title = $request->validated('title');
        $resource->type = $request->validated('type');

        if ($resource->type === 'file') {
            $file = $request->file('file');
            $ext = $file->extension() ?: 'bin'; // guessed from the real content, not from the client's file name
            $resource->url_or_path = $file->storeAs("room-resources/{$room->id}", Str::uuid().'.'.$ext, 'local');
        } else {
            $resource->url_or_path = $request->validated('url');
        }

        $resource->save();

        Audit::log('resource.added', $request->user(), $room, ['resource_id' => $resource->id, 'type' => $resource->type]);

        return response()->json(['resource' => $this->item($resource->refresh()->load('uploader'))], 201);
    }

    public function destroy(Request $request, Room $room, RoomResource $resource): JsonResponse
    {
        Gate::authorize('manage', $room);
        abort_unless($resource->room_id === $room->id, 404); // a resource of another room does not exist here

        if ($resource->type === 'file') {
            Storage::disk('local')->delete($resource->url_or_path);
        }
        $resourceId = $resource->id;
        $resource->delete();

        Audit::log('resource.deleted', $request->user(), $room, ['resource_id' => $resourceId]);

        return response()->json(['message' => 'The resource was removed.']);
    }

    private function item(RoomResource $r): array
    {
        $isFile = $r->type === 'file';

        return [
            'id' => $r->id,
            'title' => $r->title,
            'type' => $r->type,
            'url' => $isFile ? null : $r->url_or_path,
            'download_url' => $isFile
                ? URL::temporarySignedRoute('room-files.resource', now()->addMinutes(10), ['resource' => $r->id])
                : null,
            'added_by' => $r->uploader?->display_name,
            'created_at' => $r->created_at,
        ];
    }
}