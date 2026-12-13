<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpdateRunItem extends Model
{
    use BelongsToTenant;

    public const FINAL = ['done', 'failed', 'canceled'];

    protected $fillable = ['site_id', 'status', 'attempts', 'updated', 'old_version', 'new_version', 'error'];

    protected function casts(): array
    {
        return ['updated' => 'boolean'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(UpdateRun::class, 'update_run_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isFinal(): bool
    {
        return in_array($this->status, self::FINAL, true);
    }
}
