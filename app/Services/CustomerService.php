<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Customer lifecycle: create, approve, enable/disable, close/restore, expire — each pushed to MikroTik. */
class CustomerService
{
    public function __construct(private MikrotikService $mikrotik)
    {
    }

    /** @return array{customer:Customer,router:array} */
    public function create(array $data, ?int $userId = null): array
    {
        $customer = DB::transaction(function () use ($data, $userId) {
            $package = \App\Models\Package::query()->findOrFail($data['package_id']);
            $data['cid'] = $data['cid'] ?? Customer::nextCid();
            $data['bill_amount'] = $data['bill_amount'] ?? $package->price;
            $data['status'] = $data['status'] ?? 'pending';
            $data['created_by'] = $userId;
            if (empty($data['expire_date']) && $data['status'] === 'active') {
                $data['expire_date'] = now()->addDays($this->cycleDays($data['billing_cycle_id'] ?? null))->toDateString();
            }

            return Customer::query()->create($data);
        });
        $customer->logActivity('Created', 'Customer created with status '.$customer->status);

        return ['customer' => $customer, 'router' => $this->mikrotik->sync($customer)];
    }

    public function update(Customer $customer, array $data): array
    {
        $old = $customer->only(array_keys($data));
        $customer->update($data);
        $customer->logActivity('Edited', null, $old, $customer->only(array_keys($data)));

        return $this->mikrotik->sync($customer->refresh());
    }

    public function approve(Customer $customer): array
    {
        if ($customer->status !== 'pending') {
            throw new InvalidArgumentException('Only pending customers can be approved.');
        }
        $customer->status = 'active';
        $customer->approved_at = now();
        $customer->expire_date ??= now()->addDays($this->cycleDays($customer->billing_cycle_id))->toDateString();
        $customer->save();
        $customer->logActivity('Approved');
        // Portal login is created on demand from the customer page (Enable portal),
        // so approving does not invent credentials silently.

        return $this->mikrotik->sync($customer);
    }

    public function changeStatus(Customer $customer, string $action, ?string $remarks = null): array
    {
        $map = [
            'enable' => 'active', 'disable' => 'disabled', 'deactivate' => 'deactive',
            'reactivate' => 'active', 'close' => 'closed', 'restore' => 'active',
        ];
        if (! isset($map[$action])) {
            throw new InvalidArgumentException("Unknown action '$action'.");
        }
        if ($customer->status === 'closed' && $action !== 'restore') {
            throw new InvalidArgumentException('Closed customers can only be restored.');
        }
        if ($action === 'restore' && $customer->status !== 'closed') {
            throw new InvalidArgumentException('Only closed customers can be restored.');
        }
        $old = $customer->status;
        $new = $map[$action];
        // A connection past its expiry date cannot become active again without payment.
        if ($new === 'active' && $customer->expire_date && $customer->expire_date->isPast() && ! $customer->expire_date->isToday()) {
            $new = 'expired';
        }
        $customer->status = $new;
        $customer->closed_at = $action === 'close' ? now() : ($action === 'restore' ? null : $customer->closed_at);
        $customer->save();
        $customer->logActivity(ucfirst($action), $remarks, ['status' => $old], ['status' => $new]);

        return in_array($new, ['closed'], true) ? $this->mikrotik->disable($customer) : $this->mikrotik->sync($customer);
    }

    public function changePackage(Customer $customer, int $packageId, bool $updatePrice = true): array
    {
        $package = \App\Models\Package::query()->findOrFail($packageId);
        $old = $customer->package_id;
        $customer->package_id = $package->id;
        if ($updatePrice) {
            $customer->bill_amount = $package->price;
        }
        $customer->save();
        $customer->logActivity('Package change', null, ['package_id' => $old], ['package_id' => $package->id]);
        $result = $this->mikrotik->sync($customer->refresh());
        $this->mikrotik->kick($customer); // reconnect with the new speed profile

        return $result;
    }

    public function delete(Customer $customer): array
    {
        $result = $this->mikrotik->remove($customer);
        $customer->delete();

        return $result;
    }

    /** Mark overdue active customers expired and cut them off. Returns the number processed. */
    public function expireOverdue(): int
    {
        $settings = Setting::current();
        $grace = max(0, (int) $settings->grace_days);
        $cutoff = now()->subDays($grace)->toDateString();
        $count = 0;
        Customer::query()->where('status', 'active')->whereDate('expire_date', '<', $cutoff)
            ->with('package')->chunkById(200, function ($customers) use (&$count, $settings) {
                foreach ($customers as $customer) {
                    $customer->status = 'expired';
                    $customer->is_paid = false;
                    $customer->save();
                    $customer->logActivity('Expired', 'Auto-expired by scheduler');
                    if ($settings->auto_suspend_on_due) {
                        $this->mikrotik->disable($customer);
                    }
                    $count++;
                }
            });

        return $count;
    }

    private function cycleDays(?int $billingCycleId): int
    {
        return (int) (\App\Models\BillingCycle::query()->find($billingCycleId)?->days ?? 30);
    }
}
