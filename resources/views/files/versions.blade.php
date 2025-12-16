@extends('layouts.app')

@section('content')
<div class="container mt-5">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">File Versions: {{ $file->original_filename }}</h5>
                    <a href="{{ route('files.list') }}" class="btn btn-sm btn-secondary">Back to Files</a>
                </div>
                <div class="card-body">
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ $message }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if ($message = Session::get('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            {{ $message }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Version</th>
                                    <th>Size</th>
                                    <th>Created</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Current Version -->
                                <tr class="table-active">
                                    <td>
                                        <strong>v{{ $file->version }}</strong>
                                        <span class="badge bg-primary">Current</span>
                                    </td>
                                    <td>{{ number_format($file->file_size / 1024, 2) }} KB</td>
                                    <td>
                                        <small>{{ $file->updated_at->format('M d, Y H:i') }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">Active</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('files.preview', $file->id) }}" class="btn btn-sm btn-info" title="Preview">
                                            <i class="bi bi-eye"></i> Preview
                                        </a>
                                    </td>
                                </tr>

                                <!-- Old Versions -->
                                @forelse ($versions as $version)
                                    <tr>
                                        <td>
                                            <strong>v{{ $version->version_number }}</strong>
                                        </td>
                                        <td>{{ number_format($version->file_size / 1024, 2) }} KB</td>
                                        <td>
                                            <small>{{ $version->created_at->format('M d, Y H:i') }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">Archived</span>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('files.restore-version', [$file->id, $version->id]) }}" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning" title="Restore this version" onclick="return confirm('Restore this version? Current version will be archived.')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('files.delete-version', [$file->id, $version->id]) }}" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" title="Delete this version permanently" onclick="return confirm('Permanently delete this version? This cannot be undone.')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No previous versions. Upload the file again to create a new version.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-info mt-4" role="alert">
                        <i class="bi bi-info-circle"></i>
                        <strong>How Versioning Works:</strong>
                        <ul class="mb-0 mt-2">
                            <li>When you upload a file with the same name, it creates a new version instead of showing an error.</li>
                            <li>The current version is always the most recently uploaded file.</li>
                            <li>Old versions are kept for reference and can be <strong>restored</strong> or <strong>deleted</strong>.</li>
                            <li>Restoring an old version archives the current version as a new version.</li>
                            <li>Only file owners and administrators can manage versions.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- File Info Sidebar -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">File Details</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Name:</strong><br>
                        {{ $file->original_filename }}
                    </p>
                    <p class="mb-2">
                        <strong>Current Version:</strong><br>
                        v{{ $file->version }}
                    </p>
                    <p class="mb-2">
                        <strong>Current Size:</strong><br>
                        {{ number_format($file->file_size / 1024 / 1024, 2) }} MB
                    </p>
                    <p class="mb-2">
                        <strong>Total Versions:</strong><br>
                        {{ $versions->count() + 1 }} (current + {{ $versions->count() }} archived)
                    </p>
                    @if ($file->expires_at)
                        <p class="mb-2">
                            <strong>Expires:</strong><br>
                            <span data-expires="{{ $file->getExpiryTimestampForJs() }}" class="expiry-badge">
                                Loading...
                            </span>
                        </p>
                    @else
                        <p class="mb-2">
                            <strong>Expires:</strong><br>
                            <span class="badge bg-success">Never</span>
                        </p>
                    @endif
                    <p class="mb-0">
                        <strong>Uploaded:</strong><br>
                        {{ $file->created_at->format('M d, Y H:i') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('js')
<script>
    function updateExpiryCountdowns() {
        const expiryElements = document.querySelectorAll('[data-expires]');
        
        expiryElements.forEach(element => {
            const isoString = element.getAttribute('data-expires');
            if (!isoString) return;
            
            const expiryDate = new Date(isoString);
            const now = new Date();
            const timeLeft = expiryDate - now;
            
            if (timeLeft <= 0) {
                element.innerHTML = '<span class="badge bg-danger">Expired</span>';
                element.classList.add('expired');
                return;
            }
            
            const days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
            const hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
            
            if (days > 0) {
                element.innerHTML = `<span class="badge bg-warning">${days}d ${hours}h</span>`;
            } else if (hours > 0) {
                element.innerHTML = `<span class="badge bg-warning">${hours}h ${minutes}m</span>`;
            } else {
                element.innerHTML = `<span class="badge bg-danger">${minutes}m</span>`;
            }
        });
    }
    
    // Update on load
    updateExpiryCountdowns();
    
    // Update every minute
    setInterval(updateExpiryCountdowns, 60000);
</script>
@endpush
@endsection
