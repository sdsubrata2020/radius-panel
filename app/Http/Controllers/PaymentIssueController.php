<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PaymentIssue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentIssueController extends Controller
{
    public function index(Request $request): View
    {
        $issues = PaymentIssue::query()->with(['customer', 'transferCustomer', 'creator'])
            ->whereHas('customer', fn ($c) => $c->visibleTo($request->user()))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest('id')->paginate(25)->withQueryString();

        return view('issues.index', ['issues' => $issues]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['wrong_payment', 'transfer', 'refund', 'duplicate', 'other'])],
            'cid' => ['required', 'exists:customers,cid'],
            'transfer_cid' => ['nullable', 'exists:customers,cid', 'required_if:type,transfer'],
            'amount' => ['required', 'numeric', 'min:0'],
            'trx_id' => ['nullable', 'string', 'max:60'],
            'trx_type' => ['nullable', 'string', 'max:30'],
            'days' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'max:4096', 'mimes:jpg,jpeg,png,pdf'],
        ]);
        $customer = Customer::query()->visibleTo($request->user())->where('cid', $data['cid'])->firstOrFail();
        $transfer = isset($data['transfer_cid']) ? Customer::query()->visibleTo($request->user())->where('cid', $data['transfer_cid'])->firstOrFail() : null;

        PaymentIssue::query()->create([
            'type' => $data['type'], 'customer_id' => $customer->id, 'transfer_customer_id' => $transfer?->id,
            'amount' => $data['amount'], 'trx_id' => $data['trx_id'] ?? null, 'trx_type' => $data['trx_type'] ?? null,
            'days' => $data['days'] ?? 0, 'description' => $data['description'] ?? null, 'created_by' => $request->user()->id,
            'attachment' => $request->file('attachment')?->store('payment-issues', 'local'),
        ]);

        return back()->with('success', 'Payment issue logged.');
    }

    public function update(Request $request, PaymentIssue $issue): RedirectResponse
    {
        $this->authorizeCustomer($issue->customer);
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $issue->update($data);

        return back()->with('success', 'Issue updated.');
    }

    public function destroy(Request $request, PaymentIssue $issue): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $issue->delete();

        return back()->with('success', 'Issue deleted.');
    }
}
