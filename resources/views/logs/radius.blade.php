@extends('layouts.app')
@section('title', 'Radius Logs')

@section('content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Username or message"></div>
        <div class="col-md-2"><select name="level" class="form-select form-select-sm"><option value="">All levels</option>@foreach(['info', 'warning', 'error'] as $l)<option value="{{ $l }}" @selected(request('level') == $l)>{{ ucfirst($l) }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button></div>
    </form>
</div></div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
    <thead><tr><th>Time</th><th>Level</th><th>Username</th><th>Message</th></tr></thead><tbody>
    @forelse($logs as $l)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($l->logged_at)->format('d M Y H:i:s') }}</td><td><span class="badge text-bg-{{ ['error' => 'danger', 'warning' => 'warning'][$l->level] ?? 'secondary' }}">{{ $l->level }}</span></td><td>{{ $l->username }}</td><td>{{ $l->message }}</td></tr>
    @empty
        <tr><td colspan="4" class="text-center text-muted">No logs.</td></tr>
    @endforelse
    </tbody></table></div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif</div>
@endsection
