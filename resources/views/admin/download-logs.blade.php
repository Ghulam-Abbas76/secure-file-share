@extends('layouts.app')

@section('title', 'Download Logs')

@section('content')
<h2 class="mb-4">
    <i class="fas fa-download"></i> Download Logs
</h2>

<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Filter & Search</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.download-logs') }}" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by user or filename" value="{{ $search }}">
            </div>
            <div class="col-md-3">
                <select name="user_id" class="form-select">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Search
                </button>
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
                    <th>IP Address</th>
                    <th>User Agent</th>
                    <th>Downloaded At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->user->name }}</td>
                        <td>{{ Str::limit($log->file->original_filename, 30) }}</td>
                        <td><small class="font-monospace">{{ $log->ip_address }}</small></td>
                        <td><small>{{ Str::limit($log->user_agent, 25) }}...</small></td>
                        <td>{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            No download logs found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<div class="d-flex justify-content-center mt-4">
    {{ $logs->links('pagination::bootstrap-5') }}
</div>
@endsection
