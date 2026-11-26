<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class PostVersionResource extends JsonResource
{
    public function __construct($resource, private bool $privileged = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $expires = now()->addMinutes(30);

        return [
            'id' => $this->id,
            'post_id' => $this->post_id,
            'version_no' => $this->version_no,
            'title' => $this->title,
            'short_description' => $this->short_description,
            'status' => $this->status,
            'submitted_at' => $this->submitted_at,
            'reviewed_at' => $this->when($this->privileged, fn () => $this->reviewed_at),
            'review_note' => $this->when($this->privileged, fn () => $this->review_note),
            'author' => $this->whenLoaded('post', fn () => $this->post->author?->display_name),
            'abstract_url' => URL::temporarySignedRoute('post-files.abstract', $expires, ['version' => $this->id]),
            'images' => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'sort_order' => $image->sort_order,
                'url' => URL::temporarySignedRoute('post-files.image', $expires, ['image' => $image->id]),
            ])->values(),
        ];
    }
}