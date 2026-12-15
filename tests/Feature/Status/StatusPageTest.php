<?php

namespace Tests\Feature\Status;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Models\DailyStat;
use App\Models\Group;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    private function demo(): Monitor
    {
        $group = Group::factory()->create(['name' => 'Web', 'sort_order' => 1]);
        $monitor = Monitor::factory()->for($group)->status(MonitorStatus::Up)->create(['name' => 'Website', 'description' => 'Main site']);

        foreach (range(0, 9) as $day) {
            DailyStat::create([
                'monitor_id' => $monitor->id,
                'date' => now()->subDays($day)->toDateString(),
                'total_checks' => 1440,
                'up_checks' => $day === 3 ? 1400 : 1440,
                'downtime_seconds' => $day === 3 ? 2400 : 0,
            ]);
        }

        $incident = Incident::factory()->create(['title' => 'Slow API', 'started_at' => now()->subDays(3)]);
        $incident->monitors()->attach($monitor);
        $incident->addUpdate(IncidentStatus::Investigating, 'Looking into it.');

        $maintenance = Maintenance::factory()->create(['title' => 'DB upgrade']);
        $maintenance->monitors()->attach($monitor);

        return $monitor;
    }

    public function test_home_renders_in_turkish_and_english(): void
    {
        $this->demo();

        $this->get('/?lang=tr')->assertOk()
            ->assertSee('<html lang="tr"', false)
            ->assertSee('Website')
            ->assertSee('Slow API')
            ->assertSee('Looking into it.')
            ->assertSee('DB upgrade')
            ->assertSee('Geçmiş olaylar')
            ->assertSee('Performans düşüklüğü');

        $this->get('/?lang=en')->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Website')
            ->assertSee('Past incidents');
    }

    public function test_home_shows_overall_banner_and_sections_in_english(): void
    {
        $this->demo();

        $this->get('/?lang=en')->assertOk()
            ->assertSee('Degraded performance') // open minor incident
            ->assertSee('Active incidents')
            ->assertSee('Scheduled maintenance')
            ->assertSee('Past incidents')
            ->assertSee('90 days ago')
            ->assertSee('github.com/fatihsinankara/upstime', false)
            ->assertDontSee('/admin', false);
    }

    public function test_operational_when_everything_is_up(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create();

        $this->get('/?lang=en')->assertOk()->assertSee('All systems operational');
    }

    public function test_empty_page_renders(): void
    {
        $this->get('/?lang=en')->assertOk()->assertSee('No services are listed yet.');
    }

    public function test_hidden_and_non_public_data_is_not_shown(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create(['name' => 'Public one']);
        Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Secret monitor', 'is_public' => false]);
        Monitor::factory()->status(MonitorStatus::Down)->create(['name' => 'Paused monitor', 'is_active' => false]);
        $hiddenGroup = Group::factory()->create(['name' => 'Hidden group', 'is_visible' => false]);
        Monitor::factory()->for($hiddenGroup)->status(MonitorStatus::Down)->create(['name' => 'In hidden group']);
        Incident::factory()->create(['title' => 'Private incident', 'is_public' => false, 'impact' => IncidentImpact::Critical]);
        Maintenance::factory()->create(['title' => 'Private maintenance', 'is_public' => false]);

        $this->get('/?lang=en')->assertOk()
            ->assertSee('Public one')
            ->assertSee('All systems operational')
            ->assertDontSee('Secret monitor')
            ->assertDontSee('Paused monitor')
            ->assertDontSee('In hidden group')
            ->assertDontSee('Hidden group')
            ->assertDontSee('Private incident')
            ->assertDontSee('Private maintenance');
    }

    public function test_ungrouped_monitors_are_shown_in_other_block(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create(['name' => 'Loner', 'group_id' => null]);

        $this->get('/?lang=en')->assertOk()->assertSee('Other services')->assertSee('Loner');
    }

    public function test_uptime_history_is_rendered(): void
    {
        $this->demo();

        $response = $this->get('/?lang=en')->assertOk();

        // 10 days of data: 9 x 1440 + 1400 up out of 14400.
        $response->assertSee('99.72% uptime');
        $this->assertSame(90, substr_count($response->getContent(), 'data-day="'));
    }

    public function test_history_queries_do_not_grow_with_monitors(): void
    {
        $group = Group::factory()->create();
        Monitor::factory()->count(2)->for($group)->create();

        $this->get('/')->assertOk(); // warm up settings cache

        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $few = count(DB::getQueryLog());

        Monitor::factory()->count(8)->for($group)->create();
        DB::flushQueryLog();
        $this->get('/')->assertOk();

        $this->assertSame($few, count(DB::getQueryLog()));
    }

    public function test_tags_render_after_monitor_name(): void
    {
        $monitor = Monitor::factory()->status(MonitorStatus::Up)->create(['name' => 'Website']);
        $monitor->tags()->attach([
            Tag::factory()->create(['name' => 'Zireael', 'sort_order' => 2])->id,
            Tag::factory()->create(['name' => 'TR', 'sort_order' => 1])->id,
        ]);

        $html = $this->get('/?lang=en')->assertOk()->assertSee('Zireael')->getContent();

        $this->assertLessThan(strpos($html, '>TR<'), strpos($html, '>Website<'));
        $this->assertLessThan(strpos($html, '>Zireael<'), strpos($html, '>TR<'));
    }

    public function test_tag_queries_do_not_grow_with_monitors(): void
    {
        $tag = Tag::factory()->create();
        $first = Monitor::factory()->count(2)->create();
        $first->each(fn (Monitor $m) => $m->tags()->attach($tag));

        $this->get('/')->assertOk();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $few = count(DB::getQueryLog());

        Monitor::factory()->count(6)->create()->each(fn (Monitor $m) => $m->tags()->attach($tag));
        DB::flushQueryLog();
        $this->get('/')->assertOk();

        $this->assertSame($few, count(DB::getQueryLog()));
    }

    public function test_past_incidents_section_is_hidden_without_incidents_but_history_link_stays(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create();
        Incident::factory()->resolved()->create(['title' => 'Old one', 'started_at' => now()->subDays(20), 'resolved_at' => now()->subDays(20)->addHour()]);

        $this->get('/?lang=en')->assertOk()
            ->assertDontSee('Past incidents')
            ->assertDontSee('No incidents reported')
            ->assertDontSee('Old one')
            ->assertSee('Incident history')
            ->assertSee(route('status.incidents.index'), false);
    }

    public function test_past_incidents_section_lists_only_days_with_incidents(): void
    {
        Monitor::factory()->status(MonitorStatus::Up)->create();
        Incident::factory()->resolved()->create(['title' => 'Blip', 'started_at' => now()->subDays(2), 'resolved_at' => now()->subDays(2)->addHour()]);

        $response = $this->get('/?lang=en')->assertOk()
            ->assertSee('Past incidents')
            ->assertSee('Blip')
            ->assertDontSee('No incidents reported')
            ->assertSee(route('status.incidents.index'), false);

        $this->assertSame(1, preg_match_all('/<time datetime="\d{4}-\d{2}-\d{2}"/', $response->getContent()));
    }

    public function test_footer_signature_light_dark_and_fallback(): void
    {
        config(['upstime.branding.footer_signature' => 'https://cdn.test/light.svg', 'upstime.branding.footer_signature_dark' => 'https://cdn.test/dark.svg']);
        $this->get('/')->assertOk()->assertSee('https://cdn.test/light.svg')->assertSee('https://cdn.test/dark.svg')->assertSee('alt="FSK Labs"', false);

        config(['upstime.branding.footer_signature_dark' => null]);
        $this->assertSame(2, substr_count($this->get('/')->getContent(), 'src="https://cdn.test/light.svg"'));

        config(['upstime.branding.footer_signature' => null]);
        $this->get('/')->assertOk()->assertDontSee('alt="FSK Labs"', false);
    }
}
