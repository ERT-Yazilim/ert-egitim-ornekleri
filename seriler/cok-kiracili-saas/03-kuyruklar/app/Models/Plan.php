<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Planlar bütün kiracılar için ortaktır; kiracıya ait değildir. */
#[Fillable(['slug', 'name', 'price', 'site_limit', 'trial_days'])]
class Plan extends Model
{
    public function allowsSites(int $count): bool
    {
        return $this->site_limit === null || $count <= $this->site_limit;
    }
}
