<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Kiracının yönettiği bir WordPress sitesi. */
#[Fillable(['name', 'url'])]
class Site extends Model
{
    use BelongsToTenant;
}
