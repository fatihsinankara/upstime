<?php

return [
    'down' => [
        'title' => ':name is DOWN',
        'no_reason' => 'No response',
    ],
    'up' => [
        'title' => ':name is back UP',
        'title_after' => ':name is back UP after :duration',
    ],
    'ssl' => [
        'title' => 'SSL certificate for :host expires in :count day|SSL certificate for :host expires in :count days',
        'body' => 'Monitor: :name. Renew the certificate soon.',
        'body_expired' => 'Monitor: :name. The certificate has expired.',
    ],
    'test' => [
        'title' => 'Test notification from :app',
        'body' => 'If you can read this, the channel works.',
    ],
    'mail' => [
        'button' => 'Open status page',
    ],
    'duration' => [
        'less_than_minute' => 'less than a minute',
        'minutes' => ':count minute|:count minutes',
        'hours' => ':count hour|:count hours',
        'days' => ':count day|:count days',
    ],
];
