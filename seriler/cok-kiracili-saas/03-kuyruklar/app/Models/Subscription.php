<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Abonelik ve faturalar "merkezi" tablolar: gece çalışan tahsilat komutu bütün
 * kiracıların aboneliklerini birlikte tarar. Bu yüzden BelongsToTenant kullanmıyorlar.
 * API'de bunlara hep $tenant->subscription ve $tenant->invoices() üzerinden erişin.
 */
class Subscription extends Model
{
    public const TRIALING = 'trialing';

    public const ACTIVE = 'active';

    public const PAST_DUE = 'past_due';

    public const CANCELED = 'canceled';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'next_attempt_at' => 'datetime',
            'canceled_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Ödeme alınamayınca kullanıcıyı hemen kesmiyoruz: yeniden denemeler sürerken
     * (past_due) her şey çalışır. Abonelik iptal olunca yalnızca okuma kalır.
     */
    public function allowsWrites(): bool
    {
        return $this->status !== self::CANCELED;
    }

    /** Bugün tahsilatı yapılacak abonelikler. */
    public function scopeDue(Builder $query): void
    {
        $now = now();

        $query->where(function ($q) use ($now) {
            $q->whereIn('status', [self::TRIALING, self::ACTIVE])
                ->where('current_period_end', '<=', $now);
        })->orWhere(function ($q) use ($now) {
            $q->where('status', self::PAST_DUE)
                ->where('next_attempt_at', '<=', $now);
        });
    }
}
