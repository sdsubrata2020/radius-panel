<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Package extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_sub_package' => 'boolean', 'is_active' => 'boolean', 'price' => 'decimal:2'];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reseller_id');
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    /** PPP profile name pushed to MikroTik. */
    public function mikrotikProfileName(): string
    {
        $custom = trim((string) $this->mikrotik_profile);
        if ($custom !== '') {
            return $custom;
        }

        return 'pkg-'.Str::slug($this->name);
    }

    /** Packages a staff user may assign to customers. */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if (! $user || $user->isAdmin()) {
            return $q;
        }
        if ($user->isReseller()) {
            return $q->where(fn ($w) => $w->whereNull('reseller_id')->orWhere('reseller_id', $user->id));
        }

        return $q->whereRaw('1 = 0');
    }
}
