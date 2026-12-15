<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Models\Group;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'name' => ucfirst(fake()->unique()->word()).' API',
            'type' => MonitorType::Http,
            'target' => 'https://'.fake()->domainName(),
            'interval_seconds' => 60,
            'timeout' => 10,
            'retries' => 2,
            'is_active' => true,
            'is_public' => true,
            'notify' => true,
        ];
    }

    public function type(MonitorType $type, array $attributes = []): static
    {
        return $this->state(fn () => array_merge(['type' => $type], match ($type) {
            MonitorType::Ping, MonitorType::Ssl => ['target' => fake()->domainName()],
            MonitorType::Tcp => ['target' => fake()->domainName(), 'port' => 443],
            MonitorType::Keyword => ['keyword' => 'OK'],
            MonitorType::Heartbeat => ['target' => null, 'interval_seconds' => 300],
            default => [],
        }, $attributes));
    }

    public function status(MonitorStatus $status): static
    {
        return $this->afterCreating(fn (Monitor $monitor) => $monitor->forceFill(['status' => $status])->save());
    }
}
