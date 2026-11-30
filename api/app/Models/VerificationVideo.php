<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationVideo extends Model
{
    protected $fillable = []; // every field is set by the server

    protected $casts = [
        'challenge_expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'consent_at' => 'datetime',
        'auto_check' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}