<div align="center">

# Ups!time

**"Ups!"**, bir şey çöktüğünde hepimizin ağzından çıkan o küçük şaşkınlık nidası. Üstüne *uptime* ekleyince **Ups!time** oluyor: samimi, kendi sunucunuzda barındırabileceğiniz bir uptime izleme aracı ve herkese açık durum sayfası.

[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](../LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Tests](https://github.com/fatihsinankara/upstime/actions/workflows/tests.yml/badge.svg)](https://github.com/fatihsinankara/upstime/actions/workflows/tests.yml)

[English README](../README.md) · [Canlı örnek: status.fsklabs.com](https://status.fsklabs.com)

</div>

<p align="center">
  <img src="screenshots/status-light.jpg" alt="Durum sayfası (açık tema)" width="49%">
  <img src="screenshots/status-dark.jpg" alt="Durum sayfası (koyu tema)" width="49%">
</p>
<p align="center"><img src="screenshots/admin.jpg" alt="Yönetim paneli" width="80%"></p>

## Özellikler

- Ana sayfada **herkese açık durum sayfası**: gruplanmış servisler, 90 günlük uptime çubukları ve genel durum bandı.
- **Olaylar ve planlı bakımlar** (şu an veya ileri tarihli), zaman çizelgeleri ve olay geçmişi sayfası.
- Birçok kontrol türü: **HTTP(S)**, **anahtar kelime**, **ping**, **TCP portu**, **SSL süresi** ve **heartbeat (push)**.
- **Down demeden önce yeniden deneme**; bakım sırasında bildirimler susturulur.
- **Otomatik olaylar**: servis düşünce açılır, düzelince kapanır.
- **Bildirimler**: e-posta, Telegram ve webhook (Slack ve Discord otomatik algılanır), "test gönder" düğmesiyle.
- `/api/status` adresinde **JSON API**, `/badge/{id}.svg` adresinde **SVG rozetler**.
- Otomatik yenilenen sayfa, açık/koyu tema, Türkçe ve İngilizce (tarayıcıdan otomatik seçilir, değiştirici vardır).
- `/admin` adresinde **yönetim paneli**. Herkese açık kayıt yoktur; yöneticiler komut satırından oluşturulur.
- Geliştirmede **SQLite**, üretimde **Postgres (Supabase)**. MySQL da çalışmalı ancak test edilmedi.

**Teknolojiler:** Laravel 13, PHP 8.3+, Blade, Tailwind CSS 4, Alpine.js, Tabler Icons, Vite.

## Hızlı başlangıç

Gereksinimler: PHP 8.3+, Composer, Node.js 22+ ve npm.

```bash
git clone https://github.com/fatihsinankara/upstime.git
cd upstime

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate

php artisan upstime:admin          # yönetici kullanıcınızı oluşturun

npm install && npm run build
composer run dev                   # uygulama, kuyruk işçisi ve zamanlayıcıyı başlatır
```

Durum sayfası için <http://localhost:8000>, yönetim paneli için <http://localhost:8000/admin> adresini açın.

### Zamanlayıcı ve kuyruk

Gerçek bir kurulumda iki arka plan süreci gerekir:

1. **Zamanlayıcı.** `upstime:check` 30 saniyede bir çalışır ve zamanı gelen servisleri kontrol eder. Tek bir cron satırı yeterli:

   ```cron
   * * * * * cd /path/to/upstime && php artisan schedule:run >> /dev/null 2>&1
   ```

2. **Kuyruk işçisi** (`php artisan queue:work`): kontrolleri ve bildirimleri paralel çalıştırır. İşçi çalıştıramıyorsanız `QUEUE_CONNECTION=sync` kullanın; kontroller zamanlayıcı içinde sırayla çalışır, az sayıda servis için yeterlidir.

Ayrıntılar için [deployment.tr.md](deployment.tr.md) dosyasına bakın.

## Yapılandırma

Ayarların çoğu `.env` ile yapılır ([config/upstime.php](../config/upstime.php)). Site adı, logo, vurgu rengi, alt bilgi ve varsayılan dil yönetim panelindeki Ayarlar bölümünden değiştirilebilir. Tam liste: [configuration.md](configuration.md) (İngilizce).

| Değişken | Varsayılan | Açıklama |
| --- | --- | --- |
| `UPSTIME_DEFAULT_INTERVAL` | `60` | İki kontrol arasındaki saniye. |
| `UPSTIME_DEFAULT_TIMEOUT` | `10` | Tek bir kontrol için zaman aşımı (sn). |
| `UPSTIME_DUE_TOLERANCE` | `10` | Servisin kaç saniye erken "zamanı geldi" sayılacağı; aralıkların kaymasını önler. |
| `UPSTIME_DEFAULT_RETRIES` | `2` | Servis down işaretlenmeden önceki ardışık hata sayısı. |
| `UPSTIME_USER_AGENT` | `Upstime/1.0 (+https://github.com/fatihsinankara/upstime)` | HTTP kontrollerinde gönderilen User-Agent. |
| `UPSTIME_DEGRADED_THRESHOLD_MS` | `0` | Bu değerin (ms) üstündeki yanıt süresi "yavaş" gösterilir. `0` kapatır. |
| `UPSTIME_PING_BINARY` | *(boş)* | `ping` yolu. Boşsa `PATH` içindeki kullanılır. |
| `UPSTIME_QUEUE` | `default` | Kontrol işlerinin kuyruk adı. |
| `UPSTIME_HEARTBEAT_GRACE` | `300` | Heartbeat servisinin down olmadan önceki ek tolerans süresi (sn). |
| `UPSTIME_SSL_WARN_DAYS` | `14` | Sertifika bu kadar gün içinde bitecekse uyarır. |
| `UPSTIME_CHECK_RETENTION_DAYS` | `30` | Ham kontrol kayıtları bu günden sonra silinir. Günlük istatistikler saklanır. |
| `UPSTIME_HISTORY_DAYS` | `90` | Uptime çubuklarındaki gün sayısı. |
| `UPSTIME_REFRESH_SECONDS` | `60` | Herkese açık sayfanın yenileme aralığı. `0` kapatır. |
| `UPSTIME_AUTO_INCIDENTS` | `true` | Olayları otomatik aç ve kapat. |
| `UPSTIME_NOTIFY_MAIL` | *(boş)* | Yedek e-posta alıcısı. |
| `UPSTIME_TELEGRAM_BOT_TOKEN` | *(boş)* | Yedek Telegram bot token'ı. |
| `UPSTIME_TELEGRAM_CHAT_ID` | *(boş)* | Yedek Telegram sohbet kimliği. |
| `UPSTIME_WEBHOOK_URL` | *(boş)* | Yedek webhook adresi. |

## Kontrol türleri

| Tür | Ne kontrol eder |
| --- | --- |
| **HTTP(S)** | Adresi çağırır, başarılı durum kodu bekler. |
| **Anahtar kelime** | HTTP gibi, ayrıca yanıt içinde bir kelimeyi arar (olmalı veya olmamalı). |
| **Ping** | Sunucuya ICMP isteği. Sunucuda `ping` programı ve PHP `proc_open` gerekir. |
| **TCP portu** | `host:port` için TCP bağlantısı açar. |
| **SSL süresi** | Sertifikayı okur, bitiş yaklaşırsa uyarır. |
| **Heartbeat / push** | İşiniz `/heartbeat/{token}` adresini çağırır (GET veya POST). Aralık ve tolerans süresi boyunca sessiz kalırsa servis down olur. |

```bash
curl -fsS https://status.example.com/heartbeat/TOKENINIZ > /dev/null
```

## Bildirimler

Yönetim panelinden kanal ekleyip **Test** düğmesiyle deneyin:

- **E-posta**: Laravel'in `MAIL_*` ayarlarını kullanır.
- **Telegram**: bot token'ı (@BotFather) ve sohbet kimliği gerekir.
- **Webhook**: adrese JSON gönderir. Slack ve Discord adresleri otomatik algılanır.

`UPSTIME_NOTIFY_MAIL`, `UPSTIME_TELEGRAM_*` ve `UPSTIME_WEBHOOK_URL` değişkenleri yedek hedef olarak çalışır.

## API ve rozetler

```bash
curl https://status.example.com/api/status
```

```markdown
![Durum](https://status.example.com/badge/1.svg)
```

## Çeviriler

Ups!time Türkçe (`tr`) ve İngilizce (`en`) ile gelir. Yeni dil eklemek için `lang/en` klasörünü `lang/<kod>` olarak kopyalayıp çevirin ve `config/upstime.php` içindeki `locales` dizisine ekleyin.

## Kurulum rehberleri

- [Yayına alma](deployment.tr.md)
- [Supabase (Postgres)](supabase.tr.md)

## Katkı

Katkılarınızı bekleriz. Önce [CONTRIBUTING.md](../CONTRIBUTING.md) dosyasına göz atın.

## Lisans

[MIT](../LICENSE)
