<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Pop;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /** Abort with 403 when a reseller touches a customer outside their POPs. */
    protected function authorizeCustomer(Customer $customer): void
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || in_array($customer->pop_id, $user->allowedPopIds(), true), 403, 'Forbidden');
    }

    protected function authorizePop(Pop $pop): void
    {
        $user = auth()->user();
        abort_unless($user->isAdmin() || in_array($pop->id, $user->allowedPopIds(), true), 403, 'Forbidden');
    }

    /** POPs the current user may see, for filter dropdowns. */
    protected function visiblePops()
    {
        return Pop::query()->whereIn('id', auth()->user()->allowedPopIds())->orderBy('name')->get();
    }

    protected function managers()
    {
        return User::query()->whereIn('role', [User::ROLE_ADMIN, User::ROLE_RESELLER])->orderBy('name')->get();
    }

    /** Flash a MikroTik result: success when ok, warning when the router could not be reached. */
    protected function withRouter(RedirectResponse $redirect, string $message, array $router): RedirectResponse
    {
        $redirect->with('success', $message);
        if (! $router['ok']) {
            $redirect->with('warning', $router['message']);
        }

        return $redirect;
    }
}
