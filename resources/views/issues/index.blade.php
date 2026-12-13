@extends('layouts.app')
@section('title', 'Payment Issues')

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-header" data-bs-toggle="collapse" data-bs-target="#addIssue" role="button"><i class="bi bi-plus-circle"></i> Log payment issue</div>
    <div class="collapse show" id="addIssue"><div class="card-body">
        <form method="post" action="{{ route('issues.store') }}" enctype="multipart/form-data" class="row g-2">@csrf
            <div class="col-md-2"><label class="form-label small">Type *</label><select name="type" class="form-select form-select-sm" required>@foreach(['wrong_payment' => 'Wrong payment', 'transfer' => 'Transfer', 'refund' => 'Refund', 'duplicate' => 'Duplicate', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small">Customer CID *</label><input name="cid" value="{{ old('cid') }}" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><label class="form-label small">Transfer to CID</label><input name="transfer_cid" value="{{ old('transfer_cid') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">Amount *</label><input type="number" step="0.01" min="0" name="amount" value="{{ old('amount') }}" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><label class="form-label small">TrxID</label><input name="trx_id" value="{{ old('trx_id') }}" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">Trx type</label><input name="trx_type" value="{{ old('trx_type') }}" class="form-control form-control-sm" placeholder="bkash/nagad"></div>
            <div class="col-md-2"><label class="form-label small">Days</label><input type="number" min="0" name="days" value="{{ old('days') }}" class="form-control form-control-sm"></div>
            <div class="col-md-6"><label class="form-label small">Description</label><input name="description" value="{{ old('description') }}" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label small">Attachment</label><input type="file" name="attachment" class="form-control form-control-sm"></div>
            <div class="col-12"><button class="btn btn-primary btn-sm">Submit</button></div>
        </form>
    </div></div></div>

<div class="card shadow-sm">
    <div class="card-header"><form method="get" class="d-flex gap-2 no-print"><select name="status" class="form-select form-select-sm w-auto"><option value="">All statuses</option>@foreach(['open', 'in_progress', 'resolved', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') == $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>@endforeach</select><button class="btn btn-sm btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Customer</th><th>Transfer to</th><th class="text-end">Amount</th><th>TrxID</th><th>Status</th><th>Description</th><th class="no-print">Update</th></tr></thead>
        <tbody>
        @forelse($issues as $i)
            <tr><td>{{ $i->id }}</td><td>{{ $i->created_at->format('d M Y') }}</td><td>{{ str_replace('_', ' ', ucfirst($i->type)) }}</td><td>{{ $i->customer?->username }}</td><td>{{ $i->transferCustomer?->username }}</td><td class="text-end">{{ number_format((float) $i->amount, 2) }}</td><td>{{ $i->trx_id }}</td>
                <td><span class="badge text-bg-{{ ['open' => 'warning', 'in_progress' => 'info', 'resolved' => 'success', 'rejected' => 'secondary'][$i->status] ?? 'light' }}">{{ str_replace('_', ' ', ucfirst($i->status)) }}</span></td>
                <td>{{ $i->description }}<div class="small text-muted">{{ $i->remarks }}</div></td>
                <td class="no-print">
                    <form method="post" action="{{ route('issues.update', $i) }}" class="d-flex gap-1">@csrf @method('PUT')
                        <select name="status" class="form-select form-select-sm w-auto">@foreach(['open', 'in_progress', 'resolved', 'rejected'] as $s)<option value="{{ $s }}" @selected($i->status == $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>@endforeach</select>
                        <input name="remarks" class="form-control form-control-sm" placeholder="Remarks" value="{{ $i->remarks }}">
                        <button class="btn btn-sm btn-primary">Save</button>
                    </form>
                    @if(auth()->user()->isAdmin())
                        <form method="post" action="{{ route('issues.destroy', $i) }}" class="mt-1" onsubmit="return confirm('Delete issue?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="10" class="text-center text-muted">No issues.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($issues->hasPages())<div class="card-footer">{{ $issues->links() }}</div>@endif
</div>
@endsection
