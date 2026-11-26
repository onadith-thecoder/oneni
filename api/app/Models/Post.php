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
}