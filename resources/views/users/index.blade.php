@extends('layouts.app')

@section('title', 'Users Management')
@section('page_title', 'Users')

@section('content')
    <div class="dashboard-content">

        {{-- Page Header --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Users Management</h1>
                <p class="banner-subtitle">View, create, and manage all system users.</p>
            </div>
            <a href="{{ route('user.create') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <line x1="19" y1="8" x2="19" y2="14"></line>
                    <line x1="22" y1="11" x2="16" y2="11"></line>
                </svg>
                New User
            </a>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">
                {{ session('error') }}
            </div>
        @endif

        {{-- Users Table --}}
        <div class="table-panel">
            <div class="table-panel-header">
                <div>
                    <h2>All Users</h2>
                    <p>Manage account details and assigned roles.</p>
                </div>
                <span class="record-count">{{ $users->total() }} users</span>
            </div>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <div class="user-cell">
                                        <span class="user-avatar"
                                            aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        <strong>{{ $user->name }}</strong>
                                    </div>
                                </td>
                                <td class="text-muted">{{ $user->email }}</td>
                                <td class="text-muted">{{ $user->phone ?: '—' }}</td>
                                <td>
                                    @foreach ($user->roles as $role)
                                        <span class="role-badge">{{ $role->name }}</span>
                                    @endforeach
                                </td>
                                <td>{{ $user->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="{{ route('user.edit', $user->id) }}" class="icon-action"
                                            aria-label="Edit {{ $user->name }}" title="Edit user">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                            </svg>
                                        </a>
                                        @if ((int) auth()->id() !== $user->id)
                                            <form action="{{ route('user.destroy', $user) }}" method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete {{ $user->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="icon-action icon-action-danger"
                                                    aria-label="Delete {{ $user->name }}" title="Delete user">
                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                        stroke-linejoin="round">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path d="M19 6l-1 14H6L5 6m3 0V4h8v2"></path>
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <span class="icon-action icon-action-disabled"
                                                title="You cannot delete your own account"
                                                aria-label="You cannot delete your own account">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6l-1 14H6L5 6m3 0V4h8v2"></path>
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-table-state">
                                    No users found. <a href="{{ route('user.create') }}">Create the first one</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination --}}
        @if ($users->hasPages())
            <div class="pagination-wrapper">
                {{ $users->links() }}
            </div>
        @endif

    </div>
@endsection