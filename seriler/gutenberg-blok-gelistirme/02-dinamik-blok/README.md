# Eğitim Blokları: 2. bölüm, dinamik blok

## Hemen denemek için

1. `egitim-bloklari` klasörünü WordPress kurulumunuzdaki `wp-content/plugins/` içine kopyalayın.
2. Yönetim panelinde **Eklentiler** sayfasından "Eğitim Blokları"nı etkinleştirin.
3. Bir yazı açın, blok ekleyicide "Canlı Önizleme" ve "Bilgi Kutusu"nu arayın.

WordPress 6.6 veya üstü, PHP 7.4 veya üstü gerekir.

## Kodu değiştirmek için

Node.js 20 veya üstü gerekir.

```bash
cd egitim-bloklari
npm install
npm start        # src/ değiştikçe build/ klasörünü yeniden üretir
npm run build    # yayına hazır, küçültülmüş derleme
npm run lint:js
npm run lint:css
```

Düzenlediğiniz dosyalar `src/` altında; WordPress `build/` altındakileri yükler.
