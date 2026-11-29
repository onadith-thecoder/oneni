<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BoardResource extends JsonResource
{
    public function __construct($resource, private bool $privileged = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'room_id' => $this->room_id,
            'month' => $this->month->format('Y-m'),
            'published_at' => $this->published_at,
            'published_by' => $this->publisher?->display_name,
            'entries' => $this->entries->map(function ($entry) {
                $post = $entry->post;
                $active = $post && $post->status === 'active';

                $row = [
                    'rank' => $entry->rank,
                    'post' => $active
                        ? [
                            'id' => $post->id,
                            'title' => $post->currentVersion?->title,
                            'author' => $post->author->display_name,
                            'removed' => false,
                        ]
                        : ['id' => null, 'title' => null, 'author' => null, 'removed' => true],
                ];

                if ($this->privileged) {
                    $row['score'] = $entry->score; // ratings are private to the supervisor
                }

                return $row;
            })->all(),
        ];
    }
}