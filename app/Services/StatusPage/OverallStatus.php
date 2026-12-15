<?php

namespace App\Services\StatusPage;

/** Overall state of the public status page, shown in the top banner. */
enum OverallStatus: string
{
    case Operational = 'operational';
    case Degraded = 'degraded';
    case PartialOutage = 'partial_outage';
    case MajorOutage = 'major_outage';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return __('status.overall.'.$this->value);
    }

    public function description(): string
    {
        return __('status.overall_description.'.$this->value);
    }

    /** Tailwind status color token. */
    public function color(): string
    {
        return match ($this) {
            self::Operational => 'up',
            self::Degraded => 'degraded',
            self::PartialOutage, self::MajorOutage => 'down',
            self::Maintenance => 'maintenance',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Operational => 'circle-check',
            self::Degraded => 'alert-triangle',
            self::PartialOutage => 'alert-circle',
            self::MajorOutage => 'circle-x',
            self::Maintenance => 'tool',
        };
    }
}
