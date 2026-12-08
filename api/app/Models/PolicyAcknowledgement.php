<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyAcknowledgement extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    protected $casts = ['accepted_at' => 'datetime'];
}
