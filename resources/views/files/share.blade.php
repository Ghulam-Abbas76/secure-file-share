@extends('layouts.app')

@section('title', 'Share File')

@section('content')
<style>
    :root {
        --primary-color: #0066ff;
        --success-color: #00c853;
        --warning-color: #ff9800;
        --danger-color: #f44336;
        --text-primary: #1a1a1a;
        --text-secondary: #6b7280;
        --border-color: #e5e7eb;
        --bg-light: #f9fafb;
        --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
        --shadow-md: 0 4px 6px rgba(0,0,0,0.07);
        --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
    }

    .share-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-header {
        background: white;
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
    }

    .page-header h1 {
        font-size: 1.875rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .page-header p {
        color: var(--text-secondary);
        font-size: 0.95rem;
    }

    .section-card {
        background: white;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        margin-bottom: 1.5rem;
        overflow: hidden;
        transition: all 0.2s ease;
    }

    .section-card:hover {
        box-shadow: var(--shadow-md);
    }

    .section-header {
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--border-color);
        background: var(--bg-light);
    }

    .section-header h2 {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .section-body {
        padding: 2rem;
    }

    .search-box {
        position: relative;
        margin-bottom: 1.5rem;
    }

    .search-input {
        width: 100%;
        padding: 0.875rem 1rem 0.875rem 3rem;
        border: 2px solid var(--border-color);
        border-radius: 10px;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        background: white;
    }

    .search-input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
    }

    .search-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-secondary);
        pointer-events: none;
    }

    #searchResults {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid var(--border-color);
        border-radius: 10px;
        margin-top: 0.5rem;
        max-height: 350px;
        overflow-y: auto;
        box-shadow: var(--shadow-lg);
        z-index: 1000;
    }

    #searchResults .search-result-item {
        padding: 1rem 1.25rem;
        cursor: pointer;
        transition: all 0.15s ease;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    #searchResults .search-result-item:last-child {
        border-bottom: none;
    }

    #searchResults .search-result-item:hover {
        background: var(--bg-light);
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-color), #0052cc);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .user-card {
        background: white;
        border: 2px solid var(--border-color);
        border-radius: 10px;
        padding: 1.25rem;
        transition: all 0.2s ease;
        height: 100%;
    }

    .user-card:hover {
        border-color: var(--primary-color);
        box-shadow: var(--shadow-md);
    }

    .user-card.revoked {
        border-color: var(--danger-color);
        opacity: 0.8;
        background: #fff5f5;
    }

    .user-card.pending {
        border-color: var(--warning-color);
        background: #fffbf0;
    }

    .user-card.declined {
        border-color: #9ca3af;
        background: #f9fafb;
        opacity: 0.7;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        margin-bottom: 1rem;
    }

    .user-details h6 {
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0 0 0.25rem 0;
    }

    .user-details p {
        font-size: 0.8rem;
        color: var(--text-secondary);
        margin: 0;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.375rem 0.75rem;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-badge.active {
        background: #d1fae5;
        color: #065f46;
    }

    .status-badge.revoked {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-badge.pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-badge.declined {
        background: #e5e7eb;
        color: #374151;
    }

    .form-group-modern {
        margin-bottom: 1rem;
    }

    .form-group-modern label {
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control-modern {
        width: 100%;
        padding: 0.625rem 0.875rem;
        border: 2px solid var(--border-color);
        border-radius: 8px;
        font-size: 0.875rem;
        transition: all 0.2s ease;
        background: white;
    }

    .form-control-modern:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
    }

    .form-control-modern:disabled {
        background: var(--bg-light);
        cursor: not-allowed;
    }

    .btn-modern {
        padding: 0.625rem 1.25rem;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }

    .btn-primary-modern {
        background: var(--primary-color);
        color: white;
    }

    .btn-primary-modern:hover {
        background: #0052cc;
        transform: translateY(-1px);
        box-shadow: var(--shadow-md);
    }

    .btn-success-modern {
        background: var(--success-color);
        color: white;
    }

    .btn-success-modern:hover {
        background: #00a844;
    }

    .btn-warning-modern {
        background: var(--warning-color);
        color: white;
    }

    .btn-warning-modern:hover {
        background: #f57c00;
    }

    .btn-danger-modern {
        background: var(--danger-color);
        color: white;
    }

    .btn-danger-modern:hover {
        background: #d32f2f;
    }

    .btn-outline-modern {
        background: white;
        color: var(--text-primary);
        border: 2px solid var(--border-color);
    }

    .btn-outline-modern:hover {
        border-color: var(--primary-color);
        color: var(--primary-color);
    }

    .btn-sm-modern {
        padding: 0.5rem 1rem;
        font-size: 0.8rem;
    }

    .btn-lg-modern {
        padding: 0.875rem 2rem;
        font-size: 1rem;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: var(--text-secondary);
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }

    .empty-state h4 {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .empty-state p {
        font-size: 0.875rem;
    }

    .divider {
        height: 1px;
        background: var(--border-color);
        margin: 1.5rem 0;
    }

    .info-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.25rem 0.625rem;
        background: var(--bg-light);
        border-radius: 6px;
        font-size: 0.75rem;
        color: var(--text-secondary);
        border: 1px solid var(--border-color);
    }

    .alert-modern {
        padding: 1rem 1.25rem;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        border-left: 4px solid;
    }

    .alert-success-modern {
        background: #d1fae5;
        border-color: var(--success-color);
        color: #065f46;
    }

    .alert-error-modern {
        background: #fee2e2;
        border-color: var(--danger-color);
        color: #991b1b;
    }

    .alert-info-modern {
        background: #dbeafe;
        border-color: #0066ff;
        color: #1e40af;
    }
</style>
<div class="share-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h1><i class="fas fa-share-alt" style="color: var(--primary-color);"></i> Share File</h1>
                <p class="mb-2"><strong>{{ $file->original_filename }}</strong></p>
                <div class="d-flex gap-2">
                    <span class="info-pill">
                        <i class="fas fa-file"></i> {{ number_format($file->size / 1024, 2) }} KB
                    </span>
                    <span class="info-pill">
                        <i class="fas fa-clock"></i> Uploaded {{ $file->created_at->diffForHumans() }}
                    </span>
                </div>
            </div>
            <a href="{{ route('files.list') }}" class="btn-outline-modern btn-modern">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <!-- Alerts -->
    @if(session('success'))
        <div class="alert-modern alert-success-modern">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="alert-modern alert-error-modern">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('info'))
        <div class="alert-modern alert-info-modern">
            <i class="fas fa-info-circle"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    <!-- Invite New Users Section -->
    <div class="section-card">
        <div class="section-header">
            <h2>
                <i class="fas fa-user-plus" style="color: var(--primary-color);"></i>
                Invite People
            </h2>
        </div>
        <div class="section-body">
            <div class="mb-3">
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" 
                           id="userSearch" 
                           class="form-control border-start-0" 
                           placeholder="Search by name..."
                           autocomplete="off">
                    <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="searchResults" class="list-group mt-2 shadow-sm" style="display: none;"></div>
            </div>

            <form method="POST" action="{{ route('files.share.store', ['file' => $file->id]) }}" id="newShareForm">
                @csrf
                
                <div id="selectedUsersContainer" style="display: none;">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Selected Users:</strong> Configure permissions and optional password protection below
                    </div>
                    
                    <div id="sharedUsersBody" class="row g-3 mb-3">
                        <!-- Dynamically added user cards -->
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-primary-modern btn-modern btn-lg-modern">
                            <i class="fas fa-paper-plane"></i> Send Invitations
                        </button>
                        <button type="button" class="btn-outline-modern btn-modern btn-lg-modern" onclick="clearAllSelections()">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Currently Shared With Section -->
    @if(count($sharedUsers) > 0)
    <div class="section-card">
        <div class="section-header">
            <h2>
                <i class="fas fa-users" style="color: var(--success-color);"></i>
                People with Access
                <span class="status-badge active ms-2">{{ count($sharedUsers) }}</span>
            </h2>
        </div>
        <div class="section-body">
            <!-- Display All Users (Active + Revoked) -->
            <div class="row g-3 mb-4">
                @foreach($sharedUsers as $user)
                @php 
                    $revoked = $revocationStatus[$user->id] ?? ['is_revoked' => false];
                    $isRevoked = $revoked['is_revoked'];
                @endphp
                
                <div class="col-md-6">
                    <div class="user-card {{ $isRevoked ? 'revoked' : '' }}">
                        <div class="user-info">
                            <div class="user-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</div>
                            <div class="user-details flex-grow-1">
                                <h6>{{ $user->name }}</h6>
                                <p>{{ $user->email }}</p>
                            </div>
                            @if($isRevoked)
                                <span class="status-badge revoked">
                                    <i class="fas fa-ban"></i> Revoked
                                </span>
                            @else
                                <span class="status-badge active">
                                    <i class="fas fa-check"></i> Active
                                </span>
                            @endif
                        </div>

                        @if($isRevoked)
                            <div class="alert-modern alert-error-modern" style="padding: 0.75rem; margin-bottom: 0.75rem;">
                                <i class="fas fa-info-circle"></i>
                                <small>Access revoked {{ $revoked['revoked_at']?->diffForHumans() }}. Click Restore to re-enable.</small>
                            </div>
                        @endif

                        <div class="action-buttons">
                            @if($isRevoked)
                                <form method="POST" action="{{ route('files.restore-access', ['file' => $file, 'user' => $user]) }}" style="flex: 1;">
                                    @csrf
                                    <button type="submit" class="btn-success-modern btn-modern btn-sm-modern w-100">
                                        <i class="fas fa-undo"></i> Restore Access
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('files.revoke-access', ['file' => $file, 'user' => $user]) }}" 
                                      onsubmit="return confirm('Revoke access for {{ $user->name }}?');" style="flex: 1;">
                                    @csrf
                                    <button type="submit" class="btn-warning-modern btn-modern btn-sm-modern w-100">
                                        <i class="fas fa-ban"></i> Revoke Access
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- Edit Permissions Form (Only Active Users) -->
            <div class="divider"></div>
            <h6 style="font-weight: 600; color: var(--text-primary); margin-bottom: 1rem;">
                <i class="fas fa-edit"></i> Manage Permissions
            </h6>

            <form method="POST" action="{{ route('files.share.store', ['file' => $file->id]) }}">
                @csrf
                
                <div class="row g-3">
                    @foreach($sharedUsers as $user)
                    @php 
                        $p = $current[$user->id] ?? 'none';
                        $pwdInfo = $passwords[$user->id] ?? [];
                        $hasPassword = $pwdInfo['has_password'] ?? false;
                        $mode = $pwdInfo['mode'] ?? 'always';
                        $revoked = $revocationStatus[$user->id] ?? ['is_revoked' => false];
                        $isRevoked = $revoked['is_revoked'];
                    @endphp
                    
                    @if(!$isRevoked)
                    <div class="col-md-6">
                        <div class="user-card">
                            <div class="user-info" style="margin-bottom: 0.75rem;">
                                <div class="user-avatar" style="width: 32px; height: 32px; font-size: 0.875rem;">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                                <div class="user-details">
                                    <h6 style="font-size: 0.875rem;">{{ $user->name }}</h6>
                                </div>
                            </div>

                            <div class="form-group-modern">
                                <label>Permission Level</label>
                                <select name="permissions[{{ $user->id }}]" class="form-control-modern">
                                    <option value="read" @if($p === 'read') selected @endif>👁️ Read Only</option>
                                    <option value="edit" @if($p === 'edit') selected @endif>✏️ Can Edit</option>
                                    <option value="none">🗑️ Remove Access</option>
                                </select>
                            </div>

                            <div class="form-group-modern">
                                <label>
                                    Password Protection
                                    @if($hasPassword)
                                        <span class="info-pill" style="margin-left: 0.5rem;">
                                            <i class="fas fa-lock"></i> Protected
                                        </span>
                                    @endif
                                </label>
                                <div class="d-flex gap-2">
                                    <input type="password" 
                                           name="passwords[{{ $user->id }}]" 
                                           class="form-control-modern" 
                                           placeholder="{{ $hasPassword ? 'Change password' : 'Set password (optional)' }}"
                                           style="flex: 1;">
                                    <select name="password_modes[{{ $user->id }}]" class="form-control-modern" style="width: 130px;">
                                        <option value="always" @if($mode === 'always') selected @endif>Every time</option>
                                        <option value="once" @if($mode === 'once') selected @endif>First time</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endforeach
                </div>

                <div class="mt-3 text-center">
                    <button type="submit" class="btn-primary-modern btn-modern btn-lg-modern">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Pending Invitations Section -->
    @if(count($pendingInvitations) > 0)
    <div class="section-card">
        <div class="section-header">
            <h2>
                <i class="fas fa-clock" style="color: var(--warning-color);"></i>
                Pending Invitations
                <span class="status-badge pending ms-2">{{ count($pendingInvitations) }}</span>
            </h2>
        </div>
        <div class="section-body">
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9rem;">
                These users have been invited but haven't responded yet
            </p>

            <div class="row g-3">
                @foreach($pendingInvitations as $invitation)
                @php
                    $message = json_decode($invitation->message, true);
                    $permission = $message['permission'] ?? 'read';
                    $hasPassword = !empty($message['password_hash']);
                @endphp
                <div class="col-md-6">
                    <div class="user-card pending">
                        <div class="user-info">
                            <div class="user-avatar">{{ strtoupper(substr($invitation->toUser->name, 0, 2)) }}</div>
                            <div class="user-details flex-grow-1">
                                <h6>{{ $invitation->toUser->name }}</h6>
                                <p><i class="far fa-clock"></i> Invited {{ $invitation->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="status-badge pending">
                                <i class="fas fa-hourglass-half"></i> Pending
                            </span>
                        </div>
                        
                        <div class="d-flex gap-2 flex-wrap" style="margin-top: 0.75rem;">
                            <span class="info-pill">
                                <i class="fas fa-{{ $permission === 'read' ? 'eye' : 'edit' }}"></i>
                                {{ ucfirst($permission) }}
                            </span>
                            @if($hasPassword)
                                <span class="info-pill">
                                    <i class="fas fa-lock"></i> Password Protected
                                </span>
                            @endif
                            @if($invitation->expires_at)
                                <span class="info-pill">
                                    <i class="far fa-clock"></i> Expires {{ $invitation->expires_at->diffForHumans() }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Declined Invitations Section -->
    @php
        $declinedInvitations = App\Models\Notification::where('file_id', $file->id)
            ->where('type', 'share_invite')
            ->where('status', 'declined')
            ->with('toUser')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();
    @endphp

    @if(count($declinedInvitations) > 0)
    <div class="section-card">
        <div class="section-header">
            <h2>
                <i class="fas fa-times-circle" style="color: #6b7280;"></i>
                Declined Invitations
                <span class="status-badge declined ms-2">{{ count($declinedInvitations) }}</span>
            </h2>
        </div>
        <div class="section-body">
            <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9rem;">
                These users declined access to this file
            </p>

            <div class="row g-3">
                @foreach($declinedInvitations as $invitation)
                <div class="col-md-6">
                    <div class="user-card declined">
                        <div class="user-info">
                            <div class="user-avatar" style="background: linear-gradient(135deg, #9ca3af, #6b7280);">
                                {{ strtoupper(substr($invitation->toUser->name, 0, 2)) }}
                            </div>
                            <div class="user-details flex-grow-1">
                                <h6>{{ $invitation->toUser->name }}</h6>
                                <p>
                                    <i class="fas fa-envelope"></i> Invited {{ $invitation->created_at->diffForHumans() }}
                                    <span class="mx-1">•</span>
                                    <i class="fas fa-times"></i> Declined {{ $invitation->updated_at->diffForHumans() }}
                                </p>
                            </div>
                            <span class="status-badge declined">
                                <i class="fas fa-times-circle"></i> Declined
                            </span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

</div>
<!-- End share-container -->

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('userSearch');
        const searchResults = document.getElementById('searchResults');
        const clearBtn = document.getElementById('clearSearch');
        const sharedUsersBody = document.getElementById('sharedUsersBody');
        const selectedContainer = document.getElementById('selectedUsersContainer');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        
        let selectedUsers = new Map(); // userId -> {id, name}
        let debounceTimer = null;

        // Debounced search
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const query = e.target.value.trim();
            
            console.log(`[DEBUG] Input detected. Query: "${query}"`);

            if (query.length < 2) {
                searchResults.style.display = 'none';
                searchResults.innerHTML = '';
                return;
            }

            console.log('[DEBUG] Query is long enough. Setting timeout for search...');
            debounceTimer = setTimeout(() => performSearch(query), 300);
        });

        async function performSearch(query) {
            console.log(`[DEBUG] Performing search for: "${query}"`);
            try {
                const url = `{{ route('files.search-users') }}?q=${encodeURIComponent(query)}`;
                console.log(`[DEBUG] Fetching from URL: ${url}`);

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                console.log(`[DEBUG] Response status: ${response.status}`);
                if (!response.ok) throw new Error('Search failed with status ' + response.status);
                
                const users = await response.json();
                console.log('[DEBUG] Found users:', users);
                displaySearchResults(users);
            } catch (error) {
                console.error('[DEBUG] Search error:', error);
                searchResults.innerHTML = '<div class="list-group-item text-danger">Search failed. Please try again.</div>';
                searchResults.style.display = 'block';
            }
        }

        function displaySearchResults(users) {
            if (users.length === 0) {
                searchResults.innerHTML = '<div class="list-group-item text-muted">No users found</div>';
                searchResults.style.display = 'block';
                return;
            }

            console.log(`[DEBUG] Displaying ${users.length} search results.`);
            searchResults.innerHTML = users.map(user => `
                <button type="button" 
                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                        onclick="selectUser(${user.id}, '${user.name.replace(/'/g, "\\'")}')">
                    <div>
                        <i class="fas fa-user-circle text-primary"></i>
                        <strong>${user.name}</strong>
                    </div>
                    <i class="fas fa-plus-circle text-success"></i>
                </button>
            `).join('');
            
            searchResults.style.display = 'block';
        }

        // Make selectUser globally available
        window.selectUser = function(userId, userName) {
            console.log(`[DEBUG] User selected: ID=${userId}, Name=${userName}`);
            if (selectedUsers.has(userId)) {
                alert('User already added');
                return;
            }

            selectedUsers.set(userId, { id: userId, name: userName });
            renderSelectedUsers();
            
            // Clear search
            searchInput.value = '';
            searchResults.style.display = 'none';
            searchResults.innerHTML = '';
        };

        // Clear button
        clearBtn.addEventListener('click', () => {
            console.log('[DEBUG] Clear button clicked.');
            searchInput.value = '';
            searchResults.style.display = 'none';
            searchResults.innerHTML = '';
        });

        window.removeUser = function(userId) {
            selectedUsers.delete(userId);
            renderSelectedUsers();
        };

        window.clearAllSelections = function() {
            if (selectedUsers.size === 0) return;
            if (confirm('Clear all selected users?')) {
                selectedUsers.clear();
                renderSelectedUsers();
            }
        };

        function renderSelectedUsers() {
            if (selectedUsers.size === 0) {
                selectedContainer.style.display = 'none';
                sharedUsersBody.innerHTML = '';
                return;
            }

            selectedContainer.style.display = 'block';
            
            sharedUsersBody.innerHTML = Array.from(selectedUsers.values()).map(user => `
                <div class="col-md-6">
                    <div class="user-card">
                        <div class="user-info" style="margin-bottom: 1rem;">
                            <div class="user-avatar">${user.name.substring(0, 2).toUpperCase()}</div>
                            <div class="user-details flex-grow-1">
                                <h6>${user.name}</h6>
                                <p style="margin: 0; font-size: 0.8rem; color: var(--text-secondary);">Configuring access...</p>
                            </div>
                            <button type="button" class="btn-danger-modern btn-modern btn-sm-modern" 
                                    onclick="removeUser(${user.id})" title="Remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>

                        <div class="form-group-modern">
                            <label>Permission Level</label>
                            <select name="permissions[${user.id}]" class="form-control-modern" required>
                                <option value="">Choose permission...</option>
                                <option value="read" selected>👁️ Read Only</option>
                                <option value="edit">✏️ Can Edit</option>
                            </select>
                        </div>

                        <div class="form-group-modern">
                            <label>Password Protection <span style="font-size: 0.75rem; color: var(--text-secondary); font-weight: normal;">(Optional)</span></label>
                            <div class="d-flex gap-2">
                                <input type="password" 
                                       name="passwords[${user.id}]" 
                                       class="form-control-modern" 
                                       placeholder="Set password (optional)"
                                       style="flex: 1;">
                                <select name="password_modes[${user.id}]" class="form-control-modern" style="width: 130px;">
                                    <option value="always">Every time</option>
                                    <option value="once">First time</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Hide search results when clicking outside
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
    });
</script>

@endsection
