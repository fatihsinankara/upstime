<?php

namespace Tests\Feature\Monitoring;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Events\MonitorStatusChanged;
use App\Models\Monitor;
use App\Monitoring\Checkers\HeartbeatChecker;
use App\Monitoring\MonitorRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class HeartbeatTest extends TestCase
{
    use RefreshDatabase;

    private function heartbeat(array $attributes = []): Monitor
    {
        return Monitor::factory()->type(MonitorType::Heartbeat)->create(array_merge([
            'interval_seconds' => 300,
            'heartbeat_grace' => 60,
        ], $attributes));
    }

    public function test_ping_records_an_up_check(): void
    {
        $this->freezeSecond();
        $monitor = $this->heartbeat();

        $this->postJson('/heartbeat/'.$monitor->heartbeat_token)
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        $monitor->refresh();
        $this->assertTrue($monitor->last_heartbeat_at->equalTo(now()));
        $this->assertSame(MonitorStatus::Up, $monitor->status);
        $this->assertSame(1, $monitor->checks()->count());
        // Next evaluation happens right after the deadline.
        $this->assertTrue($monitor->next_check_at->equalTo(now()->addSeconds(361)));
    }

    public function test_get_and_head_are_accepted(): void
    {
        $monitor = $this->heartbeat();

        $this->get('/heartbeat/'.$monitor->heartbeat_token)->assertOk();
        $this->call('HEAD', '/heartbeat/'.$monitor->heartbeat_token)->assertOk();
    }

    public function test_unknown_or_inactive_tokens_are_404(): void
    {
        $this->get('/heartbeat/does-not-exist')->assertNotFound();

        $inactive = $this->heartbeat(['is_active' => false]);
        $this->get('/heartbeat/'.$inactive->heartbeat_token)->assertNotFound();
    }

    public function test_ping_recovers_a_down_monitor_immediately(): void
    {
        Event::fake([MonitorStatusChanged::class]);
        $monitor = $this->heartbeat();
        $monitor->forceFill(['status' => MonitorStatus::Down, 'failure_count' => 3])->save();

        $this->get('/heartbeat/'.$monitor->heartbeat_token)->assertOk();

        $this->assertSame(MonitorStatus::Up, $monitor->refresh()->status);
        $this->assertSame(0, $monitor->failure_count);
        Event::assertDispatched(MonitorStatusChanged::class, fn ($e) => $e->recovered());
    }

    public function test_overdue_logic(): void
    {
        $this->freezeSecond();
        $checker = new HeartbeatChecker;

        $recent = $this->heartbeat();
        $recent->forceFill(['last_heartbeat_at' => now()->subSeconds(359)])->save();
        $this->assertSame(MonitorStatus::Up, $checker->check($recent)->status);

        $late = $this->heartbeat();
        $late->forceFill(['last_heartbeat_at' => now()->subSeconds(361)])->save();
        $this->assertSame(MonitorStatus::Down, $checker->check($late)->status);

        // Never pinged: measured from creation.
        $never = $this->heartbeat();
        $this->assertSame(MonitorStatus::Up, $checker->check($never)->status);
        $this->travel(400)->seconds();
        $this->assertSame(MonitorStatus::Down, $checker->check($never->refresh())->status);
    }

    public function test_overdue_heartbeat_goes_down_without_retries(): void
    {
        $monitor = $this->heartbeat(['retries' => 5]);
        $monitor->forceFill(['status' => MonitorStatus::Up, 'last_heartbeat_at' => now()->subHour()])->save();

        app(MonitorRunner::class)->run($monitor);

        $this->assertSame(MonitorStatus::Down, $monitor->refresh()->status);
    }
}
