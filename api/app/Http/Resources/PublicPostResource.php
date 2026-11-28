<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'author' => $this->author->display_name,               // "Nimal P."
            'reposted_by' => $this->repost->supervisor->display_name,
            'subject' => $this->room->subject,                     // no institute, batch or room code
            'note' => $this->repost->note,
            'reposted_at' => $this->repost->reposted_at,
            'version' => new PostVersionResource($this->currentVersion, false),
            'likes_count' => (int) ($this->likes_count ?? 0),
            'comments_count' => (int) ($this->comments_count ?? 0),
            'liked_by_me' => (bool) ($this->liked_by_me ?? false),
            'is_mine' => $viewer?->id === $this->author_id,
            // for experts: the status of the request they already sent for this post, if any
            'my_contact_request' => $this->repost->relationLoaded('contactRequests')
                ? $this->repost->contactRequests->first()?->status
                : null,
        ];
    }
}