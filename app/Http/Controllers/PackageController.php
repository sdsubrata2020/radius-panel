<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\User;
use App\Services\MikrotikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function __construct(private MikrotikService $mikrotik)
    {
    }

    public function index(Request $request, bool $sub = false): View
    {
        $packages = Package::query()
            ->with(['reseller', 'router'])
            ->withCount('customers')
            ->visibleTo($request->user())
            ->where('is_sub_package', $sub)
            ->orderBy('name')
            ->paginate(25);

        return view('packages.index', [
            'packages' => $packages,
            'sub' => $sub,
            'resellers' => User::query()
                ->where('role', User::ROLE_RESELLER)
                ->where('is_active', true)
                ->with(['routers' => fn ($q) => $q->where('routers.is_active', true)->orderBy('name')])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $package = Package::query()->create($this->validated($request));
        $sync = $this->mikrotik->syncPackageProfile($package);

        return $this->withRouter(back(), "Package {$package->name} created (profile: {$package->mikrotikProfileName()}).", $sync);
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validated($request));
        $sync = $this->mikrotik->syncPackageProfile($package->fresh());

        return $this->withRouter(back(), 'Package updated.', $sync);
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->customers()->exists()) {
            return back()->with('error', 'Package is in use by customers; deactivate it instead.');
        }
        $package->delete();

        return back()->with('success', 'Package deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0'],
            'speed_mbps' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'reseller_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_RESELLER)],
            'router_id' => [
                'required',
                Rule::exists('routers', 'id')->where(function ($q) use ($request) {
                    $q->where('is_active', true)
                        ->whereIn('id', function ($sub) use ($request) {
                            $sub->select('router_id')
                                ->from('reseller_router')
                                ->where('user_id', (int) $request->input('reseller_id'));
                        });
                }),
            ],
            'mikrotik_profile' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._@+-]+$/'],
        ], [
            'reseller_id.required' => 'Select a reseller first.',
            'router_id.exists' => 'Select a MikroTik assigned to that reseller.',
        ]);
        $data['is_sub_package'] = $request->boolean('is_sub_package');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
