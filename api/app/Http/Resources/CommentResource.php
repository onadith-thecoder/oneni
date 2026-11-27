<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $role = $this->user->role?->name;

        return [
            'id' => $this->id,
            'post_id' => $this->post_id,
            'parent_id' => $this->parent_id,
            'body' => $this->body,
            'author' => [
                'id' => $this->user->id,
                'display_name' => $this->user->display_name,
                'role' => $role,
            ],
            'is_supervisor' => $role === 'supervisor',
            'is_mine' => $request->user()?->id === $this->user_id,
            'created_at' => $this->created_at,
            'replies' => CommentResource::collection($this->whenLoaded('replies')),
        ];
    }
}