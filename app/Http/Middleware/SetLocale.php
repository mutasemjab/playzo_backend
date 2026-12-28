<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');
        app()->setLocale($request->header('lang') === 'ar' ? 'ar' : 'en');

        return $next($request)->header('Cache-Control', 'private, no-store');
    }
}
