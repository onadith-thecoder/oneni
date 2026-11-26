<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomViewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOwner = $request->user()?->id === $this->supervisor_id;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'institute' => $this->institute,
            'batch' => $this->batch,
            'class_name' => $this->class_name,
            'subject' => $this->subject,
            'status' => $this->status,
            'room_code' => $this->when($isOwner, $this->room_code),
            'supervisor' => $this->whenLoaded('supervisor', fn () => $this->supervisor->display_name),
            'members_count' => $this->whenCounted('members'),
            'created_at' => $this->created_at,
        ];
    }
}