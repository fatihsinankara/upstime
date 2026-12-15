# Deploying Ups!time

[Türkçe](deployment.tr.md)

## Requirements

- PHP 8.3 or newer with these extensions: `pdo_pgsql` (or `pdo_sqlite` / `pdo_mysql`), `openssl`, `curl`, `mbstring`, plus the usual Laravel ones (`ctype`, `fileinfo`, `json`, `tokenizer`, `xml`)
- `proc_open` must not be disabled if you use **ping** monitors, and the `ping` binary must be installed
- Composer, and Node.js 22+ with npm (for building assets)
- A database: [Supabase / Postgres](supabase.md) is recommended
- A way to run a cron job and, ideally, a long-running queue worker

## Production environment checklist

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://status.example.com
```

Also set:

- Database variables (see [supabase.md](supabase.md))
- `MAIL_*` if you use email notifications
- `LOG_LEVEL=warning` if you want quieter logs

Never commit `.env`. Run `php artisan key:generate` once, and keep `APP_KEY` safe: notification channel credentials are encrypted with it, so changing it makes them unreadable.

## First install

```bash
git clone https://github.com/fatihsinankara/upstime.git
cd upstime
composer install --no-dev --optimize-autoloader
cp .env.example .env        # then edit it
php artisan key:generate
php artisan migrate --force
php artisan upstime:admin
npm ci && npm run build
php artisan optimize
```

Point your web server's document root at the `public/` directory.

## Scheduler (required)

Ups!time runs `upstime:check` every 30 seconds through Laravel's scheduler (one cron entry per minute is enough: `schedule:run` stays alive for the minute) (`upstime:prune` cleans old check rows). Add one cron entry for the user that owns the app:

```cron
* * * * * cd /path/to/upstime && php artisan schedule:run >> /dev/null 2>&1
```

## Queue worker

Checks and notifications are queued, so they run in parallel and a slow target never delays the others. Keep a worker alive.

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

### No worker available (shared hosting)

Set `QUEUE_CONNECTION=sync`. Checks then run inside the scheduler process, one after another. Trade-offs: a slow or timing-out target delays the checks behind it, and the cron run can take a long time with many monitors. Fine for a handful of monitors; use a real worker beyond that.

## Nginx

A server block for a subdomain such as `status.example.com`:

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

Add HTTPS with Certbot: `sudo certbot --nginx -d status.example.com`. Adjust the PHP-FPM socket to your version.

## Optimising

```bash
php artisan optimize
```

This caches config, routes, events and views. Run it after every deploy and after changing `.env`.

## Updating

```bash
cd /path/to/upstime
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize
php artisan queue:restart
```

`queue:restart` makes the workers pick up the new code once their current job finishes.

## Laravel Forge and Ploi

Both work out of the box:

1. Create a site for `status.example.com` with the repository `fatihsinankara/upstime` and PHP 8.3+.
2. Fill in the `.env` from the checklist above.
3. Enable the **scheduler** (Forge: Scheduler tab, `php artisan schedule:run` every minute) and add a **queue worker** (`default` queue).
4. Use the deploy script from the *Updating* section.

## Shared hosting notes

- Make sure the document root points to `public/`. If you cannot change it, ask your host; do not expose the project root.
- **Ping may be unavailable**: many shared hosts disable `proc_open` or do not ship `ping`. HTTP, keyword, TCP, SSL and heartbeat monitors work fine without it.
- Use `QUEUE_CONNECTION=sync` if you cannot run a worker.
- Most hosts offer cron jobs in their control panel; use the scheduler entry above. If the minimum interval is 5 minutes, checks will only run that often.
- Build assets (`npm run build`) on your own machine and upload `public/build` if the host has no Node.js.
