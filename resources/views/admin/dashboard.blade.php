@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<h2 class="mb-4">
    <i class="fas fa-tachometer-alt"></i> Admin Dashboard
</h2>

<div class="row mb-4">
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Total Users</div>
            <div class="stats-value">{{ $totalUsers }}</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Total Files</div>
            <div class="stats-value">{{ $totalFiles }}</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Total Downloads</div>
            <div class="stats-value">{{ $totalDownloads }}</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Active Files</div>
            <div class="stats-value">{{ $activeFiles }}</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Recent Uploads</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>File</th>
                            <th>User</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentUploads as $file)
                            <tr>
                                <td>{{ Str::limit($file->original_filename, 20) }}</td>
                                <td><small>{{ $file->user->name }}</small></td>
                                <td><small>{{ $file->created_at->format('M d, Y H:i') }}</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Recent Downloads</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>User</th>
                            <th>File</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentDownloads as $log)
                            <tr>
                                <td>{{ $log->user->name }}</td>
                                <td><small>{{ Str::limit($log->file->original_filename, 15) }}</small></td>
                                <td><small>{{ $log->created_at->format('M d, Y H:i') }}</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2 d-md-flex">
                    <a href="{{ route('admin.users') }}" class="btn btn-outline-primary">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                    <a href="{{ route('admin.download-logs') }}" class="btn btn-outline-primary">
                        <i class="fas fa-download"></i> View Logs
                    </a>
                    <a href="{{ route('admin.analytics') }}" class="btn btn-outline-primary">
                        <i class="fas fa-chart-bar"></i> View Analytics
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
