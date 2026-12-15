<?php

namespace Tests\Feature\Admin;

use App\Enums\MonitorStatus;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;

class DashboardTest extends AdminTestCase
{
    public function test_empty_dashboard_shows_call_to_action(): void
    {
        $this->signIn()->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.monitors.create'), false);
    }

    public function test_dashboard_lists_problems_incidents_and_maintenances(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create(['name' => 'Healthy one']);
        $down = Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Broken one']);
        Incident::factory()->create(['title' => 'Database trouble']);
        Maintenance::factory()->create(['title' => 'Planned upgrade']);
        Check::create(['monitor_id' => $down->id, 'status' => MonitorStatus::Down, 'response_time_ms' => 120, 'checked_at' => now()]);

        $this->signIn()->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Broken one')
            ->assertSee('Database trouble')
            ->assertSee('Planned upgrade');
    }

    public function test_dashboard_renders_in_english(): void
    {
        $this->signIn()->withSession(['locale' => 'en'])->get(route('admin.dashboard'))->assertOk();
    }
}
