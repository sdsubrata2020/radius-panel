<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'vat_percent' => 'decimal:2',
            'auto_suspend_on_due' => 'boolean',
            'auto_enable_on_payment' => 'boolean',
            'ai_enabled' => 'boolean',
            'telegram_enabled' => 'boolean',
            'sms_enabled' => 'boolean',
            'subscription_renews_on' => 'date',
            'smtp_password' => 'encrypted',
            'ai_api_key' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'company_name' => config('app.name'),
            'operation_mode' => 'mikrotik',
            'auto_enable_on_payment' => true,
            'auto_suspend_on_due' => true,
            'grace_days' => 0,
        ]);
    }
}
