<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin-only income & expense ledger. */
class LedgerController extends Controller
{
    public function index(Request $request, string $type): View
    {
        $entries = $this->query($request, $type)->with('creator')->latest('entry_date')->latest('id')->paginate(25)->withQueryString();

        return view('ledger.index', [
            'entries' => $entries, 'type' => $type, 'total' => (clone $this->query($request, $type))->sum('amount'),
        ]);
    }

    public function report(Request $request, string $type): View
    {
        $from = $request->input('from_date', now()->startOfMonth()->toDateString());
        $to = $request->input('to_date', now()->toDateString());
        $rows = LedgerEntry::query()->where('type', $type)->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
            ->select('category', DB::raw('count(*) as entries'), DB::raw('sum(amount) as total'))
            ->groupBy('category')->orderByDesc('total')->get();

        return view('ledger.report', ['rows' => $rows, 'type' => $type, 'from' => $from, 'to' => $to, 'grand' => (float) $rows->sum('total')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'entry_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        LedgerEntry::query()->create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', ucfirst($data['type']).' recorded.');
    }

    public function destroy(LedgerEntry $entry): RedirectResponse
    {
        $entry->delete();

        return back()->with('success', 'Entry deleted.');
    }

    private function query(Request $request, string $type)
    {
        return LedgerEntry::query()->where('type', $type)
            ->when($request->input('from_date'), fn ($q, $v) => $q->whereDate('entry_date', '>=', $v))
            ->when($request->input('to_date'), fn ($q, $v) => $q->whereDate('entry_date', '<=', $v))
            ->when($request->input('category'), fn ($q, $v) => $q->where('category', 'like', "%$v%"));
    }
}
