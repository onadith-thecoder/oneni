<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function versions()
    {
        return $this->hasMany(PostVersion::class);
    }

    public function currentVersion()
    {
        return $this->belongsTo(PostVersion::class, 'current_version_id');
    }

    public function pendingVersion()
    {
        return $this->hasOne(PostVersion::class)->where('status', 'submitted');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function likes()
    {
        return $this->hasMany(PostLike::class);
    }

    public function rating()
    {
        return $this->hasOne(Rating::class);
    }

    public function repost()
    {
        return $this->hasOne(Repost::class);
    }

    /** Adds likes_count, comments_count and liked_by_me to a posts query. */
    public function scopeWithFeedback($query, int $userId)
    {
        return $query
            ->withCount([
                'likes',
                'comments as comments_count' => fn ($q) => $q->where('visibility', 'room'),
            ])
            ->withExists(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $userId)]);
    }
}