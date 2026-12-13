<?php

use App\Billing\BillingService;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

// Yeni kiracı ve ilk kullanıcısını açar: php artisan tenant:create
Artisan::command('tenant:create', function (CurrentTenant $current, BillingService $billing) {
    $name = text('Kiracı adı', placeholder: 'Acme Ajans', required: true);
    $slug = text('Alt alan adı', placeholder: 'acme', required: true, validate: fn ($v) => Validator::make(
        ['slug' => $v],
        ['slug' => ['regex:/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', 'unique:tenants,slug']],
        ['slug.regex' => 'Yalnızca küçük harf, rakam ve tire kullanın.']
    )->errors()->first('slug') ?: null);
    $userName = text('Kullanıcı adı', required: true);
    $email = text('E-posta', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Geçerli bir e-posta yazın.');
    $pass = password('Şifre (en az 10 karakter)', required: true, validate: fn ($v) => mb_strlen($v) < 10 ? 'Şifre en az 10 karakter olmalı.' : null);

    DB::transaction(function () use ($current, $billing, $name, $slug, $userName, $email, $pass) {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug]);

        // Her yeni kiracı en küçük planın deneme süresiyle başlar.
        $billing->startTrial($tenant, Plan::orderBy('price')->firstOrFail());

        // Kullanıcı kiracıya ait bir model: kiracıyı belirleyip öyle açıyoruz.
        $current->run($tenant, fn () => User::create([
            'name' => $userName, 'email' => $email, 'password' => $pass,
        ]));
    });

    $this->info("Kiracı açıldı: {$slug}.".config('tenancy.central_domain'));
})->purpose('Yeni bir kiracı ve ilk kullanıcısını açar');

// Süresi dolan dönemleri faturalar, ödeme alamadıklarını yeniden dener.
Artisan::command('billing:run', function (BillingService $billing) {
    $sonuc = $billing->runDue();

    $this->info("Tahsil edilen: {$sonuc['charged']}, alınamayan: {$sonuc['failed']}, iptal: {$sonuc['canceled']}, atlanan: {$sonuc['skipped']}");
})->purpose('Abonelik ödemelerini tahsil eder');

// Sunucuda cron'a tek satır eklenir: * * * * * php /yol/artisan schedule:run
Schedule::command('billing:run')->dailyAt('03:00')->withoutOverlapping()->onOneServer();
