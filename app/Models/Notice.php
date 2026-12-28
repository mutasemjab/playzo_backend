<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'send_at' => 'datetime', 'expires_at' => 'datetime', 'published_at' => 'datetime', 'cancelled_at' => 'datetime',
    ];

    public function copyFor(string $locale): array
    {
        if ($locale === 'en' && $this->title_en && $this->body_en) {
            return ['title' => $this->title_en, 'body' => $this->body_en];
        }

        return ['title' => $this->title, 'body' => $this->body];
    }

    public function targetAvailable(): bool
    {
        return (! $this->game_id || Game::published()->whereKey($this->game_id)->exists())
            && (! $this->challenge_id || Challenge::active()->where('game_id', $this->game_id)->whereKey($this->challenge_id)->exists());
    }
}
