<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Terapkan bahasa pilihan pengguna atau bahasa dari sesi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('app.available_locales', []));
        $locale = $request->user()?->locale ?? $request->session()->get('locale');

        if (! in_array($locale, $supported, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
