<?php

namespace App\Http\Controllers;

use App\Models\GameShare;
use Illuminate\Support\Facades\Storage;

class PlayerController extends Controller
{
    public function index()
    {
        return view('player', ['share' => null]);
    }

    public function share(string $code)
    {
        $share = GameShare::with('game')->where('code', $code)
            ->whereHas('game', fn ($q) => $q->published())->firstOrFail();

        return view('player', compact('share'));
    }

    public function image(string $file)
    {
        $path = 'covers/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function original(string $game)
    {
        abort_unless(\App\Models\Game::published()->originals()->where('url', 'originals/'.$game)->exists(), 404);
        $lang = in_array(request('lang'), config('playzo.languages'), true) ? request('lang') : 'ar';
        $html = strtr(file_get_contents(base_path('assets/playzo/originals/game.html')), [
            '__GAME__' => $game, '__LANG__' => $lang,
            '__ASSETS__' => asset('assets/playzo/originals'),
        ]);
        if (in_array($lang, ['ar', 'en'], true)) {
            $html = str_replace('<script src="'.asset('assets/playzo/originals').'/words/'.$lang.'.js"></script>', '', $html);
        }
        $html = str_replace(['.js"', '.css"'], ['.js?v=4"', '.css?v=4"'], $html);
        $ancestors = app()->environment('local') ? "'self' http://localhost:* http://127.0.0.1:*" : "'self'";

        return response($html)->header('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors $ancestors");
    }

    public function demo(string $game)
    {
        $language = request()->query('lang') === 'en' ? 'en' : 'ar';
        $ancestors = app()->environment('local') ? "'self' http://localhost:* http://127.0.0.1:*" : "'self'";

        return response()->view('demo', compact('game', 'language'))
            ->header('Content-Security-Policy', "default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors $ancestors");
    }
}
