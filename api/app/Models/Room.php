<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['name', 'institute', 'batch', 'class_name', 'subject'];

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function approvedEmails()
    {
        return $this->hasMany(RoomApprovedEmail::class);
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'room_members')->withPivot('joined_at');
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function resources()
    {
        return $this->hasMany(RoomResource::class);
    }
}