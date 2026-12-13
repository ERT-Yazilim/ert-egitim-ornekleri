<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

// İlk yönetici hesabını açmak için: php artisan admin:create
// Uygulamada kayıt sayfası yok; hesapları yalnız sunucuya erişen kişi açar.
Artisan::command('admin:create', function () {
    $name = text('Ad', required: true);
    $email = text('E-posta', required: true, validate: fn ($v) => Validator::make(['email' => $v], ['email' => 'email|unique:users,email'])->errors()->first('email') ?: null);
    $pass = password('Şifre (en az 10 karakter)', required: true, validate: fn ($v) => mb_strlen($v) < 10 ? 'Şifre en az 10 karakter olmalı.' : null);

    User::create(['name' => $name, 'email' => $email, 'password' => $pass]);

    $this->info('Yönetici hesabı açıldı.');
})->purpose('Yönetim paneline giriş yapacak bir hesap açar');
