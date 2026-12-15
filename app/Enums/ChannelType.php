<?php

namespace App\Enums;

enum ChannelType: string
{
    case Mail = 'mail';
    case Telegram = 'telegram';
    case Webhook = 'webhook';

    public function label(): string
    {
        return __('common.channel_types.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Mail => 'mail',
            self::Telegram => 'brand-telegram',
            self::Webhook => 'webhook',
        };
    }

    /** Config keys expected inside NotificationChannel::$config. */
    public function configKeys(): array
    {
        return match ($this) {
            self::Mail => ['to'],
            self::Telegram => ['bot_token', 'chat_id'],
            self::Webhook => ['url'],
        };
    }
}
