@extends('layouts.app')
@section('title', $invoice->invoice_no)
@section('content')
<div class="card shadow-sm"><div class="card-body">
<p><strong>Customer:</strong> <a href="{{ route('customers.show', $invoice->customer) }}">{{ $invoice->customer->username }}</a></p>
<p><strong>Amount:</strong> {{ number_format((float)$invoice->amount, 2) }} · Discount {{ $invoice->discount }} · Late fee {{ $invoice->late_fee }}</p>
<p><strong>Total due:</strong> {{ number_format($invoice->totalDue(), 2) }} · <strong>Status:</strong> {{ $invoice->status }}</p>
<p><strong>Due date:</strong> {{ $invoice->due_date->format('d M Y') }}</p>
@if($invoice->notes)<p>{{ $invoice->notes }}</p>@endif
</div></div>
@endsection