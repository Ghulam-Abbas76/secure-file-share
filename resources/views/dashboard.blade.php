@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<h2 class="mb-4">
    <i class="fas fa-chart-line"></i> Dashboard
</h2>

<div class="row mb-4">
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Total Files</div>
            <div class="stats-value">{{ $fileCount }}</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Downloads</div>
            <div class="stats-value">{{ $downloadCount }}</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Storage Used</div>
            <div class="stats-value">{{ number_format($totalStorage / 1024 / 1024, 2) }} MB</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="stats-card">
            <div class="stats-label">Role</div>
            <div class="stats-value text-capitalize">{{ Auth::user()->role->name }}</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2 d-md-flex">
                    <a href="{{ route('files.upload.form') }}" class="btn btn-primary">
                        <i class="fas fa-cloud-upload-alt"></i> Upload File
                    </a>
                    <a href="{{ route('files.list') }}" class="btn btn-outline-primary">
                        <i class="fas fa-folder"></i> View My Files
                    </a>
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-tachometer-alt"></i> Admin Panel
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-users text-primary"></i> My Groups</h5>
                <a href="{{ route('groups.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                @if($myGroups->count() > 0)
                    <div class="list-group">
                        @foreach($myGroups as $group)
                            <a href="{{ route('groups.show', $group) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $group->name }}</strong>
                                    <br><small class="text-muted"><i class="fas fa-building"></i> {{ $group->department ?? 'Any' }}</small>
                                </div>
                                @if($group->owner_id === Auth::id())
                                    <span class="badge bg-primary">Owner</span>
                                @else
                                    <span class="badge bg-success">Member</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @if($myGroups->count() >= 5)
                        <div class="text-center mt-3">
                            <a href="{{ route('groups.index') }}" class="btn btn-sm btn-link">View all groups →</a>
                        </div>
                    @endif
                @else
                    <div class="text-center py-3 text-muted">
                        <i class="fas fa-users fa-2x mb-2 opacity-50"></i>
                        <p class="mb-2">You haven't joined any groups yet.</p>
                        <a href="{{ route('groups.index') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Create or Join a Group
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">User Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <th>Name:</th>
                        <td>{{ Auth::user()->name }}</td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td>{{ Auth::user()->email }}</td>
                    </tr>
                    <tr>
                        <th>Role:</th>
                        <td><span class="badge bg-primary text-capitalize">{{ Auth::user()->role->name }}</span></td>
                    </tr>
                    <tr>
                        <th>Joined:</th>
                        <td>{{ Auth::user()->created_at->format('M d, Y') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">System Info</h5>
            </div>
            <div class="card-body">
                <small class="text-muted">
                    <p><strong>Secure File Sharing System v1.0</strong></p>
                    <p>All files are encrypted with AES-256-CBC encryption before storage.</p>
                    <p>Download logs are tracked for security and auditing purposes.</p>
                    <p>Expired files are automatically deleted by the system.</p>
                </small>
            </div>
        </div>
    </div>
</div>
@endsection
