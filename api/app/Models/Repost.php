<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Repost extends Model
{
    public $timestamps = false;

    protected $fillable = ['note'];

    protected $casts = ['reposted_at' => 'datetime'];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function contactRequests()
    {
        return $this->hasMany(ContactRequest::class);
    }
}