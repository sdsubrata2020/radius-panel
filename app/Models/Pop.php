<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pop extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['sms_enabled' => 'boolean', 'is_active' => 'boolean', 'balance' => 'decimal:2'];
    }

    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_id'); }
    public function subManager(): BelongsTo { return $this->belongsTo(User::class, 'sub_manager_id'); }
    public function areas(): HasMany { return $this->hasMany(Area::class); }
    public function customers(): HasMany { return $this->hasMany(Customer::class); }
}
