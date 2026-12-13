<?php

namespace App\Sites;

use RuntimeException;

/** Geçici hata: site yanıt vermedi ya da 5xx döndü. Bir süre sonra yeniden denenir. */
class SiteUnavailable extends RuntimeException {}
