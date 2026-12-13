<?php

namespace Tests\Feature;

use App\Mail\LicenseIssued;
use App\Models\License;
use App\Models\Product;
use App\Services\LicenseIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LicenseApiTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-gizli-anahtar';

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.payment.webhook_secret' => self::SECRET]);
        Mail::fake();

        $this->product = Product::create([
            'name' => 'Örnek Eklenti', 'slug' => 'ornek-eklenti',
            'max_activations' => 2, 'duration_days' => 365,
        ]);
    }

    /** Ödeme sistemi gibi imzalı istek gönderir. */
    private function webhook(array $payload, ?string $secret = self::SECRET, ?int $time = null)
    {
        $body = json_encode($payload);
        $time ??= time();
        $signature = hash_hmac('sha256', $time.'.'.$body, $secret);

        return $this->call('POST', '/api/webhooks/payment', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_TIMESTAMP' => (string) $time,
            'HTTP_X_SIGNATURE' => $signature,
        ], $body);
    }

    private function paid(string $order = 'SIP-1001'): array
    {
        return ['order_id' => $order, 'status' => 'paid', 'email' => 'musteri@example.com', 'product' => 'ornek-eklenti'];
    }

    private function issueKey(string $order = 'SIP-1'): string
    {
        return app(LicenseIssuer::class)->issue($this->product, 'musteri@example.com', $order)[1];
    }

    public function test_odeme_bildirimi_lisans_uretir_ve_e_posta_gonderir(): void
    {
        $this->webhook($this->paid())->assertCreated();

        $license = License::sole();
        $this->assertSame(2, $license->max_activations);
        $this->assertTrue($license->expires_at->between(now()->addDays(364), now()->addDays(366)));
        $this->assertSame(64, strlen($license->key_hash));

        Mail::assertSent(LicenseIssued::class, function (LicenseIssued $mail) use ($license) {
            return $mail->hasTo('musteri@example.com')
                && str_ends_with(str_replace('-', '', $mail->key), $license->key_last4);
        });
    }

    public function test_ayni_bildirim_ikinci_kez_gelirse_yeni_lisans_uretilmez(): void
    {
        $this->webhook($this->paid())->assertCreated();
        $this->webhook($this->paid())->assertOk();

        $this->assertSame(1, License::count());
        Mail::assertSentCount(1);
    }

    public function test_imzasiz_ya_da_yanlis_imzali_bildirim_reddedilir(): void
    {
        $this->webhook($this->paid(), 'yanlis-anahtar')->assertUnauthorized();
        $this->postJson('/api/webhooks/payment', $this->paid())->assertUnauthorized();

        $this->assertSame(0, License::count());
    }

    public function test_eski_bildirim_tekrar_oynatilamaz(): void
    {
        $this->webhook($this->paid(), time: time() - 600)->assertUnauthorized();
    }

    public function test_gizli_anahtar_bos_ise_hicbir_bildirim_kabul_edilmez(): void
    {
        config(['services.payment.webhook_secret' => '']);

        $this->webhook($this->paid(), '')->assertUnauthorized();
    }

    public function test_odenmemis_siparis_lisans_uretmez(): void
    {
        $this->webhook([...$this->paid(), 'status' => 'failed'])->assertOk();

        $this->assertSame(0, License::count());
        Mail::assertNothingSent();
    }

    public function test_etkinlestirme_ve_sinir(): void
    {
        $key = $this->issueKey();

        $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'https://www.bir.com/'])
            ->assertOk()
            ->assertJson(['valid' => true, 'domain' => 'bir.com', 'activations' => ['used' => 1, 'max' => 2]]);

        // Aynı site tekrar etkinleştirirse yer harcamaz.
        $this->postJson('/api/licenses/activate', ['key' => strtolower($key), 'domain' => 'bir.com'])
            ->assertOk()->assertJsonPath('activations.used', 1);

        $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'iki.com'])->assertOk();

        $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'uc.com'])
            ->assertStatus(409)->assertJson(['valid' => false, 'reason' => 'limit_reached']);

        // Bir siteyi bırakınca yer açılır.
        $this->postJson('/api/licenses/deactivate', ['key' => $key, 'domain' => 'iki.com'])
            ->assertOk()->assertJson(['deactivated' => true]);
        $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'uc.com'])->assertOk();
    }

    public function test_yanlis_anahtar_ve_gecersiz_alan_adi(): void
    {
        $this->postJson('/api/licenses/activate', ['key' => 'AAAAA-BBBBB-CCCCC-DDDDD', 'domain' => 'bir.com'])
            ->assertNotFound()->assertJsonPath('reason', 'invalid_key');

        $this->postJson('/api/licenses/activate', ['key' => $this->issueKey(), 'domain' => 'localhost'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_domain');

        $this->postJson('/api/licenses/activate', [])->assertUnprocessable()->assertJsonValidationErrors(['key', 'domain']);
    }

    public function test_iptal_ve_suresi_dolan_lisans(): void
    {
        $key = $this->issueKey('SIP-IADE');
        $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'bir.com'])->assertOk();

        $this->artisan('license:revoke', ['order' => 'SIP-IADE'])->assertSuccessful();

        $this->postJson('/api/licenses/verify', ['key' => $key, 'domain' => 'bir.com'])
            ->assertForbidden()->assertJsonPath('reason', 'revoked');

        $expired = $this->issueKey('SIP-ESKI');
        License::where('order_ref', 'SIP-ESKI')->update(['expires_at' => now()->subDay()]);

        $this->postJson('/api/licenses/activate', ['key' => $expired, 'domain' => 'bir.com'])
            ->assertForbidden()->assertJsonPath('reason', 'expired');
    }

    public function test_dogrulama_etkinlestirilmemis_siteyi_ayirt_eder(): void
    {
        $key = $this->issueKey();

        $this->postJson('/api/licenses/verify', ['key' => $key, 'domain' => 'bir.com'])
            ->assertOk()->assertJson(['valid' => false, 'reason' => 'not_activated']);

        $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'bir.com']);
        $this->postJson('/api/licenses/verify', ['key' => $key, 'domain' => 'bir.com'])
            ->assertOk()->assertJson(['valid' => true]);
    }

    public function test_anahtar_veya_hash_yanitta_gorunmez(): void
    {
        $key = $this->issueKey();

        $response = $this->postJson('/api/licenses/activate', ['key' => $key, 'domain' => 'bir.com']);

        $this->assertStringNotContainsString($key, $response->getContent());
        $this->assertStringNotContainsString(License::sole()->key_hash, $response->getContent());
    }

    public function test_elle_lisans_komutu(): void
    {
        $this->artisan('license:issue', ['product' => 'ornek-eklenti', 'email' => 'hediye@example.com', '--order' => 'HEDIYE-1'])
            ->expectsOutputToContain('Lisans üretildi')
            ->assertSuccessful();

        Mail::assertSent(LicenseIssued::class);

        $this->artisan('license:issue', ['product' => 'ornek-eklenti', 'email' => 'hediye@example.com', '--order' => 'HEDIYE-1'])
            ->expectsOutputToContain('zaten lisans var')
            ->assertSuccessful();

        $this->artisan('license:issue', ['product' => 'yok', 'email' => 'a@example.com'])->assertFailed();
    }
}
