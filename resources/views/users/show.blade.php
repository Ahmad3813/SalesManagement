@extends('layouts.app')

@section('title', 'User Details')
@section('page_title', 'User Details')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">{{ $user->name }}</h1>
                <p class="banner-subtitle">View user information and assigned Role.</p>
            </div>
            <a href="{{ route('user.index') }}" class="btn btn-secondary">← Back to Users</a>
        </div>

        <div class="form-card user-details-card">
            <div class="user-details-header">
                <span class="user-avatar user-avatar-large" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div>
                    <h2>{{ $user->name }}</h2>
                    <p>{{ $user->email }}</p>
                </div>
            </div>
            <div class="details-grid">
                <div class="detail-item">
                    <span class="summary-label">Email</span>
                    <strong>{{ $user->email }}</strong>
                </div>
                <div class="detail-item">
                    <span class="summary-label">Phone</span>
                    <strong>{{ $user->phone ?: 'Not provided' }}</strong>
                </div>
                <div class="detail-item">
                    <span class="summary-label">Role</span>
                    <strong>{{ $user->roles->pluck('name')->join(', ') ?: 'No Role assigned' }}</strong>
                </div>
                <div class="detail-item">
                    <span class="summary-label">Joined</span>
                    <strong>{{ $user->created_at->format('M d, Y') }}</strong>
                </div>
            </div>
        </div>
    </div>
@endsection
