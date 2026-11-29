<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyBoard extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    protected $casts = [
        'month' => 'date',
        'published_at' => 'datetime',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function entries()
    {
        return $this->hasMany(MonthlyBoardEntry::class, 'board_id')->orderBy('rank');
    }

        public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}