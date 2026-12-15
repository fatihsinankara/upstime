<?php

return [
    'down' => [
        'title' => ':name ERİŞİLEMİYOR',
        'no_reason' => 'Yanıt yok',
    ],
    'up' => [
        'title' => ':name tekrar ÇALIŞIYOR',
        'title_after' => ':name :duration sonra tekrar ÇALIŞIYOR',
    ],
    'ssl' => [
        'title' => ':host SSL sertifikasının süresi :count gün içinde doluyor|:host SSL sertifikasının süresi :count gün içinde doluyor',
        'body' => 'İzleyici: :name. Sertifikayı yakında yenileyin.',
        'body_expired' => 'İzleyici: :name. Sertifikanın süresi dolmuş.',
    ],
    'test' => [
        'title' => ':app test bildirimi',
        'body' => 'Bunu okuyabiliyorsanız kanal çalışıyor.',
    ],
    'mail' => [
        'button' => 'Durum sayfasını aç',
    ],
    'duration' => [
        'less_than_minute' => 'bir dakikadan az',
        'minutes' => ':count dakika|:count dakika',
        'hours' => ':count saat|:count saat',
        'days' => ':count gün|:count gün',
    ],
];
