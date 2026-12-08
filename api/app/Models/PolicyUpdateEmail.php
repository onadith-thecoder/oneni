<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyUpdateEmail extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    protected $casts = ['sent_at' => 'datetime'];
}
