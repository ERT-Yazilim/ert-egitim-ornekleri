<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Kiracının yönettiği bir WordPress sitesi. */
#[Fillable(['name', 'url'])]
#[Hidden(['connector_secret'])]
class Site extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        // Veritabanı sızsa bile anahtarlar APP_KEY olmadan okunamaz.
        return ['connector_secret' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::creating(function (Site $site) {
            $site->connector_secret ??= Str::random(48);
        });
    }
}
