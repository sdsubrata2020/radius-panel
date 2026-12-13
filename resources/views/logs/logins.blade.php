@extends('layouts.app')
@section('title', 'Login Attempts')

@section('content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Username or IP"></div>
        <div class="col-md-2"><select name="success" class="form-select form-select-sm"><option value="">All</option><option value="1" @selected(request('success') === '1')>Success</option><option value="0" @selected(request('success') === '0')>Failed</option></select></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button></div>
    </form>
</div></div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
    <thead><tr><th>Time</th><th>Username</th><th>IP</th><th>Result</th><th>Reason</th></tr></thead><tbody>
    @forelse($attempts as $a)
        <tr><td>{{ $a->created_at->format('d M Y H:i:s') }}</td><td>{{ $a->username }}</td><td>{{ $a->ip }}</td><td><span class="badge text-bg-{{ $a->success ? 'success' : 'danger' }}">{{ $a->success ? 'Success' : 'Failed' }}</span></td><td>{{ $a->reason }}</td></tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted">No attempts recorded.</td></tr>
    @endforelse
    </tbody></table></div>
    @if($attempts->hasPages())<div class="card-footer">{{ $attempts->links() }}</div>@endif</div>
@endsection
