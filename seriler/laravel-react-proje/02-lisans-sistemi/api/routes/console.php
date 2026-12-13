<?php

use App\Mail\LicenseIssued;
use App\Models\License;
use App\Models\Product;
use App\Services\LicenseIssuer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Elle lisans üretmek için (hediye, havale ile ödeme vb.).
// php artisan license:issue ornek-eklenti musteri@example.com --order=HAVALE-42
Artisan::command('license:issue {product} {email} {--order=} {--no-mail}', function (LicenseIssuer $issuer) {
    $product = Product::where('slug', $this->argument('product'))->first();
    if (! $product) {
        $this->error('Ürün bulunamadı: '.$this->argument('product'));

        return 1;
    }

    $order = $this->option('order') ?: 'ELLE-'.Str::upper(Str::random(8));
    [$license, $key] = $issuer->issue($product, $this->argument('email'), $order);

    if ($key === null) {
        $this->warn("Bu sipariş için zaten lisans var (sonu …{$license->key_last4}). Anahtar yalnız ilk üretimde görülebilir.");

        return 0;
    }

    if (! $this->option('no-mail')) {
        Mail::to($license->email)->send(new LicenseIssued($license, $key));
    }

    $this->info("Lisans üretildi. Sipariş: {$order}");
    $this->line($key);

    return 0;
})->purpose('Bir ürün için elle lisans üretir');

// İade edilen siparişin lisansını iptal eder. Etkinleştirmeler bir sonraki
// doğrulamada "revoked" yanıtı alır.
Artisan::command('license:revoke {order}', function () {
    $license = License::where('order_ref', $this->argument('order'))->first();
    if (! $license) {
        $this->error('Bu siparişe ait lisans yok.');

        return 1;
    }

    $license->update(['status' => 'revoked']);
    $this->info("Lisans iptal edildi (sonu …{$license->key_last4}).");

    return 0;
})->purpose('Siparişe ait lisansı iptal eder');
