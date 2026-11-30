<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RoomResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResourceFileController extends Controller
{
    public function show(RoomResource $resource)
    {
        abort_unless(
            $resource->type === 'file' && Storage::disk('local')->exists($resource->url_or_path),
            404
        );

        $ext = pathinfo($resource->url_or_path, PATHINFO_EXTENSION);
        $name = (Str::slug($resource->title) ?: 'resource').'.'.$ext;

        $response = Storage::disk('local')->download($resource->url_or_path, $name); // always a download, never shown inline
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}