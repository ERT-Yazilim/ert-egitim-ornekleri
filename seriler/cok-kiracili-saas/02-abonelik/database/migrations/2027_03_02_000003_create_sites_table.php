<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            // Kiracıya ait her tabloda ilk sütun: tenant_id. Sorguların çoğu bununla
            // başladığı için bileşik indekslerin de ilk sütunu bu.
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('url');
            $table->timestamps();

            // Benzersizlik kiracı içinde aranır: iki ajans aynı siteyi ekleyebilir.
            $table->unique(['tenant_id', 'url']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
