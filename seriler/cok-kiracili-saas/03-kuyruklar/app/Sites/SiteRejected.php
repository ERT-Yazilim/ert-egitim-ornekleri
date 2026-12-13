<?php

namespace App\Sites;

use RuntimeException;

/** Kalıcı hata: yeniden denemek sonucu değiştirmez (yanlış anahtar, eklenti yok, güvensiz adres). */
class SiteRejected extends RuntimeException {}
