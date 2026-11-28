<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $accepted = $this->status === 'accepted';
        $isSupervisor = $viewer?->id === $this->supervisor_id;
        $isRequester = $viewer?->id === $this->requester_id;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'message' => $this->message,
            'created_at' => $this->created_at,
            'responded_at' => $this->responded_at,
            'post' => [
                'id' => $this->repost?->post_id,
                'title' => $this->repost?->post?->currentVersion?->title,
            ],
            'requester' => [
                'display_name' => $this->requester->display_name,
                'institution_name' => $this->requester->institution_name,
                'institution_type' => $this->requester->institution_type,
                'email' => $this->when($isSupervisor && $accepted, fn () => $this->requester->email),
            ],
            'supervisor' => [
                'display_name' => $this->supervisor->display_name,
                'email' => $this->when($isRequester && $accepted, fn () => $this->supervisor->email),
            ],
        ];
    }
}