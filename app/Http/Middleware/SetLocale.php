<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the locale: ?lang= > session > cookie > Accept-Language > settings default.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('upstime.locales'));

        $locale = collect([
            $request->query('lang'),
            $request->session()->get('locale'),
            $request->cookie('locale'),
            $request->getPreferredLanguage($supported),
            Setting::get('default_locale'),
        ])->first(fn ($candidate) => is_string($candidate) && in_array($candidate, $supported, true))
            ?? config('app.locale');

        if ($request->query('lang') === $locale) {
            $request->session()->put('locale', $locale);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
