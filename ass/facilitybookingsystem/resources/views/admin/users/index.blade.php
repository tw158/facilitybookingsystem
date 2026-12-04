@extends('layouts.user')
@section('title', 'Manage users')
@section('content')
    <div class="app-page-heading"><div><h1>Manage users</h1><p class="text-body-secondary mb-0">Find accounts and manage access.</p></div><span class="soft-icon"><i class="bx bx-group" aria-hidden="true"></i></span></div>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex flex-column flex-sm-row align-items-sm-end gap-2">
                <div class="flex-grow-1">
                    <label class="form-label" for="search">Search users</label>
                    <input class="form-control" type="search" id="search" name="search" value="{{ $search }}"
                        maxlength="100" placeholder="Name, email or University ID">
                </div>
                <button class="btn btn-primary" type="submit"><i class="bx bx-search me-1" aria-hidden="true"></i>Search</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Clear</a>
            </form>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">University ID</th>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>{{ $user->university_id }}</td>
                            <td class="fw-semibold">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <span @class(['badge', 'bg-label-primary' => $user->role === 'admin', 'bg-label-info' => $user->role === 'lecturer', 'bg-label-secondary' => !in_array($user->role, ['admin', 'lecturer'], true)])>{{ ucfirst($user->role) }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $user->status === 'active' ? 'bg-label-success' : 'bg-label-secondary' }}">{{ ucfirst($user->status) }}</span>
                            </td>
                            <td><a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary">View details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-body-secondary py-4">No matching users.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="card-body">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection