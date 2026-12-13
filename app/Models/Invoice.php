<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'late_fee' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public const STATUSES = ['open', 'paid', 'void'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalDue(): float
    {
        return max(0, (float) $this->amount - (float) $this->discount + (float) $this->late_fee);
    }

    public static function nextInvoiceNo(): string
    {
        $n = (int) static::query()->max('id');

        return 'INV-'.now()->format('Ym').'-'.str_pad((string) ($n + 1), 5, '0', STR_PAD_LEFT);
    }
}