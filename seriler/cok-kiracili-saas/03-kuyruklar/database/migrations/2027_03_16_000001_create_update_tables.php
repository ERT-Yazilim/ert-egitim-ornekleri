<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sitedeki bağlayıcı eklentiyle paylaşılan gizli anahtar. Model şifreli saklar.
        Schema::table('sites', function (Blueprint $table) {
            $table->text('connector_secret')->nullable();
        });

        // Bir "şu eklentiyi şu sitelerde güncelle" isteği.
        Schema::create('update_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plugin');
            $table->string('batch_id')->nullable();
            $table->string('status', 20)->default('running'); // running, finished, canceled
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });

        // Her site için bir satır: ilerleme ekranı bunu okur.
        Schema::create('update_run_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('update_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            // pending, running, retrying, done, failed, canceled
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->boolean('updated')->nullable();
            $table->string('old_version', 50)->nullable();
            $table->string('new_version', 50)->nullable();
            $table->string('error')->nullable();
            $table->timestamps();

            $table->unique(['update_run_id', 'site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_run_items');
        Schema::dropIfExists('update_runs');
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('connector_secret'));
    }
};
