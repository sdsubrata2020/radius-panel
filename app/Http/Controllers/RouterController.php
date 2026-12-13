<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\EventLog;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Zone;
use App\Services\MikrotikService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** MikroTik router management (manager only). */
class RouterController extends Controller
{
    public function __construct(private MikrotikService $mikrotik)
    {
    }

    public function index(): View
    {
        return view('routers.index', [
            'routers' => Router::query()->with(['pop', 'zone'])->withCount('customers')->orderBy('name')->get(),
            'pops' => Pop::query()->orderBy('name')->get(),
            'zones' => Zone::query()->orderBy('name')->get(),
            'driver' => config('mikrotik.driver'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);
        $router = Router::query()->create($data);
        EventLog::record('device', "Device {$router->name} added ({$router->device_type})");

        return back()->with('success', 'Device added. Use "Test" / Probe to verify the API connection.');
    }

    public function update(Request $request, Router $router): RedirectResponse
    {
        $data = $this->validated($request, false);
        if (($data['password'] ?? '') === '') {
            unset($data['password']); // keep the stored password when the field is left blank
        }
        $router->update($data);

        return back()->with('success', 'Router updated.');
    }

    public function destroy(Router $router): RedirectResponse
    {
        $router->delete();

        return back()->with('success', 'Router removed (customers keep their data).');
    }

    public function test(Router $router): RedirectResponse
    {
        $r = $this->mikrotik->testRouter($router);

        return back()->with($r['ok'] ? 'success' : 'error', $r['message']);
    }

    /** JSON: PPP profiles on this router (package form dropdown). */
    public function profiles(Router $router): JsonResponse
    {
        $r = $this->mikrotik->listProfiles($router);

        return response()->json($r, $r['ok'] ? 200 : 422);
    }

    /** Push all customers resolved to this router. */
    public function sync(Router $router): RedirectResponse
    {
        $ok = 0;
        $failed = 0;
        Customer::query()->with('package')->where('status', '!=', 'closed')
            ->where(fn ($q) => $q->where('router_id', $router->id)
                ->orWhere(fn ($w) => $router->pop_id ? $w->where('pop_id', $router->pop_id)->whereNull('router_id') : $w->whereNull('router_id')))
            ->chunkById(100, function ($rows) use (&$ok, &$failed) {
                foreach ($rows as $customer) {
                    $this->mikrotik->sync($customer)['ok'] ? $ok++ : $failed++;
                }
            });

        return back()->with($failed ? 'warning' : 'success', "Synced $ok customer(s)".($failed ? ", $failed failed (see Radius Logs)." : '.'));
    }

    public function syncOnline(): RedirectResponse
    {
        $r = $this->mikrotik->syncOnline();

        return back()->with($r['failed'] ? 'warning' : 'success', "Checked {$r['routers']} router(s): {$r['online']} online user(s)".($r['failed'] ? ", {$r['failed']} router(s) unreachable." : '.'));
    }

    private function validated(Request $request, bool $passwordRequired): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'device_type' => ['nullable', 'in:mikrotik,olt,switch,router'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'zone_id' => ['nullable', 'exists:zones,id'],
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'username' => ['required', 'string', 'max:100'],
            'password' => [$passwordRequired ? 'required' : 'nullable', 'string', 'max:255'],
            'expired_profile' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);
        $data['device_type'] = $data['device_type'] ?? 'mikrotik';
        $data['use_ssl'] = $request->boolean('use_ssl');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
