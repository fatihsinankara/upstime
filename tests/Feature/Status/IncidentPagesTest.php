<?php

namespace Tests\Feature\Status;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_incident_detail_shows_timeline_and_public_monitors_only(): void
    {
        $incident = Incident::factory()->create(['title' => 'Login errors']);
        $incident->monitors()->attach([
            Monitor::factory()->create(['name' => 'Auth service'])->id,
            Monitor::factory()->create(['name' => 'Internal thing', 'is_public' => false])->id,
        ]);
        $incident->addUpdate(IncidentStatus::Investigating, 'We are investigating.');
        $incident->addUpdate(IncidentStatus::Resolved, 'All good now.');

        $this->get(route('status.incidents.show', $incident).'?lang=en')->assertOk()
            ->assertSee('Login errors')
            ->assertSee('We are investigating.')
            ->assertSee('All good now.')
            ->assertSee('Auth service')
            ->assertDontSee('Internal thing')
            ->assertSeeInOrder(['All good now.', 'We are investigating.']);
    }

    public function test_non_public_incident_is_404(): void
    {
        $incident = Incident::factory()->create(['is_public' => false]);

        $this->get(route('status.incidents.show', $incident))->assertNotFound();
        $this->get('/incidents/999999')->assertNotFound();
    }

    public function test_history_groups_by_month_and_paginates(): void
    {
        Incident::factory()->resolved()->create(['title' => 'Recent one', 'started_at' => now()->subDays(2), 'resolved_at' => now()->subDays(2)->addHour()]);
        Incident::factory()->resolved()->create(['title' => 'Old one', 'started_at' => now()->subMonthsNoOverflow(4), 'resolved_at' => now()->subMonthsNoOverflow(4)->addHour()]);
        Incident::factory()->create(['title' => 'Hidden one', 'is_public' => false]);

        $this->get('/incidents?lang=en')->assertOk()
            ->assertSee('Recent one')
            ->assertSee(now()->translatedFormat('F Y'))
            ->assertDontSee('Old one')
            ->assertDontSee('Hidden one')
            ->assertSee('Older');

        $this->get('/incidents?page=2&lang=en')->assertOk()
            ->assertSee('Old one')
            ->assertDontSee('Recent one')
            ->assertSee('Newer');
    }

    public function test_maintenance_page_and_404_for_private(): void
    {
        $maintenance = Maintenance::factory()->create(['title' => 'Network upgrade', 'description' => 'Core switches.']);
        $maintenance->monitors()->attach(Monitor::factory()->create(['name' => 'Edge router']));
        $private = Maintenance::factory()->create(['is_public' => false]);

        $this->get(route('status.maintenances.show', $maintenance).'?lang=en')->assertOk()
            ->assertSee('Network upgrade')
            ->assertSee('Core switches.')
            ->assertSee('Edge router')
            ->assertSee('Scheduled');

        $this->get(route('status.maintenances.show', $private))->assertNotFound();
    }

    public function test_404_page_is_friendly(): void
    {
        $this->get('/incidents/999999?lang=en')->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Go to the status page');

        $this->get('/no-such-page')->assertNotFound()->assertSee(route('status.index'));
    }
}
