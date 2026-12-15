<?php

namespace App\Services\StatusPage;

use Carbon\CarbonInterface;
use Carbon\CarbonInterval;

/** Locale-aware formatting helpers for the public status page. */
class Format
{
    /** "99.98%" (en) / "%99,98" (tr). Never rounds up to 100. */
    public static function percent(?float $value): string
    {
        if ($value === null) {
            return '—';
        }

        $value = floor($value * 100) / 100;
        $number = $value >= 100 ? '100' : number_format($value, 2, self::decimalSeparator(), '');

        return app()->getLocale() === 'tr' ? '%'.$number : $number.'%';
    }

    /** Short human duration, e.g. "2h 3m" / "2sa 3dk". */
    public static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return CarbonInterval::seconds(max($seconds, 0))->locale(app()->getLocale())->forHumans(['short' => true]);
        }

        return CarbonInterval::seconds($seconds)
            ->cascade()
            ->locale(app()->getLocale())
            ->forHumans(['parts' => 2, 'short' => true]);
    }

    /** Duration between two moments (end defaults to now). */
    public static function between(CarbonInterface $start, ?CarbonInterface $end = null): string
    {
        return self::duration((int) $start->diffInSeconds($end ?? now(), true));
    }

    /** "15 Dec 2026, 14:30" in the app timezone, translated. */
    public static function dateTime(CarbonInterface $date): string
    {
        return $date->copy()->timezone(config('app.timezone'))->translatedFormat('j M Y, H:i');
    }

    public static function date(CarbonInterface $date): string
    {
        return $date->copy()->timezone(config('app.timezone'))->translatedFormat('j M Y');
    }

    public static function time(CarbonInterface $date): string
    {
        return $date->copy()->timezone(config('app.timezone'))->format('H:i');
    }

    /** Time window: "17 Dec 2026, 02:00 – 03:00" or across days. */
    public static function window(CarbonInterface $start, CarbonInterface $end): string
    {
        return $start->isSameDay($end)
            ? self::dateTime($start).' – '.self::time($end)
            : self::dateTime($start).' – '.self::dateTime($end);
    }

    private static function decimalSeparator(): string
    {
        return in_array(app()->getLocale(), ['tr', 'de', 'fr', 'es', 'it', 'nl', 'pt'], true) ? ',' : '.';
    }
}
