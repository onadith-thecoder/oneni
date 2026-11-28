<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostViewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isAuthor = $viewer?->id === $this->author_id;
        $privileged = $viewer && ($isAuthor || $viewer->id === $this->room->supervisor_id);

        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'status' => $this->status,
            'author' => ['id' => $this->author->id, 'display_name' => $this->author->display_name],
            'is_mine' => $isAuthor,
            'version' => $this->currentVersion
                ? new PostVersionResource($this->currentVersion, $privileged)
                : null,
            'pending_version' => $this->when(
                $privileged && $this->pendingVersion,
                fn () => new PostVersionResource($this->pendingVersion, true)
            ),
            'likes_count' => (int) ($this->likes_count ?? 0),
            'comments_count' => (int) ($this->comments_count ?? 0),
            'liked_by_me' => (bool) ($this->liked_by_me ?? false),
            'reposted' => (bool) ($this->is_reposted ?? false),
            
            // score and feedback are private to the author and the room's supervisor
            'rating' => $this->when($privileged && $this->relationLoaded('rating'), fn () => $this->rating ? [
                'score' => $this->rating->score,
                'feedback' => $this->rating->feedback,
                'rated_at' => $this->rating->updated_at,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}