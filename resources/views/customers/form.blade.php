@extends('layouts.app')
@php $editing = $customer->exists; @endphp
@section('title', $editing ? 'Edit Customer '.$customer->username : 'Customer Add Form')

@section('content')
<form method="post" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="card shadow-sm mb-3"><div class="card-header">Service Information</div>
        <div class="card-body row g-2">
            @include('partials.input', ['name' => 'username', 'label' => 'PPPoE User Name', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'pppoe_password', 'label' => 'PPPoE Password', 'required' => true, 'model' => $customer])
            <div class="col-md-4"><label class="form-label small">Pop/Zone Name <span class="text-danger">*</span></label>
                <select name="pop_id" id="pop_id" class="form-select form-select-sm" required>
                    <option value="">Select POP</option>
                    @foreach($pops as $p)<option value="{{ $p->id }}" @selected(old('pop_id', $customer->pop_id) == $p->id)>{{ $p->name }}</option>@endforeach
                </select></div>
            <div class="col-md-4"><label class="form-label small">Area</label>
                <select name="area_id" id="area_id" class="form-select form-select-sm">
                    <option value="">No area</option>
                    @foreach($areas as $a)<option value="{{ $a->id }}" data-pop="{{ $a->pop_id }}" @selected(old('area_id', $customer->area_id) == $a->id)>{{ $a->name }}</option>@endforeach
                </select></div>
            <div class="col-md-4"><label class="form-label small">Billing Cycle</label>
                <select name="billing_cycle_id" class="form-select form-select-sm">
                    <option value="">Default (30 days)</option>
                    @foreach($cycles as $c)<option value="{{ $c->id }}" @selected(old('billing_cycle_id', $customer->billing_cycle_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </select></div>
            <div class="col-md-4"><label class="form-label small">Package Name <span class="text-danger">*</span></label>
                <select name="package_id" id="package_id" class="form-select form-select-sm" required>
                    <option value="">Select package</option>
                    @foreach($packages as $p)<option value="{{ $p->id }}" data-price="{{ $p->price }}" @selected(old('package_id', $customer->package_id) == $p->id)>{{ $p->name }} - {{ number_format((float) $p->price, 2) }}</option>@endforeach
                </select></div>
            @include('partials.input', ['name' => 'bill_amount', 'label' => 'Bill Amount', 'type' => 'number', 'step' => '0.01', 'model' => $customer])
            @include('partials.input', ['name' => 'expire_date', 'label' => 'Expired Date', 'type' => 'date', 'model' => $customer])
            <div class="col-md-4"><label class="form-label small">Zone</label>
                <select name="zone_id" class="form-select form-select-sm"><option value="">—</option>@foreach($zones as $z)<option value="{{ $z->id }}" @selected(old('zone_id', $customer->zone_id) == $z->id)>{{ $z->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label small">Sub-zone</label>
                <select name="sub_zone_id" class="form-select form-select-sm"><option value="">—</option>@foreach($subZones as $sz)<option value="{{ $sz->id }}" @selected(old('sub_zone_id', $customer->sub_zone_id) == $sz->id)>{{ $sz->name }}</option>@endforeach</select></div>
            @include('partials.input', ['name' => 'installation_charge', 'label' => 'Installation charge (OTC)', 'type' => 'number', 'step' => '0.01', 'model' => $customer])
            <div class="col-md-4 d-flex align-items-end gap-3 flex-wrap">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_static_ip" value="1" id="is_static_ip" @checked(old('is_static_ip', $customer->is_static_ip))><label class="form-check-label small" for="is_static_ip">Static IP</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="mac_binding" value="1" id="mac_binding" @checked(old('mac_binding', $customer->mac_binding))><label class="form-check-label small" for="mac_binding">Enable MAC</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_paid" value="1" id="is_paid" @checked(old('is_paid', $customer->is_paid))><label class="form-check-label small" for="is_paid">Paid</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_vip" value="1" id="is_vip" @checked(old('is_vip', $customer->is_vip))><label class="form-check-label small" for="is_vip">VIP</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_listed" value="1" id="is_listed" @checked(old('is_listed', $customer->is_listed ?? true))><label class="form-check-label small" for="is_listed">Listed</label></div>
            </div>
            @include('partials.input', ['name' => 'static_ip', 'label' => 'Static IP address', 'model' => $customer])
            @include('partials.input', ['name' => 'ipv6', 'label' => 'Static IP of IPv6 (if any)', 'model' => $customer])
            @include('partials.input', ['name' => 'mac', 'label' => 'MAC address', 'model' => $customer])
            @include('partials.input', ['name' => 'distribution_point', 'label' => 'Distribution Point', 'model' => $customer])
            @include('partials.input', ['name' => 'connection_type', 'label' => 'Connection Type', 'model' => $customer])
            @include('partials.input', ['name' => 'customer_type', 'label' => 'Client Type', 'model' => $customer])
        </div></div>

    <div class="card shadow-sm mb-3"><div class="card-header">Basic Information</div>
        <div class="card-body row g-2">
            @include('partials.input', ['name' => 'name', 'label' => 'Client Name', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'occupation', 'label' => 'Occupation', 'model' => $customer])
            @include('partials.input', ['name' => 'company_name', 'label' => 'Company Name', 'model' => $customer])
            @include('partials.input', ['name' => 'designation', 'label' => 'Designation', 'model' => $customer])
            @include('partials.input', ['name' => 'dob', 'label' => 'Client Date of Birth', 'type' => 'date', 'model' => $customer])
            @include('partials.input', ['name' => 'father_name', 'label' => 'Father Name', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'mother_name', 'label' => 'Mother Name', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'national_id', 'label' => 'National ID', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'passport_no', 'label' => 'Passport No', 'model' => $customer])
            @include('partials.input', ['name' => 'contact_no', 'label' => 'Contact No.', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'other_contact', 'label' => 'Other Contact No', 'model' => $customer])
            @include('partials.input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'model' => $customer])
        </div></div>

    <div class="card shadow-sm mb-3"><div class="card-header">Address</div>
        <div class="card-body row g-2">
            @include('partials.input', ['name' => 'division', 'label' => 'Division', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'district', 'label' => 'District', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'upazila', 'label' => 'Upazila', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'thana', 'label' => 'Thana', 'required' => true, 'model' => $customer])
            @include('partials.input', ['name' => 'union_area', 'label' => 'Area/Union Parishad', 'model' => $customer])
            @include('partials.input', ['name' => 'block_sector', 'label' => 'Block/Sector/Post Office', 'model' => $customer])
            @include('partials.input', ['name' => 'road_village', 'label' => 'Road Name/Village', 'model' => $customer])
            @include('partials.input', ['name' => 'road_no', 'label' => 'Road No/Ward No', 'model' => $customer])
            @include('partials.input', ['name' => 'building_name', 'label' => 'Building Name', 'model' => $customer])
            @include('partials.input', ['name' => 'building_no', 'label' => 'Building No', 'model' => $customer])
            @include('partials.input', ['name' => 'flat_no', 'label' => 'Flat/Level No', 'model' => $customer])
            @include('partials.input', ['name' => 'box', 'label' => 'Box', 'model' => $customer])
            <div class="col-12"><label class="form-label small">Remarks</label><textarea name="remarks" rows="2" class="form-control form-control-sm">{{ old('remarks', $customer->remarks) }}</textarea></div>
        </div></div>

    <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
    <a href="{{ $editing ? route('customers.show', $customer) : route('customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
    @unless($editing)<span class="text-muted small ms-2">New customers start as <em>Pending</em> until approved.</span>@endunless
</form>
@endsection

@push('scripts')
<script>
    // Only list areas belonging to the selected POP, and prefill the bill amount from the package.
    const pop = document.getElementById('pop_id'), area = document.getElementById('area_id'), pkg = document.getElementById('package_id'), bill = document.getElementById('f_bill_amount');
    function filterAreas() {
        [...area.options].forEach(o => { if (o.value) { o.hidden = o.dataset.pop !== pop.value; if (o.hidden && o.selected) area.value = ''; } });
    }
    pop.addEventListener('change', filterAreas); filterAreas();
    pkg.addEventListener('change', () => { const p = pkg.selectedOptions[0]?.dataset.price; if (p && !bill.value) bill.value = p; });
</script>
@endpush
