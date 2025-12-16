@extends('layouts.app')

@section('title', 'Upload File')

@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-cloud-upload-alt"></i> Upload Secure File</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('files.upload') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4">
                        <label for="file" class="form-label">Select File</label>
                        <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" required>
                        <small class="form-text text-muted d-block mt-2">
                            Maximum file size: 100MB. Supported types: Images, PDF, Documents, Spreadsheets, Archives
                        </small>
                        @error('file')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="expires_at" class="form-label">Expiry Date & Time (Optional)</label>
                        <input type="datetime-local" class="form-control @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at">
                        <input type="hidden" id="user_timezone" name="user_timezone">
                        <small class="form-text text-muted d-block mt-2">
                            Leave empty if you want the file to be available indefinitely. The file will be automatically deleted after the expiry time.
                        </small>
                        @error('expires_at')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('files.list') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload File
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-shield-alt"></i> Security Features</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-check text-success"></i> <strong>AES-256 Encryption</strong><br>
                        <small>All files encrypted before storage</small>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success"></i> <strong>SHA-256 Hashing</strong><br>
                        <small>File integrity verification</small>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success"></i> <strong>Secure Storage</strong><br>
                        <small>Files stored outside public directory</small>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success"></i> <strong>Download Logs</strong><br>
                        <small>All access tracked and logged</small>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success"></i> <strong>Auto Expiry</strong><br>
                        <small>Expired files automatically deleted</small>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Information</h5>
            </div>
            <div class="card-body">
                <small>
                    <p><strong>File Privacy:</strong> Only you and administrators can access your files.</p>
                    <p><strong>Encryption:</strong> Your files are encrypted using AES-256-CBC with a unique key for each file.</p>
                    <p><strong>Backup:</strong> Keep a backup of important files locally.</p>
                </small>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
    // Detect user's timezone and send with form
    document.addEventListener('DOMContentLoaded', function() {
        // Get browser timezone
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        document.getElementById('user_timezone').value = timezone;
        console.log('User timezone detected:', timezone);
    });
</script>
@endsection
