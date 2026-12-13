@extends('layouts.app')
@section('title', $sub ? 'Sub Packages' : 'Packages')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp

@if($isAdmin)
<div class="card shadow-sm mb-3 no-print"><div class="card-header" data-bs-toggle="collapse" data-bs-target="#addPkg" role="button"><i class="bi bi-plus-circle"></i> Add {{ $sub ? 'sub package' : 'package' }}</div>
    <div class="collapse show" id="addPkg"><div class="card-body">
        <form method="post" action="{{ route('packages.store') }}" class="row g-2" data-pkg-form>
            @csrf
            <input type="hidden" name="is_sub_package" value="{{ $sub ? 1 : 0 }}">
            <div class="col-md-3"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required placeholder="Home 10M"></div>
            <div class="col-md-2"><label class="form-label small">Price *</label><input type="number" step="0.01" min="0" name="price" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><label class="form-label small">Speed (Mbps)</label><input type="number" min="1" name="speed_mbps" class="form-control form-control-sm"></div>
            <div class="col-md-3"><label class="form-label small">For reseller *</label>
                <select name="reseller_id" class="form-select form-select-sm js-reseller" required>
                    <option value="">Select reseller…</option>
                    @foreach($resellers as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                </select></div>
            <div class="col-md-3"><label class="form-label small">MikroTik router *</label>
                <select name="router_id" class="form-select form-select-sm js-router" required disabled>
                    <option value="">Select reseller first…</option>
                </select>
                <div class="form-text js-router-hint">Only MikroTik assigned to that reseller.</div></div>
            <div class="col-md-3"><label class="form-label small">MikroTik PPP profile *</label>
                <select name="mikrotik_profile" class="form-select form-select-sm js-profile" required disabled>
                    <option value="">Select MikroTik first…</option>
                </select>
                <div class="form-text js-profile-hint">Profiles load from the selected router.</div></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary btn-sm">Create</button></div>
        </form>
    </div></div></div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
        <thead><tr><th>Name</th><th>MikroTik profile</th><th>Reseller</th><th>Router</th><th class="text-end">Price</th><th class="text-end">Speed</th><th class="text-end">Customers</th><th>Status</th>@if($isAdmin)<th class="no-print">Actions</th>@endif</tr></thead>
        <tbody>
        @forelse($packages as $p)
            <tr>
                <td>{{ $p->name }}</td>
                <td><code>{{ $p->mikrotikProfileName() }}</code></td>
                <td>{{ $p->reseller?->name ?? '—' }}</td>
                <td>{{ $p->router?->name ?? '-' }}</td>
                <td class="text-end">{{ number_format((float) $p->price, 2) }}</td>
                <td class="text-end">{{ $p->speed_mbps ? $p->speed_mbps.' Mbps' : '-' }}</td>
                <td class="text-end">{{ $p->customers_count }}</td>
                <td><span class="badge text-bg-{{ $p->is_active ? 'success' : 'secondary' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
                @if($isAdmin)
                <td class="no-print"><div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#pk{{ $p->id }}">Edit</button>
                    <form method="post" action="{{ route('packages.destroy', $p) }}" onsubmit="return confirm('Delete package {{ $p->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                </div></td>
                @endif
            </tr>
            @if($isAdmin)
            <tr class="collapse" id="pk{{ $p->id }}"><td colspan="9" class="bg-light">
                <form method="post" action="{{ route('packages.update', $p) }}" class="row g-2" data-pkg-form
                      data-selected-profile="{{ $p->mikrotik_profile ?: $p->mikrotikProfileName() }}"
                      data-selected-router="{{ $p->router_id }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="is_sub_package" value="{{ $p->is_sub_package ? 1 : 0 }}">
                    <div class="col-md-2"><label class="form-label small">Name</label><input name="name" value="{{ $p->name }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Price</label><input type="number" step="0.01" min="0" name="price" value="{{ $p->price }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><label class="form-label small">Mbps</label><input type="number" min="1" name="speed_mbps" value="{{ $p->speed_mbps }}" class="form-control form-control-sm"></div>
                    <div class="col-md-2"><label class="form-label small">Reseller *</label>
                        <select name="reseller_id" class="form-select form-select-sm js-reseller" required>
                            <option value="">Select…</option>
                            @foreach($resellers as $r)<option value="{{ $r->id }}" @selected($p->reseller_id == $r->id)>{{ $r->name }}</option>@endforeach
                        </select></div>
                    <div class="col-md-2"><label class="form-label small">MikroTik *</label>
                        <select name="router_id" class="form-select form-select-sm js-router" required @disabled(! $p->reseller_id)>
                            <option value="">{{ $p->reseller_id ? 'Loading…' : 'Select reseller first…' }}</option>
                        </select>
                        <div class="form-text js-router-hint"></div></div>
                    <div class="col-md-2"><label class="form-label small">PPP profile *</label>
                        <select name="mikrotik_profile" class="form-select form-select-sm js-profile" required @disabled(! $p->router_id)>
                            <option value="">{{ $p->router_id ? 'Loading…' : 'Select MikroTik first…' }}</option>
                        </select>
                        <div class="form-text js-profile-hint"></div></div>
                    <div class="col-md-1 d-flex align-items-end"><div class="form-check mb-1"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="pa{{ $p->id }}" @checked($p->is_active)><label class="form-check-label small" for="pa{{ $p->id }}">Active</label></div></div>
                    <div class="col-md-1 d-flex align-items-end"><button class="btn btn-sm btn-primary mb-1">Save</button></div>
                </form>
            </td></tr>
            @endif
        @empty
            <tr><td colspan="9" class="text-center text-muted">No packages. Pick a reseller → their MikroTik → PPP profile.</td></tr>
        @endforelse
        </tbody></table></div>
    @if($packages->hasPages())<div class="card-footer">{{ $packages->links() }}</div>@endif
</div>
@endsection

@if($isAdmin)
@push('scripts')
<script>
(function () {
    const routersUrlTpl = @json(route('users.routers', ['user' => '__ID__']));
    const profilesUrlTpl = @json(route('routers.profiles', ['router' => '__ID__']));

    function bindForm(form) {
        const reseller = form.querySelector('.js-reseller');
        const router = form.querySelector('.js-router');
        const profile = form.querySelector('.js-profile');
        const routerHint = form.querySelector('.js-router-hint');
        const profileHint = form.querySelector('.js-profile-hint');
        if (!reseller || !router || !profile) return;

        function resetProfile(msg) {
            profile.innerHTML = '';
            profile.add(new Option(msg || 'Select MikroTik first…', ''));
            profile.disabled = true;
            if (profileHint) profileHint.textContent = 'Profiles load from the selected router.';
        }

        function resetRouter(msg) {
            router.innerHTML = '';
            router.add(new Option(msg || 'Select reseller first…', ''));
            router.disabled = true;
            if (routerHint) routerHint.textContent = 'Only MikroTik assigned to that reseller.';
            resetProfile();
        }

        async function loadRouters(selectedRouter, selectedProfile) {
            const id = reseller.value;
            resetRouter('Loading routers…');
            if (!id) {
                resetRouter('Select reseller first…');
                return;
            }
            try {
                const res = await fetch(routersUrlTpl.replace('__ID__', id), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                router.innerHTML = '';
                if (!data.ok || !data.routers.length) {
                    router.add(new Option('No MikroTik assigned to this reseller', ''));
                    router.disabled = true;
                    if (routerHint) routerHint.textContent = 'Assign MikroTik on Users → edit reseller.';
                    resetProfile();
                    return;
                }
                router.add(new Option('Select MikroTik…', ''));
                data.routers.forEach(function (r) {
                    const opt = new Option(r.label || (r.name + ' (' + r.host + ')'), String(r.id));
                    if (selectedRouter && String(selectedRouter) === String(r.id)) opt.selected = true;
                    router.add(opt);
                });
                router.disabled = false;
                if (routerHint) routerHint.textContent = data.routers.length + ' MikroTik under this reseller.';
                if (router.value) {
                    await loadProfiles(selectedProfile || '');
                } else {
                    resetProfile();
                }
            } catch (e) {
                resetRouter('Failed to load routers');
                if (routerHint) routerHint.textContent = String(e.message || e);
            }
        }

        async function loadProfiles(selected) {
            const id = router.value;
            resetProfile('Loading profiles…');
            if (!id) {
                resetProfile('Select MikroTik first…');
                return;
            }
            if (profileHint) profileHint.textContent = 'Fetching /ppp profile from router…';
            try {
                const res = await fetch(profilesUrlTpl.replace('__ID__', id), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                profile.innerHTML = '';
                if (!data.ok) {
                    profile.add(new Option('Failed to load profiles', ''));
                    profile.disabled = true;
                    if (profileHint) profileHint.textContent = data.message || 'Router unreachable';
                    return;
                }
                if (!data.profiles.length) {
                    profile.add(new Option('No PPP profiles on this router', ''));
                    profile.disabled = true;
                    if (profileHint) profileHint.textContent = 'Create profiles on MikroTik first.';
                    return;
                }
                profile.add(new Option('Select PPP profile…', ''));
                data.profiles.forEach(function (p) {
                    const label = p.rate_limit ? (p.name + ' (' + p.rate_limit + ')') : p.name;
                    const opt = new Option(label, p.name);
                    if (selected && selected === p.name) opt.selected = true;
                    profile.add(opt);
                });
                if (selected && ![...profile.options].some(o => o.value === selected)) {
                    profile.add(new Option(selected + ' (not on router)', selected, true, true), 1);
                }
                profile.disabled = false;
                if (profileHint) profileHint.textContent = data.profiles.length + ' profile(s) from router.';
            } catch (e) {
                resetProfile('Failed to load profiles');
                if (profileHint) profileHint.textContent = String(e.message || e);
            }
        }

        reseller.addEventListener('change', function () {
            loadRouters('', '');
        });
        router.addEventListener('change', function () {
            loadProfiles('');
        });

        function hydrate() {
            const rid = form.dataset.selectedRouter || '';
            const pid = form.dataset.selectedProfile || '';
            if (reseller.value) {
                loadRouters(rid, pid);
            }
        }

        hydrate();
        const collapse = form.closest('.collapse');
        if (collapse) {
            collapse.addEventListener('shown.bs.collapse', hydrate);
        }
    }

    document.querySelectorAll('[data-pkg-form]').forEach(bindForm);
})();
</script>
@endpush
@endif
