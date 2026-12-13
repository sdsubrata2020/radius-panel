<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\BillingCycle;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Pop;
use App\Models\SubZone;
use App\Models\User;
use App\Models\Zone;
use App\Services\BillingService;
use App\Services\CustomerService;
use App\Services\CustomerUsageService;
use App\Services\MikrotikService;
use App\Services\PortalAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class CustomerController extends Controller
{
    public const SCOPES = [
        'all' => 'Customer List',
        'active' => 'Active Customers',
        'deactive' => 'Deactivated Customers',
        'expired' => 'Expired Customers',
        'closed' => 'Close Customers',
        'pending' => 'Pending Customers',
        'new-join' => 'Recent Customers',
        'online' => 'Online Customers',
        'offline' => 'Offline Customers',
        'search' => 'Customer Search',
    ];

    public function __construct(
        private CustomerService $customers,
        private BillingService $billing,
        private PortalAccountService $portal,
        private MikrotikService $mikrotik,
        private CustomerUsageService $usage,
    ) {
    }

    public function index(Request $request, string $scope = 'all'): View
    {
        $filters = $request->only([
            'manager', 'pop', 'area', 'package', 'billing_cycle', 'state', 'connection_type', 'customer_type',
            'cid', 'username', 'name', 'building', 'contact', 'box', 'expire_from', 'expire_to',
            'from_date', 'to_date', 'static_ip', 'all_static', 'payment_deadline', 'q',
        ]);

        $liveSync = null;
        // Online/Offline menus pull live /ppp/active (status + session data usage).
        if (in_array($scope, ['online', 'offline'], true)) {
            $liveSync = $this->mikrotik->syncOnline();
        }

        $query = Customer::query()->with(['pop.manager', 'pop.subManager', 'package', 'area', 'billingCycle'])
            ->visibleTo($request->user())
            ->when($scope === 'all', fn ($q) => $q->where('status', '!=', 'closed'))
            ->when($scope === 'active', fn ($q) => $q->status('active'))
            ->when($scope === 'deactive', fn ($q) => $q->status(['deactive', 'disabled']))
            ->when($scope === 'expired', fn ($q) => $q->status('expired'))
            ->when($scope === 'closed', fn ($q) => $q->status('closed'))
            ->when($scope === 'pending', fn ($q) => $q->status('pending'))
            ->when($scope === 'new-join', fn ($q) => $q->where('created_at', '>=', now()->subDays(30))->where('status', '!=', 'closed'))
            ->when($scope === 'online', fn ($q) => $q->status('active')->where('is_online', true))
            ->when($scope === 'offline', fn ($q) => $q->status('active')->where('is_online', false))
            ->filter($filters);

        $sort = in_array($request->input('sort'), ['cid', 'username', 'name', 'expire_date', 'created_at'], true) ? $request->input('sort') : 'id';
        $customers = $query->orderBy($sort, $sort === 'created_at' || $sort === 'id' ? 'desc' : 'asc')
            ->paginate((int) min(max($request->integer('per_page', 25), 10), 200))->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'scope' => $scope,
            'title' => self::SCOPES[$scope] ?? 'Customers',
            'filters' => $filters,
            'liveSync' => $liveSync,
            'pops' => $this->visiblePops(),
            'managers' => $this->managers(),
            'packages' => Package::query()->visibleTo($request->user())->orderBy('name')->get(),
            'cycles' => BillingCycle::query()->get(),
            'areas' => Area::query()->whereIn('pop_id', $request->user()->allowedPopIds())->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('customers.form', $this->formData(new Customer(['status' => 'pending'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        abort_unless($request->user()->isAdmin() || in_array((int) $data['pop_id'], $request->user()->allowedPopIds(), true), 403);
        $result = $this->customers->create($data, $request->user()->id);

        return $this->withRouter(
            redirect()->route('customers.show', $result['customer']),
            "Customer {$result['customer']->username} created (CID {$result['customer']->cid}).",
            $result['router'],
        );
    }

    public function show(Customer $customer): View
    {
        $this->authorizeCustomer($customer);
        $this->mikrotik->syncCustomerSession($customer);
        $customer->refresh()->load(['pop.manager', 'pop.subManager', 'package', 'area', 'zone', 'subZone', 'billingCycle', 'router', 'creator', 'payments' => fn ($q) => $q->limit(20), 'activities.user', 'invoices' => fn ($q) => $q->limit(10)]);
        $portalUser = User::query()->where('customer_id', $customer->id)->where('role', User::ROLE_CUSTOMER)->first();
        $usageChart = $this->usage->chart($customer);

        return view('customers.show', compact('customer', 'portalUser', 'usageChart'));
    }

    /** Live JSON for the customer usage charts (polls MikroTik + appends a sample). */
    public function usageLive(Customer $customer): JsonResponse
    {
        $this->authorizeCustomer($customer);
        $sync = $this->mikrotik->syncCustomerSession($customer);
        $customer->refresh();
        $hours = (int) min(max(request()->integer('hours', 2), 1), CustomerUsageService::RETENTION_HOURS);

        return response()->json([
            'ok' => $sync['ok'],
            'message' => $sync['message'],
            'chart' => $this->usage->chart($customer, $hours),
        ]);
    }

    /** Create (or re-enable) the customer's self-service portal login. */
    public function enablePortal(Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $result = $this->portal->ensureFor($customer);
        $msg = $result['created']
            ? "Portal login created. Username: {$result['user']->username}  Temporary password: {$result['password']}"
            : 'Portal account already exists and was refreshed.';
        $customer->logActivity('Portal enabled', $result['created'] ? 'New login created' : 'Existing login refreshed');

        return back()->with('success', $msg);
    }

    public function resetPortalPassword(Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $password = $this->portal->resetPassword($customer);
        $customer->logActivity('Portal password reset');

        return back()->with('success', "New portal password for {$customer->username}: {$password}");
    }

    public function edit(Customer $customer): View
    {
        $this->authorizeCustomer($customer);

        return view('customers.form', $this->formData($customer));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $data = $this->validated($request, $customer);
        abort_unless($request->user()->isAdmin() || in_array((int) $data['pop_id'], $request->user()->allowedPopIds(), true), 403);
        $router = $this->customers->update($customer, $data);

        return $this->withRouter(redirect()->route('customers.show', $customer), 'Customer updated.', $router);
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $router = $this->customers->delete($customer);

        return $this->withRouter(redirect()->route('customers.index'), "Customer {$customer->username} deleted.", $router);
    }

    public function status(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $data = $request->validate([
            'action' => ['required', Rule::in(['enable', 'disable', 'deactivate', 'reactivate', 'close', 'restore'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            $router = $this->customers->changeStatus($customer, $data['action'], $data['remarks'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->withRouter(back(), "Customer {$customer->username}: {$data['action']} done (status {$customer->refresh()->status}).", $router);
    }

    public function recharge(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        try {
            $result = $this->billing->rechargeFromBalance($customer, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $this->withRouter(back(), "Recharged {$customer->username}; valid until ".$customer->refresh()->expire_date?->format('d M Y').'.', $result['router']);
    }

    public function resync(Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $router = app(\App\Services\MikrotikService::class)->sync($customer);

        return $router['ok']
            ? back()->with('success', $router['skipped'] ? $router['message'] : "{$customer->username} synced to router.")
            : back()->with('error', $router['message']);
    }

    public function kick(Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $router = app(\App\Services\MikrotikService::class)->kick($customer);

        return $router['ok'] ? back()->with('success', 'Active session dropped; customer will reconnect.') : back()->with('error', $router['message']);
    }

    /** Bulk approve / delete for the pending list. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);
        $query = Customer::query()->visibleTo($request->user())->status('pending')->whereIn('id', $data['ids']);
        if ($data['action'] === 'delete') {
            abort_unless($request->user()->isAdmin(), 403);
        }
        $done = 0;
        $failed = [];
        foreach ($query->get() as $customer) {
            $r = $data['action'] === 'approve' ? $this->customers->approve($customer) : $this->customers->delete($customer);
            $done++;
            if (! $r['ok']) {
                $failed[] = $customer->username;
            }
        }
        $redirect = back()->with('success', "$done customer(s) {$data['action']}d.");

        return $failed ? $redirect->with('warning', 'Router sync failed for: '.implode(', ', $failed)) : $redirect;
    }

    public function packageChangeForm(Request $request): View
    {
        $filters = $request->only(['pop', 'area', 'billing_cycle', 'state', 'package']);
        $searched = $request->filled('pop');
        $customers = collect();
        if ($searched) {
            $by = $request->input('type');
            $value = trim((string) $request->input('value'));
            $customers = Customer::query()->with(['package', 'pop'])->visibleTo($request->user())->filter($filters)
                ->when($value !== '' && in_array($by, ['username', 'cid', 'name', 'contact'], true), fn ($q) => $q->filter([$by => $value]))
                ->orderBy('username')->limit(500)->get();
        }

        return view('customers.package-change', [
            'customers' => $customers, 'searched' => $searched, 'filters' => $filters,
            'pops' => $this->visiblePops(), 'packages' => Package::query()->visibleTo($request->user())->orderBy('name')->get(),
            'cycles' => BillingCycle::query()->get(),
            'areas' => Area::query()->whereIn('pop_id', $request->user()->allowedPopIds())->orderBy('name')->get(),
        ]);
    }

    public function packageChange(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'exists:packages,id'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'update_price' => ['nullable', 'boolean'],
        ]);
        $changed = 0;
        $failed = [];
        foreach (Customer::query()->visibleTo($request->user())->whereIn('id', $data['ids'])->get() as $customer) {
            $r = $this->customers->changePackage($customer, (int) $data['package_id'], $request->boolean('update_price', true));
            $changed++;
            if (! $r['ok']) {
                $failed[] = $customer->username;
            }
        }
        $redirect = redirect()->route('package-change')->with('success', "Package changed for $changed customer(s).");

        return $failed ? $redirect->with('warning', 'Router sync failed for: '.implode(', ', $failed)) : $redirect;
    }

    private function formData(Customer $customer): array
    {
        $user = auth()->user();

        return [
            'customer' => $customer,
            'pops' => $this->visiblePops(),
            'packages' => Package::query()->visibleTo(auth()->user())->where('is_active', true)->orderBy('name')->get(),
            'cycles' => BillingCycle::query()->get(),
            'areas' => Area::query()->whereIn('pop_id', $user->allowedPopIds())->orderBy('name')->get(),
            'zones' => Zone::query()->orderBy('name')->get(),
            'subZones' => SubZone::query()->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._@-]+$/', Rule::unique('customers', 'username')->ignore($customer?->id)],
            'pppoe_password' => ['required', 'string', 'max:100'],
            'pop_id' => ['required', 'exists:pops,id'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'package_id' => ['required', 'exists:packages,id'],
            'billing_cycle_id' => ['nullable', 'exists:billing_cycles,id'],
            'expire_date' => ['nullable', 'date'],
            'bill_amount' => ['nullable', 'numeric', 'min:0'],
            'is_paid' => ['nullable', 'boolean'],
            'is_vip' => ['nullable', 'boolean'],
            'is_listed' => ['nullable', 'boolean'],
            'installation_charge' => ['nullable', 'numeric', 'min:0'],
            'zone_id' => ['nullable', 'exists:zones,id'],
            'sub_zone_id' => ['nullable', 'exists:sub_zones,id'],
            'is_static_ip' => ['nullable', 'boolean'],
            'static_ip' => ['nullable', 'required_if:is_static_ip,1', 'ip'],
            'ipv6' => ['nullable', 'string', 'max:64'],
            'mac_binding' => ['nullable', 'boolean'],
            'mac' => ['nullable', 'string', 'max:32'],
            'distribution_point' => ['nullable', 'string', 'max:100'],
            'connection_type' => ['nullable', 'string', 'max:40'],
            'customer_type' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:100'],
            'dob' => ['nullable', 'date'],
            'father_name' => ['required', 'string', 'max:150'],
            'mother_name' => ['required', 'string', 'max:150'],
            'national_id' => ['required', 'string', 'max:40'],
            'passport_no' => ['nullable', 'string', 'max:40'],
            'contact_no' => ['required', 'string', 'max:30'],
            'other_contact' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'division' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'upazila' => ['required', 'string', 'max:100'],
            'thana' => ['required', 'string', 'max:100'],
            'union_area' => ['nullable', 'string', 'max:100'],
            'block_sector' => ['nullable', 'string', 'max:100'],
            'road_village' => ['nullable', 'string', 'max:100'],
            'road_no' => ['nullable', 'string', 'max:50'],
            'building_name' => ['nullable', 'string', 'max:100'],
            'building_no' => ['nullable', 'string', 'max:50'],
            'flat_no' => ['nullable', 'string', 'max:50'],
            'box' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        foreach (['is_paid', 'is_static_ip', 'mac_binding', 'is_vip', 'is_listed'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        if (! $request->has('is_listed')) {
            $data['is_listed'] = true;
        }
        if (! $data['is_static_ip']) {
            $data['static_ip'] = null;
        }
        if ($data['area_id'] ?? null) {
            abort_unless(Area::query()->where('id', $data['area_id'])->where('pop_id', $data['pop_id'])->exists(), 422, 'Area does not belong to the selected POP.');
        }
        if ($customer === null) {
            $data['status'] = 'pending'; // new connections wait for approval
        }

        return $data;
    }
}
