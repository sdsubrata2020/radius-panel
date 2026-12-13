<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Router extends Model
{
    protected $guarded = [];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'use_ssl' => 'boolean',
            'is_active' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function pop(): BelongsTo { return $this->belongsTo(Pop::class); }
    public function zone(): BelongsTo { return $this->belongsTo(Zone::class); }
    public function customers(): HasMany { return $this->hasMany(Customer::class); }

    public function resellers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reseller_router')->withTimestamps();
    }
}
