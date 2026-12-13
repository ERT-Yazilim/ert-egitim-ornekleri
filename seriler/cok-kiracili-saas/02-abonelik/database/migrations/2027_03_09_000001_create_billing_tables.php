<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fiyatlar kuruş cinsinden, KDV hariç ve aylık. 49900 = 499,00 TL.
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->unsignedInteger('site_limit')->nullable(); // null: sınırsız
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->timestamps();
        });

        // Ödeme kuruluşunun verdiği kart jetonu. Kart numarası hiçbir zaman bizde durmaz.
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('payment_token')->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->string('status', 20); // trialing, active, past_due, canceled
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end');
            $table->boolean('cancel_at_period_end')->default(false);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'current_period_end']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            // Numara ödeme alındığında verilir; böylece tahsil edilemeyen denemeler
            // numara dizisinde boşluk bırakmaz.
            $table->string('number')->nullable()->unique(); // 2027-000001
            $table->string('description');
            $table->unsignedInteger('amount'); // KDV hariç, kuruş
            $table->unsignedInteger('tax');
            $table->unsignedInteger('total');
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->string('status', 10)->default('open'); // open, paid, void
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('last_error')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // Aynı dönem için ikinci bir fatura açılamaz.
            $table->unique(['subscription_id', 'period_start']);
        });

        // Fatura numaraları her yıl 1'den başlar ve boşluksuz artar.
        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_counters');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscriptions');
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('payment_token'));
        Schema::dropIfExists('plans');
    }
};
