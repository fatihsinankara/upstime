<?php

namespace App\Monitoring\Support;

use App\Models\Setting;

/**
 * Translates engine messages in the site's default locale, independent of
 * the locale of the current request (heartbeat pings, admin "check now"...).
 */
final class Messages
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function get(string $key, array $replace = []): string
    {
        return __('monitoring.'.$key, $replace, self::locale());
    }

    public static function locale(): string
    {
        $locale = Setting::get('default_locale');
        $supported = array_keys(config('upstime.locales', []));

        return is_string($locale) && in_array($locale, $supported, true)
            ? $locale
            : (string) config('app.fallback_locale', 'en');
    }
}
