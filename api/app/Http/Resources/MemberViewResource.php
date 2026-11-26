<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberViewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $room = $request->route('room');
        $isOwner = $room && $request->user()?->id === $room->supervisor_id;

        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'institution_name' => $this->institution_name,
            'email' => $this->when($isOwner, $this->email),
            'joined_at' => $this->pivot?->joined_at,
        ];
    }
}