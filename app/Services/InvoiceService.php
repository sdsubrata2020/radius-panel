<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /** Generate open invoices for active customers due within reminder window. */
    public function generateDaily(?int $createdBy = null): int
    {
        $settings = Setting::current();
        $daysAhead = max(1, (int) $settings->reminder_days_before);
        $windowEnd = now()->addDays($daysAhead)->toDateString();
        $count = 0;

        Customer::query()->where('status', 'active')->whereNotNull('expire_date')
            ->whereDate('expire_date', '<=', $windowEnd)
            ->chunkById(200, function ($customers) use (&$count, $createdBy) {
                foreach ($customers as $customer) {
                    $exists = Invoice::query()->where('customer_id', $customer->id)
                        ->where('status', 'open')
                        ->whereDate('due_date', $customer->expire_date)->exists();
                    if ($exists) {
                        continue;
                    }
                    Invoice::query()->create([
                        'customer_id' => $customer->id,
                        'invoice_no' => Invoice::nextInvoiceNo(),
                        'amount' => (float) $customer->bill_amount + (float) ($customer->due_amount ?? 0),
                        'due_date' => $customer->expire_date,
                        'status' => 'open',
                        'created_by' => $createdBy,
                    ]);
                    $count++;
                }
            });

        return $count;
    }

    public function void(Invoice $invoice): Invoice
    {
        if ($invoice->status === 'void') {
            return $invoice;
        }
        $invoice->update(['status' => 'void']);

        return $invoice;
    }

    public function markPaid(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);

            return $invoice;
        });
    }
}