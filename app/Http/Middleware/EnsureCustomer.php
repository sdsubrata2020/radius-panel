<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Customer portal only. */
class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->isStaff()) {
            return redirect()->route('dashboard');
        }
        abort_unless($user?->isCustomer() && $user->customer_id, 403, 'Customer portal access required.');

        return $next($request);
    }
}
