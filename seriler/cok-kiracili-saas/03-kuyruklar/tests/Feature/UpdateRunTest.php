<?php

namespace Tests\Feature;

use App\Billing\BillingService;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\UpdateRun;
use App\Models\UpdateRunItem;
use App\Models\User;
use App\Sites\HostGuard;
use App\Tenancy\CurrentTenant;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UpdateRunTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $acme;

    private Tenant $beta;

    private ?string $token = null;

    protected function setUp(): void
    {
        parent::setUp();

        // İşler gerçekten kuyruğa girsin; testte işçiyi elle çalıştırıyoruz.
        config(['queue.default' => 'database']);

        $this->seed(PlanSeeder::class);
        $plan = Plan::where('slug', 'kurumsal')->first();

        // Testteki siteler örnek alan adları kullanır; DNS'e gitmeden herkese açık bir IP döndür.
        $this->app->bind(HostGuard::class, fn () => new class extends HostGuard
        {
            protected function lookup(string $host): array
            {
                return ['93.184.215.14'];
            }
        });

        $this->acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $this->beta = Tenant::create(['name' => 'Beta', 'slug' => 'beta']);
        app(BillingService::class)->startTrial($this->acme, $plan);
        app(BillingService::class)->startTrial($this->beta, $plan);

        $this->as($this->acme, function () {
            User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'acme-sifresi']);
            Site::create(['name' => 'Bir', 'url' => 'https://bir.example']);
            Site::create(['name' => 'İki', 'url' => 'https://iki.example']);
        });
        $this->as($this->beta, fn () => Site::create(['name' => 'Beta', 'url' => 'https://beta.example']));
    }

    private function as(Tenant $tenant, callable $callback): mixed
    {
        return app(CurrentTenant::class)->run($tenant, $callback);
    }

    private function api(string $method, string $uri, array $data = []): TestResponse
    {
        if ($this->token === null) {
            $this->token = $this->postJson('http://acme.saas.test/api/login', [
                'email' => 'a@example.com', 'password' => 'acme-sifresi',
            ])->json('token');
            $this->resetApp();
        }

        $response = $this->withToken($this->token)->json($method, 'http://acme.saas.test/api'.$uri, $data);
        $this->resetApp();

        return $response;
    }

    private function resetApp(): void
    {
        $this->app->forgetScopedInstances();
        $this->app['auth']->forgetGuards();
    }

    /** Kuyruktaki, zamanı gelmiş bütün işleri çalıştırır. */
    private function work(): void
    {
        $this->artisan('queue:work', ['--queue' => 'site-updates', '--stop-when-empty' => true, '--sleep' => 0])->assertSuccessful();
        $this->resetApp();
    }

    private function items(): array
    {
        return $this->as($this->acme, fn () => UpdateRunItem::orderBy('id')->get()->keyBy(fn ($i) => $i->site->name)->all());
    }

    public function test_guncelleme_kiracinin_butun_sitelerinde_calisir(): void
    {
        Http::fake([
            'bir.example/*' => Http::response(['updated' => true, 'old_version' => '1.0.0', 'new_version' => '1.1.0']),
            'iki.example/*' => Http::response(['updated' => false, 'old_version' => '1.1.0', 'new_version' => '1.1.0']),
        ]);

        $id = $this->api('POST', '/updates', ['plugin' => 'akismet'])
            ->assertStatus(202)->assertJsonPath('total', 2)->assertJsonPath('counts.pending', 2)->json('id');

        $this->work();

        $this->api('GET', "/updates/{$id}")->assertOk()
            ->assertJsonPath('status', 'finished')
            ->assertJsonPath('counts.done', 2)
            ->assertJsonPath('items.0.new_version', '1.1.0')
            ->assertJsonPath('items.0.updated', true)
            ->assertJsonPath('items.1.updated', false);

        // Beta'nın sitesine istek gitmedi.
        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'beta.example'));
    }

    public function test_istek_sitenin_anahtariyla_imzalanir(): void
    {
        Http::fake(['*' => Http::response(['updated' => false, 'old_version' => '1', 'new_version' => '1'])]);
        $secret = $this->as($this->acme, fn () => Site::where('name', 'Bir')->first()->connector_secret);

        $this->api('POST', '/updates', ['plugin' => 'akismet']);
        $this->work();

        Http::assertSent(function (Request $r) use ($secret) {
            if (! str_starts_with($r->url(), 'https://bir.example/wp-json/ornek-baglayici/v1/eklenti-guncelle')) {
                return false;
            }

            $signed = $r->header('X-Ornek-Zaman')[0].'.'.$r->header('X-Ornek-Tekil')[0].'.'.$r->body();

            return hash_equals(hash_hmac('sha256', $signed, $secret), $r->header('X-Ornek-Imza')[0])
                && $r['plugin'] === 'akismet';
        });
    }

    public function test_gecici_hata_bekleyip_yeniden_denenir(): void
    {
        Http::fake([
            'bir.example/*' => Http::sequence()
                ->push(['message' => 'Bakımda'], 503)
                ->push(['updated' => true, 'old_version' => '1.0', 'new_version' => '1.1']),
            'iki.example/*' => Http::response(['updated' => false, 'old_version' => '1', 'new_version' => '1']),
        ]);

        $this->api('POST', '/updates', ['plugin' => 'akismet']);
        $this->work();

        $this->assertSame('retrying', $this->items()['Bir']->status);
        $this->assertSame('Bakımda', $this->items()['Bir']->error);

        // 30 saniyelik bekleme dolmadan iş yeniden alınmaz.
        $this->travel(20)->seconds();
        $this->work();
        $this->assertSame('retrying', $this->items()['Bir']->status);

        $this->travel(15)->seconds();
        $this->work();
        $this->assertSame('done', $this->items()['Bir']->status);
        $this->assertSame(2, $this->items()['Bir']->attempts);
        $this->assertSame('finished', $this->as($this->acme, fn () => UpdateRun::first()->status));
    }

    public function test_baglanti_hatasi_uc_kez_tekrarlarsa_site_basarisiz_olur(): void
    {
        Http::fake([
            'bir.example/*' => fn () => throw new ConnectionException('zaman aşımı'),
            'iki.example/*' => Http::response(['updated' => false, 'old_version' => '1', 'new_version' => '1']),
        ]);

        $this->api('POST', '/updates', ['plugin' => 'akismet']);
        $this->work();
        $this->travel(31)->seconds();
        $this->work();
        $this->travel(121)->seconds();
        $this->work();

        $bir = $this->items()['Bir'];
        $this->assertSame('failed', $bir->status);
        $this->assertSame(3, $bir->attempts);
        $this->assertSame('done', $this->items()['İki']->status);
        $this->assertSame('finished', $this->as($this->acme, fn () => UpdateRun::first()->status));
    }

    public function test_kalici_hata_yeniden_denenmez(): void
    {
        Http::fake([
            'bir.example/*' => Http::response(['message' => 'İstek doğrulanamadı.'], 401),
            'iki.example/*' => Http::response(['updated' => false, 'old_version' => '1', 'new_version' => '1']),
        ]);

        $this->api('POST', '/updates', ['plugin' => 'akismet']);
        $this->work();
        $this->travel(5)->minutes();
        $this->work();

        $bir = $this->items()['Bir'];
        $this->assertSame('failed', $bir->status);
        $this->assertSame(1, $bir->attempts);
        $this->assertSame('İstek doğrulanamadı.', $bir->error);
        Http::assertSentCount(2);
    }

    public function test_ic_aga_cikan_adrese_istek_gitmez(): void
    {
        $this->app->bind(HostGuard::class, fn () => new HostGuard);
        Http::fake();
        $this->as($this->acme, fn () => Site::where('name', 'Bir')->update(['url' => 'http://169.254.169.254']));

        $this->api('POST', '/updates', ['plugin' => 'akismet', 'site_ids' => [$this->siteId('Bir')]]);
        $this->work();

        $this->assertSame('failed', $this->items()['Bir']->status);
        $this->assertSame('Site adresi iç ağdaki bir makineyi gösteriyor.', $this->items()['Bir']->error);
        Http::assertNothingSent();
    }

    public function test_iptal_edilince_baslamamis_siteler_atlanir(): void
    {
        Http::fake();

        $id = $this->api('POST', '/updates', ['plugin' => 'akismet'])->json('id');
        $this->api('POST', "/updates/{$id}/cancel")->assertOk()->assertJsonPath('counts.canceled', 2);
        $this->work();

        Http::assertNothingSent();
        $this->api('GET', "/updates/{$id}")->assertJsonPath('status', 'canceled');
    }

    public function test_baska_kiracinin_sitesi_secilemez_ve_islemi_gorulemez(): void
    {
        $betaSite = $this->as($this->beta, fn () => Site::first());

        $this->api('POST', '/updates', ['plugin' => 'akismet', 'site_ids' => [$betaSite->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('site_ids.0');

        $betaRun = $this->as($this->beta, fn () => UpdateRun::create(['plugin' => 'akismet']));
        $this->api('GET', "/updates/{$betaRun->id}")->assertNotFound();
        $this->api('POST', "/updates/{$betaRun->id}/cancel")->assertNotFound();
    }

    public function test_eklenti_adi_dogrulanir(): void
    {
        $this->api('POST', '/updates', ['plugin' => '../../wp-config'])->assertUnprocessable();
    }

    public function test_host_guard_ic_ag_adreslerini_reddeder(): void
    {
        foreach (['127.0.0.1', '10.0.0.5', '172.16.3.4', '192.168.1.10', '169.254.169.254', '100.64.0.1', '0.0.0.0', '::1', 'fd00::1', 'fe80::1'] as $ip) {
            $this->assertFalse(HostGuard::isPublic($ip), $ip);
        }

        foreach (['93.184.215.14', '1.1.1.1', '2606:4700:4700::1111'] as $ip) {
            $this->assertTrue(HostGuard::isPublic($ip), $ip);
        }

        $this->assertSame('1.1.1.1', (new HostGuard)->resolve('https://1.1.1.1/x'));
        $this->assertSame('::1', (new HostGuard(allowPrivate: true))->resolve('http://[::1]:8080/'));
    }

    private function siteId(string $name): int
    {
        return $this->as($this->acme, fn () => Site::where('name', $name)->value('id'));
    }
}
