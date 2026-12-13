<?php

namespace Tests\Unit;

use App\Support\LicenseKey;
use PHPUnit\Framework\TestCase;

class LicenseKeyTest extends TestCase
{
    public function test_anahtar_bicimi_dogru(): void
    {
        $key = LicenseKey::generate();

        $this->assertMatchesRegularExpression('/^[2-9A-Z]{5}(-[2-9A-Z]{5}){3}$/', $key);
        // Karıştırılan karakterler hiç kullanılmıyor.
        $this->assertDoesNotMatchRegularExpression('/[01ILOSU]/', str_replace('-', '', $key));
    }

    public function test_her_seferinde_farkli_anahtar(): void
    {
        $keys = array_map(fn () => LicenseKey::generate(), range(1, 500));

        $this->assertCount(500, array_unique($keys));
    }

    public function test_musterinin_yazimi_ayni_hash_i_verir(): void
    {
        $key = 'ABCDE-FGHJK-MNPQR-TVWXY';

        $this->assertSame(LicenseKey::hash($key), LicenseKey::hash(' abcde fghjk-mnpqr–tvwxy '));
        $this->assertNotSame(LicenseKey::hash($key), LicenseKey::hash('ABCDE-FGHJK-MNPQR-TVWX2'));
    }
}
