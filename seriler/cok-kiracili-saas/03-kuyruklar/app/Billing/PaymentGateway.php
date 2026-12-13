<?php

namespace App\Billing;

/**
 * Ödeme kuruluşuyla konuşan sınıfın sözleşmesi. Projede bunu gerçekleyen bir
 * sınıf yazarsınız (kullandığınız kuruluşun kayıtlı kartla tahsilat API'si);
 * faturalama kodunun geri kalanı hangi kuruluşla çalıştığını bilmez.
 */
interface PaymentGateway
{
    /**
     * Kayıtlı karttan tahsilat yapar.
     *
     * @param  string|null  $token  Kart formunu doldurduktan sonra kuruluşun verdiği jeton.
     * @param  int  $amount  Kuruş cinsinden, KDV dahil.
     * @param  string  $idempotencyKey  Aynı anahtarla gelen ikinci istek ikinci kez çekmemeli.
     */
    public function charge(?string $token, int $amount, string $description, string $idempotencyKey): ChargeResult;
}
