<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class GameResource extends JsonResource
{
    public function toArray($request): array
    {
        $player = $this->players->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category,
            'url' => $this->launchUrl(),
            'cover_url' => $this->coverUrl(),
            'preview_url' => $this->preview_url,
            'original' => $this->originalSlug(),
            'provider' => $this->provider(),
            'score_mode' => $this->isExternalEmbed() ? 'time_only' : ($this->signed_scores ? 'signed' : 'casual'),
            'max_score' => $this->max_score,
            'target_score' => $this->target_score,
            'play_count' => (int) $this->players_sum_plays,
            'high_score' => $this->players_max_best_score,
            'rating' => $this->rating_count ? round($this->players_avg_rating, 2) : null,
            'ratings' => $this->rating_count,
            'is_favorite' => $player?->favorite ?? false,
            'is_liked' => $player?->liked ?? false,
            'likes' => (int) $this->likes_count,
            'my_rating' => $player?->rating,
            'my_best' => $player?->best_score,
            'players_24h' => $this->when(isset($this->players_24h), (int) $this->players_24h),
            'trend_score' => $this->when(isset($this->trend_score), (float) $this->trend_score),
            'challenges' => $this->whenLoaded('challenges'),
        ];
    }
}
