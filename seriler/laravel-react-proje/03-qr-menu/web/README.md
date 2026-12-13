# QR menü: React ön yüzü

`../api` klasöründeki Laravel API'sini kullanır.

- `/` müşterinin telefonunda açılan menü. QR kod `/?masa=5` gibi bir adrese gider.
- `/yonetim` yönetim paneli: kategori ve ürün ekleme, "Satışta" anahtarı, masa QR kodlarını yazdırma.

```bash
npm install
cp .env.example .env
npm run dev   # http://localhost:5173 ve http://localhost:5173/yonetim
```

Laravel'in `php artisan serve` ile http://localhost:8000 adresinde çalışıyor olması gerekir.

Canlıya alırken sunucunun bilinmeyen adresleri `index.html` dosyasına yönlendirmesi gerekir,
yoksa `/yonetim` adresi doğrudan açıldığında 404 verir.
