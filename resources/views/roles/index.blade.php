@extends('layouts.app')

@section('title', 'Roles Management')

@section('content')
    <div class="dashboard-content">

        {{-- Page Header --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Roles Management</h1>
                <p class="banner-subtitle">Create and manage user roles and permissions.</p>
            </div>
            <a href="{{ route('roles.create') }}" class="btn btn-primary">
                + New Role
            </a>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        {{-- Roles Table --}}
        <div class="stat-card" style="padding: 0; overflow: hidden;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Role Name</th>
                        <th>Users Count</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <span class="role-badge">{{ $role->name }}</span>
                            </td>
                            <td>{{ $role->users_count }}</td>
                            <td>{{ $role->created_at->format('M d, Y') }}</td>
                            <td>
                                <div class="action-buttons">
                                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-secondary">
                                        Edit
                                    </a>
                                    <form action="{{ route('roles.destroy', $role) }}" method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete the {{ $role->name }} role?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                No roles found. <a href="{{ route('roles.create') }}">Create the first one</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($roles->hasPages())
            <div style="margin-top: 1rem;">
                {{ $roles->links() }}
            </div>
        @endif

    </div>
@endsection

