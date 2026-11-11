<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomResource extends Model
{
    protected $table = 'resources';

    public $timestamps = false;

    protected $fillable = ['title', 'type', 'url_or_path'];

    protected $casts = ['created_at' => 'datetime'];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}