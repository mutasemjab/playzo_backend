<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');
        $lang = $request->header('lang');
        app()->setLocale(in_array($lang, config('playzo.languages'), true) ? $lang : 'en');

        return $next($request)->header('Cache-Control', 'private, no-store');
    }
}
