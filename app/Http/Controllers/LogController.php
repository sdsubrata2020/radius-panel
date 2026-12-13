<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Models\RadiusLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function loginAttempts(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $attempts = LoginAttempt::query()
            ->when($request->input('q'), fn ($q, $v) => $q->where('username', 'like', "%$v%")->orWhere('ip', 'like', "%$v%"))
            ->when($request->filled('success'), fn ($q) => $q->where('success', $request->boolean('success')))
            ->latest('id')->paginate(30)->withQueryString();

        return view('logs.logins', ['attempts' => $attempts]);
    }

    public function radiusLogs(Request $request): View
    {
        $logs = RadiusLog::query()
            ->when($request->input('q'), fn ($q, $v) => $q->where('username', 'like', "%$v%")->orWhere('message', 'like', "%$v%"))
            ->when($request->input('level'), fn ($q, $v) => $q->where('level', $v))
            ->latest('id')->paginate(30)->withQueryString();

        return view('logs.radius', ['logs' => $logs]);
    }
}
