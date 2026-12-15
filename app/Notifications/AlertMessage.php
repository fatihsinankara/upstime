<?php

namespace App\Notifications;

use App\Models\Monitor;
use App\Models\Setting;
use Carbon\CarbonInterface;

/**
 * Channel-agnostic alert content, already translated.
 */
final class AlertMessage
{
    public const EVENT_DOWN = 'down';

    public const EVENT_UP = 'up';

    public const EVENT_SSL = 'ssl_expiring';

    public const EVENT_TEST = 'test';

    private const COLORS = [
        'up' => 0x22C55E,
        'degraded' => 0xF59E0B,
        'down' => 0xEF4444,
        'maintenance' => 0x3B82F6,
        'muted' => 0x9CA3AF,
    ];

    public function __construct(
        public readonly string $event,
        public readonly string $title,
        public readonly string $body,
        public readonly string $color,
        public readonly string $emoji,
        public readonly ?string $monitorName,
        public readonly ?int $monitorId,
        public readonly ?string $monitorStatus,
        public readonly string $url,
        public readonly CarbonInterface $time,
    ) {}

    public static function locale(): string
    {
        $locale = (string) Setting::get('default_locale', config('app.locale'));

        return array_key_exists($locale, config('upstime.locales', [])) ? $locale : (string) config('app.locale');
    }

    public static function down(Monitor $monitor, ?string $reason = null): self
    {
        $locale = self::locale();
        $name = $monitor->name;

        return new self(
            self::EVENT_DOWN,
            __('notifications.down.title', ['name' => $name], $locale),
            (string) ($reason ?: __('notifications.down.no_reason', [], $locale)),
            'down', '🔴', $name, $monitor->id, 'down', self::statusUrl(), now(),
        );
    }

    public static function recovered(Monitor $monitor, ?int $downMinutes = null, ?string $message = null): self
    {
        $locale = self::locale();
        $name = $monitor->name;

        $title = $downMinutes !== null
            ? __('notifications.up.title_after', ['name' => $name, 'duration' => self::duration($downMinutes, $locale)], $locale)
            : __('notifications.up.title', ['name' => $name], $locale);

        return new self(
            self::EVENT_UP, $title, (string) $message,
            'up', '🟢', $name, $monitor->id, 'up', self::statusUrl(), now(),
        );
    }

    public static function sslExpiring(Monitor $monitor, int $daysLeft): self
    {
        $locale = self::locale();
        $host = parse_url((string) $monitor->target, PHP_URL_HOST) ?: $monitor->target ?: $monitor->name;

        return new self(
            self::EVENT_SSL,
            trans_choice('notifications.ssl.title', max($daysLeft, 0), ['host' => $host, 'count' => $daysLeft], $locale),
            $daysLeft <= 0
                ? __('notifications.ssl.body_expired', ['name' => $monitor->name], $locale)
                : __('notifications.ssl.body', ['name' => $monitor->name], $locale),
            'degraded', '🟠', $monitor->name, $monitor->id, 'degraded', self::statusUrl(), now(),
        );
    }

    public static function test(): self
    {
        $locale = self::locale();

        return new self(
            self::EVENT_TEST,
            __('notifications.test.title', ['app' => Setting::get('site_name')], $locale),
            __('notifications.test.body', [], $locale),
            'up', '✅', null, null, null, self::statusUrl(), now(),
        );
    }

    /** One-line plain text, e.g. "🔴 Website is DOWN — Connection timed out". */
    public function text(): string
    {
        return trim($this->emoji.' '.$this->title.($this->body !== '' ? ' — '.$this->body : ''));
    }

    /** Telegram-flavoured HTML. */
    public function html(): string
    {
        $out = '<b>'.e($this->emoji.' '.$this->title).'</b>';

        if ($this->body !== '') {
            $out .= "\n".e($this->body);
        }

        return $out."\n".e($this->url);
    }

    public function colorInt(): int
    {
        return self::COLORS[$this->color] ?? self::COLORS['muted'];
    }

    private static function statusUrl(): string
    {
        return route('status.index');
    }

    private static function duration(int $minutes, string $locale): string
    {
        if ($minutes < 1) {
            return __('notifications.duration.less_than_minute', [], $locale);
        }

        if ($minutes < 60) {
            return trans_choice('notifications.duration.minutes', $minutes, ['count' => $minutes], $locale);
        }

        if ($minutes < 1440) {
            return trans_choice('notifications.duration.hours', intdiv($minutes, 60), ['count' => intdiv($minutes, 60)], $locale);
        }

        return trans_choice('notifications.duration.days', intdiv($minutes, 1440), ['count' => intdiv($minutes, 1440)], $locale);
    }
}
