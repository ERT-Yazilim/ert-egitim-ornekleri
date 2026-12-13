<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    protected $fillable = ['category_id', 'name', 'description', 'price', 'is_available', 'position'];

    // Veritabanı varsayılanları create() sonrası modele yansımaz; yanıtta null görünmesin.
    protected $attributes = ['is_available' => true, 'position' => 0];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
