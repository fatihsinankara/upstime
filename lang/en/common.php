<?php

// Shared strings used by enums and shared components.
return [
    'language' => 'Language',
    'toggle_theme' => 'Toggle theme',
    'powered_by' => 'Powered by :app',

    'monitor_types' => [
        'http' => 'HTTP(S)',
        'keyword' => 'Keyword',
        'ping' => 'Ping',
        'tcp' => 'TCP port',
        'ssl' => 'SSL certificate',
        'heartbeat' => 'Heartbeat (push)',
    ],

    'monitor_status' => [
        'up' => 'Operational',
        'degraded' => 'Degraded',
        'down' => 'Outage',
        'maintenance' => 'Maintenance',
        'pending' => 'Pending',
        'paused' => 'Paused',
    ],

    'incident_status' => [
        'investigating' => 'Investigating',
        'identified' => 'Identified',
        'monitoring' => 'Monitoring',
        'resolved' => 'Resolved',
    ],

    'incident_impact' => [
        'none' => 'None',
        'minor' => 'Minor',
        'major' => 'Major',
        'critical' => 'Critical',
    ],

    'maintenance_status' => [
        'scheduled' => 'Scheduled',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
    ],

    'channel_types' => [
        'mail' => 'Email',
        'telegram' => 'Telegram',
        'webhook' => 'Webhook (Slack / Discord)',
    ],

    'keyword_modes' => [
        'contains' => 'Contains',
        'not_contains' => 'Does not contain',
    ],

    'tag_colors' => [
        'gray' => 'Gray',
        'red' => 'Red',
        'orange' => 'Orange',
        'amber' => 'Amber',
        'green' => 'Green',
        'teal' => 'Teal',
        'sky' => 'Sky',
        'indigo' => 'Indigo',
        'violet' => 'Violet',
        'pink' => 'Pink',
    ],
];
