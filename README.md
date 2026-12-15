<div align="center">

# Ups!time

**"Ups!"** is the little *oops* we all say when something goes down. Add *uptime* and you get **Ups!time**: a friendly, self-hosted uptime monitor and public status page.

[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Tests](https://github.com/fatihsinankara/upstime/actions/workflows/tests.yml/badge.svg)](https://github.com/fatihsinankara/upstime/actions/workflows/tests.yml)

[Türkçe README](docs/README.tr.md) · [Live example: status.fsklabs.com](https://status.fsklabs.com)

</div>

<p align="center">
  <img src="docs/screenshots/status-light.jpg" alt="Status page (light)" width="49%">
  <img src="docs/screenshots/status-dark.jpg" alt="Status page (dark)" width="49%">
</p>
<p align="center"><img src="docs/screenshots/admin.jpg" alt="Admin panel" width="80%"></p>

## Features

- **Public status page** on the home page: monitors organised in groups, 90-day uptime bars, and an overall status banner.
- **Incidents and scheduled maintenance** (happening now or in the future), each with a timeline of updates, plus an incident history page.
- **Many check types**: HTTP(S), keyword, ping, TCP port, SSL expiry and heartbeat (push) monitors.
- **Retries before down**, so one dropped packet does not wake you up. Maintenance windows suppress alerts.
- **Automatic incidents**: opened when a monitor goes down, resolved when it recovers.
- **Notifications** via email, Telegram and webhooks (Slack and Discord are detected automatically), with a "send test" button.
- **JSON API** at `/api/status` and **SVG badges** at `/badge/{id}.svg`.
- **Auto-refreshing** status page, light and dark themes, Turkish and English (picked from the browser, with a switcher).
- **Admin panel** at `/admin`. There is no public registration; you create admins from the command line.
- Runs on **SQLite** for development and **Postgres (Supabase)** in production. MySQL should work too but is untested.

**Stack:** Laravel 13, PHP 8.3+, Blade, Tailwind CSS 4, Alpine.js, Tabler Icons, Vite.

## Quick start

Requirements: PHP 8.3+, Composer, Node.js 22+ and npm.

```bash
git clone https://github.com/fatihsinankara/upstime.git
cd upstime

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate

php artisan upstime:admin          # create your admin user

npm install && npm run build
composer run dev                   # serves the app, queue worker and scheduler
```

Open <http://localhost:8000> for the status page and <http://localhost:8000/admin> for the admin panel.

On Windows PowerShell, create the SQLite file with `New-Item database/database.sqlite`.

### Scheduler and queue

Ups!time needs two background processes in any real deployment:

1. **The scheduler.** `upstime:check` runs every 30 seconds and decides which monitors are due. Add one cron entry:

   ```cron
   * * * * * cd /path/to/upstime && php artisan schedule:run >> /dev/null 2>&1
   ```

2. **A queue worker** (`php artisan queue:work`) to run checks and send notifications in parallel. Without one, set `QUEUE_CONNECTION=sync`; checks then run one after another inside the scheduler process, which is fine for a handful of monitors.

`composer run dev` starts both for you locally. See [docs/deployment.md](docs/deployment.md) for Supervisor, systemd and Nginx examples.

## Configuration

Everything is configured through `.env` (see [config/upstime.php](config/upstime.php)). Site name, logo, accent colour, footer and default language are editable in the admin panel under Settings. The full reference lives in [docs/configuration.md](docs/configuration.md).

| Variable | Default | Description |
| --- | --- | --- |
| `UPSTIME_DEFAULT_INTERVAL` | `60` | Seconds between two checks of a monitor. |
| `UPSTIME_DEFAULT_TIMEOUT` | `10` | Timeout in seconds for a single check. |
| `UPSTIME_DUE_TOLERANCE` | `10` | Seconds early a monitor counts as due, keeping intervals on schedule. |
| `UPSTIME_DEFAULT_RETRIES` | `2` | Consecutive failures before a monitor is marked down. |
| `UPSTIME_USER_AGENT` | `Upstime/1.0 (+https://github.com/fatihsinankara/upstime)` | User agent sent with HTTP checks. |
| `UPSTIME_DEGRADED_THRESHOLD_MS` | `0` | Response time (ms) above which an up monitor shows as degraded. `0` disables. |
| `UPSTIME_PING_BINARY` | *(empty)* | Path to the `ping` binary. Empty uses `ping` from `PATH`. |
| `UPSTIME_QUEUE` | `default` | Queue name used for check jobs. |
| `UPSTIME_HEARTBEAT_GRACE` | `300` | Grace period (seconds) after the expected interval before a heartbeat monitor goes down. |
| `UPSTIME_SSL_WARN_DAYS` | `14` | Warn when a certificate expires within this many days. |
| `UPSTIME_CHECK_RETENTION_DAYS` | `30` | Raw check rows older than this are pruned. Daily stats are kept forever. |
| `UPSTIME_HISTORY_DAYS` | `90` | Days shown in the uptime bars. |
| `UPSTIME_REFRESH_SECONDS` | `60` | Auto-refresh interval of the public page. `0` disables. |
| `UPSTIME_AUTO_INCIDENTS` | `true` | Open and resolve incidents automatically. |
| `UPSTIME_NOTIFY_MAIL` | *(empty)* | Fallback email recipient. |
| `UPSTIME_TELEGRAM_BOT_TOKEN` | *(empty)* | Fallback Telegram bot token. |
| `UPSTIME_TELEGRAM_CHAT_ID` | *(empty)* | Fallback Telegram chat id. |
| `UPSTIME_WEBHOOK_URL` | *(empty)* | Fallback webhook URL. |

## Check types

| Type | What it checks |
| --- | --- |
| **HTTP(S)** | Requests a URL and expects a successful status code. |
| **Keyword** | Like HTTP, and additionally looks for a keyword in the response body (must be present, or must be absent). |
| **Ping** | ICMP echo to a host. Needs the `ping` binary on the server and PHP's `proc_open`. |
| **TCP port** | Opens a TCP connection to `host:port`. |
| **SSL expiry** | Reads the certificate and warns when it expires soon. |
| **Heartbeat / push** | Your job calls `/heartbeat/{token}` (GET or POST). If it stays silent longer than the interval plus grace period, the monitor goes down. |

Heartbeat example, at the end of a cron job:

```bash
curl -fsS https://status.example.com/heartbeat/YOUR_TOKEN > /dev/null
```

## Notifications

Add channels in the admin panel (Notification channels) and press **Test** to verify them:

- **Email** uses the standard Laravel mail configuration (`MAIL_*`).
- **Telegram** needs a bot token (from @BotFather) and a chat id.
- **Webhook** posts JSON to a URL. Slack and Discord webhook URLs are detected automatically and get their native payload format.

If you prefer configuration over clicking, the `UPSTIME_NOTIFY_MAIL`, `UPSTIME_TELEGRAM_*` and `UPSTIME_WEBHOOK_URL` variables act as fallback targets.

## API and badges

```bash
curl https://status.example.com/api/status
```

Returns the overall status and per-monitor state as JSON (rate limited to 120 requests per minute).

Embed a badge for a monitor anywhere:

```markdown
![Status](https://status.example.com/badge/1.svg)
```

## Translations

Ups!time ships with Turkish (`tr`) and English (`en`). The language is picked from the browser and visitors can switch it manually. To add a language:

1. Copy `lang/en` to `lang/<code>` (for example `lang/de`) and translate the strings.
2. Register it in `config/upstime.php`:

   ```php
   'locales' => [
       'tr' => 'Türkçe',
       'en' => 'English',
       'de' => 'Deutsch',
   ],
   ```

3. Open a pull request. We would love to have it.

## Deployment

- [Deployment guide](docs/deployment.md) ([Türkçe](docs/deployment.tr.md)): cron, queue worker, Nginx, updating.
- [Supabase (Postgres) guide](docs/supabase.md) ([Türkçe](docs/supabase.tr.md)): using Supabase as the production database.
- [Configuration reference](docs/configuration.md).

## Contributing

Bug reports, ideas and pull requests are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) first.

## License

Ups!time is open-source software released under the [MIT license](LICENSE).
