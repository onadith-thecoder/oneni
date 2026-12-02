<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsentRecord extends Model
{
    protected $fillable = [];   // always created by the server (App\Support\Consent)

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime', 'withdrawn_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}