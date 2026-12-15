<?php

namespace Tests\Feature\Status;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Enums\TagColor;
use App\Models\Group;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_structure_and_no_private_data(): void
    {
        $group = Group::factory()->create(['name' => 'Core']);
        Monitor::factory()->for($group)->type(MonitorType::Heartbeat)->status(MonitorStatus::Down)->create(['name' => 'Cron']);
        Monitor::factory()->for($group)->status(MonitorStatus::Up)->create(['name' => 'Site', 'target' => 'https://secret-target.example']);
        Monitor::factory()->for($group)->create(['name' => 'Hidden', 'is_public' => false]);
        Incident::factory()->create(['title' => 'Public incident']);
        Incident::factory()->create(['title' => 'Private incident', 'is_public' => false]);
        Maintenance::factory()->active()->create(['title' => 'Now']);

        $response = $this->getJson('/api/status')->assertOk()
            ->assertJsonStructure([
                'status' => ['code', 'label'],
                'updated_at',
                'history_days',
                'groups' => [['id', 'name', 'status', 'monitors' => [['id', 'name', 'status', 'status_label', 'uptime']]]],
                'incidents' => [['id', 'title', 'status', 'impact', 'started_at', 'latest_update', 'url']],
                'maintenances' => [['id', 'title', 'status', 'starts_at', 'ends_at', 'url']],
            ])
            ->assertJsonPath('status.code', 'major_outage')
            ->assertJsonCount(2, 'groups.0.monitors')
            ->assertJsonCount(1, 'incidents')
            ->assertJsonPath('maintenances.0.status', 'in_progress');

        $json = $response->getContent();
        foreach (['secret-target', 'Hidden', 'Private incident', 'heartbeat_token', 'target'] as $needle) {
            $this->assertStringNotContainsString($needle, $json);
        }
    }

    public function test_api_includes_monitor_tags(): void
    {
        $group = Group::factory()->create();
        $monitor = Monitor::factory()->for($group)->status(MonitorStatus::Up)->create(['name' => 'A']);
        $monitor->tags()->attach(Tag::factory()->create(['name' => 'Cloudflare', 'color' => TagColor::Orange])->id);
        Monitor::factory()->for($group)->status(MonitorStatus::Up)->create(['name' => 'B']);

        $this->getJson('/api/status')->assertOk()
            ->assertJsonPath('groups.0.monitors.0.tags.0.name', 'Cloudflare')
            ->assertJsonPath('groups.0.monitors.0.tags.0.color', TagColor::Orange->value)
            ->assertJsonPath('groups.0.monitors.1.tags', []);
    }

    public function test_badge_is_svg_for_public_monitors_only(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Up)->create(['name' => 'Website']);
        $hidden = Monitor::factory()->create(['is_public' => false]);

        $response = $this->get(route('status.badge', $monitor))->assertOk();
        $this->assertStringStartsWith('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('max-age=60', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('<svg', $response->getContent());
        $this->assertStringContainsString('Website', $response->getContent());
        $this->assertStringContainsString('#16a34a', $response->getContent());

        $this->get(route('status.badge', $hidden))->assertNotFound();
    }
}
