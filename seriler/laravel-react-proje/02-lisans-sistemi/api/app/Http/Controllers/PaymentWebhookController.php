<?php

namespace App\Http\Controllers;

use App\Mail\LicenseIssued;
use App\Models\Product;
use App\Services\LicenseIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Ödeme sisteminin "ödeme alındı" bildirimi.
 *
 * Bu örnekte bildirim şöyle imzalanır:
 *   X-Timestamp: 1767225600
 *   X-Signature: hex(HMAC-SHA256(gizli_anahtar, "{zaman}.{gövde}"))
 *
 * iyzico, PayTR, Stripe gibi her sağlayıcının kendi imza yöntemi vardır;
 * gerçek projede yalnızca verifySignature() fonksiyonunu ona göre değiştirirsiniz.
 */
class PaymentWebhookController extends Controller
{
    /** İmzalı isteğin kabul edileceği en uzun süre (saniye). Eski istekler tekrar oynatılamasın. */
    private const TOLERANCE = 300;

    public function __invoke(Request $request, LicenseIssuer $issuer): JsonResponse
    {
        if (! $this->verifySignature($request)) {
            return response()->json(['message' => 'İmza geçersiz.'], 401);
        }

        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
            'status' => ['required', 'string'],
            'email' => ['required', 'email'],
            'product' => ['required', 'string'],
        ]);

        // Yalnız tamamlanan ödemeler lisans üretir. Diğer durumları "aldım" diye onaylıyoruz,
        // yoksa ödeme sistemi bildirimi tekrar tekrar gönderir.
        if ($data['status'] !== 'paid') {
            return response()->json(['message' => 'Yok sayıldı.']);
        }

        $product = Product::where('slug', $data['product'])->first();
        if (! $product) {
            Log::warning('Lisans: bilinmeyen ürün', ['product' => $data['product'], 'order' => $data['order_id']]);

            return response()->json(['message' => 'Ürün bulunamadı.'], 422);
        }

        [$license, $key] = $issuer->issue($product, $data['email'], $data['order_id']);

        // Anahtar yalnız ilk üretimde elimizde; tekrar gelen bildirimde e-posta gitmez.
        if ($key !== null) {
            Mail::to($license->email)->send(new LicenseIssued($license, $key));
        }

        return response()->json(['license_id' => $license->id], $key !== null ? 201 : 200);
    }

    private function verifySignature(Request $request): bool
    {
        $secret = (string) config('services.payment.webhook_secret');
        $timestamp = (string) $request->header('X-Timestamp');
        $signature = (string) $request->header('X-Signature');

        if ($secret === '' || $signature === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        // == yerine hash_equals: karşılaştırma süresi imzayı ele vermesin.
        return hash_equals($expected, $signature);
    }
}
