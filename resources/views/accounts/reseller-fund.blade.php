@extends('layouts.app')
@section('title', 'Send Money to Reseller')

@section('content')
<div class="card shadow-sm mb-3 no-print">
    <div class="card-header"><i class="bi bi-send"></i> Send money to reseller</div>
    <div class="card-body">
        <form method="post" action="{{ route('reseller-fund.store') }}" class="row g-2" id="resellerFundForm">
            @csrf
            <div class="col-md-3">
                <label class="form-label small">Reseller *</label>
                <select name="reseller_id" id="fundReseller" class="form-select form-select-sm" required>
                    <option value="">Select reseller…</option>
                    @foreach($resellers as $r)
                        <option value="{{ $r->id }}"
                                data-pops='@json($r->subPops->map(fn ($p) => ["id" => $p->id, "name" => $p->name, "balance" => (float) $p->balance])->values())'
                                data-balance="{{ (float) $r->balance }}"
                                @selected(old('reseller_id') == $r->id)>
                            {{ $r->name }} (wallet {{ number_format((float) $r->balance, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Their POP *</label>
                <select name="pop_id" id="fundPop" class="form-select form-select-sm" required disabled>
                    <option value="">Select reseller first…</option>
                </select>
                <div class="form-text" id="fundPopHint">Money credits this POP balance (used for customer recharge).</div>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Amount *</label>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Note</label>
                <input name="note" value="{{ old('note') }}" class="form-control form-control-sm" placeholder="Cash / bkash / bank ref">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button class="btn btn-primary btn-sm w-100">Send</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" action="{{ route('reseller-fund.index') }}" class="row g-2">
        <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label small">Reseller</label>
            <select name="reseller_id" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($resellers as $r)<option value="{{ $r->id }}" @selected(request('reseller_id') == $r->id)>{{ $r->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3"><label class="form-label small">POP</label>
            <select name="pop_id" class="form-select form-select-sm">
                <option value="">All</option>
                @foreach($pops as $p)<option value="{{ $p->id }}" @selected(request('pop_id') == $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end gap-1">
            <button class="btn btn-primary btn-sm">Filter</button>
            <a href="{{ route('reseller-fund.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Reseller fund report</span>
        <strong>Total sent: {{ number_format((float) $total, 2) }}</strong>
    </div>
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Date</th><th>Reseller</th><th>POP</th><th>Note</th><th>By</th><th class="text-end">Amount</th><th class="text-end">POP balance after</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
            <tr>
                <td>{{ $l->created_at->format('d M Y H:i') }}</td>
                <td>{{ $l->user?->name ?? '—' }}</td>
                <td>{{ $l->pop?->name ?? '—' }}</td>
                <td>{{ $l->note }}</td>
                <td>{{ $l->creator?->name }}</td>
                <td class="text-end text-success">{{ number_format((float) $l->amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $l->balance_after, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">No reseller transfers yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const reseller = document.getElementById('fundReseller');
    const pop = document.getElementById('fundPop');
    const hint = document.getElementById('fundPopHint');
    const selectedPop = @json(old('pop_id'));
    if (!reseller || !pop) return;

    function loadPops() {
        const opt = reseller.options[reseller.selectedIndex];
        pop.innerHTML = '';
        pop.disabled = true;
        if (!reseller.value || !opt) {
            pop.add(new Option('Select reseller first…', ''));
            if (hint) hint.textContent = 'Money credits this POP balance (used for customer recharge).';
            return;
        }
        let pops = [];
        try { pops = JSON.parse(opt.getAttribute('data-pops') || '[]'); } catch (e) { pops = []; }
        if (!pops.length) {
            pop.add(new Option('No POP assigned to this reseller', ''));
            if (hint) hint.textContent = 'Assign a POP to the reseller under Users first.';
            return;
        }
        pop.add(new Option('Select POP…', ''));
        pops.forEach(function (p) {
            const o = new Option(p.name + ' (bal ' + Number(p.balance).toFixed(2) + ')', String(p.id));
            if (selectedPop && String(selectedPop) === String(p.id)) o.selected = true;
            pop.add(o);
        });
        pop.disabled = false;
        const wallet = opt.getAttribute('data-balance') || '0';
        if (hint) hint.textContent = 'Reseller wallet total: ' + Number(wallet).toFixed(2) + '. Amount also adds to wallet.';
    }

    reseller.addEventListener('change', loadPops);
    loadPops();
})();
</script>
@endpush
