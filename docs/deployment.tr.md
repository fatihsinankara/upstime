# Ups!time'ı yayına alma

[English](deployment.md)

## Gereksinimler

- PHP 8.3 veya üstü ve şu eklentiler: `pdo_pgsql` (veya `pdo_sqlite` / `pdo_mysql`), `openssl`, `curl`, `mbstring` ve olağan Laravel eklentileri (`ctype`, `fileinfo`, `json`, `tokenizer`, `xml`)
- **Ping** servisleri için `proc_open` kapalı olmamalı ve `ping` programı kurulu olmalı
- Composer ve varlıkları derlemek için Node.js 22+ ile npm
- Bir veritabanı: [Supabase / Postgres](supabase.tr.md) önerilir
- Cron çalıştırma imkanı ve tercihen sürekli çalışan bir kuyruk işçisi

## Üretim `.env` kontrol listesi

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://status.example.com
```

Ayrıca:

- Veritabanı değişkenleri ([supabase.tr.md](supabase.tr.md))
- E-posta bildirimi kullanıyorsanız `MAIL_*`
- Daha sessiz günlükler için `LOG_LEVEL=warning`

`.env` dosyasını asla commit etmeyin. `php artisan key:generate` komutunu bir kez çalıştırın ve `APP_KEY` değerini saklayın: bildirim kanallarının gizli bilgileri bununla şifrelenir, değişirse okunamaz hale gelir.

## İlk kurulum

```bash
git clone https://github.com/fatihsinankara/upstime.git
cd upstime
composer install --no-dev --optimize-autoloader
cp .env.example .env        # sonra düzenleyin
php artisan key:generate
php artisan migrate --force
php artisan upstime:admin
npm ci && npm run build
php artisan optimize
```

Web sunucunuzun belge kökünü `public/` klasörüne yönlendirin.

## Zamanlayıcı (zorunlu)

Ups!time, `upstime:check` komutunu Laravel zamanlayıcısıyla 30 saniyede bir çalıştırır (dakikada bir çalışan tek cron satırı yeterli: `schedule:run` o dakika boyunca açık kalır) (`upstime:prune` eski kontrol kayıtlarını temizler). Uygulamanın sahibi kullanıcı için tek bir cron satırı ekleyin:

```cron
* * * * * cd /path/to/upstime && php artisan schedule:run >> /dev/null 2>&1
```

## Kuyruk işçisi

Kontroller ve bildirimler kuyruğa alınır; böylece paralel çalışır ve yavaş bir hedef diğerlerini geciktirmez. Bir işçiyi sürekli ayakta tutun.

### Supervisor

`/etc/supervisor/conf.d/upstime-worker.conf`:

```ini
[program:upstime-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/upstime/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/upstime/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start 'upstime-worker:*'
```

### systemd

`/etc/systemd/system/upstime-worker.service`:

```ini
[Unit]
Description=Ups!time queue worker
After=network.target

[Service]
User=www-data
WorkingDirectory=/path/to/upstime
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable --now upstime-worker
```

### İşçi çalıştırılamıyorsa (paylaşımlı hosting)

`QUEUE_CONNECTION=sync` ayarlayın. Kontroller zamanlayıcı süreci içinde sırayla çalışır. Dezavantajı: yavaş ya da zaman aşımına uğrayan bir hedef arkasındaki kontrolleri geciktirir; çok servis varsa cron çalışması uzar. Az sayıda servis için uygundur, fazlası için gerçek bir işçi kullanın.

## Nginx

`status.example.com` gibi bir alt alan adı için:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name status.example.com;
    root /path/to/upstime/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

HTTPS için Certbot: `sudo certbot --nginx -d status.example.com`. PHP-FPM soketini sürümünüze göre düzeltin.

## Optimizasyon

```bash
php artisan optimize
```

Yapılandırma, rota, olay ve görünümleri önbelleğe alır. Her dağıtımdan ve `.env` değişikliğinden sonra çalıştırın.

## Güncelleme

```bash
cd /path/to/upstime
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize
php artisan queue:restart
```

`queue:restart`, işçilerin mevcut işlerini bitirince yeni kodu yüklemesini sağlar.

## Laravel Forge ve Ploi

İkisi de sorunsuz çalışır:

1. `status.example.com` için `fatihsinankara/upstime` deposuyla ve PHP 8.3+ ile bir site oluşturun.
2. `.env` dosyasını yukarıdaki listeye göre doldurun.
3. **Zamanlayıcıyı** açın (Forge: Scheduler sekmesi, her dakika `php artisan schedule:run`) ve `default` kuyruğu için bir **kuyruk işçisi** ekleyin.
4. *Güncelleme* bölümündeki komutları dağıtım betiği olarak kullanın.

## Paylaşımlı hosting notları

- Belge kökünün `public/` olduğundan emin olun. Değiştiremiyorsanız hosting sağlayıcınıza danışın; proje kökünü asla dışarı açmayın.
- **Ping çalışmayabilir**: birçok paylaşımlı hosting `proc_open`'ı kapatır veya `ping` programı bulunmaz. HTTP, anahtar kelime, TCP, SSL ve heartbeat servisleri bunsuz çalışır.
- İşçi çalıştıramıyorsanız `QUEUE_CONNECTION=sync` kullanın.
- Çoğu hosting panelinde cron tanımlanır; yukarıdaki zamanlayıcı satırını ekleyin. En düşük aralık 5 dakikaysa kontroller de ancak o sıklıkla çalışır.
- Hostingte Node.js yoksa `npm run build` işlemini kendi bilgisayarınızda yapıp `public/build` klasörünü yükleyin.
