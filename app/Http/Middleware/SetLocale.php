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
        $supported = config('app.supported_locales');

        $locale = collect([
            $request->user()?->locale,
            $request->session()->get('locale'),
            $this->browserLocale($request),
        ])->first(fn (?string $locale) => in_array($locale, $supported, true));

        app()->setLocale($locale ?? config('app.locale'));

        return $next($request);
    }

    private function browserLocale(Request $request): ?string
    {
        $language = strtolower((string) $request->getPreferredLanguage());

        return str_starts_with($language, 'pt') ? 'pt_BR' : null;
    }
}
