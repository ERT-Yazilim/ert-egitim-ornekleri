<?php

namespace App\Support;

/**
 * Lisans anahtarı üretir ve karşılaştırma için biçimini düzeltir.
 *
 * Örnek anahtar: 7KQ2M-9XHRT-C4WPN-3GZ8V
 */
class LicenseKey
{
    /**
     * Birbirine karışan karakterler yok: 0 ve O, 1 ve I ile L, S ve U.
     * 29 karakterlik alfabe ve 20 hane: yaklaşık 97 bitlik rastgelelik.
     */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRTVWXYZ';

    public static function generate(): string
    {
        $chars = '';
        $max = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < 20; $i++) {
            // random_int kriptografik olarak güvenli; rand() ve mt_rand() değildir.
            $chars .= self::ALPHABET[random_int(0, $max)];
        }

        return implode('-', str_split($chars, 5));
    }

    /**
     * Müşterinin yazdığı anahtarı karşılaştırılabilir hale getirir:
     * büyük harf, boşluk ve tire yok. "7kq2m 9xhrt-…" ile "7KQ2M-9XHRT-…" aynı sayılır.
     */
    public static function normalize(string $key): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($key));
    }

    /** Veritabanında aranacak özet. */
    public static function hash(string $key): string
    {
        return hash('sha256', self::normalize($key));
    }
}
