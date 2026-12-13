# Bölüm 1: Kurulum ve sık görülen hatalar

Küçük bir görev listesi: Laravel API'si (`api/`) ve onu kullanan React sayfası (`web/`).

## API

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve          # http://localhost:8000
```

Testler: `php artisan test`

## React

```bash
cd web
npm install
cp .env.example .env
npm run dev                # http://localhost:5173
```

Bağlantıyı denemek için tarayıcıda http://localhost:5173/api/ping adresini açın.
