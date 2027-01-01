<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $url = $this->input('url');
            // Only staff trigger a request to an outside address, and only for a new one.
            if (! $this->routeIs('admin.*') || $validator->errors()->isNotEmpty() || $url === $this->route('game')?->url) {
                return;
            }
            if ($this->refusesFrames($url)) {
                $validator->errors()->add('url', __('playzo.not_embeddable', ['host' => parse_url($url, PHP_URL_HOST)]));
            }
        });
    }

    /** Sites that answer with an error or not at all stay allowed, since some refuse servers only. */
    private function refusesFrames(string $url): bool
    {
        try {
            $response = Http::timeout(8)->withOptions(['stream' => true])
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/140 Mobile Safari/537.36'])
                ->get($url);
        } catch (\Throwable) {
            return false;
        }
        // Browsers ignore X-Frame-Options when frame-ancestors is present.
        if (preg_match('/frame-ancestors([^;,]*)/i', $response->header('Content-Security-Policy'), $match)) {
            $allowed = preg_split('/\s+/', strtolower(trim($match[1])));

            return ! array_intersect(['*', 'https:', 'https://*', strtolower(url('/')), parse_url(url('/'), PHP_URL_HOST)], $allowed);
        }

        return (bool) preg_match('/deny|sameorigin/i', $response->header('X-Frame-Options'));
    }
}
