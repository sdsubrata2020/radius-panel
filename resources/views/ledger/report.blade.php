@extends('layouts.app')
@section('title', ($type === 'income' ? 'Income' : 'Expense').' Report')

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-2"><input type="date" name="from_date" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><input type="date" name="to_date" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Generate</button> <button type="button" class="btn btn-sm btn-outline-dark" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="card-header">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} - {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</div>
    <table class="table table-sm mb-0">
        <thead><tr><th>Category</th><th class="text-end">Entries</th><th class="text-end">Total</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr><td>{{ $r->category ?: 'Uncategorised' }}</td><td class="text-end">{{ $r->entries }}</td><td class="text-end">{{ number_format((float) $r->total, 2) }}</td></tr>
        @empty
            <tr><td colspan="3" class="text-center text-muted">No data for this period.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><th colspan="2">Grand total</th><th class="text-end">{{ number_format($grand, 2) }}</th></tr></tfoot>
    </table>
</div>
@endsection
