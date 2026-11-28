<?php

namespace Tests\Concerns;

use App\Models\Post;
use App\Models\PostImage;
use App\Models\PostVersion;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Repost;

trait CreatesPosts
{
    use CreatesRooms;

    protected function makePost(Room $room, User $author, string $title = 'My Study'): Post
    {
        $post = new Post();
        $post->room_id = $room->id;
        $post->author_id = $author->id;
        $post->status = 'active';
        $post->save();

        $version = $this->makeVersion($post, 1, 'approved', $title);
        $post->current_version_id = $version->id;
        $post->save();

        return $post->fresh();
    }

    protected function makeVersion(Post $post, int $number, string $status, string $title = 'My Study'): PostVersion
    {
        $abstract = "post-abstracts/{$post->id}/".Str::uuid().'.pdf';
        $image = "post-images/{$post->id}/".Str::uuid().'.jpg';
        Storage::disk('local')->put($abstract, '%PDF-1.4 test');
        Storage::disk('local')->put($image, 'fake image bytes');

        $version = PostVersion::forceCreate([
            'post_id' => $post->id,
            'version_no' => $number,
            'title' => $title,
            'short_description' => 'About '.$title,
            'abstract_path' => $abstract,
            'status' => $status,
            'submitted_at' => now(),
        ]);
        PostImage::forceCreate(['post_version_id' => $version->id, 'image_path' => $image, 'sort_order' => 1]);

        return $version;
    }
    
        protected function makeRepost(Post $post, User $supervisor, ?string $note = null): Repost
    {
        return Repost::forceCreate([
            'post_id' => $post->id, 'supervisor_id' => $supervisor->id,
            'note' => $note, 'reposted_at' => now(),
        ]);
    }
}