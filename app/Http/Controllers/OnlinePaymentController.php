<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\OnlinePayment;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnlinePaymentController extends Controller
{
    public function __construct(private BillingService $billing)
    {
    }

    public function index(Request $request): View
    {
        $payments = OnlinePayment::query()->with(['customer', 'gateway', 'appliedBy'])
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v), fn ($q) => $q->where('status', 'needs_review'))
            ->latest('id')->paginate(25)->withQueryString();

        return view('payments.online.index', compact('payments'));
    }

    public function assign(Request $request, OnlinePayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $customer = Customer::query()->visibleTo($request->user())->findOrFail($data['customer_id']);
        abort_if($payment->status !== 'needs_review', 422);
        $this->billing->collect($customer, (float) $payment->amount, 'online', $payment->trx_id, $request->user(), $data['notes'] ?? 'Online payment #'.$payment->id);
        $payment->update([
            'customer_id' => $customer->id,
            'status' => 'applied',
            'matched_at' => now(),
            'applied_by' => $request->user()->id,
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Payment applied to '.$customer->username.'.');
    }

    public function dismiss(Request $request, OnlinePayment $payment): RedirectResponse
    {
        $request->validate(['notes' => ['nullable', 'string', 'max:500']]);
        $payment->update(['status' => 'dismissed', 'notes' => $request->input('notes')]);

        return back()->with('success', 'Payment dismissed.');
    }
}