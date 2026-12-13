<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentIssue extends Model
{
    protected $guarded = [];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function transferCustomer(): BelongsTo { return $this->belongsTo(Customer::class, 'transfer_customer_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
