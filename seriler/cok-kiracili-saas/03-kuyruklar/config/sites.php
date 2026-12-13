<?php

return [
    /*
     * Yalnızca yerel geliştirme için: http://127.0.0.1 gibi iç ağ adreslerindeki
     * test sitelerine istek atılmasına izin verir. Canlıda asla açmayın.
     */
    'allow_private_hosts' => (bool) env('SITES_ALLOW_PRIVATE_HOSTS', false),

    // Bir kiracının dakikada en fazla kaç siteye güncelleme isteği gönderebileceği.
    'updates_per_minute' => (int) env('SITES_UPDATES_PER_MINUTE', 30),
];
