@extends('layouts.app')
@section('title', 'Users')

@section('content')
<div class="card shadow-sm mb-3 no-print"><div class="card-header" data-bs-toggle="collapse" data-bs-target="#addUser" role="button"><i class="bi bi-plus-circle"></i> Add staff user</div>
    <div class="collapse show" id="addUser"><div class="card-body">
        <form method="post" action="{{ route('users.store') }}" class="row g-2" id="addUserForm">@csrf
            <div class="col-md-3"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
            <div class="col-md-3"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><label class="form-label small">Phone</label><input name="phone" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="form-label small">Role *</label>
                <select name="role" id="addRole" class="form-select form-select-sm" required>
                    <option value="reseller">Reseller</option>
                    <option value="admin">Admin</option>
                </select></div>
            <div class="col-md-2"><label class="form-label small">Password *</label><input type="password" name="password" class="form-control form-control-sm" required minlength="8"></div>
            <div class="col-md-6"><label class="form-label small">Assign POP(s)</label>
                <select name="pop_ids[]" class="form-select form-select-sm" multiple size="4">@foreach($pops as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                <div class="form-text">Reseller only sees these POPs.</div></div>
            <div class="col-md-6 reseller-only"><label class="form-label small">MikroTik router(s) for this reseller *</label>
                <select name="router_ids[]" class="form-select form-select-sm" multiple size="4">
                    @forelse($routers as $rt)
                        <option value="{{ $rt->id }}">{{ $rt->name }} — {{ $rt->host }}:{{ $rt->port }}{{ $rt->pop ? ' / '.$rt->pop->name : ' / all POPs' }}</option>
                    @empty
                        <option value="" disabled>No routers yet — add one under MikroTik Routers first</option>
                    @endforelse
                </select>
                <div class="form-text">Their customers will sync to these routers. Hold Ctrl/Cmd for multiple.</div></div>
            <div class="col-12"><button class="btn btn-primary btn-sm">Create user</button></div>
        </form>
    </div></div></div>

<div class="card shadow-sm mb-3 no-print"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Name, email, phone"></div>
        <div class="col-md-2"><select name="role" class="form-select form-select-sm"><option value="">All roles</option><option value="admin" @selected(request('role')=='admin')>Admin</option><option value="reseller" @selected(request('role')=='reseller')>Reseller</option></select></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button></div>
    </form>
</div></div>

<div class="card shadow-sm">
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th class="text-end">Wallet</th><th>POPs</th><th>MikroTik</th><th>Packages</th><th>Status</th><th class="no-print">Actions</th></tr></thead>
        <tbody>
        @forelse($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td><span class="badge text-bg-{{ $user->isAdmin() ? 'primary' : 'info' }}">{{ $user->roleLabel() }}</span></td>
                <td class="text-end">{{ $user->isReseller() ? number_format((float) $user->balance, 2) : '—' }}</td>
                <td>{{ $user->pops_count + $user->sub_pops_count }}</td>
                <td>
                    @if($user->isReseller())
                        @forelse($user->routers as $rt)
                            <span class="badge text-bg-light border">{{ $rt->name }}</span>
                        @empty
                            <span class="text-danger small">None assigned</span>
                        @endforelse
                    @else
                        —
                    @endif
                </td>
                <td>{{ $user->isReseller() ? $user->packages_count : '—' }}</td>
                <td><span class="badge text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">{{ $user->is_active ? 'Active' : 'Off' }}</span></td>
                <td class="no-print actions">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#u{{ $user->id }}">Edit</button>
                    <form method="post" action="{{ route('users.toggle', $user) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $user->is_active ? 'Disable' : 'Enable' }}</button></form>
                </td>
            </tr>
            <tr class="collapse" id="u{{ $user->id }}"><td colspan="9" class="bg-light">
                <form method="post" action="{{ route('users.update', $user) }}" class="row g-2">@csrf @method('PUT')
                    <div class="col-md-3"><input name="name" value="{{ $user->name }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><input type="email" name="email" value="{{ $user->email }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input name="phone" value="{{ $user->phone }}" class="form-control form-control-sm"></div>
                    <div class="col-md-2"><select name="role" class="form-select form-select-sm"><option value="admin" @selected($user->role==='admin')>Admin</option><option value="reseller" @selected($user->role==='reseller')>Reseller</option></select></div>
                    <div class="col-md-2"><input type="password" name="password" class="form-control form-control-sm" placeholder="New password (blank=keep)"></div>
                    <div class="col-md-6"><label class="form-label small">POPs</label>
                        <select name="pop_ids[]" class="form-select form-select-sm" multiple size="3">
                            @foreach($pops as $p)
                                <option value="{{ $p->id }}" @selected($p->sub_manager_id == $user->id || $p->manager_id == $user->id)>{{ $p->name }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label small">MikroTik routers</label>
                        <select name="router_ids[]" class="form-select form-select-sm" multiple size="3">
                            @foreach($routers as $rt)
                                <option value="{{ $rt->id }}" @selected($user->routers->contains('id', $rt->id))>{{ $rt->name }} — {{ $rt->host }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-2 d-flex align-items-center"><div class="form-check"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ua{{ $user->id }}" @checked($user->is_active)><label class="form-check-label small" for="ua{{ $user->id }}">Active</label></div></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary">Save</button></div>
                </form>
            </td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted">No staff users.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
</div>
@endsection

@push('scripts')
<script>
    const role = document.getElementById('addRole');
    const block = document.querySelector('#addUserForm .reseller-only');
    function toggleResellerFields() { if (block) block.style.display = role.value === 'reseller' ? '' : 'none'; }
    role?.addEventListener('change', toggleResellerFields); toggleResellerFields();
</script>
@endpush
