@extends('layouts.app')

@section('title', 'Contracts Management')
@section('page_title', 'Contracts')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text"><h1 class="banner-title">Contracts Management</h1><p class="banner-subtitle">View contract ownership, value, status, and assigned sales employees.</p></div>
            <a href="{{ route('contracts.create') }}" class="btn btn-primary">+ New Contract</a>
        </div>

        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

        <div class="contract-grid">
            @forelse ($contracts as $contract)
                <article class="contract-card">
                    <a href="{{ route('contracts.show', $contract->id) }}" class="contract-card-link" aria-label="View contract {{ $contract->id }}"></a>
                    <div class="contract-card-header">
                        <div>
                            <span class="contract-number">Contract #{{ $contract->id }}</span>
                            <h2>{{ $contract->company->name }}</h2>
                        </div>
                        <span class="contract-status contract-status-{{ $contract->status }}">{{ ucfirst($contract->status) }}</span>
                    </div>

                    <div class="contract-card-value">
                        <span class="company-contact-label">Final price</span>
                        <strong>{{ number_format((float) $contract->final_price, 2) }}</strong>
                    </div>

                    <div class="contract-card-meta">
                        <div><span class="company-contact-label">Type</span><strong>{{ ucfirst($contract->type) }}</strong></div>
                        <div><span class="company-contact-label">Sales employee</span><strong>{{ $contract->user->name }}</strong></div>
                    </div>

                    <div class="contract-card-footer">
                        <span>{{ $contract->contract_details_count }} {{ str('item')->plural($contract->contract_details_count) }}</span>
                        <span>{{ $contract->contract_notes_count }} {{ str('note')->plural($contract->contract_notes_count) }}</span>
                        <span class="contract-view-hint">View →</span>
                    </div>
                </article>
            @empty
                <div class="company-empty-state">
                    <span class="company-empty-icon" aria-hidden="true">◇</span>
                    <h2>No contracts found</h2>
                    <p>Create the first contract to start tracking customer agreements.</p>
                    <a href="{{ route('contracts.create') }}" class="btn btn-primary">Create Contract</a>
                </div>
            @endforelse
        </div>

        @if ($contracts->hasPages())<div class="pagination-wrapper">{{ $contracts->links() }}</div>@endif
    </div>
@endsection
