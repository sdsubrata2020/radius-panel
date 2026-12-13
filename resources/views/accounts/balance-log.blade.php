@extends('layouts.app')
@section('title', $title)

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" action="{{ route($route) }}" class="row g-2">
        <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">POP</label><select name="pop_id" class="form-select form-select-sm"><option value="">All</option>@foreach($pops as $p)<option value="{{ $p->id }}" @selected(request('pop_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        @if($types)
        <div class="col-md-2"><label class="form-label small">Type</label><select name="log_type" class="form-select form-select-sm"><option value="">All</option>@foreach($types as $t)<option value="{{ $t }}" @selected(request('log_type') == $t)>{{ str_replace('_', ' ', ucfirst($t)) }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-2"><label class="form-label small">Username</label><input name="username" value="{{ request('username') }}" class="form-control form-control-sm"></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">Filter</button> <a href="{{ route($route) }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
    </form>
</div></div>

<div class="card shadow-sm">
    @isset($total)<div class="card-header">Total: <strong>{{ number_format((float) $total, 2) }}</strong></div>@endisset
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Date</th><th>POP</th><th>Reseller</th><th>Type</th><th>Username</th><th>Note</th><th>By</th><th class="text-end">Amount</th><th class="text-end">Balance after</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
            <tr><td>{{ $l->created_at->format('d M Y H:i') }}</td><td>{{ $l->pop?->name }}</td><td>{{ $l->user?->name ?? '—' }}</td><td>{{ str_replace('_', ' ', ucfirst($l->log_type)) }}</td><td>{{ $l->username }}</td><td>{{ $l->note }}</td><td>{{ $l->creator?->name }}</td>
                <td class="text-end {{ $l->amount < 0 ? 'text-danger' : 'text-success' }}">{{ number_format((float) $l->amount, 2) }}</td><td class="text-end">{{ number_format((float) $l->balance_after, 2) }}</td></tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted">No records.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
</div>
@endsection
