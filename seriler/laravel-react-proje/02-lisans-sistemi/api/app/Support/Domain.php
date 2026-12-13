<?php

namespace App\Support;

/**
 * Müşterinin gönderdiği adresten karşılaştırılabilir bir alan adı çıkarır.
 *
 * "https://WWW.Ornek.com:443/magaza/" → "ornek.com"
 */
class Domain
{
    public static function normalize(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        // Şema yoksa parse_url alan adını "path" sanar; başına ekleyelim.
        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $input)) {
            $input = 'http://'.$input;
        }

        $host = parse_url($input, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = rtrim(mb_strtolower($host), '.');

        // Türkçe karakterli alan adları (örnek: çiçek.com) xn-- biçimine çevrilir.
        if (function_exists('idn_to_ascii')) {
            $ascii = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if ($ascii === false) {
                return null;
            }
            $host = $ascii;
        }

        // www. ile ve www.'suz adres aynı site sayılsın.
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        // En az bir nokta, yalnız izinli karakterler.
        if (! preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $host)) {
            return null;
        }

        return $host;
    }
}
