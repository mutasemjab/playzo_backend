<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Challenge extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['rotation_key'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function isOpen(): bool
    {
        return now()->gte($this->starts_at) && now()->lt($this->ends_at);
    }
}
