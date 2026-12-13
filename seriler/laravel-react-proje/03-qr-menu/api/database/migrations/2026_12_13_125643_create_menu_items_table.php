<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            // Fiyat kuruş cinsinden tam sayı: 149,90 TL => 14990.
            // float kullanmıyoruz; 0.1 + 0.2 gibi toplamlar kuruş kaydırır.
            $table->unsignedInteger('price');
            $table->boolean('is_available')->default(true); // "Tükendi" için kapatılır
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
