@extends('layouts.app')
@section('title', 'Device Manager')

@section('content')
<div class="alert alert-{{ $driver === 'fake' ? 'warning' : 'info' }} d-flex justify-content-between align-items-center">
    <span>API driver: <strong>{{ $driver }}</strong> @if($driver === 'fake')(in-memory test gateway)@else(RouterOS API)@endif — Probe = connection test</span>
    <form method="post" action="{{ route('routers.sync-online') }}">@csrf<button class="btn btn-sm btn-outline-dark"><i class="bi bi-arrow-repeat"></i> Refresh online users</button></form>
</div>

<div class="card shadow-sm mb-3"><div class="card-header" data-bs-toggle="collapse" data-bs-target="#addRouter" role="button"><i class="bi bi-plus-circle"></i> Add device</div>
    <div class="collapse {{ $routers->isEmpty() ? 'show' : '' }}" id="addRouter"><div class="card-body">
        <form method="post" action="{{ route('routers.store') }}" class="row g-2">@csrf
            @include('routers._fields', ['router' => new \App\Models\Router(['port' => 8728, 'is_active' => true, 'device_type' => 'mikrotik']), 'pops' => $pops, 'zones' => $zones, 'creating' => true])
            <div class="col-12"><button class="btn btn-primary btn-sm">Add device</button></div>
        </form>
    </div></div></div>

<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
    <thead><tr><th>Name</th><th>Type</th><th>Zone</th><th>POP</th><th>Host</th><th class="text-end">Customers</th><th>Last status</th><th>Active</th><th class="no-print">Actions</th></tr></thead><tbody>
    @forelse($routers as $r)
        <tr>
            <td>{{ $r->name }}</td>
            <td><span class="badge text-bg-light border">{{ strtoupper($r->device_type ?? 'mikrotik') }}</span></td>
            <td>{{ $r->zone?->name ?? '—' }}</td>
            <td>{{ $r->pop?->name ?? 'All' }}</td>
            <td>{{ $r->host }}:{{ $r->port }}</td>
            <td class="text-end">{{ $r->customers_count }}</td>
            <td class="small">{{ $r->last_status ?? 'Not probed' }}<div class="text-muted">{{ $r->last_checked_at ? \Illuminate\Support\Carbon::parse($r->last_checked_at)->diffForHumans() : '' }}</div></td>
            <td><span class="badge text-bg-{{ $r->is_active ? 'success' : 'secondary' }}">{{ $r->is_active ? 'Yes' : 'No' }}</span></td>
            <td class="no-print"><div class="d-flex flex-wrap gap-1">
                <form method="post" action="{{ route('routers.test', $r) }}">@csrf<button class="btn btn-sm btn-outline-success">Probe</button></form>
                <form method="post" action="{{ route('routers.sync', $r) }}" onsubmit="return confirm('Push all matching customers to {{ $r->name }}?')">@csrf<button class="btn btn-sm btn-outline-info">Sync</button></form>
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#rt{{ $r->id }}">Edit</button>
                <form method="post" action="{{ route('routers.destroy', $r) }}" onsubmit="return confirm('Remove {{ $r->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
            </div></td>
        </tr>
        <tr class="collapse" id="rt{{ $r->id }}"><td colspan="9" class="bg-light">
            <form method="post" action="{{ route('routers.update', $r) }}" class="row g-2">@csrf @method('PUT')
                @include('routers._fields', ['router' => $r, 'pops' => $pops, 'zones' => $zones, 'creating' => false])
                <div class="col-12"><button class="btn btn-sm btn-primary">Save</button></div>
            </form>
        </td></tr>
    @empty
        <tr><td colspan="9" class="text-center text-muted">No devices yet. Add a MikroTik / OLT to begin syncing customers.</td></tr>
    @endforelse
    </tbody></table></div></div>
@endsection
