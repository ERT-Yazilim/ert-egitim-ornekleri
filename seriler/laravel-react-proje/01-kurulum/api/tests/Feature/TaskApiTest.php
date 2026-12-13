<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_gorevler_listelenir(): void
    {
        Task::create(['title' => 'Eski']);
        Task::create(['title' => 'Yeni']);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.done', false);
    }

    public function test_gorev_eklenir(): void
    {
        $this->postJson('/api/tasks', ['title' => 'Süt al'])
            ->assertCreated()
            ->assertJsonPath('title', 'Süt al')
            ->assertJsonPath('done', false);

        $this->assertDatabaseHas('tasks', ['title' => 'Süt al']);
    }

    public function test_bos_baslik_reddedilir(): void
    {
        $this->postJson('/api/tasks', ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_gorev_tamamlanir_ve_silinir(): void
    {
        $task = Task::create(['title' => 'Yaz']);

        $this->patchJson("/api/tasks/{$task->id}", ['done' => true])
            ->assertOk()
            ->assertJsonPath('done', true);

        $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_olmayan_gorev_404_doner(): void
    {
        $this->deleteJson('/api/tasks/999')->assertNotFound();
    }

    public function test_cors_yalniz_on_yuze_izin_verir(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson('/api/tasks')
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

        // Tek adrese izin verildiğinde sunucu her zaman o adresi döndürür;
        // başka bir sitenin tarayıcısı adres tutmadığı için yanıtı engeller.
        $other = $this->withHeaders(['Origin' => 'https://baska-site.com'])->getJson('/api/tasks');
        $this->assertNotSame('https://baska-site.com', $other->headers->get('Access-Control-Allow-Origin'));
    }
}
