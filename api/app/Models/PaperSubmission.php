<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaperSubmission extends Model
{
    public $timestamps = false;

    protected $fillable = ['method', 'file_name', 'drive_link'];

    protected $casts = ['sent_at' => 'datetime'];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }
}