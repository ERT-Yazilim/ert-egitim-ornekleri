<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['host'])]
class Domain extends Model
{
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Alan adlarını tek biçimde sakla: küçük harf, nokta ile bitmeyen. */
    protected function setHostAttribute(string $value): void
    {
        $this->attributes['host'] = rtrim(strtolower(trim($value)), '.');
    }
}
