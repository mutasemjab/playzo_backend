<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlaySession extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'last_pulse_at' => 'datetime', 'finished_at' => 'datetime', 'verified' => 'boolean'];

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}
