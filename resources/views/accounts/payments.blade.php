@extends('layouts.app')
@section('title', $title)

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" action="{{ route($route) }}" class="row g-2">
        <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">POP</label><select name="pop_id" class="form-select form-select-sm"><option value="">All</option>@foreach($pops as $p)<option value="{{ $p->id }}" @selected(request('pop_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Collected by</label><select name="collector" class="form-select form-select-sm"><option value="">All</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected(request('collector') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        @unless($fixedType)
        <div class="col-md-2"><label class="form-label small">Type</label><select name="type" class="form-select form-select-sm"><option value="">All</option>@foreach(['cash', 'bkash', 'nagad', 'bank', 'adjustment'] as $t)<option value="{{ $t }}" @selected(request('type') == $t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
        @endunless
        <div class="col-md-2"><label class="form-label small">Customer</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Username / CID"></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">Filter</button> <a href="{{ route($route) }}" class="btn btn-outline-secondary btn-sm">Reset</a> <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="card-header">Total: <strong>{{ number_format((float) $total, 2) }}</strong></div>
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>POP</th><th>Type</th><th>TrxID</th><th>Collected by</th><th>Remarks</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr><td>{{ $p->invoice_no }}</td><td>{{ $p->paid_on->format('d M Y') }}</td><td>{{ $p->customer?->username }}</td><td>{{ $p->pop?->name }}</td><td>{{ ucfirst($p->type) }}{{ $p->is_otc ? ' (OTC)' : '' }}</td><td>{{ $p->trx_id }}</td><td>{{ $p->collector?->name }}</td><td>{{ $p->remarks }}</td><td class="text-end">{{ number_format((float) $p->amount, 2) }}</td></tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted">No payments.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($payments->hasPages())<div class="card-footer">{{ $payments->links() }}</div>@endif
</div>
@endsection
