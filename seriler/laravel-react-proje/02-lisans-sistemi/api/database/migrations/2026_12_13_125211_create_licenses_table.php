<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Anahtarın kendisini değil, SHA-256 özetini saklıyoruz.
            $table->char('key_hash', 64)->unique();
            $table->char('key_last4', 4);              // Destek ekranında "…7K2P" diye göstermek için
            $table->string('email');
            $table->string('order_ref')->unique();      // Aynı sipariş iki lisans üretmesin
            $table->unsignedSmallInteger('max_activations');
            $table->timestamp('expires_at')->nullable();
            $table->string('status', 20)->default('active'); // active | revoked
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
