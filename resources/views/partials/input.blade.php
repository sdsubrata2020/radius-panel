@php
    $type = $type ?? 'text';
    $required = $required ?? false;
    $col = $col ?? 'col-md-4';
    $current = old($name, $value ?? ($model->{$name} ?? null));
    if ($current instanceof \Carbon\CarbonInterface) { $current = $current->format('Y-m-d'); }
@endphp
<div class="{{ $col }}">
    <label class="form-label small" for="f_{{ $name }}">{{ $label }}@if($required) <span class="text-danger">*</span>@endif</label>
    <input type="{{ $type }}" id="f_{{ $name }}" name="{{ $name }}" value="{{ $current }}" class="form-control form-control-sm @error($name) is-invalid @enderror" @required($required) @if(isset($step)) step="{{ $step }}" @endif>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
