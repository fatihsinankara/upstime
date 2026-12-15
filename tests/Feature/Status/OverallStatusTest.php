<?php

namespace Tests\Feature\Status;

use App\Enums\IncidentImpact;
use App\Enums\MonitorStatus;
use App\Models\Incident;
use App\Services\StatusPage\OverallStatus;
use App\Services\StatusPage\StatusPageQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OverallStatusTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'all up' => [['up', 'up', 'up'], [], false, OverallStatus::Operational],
            'no monitors' => [[], [], false, OverallStatus::Operational],
            'pending ignored' => [['up', 'pending'], [], false, OverallStatus::Operational],
            'one degraded' => [['up', 'degraded', 'up'], [], false, OverallStatus::Degraded],
            'one of four down' => [['up', 'down', 'up', 'up'], [], false, OverallStatus::PartialOutage],
            'half down' => [['up', 'down'], [], false, OverallStatus::MajorOutage],
            'all down' => [['down', 'down', 'down'], [], false, OverallStatus::MajorOutage],
            'monitor in maintenance' => [['up', 'maintenance'], [], false, OverallStatus::Maintenance],
            'maintenance window' => [['up'], [], true, OverallStatus::Maintenance],
            'minor incident' => [['up'], ['minor'], false, OverallStatus::Degraded],
            'major incident' => [['up'], ['major'], false, OverallStatus::PartialOutage],
            'critical incident' => [['up', 'up'], ['critical'], false, OverallStatus::MajorOutage],
            'none-impact incident' => [['up'], ['none'], false, OverallStatus::Operational],
            'outage beats maintenance' => [['down', 'up', 'up'], [], true, OverallStatus::PartialOutage],
        ];
    }

    #[DataProvider('cases')]
    public function test_overall_status(array $statuses, array $impacts, bool $maintenance, OverallStatus $expected): void
    {
        $result = StatusPageQuery::computeOverall(
            collect($statuses)->map(fn (string $s) => MonitorStatus::from($s)),
            collect($impacts)->map(fn (string $i) => new Incident(['impact' => IncidentImpact::from($i)])),
            $maintenance,
        );

        $this->assertSame($expected, $result);
    }
}
