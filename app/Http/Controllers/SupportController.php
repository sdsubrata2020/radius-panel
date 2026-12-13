<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerService;
use App\Services\MikrotikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class SupportController extends Controller
{
    public function __construct(private CustomerService $customers, private MikrotikService $mikrotik)
    {
    }

    public function index(Request $request): View
    {
        $by = $request->input('type', 'username');
        $value = trim((string) $request->input('value'));
        $found = collect();
        $customer = null;

        if ($value !== '' && in_array($by, ['username', 'cid', 'name', 'contact'], true)) {
            $found = Customer::query()->with(['pop', 'package'])->visibleTo($request->user())->filter([$by => $value])->limit(20)->get();
            $customer = $request->filled('id')
                ? $found->firstWhere('id', $request->integer('id'))
                : ($found->count() === 1 ? $found->first() : null);
        }
        $customer?->load(['pop', 'package', 'router', 'activities.user', 'payments' => fn ($q) => $q->limit(5)]);

        return view('support.index', ['found' => $found, 'customer' => $customer, 'by' => $by, 'value' => $value]);
    }

    /** Enable/disable a connection with a remark, as the support desk does. */
    public function connection(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $data = $request->validate([
            'activity_name' => ['required', Rule::in(['enable', 'disable', 'deactivate', 'reactivate', 'kick'])],
            'details' => ['required', 'string', 'max:500'],
        ]);
        if ($data['activity_name'] === 'kick') {
            $r = $this->mikrotik->kick($customer);
            $customer->logActivity('Session dropped', $data['details']);
        } else {
            try {
                $r = $this->customers->changeStatus($customer, $data['activity_name'], $data['details']);
            } catch (InvalidArgumentException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        return $this->withRouter(back(), 'Connection action applied.', $r);
    }
}
