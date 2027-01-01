<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GamePlayer extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'game_id', 'favorite', 'liked', 'rating', 'progress'];

    protected $casts = ['favorite' => 'boolean', 'liked' => 'boolean', 'progress' => 'array'];
}
