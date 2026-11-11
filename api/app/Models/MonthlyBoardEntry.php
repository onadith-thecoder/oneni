<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyBoardEntry extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    public function board()
    {
        return $this->belongsTo(MonthlyBoard::class, 'board_id');
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}