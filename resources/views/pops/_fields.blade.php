@php $uid = $pop->exists ? 'e'.$pop->id : 'n'; @endphp
<div class="col-md-4"><label class="form-label small">Name *</label><input name="name" value="{{ $pop->name }}" class="form-control form-control-sm" required></div>
<div class="col-md-4"><label class="form-label small">Admin</label>
    <select name="manager_id" class="form-select form-select-sm"><option value="">None</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected($pop->manager_id == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label small">Reseller</label>
    <select name="sub_manager_id" class="form-select form-select-sm"><option value="">None</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected($pop->sub_manager_id == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
<div class="col-md-5"><label class="form-label small">Location</label><input name="location" value="{{ $pop->location }}" class="form-control form-control-sm"></div>
<div class="col-md-4"><label class="form-label small">Contact</label><input name="contact" value="{{ $pop->contact }}" class="form-control form-control-sm"></div>
<div class="col-md-3 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="sms_enabled" value="1" id="sms{{ $uid }}" @checked($pop->sms_enabled)><label class="form-check-label small" for="sms{{ $uid }}">SMS enabled</label></div></div>
