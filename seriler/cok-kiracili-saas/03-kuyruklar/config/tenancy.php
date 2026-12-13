<?php

return [

    // Kiracılar bu alan adının altında açılır: acme.saas.test gibi.
    // Kendi alan adını bağlayan kiracılar ise "domains" tablosundan bulunur.
    'central_domain' => env('TENANCY_CENTRAL_DOMAIN', 'saas.test'),

];
