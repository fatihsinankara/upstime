<?php

return [

    'errors' => [
        'missing_target' => 'Hedef tanımlanmamış.',
        'dns' => 'Alan adı çözümlenemedi.',
        'refused' => 'Bağlantı reddedildi.',
        'timeout' => ':seconds sn içinde yanıt alınamadı (zaman aşımı).',
        'ssl' => 'SSL/TLS hatası: :detail',
        'connection' => 'Bağlantı hatası: :detail',
        'unexpected' => 'Beklenmeyen hata: :detail',
    ],

    'http' => [
        'ok' => 'HTTP :code',
        'unexpected_status' => 'HTTP :code (beklenen: :expected)',
    ],

    'keyword' => [
        'found' => '":keyword" anahtar kelimesi bulundu.',
        'missing' => '":keyword" anahtar kelimesi bulunamadı.',
        'forbidden' => '":keyword" anahtar kelimesi bulunmamalıydı ancak bulundu.',
        'absent' => '":keyword" anahtar kelimesi beklendiği gibi yok.',
    ],

    'ping' => [
        'ok' => 'Ping yanıtı :ms ms içinde alındı.',
        'failed' => 'Ping yanıtı alınamadı: :detail',
        'unavailable' => 'Ping çalıştırılamıyor: bu sunucuda işlem çalıştırma (proc_open) devre dışı.',
        'binary_missing' => 'Ping komutu bulunamadı: :binary',
    ],

    'tcp' => [
        'ok' => ':port portu açık.',
        'failed' => ':port portuna bağlanılamadı: :detail',
    ],

    'ssl' => [
        'valid' => 'Sertifika geçerli, :days gün kaldı (:date).',
        'expiring' => 'Sertifikanın süresi :days gün içinde doluyor (:date).',
        'expired' => 'Sertifikanın süresi :date tarihinde doldu.',
        'failed' => 'Sertifika okunamadı: :detail',
    ],

    'heartbeat' => [
        'received' => 'Sinyal alındı.',
        'ok' => 'Son sinyal: :time.',
        'waiting' => 'İlk sinyal bekleniyor.',
        'overdue' => 'Sinyal gecikti (son: :time).',
        'never' => 'Henüz hiç sinyal alınmadı.',
    ],

    'degraded' => [
        'slow' => 'Yavaş yanıt: :ms ms (eşik :threshold ms).',
    ],

    'incident' => [
        'title' => ':name erişilemiyor',
        'opened' => ':name hizmetinin yanıt vermediği tespit edildi. Hata: :message',
        'resolved' => ':name yeniden çalışıyor. Kesinti süresi: :duration.',
    ],

];
