# Bölüm 2: Abonelik ve tekrarlayan ödeme

Birinci bölümdeki çok kiracılı API'ye planlar, deneme süresi, aylık tahsilat ve fatura eklendi.

## Kurulum

PHP 8.3 veya üstü ve Composer gerekir.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Hosts dosyanıza `127.0.0.1 acme.saas.test beta.saas.test` satırını ekleyin. Tohumlar üç plan
(Başlangıç, Ajans, Kurumsal) ve 14 günlük deneme süresinde iki kiracı açar. Giriş:
`yonetici@example.com` / `sifre12345`.

## Denemek

| İstek | Ne yapar |
|-------|----------|
| `GET /api/billing` | Abonelik, planlar, faturalar |
| `PUT /api/billing/card` (`token`) | Ödeme kuruluşunun verdiği kart jetonunu kaydeder |
| `POST /api/billing/plan` (`plan`) | Plan değiştirir; abonelik bitmişse hemen tahsil ederek yeniden başlatır |
| `POST /api/billing/cancel` | Dönem sonunda iptal |
| `POST /api/billing/resume` | İptalden vazgeç |

Tahsilat her gece 03:00'te `billing:run` komutuyla yapılır. Sunucuda cron'a şunu ekleyin:

```
* * * * * cd /proje/yolu && php artisan schedule:run >> /dev/null 2>&1
```

Elle çalıştırmak için: `php artisan billing:run`

## Ödeme kuruluşu

`app/Billing/FakeGateway.php` para çekmez. Jeton yoksa "Kayıtlı kart yok", `red` ile başlayan
jetonda "Kart reddedildi" der, diğer her jetonda başarılı döner. Gerçek projede
`App\Billing\PaymentGateway` arayüzünü kendi ödeme kuruluşunuzun kayıtlı kartla ödeme API'siyle
gerçekleyip `AppServiceProvider` içinde bağlayın.

`invoices` tablosu uygulamanın kendi kaydıdır. Resmi e-Fatura ya da e-Arşiv Fatura, bir özel
entegratör üzerinden kesilmelidir.

## Testler

```bash
php artisan test
```

`tests/Feature/BillingTest.php` zamanı ileri alarak deneme bitişini, 1, 3 ve 5 gün sonra
yeniden denemeyi, iptali, plan sınırlarını, aynı ayın iki kez çekilmemesini ve fatura
numaralarını dener.
