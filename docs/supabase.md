# Using Supabase (Postgres) with Ups!time

Supabase gives you a managed Postgres database with backups, which makes it a comfortable production database for Ups!time. Ups!time only needs the **Postgres connection**. It does not use Supabase Auth, Storage or the REST API, so you do not need any Supabase API keys.

[Türkçe](supabase.tr.md)

## 1. Create a project

1. Sign in at <https://supabase.com> and create a new project.
2. Pick a **region close to your web server**. Every check writes to the database, so latency matters.
3. Save the database password you choose. Prefer letters and digits; if it contains special characters you must URL-encode them (see below).

## 2. Get the connection string

1. Open your project, then **Project Settings → Database → Connect** (or the **Connect** button at the top).
2. Choose **Session pooler**. It uses port **5432** and is IPv4 compatible.
3. Copy the URI. It looks like this:

```
postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:5432/postgres
```

> Why not the direct connection? On free plans the direct connection (`db.<ref>.supabase.co`) is **IPv6 only**, and many servers and hosts cannot reach it. The session pooler works everywhere.

## 3. Configure `.env`

```dotenv
DB_CONNECTION=pgsql
DB_URL="postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:5432/postgres"
DB_SSLMODE=require

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

If your password contains special characters, URL-encode them in `DB_URL`: `@` becomes `%40`, `:` becomes `%3A`, `/` becomes `%2F`, `#` becomes `%23`, `?` becomes `%3F`, `%` becomes `%25`.

Prefer separate variables? Leave `DB_URL` out and use:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=aws-0-<region>.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=your-password
DB_SSLMODE=require
```

Note the username: through the pooler it is `postgres.<project-ref>`, not just `postgres`.

## 4. Migrate

```bash
php artisan migrate --force
php artisan upstime:admin
```

Using the database driver for sessions, cache and queue works fine and keeps the setup simple. The tables for them are created by the same migrations.

## Transaction pooler (port 6543)

The transaction pooler does not support server-side prepared statements, which PDO uses by default. **We recommend the session pooler** (5432) and nothing more. If you insist on port 6543, enable emulated prepares in `config/database.php`:

```php
'pgsql' => [
    // ...
    'options' => [
        PDO::ATTR_EMULATE_PREPARES => true,
    ],
],
```

Long-running processes such as the queue worker may still misbehave behind a transaction pooler, which is another reason to avoid it.

## Security: lock down the `public` schema

Laravel creates its tables in the `public` schema, and Supabase exposes that schema through its Data API (PostgREST) by default. Anyone with your project's public anon key could then try to read your tables. Because Ups!time never uses the Data API, do **one** of the following:

- **Disable the Data API**: Project Settings → Data API (or API) and turn it off, or remove `public` from the exposed schemas. This is the simplest option.
- **Enable Row Level Security (RLS)** on every table. With RLS on and no policies, the Data API can read nothing. Laravel keeps working because it connects as the `postgres` role, which bypasses RLS.

Run this in the Supabase **SQL Editor** after migrating (re-run it after future migrations that add tables):

```sql
alter table public.users enable row level security;
alter table public.password_reset_tokens enable row level security;
alter table public.sessions enable row level security;
alter table public.cache enable row level security;
alter table public.cache_locks enable row level security;
alter table public.jobs enable row level security;
alter table public.job_batches enable row level security;
alter table public.failed_jobs enable row level security;
alter table public.migrations enable row level security;
alter table public.groups enable row level security;
alter table public.monitors enable row level security;
alter table public.checks enable row level security;
alter table public.daily_stats enable row level security;
alter table public.incidents enable row level security;
alter table public.incident_updates enable row level security;
alter table public.incident_monitor enable row level security;
alter table public.maintenances enable row level security;
alter table public.maintenance_monitor enable row level security;
alter table public.notification_channels enable row level security;
alter table public.settings enable row level security;
```

No policies are needed. Supabase's dashboard also shows a warning for tables without RLS; this clears it.

## Backups

Backups are handled in the Supabase dashboard (Database → Backups). Daily backups are included on paid plans; on the free plan you can export manually with `pg_dump` using the same connection string.

## Troubleshooting

| Problem | Likely cause and fix |
| --- | --- |
| `could not translate host name` / `Network is unreachable` | You are using the direct connection (IPv6 only). Switch to the **Session pooler** host (`aws-0-<region>.pooler.supabase.com`). |
| `SSL connection is required` / `no pg_hba.conf entry` | Set `DB_SSLMODE=require`. |
| `password authentication failed` | Wrong password, or the username is missing the project ref (`postgres.<project-ref>`). Check that special characters in the password are URL-encoded in `DB_URL`. |
| `Tenant or user not found` | The region or project ref in the pooler host/username is wrong. Copy it again from the Connect dialog. |
| `too many connections` / `max clients reached` | Too many PHP workers or queue workers for your plan's pooler limit. Lower the number of workers, or run `php artisan queue:work` with fewer processes. |
| `prepared statement ... does not exist` | You are on the transaction pooler (6543). Use 5432, or enable emulated prepares as shown above. |
| Slow pages | The database region is far from your server. Move the project or the server so they are in the same region. |
