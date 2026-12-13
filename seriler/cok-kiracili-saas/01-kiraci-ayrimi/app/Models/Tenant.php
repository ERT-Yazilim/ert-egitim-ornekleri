<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kiracı: SaaS'ı kullanan ajans ya da şirket. Bu model kiracıya ait değil,
 * kiracıların kendisi; o yüzden BelongsToTenant kullanmaz.
 */
#[Fillable(['name', 'slug'])]
class Tenant extends Model
{
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }
}
