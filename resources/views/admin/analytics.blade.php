@extends('layouts.app')

@section('title', 'Analytics')

@section('content')
<h2 class="mb-4">
    <i class="fas fa-chart-bar"></i> Analytics Dashboard
</h2>

<div class="row mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Top Downloaded Files</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    @forelse($topDownloaded as $file)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">{{ Str::limit($file->original_filename, 30) }}</h6>
                                    <small class="text-muted">Uploaded by {{ $file->user->name }}</small>
                                </div>
                                <span class="badge bg-primary">{{ $file->download_logs_count }} downloads</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">No downloads yet</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Most Active Users</h5>
            </div>
            <div class="card-body">
                <div class="list-group">
                    @forelse($mostActiveUsers as $user)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0">{{ $user->name }}</h6>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>
                                <span class="badge bg-success">{{ $user->download_logs_count }} downloads</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">No activity yet</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Statistics</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong>Note:</strong> Detailed charts are available. For full analytics with charts, integrate Chart.js library.</p>
                </div>
                <p>Downloads in last 30 days: {{ $downloadsPerDay->sum('count') }}</p>
                <p>Uploads in last 30 days: {{ $uploadsPerDay->sum('count') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
