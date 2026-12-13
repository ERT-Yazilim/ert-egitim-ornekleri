# Çok Kiracılı SaaS Mimarisi

Ajansların birden çok WordPress sitesini yönettiği örnek bir panelin API'si. Her bölüm
kendi başına çalışan bir Laravel 13 projesidir (PHP 8.3 veya üstü) ve bir önceki bölümün
kodunu da içerir.

| Bölüm | Konu |
|-------|------|
| `01-kiraci-ayrimi` | Tek veritabanında kiracı ayrımı, alan adından kiracı bulma, global kapsam, sızıntı testleri |
| `02-abonelik` | Planlar, deneme süresi, gece tahsilatı, yeniden deneme, fatura numaraları |
| `03-kuyruklar` | Kuyrukla toplu eklenti güncelleme, imzalı istekler, SSRF koruması, WordPress bağlayıcı eklentisi |
