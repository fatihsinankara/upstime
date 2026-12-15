# Ups!time ile Supabase (Postgres) kullanımı

Supabase, yedekleme dahil yönetilen bir Postgres veritabanı sunar ve Ups!time için rahat bir üretim veritabanıdır. Ups!time yalnızca **Postgres bağlantısını** kullanır; Supabase Auth, Storage veya REST API kullanmaz, bu yüzden Supabase API anahtarlarına ihtiyacınız yoktur.

[English](supabase.md)

## 1. Proje oluşturun

1. <https://supabase.com> adresinde giriş yapıp yeni bir proje oluşturun.
2. **Web sunucunuza yakın bir bölge** seçin. Her kontrol veritabanına yazdığı için gecikme önemlidir.
3. Belirlediğiniz veritabanı parolasını kaydedin. Harf ve rakam tercih edin; özel karakter varsa URL kodlaması gerekir (aşağıya bakın).

## 2. Bağlantı adresini alın

1. Projenizi açın: **Project Settings → Database → Connect** (veya üstteki **Connect** düğmesi).
2. **Session pooler** seçeneğini seçin. Port **5432**'dir ve IPv4 uyumludur.
3. URI'yi kopyalayın:

```
postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:5432/postgres
```

> Neden doğrudan bağlantı değil? Ücretsiz planlarda doğrudan bağlantı (`db.<ref>.supabase.co`) **yalnızca IPv6**'dır ve birçok sunucu ona ulaşamaz. Session pooler her yerde çalışır.

## 3. `.env` dosyasını düzenleyin

```dotenv
DB_CONNECTION=pgsql
DB_URL="postgresql://postgres.<project-ref>:<password>@aws-0-<region>.pooler.supabase.com:5432/postgres"
DB_SSLMODE=require

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Parolada özel karakter varsa `DB_URL` içinde URL kodlaması yapın: `@` → `%40`, `:` → `%3A`, `/` → `%2F`, `#` → `%23`, `?` → `%3F`, `%` → `%25`.

Ayrı değişkenleri tercih ederseniz `DB_URL` yerine şunları kullanın:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=aws-0-<region>.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=parolaniz
DB_SSLMODE=require
```

Kullanıcı adına dikkat: pooler üzerinden `postgres.<project-ref>` olmalıdır, yalnızca `postgres` değil.

## 4. Migrasyonları çalıştırın

```bash
php artisan migrate --force
php artisan upstime:admin
```

Oturum, önbellek ve kuyruk için `database` sürücüsü sorunsuz çalışır ve kurulumu basit tutar.

## Transaction pooler (6543 portu)

Transaction pooler, PDO'nun varsayılan olarak kullandığı sunucu tarafı prepared statement'ları desteklemez. **Session pooler (5432) kullanmanızı öneririz.** Yine de 6543'te ısrar ederseniz `config/database.php` içinde emülasyonu açın:

```php
'pgsql' => [
    // ...
    'options' => [
        PDO::ATTR_EMULATE_PREPARES => true,
    ],
],
```

Kuyruk işçisi gibi uzun süre çalışan süreçler transaction pooler arkasında yine sorun çıkarabilir.

## Güvenlik: `public` şemasını koruyun

Laravel tablolarını `public` şemasında oluşturur ve Supabase bu şemayı varsayılan olarak Data API (PostgREST) ile dışarı açar. Herkese açık anon anahtarına sahip biri tablolarınızı okumaya çalışabilir. Ups!time Data API kullanmadığı için **şunlardan birini** yapın:

- **Data API'yi kapatın**: Project Settings → Data API (veya API) bölümünden kapatın ya da `public` şemasını açık şemalardan çıkarın. En basit yol budur.
- **Tüm tablolarda Row Level Security (RLS) açın.** RLS açık ve politika yoksa Data API hiçbir şey okuyamaz. Laravel `postgres` rolüyle bağlandığı ve bu rol RLS'yi atladığı için çalışmaya devam eder.

Migrasyondan sonra Supabase **SQL Editor** içinde çalıştırın (yeni tablo ekleyen migrasyonlardan sonra tekrarlayın):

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

Politika eklemeniz gerekmez. Supabase panelindeki "RLS kapalı" uyarısı da bununla kaybolur.

## Yedekleme

Yedekler Supabase panelinden yönetilir (Database → Backups). Ücretli planlarda günlük yedek dahildir; ücretsiz planda aynı bağlantı adresiyle `pg_dump` kullanarak elle yedek alabilirsiniz.

## Sorun giderme

| Sorun | Olası neden ve çözüm |
| --- | --- |
| `could not translate host name` / `Network is unreachable` | Doğrudan bağlantıyı (yalnızca IPv6) kullanıyorsunuz. **Session pooler** adresine geçin (`aws-0-<region>.pooler.supabase.com`). |
| `SSL connection is required` / `no pg_hba.conf entry` | `DB_SSLMODE=require` ayarlayın. |
| `password authentication failed` | Parola yanlış ya da kullanıcı adında proje kimliği eksik (`postgres.<project-ref>`). `DB_URL` içindeki özel karakterlerin URL kodlu olduğunu kontrol edin. |
| `Tenant or user not found` | Pooler adresindeki bölge ya da proje kimliği yanlış. Connect penceresinden yeniden kopyalayın. |
| `too many connections` / `max clients reached` | Planınızın pooler sınırına göre çok fazla PHP veya kuyruk işçisi var. İşçi sayısını azaltın. |
| `prepared statement ... does not exist` | Transaction pooler (6543) kullanıyorsunuz. 5432'ye geçin veya yukarıdaki gibi emülasyonu açın. |
| Yavaş sayfalar | Veritabanı bölgesi sunucudan uzak. Proje ile sunucuyu aynı bölgeye taşıyın. |
