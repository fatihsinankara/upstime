<?php

namespace Tests\Feature\Monitoring;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Jobs\RunMonitorCheck;
use App\Models\Check;
use App\Models\Monitor;
use App\Monitoring\MonitorRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_sync_runs_due_monitors_inline(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $due = Monitor::factory()->create(['next_check_at' => now()->subMinute()]);
        $never = Monitor::factory()->create();
        $notDue = Monitor::factory()->create(['next_check_at' => now()->addMinute()]);
        $paused = Monitor::factory()->create(['is_active' => false]);

        $this->artisan('upstime:check', ['--sync' => true])->assertSuccessful();

        $this->assertSame(1, $due->checks()->count());
        $this->assertSame(1, $never->checks()->count());
        $this->assertSame(0, $notDue->checks()->count());
        $this->assertSame(0, $paused->checks()->count());
        $this->assertSame(MonitorStatus::Up, $due->refresh()->status);
    }

    public function test_check_includes_heartbeat_monitors(): void
    {
        $heartbeat = Monitor::factory()->type(MonitorType::Heartbeat)->create(['heartbeat_grace' => 0]);
        $heartbeat->forceFill(['status' => MonitorStatus::Up, 'last_heartbeat_at' => now()->subDay()])->save();

        $this->artisan('upstime:check', ['--sync' => true])->assertSuccessful();

        $this->assertSame(MonitorStatus::Down, $heartbeat->refresh()->status);
    }

    public function test_check_dispatches_jobs_by_default(): void
    {
        Queue::fake();
        config(['upstime.checks.queue' => 'checks']);
        $monitor = Monitor::factory()->create();

        $this->artisan('upstime:check')->assertSuccessful();

        Queue::assertPushedOn('checks', RunMonitorCheck::class, fn (RunMonitorCheck $job) => $job->monitor->is($monitor));
    }

    public function test_check_single_monitor_option(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $target = Monitor::factory()->create(['next_check_at' => now()->addHour()]);
        $other = Monitor::factory()->create();

        $this->artisan('upstime:check', ['--sync' => true, '--monitor' => $target->id])->assertSuccessful();
        $this->artisan('upstime:check', ['--monitor' => 999999])->assertFailed();

        $this->assertSame(1, $target->checks()->count());
        $this->assertSame(0, $other->checks()->count());
    }

    public function test_job_uses_the_runner_and_skips_inactive_monitors(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $active = Monitor::factory()->create();
        $inactive = Monitor::factory()->create(['is_active' => false]);

        (new RunMonitorCheck($active))->handle(app(MonitorRunner::class));
        (new RunMonitorCheck($inactive))->handle(app(MonitorRunner::class));

        $this->assertSame(1, $active->checks()->count());
        $this->assertSame(0, $inactive->checks()->count());
        $this->assertSame((string) $active->id, (new RunMonitorCheck($active))->uniqueId());
    }

    public function test_runner_applies_the_degraded_threshold(): void
    {
        config(['upstime.checks.degraded_threshold_ms' => 1]);
        Http::fake(function () {
            usleep(20_000);

            return Http::response('ok');
        });
        $monitor = Monitor::factory()->create();

        $check = app(MonitorRunner::class)->run($monitor);

        $this->assertSame(MonitorStatus::Degraded, $check->status);
    }

    public function test_prune_deletes_old_checks(): void
    {
        config(['upstime.retention.checks_days' => 30]);
        $monitor = Monitor::factory()->create();
        $old = $monitor->checks()->create(['status' => MonitorStatus::Up, 'checked_at' => now()->subDays(31)]);
        $recent = $monitor->checks()->create(['status' => MonitorStatus::Up, 'checked_at' => now()->subDays(29)]);

        $this->artisan('upstime:prune')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);

        $this->artisan('upstime:prune', ['--days' => 7])->assertSuccessful();
        $this->assertSame(0, Check::count());
    }
}
