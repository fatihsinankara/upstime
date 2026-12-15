<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AlertMailNotification extends Notification
{
    public function __construct(public AlertMessage $alert) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(trim($this->alert->emoji.' '.$this->alert->title))
            ->markdown('mail.alert', ['alert' => $this->alert]);
    }
}
