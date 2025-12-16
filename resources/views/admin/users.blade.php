@extends('layouts.app')

@section('title', 'Manage Users')

@section('content')
<h2 class="mb-4">
    <i class="fas fa-users"></i> Manage Users
</h2>

<div class="card mb-4">
    <div class="card-header bg-light">
        <h5 class="mb-0">Search Users</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users') }}" class="row g-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search by name or email">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Role</th>
                    <th>Files</th>
                    <th>Downloads</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.update-role', $user->id) }}" style="display: inline;">
                                @csrf
                                <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                                <input type="text" name="department" value="{{ $user->department }}" class="form-control form-control-sm" placeholder="Dept" style="width: 100px; display: inline-block;" onchange="this.form.submit()">
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.update-role', $user->id) }}" style="display: inline;" class="d-inline">
                                @csrf
                                <input type="hidden" name="department" value="{{ $user->department }}">
                                <select name="role_id" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto; display: inline-block;">
                                    <option value="1" {{ $user->role_id == 1 ? 'selected' : '' }}>Admin</option>
                                    <option value="2" {{ $user->role_id == 2 ? 'selected' : '' }}>User</option>
                                </select>
                            </form>
                        </td>
                        <td>{{ $user->files_count ?? 0 }}</td>
                        <td>{{ $user->download_logs_count ?? 0 }}</td>
                        <td>{{ $user->created_at->format('M d, Y') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.deactivate', $user->id) }}" style="display: inline;" onsubmit="return confirm('Are you sure?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="fas fa-ban"></i> Deactivate
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            No users found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<div class="d-flex justify-content-center mt-4">
    {{ $users->links('pagination::bootstrap-5') }}
</div>
@endsection
