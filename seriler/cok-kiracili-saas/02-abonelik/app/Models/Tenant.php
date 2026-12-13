<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Kiracı: SaaS'ı kullanan ajans ya da şirket. Bu model kiracıya ait değil,
 * kiracıların kendisi; o yüzden BelongsToTenant kullanmaz.
 */
#[Fillable(['name', 'slug', 'payment_token'])]
#[Hidden(['payment_token'])]
class Tenant extends Model
{
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Aboneliği yoksa ya da iptal olduysa yalnızca okuma yapılabilir. */
    public function allowsWrites(): bool
    {
        return (bool) $this->subscription?->allowsWrites();
    }
}
