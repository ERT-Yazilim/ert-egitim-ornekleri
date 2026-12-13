<?php

namespace App\Services;

use App\Models\License;
use App\Models\Product;
use App\Support\LicenseKey;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class LicenseIssuer
{
    /**
     * Sipariş için lisans üretir.
     *
     * Aynı sipariş için ikinci kez çağrılırsa yeni lisans üretmez; mevcut lisansı
     * döndürür ve $key boş olur. Ödeme sistemleri aynı bildirimi birkaç kez
     * gönderebildiği için bu önemli.
     *
     * @return array{0: License, 1: string|null} [lisans, düz anahtar ya da null]
     */
    public function issue(Product $product, string $email, string $orderRef): array
    {
        if ($existing = License::where('order_ref', $orderRef)->first()) {
            return [$existing, null];
        }

        try {
            return DB::transaction(function () use ($product, $email, $orderRef) {
                // Çakışma olasılığı yok denecek kadar az, ama yine de kontrol edelim.
                do {
                    $key = LicenseKey::generate();
                    $hash = LicenseKey::hash($key);
                } while (License::where('key_hash', $hash)->exists());

                $license = License::create([
                    'product_id' => $product->id,
                    'key_hash' => $hash,
                    'key_last4' => substr(LicenseKey::normalize($key), -4),
                    'email' => $email,
                    'order_ref' => $orderRef,
                    'max_activations' => $product->max_activations,
                    'expires_at' => $product->duration_days ? now()->addDays($product->duration_days) : null,
                    'status' => 'active',
                ]);

                return [$license, $key];
            });
        } catch (UniqueConstraintViolationException) {
            // İki bildirim aynı anda geldiyse ikincisi buraya düşer: ilkinin ürettiği lisansı döndür.
            return [License::where('order_ref', $orderRef)->firstOrFail(), null];
        }
    }
}
