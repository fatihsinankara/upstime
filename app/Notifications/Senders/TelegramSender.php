<?php

namespace App\Notifications\Senders;

use App\Notifications\AlertMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramSender implements Sender
{
    public function send(array $config, AlertMessage $message): void
    {
        $token = (string) ($config['bot_token'] ?? '');
        $chat = (string) ($config['chat_id'] ?? '');

        if ($token === '' || $chat === '') {
            throw new RuntimeException('Telegram bot token or chat id is missing.');
        }

        $response = Http::timeout(10)->asJson()->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chat,
            'text' => $message->html(),
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ]);

        if (! $response->successful() || $response->json('ok') === false) {
            throw new RuntimeException('Telegram error: '.($response->json('description') ?? 'HTTP '.$response->status()));
        }
    }
}
