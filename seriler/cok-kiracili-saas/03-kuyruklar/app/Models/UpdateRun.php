<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UpdateRun extends Model
{
    use BelongsToTenant;

    protected $fillable = ['user_id', 'plugin', 'batch_id', 'status', 'canceled_at', 'finished_at'];

    protected function casts(): array
    {
        return ['canceled_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(UpdateRunItem::class);
    }

    /** Toplu iş bittiğinde çağrılır. */
    public function finish(): void
    {
        $this->update([
            'status' => $this->canceled_at ? 'canceled' : 'finished',
            'finished_at' => now(),
        ]);
    }
}
