<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Order: user preference → session (guest selector) → browser → default.
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(self::resolve($request));

        return $next($request);
    }

    /** Also used by error pages, which may render before this middleware (no session yet). */
    public static function resolve(Request $request): string
    {
        $locale = collect([
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
            self::browserLocale($request),
        ])->first(fn (?string $locale) => in_array($locale, config('app.supported_locales'), true));

        return $locale ?? config('app.locale');
    }

    private static function browserLocale(Request $request): ?string
    {
        $language = strtolower((string) $request->getPreferredLanguage());

        return str_starts_with($language, 'pt') ? 'pt_BR' : null;
    }
}
