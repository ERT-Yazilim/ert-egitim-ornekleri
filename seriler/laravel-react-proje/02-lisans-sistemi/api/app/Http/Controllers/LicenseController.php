<?php

namespace App\Http\Controllers;

use App\Models\Activation;
use App\Models\License;
use App\Support\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Müşterinin yazılımının çağırdığı uç noktalar.
 * Hepsi POST: anahtar adres satırında, sunucu günlüklerinde görünmesin.
 */
class LicenseController extends Controller
{
    /** POST /api/licenses/activate */
    public function activate(Request $request): JsonResponse
    {
        [$license, $domain, $error] = $this->resolve($request);
        if ($error) {
            return $error;
        }

        return DB::transaction(function () use ($license, $domain) {
            // Aynı lisansa aynı anda iki etkinleştirme gelirse sayı aşılmasın diye satırı kilitle.
            $license = License::whereKey($license->id)->lockForUpdate()->first();

            $activation = $license->activations()->where('domain', $domain)->first();

            if (! $activation) {
                if ($license->activations()->count() >= $license->max_activations) {
                    return $this->fail('limit_reached', 'Bu lisansın etkinleştirme sınırı doldu. Önce başka bir alan adındaki etkinleştirmeyi kaldırın.', 409);
                }

                $activation = $license->activations()->create(['domain' => $domain]);
            }

            $activation->update(['last_seen_at' => now()]);

            return response()->json($this->status($license, $domain));
        });
    }

    /** POST /api/licenses/verify: yazılım bunu düzenli aralıklarla çağırır. */
    public function verify(Request $request): JsonResponse
    {
        [$license, $domain, $error] = $this->resolve($request);
        if ($error) {
            return $error;
        }

        $activation = $license->activations()->where('domain', $domain)->first();
        if (! $activation) {
            return $this->fail('not_activated', 'Bu alan adında etkinleştirilmemiş.', 200);
        }

        $activation->update(['last_seen_at' => now()]);

        return response()->json($this->status($license, $domain));
    }

    /** POST /api/licenses/deactivate: siteyi taşırken eski alan adını boşaltmak için. */
    public function deactivate(Request $request): JsonResponse
    {
        [$license, $domain, $error] = $this->resolve($request, allowInactive: true);
        if ($error) {
            return $error;
        }

        $deleted = $license->activations()->where('domain', $domain)->delete();

        return response()->json([
            'deactivated' => $deleted > 0,
            'activations' => ['used' => $license->activations()->count(), 'max' => $license->max_activations],
        ]);
    }

    /**
     * Ortak adımlar: girdiyi doğrula, lisansı bul, durumunu kontrol et.
     *
     * @return array{0: ?License, 1: ?string, 2: ?JsonResponse}
     */
    private function resolve(Request $request, bool $allowInactive = false): array
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:64'],
            'domain' => ['required', 'string', 'max:255'],
        ]);

        $domain = Domain::normalize($data['domain']);
        if (! $domain) {
            return [null, null, $this->fail('invalid_domain', 'Alan adı geçersiz.', 422)];
        }

        $license = License::findByKey($data['key']);
        if (! $license) {
            // Anahtarın var olup olmadığı dışında hiçbir bilgi vermiyoruz.
            return [null, null, $this->fail('invalid_key', 'Lisans anahtarı geçersiz.', 404)];
        }

        if (! $allowInactive && ($problem = $license->problem())) {
            $message = $problem === 'expired' ? 'Lisans süresi doldu.' : 'Lisans iptal edildi.';

            return [null, null, $this->fail($problem, $message, 403)];
        }

        return [$license, $domain, null];
    }

    private function status(License $license, string $domain): array
    {
        return [
            'valid' => true,
            'domain' => $domain,
            'product' => $license->product->slug,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'activations' => ['used' => $license->activations()->count(), 'max' => $license->max_activations],
        ];
    }

    private function fail(string $reason, string $message, int $status): JsonResponse
    {
        return response()->json(['valid' => false, 'reason' => $reason, 'message' => $message], $status);
    }
}
