# Bölüm 3: QR menü

Restoran menüsü: müşteri masadaki QR kodu okutunca menüyü telefonunda görür,
işletme yönetim panelinden ürün ekler, fiyat değiştirir, tükenen ürünü kapatır ve masa QR kodlarını yazdırır.

## API

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # Örnek kategoriler ve ürünler
php artisan admin:create     # Yönetim paneli hesabı
php artisan serve
```

QR kodlar `.env` içindeki `FRONTEND_URL` adresine gider. Canlıda bunu menü sitesinin adresi yapın.

Testler: `php artisan test`

## React

```bash
cd web
npm install
cp .env.example .env
npm run dev
```

- Menü: http://localhost:5173/?masa=3
- Yönetim: http://localhost:5173/yonetim
