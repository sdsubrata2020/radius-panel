<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'is_otc' => 'boolean', 'amount' => 'decimal:2'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function pop(): BelongsTo { return $this->belongsTo(Pop::class); }
    public function collector(): BelongsTo { return $this->belongsTo(User::class, 'collected_by'); }
    public function entryBy(): BelongsTo { return $this->belongsTo(User::class, 'entry_by'); }

    public static function nextInvoiceNo(): string
    {
        return 'INV-'.now()->format('ymd').'-'.str_pad((string) (static::query()->max('id') + 1), 5, '0', STR_PAD_LEFT);
    }
}
