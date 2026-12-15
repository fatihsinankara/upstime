<?php

namespace Tests\Feature\Admin;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Enums\TagColor;
use App\Models\Check;
use App\Models\DailyStat;
use App\Models\Group;
use App\Models\Monitor;
use App\Models\Tag;
use App\Monitoring\MonitorRunner;
use Illuminate\Support\Facades\Date;

class MonitorTest extends AdminTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'My monitor',
            'type' => 'http',
            'target' => 'https://example.com/health',
            'method' => 'GET',
            'expected_status' => '200-299',
            'interval_seconds' => 60,
            'timeout' => 10,
            'retries' => 2,
            'is_active' => 1,
            'is_public' => 1,
            'notify' => 1,
        ], $overrides);
    }

    public function test_index_renders_with_filters(): void
    {
        $group = Group::factory()->create(['name' => 'Core']);
        Monitor::factory()->create(['name' => 'Alpha', 'group_id' => $group->id]);
        Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Beta', 'group_id' => null]);

        $this->signIn()->get(route('admin.monitors.index'))->assertOk()->assertSee('Alpha')->assertSee('Beta');
        $this->get(route('admin.monitors.index', ['group' => $group->id]))->assertSee('Alpha')->assertDontSee('Beta');
        $this->get(route('admin.monitors.index', ['status' => 'down']))->assertSee('Beta')->assertDontSee('Alpha');
        $this->get(route('admin.monitors.index', ['q' => 'alp']))->assertSee('Alpha')->assertDontSee('Beta');
    }

    public function test_create_page_renders(): void
    {
        $this->signIn()->get(route('admin.monitors.create'))->assertOk();
    }

    public function test_create_http_monitor_with_headers(): void
    {
        $this->signIn()->post(route('admin.monitors.store'), $this->payload([
            'headers' => [
                ['key' => 'Authorization', 'value' => 'Bearer abc'],
                ['key' => '', 'value' => 'ignored'],
            ],
            'body' => '{"a":1}',
            'verify_ssl' => 0,
            'follow_redirects' => 1,
        ]))->assertRedirect();

        $monitor = Monitor::firstOrFail();
        $this->assertSame(MonitorType::Http, $monitor->type);
        $this->assertSame('https://example.com/health', $monitor->target);
        $this->assertSame(['Authorization' => 'Bearer abc'], $monitor->headers);
        $this->assertFalse($monitor->verify_ssl);
        $this->assertNull($monitor->next_check_at);
        $this->assertSame(MonitorStatus::Pending, $monitor->status);
    }

    public function test_create_keyword_monitor(): void
    {
        $this->signIn()->post(route('admin.monitors.store'), $this->payload([
            'type' => 'keyword', 'keyword' => 'Welcome', 'keyword_mode' => 'not_contains',
        ]))->assertSessionDoesntHaveErrors();

        $monitor = Monitor::firstOrFail();
        $this->assertSame('Welcome', $monitor->keyword);
        $this->assertSame('not_contains', $monitor->keyword_mode->value);
    }

    public function test_keyword_is_required_for_keyword_monitors(): void
    {
        $this->signIn()->post(route('admin.monitors.store'), $this->payload(['type' => 'keyword']))
            ->assertSessionHasErrors(['keyword', 'keyword_mode']);
    }

    public function test_create_ping_tcp_and_ssl_monitors(): void
    {
        $this->signIn();

        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'ping', 'name' => 'P', 'target' => 'example.com']))
            ->assertSessionDoesntHaveErrors();
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'tcp', 'name' => 'T', 'target' => '10.0.0.5', 'port' => 5432]))
            ->assertSessionDoesntHaveErrors();
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'ssl', 'name' => 'S', 'target' => 'example.com', 'ssl_warn_days' => 21]))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(3, Monitor::count());
        $this->assertSame(5432, Monitor::where('name', 'T')->first()->port);
        $this->assertSame(21, Monitor::where('name', 'S')->first()->ssl_warn_days);
        $this->assertNull(Monitor::where('name', 'P')->first()->port);
    }

    public function test_create_heartbeat_monitor_generates_token_and_shows_url(): void
    {
        $this->signIn()->post(route('admin.monitors.store'), [
            'name' => 'Nightly backup', 'type' => 'heartbeat', 'interval_seconds' => 3600, 'heartbeat_grace' => 600,
        ])->assertSessionDoesntHaveErrors();

        $monitor = Monitor::firstOrFail();
        $this->assertNotEmpty($monitor->heartbeat_token);
        $this->assertSame(600, $monitor->heartbeat_grace);

        $this->get(route('admin.monitors.show', $monitor))
            ->assertOk()
            ->assertSee('/heartbeat/'.$monitor->heartbeat_token, false)
            ->assertSee('curl');
    }

    public function test_validation_rules(): void
    {
        $this->signIn();

        $this->post(route('admin.monitors.store'), $this->payload(['target' => 'ftp://example.com']))->assertSessionHasErrors('target');
        $this->post(route('admin.monitors.store'), $this->payload(['target' => 'not a url']))->assertSessionHasErrors('target');
        $this->post(route('admin.monitors.store'), $this->payload(['interval_seconds' => 10]))->assertSessionHasErrors('interval_seconds');
        $this->post(route('admin.monitors.store'), $this->payload(['expected_status' => 'abc']))->assertSessionHasErrors('expected_status');
        $this->post(route('admin.monitors.store'), $this->payload(['expected_status' => '200-299, 301']))->assertSessionDoesntHaveErrors('expected_status');
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'ping', 'target' => 'https://example.com']))->assertSessionHasErrors('target');
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'ping', 'target' => 'example.com; rm -rf /']))->assertSessionHasErrors('target');
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'tcp', 'target' => 'example.com', 'port' => 70000]))->assertSessionHasErrors('port');
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'tcp', 'target' => 'example.com', 'port' => 0]))->assertSessionHasErrors('port');
        $this->post(route('admin.monitors.store'), $this->payload(['type' => 'bogus']))->assertSessionHasErrors('type');
        $this->post(route('admin.monitors.store'), $this->payload(['group_id' => 999]))->assertSessionHasErrors('group_id');
    }

    public function test_edit_and_update(): void
    {
        $monitor = Monitor::factory()->create(['name' => 'Old']);
        $monitor->forceFill(['next_check_at' => now()->addHour()])->save();

        $this->signIn()->get(route('admin.monitors.edit', $monitor))->assertOk()->assertSee('Old');

        $this->put(route('admin.monitors.update', $monitor), $this->payload(['name' => 'New', 'interval_seconds' => 120]))
            ->assertRedirect(route('admin.monitors.show', $monitor));

        $monitor->refresh();
        $this->assertSame('New', $monitor->name);
        $this->assertSame(120, $monitor->interval_seconds);
        $this->assertNull($monitor->next_check_at);
    }

    public function test_changing_type_clears_irrelevant_columns(): void
    {
        $monitor = Monitor::factory()->type(MonitorType::Tcp)->create();

        $this->signIn()->put(route('admin.monitors.update', $monitor), $this->payload(['type' => 'ping', 'target' => 'example.org']))
            ->assertSessionDoesntHaveErrors();

        $this->assertNull($monitor->fresh()->port);
    }

    public function test_toggle_and_delete(): void
    {
        $monitor = Monitor::factory()->create();

        $this->signIn()->post(route('admin.monitors.toggle', $monitor))->assertRedirect();
        $this->assertFalse($monitor->fresh()->is_active);

        $this->post(route('admin.monitors.toggle', $monitor));
        $this->assertTrue($monitor->fresh()->is_active);

        $this->delete(route('admin.monitors.destroy', $monitor))->assertRedirect(route('admin.monitors.index'));
        $this->assertModelMissing($monitor);
    }

    public function test_show_page_renders_checks_sparkline_and_uptime(): void
    {
        $monitor = Monitor::factory()->create();

        foreach (range(1, 20) as $i) {
            Check::create([
                'monitor_id' => $monitor->id, 'status' => MonitorStatus::Up, 'response_time_ms' => 100 + $i * 5,
                'status_code' => 200, 'checked_at' => now()->subMinutes($i),
            ]);
        }
        DailyStat::create(['monitor_id' => $monitor->id, 'date' => Date::today(), 'total_checks' => 10, 'up_checks' => 9]);

        $this->signIn()->get(route('admin.monitors.show', $monitor))
            ->assertOk()
            ->assertSee('<polyline', false)
            ->assertSee('100.00%')
            ->assertSee('90.00%');
    }

    public function test_check_now_uses_the_runner_and_flashes_result(): void
    {
        if (! class_exists(MonitorRunner::class)) {
            $this->markTestSkipped('Monitoring engine not installed.');
        }

        $monitor = Monitor::factory()->create();
        $check = new Check(['status' => MonitorStatus::Up, 'response_time_ms' => 42]);

        $runner = \Mockery::mock(MonitorRunner::class);
        $runner->shouldReceive('run')->once()->andReturn($check);
        $this->app->instance(MonitorRunner::class, $runner);

        $this->signIn()->post(route('admin.monitors.check', $monitor))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_check_now_reports_runner_failures(): void
    {
        if (! class_exists(MonitorRunner::class)) {
            $this->markTestSkipped('Monitoring engine not installed.');
        }

        $monitor = Monitor::factory()->create();
        $runner = \Mockery::mock(MonitorRunner::class);
        $runner->shouldReceive('run')->andThrow(new \RuntimeException('boom'));
        $this->app->instance(MonitorRunner::class, $runner);

        $this->signIn()->post(route('admin.monitors.check', $monitor))->assertSessionHas('error');
    }

    public function test_check_now_is_skipped_for_heartbeats(): void
    {
        $monitor = Monitor::factory()->type(MonitorType::Heartbeat)->create();

        $this->signIn()->post(route('admin.monitors.check', $monitor))->assertSessionHas('info');
    }

    public function test_store_syncs_existing_and_new_tags(): void
    {
        $existing = Tag::factory()->create(['name' => 'TR']);
        $other = Tag::factory()->create(['name' => 'Other']);

        $this->signIn()->post(route('admin.monitors.store'), $this->payload([
            'name' => 'Tagged',
            'tags' => [$existing->id],
            'new_tags' => [['name' => 'Zireael', 'color' => 'violet'], ['name' => 'zireael', 'color' => 'red']],
        ]))->assertSessionHasNoErrors();

        $monitor = Monitor::where('name', 'Tagged')->firstOrFail();
        $created = Tag::where('name', 'Zireael')->firstOrFail();

        $this->assertSame(TagColor::Violet, $created->color);
        $this->assertEqualsCanonicalizing([$existing->id, $created->id], $monitor->tags->pluck('id')->all());
        $this->assertDatabaseMissing('monitor_tag', ['monitor_id' => $monitor->id, 'tag_id' => $other->id]);
        $this->assertSame(3, Tag::count());
    }

    public function test_new_tag_reuses_existing_case_insensitively(): void
    {
        $existing = Tag::factory()->create(['name' => 'Cloudflare', 'color' => 'orange']);

        $this->signIn()->post(route('admin.monitors.store'), $this->payload([
            'new_tags' => [['name' => 'CLOUDFLARE', 'color' => 'red']],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, Tag::count());
        $this->assertSame(TagColor::Orange, $existing->fresh()->color);
        $this->assertSame([$existing->id], Monitor::firstOrFail()->tags->pluck('id')->all());
    }

    public function test_update_replaces_and_clears_tags(): void
    {
        $a = Tag::factory()->create();
        $b = Tag::factory()->create();
        $monitor = Monitor::factory()->create();
        $monitor->tags()->attach($a);

        $this->signIn()->put(route('admin.monitors.update', $monitor), $this->payload(['tags' => [$b->id]]))
            ->assertSessionHasNoErrors();
        $this->assertSame([$b->id], $monitor->fresh()->tags->pluck('id')->all());

        $this->put(route('admin.monitors.update', $monitor), $this->payload());
        $this->assertCount(0, $monitor->fresh()->tags);
    }

    public function test_tag_validation(): void
    {
        $this->signIn()->post(route('admin.monitors.store'), $this->payload(['tags' => [999]]))->assertSessionHasErrors('tags.0');
        $this->post(route('admin.monitors.store'), $this->payload(['new_tags' => [['name' => str_repeat('a', 51)]]]))->assertSessionHasErrors('new_tags.0.name');
        $this->post(route('admin.monitors.store'), $this->payload(['new_tags' => [['name' => 'X', 'color' => 'neon']]]))->assertSessionHasErrors('new_tags.0.color');
    }

    public function test_index_shows_tags_and_filters_by_tag(): void
    {
        $tag = Tag::factory()->create(['name' => 'Zireael']);
        Monitor::factory()->create(['name' => 'Alpha'])->tags()->attach($tag);
        Monitor::factory()->create(['name' => 'Beta']);

        $this->signIn()->get(route('admin.monitors.index'))->assertSee('Alpha')->assertSee('Beta')->assertSee('Zireael');
        $this->get(route('admin.monitors.index', ['tag' => $tag->id]))->assertSee('Alpha')->assertDontSee('Beta');
    }

    public function test_show_and_edit_render_tags(): void
    {
        $tag = Tag::factory()->create(['name' => 'Zireael']);
        $monitor = Monitor::factory()->create();
        $monitor->tags()->attach($tag);

        $this->signIn()->get(route('admin.monitors.show', $monitor))->assertOk()->assertSee('Zireael');
        $this->get(route('admin.monitors.edit', $monitor))->assertOk()->assertSee('Zireael');
        $this->get(route('admin.monitors.create'))->assertOk();
    }
}
