<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationDocument extends Model
{
    public $timestamps = false;

    protected $fillable = ['doc_type', 'file_path'];

    protected $casts = [
        'submitted_at' => 'datetime',
        'delete_after' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}