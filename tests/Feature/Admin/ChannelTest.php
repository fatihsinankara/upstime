<?php

namespace Tests\Feature\Admin;

use App\Enums\ChannelType;
use App\Models\NotificationChannel;
use App\Notifications\ChannelNotifier;
use Illuminate\Support\Facades\DB;
use Mockery;

class ChannelTest extends AdminTestCase
{
    public function test_pages_render(): void
    {
        $this->signIn()->get(route('admin.channels.index'))->assertOk();
        $this->get(route('admin.channels.create'))->assertOk();
    }

    public function test_create_telegram_channel_stores_encrypted_config(): void
    {
        $this->signIn()->post(route('admin.channels.store'), [
            'type' => 'telegram', 'name' => 'Ops chat', 'is_active' => 1,
            'config' => ['bot_token' => '123456:ABC-secret_TOKEN', 'chat_id' => '-100123'],
        ])->assertRedirect(route('admin.channels.index'));

        $channel = NotificationChannel::firstOrFail();
        $this->assertSame(ChannelType::Telegram, $channel->type);
        $this->assertSame('123456:ABC-secret_TOKEN', $channel->configValue('bot_token'));

        $raw = DB::table('notification_channels')->value('config');
        $this->assertStringNotContainsString('secret_TOKEN', $raw);
    }

    public function test_create_mail_and_webhook_channels(): void
    {
        $this->signIn();

        $this->post(route('admin.channels.store'), [
            'type' => 'mail', 'name' => 'Mail', 'config' => ['to' => 'a@example.com,  b@example.com'],
        ])->assertSessionDoesntHaveErrors();
        $this->post(route('admin.channels.store'), [
            'type' => 'webhook', 'name' => 'Slack', 'config' => ['url' => 'https://hooks.example.com/abc'],
        ])->assertSessionDoesntHaveErrors();

        $this->assertSame('a@example.com, b@example.com', NotificationChannel::where('name', 'Mail')->first()->configValue('to'));
        $this->assertSame('https://hooks.example.com/abc', NotificationChannel::where('name', 'Slack')->first()->configValue('url'));
    }

    public function test_per_type_validation(): void
    {
        $this->signIn();

        $this->post(route('admin.channels.store'), ['type' => 'mail', 'name' => 'x', 'config' => ['to' => 'not-an-email']])
            ->assertSessionHasErrors('config.to');
        $this->post(route('admin.channels.store'), ['type' => 'telegram', 'name' => 'x', 'config' => ['bot_token' => 'bad', 'chat_id' => '']])
            ->assertSessionHasErrors(['config.bot_token', 'config.chat_id']);
        $this->post(route('admin.channels.store'), ['type' => 'webhook', 'name' => 'x', 'config' => ['url' => 'javascript:alert(1)']])
            ->assertSessionHasErrors('config.url');

        $this->assertSame(0, NotificationChannel::count());
    }

    public function test_list_and_edit_form_never_echo_secrets(): void
    {
        $channel = NotificationChannel::create([
            'type' => ChannelType::Telegram, 'name' => 'Ops', 'is_active' => true,
            'config' => ['bot_token' => '123456:ABCDEFGHIJKLMNOP', 'chat_id' => '-100'],
        ]);
        $webhook = NotificationChannel::create([
            'type' => ChannelType::Webhook, 'name' => 'Hook', 'is_active' => true,
            'config' => ['url' => 'https://hooks.example.com/services/TOP/SECRET/PATH'],
        ]);

        $this->signIn()->get(route('admin.channels.index'))
            ->assertOk()->assertSee('Ops')->assertDontSee('ABCDEFGHIJKLMNOP')->assertDontSee('TOP/SECRET');
        $this->get(route('admin.channels.edit', $channel))->assertOk()->assertDontSee('ABCDEFGHIJKLMNOP');
        $this->get(route('admin.channels.edit', $webhook))->assertOk()->assertDontSee('TOP/SECRET');
    }

    public function test_update_keeps_secret_when_left_blank(): void
    {
        $channel = NotificationChannel::create([
            'type' => ChannelType::Telegram, 'name' => 'Ops', 'is_active' => true,
            'config' => ['bot_token' => '123456:KEEPME', 'chat_id' => '-100'],
        ]);

        $this->signIn()->put(route('admin.channels.update', $channel), [
            'name' => 'Renamed', 'is_active' => 0, 'config' => ['bot_token' => '', 'chat_id' => '-200'],
        ])->assertRedirect(route('admin.channels.index'));

        $channel->refresh();
        $this->assertSame('Renamed', $channel->name);
        $this->assertFalse($channel->is_active);
        $this->assertSame('123456:KEEPME', $channel->configValue('bot_token'));
        $this->assertSame('-200', $channel->configValue('chat_id'));
        $this->assertSame(ChannelType::Telegram, $channel->type);
    }

    public function test_delete(): void
    {
        $channel = NotificationChannel::create(['type' => ChannelType::Mail, 'name' => 'M', 'is_active' => true, 'config' => ['to' => 'a@example.com']]);

        $this->signIn()->delete(route('admin.channels.destroy', $channel))->assertRedirect();
        $this->assertModelMissing($channel);
    }

    public function test_send_test_success_and_failure(): void
    {
        if (! class_exists(ChannelNotifier::class)) {
            $this->markTestSkipped('Notifier not installed.');
        }

        $channel = NotificationChannel::create(['type' => ChannelType::Mail, 'name' => 'M', 'is_active' => true, 'config' => ['to' => 'a@example.com']]);

        $notifier = Mockery::mock(ChannelNotifier::class);
        $notifier->shouldReceive('sendTest')->once()->with(Mockery::on(fn ($c) => $c->is($channel)));
        $this->app->instance(ChannelNotifier::class, $notifier);

        $this->signIn()->post(route('admin.channels.test', $channel))->assertSessionHas('success');

        $failing = Mockery::mock(ChannelNotifier::class);
        $failing->shouldReceive('sendTest')->andThrow(new \RuntimeException('SMTP down'));
        $this->app->instance(ChannelNotifier::class, $failing);

        $this->post(route('admin.channels.test', $channel))->assertSessionHas('error');
    }
}
