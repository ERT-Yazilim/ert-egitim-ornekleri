<?php

namespace Tests\Feature;

use App\Billing\BillingService;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use App\Tenancy\TenantNotResolved;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $acme;

    private Tenant $beta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $plan = Plan::where('slug', 'baslangic')->firstOrFail();

        $this->acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $this->beta = Tenant::create(['name' => 'Beta', 'slug' => 'beta']);
        app(BillingService::class)->startTrial($this->acme, $plan);
        app(BillingService::class)->startTrial($this->beta, $plan);

        $this->as($this->acme, function () {
            User::create(['name' => 'A', 'email' => 'ortak@example.com', 'password' => 'acme-sifresi']);
            Site::create(['name' => 'Acme 1', 'url' => 'https://ortak.example']);
        });
        $this->as($this->beta, function () {
            User::create(['name' => 'B', 'email' => 'ortak@example.com', 'password' => 'beta-sifresi']);
            Site::create(['name' => 'Beta 1', 'url' => 'https://ortak.example']);
            Site::create(['name' => 'Beta 2', 'url' => 'https://beta2.example']);
        });
    }

    private function as(Tenant $tenant, callable $callback): mixed
    {
        return app(CurrentTenant::class)->run($tenant, $callback);
    }

    private function token(string $host, string $password): string
    {
        $token = $this->postJson("http://{$host}/api/login", [
            'email' => 'ortak@example.com', 'password' => $password,
        ])->assertOk()->json('token');

        // Gerçek sunucuda her istek temiz başlar. Testte bütün istekler aynı uygulama
        // örneğinde çalıştığı için önceki isteğin kiracısını burada siliyoruz;
        // yoksa sonraki istek onu miras alır ve test yanlış yere bakar.
        $this->app->forgetScopedInstances();
        $this->app['auth']->forgetGuards();

        return $token;
    }

    public function test_alt_alan_adindan_kiraci_bulunur(): void
    {
        $token = $this->token('acme.saas.test', 'acme-sifresi');

        $this->withToken($token)->getJson('http://acme.saas.test/api/me')
            ->assertOk()->assertJsonPath('tenant.slug', 'acme');
    }

    public function test_bilinmeyen_ve_ic_ice_alt_alan_adlari_404(): void
    {
        $this->postJson('http://yok.saas.test/api/login', [])->assertNotFound();
        $this->postJson('http://x.acme.saas.test/api/login', [])->assertNotFound();
        $this->postJson('http://saas.test/api/login', [])->assertNotFound();
        $this->postJson('http://acme.baska-alan.test/api/login', [])->assertNotFound();
    }

    public function test_kiracinin_kendi_alan_adi_calisir(): void
    {
        $this->acme->domains()->create(['host' => 'Panel.Acme.com.tr.']);

        $this->postJson('http://panel.acme.com.tr/api/login', [
            'email' => 'ortak@example.com', 'password' => 'acme-sifresi',
        ])->assertOk();
    }

    public function test_ayni_eposta_her_kiracida_ayri_hesap(): void
    {
        $this->postJson('http://beta.saas.test/api/login', [
            'email' => 'ortak@example.com', 'password' => 'acme-sifresi',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->token('beta.saas.test', 'beta-sifresi');
    }

    public function test_bir_kiracinin_jetonu_digerinde_gecmez(): void
    {
        $token = $this->token('acme.saas.test', 'acme-sifresi');

        $this->withToken($token)->getJson('http://beta.saas.test/api/sites')->assertUnauthorized();
    }

    public function test_liste_yalnizca_kendi_sitelerini_gosterir(): void
    {
        $token = $this->token('beta.saas.test', 'beta-sifresi');

        $this->withToken($token)->getJson('http://beta.saas.test/api/sites')
            ->assertOk()->assertJsonCount(2)->assertJsonPath('0.name', 'Beta 1');
    }

    public function test_baska_kiracinin_sitesi_bulunamaz(): void
    {
        $acmeSite = $this->as($this->acme, fn () => Site::first());
        $token = $this->token('beta.saas.test', 'beta-sifresi');

        $this->withToken($token)->getJson("http://beta.saas.test/api/sites/{$acmeSite->id}")->assertNotFound();
        $this->withToken($token)->putJson("http://beta.saas.test/api/sites/{$acmeSite->id}", ['name' => 'x', 'url' => 'https://x.example'])->assertNotFound();
        $this->withToken($token)->deleteJson("http://beta.saas.test/api/sites/{$acmeSite->id}")->assertNotFound();

        $this->assertDatabaseHas('sites', ['id' => $acmeSite->id, 'name' => 'Acme 1']);
    }

    public function test_yeni_kayit_kiraciya_baglanir_ve_url_kiraci_icinde_benzersiz(): void
    {
        $token = $this->token('acme.saas.test', 'acme-sifresi');

        $id = $this->withToken($token)->postJson('http://acme.saas.test/api/sites', [
            'name' => 'Yeni', 'url' => 'https://beta2.example', 'tenant_id' => $this->beta->id,
        ])->assertCreated()->json('id');

        $this->assertDatabaseHas('sites', ['id' => $id, 'tenant_id' => $this->acme->id]);

        $this->withToken($token)->postJson('http://acme.saas.test/api/sites', [
            'name' => 'Tekrar', 'url' => 'https://ortak.example',
        ])->assertUnprocessable()->assertJsonValidationErrors('url');
    }

    public function test_kiraci_yokken_sorgu_calismaz(): void
    {
        $this->expectException(TenantNotResolved::class);

        Site::count();
    }

    public function test_run_onceki_kiraciyi_geri_koyar(): void
    {
        $current = app(CurrentTenant::class);

        $this->as($this->acme, function () use ($current) {
            $this->assertSame(2, $this->as($this->beta, fn () => Site::count()));
            $this->assertSame('acme', $current->get()->slug);
            $this->assertSame(1, Site::count());
        });

        $this->assertNull($current->get());
    }

    public function test_baska_kiraci_adina_kayit_acilamaz(): void
    {
        $this->expectException(LogicException::class);

        $this->as($this->acme, fn () => Site::forceCreate([
            'name' => 'x', 'url' => 'https://x.example', 'tenant_id' => $this->beta->id,
        ]));
    }
}
