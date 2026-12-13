<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Pop;
use App\Models\User;
use App\Services\BillingService;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PopController extends Controller
{
    public function __construct(private BillingService $billing, private MikrotikService $mikrotik)
    {
    }

    public function index(Request $request): View
    {
        $pops = Pop::query()->with(['manager', 'subManager', 'areas'])->withCount('customers')
            ->whereIn('id', $request->user()->allowedPopIds())->orderBy('name')->paginate(25);

        return view('pops.index', [
            'pops' => $pops,
            'users' => User::query()->where('is_active', true)->whereIn('role', [User::ROLE_ADMIN, User::ROLE_RESELLER])->orderBy('name')->get(),
            'allPops' => $this->visiblePops(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Pop::query()->create($this->validated($request));

        return back()->with('success', 'POP created.');
    }

    public function update(Request $request, Pop $pop): RedirectResponse
    {
        $pop->update($this->validated($request));

        return back()->with('success', 'POP updated.');
    }

    public function toggle(Pop $pop): RedirectResponse
    {
        $pop->update(['is_active' => ! $pop->is_active]);

        return back()->with('success', "POP {$pop->name} ".($pop->is_active ? 'enabled' : 'disabled').'.');
    }

    public function recharge(Request $request, Pop $pop): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0', 'max:100000000'], 'remark' => ['nullable', 'string', 'max:255']]);
        $this->billing->topUpPop($pop, (float) $data['amount'], $data['remark'] ?? null, $request->user());

        return back()->with('success', 'Recharged '.number_format((float) $data['amount'], 2)." to {$pop->name}.");
    }

    /** Move commission from the signed-in user (or POP reseller) into the POP balance. */
    public function transfer(Request $request, Pop $pop): RedirectResponse
    {
        $this->authorizePop($pop);
        $data = $request->validate(['amount' => ['required', 'numeric', 'gt:0'], 'note' => ['nullable', 'string', 'max:255']]);
        $from = $request->user()->isAdmin() && $pop->sub_manager_id ? User::query()->find($pop->sub_manager_id) : $request->user();
        try {
            $this->billing->transferCommission($from, $pop, (float) $data['amount'], $data['note'] ?? null, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Commission transferred to POP balance.');
    }

    /** Push every customer of this POP to its router. */
    public function sync(Pop $pop): RedirectResponse
    {
        $this->authorizePop($pop);
        $ok = 0;
        $failed = 0;
        Customer::query()->where('pop_id', $pop->id)->where('status', '!=', 'closed')->with('package')->chunkById(100, function ($rows) use (&$ok, &$failed) {
            foreach ($rows as $customer) {
                $this->mikrotik->sync($customer)['ok'] ? $ok++ : $failed++;
            }
        });

        return back()->with($failed ? 'warning' : 'success', "Synced $ok customer(s) to router".($failed ? ", $failed failed (see Radius Logs)." : '.'));
    }

    public function storeArea(Request $request, Pop $pop): RedirectResponse
    {
        $this->authorizePop($pop);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $pop->areas()->firstOrCreate(['name' => $data['name']]);

        return back()->with('success', 'Area added.');
    }

    public function destroyArea(Area $area): RedirectResponse
    {
        $this->authorizePop($area->pop);
        $area->delete();

        return back()->with('success', 'Area removed.');
    }

    /** JSON list of areas for a POP (used by dependent dropdowns). */
    public function areas(Request $request): JsonResponse
    {
        $popId = $request->integer('pop_id');
        abort_unless(in_array($popId, $request->user()->allowedPopIds(), true), 403);

        return response()->json(Area::query()->where('pop_id', $popId)->orderBy('name')->get(['id', 'name']));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'sub_manager_id' => ['nullable', 'exists:users,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:30'],
        ]);
        $data['sms_enabled'] = $request->boolean('sms_enabled');

        return $data;
    }
}
