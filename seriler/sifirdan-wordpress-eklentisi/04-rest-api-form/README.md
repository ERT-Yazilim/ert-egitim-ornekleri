# Bölüm 4: REST API uç noktası ve JavaScript ile randevu formu

3. bölümün üstüne:

- `GET /wp-json/basit-randevu/v1/musait-saatler?tarih=YYYY-AA-GG`: o günün boş saatleri
- `POST /wp-json/basit-randevu/v1/randevular`: yeni randevu (çakışan saat 409 döner)
- `[basit_randevu_formu]` kısa kodu: tarih seçilince boş saatleri getiren, sayfayı yenilemeden gönderen form

Formu denemek için bir sayfaya `[basit_randevu_formu]` ekleyin.
