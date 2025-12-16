@extends('layouts.app')

@section('title', 'Shared With Me')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <h2><i class="fas fa-users"></i> Shared With Me</h2>
            <p class="text-muted">Files that others have shared with you</p>
        </div>
    </div>

    @if($files->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                <p class="text-muted">No files have been shared with you yet.</p>
                <p class="text-muted small">When someone shares a file with you, it will appear here after you accept the invitation.</p>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>File Name</th>
                                <th>Shared By</th>
                                <th>Permission</th>
                                <th>Size</th>
                                <th>Shared On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($files as $file)
                                @php
                                    $pivot = $file->sharedUsers->first()?->pivot;
                                    $permission = $pivot?->permission ?? 'read';
                                    $hasPassword = $pivot?->isPasswordProtected() ?? false;
                                @endphp
                                <tr>
                                    <td>
                                        <i class="fas fa-file me-2 text-primary"></i>
                                        {{ $file->original_filename }}
                                        @if($hasPassword)
                                            <i class="fas fa-lock text-warning ms-2" title="Password protected"></i>
                                        @endif
                                    </td>
                                    <td>
                                        <i class="fas fa-user me-1"></i>
                                        {{ $file->user->name }}
                                    </td>
                                    <td>
                                        @if($permission === 'read')
                                            <span class="badge bg-info">Read Only</span>
                                        @else
                                            <span class="badge bg-success">Edit</span>
                                        @endif
                                    </td>
                                    <td>{{ number_format($file->file_size / 1024, 2) }} KB</td>
                                    <td>{{ $file->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <a href="{{ route('files.preview', $file) }}" class="btn btn-sm btn-primary" title="Preview">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($permission === 'edit')
                                            <a href="{{ route('files.download', $file) }}" class="btn btn-sm btn-success" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
