<?php

// Shared strings used by enums and shared components.
return [
    'language' => 'Dil',
    'toggle_theme' => 'Temayı değiştir',
    'powered_by' => ':app ile çalışır',

    'monitor_types' => [
        'http' => 'HTTP(S)',
        'keyword' => 'Anahtar kelime',
        'ping' => 'Ping',
        'tcp' => 'TCP port',
        'ssl' => 'SSL sertifikası',
        'heartbeat' => 'Heartbeat (push)',
    ],

    'monitor_status' => [
        'up' => 'Çalışıyor',
        'degraded' => 'Yavaş',
        'down' => 'Kesinti',
        'maintenance' => 'Bakımda',
        'pending' => 'Bekleniyor',
        'paused' => 'Duraklatıldı',
    ],

    'incident_status' => [
        'investigating' => 'İnceleniyor',
        'identified' => 'Sorun tespit edildi',
        'monitoring' => 'İzleniyor',
        'resolved' => 'Çözüldü',
    ],

    'incident_impact' => [
        'none' => 'Etkisiz',
        'minor' => 'Düşük',
        'major' => 'Yüksek',
        'critical' => 'Kritik',
    ],

    'maintenance_status' => [
        'scheduled' => 'Planlandı',
        'in_progress' => 'Devam ediyor',
        'completed' => 'Tamamlandı',
    ],

    'channel_types' => [
        'mail' => 'E-posta',
        'telegram' => 'Telegram',
        'webhook' => 'Webhook (Slack / Discord)',
    ],

    'keyword_modes' => [
        'contains' => 'İçeriyor',
        'not_contains' => 'İçermiyor',
    ],

    'tag_colors' => [
        'gray' => 'Gri',
        'red' => 'Kırmızı',
        'orange' => 'Turuncu',
        'amber' => 'Kehribar',
        'green' => 'Yeşil',
        'teal' => 'Camgöbeği',
        'sky' => 'Gök mavisi',
        'indigo' => 'Çivit',
        'violet' => 'Mor',
        'pink' => 'Pembe',
    ],
];
