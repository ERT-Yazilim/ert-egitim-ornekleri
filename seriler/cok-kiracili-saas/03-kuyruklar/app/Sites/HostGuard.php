<?php

namespace App\Sites;

/**
 * Kullanıcının girdiği site adresine istek atmadan önce, adresin iç ağdaki bir
 * makineye (127.0.0.1, 10.x, bulut sağlayıcının 169.254.169.254 adresi...)
 * çıkmadığını kontrol eder. Buna SSRF koruması denir.
 */
class HostGuard
{
    public function __construct(private bool $allowPrivate = false) {}

    /**
     * Adresin IP'sini çözer ve güvenliyse döndürür. İstek bu IP'ye sabitlenmeli;
     * yoksa DNS kontrol ile istek arasında değişebilir (DNS rebinding).
     */
    public function resolve(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = trim($parts['host'] ?? '', '[]');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new SiteRejected('Site adresi geçersiz.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->lookup($host);

        if ($ips === []) {
            throw new SiteUnavailable("{$host} adresi çözülemedi.");
        }

        foreach ($ips as $ip) {
            if (! $this->allowPrivate && ! self::isPublic($ip)) {
                throw new SiteRejected('Site adresi iç ağdaki bir makineyi gösteriyor.');
            }
        }

        return $ips[0];
    }

    public static function isPublic(string $ip): bool
    {
        // GLOBAL_RANGE (PHP 8.2+): özel, ayrılmış, yerel, CGNAT ve belgeleme
        // aralıklarının hepsini dışarıda bırakır.
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    /** @return list<string> */
    protected function lookup(string $host): array
    {
        $ips = gethostbynamel($host) ?: [];

        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            $ips[] = $record['ipv6'];
        }

        return $ips;
    }
}
