<?php

namespace App\Services;

use App\Models\BalanceLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function __construct(private MikrotikService $mikrotik)
    {
    }

    /**
     * Record a payment. The payment first clears any due amount; whatever is left renews the
     * connection by one billing cycle per package price (so paying exactly the bill renews once).
     *
     * @return array{payment:Payment,renewed:bool,router:array}
     */
    public function collect(Customer $customer, float $amount, string $type = 'cash', ?string $trxId = null, ?User $by = null, ?string $remarks = null, bool $otc = false): array
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $result = DB::transaction(function () use ($customer, $amount, $type, $trxId, $by, $remarks, $otc) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $payment = Payment::query()->create([
                'invoice_no' => Payment::nextInvoiceNo(),
                'customer_id' => $customer->id,
                'pop_id' => $customer->pop_id,
                'amount' => $amount,
                'type' => $type,
                'trx_id' => $trxId,
                'collected_by' => $by?->id,
                'entry_by' => $by?->id,
                'is_otc' => $otc,
                'paid_on' => now()->toDateString(),
                'remarks' => $remarks,
            ]);

            $remaining = $amount;
            $due = (float) $customer->due_amount;
            if ($due > 0) {
                $clear = min($due, $remaining);
                $customer->due_amount = $due - $clear;
                $remaining -= $clear;
            }

            $renewed = false;
            $price = (float) $customer->bill_amount;
            if (! $otc && $customer->status !== 'closed' && $customer->status !== 'pending' && $price > 0 && $remaining + 0.001 >= $price) {
                $cycles = max(1, (int) floor(($remaining + 0.001) / $price));
                $days = (int) ($customer->billingCycle?->days ?? 30);
                $base = $customer->expire_date && $customer->expire_date->isFuture() ? $customer->expire_date->copy() : now();
                $customer->expire_date = $base->addDays($days * $cycles)->toDateString();
                $customer->is_paid = true;
                $customer->status = 'active';
                $renewed = true;
            }
            $customer->save();
            $customer->logActivity($renewed ? 'Payment & renewal' : 'Payment', "Received {$amount} ({$type}) {$payment->invoice_no}");

            return [$payment, $renewed, $customer];
        });

        [$payment, $renewed, $fresh] = $result;
        $autoEnable = Setting::current()->auto_enable_on_payment;
        if ($renewed && $autoEnable) {
            $router = $this->mikrotik->enable($fresh);
        } elseif ($renewed) {
            $router = ['ok' => true, 'skipped' => true, 'message' => 'Auto-enable on payment is off.'];
        } else {
            $router = ['ok' => true, 'skipped' => true, 'message' => 'No router action needed.'];
        }

        return ['payment' => $payment, 'renewed' => $renewed, 'router' => $router];
    }

    /** Reseller flow: renew a customer by deducting the package price from the POP's prepaid balance. */
    public function rechargeFromBalance(Customer $customer, User $by): array
    {
        $price = (float) $customer->bill_amount;
        if ($price <= 0) {
            throw new InvalidArgumentException('Customer has no bill amount.');
        }
        DB::transaction(function () use ($customer, $by, $price) {
            $pop = Pop::query()->lockForUpdate()->findOrFail($customer->pop_id);
            if ((float) $pop->balance < $price) {
                throw new InvalidArgumentException('Insufficient POP balance ('.number_format((float) $pop->balance, 2).') for '.number_format($price, 2).'.');
            }
            $pop->balance = (float) $pop->balance - $price;
            $pop->save();
            BalanceLog::query()->create([
                'pop_id' => $pop->id, 'user_id' => $pop->sub_manager_id ?? $pop->manager_id,
                'log_type' => 'customer_recharge', 'amount' => -$price, 'balance_after' => $pop->balance,
                'username' => $customer->username, 'note' => 'Customer recharge', 'created_by' => $by->id,
            ]);
        });

        return $this->collect($customer, $price, 'balance', null, $by, 'Recharged from POP balance');
    }

    /** Add prepaid balance to a POP (admin tops up a reseller's POP). */
    public function topUpPop(Pop $pop, float $amount, ?string $remark, User $by): BalanceLog
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        return DB::transaction(function () use ($pop, $amount, $remark, $by) {
            $pop = Pop::query()->lockForUpdate()->findOrFail($pop->id);
            $pop->balance = (float) $pop->balance + $amount;
            $pop->save();

            return BalanceLog::query()->create([
                'pop_id' => $pop->id, 'user_id' => $pop->sub_manager_id ?? $pop->manager_id,
                'log_type' => 'recharge', 'amount' => $amount, 'balance_after' => $pop->balance,
                'note' => $remark, 'created_by' => $by->id,
            ]);
        });
    }

    /**
     * Admin sends money to a reseller: credits the reseller wallet and the chosen POP
     * (POP balance is what customer recharge spends).
     */
    public function sendToReseller(User $reseller, Pop $pop, float $amount, ?string $note, User $by): BalanceLog
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }
        if (! $reseller->isReseller() || ! $reseller->is_active) {
            throw new InvalidArgumentException('Select an active reseller.');
        }
        if ((int) $pop->sub_manager_id !== (int) $reseller->id) {
            throw new InvalidArgumentException('That POP is not assigned to this reseller.');
        }

        return DB::transaction(function () use ($reseller, $pop, $amount, $note, $by) {
            $reseller = User::query()->lockForUpdate()->findOrFail($reseller->id);
            $pop = Pop::query()->lockForUpdate()->findOrFail($pop->id);

            $reseller->balance = (float) $reseller->balance + $amount;
            $reseller->save();

            $pop->balance = (float) $pop->balance + $amount;
            $pop->save();

            return BalanceLog::query()->create([
                'pop_id' => $pop->id,
                'user_id' => $reseller->id,
                'log_type' => 'reseller_topup',
                'amount' => $amount,
                'balance_after' => $pop->balance,
                'note' => $note ?: 'Admin → reseller fund',
                'created_by' => $by->id,
            ]);
        });
    }

    /** Move a reseller's earned commission into a POP balance. */
    public function transferCommission(User $from, Pop $toPop, float $amount, ?string $note, User $by): BalanceLog
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        return DB::transaction(function () use ($from, $toPop, $amount, $note, $by) {
            $from = User::query()->lockForUpdate()->findOrFail($from->id);
            if ((float) $from->commission_balance < $amount) {
                throw new InvalidArgumentException('Insufficient commission balance.');
            }
            $from->commission_balance = (float) $from->commission_balance - $amount;
            $from->save();
            $pop = Pop::query()->lockForUpdate()->findOrFail($toPop->id);
            $pop->balance = (float) $pop->balance + $amount;
            $pop->save();

            return BalanceLog::query()->create([
                'pop_id' => $pop->id, 'user_id' => $from->id, 'log_type' => 'commission_transfer',
                'amount' => $amount, 'balance_after' => $pop->balance, 'note' => $note, 'created_by' => $by->id,
            ]);
        });
    }
}
