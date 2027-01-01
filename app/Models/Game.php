<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description', 'url', 'cover', 'preview_url',
        'status', 'review_note', 'target_score', 'max_score', 'signed_scores',
    ];

    // Hosted games in a cross-origin frame. They report play time but no scores.
    public const PROVIDERS = [
        'Mentogames' => 'https://mentogames.com/embed/',
        'GamePix' => 'https://play.gamepix.com/',
        'GameMonetize' => 'https://html5.gamemonetize.co/',
    ];

    protected $hidden = ['signing_key'];

    protected $casts = ['signed_scores' => 'boolean', 'target_score' => 'integer', 'max_score' => 'integer', 'signing_key' => 'encrypted', 'published_at' => 'datetime'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function developer()
    {
        return $this->belongsTo(User::class, 'developer_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('games.status', 'published');
    }

    public function scopeCards(Builder $query, ?User $user): Builder
    {
        return $query->published()
            ->with(['category', 'players' => fn ($q) => $q->select('game_id', 'favorite', 'liked', 'rating', 'best_score')
                ->where('user_id', $user?->id ?? 0)])
            ->withSum('players', 'plays')
            ->withMax('players', 'best_score')
            ->withAvg('players', 'rating')
            ->withCount([
                'players as rating_count' => fn ($q) => $q->whereNotNull('rating'),
                'players as likes_count' => fn ($q) => $q->where('liked', true),
            ]);
    }

    public function scopeOriginals(Builder $query): Builder
    {
        return $query->where('games.catalog_key', 'like', 'original-%');
    }

    public function scopeScorable(Builder $query): Builder
    {
        foreach (self::PROVIDERS as $url) {
            $query->where('games.url', 'not like', $url.'%');
        }

        return $query;
    }

    public function isExternalEmbed(): bool
    {
        return $this->provider() !== null;
    }

    public function provider(): ?string
    {
        foreach (self::PROVIDERS as $name => $url) {
            if (str_starts_with($this->url, $url)) {
                return $name;
            }
        }

        return null;
    }

    public function originalSlug(): ?string
    {
        return str_starts_with($this->catalog_key ?? '', 'original-') ? substr($this->catalog_key, 9) : null;
    }

    public function launchUrl(): string
    {
        return url($this->url);
    }

    public function coverUrl(): ?string
    {
        return $this->cover ? url($this->cover) : null;
    }
}
