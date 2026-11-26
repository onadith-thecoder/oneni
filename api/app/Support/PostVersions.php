<?php

namespace App\Support;

use App\Models\Post;
use App\Models\PostImage;
use App\Models\PostVersion;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostVersions
{
    /**
     * With $post = null: creates a new post whose first version is published at once.
     * With a post: creates the next version, waiting for review.
     * Images or abstract left out are carried over from the current version.
     *
     * @param  UploadedFile[]|null  $images
     */
    public static function create(Room $room, User $author, ?Post $post, array $data, ?array $images, ?UploadedFile $abstract): PostVersion
    {
        $stored = []; // files written so far, deleted again if anything fails

        try {
            return DB::transaction(function () use ($room, $author, $post, $data, $images, $abstract, &$stored) {
                $first = $post === null;

                if ($first) {
                    $post = new Post();
                    $post->room_id = $room->id;
                    $post->author_id = $author->id;
                    $post->status = 'active';
                    $post->save();
                    $previous = null;
                } else {
                    Post::whereKey($post->id)->lockForUpdate()->first(); // one edit at a time
                    abort_if(
                        $post->versions()->where('status', 'submitted')->exists(),
                        422,
                        'You already have a version waiting for review.'
                    );
                    $previous = $post->currentVersion()->with('images')->first();
                }

                $version = new PostVersion($data); // title and short_description only
                $version->post_id = $post->id;
                $version->version_no = ((int) $post->versions()->max('version_no')) + 1;
                $version->abstract_path = $abstract
                    ? self::put($abstract, "post-abstracts/{$post->id}", $stored)
                    : $previous?->abstract_path;
                $version->status = $first ? 'approved' : 'submitted';
                if ($first) {
                    $version->reviewed_at = now();
                    $version->review_note = 'First version is published automatically.';
                }
                $version->save();

                if ($images) {
                    foreach (array_values($images) as $i => $file) {
                        self::addImage($version, self::put($file, "post-images/{$post->id}", $stored), $i + 1);
                    }
                } else {
                    foreach ($previous->images as $old) {
                        self::addImage($version, $old->image_path, $old->sort_order);
                    }
                }

                if ($first) {
                    $post->current_version_id = $version->id;
                    $post->save();
                }

                return $version->refresh();
            });
        } catch (\Throwable $e) {
            foreach ($stored as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    /** Private disk, random name, extension taken from the real file content. */
    private static function put(UploadedFile $file, string $dir, array &$stored): string
    {
        $path = $file->storeAs($dir, Str::uuid().'.'.$file->extension(), 'local');
        $stored[] = $path;

        return $path;
    }

    private static function addImage(PostVersion $version, string $path, int $order): void
    {
        $image = new PostImage();
        $image->post_version_id = $version->id;
        $image->image_path = $path;
        $image->sort_order = $order;
        $image->save();
    }
}