<?php

namespace App\Http\Controllers;

use App\Models\BalanceLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class AccountController extends Controller
{
    public function __construct(private BillingService $billing)
    {
    }

    public function billCollection(Request $request): View
    {
        $value = trim((string) $request->input('q'));
        $customers = collect();
        if ($value !== '') {
            $customers = Customer::query()->with(['pop', 'package'])->visibleTo($request->user())->where('status', '!=', 'pending')
                ->filter(['q' => $value])->orderBy('username')->limit(30)->get();
        }

        return view('accounts.bill-collection', ['customers' => $customers, 'q' => $value]);
    }

    public function collect(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'type' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'bank', 'adjustment'])],
            'trx_id' => ['nullable', 'string', 'max:60', 'required_if:type,bkash,nagad'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'otc' => ['nullable', 'boolean'],
        ]);
        try {
            $result = $this->billing->collect($customer, (float) $data['amount'], $data['type'], $data['trx_id'] ?? null, $request->user(), $data['remarks'] ?? null, $request->boolean('otc'));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
        $msg = "Payment {$result['payment']->invoice_no} recorded".($result['renewed'] ? '; connection renewed until '.$customer->refresh()->expire_date->format('d M Y') : '').'.';

        return $this->withRouter(redirect()->route('bills.index', ['q' => $customer->username]), $msg, $result['router']);
    }

    public function paymentHistory(Request $request): View
    {
        $query = $this->paymentQuery($request);
        $total = (clone $query)->sum('amount');
        $payments = $query->with(['customer', 'pop', 'collector'])->latest('paid_on')->latest('id')
            ->paginate((int) min(max($request->integer('per_page', 25), 10), 200))->withQueryString();

        return view('accounts.payments', [
            'payments' => $payments, 'total' => $total, 'title' => 'Payment History', 'route' => 'payments.index',
            'pops' => $this->visiblePops(), 'staff' => User::query()->orderBy('name')->get(), 'fixedType' => null,
        ]);
    }

    public function bkashReport(Request $request): View
    {
        $request->merge(['type' => 'bkash']);
        $query = $this->paymentQuery($request);
        $total = (clone $query)->sum('amount');
        $payments = $query->with(['customer', 'pop', 'collector'])->latest('paid_on')->latest('id')->paginate(25)->withQueryString();

        return view('accounts.payments', [
            'payments' => $payments, 'total' => $total, 'title' => 'bKash Report', 'route' => 'payments.bkash',
            'pops' => $this->visiblePops(), 'staff' => User::query()->orderBy('name')->get(), 'fixedType' => 'bkash',
        ]);
    }

    public function balanceLog(Request $request): View
    {
        $logs = $this->balanceQuery($request)->with(['pop', 'user', 'creator'])->latest('id')->paginate(25)->withQueryString();

        return view('accounts.balance-log', [
            'logs' => $logs, 'title' => 'Reseller Balance Log', 'route' => 'balance.log', 'pops' => $this->visiblePops(),
            'types' => ['recharge', 'reseller_topup', 'commission_transfer', 'customer_recharge', 'adjustment'],
        ]);
    }

    public function rechargeReport(Request $request): View
    {
        $request->merge(['log_type' => 'recharge']);
        $query = $this->balanceQuery($request);
        $total = (clone $query)->sum('amount');
        $logs = $query->with(['pop', 'user', 'creator'])->latest('id')->paginate(25)->withQueryString();

        return view('accounts.balance-log', [
            'logs' => $logs, 'title' => 'POP Recharge Report', 'route' => 'balance.recharge', 'pops' => $this->visiblePops(),
            'types' => null, 'total' => $total,
        ]);
    }

    private function paymentQuery(Request $request)
    {
        $user = $request->user();

        return Payment::query()->whereIn('pop_id', $user->allowedPopIds())
            ->when($request->input('from_date'), fn ($q, $v) => $q->whereDate('paid_on', '>=', $v))
            ->when($request->input('to_date'), fn ($q, $v) => $q->whereDate('paid_on', '<=', $v))
            ->when($request->input('pop_id'), fn ($q, $v) => $q->where('pop_id', $v))
            ->when($request->input('collector'), fn ($q, $v) => $q->where('collected_by', $v))
            ->when($request->input('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->boolean('otc_only'), fn ($q) => $q->where('is_otc', true))
            ->when($request->input('q'), fn ($q, $v) => $q->whereHas('customer', fn ($c) => $c->where('username', 'like', "%$v%")->orWhere('cid', 'like', "%$v%")));
    }

    private function balanceQuery(Request $request)
    {
        return BalanceLog::query()->whereIn('pop_id', $request->user()->allowedPopIds())
            ->when($request->input('from_date'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->input('to_date'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->input('pop_id'), fn ($q, $v) => $q->where('pop_id', $v))
            ->when($request->input('log_type'), fn ($q, $v) => $q->where('log_type', $v))
            ->when($request->input('username'), fn ($q, $v) => $q->where('username', 'like', "%$v%"));
    }
}
