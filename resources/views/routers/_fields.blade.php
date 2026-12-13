@php $rid = $router->exists ? 'e'.$router->id : 'n'; @endphp
<div class="col-md-3"><label class="form-label small">Name *</label><input name="name" value="{{ $router->name }}" class="form-control form-control-sm" required></div>
<div class="col-md-2"><label class="form-label small">Device type</label>
    <select name="device_type" class="form-select form-select-sm">
        @foreach(['mikrotik' => 'MikroTik', 'olt' => 'OLT', 'switch' => 'Switch', 'router' => 'Router'] as $k => $v)
            <option value="{{ $k }}" @selected(($router->device_type ?? 'mikrotik') === $k)>{{ $v }}</option>
        @endforeach
    </select></div>
<div class="col-md-3"><label class="form-label small">POP (blank = default for all)</label>
    <select name="pop_id" class="form-select form-select-sm"><option value="">All POPs</option>@foreach($pops as $p)<option value="{{ $p->id }}" @selected($router->pop_id == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
@isset($zones)
<div class="col-md-2"><label class="form-label small">Zone</label>
    <select name="zone_id" class="form-select form-select-sm"><option value="">None</option>@foreach($zones as $z)<option value="{{ $z->id }}" @selected($router->zone_id == $z->id)>{{ $z->name }}</option>@endforeach</select></div>
@endisset
<div class="col-md-3"><label class="form-label small">Host / IP *</label><input name="host" value="{{ $router->host }}" class="form-control form-control-sm" required></div>
<div class="col-md-3"><label class="form-label small">API port *</label><input type="number" name="port" value="{{ $router->port ?? 8728 }}" class="form-control form-control-sm" required></div>
<div class="col-md-3"><label class="form-label small">API username *</label><input name="username" value="{{ $router->username }}" class="form-control form-control-sm" required autocomplete="off"></div>
<div class="col-md-3"><label class="form-label small">API password {{ $creating ? '*' : '(blank = keep)' }}</label><input type="password" name="password" class="form-control form-control-sm" autocomplete="new-password" @required($creating)></div>
<div class="col-md-3"><label class="form-label small">Expired profile</label><input name="expired_profile" value="{{ $router->expired_profile }}" class="form-control form-control-sm" placeholder="blank = disable secret"></div>
<div class="col-md-2"><label class="form-label small">Latitude</label><input name="latitude" value="{{ $router->latitude }}" class="form-control form-control-sm" step="any"></div>
<div class="col-md-2"><label class="form-label small">Longitude</label><input name="longitude" value="{{ $router->longitude }}" class="form-control form-control-sm" step="any"></div>
<div class="col-md-3 d-flex align-items-end gap-3">
    <div class="form-check"><input class="form-check-input" type="checkbox" name="use_ssl" value="1" id="ssl{{ $rid }}" @checked($router->use_ssl)><label class="form-check-label small" for="ssl{{ $rid }}">TLS (8729)</label></div>
    <div class="form-check"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act{{ $rid }}" @checked($router->is_active ?? true)><label class="form-check-label small" for="act{{ $rid }}">Active</label></div>
</div>
