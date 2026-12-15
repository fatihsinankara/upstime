<?php

namespace Tests\Feature\Admin;

use App\Models\Maintenance;
use App\Models\Monitor;

class MaintenanceTest extends AdminTestCase
{
    public function test_index_splits_by_state(): void
    {
        Maintenance::factory()->active()->create(['title' => 'Running now']);
        Maintenance::factory()->create(['title' => 'Coming later']);
        Maintenance::factory()->create(['title' => 'Long gone', 'starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3)->addHour()]);

        $this->signIn()->get(route('admin.maintenances.index'))
            ->assertOk()
            ->assertSeeInOrder(['Running now', 'Coming later', 'Long gone']);
        $this->get(route('admin.maintenances.create'))->assertOk();
    }

    public function test_create_update_and_delete(): void
    {
        $monitor = Monitor::factory()->create();

        $this->signIn()->post(route('admin.maintenances.store'), [
            'title' => 'DB upgrade',
            'description' => 'Short downtime',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d\TH:i'),
            'is_public' => 1,
            'monitors' => [$monitor->id],
        ])->assertRedirect(route('admin.maintenances.index'));

        $maintenance = Maintenance::firstOrFail();
        $this->assertCount(1, $maintenance->monitors);
        $this->assertTrue($maintenance->is_public);

        $this->get(route('admin.maintenances.edit', $maintenance))->assertOk()->assertSee('DB upgrade');

        $this->put(route('admin.maintenances.update', $maintenance), [
            'title' => 'Renamed',
            'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(2)->addHour()->format('Y-m-d\TH:i'),
            'is_public' => 0,
        ])->assertRedirect(route('admin.maintenances.index'));

        $maintenance->refresh();
        $this->assertSame('Renamed', $maintenance->title);
        $this->assertFalse($maintenance->is_public);
        $this->assertCount(0, $maintenance->monitors);

        $this->delete(route('admin.maintenances.destroy', $maintenance))->assertRedirect();
        $this->assertModelMissing($maintenance);
    }

    public function test_end_must_be_after_start(): void
    {
        $this->signIn()->post(route('admin.maintenances.store'), [
            'title' => 'Bad',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('ends_at');
    }
}
