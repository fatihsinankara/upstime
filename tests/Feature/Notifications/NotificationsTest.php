<?php

namespace Tests\Feature\Notifications;

use App\Enums\ChannelType;
use App\Enums\MonitorStatus;
use App\Events\MonitorStatusChanged;
use App\Events\SslCertificateExpiring;
use App\Models\Check;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Setting;
use App\Notifications\AlertMailNotification;
use App\Notifications\ChannelNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('default_locale', 'en');
        config(['upstime.notifications' => [
            'mail_to' => null, 'telegram_bot_token' => null, 'telegram_chat_id' => null, 'webhook_url' => null,
        ]]);
    }

    private function channel(ChannelType $type, array $config, bool $active = true, string $name = 'ch'): NotificationChannel
    {
        return NotificationChannel::create(['type' => $type, 'name' => $name, 'config' => $config, 'is_active' => $active]);
    }

    private function down(Monitor $monitor, string $message = 'Connection timed out'): void
    {
        MonitorStatusChanged::dispatch($monitor, MonitorStatus::Up, MonitorStatus::Down, $message);
    }

    public function test_listeners_are_auto_discovered(): void
    {
        $this->assertNotEmpty(Event::getListeners(MonitorStatusChanged::class));
        $this->assertNotEmpty(Event::getListeners(SslCertificateExpiring::class));
    }

    public function test_down_and_recovery_reach_all_active_channels(): void
    {
        Http::fake();
        Notification::fake();
        $this->channel(ChannelType::Webhook, ['url' => 'https://example.com/hook']);
        $this->channel(ChannelType::Telegram, ['bot_token' => 'TOKEN', 'chat_id' => '42']);
        $this->channel(ChannelType::Mail, ['to' => 'a@example.com, b@example.com']);
        $this->channel(ChannelType::Webhook, ['url' => 'https://off.example.com/hook'], false);

        $monitor = Monitor::factory()->create(['name' => 'Website', 'notify' => true]);
        Check::create(['monitor_id' => $monitor->id, 'status' => 'down', 'message' => 'x', 'checked_at' => now()->subMinutes(12)]);
        Check::create(['monitor_id' => $monitor->id, 'status' => 'up', 'checked_at' => now()->subMinutes(15)]);

        $this->down($monitor);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://example.com/hook'
            && $r['message'] === '🔴 Website is DOWN — Connection timed out'
            && $r['event'] === 'down' && $r['monitor']['name'] === 'Website');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'api.telegram.org/botTOKEN/sendMessage')
            && $r['chat_id'] === '42' && $r['parse_mode'] === 'HTML' && $r['disable_web_page_preview'] === true);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'off.example.com'));
        Notification::assertSentOnDemand(AlertMailNotification::class, function ($n, $channels, $notifiable) {
            return $notifiable->routes['mail'] === ['a@example.com', 'b@example.com'];
        });

        MonitorStatusChanged::dispatch($monitor, MonitorStatus::Down, MonitorStatus::Up, null);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://example.com/hook'
            && str_starts_with($r['message'], '🟢 Website is back UP after 12 minutes'));
    }

    public function test_notify_false_is_skipped(): void
    {
        Http::fake();
        $this->channel(ChannelType::Webhook, ['url' => 'https://example.com/hook']);

        $this->down(Monitor::factory()->create(['notify' => false]));
        MonitorStatusChanged::dispatch(Monitor::factory()->create(['notify' => false]), MonitorStatus::Down, MonitorStatus::Up, null);

        Http::assertNothingSent();
    }

    public function test_degraded_transition_is_skipped(): void
    {
        Http::fake();
        $this->channel(ChannelType::Webhook, ['url' => 'https://example.com/hook']);

        MonitorStatusChanged::dispatch(Monitor::factory()->create(['notify' => true]), MonitorStatus::Up, MonitorStatus::Degraded, null);

        Http::assertNothingSent();
    }

    public function test_payload_shapes(): void
    {
        Http::fake();
        $this->channel(ChannelType::Webhook, ['url' => 'https://discord.com/api/webhooks/1/abc'], name: 'd');
        $this->channel(ChannelType::Webhook, ['url' => 'https://hooks.slack.com/services/T/B/x'], name: 's');

        $this->down(Monitor::factory()->create(['name' => 'Website', 'notify' => true]));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'discord.com')
            && $r['embeds'][0]['color'] === 0xEF4444
            && str_contains($r['embeds'][0]['title'], 'Website is DOWN')
            && $r['embeds'][0]['description'] === 'Connection timed out'
            && isset($r['content']));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'slack.com')
            && str_contains($r['text'], 'Website is DOWN') && ! isset($r['embeds']));
    }

    public function test_telegram_failure_makes_send_test_throw(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'chat not found'], 400)]);
        $channel = $this->channel(ChannelType::Telegram, ['bot_token' => 'T', 'chat_id' => '1']);

        $this->expectExceptionMessage('chat not found');

        app(ChannelNotifier::class)->sendTest($channel);
    }

    public function test_send_test_updates_last_used_at(): void
    {
        Http::fake();
        $channel = $this->channel(ChannelType::Webhook, ['url' => 'https://example.com/hook'], false);

        app(ChannelNotifier::class)->sendTest($channel);

        $this->assertNotNull($channel->fresh()->last_used_at);
        Http::assertSent(fn (Request $r) => $r['event'] === 'test');
    }

    public function test_env_fallback_targets_are_used(): void
    {
        Http::fake();
        Notification::fake();
        config(['upstime.notifications' => [
            'mail_to' => 'ops@example.com',
            'telegram_bot_token' => 'ENVTOKEN',
            'telegram_chat_id' => '7',
            'webhook_url' => 'https://env.example.com/hook',
        ]]);

        $this->down(Monitor::factory()->create(['notify' => true]));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'botENVTOKEN'));
        Http::assertSent(fn (Request $r) => $r->url() === 'https://env.example.com/hook');
        Notification::assertSentOnDemand(AlertMailNotification::class);
    }

    public function test_one_failing_channel_does_not_block_others(): void
    {
        Http::fake([
            'bad.example.com/*' => Http::response('nope', 500),
            '*' => Http::response('ok'),
        ]);
        $bad = $this->channel(ChannelType::Webhook, ['url' => 'https://bad.example.com/hook'], name: 'bad');
        $good = $this->channel(ChannelType::Webhook, ['url' => 'https://good.example.com/hook'], name: 'good');

        $this->down(Monitor::factory()->create(['notify' => true]));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'good.example.com'));
        $this->assertNull($bad->fresh()->last_used_at);
        $this->assertNotNull($good->fresh()->last_used_at);
    }

    public function test_ssl_expiring_message(): void
    {
        Http::fake();
        $this->channel(ChannelType::Webhook, ['url' => 'https://example.com/hook']);
        $monitor = Monitor::factory()->create(['name' => 'GH', 'target' => 'https://github.com', 'notify' => true]);

        SslCertificateExpiring::dispatch($monitor, 9);

        Http::assertSent(fn (Request $r) => str_starts_with($r['message'], '🟠 SSL certificate for github.com expires in 9 days'));
    }

    public function test_messages_use_default_locale(): void
    {
        Setting::set('default_locale', 'tr');
        Http::fake();
        $this->channel(ChannelType::Webhook, ['url' => 'https://example.com/hook']);

        $this->down(Monitor::factory()->create(['name' => 'Site', 'notify' => true]));

        Http::assertSent(fn (Request $r) => str_contains($r['message'], 'Site ERİŞİLEMİYOR'));
    }
}
