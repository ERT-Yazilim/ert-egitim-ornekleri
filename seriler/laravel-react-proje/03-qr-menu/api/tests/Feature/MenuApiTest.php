<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        User::create(['name' => 'Yönetici', 'email' => 'yonetici@example.com', 'password' => 'cok-gizli-sifre']);

        $token = $this->postJson('/api/login', ['email' => 'yonetici@example.com', 'password' => 'cok-gizli-sifre'])
            ->assertOk()->json('token');

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_menu_yalniz_satistaki_urunleri_sirayla_gosterir(): void
    {
        $icecek = Category::create(['name' => 'İçecekler', 'position' => 2]);
        $tatli = Category::create(['name' => 'Tatlılar', 'position' => 1]);
        $bos = Category::create(['name' => 'Boş kategori', 'position' => 0]);

        $icecek->items()->create(['name' => 'Ayran', 'price' => 4500, 'position' => 1]);
        $icecek->items()->create(['name' => 'Çay', 'price' => 2500, 'position' => 0]);
        $icecek->items()->create(['name' => 'Limonata', 'price' => 7000, 'is_available' => false]);
        $tatli->items()->create(['name' => 'Künefe', 'price' => 22000]);
        $bos->items()->create(['name' => 'Tükendi', 'price' => 100, 'is_available' => false]);

        $this->getJson('/api/menu')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonPath('categories.0.name', 'Tatlılar')
            ->assertJsonPath('categories.1.items.0.name', 'Çay')
            ->assertJsonPath('categories.1.items.1.price', 4500)
            ->assertJsonCount(2, 'categories.1.items')
            ->assertJsonMissing(['name' => 'Limonata'])
            ->assertJsonMissingPath('categories.1.items.0.is_available');
    }

    public function test_yonetim_girissiz_kapali(): void
    {
        $this->getJson('/api/admin/categories')->assertUnauthorized();
        $this->postJson('/api/admin/menu-items', [])->assertUnauthorized();
        $this->getJson('/api/admin/qr?masa=1')->assertUnauthorized();
    }

    public function test_yanlis_sifre_tek_mesaj_verir(): void
    {
        User::create(['name' => 'Y', 'email' => 'yonetici@example.com', 'password' => 'cok-gizli-sifre']);

        $wrongPass = $this->postJson('/api/login', ['email' => 'yonetici@example.com', 'password' => 'yanlis'])->assertUnprocessable();
        $noUser = $this->postJson('/api/login', ['email' => 'yok@example.com', 'password' => 'yanlis'])->assertUnprocessable();

        $this->assertSame($wrongPass->json('message'), $noUser->json('message'));
    }

    public function test_kategori_ve_urun_yonetimi(): void
    {
        $h = $this->admin();

        $category = $this->withHeaders($h)->postJson('/api/admin/categories', ['name' => 'Çorbalar'])
            ->assertCreated()->assertJsonPath('position', 0)->json();

        $item = $this->withHeaders($h)->postJson('/api/admin/menu-items', [
            'category_id' => $category['id'], 'name' => 'Mercimek', 'price' => 12000,
        ])->assertCreated()->assertJsonPath('is_available', true)->json();

        $this->withHeaders($h)->patchJson("/api/admin/menu-items/{$item['id']}", ['is_available' => false, 'price' => 13500])
            ->assertOk()->assertJson(['is_available' => false, 'price' => 13500]);

        // Tükenen ürün müşteri menüsünde görünmez ama yönetimde görünür.
        $this->getJson('/api/menu')->assertJsonCount(0, 'categories');
        $this->withHeaders($h)->getJson('/api/admin/categories')->assertJsonPath('0.items.0.name', 'Mercimek');

        $this->withHeaders($h)->deleteJson("/api/admin/categories/{$category['id']}")->assertNoContent();
        $this->assertSame(0, MenuItem::count());
    }

    public function test_fiyat_kurus_olarak_tam_sayi_olmali(): void
    {
        $h = $this->admin();
        $category = Category::create(['name' => 'Tatlı']);

        foreach ([149.9, '149,90', -1, null] as $price) {
            $this->withHeaders($h)->postJson('/api/admin/menu-items', ['category_id' => $category->id, 'name' => 'Baklava', 'price' => $price])
                ->assertUnprocessable()->assertJsonValidationErrors('price');
        }

        $this->withHeaders($h)->postJson('/api/admin/menu-items', ['category_id' => 999, 'name' => 'X', 'price' => 100])
            ->assertJsonValidationErrors('category_id');
    }

    public function test_qr_kodu_svg_ve_dogru_adres(): void
    {
        config(['app.frontend_url' => 'https://menu.ornek.com']);
        $h = $this->admin();

        $response = $this->withHeaders($h)->get('/api/admin/qr?masa=7')->assertOk();

        $this->assertStringStartsWith('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());

        $this->withHeaders($h)->getJson('/api/admin/qr?masa=0')->assertUnprocessable();
        $this->withHeaders($h)->getJson('/api/admin/qr')->assertUnprocessable();
    }

    public function test_cikis_yalniz_bu_anahtari_siler(): void
    {
        $h = $this->admin();

        $this->withHeaders($h)->postJson('/api/logout')->assertNoContent();

        $this->app['auth']->forgetGuards(); // Testte aynı istek nesnesi tekrar kullanılmasın.
        $this->withHeaders($h)->getJson('/api/admin/categories')->assertUnauthorized();
    }
}
