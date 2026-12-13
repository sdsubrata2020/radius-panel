<div class="col-md-3"><label class="form-label small">Customer username</label><input name="username" value="{{ $onu->customer?->username }}" class="form-control form-control-sm"></div>
<div class="col-md-3"><label class="form-label small">OLT name *</label><input name="olt_name" value="{{ $onu->olt_name }}" class="form-control form-control-sm" required></div>
<div class="col-md-3"><label class="form-label small">OLT address</label><input name="olt_address" value="{{ $onu->olt_address }}" class="form-control form-control-sm"></div>
<div class="col-md-3"><label class="form-label small">ONU ID</label><input name="onu_id" value="{{ $onu->onu_id }}" class="form-control form-control-sm"></div>
<div class="col-md-3"><label class="form-label small">MAC</label><input name="mac" value="{{ $onu->mac }}" class="form-control form-control-sm"></div>
<div class="col-md-2"><label class="form-label small">VLAN</label><input type="number" name="vlan" value="{{ $onu->vlan }}" class="form-control form-control-sm"></div>
<div class="col-md-4"><label class="form-label small">Interface</label><input name="interface" value="{{ $onu->interface }}" class="form-control form-control-sm"></div>
<div class="col-md-3"><label class="form-label small">Laser power (dBm)</label><input type="number" step="0.01" name="laser_power" value="{{ $onu->laser_power }}" class="form-control form-control-sm"></div>
