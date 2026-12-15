<?php

namespace App\Notifications;

use App\Enums\ChannelType;
use App\Models\NotificationChannel;
use App\Notifications\Senders\MailSender;
use App\Notifications\Senders\Sender;
use App\Notifications\Senders\TelegramSender;
use App\Notifications\Senders\WebhookSender;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChannelNotifier
{
    /** Send a message to every active channel and env fallback target. Never throws. */
    public function send(AlertMessage $message): void
    {
        foreach ($this->targets() as $target) {
            try {
                $this->sender($target['type'])->send($target['config'], $message);

                $target['channel']?->forceFill(['last_used_at' => now()])->save();
            } catch (Throwable $e) {
                Log::error('Notification delivery failed', [
                    'target' => $target['name'],
                    'type' => $target['type']->value,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /** Send a test message to one channel (even if inactive). Throws on failure. */
    public function sendTest(NotificationChannel $channel): void
    {
        $this->sender($channel->type)->send($channel->config ?? [], AlertMessage::test());

        $channel->forceFill(['last_used_at' => now()])->save();
    }

    /**
     * @return list<array{type: ChannelType, config: array<string, mixed>, name: string, channel: ?NotificationChannel}>
     */
    public function targets(): array
    {
        $targets = [];

        foreach (NotificationChannel::active()->get() as $channel) {
            $targets[] = [
                'type' => $channel->type,
                'config' => $channel->config ?? [],
                'name' => $channel->name,
                'channel' => $channel,
            ];
        }

        $env = config('upstime.notifications', []);

        if (filled($env['mail_to'] ?? null)) {
            $targets[] = ['type' => ChannelType::Mail, 'config' => ['to' => $env['mail_to']], 'name' => 'env:mail', 'channel' => null];
        }

        if (filled($env['telegram_bot_token'] ?? null) && filled($env['telegram_chat_id'] ?? null)) {
            $targets[] = [
                'type' => ChannelType::Telegram,
                'config' => ['bot_token' => $env['telegram_bot_token'], 'chat_id' => $env['telegram_chat_id']],
                'name' => 'env:telegram',
                'channel' => null,
            ];
        }

        if (filled($env['webhook_url'] ?? null)) {
            $targets[] = ['type' => ChannelType::Webhook, 'config' => ['url' => $env['webhook_url']], 'name' => 'env:webhook', 'channel' => null];
        }

        return $targets;
    }

    protected function sender(ChannelType $type): Sender
    {
        return match ($type) {
            ChannelType::Mail => app(MailSender::class),
            ChannelType::Telegram => app(TelegramSender::class),
            ChannelType::Webhook => app(WebhookSender::class),
        };
    }
}
