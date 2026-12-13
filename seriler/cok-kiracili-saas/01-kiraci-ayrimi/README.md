# Bölüm 1: Kiracı ayrımı

Tek veritabanında çok kiracılı bir Laravel API'si. Her kiracı (ajans) kendi alt alan adında
çalışır (`acme.saas.test`) ya da kendi alan adını bağlar. Kiracılar birbirinin kullanıcılarını
ve sitelerini göremez.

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

Alt alan adlarını yerelde denemek için hosts dosyanıza şu satırı ekleyin:

```
127.0.0.1 acme.saas.test beta.saas.test
```

Örnek veri iki kiracı açar: `acme` ve `beta`. İkisinde de `yonetici@example.com` / `sifre12345`
ile giriş yapılır, ama bunlar iki ayrı hesaptır.

```bash
curl -s -X POST http://acme.saas.test:8000/api/login \
  -H 'Accept: application/json' \
  -d email=yonetici@example.com -d password=sifre12345
```

Dönen jetonla `GET /api/sites` yalnızca Acme'nin sitelerini listeler. Aynı jetonla
`beta.saas.test` adresine gelen istek 401 alır.

Yeni kiracı açmak için: `php artisan tenant:create`

## Testler

```bash
php artisan test
```

`tests/Feature/TenancyTest.php` kiracılar arası sızıntıyı dener: başka kiracının sitesini
numarasıyla açmak, güncellemek, silmek; başka kiracının jetonunu kullanmak; kiracı
belirlenmeden sorgu çalıştırmak.

## Önemli dosyalar

| Dosya | Görevi |
|-------|--------|
| `app/Http/Middleware/ResolveTenant.php` | İsteğin alan adından kiracıyı bulur |
| `app/Tenancy/CurrentTenant.php` | O anki kiracıyı tutar, her istekte sıfırlanır |
| `app/Tenancy/TenantScope.php` | Bütün sorgulara `tenant_id` koşulunu ekler; kiracı yoksa hata verir |
| `app/Tenancy/BelongsToTenant.php` | Modele kapsamı ekler ve yeni kayıtlara `tenant_id` yazar |
| `bootstrap/app.php` | Kiracı ara katmanını giriş kontrolünden önce çalıştırır |
