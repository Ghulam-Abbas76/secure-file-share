@extends('layouts.app')

@section('title', $group->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><i class="fas fa-users"></i> {{ $group->name }}</h1>
        <p class="text-muted mb-0">Department: {{ $group->department ?? 'Any' }}</p>
    </div>
    <div>
        <a href="{{ route('groups.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if(session('info'))
    <div class="alert alert-info">{{ session('info') }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Shared Files</span>
                <span class="badge bg-secondary">{{ $groupFiles->count() }}</span>
            </div>
            @if($viewerStatus === 'approved')
                <div class="card-body border-bottom">
                    <form method="POST" action="{{ route('groups.files.store', $group) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-8">
                            <label class="form-label">Choose one of your files</label>
                            <select name="file_id" class="form-select" required>
                                <option value="" disabled selected>Select a file</option>
                                @forelse($userFiles as $file)
                                    <option value="{{ $file->id }}">{{ $file->original_filename }} ({{ $file->created_at->format('Y-m-d') }})</option>
                                @empty
                                    <option value="" disabled>You have no uploads yet</option>
                                @endforelse
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">Share</button>
                        </div>
                    </form>
                </div>
            @else
                <div class="card-body border-bottom text-muted">Join the group to share files.</div>
            @endif
            <div class="list-group list-group-flush">
                @forelse($groupFiles as $file)
                    <div class="list-group-item d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold">{{ $file->original_filename }}</div>
                            <div class="text-muted small">Owner: {{ $file->user->name ?? 'Unknown' }}</div>
                            <div class="text-muted small">
                                Shared by {{ $addedByUsers[$file->pivot->added_by]->name ?? 'Unknown' }}
                                · {{ optional($file->pivot->created_at)->diffForHumans() ?? '' }}
                            </div>
                        </div>
                        <div class="d-flex flex-column gap-2 align-items-end">
                            @if($viewerStatus === 'approved')
                                <a href="{{ route('files.preview', $file) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">Preview</a>
                            @endif
                            @if($viewerStatus === 'approved' && ($isManager || $file->pivot->added_by === Auth::id() || $file->user_id === Auth::id()))
                                <form method="POST" action="{{ route('groups.files.destroy', [$group, $file]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No files shared yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Comments & Updates</span>
                <span class="badge bg-secondary">{{ $comments->count() }}</span>
            </div>
            @if($viewerStatus === 'approved')
                <div class="card-body border-bottom">
                    <form method="POST" action="{{ route('groups.comments.store', $group) }}">
                        @csrf
                        <label class="form-label">Post an update</label>
                        <textarea name="body" class="form-control mb-2" rows="2" required maxlength="1000"></textarea>
                        <button class="btn btn-primary">Comment</button>
                    </form>
                </div>
            @else
                <div class="card-body border-bottom text-muted">Join the group to participate in the discussion.</div>
            @endif
            <div class="list-group list-group-flush">
                @forelse($comments as $comment)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold">{{ $comment->user->name ?? 'Unknown user' }}</div>
                                <div class="text-muted small">{{ $comment->created_at->diffForHumans() }}</div>
                            </div>
                            @if($viewerStatus === 'approved' && ($isManager || $comment->user_id === Auth::id()))
                                <form method="POST" action="{{ route('groups.comments.destroy', [$group, $comment]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </div>
                        <div class="mt-2">{{ $comment->body }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No comments yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between">
                <span>Members</span>
                <span class="badge bg-success">{{ $approved->count() }}</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse($approved as $member)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $member->user->name }}</strong>
                            <div class="text-muted small">{{ $member->user->department ?? 'Unknown dept' }}</div>
                        </div>
                        <div class="d-flex gap-2 align-items-center">
                            <span class="badge bg-primary text-uppercase">{{ $member->role }}</span>
                            @if($canApprove && $member->role !== 'owner')
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu">
                                        @if($member->role === 'member')
                                            <li>
                                                <form method="POST" action="{{ route('groups.members.update-role', [$group, $member]) }}" style="display:inline;">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="role" value="manager">
                                                    <button class="dropdown-item">Promote to Manager</button>
                                                </form>
                                            </li>
                                        @else
                                            <li>
                                                <form method="POST" action="{{ route('groups.members.update-role', [$group, $member]) }}" style="display:inline;">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="role" value="member">
                                                    <button class="dropdown-item">Demote to Member</button>
                                                </form>
                                            </li>
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('groups.members.revoke', [$group, $member]) }}" style="display:inline;">
                                                @csrf
                                                <button class="dropdown-item text-danger">Remove from Group</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No approved members yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header">Pending Join Requests</div>
            <div class="list-group list-group-flush">
                @forelse($pending as $member)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $member->user->name }}</strong>
                            <div class="text-muted small">{{ $member->user->department ?? 'Unknown dept' }}</div>
                        </div>
                        @if($canApprove)
                            <div class="btn-group">
                                <form method="POST" action="{{ route('groups.members.approve', [$group, $member]) }}" class="me-1">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('groups.members.reject', [$group, $member]) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="list-group-item text-muted">No pending requests.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">Invited</div>
            <div class="list-group list-group-flush">
                @forelse($invited as $member)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $member->user->name }}</strong>
                            <div class="text-muted small">Invited by {{ $member->inviter?->name ?? 'unknown' }}</div>
                        </div>
                        <span class="badge bg-warning text-dark">Invited</span>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No outstanding invitations.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($canInvite)
        <div class="card shadow-sm mb-3">
            <div class="card-header">Invite users (filtered by department)</div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="input-group">
                        <input type="text" id="inviteSearch" class="form-control" placeholder="Type a name..." autocomplete="off">
                        <button class="btn btn-outline-secondary" type="button" id="clearInviteSearch">Clear</button>
                    </div>
                    <div id="inviteResults" class="list-group mt-2" style="display:none;"></div>
                </div>
                <form method="POST" action="{{ route('groups.invite', $group) }}" id="inviteForm">
                    @csrf
                    <div id="inviteUserContainer"></div>
                    <button type="submit" class="btn btn-primary w-100" disabled id="inviteSubmit">Send Invites</button>
                </form>
            </div>
        </div>
        @endif

        @if($isOwner)
        <div class="card shadow-sm mb-3 border-danger">
            <div class="card-header bg-danger text-white">
                <strong>Danger Zone</strong>
            </div>
            <div class="card-body">
                <p class="text-muted">Deleting the group will remove all members and revoke access to shared files.</p>
                <form method="POST" action="{{ route('groups.delete', $group) }}" onsubmit="return confirm('Are you sure you want to delete this group? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger w-100">Delete Group</button>
                </form>
            </div>
        </div>
        @endif

        @if($viewerStatus === 'pending')
            <div class="alert alert-info">Your join request is pending approval.</div>
        @elseif($viewerStatus === 'approved')
            <div class="alert alert-success">
                <strong>Your Role:</strong> {{ ucfirst($viewerRole) }}
            </div>
        @elseif($viewerStatus === 'invited')
            <div class="alert alert-warning">You have been invited. Check notifications to accept.</div>
        @else
            <form method="POST" action="{{ route('groups.request-join', $group) }}" class="card shadow-sm">
                @csrf
                <div class="card-body">
                    <p class="mb-2">Request to join this group. Visible to owners/managers.</p>
                    <button class="btn btn-primary w-100">Request to join</button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('inviteSearch');
        const resultsEl = document.getElementById('inviteResults');
        const clearBtn = document.getElementById('clearInviteSearch');
        const idsContainer = document.getElementById('inviteUserContainer');
        const submitBtn = document.getElementById('inviteSubmit');

        if (!searchInput) return;

        let debounceTimer = null;
        let selectedIds = new Set();

        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            const q = e.target.value.trim();
            if (q.length < 2) {
                resultsEl.style.display = 'none';
                resultsEl.innerHTML = '';
                return;
            }
            debounceTimer = setTimeout(() => performSearch(q), 300);
        });

        async function performSearch(query) {
            const url = `{{ route('groups.search-users', $group) }}?q=${encodeURIComponent(query)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) {
                resultsEl.innerHTML = '<div class="list-group-item text-danger">Search failed.</div>';
                resultsEl.style.display = 'block';
                return;
            }
            const users = await res.json();
            if (!users.length) {
                resultsEl.innerHTML = '<div class="list-group-item text-muted">No matches</div>';
            } else {
                resultsEl.innerHTML = users.map(u => `
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-id="${u.id}" data-name="${u.name}">
                        <span>
                            <strong>${u.name}</strong>
                            <span class="text-muted small">${u.department ?? ''}</span>
                        </span>
                        <i class="fas fa-plus-circle text-success"></i>
                    </button>
                `).join('');
            }
            resultsEl.style.display = 'block';
        }

        resultsEl?.addEventListener('click', (e) => {
            const btn = e.target.closest('button[data-id]');
            if (!btn) return;
            const id = btn.getAttribute('data-id');
            if (selectedIds.has(id)) return;
            selectedIds.add(id);
            renderHiddenInputs();
            submitBtn.disabled = selectedIds.size === 0;
            btn.classList.add('active');
        });

        clearBtn?.addEventListener('click', () => {
            searchInput.value = '';
            resultsEl.innerHTML = '';
            resultsEl.style.display = 'none';
            selectedIds.clear();
            renderHiddenInputs();
            submitBtn.disabled = true;
        });

        function renderHiddenInputs() {
            if (!idsContainer) return;
            idsContainer.innerHTML = '';
            selectedIds.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'user_ids[]';
                input.value = id;
                idsContainer.appendChild(input);
            });
        }
    });
</script>
@endpush
