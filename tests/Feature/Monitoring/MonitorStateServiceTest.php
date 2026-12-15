<?php

namespace Tests\Feature\Monitoring;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Events\MonitorStatusChanged;
use App\Events\SslCertificateExpiring;
use App\Models\DailyStat;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use App\Monitoring\CheckResult;
use App\Monitoring\MonitorStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MonitorStateServiceTest extends TestCase
{
    use RefreshDatabase;

    private function state(): MonitorStateService
    {
        return app(MonitorStateService::class);
    }

    private function monitor(MonitorStatus $status = MonitorStatus::Up, int $retries = 2): Monitor
    {
        $monitor = Monitor::factory()->create(['retries' => $retries, 'interval_seconds' => 60]);
        $monitor->forceFill(['status' => $status])->save();

        return $monitor;
    }

    public function test_a_check_row_and_monitor_state_are_persisted(): void
    {
        $this->freezeSecond();
        $monitor = $this->monitor(MonitorStatus::Pending);

        $check = $this->state()->record($monitor, CheckResult::up('HTTP 200', 120, 200));

        $this->assertDatabaseHas('checks', ['id' => $check->id, 'monitor_id' => $monitor->id, 'status' => 'up', 'response_time_ms' => 120, 'status_code' => 200]);
        $monitor->refresh();
        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertSame(120, $monitor->last_response_time);
        $this->assertSame('HTTP 200', $monitor->last_message);
        $this->assertTrue($monitor->last_checked_at->equalTo(now()));
        $this->assertTrue($monitor->next_check_at->equalTo(now()->addSeconds(60)));
        $this->assertTrue($monitor->last_status_change_at->equalTo(now()));
    }

    public function test_monitor_goes_down_only_after_retries_consecutive_failures(): void
    {
        Event::fake([MonitorStatusChanged::class]);
        $monitor = $this->monitor(MonitorStatus::Up, retries: 3);

        $this->state()->record($monitor, CheckResult::down('boom'));
        $this->state()->record($monitor, CheckResult::down('boom'));
        $this->assertSame(MonitorStatus::Up, $monitor->refresh()->status);
        $this->assertSame(2, $monitor->failure_count);
        $this->assertSame(2, $monitor->checks()->where('status', 'down')->count());
        Event::assertNotDispatched(MonitorStatusChanged::class);

        $this->state()->record($monitor, CheckResult::down('boom'));
        $this->assertSame(MonitorStatus::Down, $monitor->refresh()->status);
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->wentDown() && $e->previous === MonitorStatus::Up);
    }

    public function test_zero_retries_means_down_immediately(): void
    {
        $monitor = $this->monitor(MonitorStatus::Up, retries: 0);

        $this->state()->record($monitor, CheckResult::down('boom'));

        $this->assertSame(MonitorStatus::Down, $monitor->refresh()->status);
    }

    public function test_success_resets_the_failure_counter(): void
    {
        $monitor = $this->monitor(MonitorStatus::Up, retries: 3);

        $this->state()->record($monitor, CheckResult::down('boom'));
        $this->state()->record($monitor, CheckResult::up());
        $this->state()->record($monitor, CheckResult::down('boom'));

        $this->assertSame(1, $monitor->refresh()->failure_count);
        $this->assertSame(MonitorStatus::Up, $monitor->status);
    }

    public function test_status_change_events(): void
    {
        Event::fake([MonitorStatusChanged::class]);

        // pending -> up is silent.
        $fresh = $this->monitor(MonitorStatus::Pending, retries: 0);
        $this->state()->record($fresh, CheckResult::up());
        Event::assertNotDispatched(MonitorStatusChanged::class);

        // pending -> down fires.
        $broken = $this->monitor(MonitorStatus::Pending, retries: 0);
        $this->state()->record($broken, CheckResult::down('nope'));
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->monitor->is($broken) && $e->previous === MonitorStatus::Pending && $e->wentDown() && $e->message === 'nope');

        // down -> up fires as recovery.
        $this->state()->record($broken, CheckResult::up());
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->monitor->is($broken) && $e->recovered());

        // up -> degraded fires.
        $this->state()->record($broken, CheckResult::degraded('slow'));
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->current === MonitorStatus::Degraded);

        Event::assertDispatchedTimes(MonitorStatusChanged::class, 3);
    }

    public function test_maintenance_suppresses_status_events_and_incidents(): void
    {
        Event::fake([MonitorStatusChanged::class]);
        $monitor = $this->monitor(MonitorStatus::Up, retries: 0);
        Maintenance::factory()->active()->create()->monitors()->attach($monitor);

        $check = $this->state()->record($monitor, CheckResult::down('boom'));

        $this->assertSame(MonitorStatus::Maintenance, $check->status);
        $this->assertSame(MonitorStatus::Maintenance, $monitor->refresh()->status);
        $this->assertSame(0, $monitor->failure_count);
        $this->assertSame(0, Incident::count());
        Event::assertNotDispatched(MonitorStatusChanged::class);

        // Leaving maintenance back to up is silent too.
        Maintenance::query()->update(['ends_at' => now()->subMinute()]);
        $this->state()->record($monitor, CheckResult::up());
        $this->assertSame(MonitorStatus::Up, $monitor->refresh()->status);
        Event::assertNotDispatched(MonitorStatusChanged::class);
    }

    public function test_failing_after_maintenance_is_announced_as_an_outage(): void
    {
        Event::fake([MonitorStatusChanged::class]);
        config(['upstime.incidents.auto_create' => true]);
        $monitor = $this->monitor(MonitorStatus::Maintenance, retries: 0);

        $this->state()->record($monitor, CheckResult::down('Connection refused.'));

        $this->assertSame(MonitorStatus::Down, $monitor->refresh()->status);
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->previous === MonitorStatus::Maintenance
            && $e->wentDown()
            && ! $e->recovered());
        $this->assertSame(1, Incident::where('is_auto', true)->count());

        // Recovery afterwards keeps the listener semantics: previous Down -> operational.
        $this->state()->record($monitor, CheckResult::up());
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->previous === MonitorStatus::Down && $e->recovered());
        $this->assertTrue(Incident::sole()->isResolved());
        Event::assertDispatchedTimes(MonitorStatusChanged::class, 2);
    }

    public function test_maintenance_to_degraded_is_silent(): void
    {
        Event::fake([MonitorStatusChanged::class]);
        $monitor = $this->monitor(MonitorStatus::Maintenance);

        $this->state()->record($monitor, CheckResult::degraded('slow'));

        $this->assertSame(MonitorStatus::Degraded, $monitor->refresh()->status);
        Event::assertNotDispatched(MonitorStatusChanged::class);
    }

    public function test_auto_incident_is_opened_on_down_and_resolved_on_recovery(): void
    {
        config(['upstime.incidents.auto_create' => true]);
        $monitor = $this->monitor(MonitorStatus::Up, retries: 0);

        $this->state()->record($monitor, CheckResult::down('Connection refused.'));
        // A second failure must not open another incident.
        $this->state()->record($monitor, CheckResult::down('Connection refused.'));

        $this->assertSame(1, Incident::count());
        $incident = Incident::first();
        $this->assertTrue($incident->is_auto);
        $this->assertSame(IncidentImpact::Major, $incident->impact);
        $this->assertSame(IncidentStatus::Investigating, $incident->status);
        $this->assertTrue($incident->monitors->first()->is($monitor));
        $this->assertCount(1, $incident->updates);
        $this->assertStringContainsString('Connection refused.', $incident->updates->first()->message);

        $this->state()->record($monitor, CheckResult::up());

        $incident->refresh();
        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertNotNull($incident->resolved_at);
        $this->assertCount(2, $incident->updates);
    }

    public function test_auto_incidents_can_be_disabled(): void
    {
        config(['upstime.incidents.auto_create' => false]);
        $monitor = $this->monitor(MonitorStatus::Up, retries: 0);

        $this->state()->record($monitor, CheckResult::down('boom'));

        $this->assertSame(0, Incident::count());
    }

    public function test_daily_stats_are_aggregated(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(10));
        $monitor = $this->monitor(MonitorStatus::Up, retries: 0);

        $this->state()->record($monitor, CheckResult::up(responseTimeMs: 100));
        $this->state()->record($monitor, CheckResult::degraded(responseTimeMs: 300));
        $this->travel(60)->seconds();
        $this->state()->record($monitor, CheckResult::down('boom'));
        $this->travel(90)->seconds();
        $this->state()->record($monitor, CheckResult::down('boom'));

        $stat = DailyStat::sole();
        $this->assertSame($monitor->id, $stat->monitor_id);
        $this->assertSame(now()->toDateString(), $stat->date->toDateString());
        $this->assertSame(4, $stat->total_checks);
        $this->assertSame(2, $stat->up_checks);
        $this->assertSame(200, $stat->avg_response_ms);
        $this->assertSame(150, $stat->downtime_seconds);
        $this->assertSame(50.0, $stat->uptimePercentage());

        // A new day starts a new row.
        $this->travel(1)->days();
        $this->state()->record($monitor, CheckResult::up(responseTimeMs: 50));
        $this->assertSame(2, DailyStat::count());
    }

    public function test_ssl_expiry_is_stored_and_warned_once_per_day(): void
    {
        Event::fake([SslCertificateExpiring::class]);
        $monitor = $this->monitor();
        $monitor->forceFill(['ssl_warn_days' => 14])->save();
        $expires = now()->addDays(5)->addHour();

        $this->state()->record($monitor, CheckResult::degraded('expiring', sslExpiresAt: $expires));
        $this->state()->record($monitor, CheckResult::degraded('expiring', sslExpiresAt: $expires));

        $this->assertSame($expires->toDateTimeString(), $monitor->refresh()->ssl_expires_at->toDateTimeString());
        Event::assertDispatchedTimes(SslCertificateExpiring::class, 1);
        Event::assertDispatched(SslCertificateExpiring::class, fn ($e) => $e->daysLeft === 5);

        $this->travel(1)->days();
        $this->state()->record($monitor, CheckResult::degraded('expiring', sslExpiresAt: $expires));
        Event::assertDispatchedTimes(SslCertificateExpiring::class, 2);
    }
}
