<?php

namespace App\Billing;

/**
 * Geliştirme ve test için sahte ödeme kuruluşu. Para çekmez.
 *  - jeton yoksa: "Kayıtlı kart yok"
 *  - jeton "red" ile başlıyorsa: "Kart reddedildi"
 *  - diğer her durumda başarılı
 */
class FakeGateway implements PaymentGateway
{
    /** @var array<string, string> Aynı anahtar için aynı sonucu döndürmek üzere. */
    private array $seen = [];

    public function charge(?string $token, int $amount, string $description, string $idempotencyKey): ChargeResult
    {
        if ($token === null || $token === '') {
            return ChargeResult::failure('Kayıtlı kart yok.');
        }

        if (str_starts_with($token, 'red')) {
            return ChargeResult::failure('Kart reddedildi.');
        }

        return ChargeResult::success($this->seen[$idempotencyKey] ??= 'sahte_'.substr(sha1($idempotencyKey), 0, 12));
    }
}
