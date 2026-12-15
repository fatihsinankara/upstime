<?php

namespace App\Enums;

enum MonitorStatus: string
{
    case Up = 'up';
    case Degraded = 'degraded';
    case Down = 'down';
    case Maintenance = 'maintenance';
    case Pending = 'pending';
    case Paused = 'paused';

    public function label(): string
    {
        return __('common.monitor_status.'.$this->value);
    }

    /** Tailwind color name used across the UI (see resources/css/app.css tokens). */
    public function color(): string
    {
        return match ($this) {
            self::Up => 'up',
            self::Degraded => 'degraded',
            self::Down => 'down',
            self::Maintenance => 'maintenance',
            self::Pending, self::Paused => 'muted',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Up => 'circle-check',
            self::Degraded => 'alert-triangle',
            self::Down => 'circle-x',
            self::Maintenance => 'tool',
            self::Pending => 'clock',
            self::Paused => 'player-pause',
        };
    }

    /** Higher is worse; used to compute the overall/group status. */
    public function severity(): int
    {
        return match ($this) {
            self::Down => 4,
            self::Degraded => 3,
            self::Maintenance => 2,
            self::Pending => 1,
            self::Up, self::Paused => 0,
        };
    }

    public function isOperational(): bool
    {
        return in_array($this, [self::Up, self::Degraded], true);
    }
}
