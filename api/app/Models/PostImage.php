<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostImage extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    public function version()
    {
        return $this->belongsTo(PostVersion::class, 'post_version_id');
    }
}