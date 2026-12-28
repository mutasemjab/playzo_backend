<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameShare extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }
}
