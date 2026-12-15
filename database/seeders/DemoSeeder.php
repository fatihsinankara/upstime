<?php

namespace Database\Seeders;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Enums\TagColor;
use App\Models\DailyStat;
use App\Models\Group;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\Monitor;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development: groups, monitors, 90 days of stats,
 * a resolved incident and an upcoming maintenance.
 * Admin login: admin@example.com / password
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => 'password'],
        );

        $web = Group::create(['name' => 'Web', 'description' => 'Websites & APIs', 'sort_order' => 1]);
        $infra = Group::create(['name' => 'Infrastructure', 'sort_order' => 2]);
        $jobs = Group::create(['name' => 'Background jobs', 'sort_order' => 3]);

        $monitors = collect([
            [$web, ['name' => 'Website', 'type' => MonitorType::Http, 'target' => 'https://laravel.com']],
            [$web, ['name' => 'API', 'type' => MonitorType::Keyword, 'target' => 'https://example.com', 'keyword' => 'Example Domain']],
            [$web, ['name' => 'SSL certificate', 'type' => MonitorType::Ssl, 'target' => 'github.com']],
            [$infra, ['name' => 'DNS (1.1.1.1)', 'type' => MonitorType::Ping, 'target' => '1.1.1.1']],
            [$infra, ['name' => 'Database', 'type' => MonitorType::Tcp, 'target' => 'github.com', 'port' => 443]],
            [$jobs, ['name' => 'Nightly backup', 'type' => MonitorType::Heartbeat, 'interval_seconds' => 86400]],
        ])->map(fn ($row) => Monitor::create($row[1] + ['group_id' => $row[0]->id]));

        $tr = Tag::create(['name' => 'TR', 'color' => TagColor::Red]);
        $server = Tag::create(['name' => 'Zireael', 'color' => TagColor::Indigo]);
        $cloud = Tag::create(['name' => 'Cloudflare', 'color' => TagColor::Orange]);
        $monitors[0]->tags()->attach([$tr->id, $server->id]);
        $monitors[1]->tags()->attach([$tr->id, $server->id]);
        $monitors[3]->tags()->attach([$cloud->id]);
        $monitors[4]->tags()->attach([$server->id]);

        foreach ($monitors as $monitor) {
            $monitor->forceFill(['status' => MonitorStatus::Up, 'last_checked_at' => now(), 'last_response_time' => rand(80, 400)])->save();

            $rows = [];
            for ($day = 89; $day >= 0; $day--) {
                $total = 1440;
                $bad = rand(1, 25) === 1 ? rand(5, 120) : 0;

                $rows[] = [
                    'monitor_id' => $monitor->id,
                    'date' => now()->subDays($day)->toDateString(),
                    'total_checks' => $total,
                    'up_checks' => $total - $bad,
                    'avg_response_ms' => rand(80, 400),
                    'downtime_seconds' => $bad * 60,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DailyStat::insert($rows);
        }

        $incident = Incident::create([
            'title' => 'API slow responses',
            'impact' => IncidentImpact::Minor,
            'status' => IncidentStatus::Investigating,
            'started_at' => now()->subDays(3)->subHours(2),
        ]);
        $incident->monitors()->attach($monitors[1]->id);
        $incident->addUpdate(IncidentStatus::Investigating, 'We are investigating elevated response times on the API.');
        $incident->addUpdate(IncidentStatus::Resolved, 'The issue has been resolved. Response times are back to normal.');

        $maintenance = Maintenance::create([
            'title' => 'Database upgrade',
            'description' => 'We will upgrade our database cluster. Short interruptions are possible.',
            'starts_at' => now()->addDays(2)->setTime(2, 0),
            'ends_at' => now()->addDays(2)->setTime(3, 0),
        ]);
        $maintenance->monitors()->attach($monitors[4]->id);
    }
}
