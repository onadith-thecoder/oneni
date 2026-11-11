<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactRequest extends Model
{
    public $timestamps = false;

    protected $fillable = ['message'];

    protected $casts = [
        'created_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function repost()
    {
        return $this->belongsTo(Repost::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }
}