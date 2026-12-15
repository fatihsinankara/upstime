<?php

namespace App\Listeners;

use App\Events\SslCertificateExpiring;
use App\Notifications\AlertMessage;
use App\Notifications\ChannelNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendSslExpiringNotification implements ShouldQueue
{
    public function __construct(private ChannelNotifier $notifier) {}

    public function handle(SslCertificateExpiring $event): void
    {
        if (! $event->monitor->notify) {
            return;
        }

        $this->notifier->send(AlertMessage::sslExpiring($event->monitor, $event->daysLeft));
    }
}
