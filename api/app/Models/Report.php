<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = []; // every field is set by the server

    protected $casts = [
        'handled_at' => 'datetime',
        'target_sent_at' => 'datetime',
        'author_notified_at' => 'datetime',
        'content_removed' => 'boolean',
    ];

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function targetAuthor()
    {
        return $this->belongsTo(User::class, 'target_author_id');
    }
}
