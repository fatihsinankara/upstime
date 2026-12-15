<?php

namespace Tests\Feature\Admin;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Monitor;

class IncidentTest extends AdminTestCase
{
    public function test_index_and_create_pages_render(): void
    {
        Incident::factory()->create(['title' => 'Open one']);
        Incident::factory()->resolved()->create(['title' => 'Done one']);

        $this->signIn()->get(route('admin.incidents.index'))->assertOk()->assertSee('Open one')->assertSee('Done one');
        $this->get(route('admin.incidents.index', ['status' => 'open']))->assertSee('Open one')->assertDontSee('Done one');
        $this->get(route('admin.incidents.create'))->assertOk();
    }

    public function test_create_incident_with_first_update_and_monitors(): void
    {
        $monitors = Monitor::factory()->count(2)->create();

        $this->signIn()->post(route('admin.incidents.store'), [
            'title' => 'API degraded',
            'impact' => 'major',
            'status' => 'identified',
            'started_at' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
            'message' => 'We found the cause.',
            'is_public' => 1,
            'monitors' => $monitors->pluck('id')->all(),
        ])->assertRedirect();

        $incident = Incident::firstOrFail();
        $this->assertSame(IncidentImpact::Major, $incident->impact);
        $this->assertSame(IncidentStatus::Identified, $incident->status);
        $this->assertFalse($incident->is_auto);
        $this->assertCount(2, $incident->monitors);
        $this->assertCount(1, $incident->updates);

        $this->get(route('admin.incidents.show', $incident))->assertOk()->assertSee('We found the cause.');
    }

    public function test_validation(): void
    {
        $this->signIn()->post(route('admin.incidents.store'), ['title' => ''])
            ->assertSessionHasErrors(['title', 'impact', 'status', 'started_at', 'message']);
    }

    public function test_edit_and_update(): void
    {
        $incident = Incident::factory()->create(['title' => 'Old']);
        $monitor = Monitor::factory()->create();

        $this->signIn()->get(route('admin.incidents.edit', $incident))->assertOk();

        $this->put(route('admin.incidents.update', $incident), [
            'title' => 'New', 'impact' => 'critical', 'started_at' => now()->format('Y-m-d\TH:i'), 'monitors' => [$monitor->id], 'is_public' => 0,
        ])->assertRedirect(route('admin.incidents.show', $incident));

        $incident->refresh();
        $this->assertSame('New', $incident->title);
        $this->assertSame(IncidentImpact::Critical, $incident->impact);
        $this->assertFalse($incident->is_public);
        $this->assertCount(1, $incident->monitors);
    }

    public function test_updates_change_status_and_can_be_deleted(): void
    {
        $incident = Incident::factory()->create();
        $incident->addUpdate(IncidentStatus::Investigating, 'Looking into it');

        $this->signIn()->post(route('admin.incidents.updates.store', $incident), ['status' => 'resolved', 'message' => 'All fixed.'])
            ->assertRedirect(route('admin.incidents.show', $incident));

        $incident->refresh();
        $this->assertSame(IncidentStatus::Resolved, $incident->status);
        $this->assertNotNull($incident->resolved_at);
        $this->assertCount(2, $incident->updates);

        $resolving = $incident->updates()->first();
        $this->delete(route('admin.incidents.updates.destroy', [$incident, $resolving]))->assertRedirect();

        $incident->refresh();
        $this->assertCount(1, $incident->updates);
        $this->assertSame(IncidentStatus::Investigating, $incident->status);
        $this->assertNull($incident->resolved_at);
    }

    public function test_an_update_of_another_incident_cannot_be_deleted(): void
    {
        $one = Incident::factory()->create();
        $two = Incident::factory()->create();
        $update = $two->addUpdate(IncidentStatus::Investigating, 'x');

        $this->signIn()->delete(route('admin.incidents.updates.destroy', [$one, $update]))->assertNotFound();
        $this->assertModelExists($update);
    }

    public function test_update_requires_message_and_valid_status(): void
    {
        $incident = Incident::factory()->create();

        $this->signIn()->post(route('admin.incidents.updates.store', $incident), ['status' => 'nope', 'message' => ''])
            ->assertSessionHasErrors(['status', 'message']);
    }

    public function test_delete_incident(): void
    {
        $incident = Incident::factory()->create();

        $this->signIn()->delete(route('admin.incidents.destroy', $incident))->assertRedirect(route('admin.incidents.index'));
        $this->assertModelMissing($incident);
    }
}
