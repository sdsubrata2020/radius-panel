@extends('layouts.app')
@section('title', $type === 'income' ? 'View Income' : 'View Expense')

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-2"><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><input name="category" value="{{ request('category') }}" class="form-control form-control-sm" placeholder="Category"></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button></div>
    </form>
    <form method="post" action="{{ route('ledger.store') }}" class="row g-2 border-top pt-3">@csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="col-md-2"><input type="date" name="entry_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><input name="category" class="form-control form-control-sm" placeholder="Category"></div>
        <div class="col-md-2"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount" required></div>
        <div class="col-md-3"><input name="note" class="form-control form-control-sm" placeholder="Note"></div>
        <div class="col-md-2"><button class="btn btn-sm btn-success w-100">Add {{ $type }}</button></div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="card-header">Total: <strong>{{ number_format((float) $total, 2) }}</strong></div>
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Date</th><th>Category</th><th>Note</th><th>By</th><th class="text-end">Amount</th><th class="no-print"></th></tr></thead>
        <tbody>
        @forelse($entries as $e)
            <tr><td>{{ $e->entry_date->format('d M Y') }}</td><td>{{ $e->category }}</td><td>{{ $e->note }}</td><td>{{ $e->creator?->name }}</td><td class="text-end">{{ number_format((float) $e->amount, 2) }}</td>
                <td class="no-print"><form method="post" action="{{ route('ledger.destroy', $e) }}" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">No entries.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($entries->hasPages())<div class="card-footer">{{ $entries->links() }}</div>@endif
</div>
@endsection
