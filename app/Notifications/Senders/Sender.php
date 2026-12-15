<?php

namespace App\Notifications\Senders;

use App\Notifications\AlertMessage;

interface Sender
{
    /**
     * Deliver the message using the given channel config.
     *
     * @param  array<string, mixed>  $config
     *
     * @throws \Throwable on any delivery failure
     */
    public function send(array $config, AlertMessage $message): void;
}
