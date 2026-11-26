<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PostImage;
use App\Models\PostVersion;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostFileController extends Controller
{
    private const HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'private, max-age=300',
    ];

    public function image(PostImage $image): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($image->image_path), 404);

        return Storage::disk('local')->response($image->image_path, null, self::HEADERS + ['Content-Disposition' => 'inline']);
    }

    public function abstract(PostVersion $version): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($version->abstract_path), 404);

        $name = 'abstract-v'.$version->version_no.'.'.pathinfo($version->abstract_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($version->abstract_path, $name, self::HEADERS);
    }
}