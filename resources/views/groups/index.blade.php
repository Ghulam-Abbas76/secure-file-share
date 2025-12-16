@extends('layouts.app')

@section('title', 'Groups')

@section('content')
<div class="page-header d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0"><i class="fas fa-users"></i> Groups</h1>
        <p class="text-muted mb-0">Create teams by department and manage membership.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <strong>Create Group</strong>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('groups.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description (optional)</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department (defaults to yours)</label>
                        <input type="text" name="department" class="form-control" value="{{ Auth::user()->department }}">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Create</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header"><strong>Owned by you</strong></div>
            <div class="list-group list-group-flush">
                @forelse($owned as $group)
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="{{ route('groups.show', $group) }}">
                        <div>
                            <div class="fw-bold">{{ $group->name }}</div>
                            <small class="text-muted">Department: {{ $group->department ?? 'Any' }}</small>
                        </div>
                        <span class="badge bg-primary">Owner</span>
                    </a>
                @empty
                    <div class="list-group-item text-muted">No groups owned yet.</div>
                @endforelse
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><strong>Member of</strong></div>
            <div class="list-group list-group-flush">
                @forelse($memberOf as $group)
                    <a class="list-group-item list-group-item-action" href="{{ route('groups.show', $group) }}">{{ $group->name }}</a>
                @empty
                    <div class="list-group-item text-muted">You are not a member of any group yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
