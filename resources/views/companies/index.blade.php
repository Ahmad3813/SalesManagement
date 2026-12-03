@extends('layouts.app')

@section('title', 'Companies Management')
@section('page_title', 'Companies')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Companies Management</h1>
                <p class="banner-subtitle">View companies, assigned sales employees, and contract activity.</p>
            </div>
            <a href="{{ route('company.create') }}" class="btn btn-primary">+ New Company</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <div class="company-grid">
            @forelse ($companies as $company)
                <article class="company-card">
                    <a href="{{ route('company.show', $company->id) }}" class="company-card-link"
                        aria-label="View {{ $company->name }}"></a>
                    <div class="company-card-header">
                        <span class="company-avatar"
                            aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>
                        <div class="company-card-title">
                            <h2>{{ $company->name }}</h2>
                            <span>{{ $company->location }}</span>
                        </div>
                    </div>

                    <div class="company-contact-list">
                        <div class="company-contact-item">
                            <span class="company-contact-label">Phone</span>
                            <a href="tel:{{ $company->phone }}">{{ $company->phone }}</a>
                        </div>
                        <div class="company-contact-item">
                            <span class="company-contact-label">Sales employees</span>
                            <strong>{{ $company->users_count }}</strong>
                        </div>
                        <div class="company-contact-item">
                            <span class="company-contact-label">Contracts</span>
                            <strong>{{ $company->contracts_count }}</strong>
                        </div>
                    </div>

                    <div class="company-team">
                        <span class="company-contact-label">Company Owner</span>
                        <div class="company-team-list">
                            @forelse ($company->users as $user)
                                <span class="company-team-member" title="{{ $user->email }}">
                                    <span class="company-team-initial"
                                        aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    {{ $user->name }}
                                </span>
                            @empty
                                <span class="company-team-empty">No sales employees assigned.</span>
                            @endforelse
                        </div>
                    </div>
                </article>
            @empty
                <div class="company-empty-state">
                    <span class="company-empty-icon" aria-hidden="true">◇</span>
                    <h2>No companies found</h2>
                    <p>Create the first company to start organizing sales relationships.</p>
                    <a href="{{ route('company.create') }}" class="btn btn-primary">Create Company</a>
                </div>
            @endforelse
        </div>

        @if ($companies->hasPages())
            <div class="pagination-wrapper">{{ $companies->links() }}</div>
        @endif
    </div>
@endsection