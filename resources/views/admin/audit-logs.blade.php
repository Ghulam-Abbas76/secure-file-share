@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<h2 class="mb-4"><i class="fas fa-file-alt"></i> Audit Logs</h2>

<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Filter & Search</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.audit-logs') }}" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by user, filename, or action" value="{{ $search }}">
            </div>
            <div class="col-md-3">
                <select name="action" class="form-select">
                    <option value="">All Actions</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') == $act ? 'selected' : '' }}>{{ ucfirst($act) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>User</th>
                    <th>File</th>
                    <th>Action</th>
                    <th>IP</th>
                    <th>Agent</th>
                    <th>Meta</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td>{{ $log->file?->original_filename ?? '-' }}</td>
                        <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                        <td><small class="font-monospace">{{ $log->ip_address }}</small></td>
                        <td><small>{{ Str::limit($log->user_agent, 40) }}</small></td>
                        <td><small>{{ Str::limit(json_encode($log->meta), 80) }}</small></td>
                        <td>{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No audit logs found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex justify-content-center mt-4">{{ $logs->links('pagination::bootstrap-5') }}</div>
@endsection
