<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomApprovedEmail extends Model
{
    public $timestamps = false;

    protected $fillable = ['email'];

    protected $casts = ['created_at' => 'datetime'];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}