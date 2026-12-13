<?php

namespace App\Models;

use App\Support\LicenseKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'product_id', 'key_hash', 'key_last4', 'email', 'order_ref',
        'max_activations', 'expires_at', 'status',
    ];

    /** key_hash hiçbir zaman API yanıtında görünmesin. */
    protected $hidden = ['key_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(Activation::class);
    }

    /** Müşterinin yazdığı anahtarla lisansı bulur. */
    public static function findByKey(string $key): ?self
    {
        return static::where('key_hash', LicenseKey::hash($key))->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Kullanılabilir mi? Değilse nedeni. */
    public function problem(): ?string
    {
        if ($this->status === 'revoked') {
            return 'revoked';
        }

        return $this->isExpired() ? 'expired' : null;
    }
}
