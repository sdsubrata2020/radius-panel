<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Illuminate\Validation\Rules\Password;

/** Self-service portal for role=customer. */
class PortalController extends Controller
{
    public function home(Request $request): View
    {
        $customer = $request->user()->customer()->with(['package', 'pop', 'area', 'billingCycle'])->firstOrFail();
        $payments = $customer->payments()->limit(20)->get();

        return view('portal.home', compact('customer', 'payments'));
    }

    public function showPassword(): View
    {
        return view('portal.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }
        $user->password = $data['password'];
        $user->save();

        return back()->with('success', 'Password updated.');
    }
}
