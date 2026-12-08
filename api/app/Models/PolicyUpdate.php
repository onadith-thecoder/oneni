<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyUpdate extends Model
{
    public $timestamps = false;

    protected $fillable = []; // set by the server (policy:announce)

    protected $casts = [
        'policy_reviewed' => 'date',
        'announced_at' => 'datetime',
    ];
}
