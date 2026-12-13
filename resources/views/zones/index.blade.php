@extends('layouts.app')
@section('title', 'Zone Manager')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp

@if($isAdmin)
<div class="card shadow-sm mb-3 no-print">
    <div class="card-header">Add zone</div>
    <div class="card-body">
        <form method="post" action="{{ route('zones.store') }}" class="row g-2">@csrf
            <div class="col-md-3"><input name="name" class="form-control form-control-sm" placeholder="Zone name *" required></div>
            <div class="col-md-3"><select name="pop_id" class="form-select form-select-sm"><option value="">POP (optional)</option>@foreach($pops as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="router_id" class="form-select form-select-sm"><option value="">MikroTik (optional)</option>@foreach($routers as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="btn btn-primary btn-sm">Create zone</button></div>
        </form>
    </div>
</div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Zone</th><th>POP</th><th>Router</th><th>Sub zones</th><th>Status</th>@if($isAdmin)<th class="no-print">Actions</th>@endif</tr></thead>
        <tbody>
        @forelse($zones as $z)
            <tr>
                <td>{{ $z->name }}</td>
                <td>{{ $z->pop?->name ?? '—' }}</td>
                <td>{{ $z->router?->name ?? '—' }}</td>
                <td>
                    @forelse($z->subZones as $sz)
                        <span class="badge text-bg-light border me-1">{{ $sz->name }}
                            @if($isAdmin)
                            <form method="post" action="{{ route('zones.sub.destroy', $sz) }}" class="d-inline" onsubmit="return confirm('Remove {{ $sz->name }}?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-danger">&times;</button></form>
                            @endif
                        </span>
                    @empty <span class="text-muted">None</span> @endforelse
                </td>
                <td><span class="badge text-bg-{{ $z->is_active ? 'success' : 'secondary' }}">{{ $z->is_active ? 'Active' : 'Off' }}</span></td>
                @if($isAdmin)
                <td class="no-print">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#z{{ $z->id }}">Manage</button>
                    <form method="post" action="{{ route('zones.destroy', $z) }}" class="d-inline" onsubmit="return confirm('Delete zone {{ $z->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                </td>
                @endif
            </tr>
            @if($isAdmin)
            <tr class="collapse" id="z{{ $z->id }}"><td colspan="6" class="bg-light">
                <form method="post" action="{{ route('zones.update', $z) }}" class="row g-2 mb-2">@csrf @method('PUT')
                    <div class="col-md-3"><input name="name" value="{{ $z->name }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><select name="pop_id" class="form-select form-select-sm"><option value="">POP</option>@foreach($pops as $p)<option value="{{ $p->id }}" @selected($z->pop_id==$p->id)>{{ $p->name }}</option>@endforeach</select></div>
                    <div class="col-md-2"><select name="router_id" class="form-select form-select-sm"><option value="">Router</option>@foreach($routers as $r)<option value="{{ $r->id }}" @selected($z->router_id==$r->id)>{{ $r->name }}</option>@endforeach</select></div>
                    <div class="col-md-2"><div class="form-check mt-1"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="za{{ $z->id }}" @checked($z->is_active)><label class="form-check-label small" for="za{{ $z->id }}">Active</label></div></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary">Save</button></div>
                </form>
                <form method="post" action="{{ route('zones.sub.store', $z) }}" class="d-flex gap-2">@csrf
                    <input name="name" class="form-control form-control-sm" placeholder="New sub zone" required style="max-width:220px">
                    <button class="btn btn-sm btn-outline-primary">Add sub zone</button>
                </form>
            </td></tr>
            @endif
        @empty
            <tr><td colspan="6" class="text-center text-muted">No zones yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
