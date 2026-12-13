<?php

namespace App\Sites;

use App\Models\Site;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * WordPress sitesindeki bağlayıcı eklentiyle konuşur. Her istek, siteyle
 * paylaşılan anahtarla imzalanır; site imzası tutmayan isteği reddeder.
 */
class SiteClient
{
    public function __construct(private HostGuard $guard) {}

    /**
     * @return array{updated: bool, old_version: string, new_version: string}
     *
     * @throws SiteRejected yeniden denemeye değmeyen hata
     * @throws SiteUnavailable bir süre sonra yeniden denenebilecek hata
     */
    public function updatePlugin(Site $site, string $plugin): array
    {
        if (! $site->connector_secret) {
            throw new SiteRejected('Bu site için bağlayıcı anahtarı yok.');
        }

        $url = rtrim($site->url, '/').'/wp-json/ornek-baglayici/v1/eklenti-guncelle';
        $ip = $this->guard->resolve($url);

        $body = json_encode(['plugin' => $plugin], JSON_THROW_ON_ERROR);
        $time = (string) time();
        $nonce = Str::random(32);

        try {
            $response = Http::withoutRedirecting()
                ->connectTimeout(10)
                ->timeout(120) // eklenti indirip açmak zaman alabilir
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [$this->pin($url, $ip)]]])
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Ornek-Zaman' => $time,
                    'X-Ornek-Tekil' => $nonce,
                    'X-Ornek-Imza' => hash_hmac('sha256', "{$time}.{$nonce}.{$body}", $site->connector_secret),
                ])
                ->withBody($body, 'application/json')
                ->post($url);
        } catch (ConnectionException $e) {
            throw new SiteUnavailable('Siteye bağlanılamadı.', previous: $e);
        }

        if ($response->successful()) {
            $data = $response->json();

            if (! is_array($data) || ! isset($data['updated'], $data['new_version'])) {
                throw new SiteRejected('Sitenin yanıtı anlaşılamadı.');
            }

            return [
                'updated' => (bool) $data['updated'],
                'old_version' => (string) ($data['old_version'] ?? ''),
                'new_version' => (string) $data['new_version'],
            ];
        }

        $message = Str::limit((string) ($response->json('message') ?? 'HTTP '.$response->status()), 180);

        // 429 ve 5xx geçicidir; 3xx ve diğer 4xx yeniden denemekle düzelmez.
        if ($response->status() === 429 || $response->serverError()) {
            throw new SiteUnavailable($message);
        }

        throw new SiteRejected($message);
    }

    /** cURL'ün DNS'i yeniden sormasını engeller: "alan:port:ip". */
    private function pin(string $url, string $ip): string
    {
        $parts = parse_url($url);
        $port = $parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80);
        $ip = str_contains($ip, ':') ? "[{$ip}]" : $ip;

        return "{$parts['host']}:{$port}:{$ip}";
    }
}
