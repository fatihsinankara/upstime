# Configuration reference

Ups!time is configured in two places:

1. **Environment variables** in `.env` (read through `config/upstime.php`). Run `php artisan optimize` (or `config:clear`) after changing them in production.
2. **Admin settings** in the admin panel, stored in the database.

## Environment variables

### Checks

| Variable | Default | Description |
| --- | --- | --- |
| `UPSTIME_DEFAULT_INTERVAL` | `60` | Default seconds between two checks of a monitor. |
| `UPSTIME_DEFAULT_TIMEOUT` | `10` | Default timeout in seconds for one check. |
| `UPSTIME_DUE_TOLERANCE` | `10` | A monitor counts as due this many seconds early, so a check that finishes just after a scheduler tick is not pushed back a whole tick. |
| `UPSTIME_DEFAULT_RETRIES` | `2` | Consecutive failures before a monitor is marked down. |
| `UPSTIME_USER_AGENT` | `Upstime/1.0 (+https://github.com/fatihsinankara/upstime)` | User agent sent with HTTP checks. |
| `UPSTIME_DEGRADED_THRESHOLD_MS` | `0` | An up monitor slower than this (ms) is shown as degraded. `0` disables. |
| `UPSTIME_PING_BINARY` | *(empty)* | Absolute path to `ping`. Empty means `ping` from `PATH`. |
| `UPSTIME_QUEUE` | `default` | Queue name for check jobs. Your worker must listen to it (`queue:work --queue=default`). |

### Heartbeat, SSL, retention

| Variable | Default | Description |
| --- | --- | --- |
| `UPSTIME_HEARTBEAT_GRACE` | `300` | Seconds after the expected interval before a heartbeat monitor is marked down. |
| `UPSTIME_SSL_WARN_DAYS` | `14` | Warn when a certificate expires within this many days. |
| `UPSTIME_CHECK_RETENTION_DAYS` | `30` | Raw check rows older than this are removed by `upstime:prune`. Daily stats (used for the uptime bars) are kept forever. |

### Status page and incidents

| Variable | Default | Description |
| --- | --- | --- |
| `UPSTIME_HISTORY_DAYS` | `90` | Days shown in the uptime bars. |
| `UPSTIME_REFRESH_SECONDS` | `60` | Auto-refresh interval of the public page in seconds. `0` disables. |
| `UPSTIME_AUTO_INCIDENTS` | `true` | Open an incident when a monitor goes down and resolve it on recovery. |

### Notification fallbacks

These are optional targets configured purely through `.env`. Channels created in the admin panel are the recommended way.

| Variable | Description |
| --- | --- |
| `UPSTIME_NOTIFY_MAIL` | Email recipient. Uses the `MAIL_*` configuration. |
| `UPSTIME_TELEGRAM_BOT_TOKEN` | Telegram bot token from @BotFather. |
| `UPSTIME_TELEGRAM_CHAT_ID` | Telegram chat or channel id. |
| `UPSTIME_WEBHOOK_URL` | Webhook URL. Slack and Discord URLs are detected automatically. |

### Laravel variables you will likely touch

`APP_URL`, `APP_LOCALE` (default language, `tr` or `en`), `DB_*`, `MAIL_*`, `QUEUE_CONNECTION`, `SESSION_DRIVER`, `CACHE_STORE`. See the [Laravel docs](https://laravel.com/docs/configuration) and [supabase.md](supabase.md).

## Admin settings

In the admin panel under **Settings**:

| Setting | Description |
| --- | --- |
| Site name | Shown in the header and page title. |
| Site description | Short text under the title and in meta tags. |
| Logo URL | Optional logo shown instead of the wordmark. |
| Accent colour | Brand colour used for buttons and highlights. |
| Footer text | Text shown at the bottom of the status page. |
| Default language | Language used when the visitor's browser language is not available (`tr` or `en`). |
| Support URL | Link shown on the status page for contacting you. |

## Per-monitor settings

Each monitor can override the defaults above: interval, timeout and retries. Type-specific fields:

- **HTTP / keyword**: URL, expected status, keyword and whether it must be present or absent.
- **Ping / TCP**: host (and port for TCP).
- **SSL**: host and the warning window in days.
- **Heartbeat**: expected interval and grace period. The push URL is `/heartbeat/{token}`; the token is generated automatically.

## Commands

| Command | Description |
| --- | --- |
| `php artisan upstime:admin` | Create an admin user. There is no public registration. |
| `php artisan upstime:check` | Run due checks. Scheduled every 30 seconds. Options: `--sync` (run immediately instead of queueing) and `--monitor=ID` (only one monitor). |
| `php artisan upstime:prune` | Delete old raw check rows according to the retention setting. |
