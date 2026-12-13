<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Onu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnuController extends Controller
{
    public function index(Request $request): View
    {
        $onus = Onu::query()->with('customer')
            ->when($request->user()->isAdmin() === false, fn ($q) => $q->whereHas('customer', fn ($c) => $c->visibleTo($request->user())))
            ->when($request->input('q'), fn ($q, $v) => $q->where(fn ($w) => $w->where('olt_name', 'like', "%$v%")->orWhere('mac', 'like', "%$v%")
                ->orWhereHas('customer', fn ($c) => $c->where('username', 'like', "%$v%"))))
            ->latest('id')->paginate(25)->withQueryString();

        return view('onus.index', ['onus' => $onus]);
    }

    public function store(Request $request): RedirectResponse
    {
        Onu::query()->create($this->validated($request));

        return back()->with('success', 'ONU saved.');
    }

    public function update(Request $request, Onu $onu): RedirectResponse
    {
        $onu->update($this->validated($request));

        return back()->with('success', 'ONU updated.');
    }

    public function destroy(Onu $onu): RedirectResponse
    {
        $onu->delete();

        return back()->with('success', 'ONU deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'username' => ['nullable', 'string', 'exists:customers,username'],
            'olt_name' => ['required', 'string', 'max:100'],
            'olt_address' => ['nullable', 'string', 'max:100'],
            'onu_id' => ['nullable', 'string', 'max:30'],
            'mac' => ['nullable', 'string', 'max:32'],
            'vlan' => ['nullable', 'integer', 'min:1', 'max:4094'],
            'interface' => ['nullable', 'string', 'max:100'],
            'laser_power' => ['nullable', 'numeric', 'between:-60,10'],
        ]);
        $customer = isset($data['username']) ? Customer::query()->visibleTo($request->user())->where('username', $data['username'])->firstOrFail() : null;
        unset($data['username']);
        $data['customer_id'] = $customer?->id;
        $data['polled_at'] = now();

        return $data;
    }
}
