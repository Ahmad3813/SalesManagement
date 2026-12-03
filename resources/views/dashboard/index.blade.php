@extends('layouts.app')

@section('title', 'Dashboard Overview')
@section('page_title', 'Dashboard')

@section('content')
    <div class="dashboard-content">
        {{-- Welcome Banner --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Welcome back, {{ auth()->user()->name }}! 👋</h1>
                <p class="banner-subtitle">Here is what is happening with your projects today.</p>
            </div>
        </div>

        {{-- Stats Grid --}}
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Total Users</span>
                    <span class="stat-icon stat-icon-blue">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </span>
                </div>
                <div class="stat-value">{{ number_format($totalUsers) }}</div>
                <div class="stat-footer">
                    <span class="stat-badge neutral">Live</span>
                    <span class="stat-period">registered users</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Total Companies</span>
                    <span class="stat-icon stat-icon-green">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                            <path d="M9 21V9h6v12"></path>
                            <path d="M7 6h.01M12 6h.01M17 6h.01M7 12h.01M17 12h.01M7 16h.01M17 16h.01"></path>
                        </svg>
                    </span>
                </div>
                <div class="stat-value">{{ number_format($totalCompanies) }}</div>
                <div class="stat-footer">
                    <span class="stat-badge neutral">Live</span>
                    <span class="stat-period">registered companies</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Total Contracts</span>
                    <span class="stat-icon stat-icon-purple">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"></path>
                            <path d="M14 2v6h6M8 13h8M8 17h6"></path>
                        </svg>
                    </span>
                </div>
                <div class="stat-value">{{ number_format($totalContracts) }}</div>
                <div class="stat-footer">
                    <span class="stat-badge neutral">Live</span>
                    <span class="stat-period">created contracts</span>
                </div>
            </div>
        </div>
    </div>
@endsection
