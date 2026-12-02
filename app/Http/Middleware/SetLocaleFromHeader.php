<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromHeader
{
    /**
     * @var array<int, string>
     */
    private const SupportedLocales = ['en', 'fr'];

    /**
     * Apply the locale requested through the Accept-Language header.
     */
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($request->getPreferredLanguage(self::SupportedLocales) ?? 'en');

        return $next($request);
    }
}
