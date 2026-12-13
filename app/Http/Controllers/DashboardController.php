<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\EventLog;
use App\Models\Payment;
use App\Models\Pop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $customers = fn () => Customer::query()->visibleTo($user);

        $byStatus = $customers()->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');
        $stats = [
            'total' => $byStatus->sum(),
            'active' => (int) ($byStatus['active'] ?? 0),
            'expired' => (int) ($byStatus['expired'] ?? 0),
            'pending' => (int) ($byStatus['pending'] ?? 0),
            'disabled' => (int) (($byStatus['disabled'] ?? 0) + ($byStatus['deactive'] ?? 0)),
            'closed' => (int) ($byStatus['closed'] ?? 0),
            'online' => $customers()->where('is_online', true)->count(),
            'offline' => $customers()->whereNot('status', 'closed')->where('is_online', false)->count(),
            'due' => (float) $customers()->sum('due_amount'),
            'unpaid' => $customers()->where('is_paid', false)->whereNot('status', 'closed')->count(),
            'paid' => $customers()->where('is_paid', true)->where('status', 'active')->count(),
        ];

        $popIds = $user->allowedPopIds();
        $balance = $user->isAdmin() ? (float) Pop::query()->sum('balance') : (float) Pop::query()->whereIn('id', $popIds)->sum('balance');

        $todayCollection = (float) Payment::query()->whereIn('pop_id', $popIds)->whereDate('paid_on', now()->toDateString())->sum('amount');
        $monthCollection = (float) Payment::query()->whereIn('pop_id', $popIds)->whereMonth('paid_on', now()->month)->whereYear('paid_on', now()->year)->sum('amount');

        $popReport = Pop::query()->whereIn('id', $popIds)
            ->withCount([
                'customers as total',
                'customers as active_count' => fn ($q) => $q->where('status', 'active'),
                'customers as expired_count' => fn ($q) => $q->where('status', 'expired'),
                'customers as online_count' => fn ($q) => $q->where('is_online', true),
            ])->orderBy('name')->get();

        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $paid = Payment::query()->whereIn('pop_id', $popIds)->whereDate('paid_on', '>=', $days->first())
            ->select('paid_on', DB::raw('sum(amount) as total'))->groupBy('paid_on')->get()
            ->mapWithKeys(fn ($r) => [$r->paid_on->toDateString() => (float) $r->total]);
        $chart = ['labels' => $days->map(fn ($d) => substr($d, 5))->all(), 'values' => $days->map(fn ($d) => $paid[$d] ?? 0)->all()];

        $recentPayments = Payment::query()->with('customer')->whereIn('pop_id', $popIds)->latest('id')->limit(8)->get();
        $expiringSoon = $customers()->where('status', 'active')
            ->whereBetween('expire_date', [now()->toDateString(), now()->addDays(3)->toDateString()])->count();
        $events = EventLog::query()->with('user')->latest('id')->limit(12)->get();

        return view('dashboard', compact(
            'stats', 'balance', 'popReport', 'chart', 'recentPayments', 'expiringSoon',
            'todayCollection', 'monthCollection', 'events'
        ));
    }
}
