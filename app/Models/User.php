<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'username', 'password', 'role', 'phone', 'balance', 'commission_balance', 'revenue_share', 'credit_limit', 'reseller_model', 'is_active', 'customer_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_RESELLER = 'reseller';
    public const ROLE_CUSTOMER = 'customer';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_RESELLER, self::ROLE_CUSTOMER];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'balance' => 'decimal:2',
            'commission_balance' => 'decimal:2',
            'revenue_share' => 'decimal:2',
            'credit_limit' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function pops(): HasMany
    {
        return $this->hasMany(Pop::class, 'manager_id');
    }

    public function subPops(): HasMany
    {
        return $this->hasMany(Pop::class, 'sub_manager_id');
    }

    /** MikroTik routers assigned to this reseller. */
    public function routers(): BelongsToMany
    {
        return $this->belongsToMany(Router::class, 'reseller_router')->withTimestamps();
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'reseller_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** @deprecated Use isAdmin() */
    public function isManager(): bool
    {
        return $this->isAdmin();
    }

    public function isReseller(): bool
    {
        return $this->role === self::ROLE_RESELLER;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /** Staff who may use the /admin panel (not end customers). */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isReseller();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_RESELLER => 'Reseller',
            self::ROLE_CUSTOMER => 'Customer',
            default => ucfirst((string) $this->role),
        };
    }

    public function homeRoute(): string
    {
        return $this->isCustomer() ? 'portal.home' : 'dashboard';
    }

    /** POP ids this user may operate on (all POPs for admins). */
    public function allowedPopIds(): array
    {
        if ($this->isAdmin()) {
            return Pop::query()->pluck('id')->all();
        }
        if ($this->isReseller()) {
            return Pop::query()
                ->where(fn ($q) => $q->where('manager_id', $this->id)->orWhere('sub_manager_id', $this->id))
                ->pluck('id')->all();
        }

        return [];
    }
}
