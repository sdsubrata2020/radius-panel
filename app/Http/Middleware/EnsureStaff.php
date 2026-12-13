<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Blocks customers from the staff admin panel. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->isCustomer()) {
            return redirect()->route('portal.home');
        }
        abort_unless($user?->isStaff(), 403, 'Staff access required.');

        return $next($request);
    }
}
