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
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}