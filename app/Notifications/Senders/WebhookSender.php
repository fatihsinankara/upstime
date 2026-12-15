<?php

namespace App\Notifications\Senders;

use App\Notifications\AlertMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WebhookSender implements Sender
{
    public function send(array $config, AlertMessage $message): void
    {
        $url = (string) ($config['url'] ?? '');

        if ($url === '') {
            throw new RuntimeException('Webhook URL is missing.');
        }

        $response = Http::timeout(10)->asJson()->post($url, $this->payload($url, $message));

        if (! $response->successful()) {
            throw new RuntimeException('Webhook responded with HTTP '.$response->status());
        }
    }

    /** @return array<string, mixed> */
    public function payload(string $url, AlertMessage $message): array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (in_array($host, ['discord.com', 'discordapp.com', 'ptb.discord.com', 'canary.discord.com'], true)
            && str_contains($path, '/api/webhooks')) {
            return [
                'content' => $message->text(),
                'embeds' => [[
                    'title' => $message->emoji.' '.$message->title,
                    'description' => $message->body !== '' ? $message->body : $message->url,
                    'color' => $message->colorInt(),
                    'url' => $message->url,
                    'timestamp' => $message->time->toIso8601String(),
                ]],
            ];
        }

        if ($host === 'hooks.slack.com') {
            return ['text' => $message->text()."\n".$message->url];
        }

        return [
            'event' => $message->event,
            'monitor' => [
                'id' => $message->monitorId,
                'name' => $message->monitorName,
                'status' => $message->monitorStatus,
            ],
            'message' => $message->text(),
            'url' => $message->url,
            'time' => $message->time->toIso8601String(),
        ];
    }
}
