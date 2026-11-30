<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsUpdate extends Model
{
    protected $table = 'news_updates';

    protected $fillable = []; // every field is set by the server

    protected $casts = [
        'published_at' => 'datetime',
    ];
}