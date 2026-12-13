<?php

namespace App\Http\Controllers;

use App\Models\BalanceLog;
use App\Models\Pop;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

/** Admin: send prepaid balance to a reseller (+ report). */
class ResellerFundController extends Controller
{
    public function __construct(private BillingService $billing)
    {
    }

    public function index(Request $request): View
    {
        $resellers = User::query()
            ->where('role', User::ROLE_RESELLER)
            ->where('is_active', true)
            ->with(['subPops' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $query = BalanceLog::query()
            ->where('log_type', 'reseller_topup')
            ->when($request->input('from_date'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->input('to_date'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->input('reseller_id'), fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->input('pop_id'), fn ($q, $v) => $q->where('pop_id', $v));

        $total = (clone $query)->sum('amount');
        $logs = $query->with(['pop', 'user', 'creator'])->latest('id')->paginate(25)->withQueryString();

        return view('accounts.reseller-fund', [
            'resellers' => $resellers,
            'logs' => $logs,
            'total' => $total,
            'pops' => Pop::query()->whereNotNull('sub_manager_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reseller_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_RESELLER)->where('is_active', true)],
            'pop_id' => ['required', 'exists:pops,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $reseller = User::query()->findOrFail($data['reseller_id']);
        $pop = Pop::query()->findOrFail($data['pop_id']);

        try {
            $log = $this->billing->sendToReseller($reseller, $pop, (float) $data['amount'], $data['note'] ?? null, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('reseller-fund.index')
            ->with('success', number_format((float) $log->amount, 2).' sent to '.$reseller->name.' (POP '.$pop->name.'). New POP balance: '.number_format((float) $log->balance_after, 2));
    }
}
