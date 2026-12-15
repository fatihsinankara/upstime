<?php

namespace App\Notifications\Senders;

use App\Notifications\AlertMailNotification;
use App\Notifications\AlertMessage;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

class MailSender implements Sender
{
    public function send(array $config, AlertMessage $message): void
    {
        $addresses = array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) ($config['to'] ?? '')))));

        if ($addresses === []) {
            throw new InvalidArgumentException('No mail recipients configured.');
        }

        Notification::route('mail', $addresses)->notifyNow(new AlertMailNotification($message));
    }
}
