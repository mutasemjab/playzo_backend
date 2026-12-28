<?php

namespace App\Services\Catalog;

use App\Models\Game;
use App\Models\User;
use App\Services\Competition\Rotation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GamePublisher
{
    public function __construct(private Rotation $rotation)
    {
    }

    public function submit(User $developer, Game $game, array $data): Game
    {
        return DB::transaction(function () use ($developer, $game, $data) {
            if ($game->exists) {
                $game = Game::where('developer_id', $developer->id)->lockForUpdate()->findOrFail($game->id);
                abort_unless(in_array($game->status, ['pending', 'rejected'], true), 409, 'Game cannot be revised.');
            }
            $game->developer_id = $developer->id;

            return $this->save($game, ['status' => 'pending', 'review_note' => null] + $data);
        });
    }

    public function moderate(Game $game, array $data): Game
    {
        $game = DB::transaction(function () use ($game, $data) {
            if ($game->exists) {
                $game = Game::lockForUpdate()->findOrFail($game->id);
            }

            return $this->save($game, $data);
        });
        $this->rotation->run();

        return $game;
    }

    private function save(Game $game, array $data): Game
    {
        $game->fill($data);
        $game->signed_scores = (bool) ($data['signed_scores'] ?? false);
        if ($game->exists && $game->isDirty('signed_scores') && $game->players()->where('plays', '>', 0)->exists()) {
            throw ValidationException::withMessages(['signed_scores' => __('playzo.score_locked')]);
        }
        if ($game->signed_scores && ! $game->signing_key) {
            $game->signing_key = Str::random(64);
        }

        if (($data['image'] ?? null) instanceof UploadedFile) {
            $path = $data['image']->store('covers', 'local');
            abort_unless($path, 500, 'Cover upload failed.');
            $game->cover = 'media/'.$path;
        } elseif (! empty($data['cover_url'])) {
            $game->cover = $data['cover_url'];
        }
        if ($game->status === 'published') {
            $game->published_at ??= now();
        }
        $game->save();

        return $game;
    }
}
