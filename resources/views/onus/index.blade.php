@extends('layouts.app')
@section('title', 'ONU Information')

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2"><div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="OLT, MAC or username"></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Search</button> <a class="btn btn-sm btn-outline-secondary" href="{{ route('onus.index') }}">Reset</a></div></form>
</div></div>

<div class="card shadow-sm mb-3 no-print"><div class="card-header" data-bs-toggle="collapse" data-bs-target="#addOnu" role="button"><i class="bi bi-plus-circle"></i> Add ONU</div>
    <div class="collapse" id="addOnu"><div class="card-body">
        <form method="post" action="{{ route('onus.store') }}" class="row g-2">@csrf
            @include('onus._fields', ['onu' => new \App\Models\Onu()])
            <div class="col-12"><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div></div></div>

<div class="card shadow-sm">
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Username</th><th>OLT</th><th>OLT address</th><th>ONU ID</th><th>MAC</th><th>VLAN</th><th>Interface</th><th>Laser (dBm)</th><th>Polled</th><th class="no-print"></th></tr></thead>
        <tbody>
        @forelse($onus as $o)
            <tr>
                <td>{{ $o->customer?->username ?? '-' }}</td><td>{{ $o->olt_name }}</td><td>{{ $o->olt_address }}</td><td>{{ $o->onu_id }}</td><td>{{ $o->mac }}</td><td>{{ $o->vlan }}</td><td>{{ $o->interface }}</td>
                <td class="{{ $o->laser_power !== null && $o->laser_power < -27 ? 'text-danger fw-bold' : '' }}">{{ $o->laser_power }}</td>
                <td>{{ $o->polled_at?->diffForHumans() }}</td>
                <td class="no-print"><div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#on{{ $o->id }}">Edit</button>
                    <form method="post" action="{{ route('onus.destroy', $o) }}" onsubmit="return confirm('Delete this ONU?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                </div></td>
            </tr>
            <tr class="collapse" id="on{{ $o->id }}"><td colspan="10" class="bg-light">
                <form method="post" action="{{ route('onus.update', $o) }}" class="row g-2">@csrf @method('PUT')
                    @include('onus._fields', ['onu' => $o])
                    <div class="col-12"><button class="btn btn-sm btn-primary">Update</button></div>
                </form>
            </td></tr>
        @empty
            <tr><td colspan="10" class="text-center text-muted">No ONU records.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($onus->hasPages())<div class="card-footer">{{ $onus->links() }}</div>@endif
</div>
@endsection
