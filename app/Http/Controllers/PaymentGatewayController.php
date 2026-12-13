<?php

namespace App\Http\Controllers;

use App\Models\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    public function index(): View
    {
        return view('payments.gateways.index', ['gateways' => PaymentGateway::query()->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'driver' => ['required', Rule::in(['bkash', 'nagad', 'ssl', 'rocket', 'other'])],
            'is_active' => ['nullable', 'boolean'],
            'credentials' => ['nullable', 'string'],
        ]);
        $creds = [];
        if (! empty($data['credentials'])) {
            $decoded = json_decode($data['credentials'], true);
            $creds = is_array($decoded) ? $decoded : ['raw' => $data['credentials']];
        }
        PaymentGateway::query()->create([
            'name' => $data['name'],
            'driver' => $data['driver'],
            'is_active' => $request->boolean('is_active'),
            'credentials' => $creds,
        ]);

        return back()->with('success', 'Gateway saved.');
    }

    public function update(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'driver' => ['required', Rule::in(['bkash', 'nagad', 'ssl', 'rocket', 'other'])],
            'is_active' => ['nullable', 'boolean'],
            'credentials' => ['nullable', 'string'],
        ]);
        if (! empty($data['credentials'])) {
            $decoded = json_decode($data['credentials'], true);
            $gateway->credentials = is_array($decoded) ? $decoded : ['raw' => $data['credentials']];
        }
        $gateway->fill([
            'name' => $data['name'],
            'driver' => $data['driver'],
            'is_active' => $request->boolean('is_active'),
        ])->save();

        return back()->with('success', 'Gateway updated.');
    }

    public function destroy(PaymentGateway $gateway): RedirectResponse
    {
        $gateway->delete();

        return back()->with('success', 'Gateway removed.');
    }
}