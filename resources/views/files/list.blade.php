@extends('layouts.app')

@section('title', 'My Files')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-folder"></i> My Files</h2>
            <a href="{{ route('files.upload.form') }}" class="btn btn-primary">
                <i class="fas fa-cloud-upload-alt"></i> Upload New File
            </a>
        </div>

        @if($files->isEmpty() && (empty($expiredFiles) || $expiredFiles->isEmpty()))
            <div class="card text-center py-5">
                <div class="card-body">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="card-title">No files yet</h5>
                    <p class="card-text text-muted">You haven't uploaded any files yet. Start by uploading your first file.</p>
                    <a href="{{ route('files.upload.form') }}" class="btn btn-primary">
                        <i class="fas fa-cloud-upload-alt"></i> Upload File
                    </a>
                </div>
            </div>
        @else
            <div class="card mb-4">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><i class="fas fa-file"></i> Filename</th>
                                <th>Status</th>
                                <th>Size</th>
                                <th>Uploaded</th>
                                <th>Downloads</th>
                                <th>Expires</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($files as $file)
                                <tr>
                                    <td>
                                        <span class="file-badge badge me-2">
                                            <i class="fas fa-file"></i> {{ substr($file->mime_type, 0, 5) }}
                                        </span>
                                        {{ Str::limit($file->original_filename, 30) }}
                                    </td>
                                    <td>
                                        @if(Auth::user()->id === $file->user_id)
                                            <span class="badge bg-success">Owned</span>
                                        @else
                                            @php
                                                $shared = $file->sharedUsers->firstWhere('id', Auth::id());
                                                $perm = $shared?->pivot->permission ?? null;
                                            @endphp
                                            @if($perm)
                                                <span class="badge bg-primary">Shared ({{ ucfirst($perm) }})</span>
                                            @else
                                                <span class="badge bg-secondary">Shared</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td>{{ number_format($file->file_size / 1024, 2) }} KB</td>
                                    <td>{{ $file->created_at->format('M d, Y') }}</td>
                                    <td><span class="badge bg-info">{{ $file->download_count }}</span></td>
                                    <td>
                                        @if($file->expires_at)
                                            @if($file->isExpired())
                                                <span class="badge bg-danger">Expired</span>
                                            @else
                                                <span class="expiry-badge badge bg-warning" data-expires="{{ $file->getExpiryTimestampForJs() }}" title="{{ $file->expires_at->toDateTimeString() }} UTC">
                                                    Loading...
                                                </span>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary">Never</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{-- Preview button visible to users with read or edit permission --}}
                                        @if(Auth::user()->hasFilePermission($file, 'read'))
                                            <a href="{{ route('files.preview', $file->id) }}" class="btn btn-sm btn-outline-info" title="Preview">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        @endif

                                        {{-- Only allow download for edit owners/admins or users with edit permission --}}
                                        @if(Auth::user()->hasFilePermission($file, 'edit'))
                                            <a href="{{ route('files.download', $file->id) }}" class="btn btn-sm btn-outline-primary" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        @endif
                                        @if(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())
                                            <a href="{{ route('files.share.form', $file->id) }}" class="btn btn-sm btn-outline-secondary" title="Share">
                                                <i class="fas fa-share-alt"></i>
                                            </a>
                                        @endif

                                        @if(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())
                                            <a href="{{ route('files.edit', $file->id) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="{{ route('files.versions', $file->id) }}" class="btn btn-sm btn-outline-success" title="View Versions">
                                                <i class="fas fa-history"></i>
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('files.delete', $file->id) }}" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this file?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if(!empty($expiredFiles) && $expiredFiles->count())
            <div class="card border-danger mb-4">
                <div class="card-header bg-danger text-white">
                    <i class="fas fa-clock"></i> Expired Files (within 7-day grace period)
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-danger">
                            <tr>
                                <th>Filename</th>
                                <th>Status</th>
                                <th>Size</th>
                                <th>Uploaded</th>
                                <th>Expired At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($expiredFiles as $file)
                                <tr>
                                    <td>{{ Str::limit($file->original_filename, 30) }}</td>
                                    <td><span class="badge bg-danger">Expired</span></td>
                                    <td>{{ number_format($file->file_size / 1024, 2) }} KB</td>
                                    <td>{{ $file->created_at->format('M d, Y') }}</td>
                                    <td>{{ $file->expires_at->format('M d, Y H:i') }} UTC</td>
                                    <td>
                                        @if(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())
                                            <a href="{{ route('files.edit', $file->id) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('files.delete', $file->id) }}" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this expired file?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Permanently">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted">No actions</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- Pagination for active files only -->
            <div class="d-flex justify-content-center mt-4">
                {{-- No pagination for now since both lists are not paginated together --}}
            </div>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        /**
         * Update expiry countdown badges to show time remaining in user's local timezone
         */
        function updateExpiryCountdowns() {
            const badges = document.querySelectorAll('.expiry-badge[data-expires]');
            
            if (badges.length === 0) {
                console.log('No expiry badges found');
                return;
            }
            
            badges.forEach((badge, index) => {
                const expiresIso = badge.getAttribute('data-expires');
                if (!expiresIso) {
                    console.warn('Badge ' + index + ' has no data-expires attribute');
                    return;
                }
                
                try {
                    // Parse ISO 8601 UTC time
                    const expiresUtc = new Date(expiresIso);
                    const now = new Date();
                    
                    // Validate date parsing
                    if (isNaN(expiresUtc.getTime())) {
                        console.error('Invalid date format:', expiresIso);
                        badge.textContent = 'Invalid date';
                        return;
                    }
                    
                    console.log('Badge ' + index + ':', {
                        raw: expiresIso,
                        parsed: expiresUtc.toISOString(),
                        now: now.toISOString(),
                        browser_tz: Intl.DateTimeFormat().resolvedOptions().timeZone
                    });
                    
                    // Calculate time remaining in milliseconds
                    const timeRemaining = expiresUtc - now;
                    
                    if (timeRemaining <= 0) {
                        badge.className = 'expiry-badge badge bg-danger';
                        badge.textContent = 'Expired';
                        return;
                    }
                    
                    // Convert to human-readable format
                    const days = Math.floor(timeRemaining / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((timeRemaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((timeRemaining % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((timeRemaining % (1000 * 60)) / 1000);
                    
                    let text = '';
                    if (days > 0) {
                        text = `${days}d ${hours}h left`;
                    } else if (hours > 0) {
                        text = `${hours}h ${minutes}m left`;
                    } else if (minutes > 0) {
                        text = `${minutes}m ${seconds}s left`;
                    } else {
                        text = `${seconds}s left`;
                    }
                    
                    // Update badge text and styling
                    badge.textContent = text;
                    
                    // Change color based on urgency
                    if (timeRemaining < 1000 * 60 * 60) { // Less than 1 hour
                        badge.className = 'expiry-badge badge bg-danger';
                    } else if (timeRemaining < 1000 * 60 * 60 * 24) { // Less than 1 day
                        badge.className = 'expiry-badge badge bg-warning';
                    } else {
                        badge.className = 'expiry-badge badge bg-info';
                    }
                } catch (e) {
                    console.error('Error parsing expiry time:', e);
                    badge.textContent = 'Error';
                }
            });
        }
        
        // Update countdowns immediately and every second
        console.log('Initializing expiry countdowns');
        updateExpiryCountdowns();
        setInterval(updateExpiryCountdowns, 1000);
    });
</script>
@endsection
