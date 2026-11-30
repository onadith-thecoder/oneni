<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformReview extends Model
{
    protected $fillable = []; // every field is set by the server

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}