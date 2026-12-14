<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        $locale = $request->session()->get('locale', config('app.locale'));
        app()->setLocale(is_string($locale) && in_array($locale, ['es', 'en'], true) ? $locale : 'es');

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
