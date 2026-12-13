<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();          // Ödeme sisteminden gelen ürün kodu
            $table->unsignedSmallInteger('max_activations')->default(1); // Kaç alan adında kullanılabilir
            $table->unsignedSmallInteger('duration_days')->nullable();   // Boş: süresiz
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
