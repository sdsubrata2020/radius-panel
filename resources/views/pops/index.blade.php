@extends('layouts.app')
@section('title', 'POP / Zones')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp

@if($isAdmin)
<div class="card shadow-sm mb-3 no-print"><div class="card-header" data-bs-toggle="collapse" data-bs-target="#addPop" role="button"><i class="bi bi-plus-circle"></i> Add POP</div>
    <div class="collapse" id="addPop"><div class="card-body">
        <form method="post" action="{{ route('pops.store') }}" class="row g-2">
            @csrf
            @include('pops._fields', ['pop' => new \App\Models\Pop(), 'users' => $users])
            <div class="col-12"><button class="btn btn-primary btn-sm">Create POP</button></div>
        </form>
    </div></div></div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Name</th><th>Admin</th><th>Reseller</th><th>Contact</th><th class="text-end">Customers</th><th class="text-end">Balance</th><th>Status</th><th class="no-print">Actions</th></tr></thead>
        <tbody>
        @forelse($pops as $pop)
            <tr>
                <td>{{ $pop->name }}<div class="small text-muted">{{ $pop->location }}</div></td>
                <td>{{ $pop->manager?->name ?? '-' }}</td>
                <td>{{ $pop->subManager?->name ?? '-' }}</td>
                <td>{{ $pop->contact }}</td>
                <td class="text-end">{{ $pop->customers_count }}</td>
                <td class="text-end">{{ number_format((float) $pop->balance, 2) }}</td>
                <td><span class="badge text-bg-{{ $pop->is_active ? 'success' : 'secondary' }}">{{ $pop->is_active ? 'Active' : 'Disabled' }}</span></td>
                <td class="no-print actions">
                    <div class="d-flex flex-wrap gap-1">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#detail{{ $pop->id }}">Manage</button>
                        <form method="post" action="{{ route('pops.sync', $pop) }}" onsubmit="return confirm('Push all customers of {{ $pop->name }} to the router?')">@csrf<button class="btn btn-sm btn-outline-info" title="Push all customers to MikroTik"><i class="bi bi-arrow-repeat"></i> Sync</button></form>
                        @if($isAdmin)
                            <form method="post" action="{{ route('pops.toggle', $pop) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $pop->is_active ? 'Disable' : 'Enable' }}</button></form>
                        @endif
                    </div>
                </td>
            </tr>
            <tr class="collapse" id="detail{{ $pop->id }}"><td colspan="8" class="bg-light">
                <div class="row g-3">
                    @if($isAdmin)
                    <div class="col-lg-6"><strong>Edit POP</strong>
                        <form method="post" action="{{ route('pops.update', $pop) }}" class="row g-2 mt-1">@csrf @method('PUT')
                            @include('pops._fields', ['pop' => $pop, 'users' => $users])
                            <div class="col-12"><button class="btn btn-sm btn-primary">Save</button></div>
                        </form>
                        <strong class="d-block mt-3">Recharge balance</strong>
                        <form method="post" action="{{ route('pops.recharge', $pop) }}" class="row g-2 mt-1">@csrf
                            <div class="col-5"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount" required></div>
                            <div class="col-5"><input name="remark" class="form-control form-control-sm" placeholder="Remark"></div>
                            <div class="col-2"><button class="btn btn-sm btn-success">Add</button></div>
                        </form>
                    </div>
                    @endif
                    <div class="col-lg-6">
                        <strong>Areas</strong>
                        <ul class="list-inline mt-1">
                            @forelse($pop->areas as $area)
                                <li class="list-inline-item mb-1"><form method="post" action="{{ route('areas.destroy', $area) }}" class="d-inline" onsubmit="return confirm('Remove area {{ $area->name }}?')">@csrf @method('DELETE')<span class="badge text-bg-light border">{{ $area->name }} <button class="btn btn-sm p-0 border-0 text-danger" title="Remove">&times;</button></span></form></li>
                            @empty
                                <li class="text-muted small">No areas.</li>
                            @endforelse
                        </ul>
                        <form method="post" action="{{ route('areas.store', $pop) }}" class="d-flex gap-2">@csrf
                            <input name="name" class="form-control form-control-sm" placeholder="New area name" required><button class="btn btn-sm btn-outline-primary">Add area</button>
                        </form>

                        <strong class="d-block mt-3">Transfer commission to POP balance</strong>
                        <form method="post" action="{{ route('pops.transfer', $pop) }}" class="row g-2 mt-1">@csrf
                            <div class="col-5"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount" required></div>
                            <div class="col-5"><input name="note" class="form-control form-control-sm" placeholder="Note"></div>
                            <div class="col-2"><button class="btn btn-sm btn-warning">Transfer</button></div>
                        </form>
                    </div>
                </div>
            </td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted">No POPs.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($pops->hasPages())<div class="card-footer">{{ $pops->links() }}</div>@endif
</div>
@endsection
