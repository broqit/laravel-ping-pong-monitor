<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $available = array_keys((array) config('locales.available', ['en' => 'English']));
        $locale = session('locale', config('app.locale', 'en'));

        if (in_array($locale, $available)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
