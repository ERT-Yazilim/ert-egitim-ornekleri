# Bölüm 2: Satın alma sonrası otomatik lisans anahtarı

Ödeme sisteminin "ödeme alındı" bildirimi gelince lisans anahtarı üretir, müşteriye e-postayla gönderir;
müşterinin yazılımı da anahtarı etkinleştirir ve düzenli aralıklarla doğrular.

## Kurulum

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # "ornek-eklenti" adında deneme ürünü ekler
```

`.env` içinde `PAYMENT_WEBHOOK_SECRET` değerine uzun, rastgele bir metin yazın.
Boş bırakılırsa hiçbir ödeme bildirimi kabul edilmez.

```bash
php artisan serve
```

E-postalar varsayılan olarak `storage/logs/laravel.log` dosyasına yazılır (`MAIL_MAILER=log`).

## Uç noktalar

| İstek | Ne yapar |
|-------|----------|
| `POST /api/webhooks/payment` | İmzalı ödeme bildirimi, lisans üretir |
| `POST /api/licenses/activate` | Anahtarı bir alan adında etkinleştirir |
| `POST /api/licenses/verify` | Etkinleştirmenin hâlâ geçerli olup olmadığını söyler |
| `POST /api/licenses/deactivate` | Alan adındaki etkinleştirmeyi kaldırır |

## Komutlar

```bash
php artisan license:issue ornek-eklenti musteri@example.com --order=HAVALE-42
php artisan license:revoke HAVALE-42
```

## Ödeme bildirimini elle denemek

```bash
BODY='{"order_id":"SIP-1","status":"paid","email":"musteri@example.com","product":"ornek-eklenti"}'
T=$(date +%s)
S=$(printf '%s' "$T.$BODY" | openssl dgst -sha256 -hmac "GIZLI_ANAHTARINIZ" | awk '{print $2}')
curl -X POST http://localhost:8000/api/webhooks/payment \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -H "X-Timestamp: $T" -H "X-Signature: $S" -d "$BODY"
```

Testler: `php artisan test`

`web/` klasöründeki sayfa anahtarı ve alan adını girip API'nin yanıtlarını görmek içindir.
