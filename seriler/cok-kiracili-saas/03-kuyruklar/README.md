# Bölüm 3: Kuyruklarla toplu eklenti güncelleme

İkinci bölümdeki projeye, bir eklentiyi kiracının bütün WordPress sitelerinde kuyruk
üzerinden güncelleyen bir özellik eklendi. `ornek-baglayici/` klasörü, sitelere kurulan
WordPress eklentisidir.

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

Ayrı bir terminalde kuyruk işçisini çalıştırın:

```bash
php artisan queue:work --queue=site-updates,default
```

Hosts dosyanıza `127.0.0.1 acme.saas.test beta.saas.test` satırını ekleyin. Giriş:
`yonetici@example.com` / `sifre12345`.

## WordPress tarafı

1. `ornek-baglayici/` klasörünü sitenin `wp-content/plugins/` klasörüne kopyalayıp etkinleştirin.
2. Panelde site eklediğinizde yanıtta `connector_secret` döner (yalnızca bir kez). Bunu sitenin
   `wp-config.php` dosyasına ekleyin:

   ```php
   define( 'ORNEK_BAGLAYICI_ANAHTAR', 'panelin verdiği anahtar' );
   ```

3. Bağlayıcı yalnızca bu anahtarla imzalanmış, 5 dakikadan eski olmayan ve daha önce
   kullanılmamış istekleri kabul eder.

## Denemek

| İstek | Ne yapar |
|-------|----------|
| `POST /api/updates` (`plugin`, isteğe bağlı `site_ids`) | Güncellemeyi başlatır, 202 döner |
| `GET /api/updates/{id}` | Site site ilerleme |
| `POST /api/updates/{id}/cancel` | Başlamamış siteleri iptal eder |

Yerel bir WordPress sitesiyle (`http://127.0.0.1:8080` gibi) denemek için `.env` içinde
`SITES_ALLOW_PRIVATE_HOSTS=true` yapın. Bu ayar iç ağ adreslerine istek atılmasına izin verir;
canlıda asla açmayın.

## Testler

```bash
php artisan test
```

`tests/Feature/UpdateRunTest.php` kuyruğu gerçekten çalıştırır: imzalı isteği, geçici hatada
30 saniye ve 2 dakika bekleyip yeniden denemeyi, kalıcı hatada durmayı, iç ağ adreslerinin
engellenmesini, iptali ve kiracılar arası ayrımı dener.
