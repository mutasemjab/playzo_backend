<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GameRequest extends FormRequest
{
    public function rules(): array
    {
        $admin = $this->routeIs('admin.*');
        $https = ['string', 'url', 'starts_with:https://', 'max:2048'];
        $game = $this->route('game');
        $url = $admin && $game && ($game->catalog_key || str_starts_with($game->url, 'demo/'))
            ? [Rule::in([$game->url])] : $https;

        $rules = [
            'category_id' => 'required|integer|exists:categories,id',
            'name' => 'required|string|max:120',
            'description' => 'required|string|max:2000',
            'url' => ['required', ...$url],
            'cover_url' => ['nullable', ...$https],
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:4096|dimensions:max_width=4096,max_height=4096',
            'preview_url' => ['nullable', ...$https],
            'target_score' => 'required|integer|min:1|max:1000000000',
            'max_score' => 'required|integer|gte:target_score|max:1000000000',
            'signed_scores' => 'sometimes|boolean',
        ];
        if ($admin && $game?->catalog_key) {
            $rules['signed_scores'] = 'sometimes|boolean|declined';
            if ($game->originalSlug()) {
                $rules['max_score'] = 'required|integer|in:150|gte:target_score';
            }
        }
        if ($admin) {
            $rules['status'] = 'required|in:pending,published,rejected,archived';
            $rules['review_note'] = 'nullable|string|max:500';
        }

        return $rules;
    }
}
