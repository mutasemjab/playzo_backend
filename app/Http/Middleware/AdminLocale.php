<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminLocale
{
    public function handle(Request $request, Closure $next)
    {
        if (in_array($request->query('lang'), ['ar', 'en'], true)) {
            $request->session()->put('admin_locale', $request->query('lang'));
        }
        app()->setLocale($request->session()->get('admin_locale', 'ar'));

        return $next($request);
    }
}
