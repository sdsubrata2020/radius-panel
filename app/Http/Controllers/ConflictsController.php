<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Router;
use App\Services\MikrotikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConflictsController extends Controller
{
    public function __construct(private MikrotikService $mikrotik)
    {
    }

    public function index(Request $request): View
    {
        $routerId = $request->integer('router_id') ?: Router::query()->where('is_active', true)->value('id');
        $router = $routerId ? Router::query()->find($routerId) : null;
        $panel = collect();
        $onRouter = collect();
        $onlyPanel = $onlyRouter = $both = collect();
        $error = null;

        if ($router) {
            $panel = Customer::query()->where('router_id', $router->id)->pluck('username');
            if ($panel->isEmpty()) {
                $panel = Customer::query()->whereHas('pop', fn ($p) => $p->whereNotNull('zone_id'))->limit(500)->pluck('username');
            }
            $result = $this->mikrotik->listSecretNames($router);
            if (! $result['ok']) {
                $error = $result['message'];
            }
            $onRouter = collect($result['names']);
            $onlyPanel = $panel->diff($onRouter)->values();
            $onlyRouter = $onRouter->diff($panel)->values();
            $both = $panel->intersect($onRouter)->values();
        }

        return view('network.conflicts', [
            'routers' => Router::query()->orderBy('name')->get(),
            'router' => $router,
            'onlyPanel' => $onlyPanel,
            'onlyRouter' => $onlyRouter,
            'both' => $both,
            'error' => $error,
        ]);
    }

    public function push(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($customer);
        $router = $this->mikrotik->routerFor($customer);
        if ($router) {
            $customer->router_id = $router->id;
            $customer->save();
        }
        $router = $this->mikrotik->routerFor($customer);
        if ($router) {
            $customer->forceFill(['router_id' => $router->id])->save();
        }
        $result = $this->mikrotik->sync($customer->fresh());

        return back()->with($result['ok'] ? 'success' : 'warning', $result['message']);
    }
}