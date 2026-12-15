<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case Investigating = 'investigating';
    case Identified = 'identified';
    case Monitoring = 'monitoring';
    case Resolved = 'resolved';

    public function label(): string
    {
        return __('common.incident_status.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Investigating => 'search',
            self::Identified => 'bulb',
            self::Monitoring => 'eye',
            self::Resolved => 'circle-check',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Investigating => 'down',
            self::Identified => 'degraded',
            self::Monitoring => 'maintenance',
            self::Resolved => 'up',
        };
    }
}
