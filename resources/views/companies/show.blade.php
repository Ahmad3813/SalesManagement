@extends('layouts.app')

@section('title', 'Company Details')
@section('page_title', 'Company Details')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">{{ $company->name }}</h1>
                <p class="banner-subtitle">Company profile, sales employees, company representatives, and contracts.</p>
            </div>
            <div class="banner-actions">
                <a href="{{ route('company.index') }}" class="btn btn-secondary">← Back to Companies</a>
                <a href="{{ route('company.edit', $company->id) }}" class="btn btn-primary">Edit Company</a>
                <form action="{{ route('company.destroy', $company->id) }}" method="POST"
                    onsubmit="return confirm('Are you sure you want to delete {{ $company->name }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete Company</button>
                </form>
            </div>
        </div>

        <div class="company-profile-grid">
            <section class="form-card company-profile-card company-profile-card-full">
                <div class="form-card-header">
                    <span class="company-avatar company-avatar-large"
                        aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>
                    <div>
                        <h2>Company Information</h2>
                        <p>Primary contact and location details.</p>
                    </div>
                </div>
                <div class="company-profile-details company-profile-details-wide">
                    <div class="detail-item"><span class="summary-label">Company
                            Name</span><strong>{{ $company->name }}</strong></div>
                    <div class="detail-item"><span
                            class="summary-label">Location</span><strong>{{ $company->location }}</strong></div>
                    <div class="detail-item"><span class="summary-label">Phone</span><a
                            href="tel:{{ $company->phone }}">{{ $company->phone }}</a></div>
                    <div class="detail-item"><span
                            class="summary-label">Created</span><strong>{{ $company->created_at->format('M d, Y') }}</strong>
                    </div>
                </div>
            </section>

            <section class="form-card company-profile-card">
                <div class="form-card-header">
                    <div>
                        <h2>Sales Employees</h2>
                        <p>Employees assigned to manage this company.</p>
                    </div>
                    <span class="record-count">{{ $salesEmployees->count() }} assigned</span>
                </div>
                <div class="company-profile-team">
                    @forelse ($salesEmployees as $employee)
                        <div class="company-profile-user">
                            <span class="user-avatar"
                                aria-hidden="true">{{ mb_strtoupper(mb_substr($employee->name, 0, 1)) }}</span>
                            <div class="company-profile-user-info">
                                <strong>{{ $employee->name }}</strong>
                                <span>{{ $employee->email }}@if ($employee->phone) · {{ $employee->phone }}@endif</span>
                            </div>
                            <span class="company-user-badge company-user-badge-employee">Sales Employee</span>
                        </div>
                    @empty
                        <p class="company-team-empty">No sales employees assigned to this company.</p>
                    @endforelse
                </div>
            </section>

            <section class="form-card company-profile-card">
                <div class="form-card-header">
                    <div>
                        <h2>Company Representatives</h2>
                        <p>Customer contacts representing this company.</p>
                    </div>
                    <span class="record-count">{{ $companyRepresentatives->count() }} representatives</span>
                </div>
                <div class="company-profile-team">
                    @forelse ($companyRepresentatives as $representative)
                        <div class="company-profile-user">
                            <span class="user-avatar"
                                aria-hidden="true">{{ mb_strtoupper(mb_substr($representative->name, 0, 1)) }}</span>
                            <div class="company-profile-user-info">
                                <strong>{{ $representative->name }}</strong>
                                <span>{{ $representative->email }}@if ($representative->phone) · {{ $representative->phone }}@endif</span>
                            </div>
                            <span class="company-user-badge company-user-badge-representative">Representative</span>
                        </div>
                    @empty
                        <p class="company-team-empty">No company representatives assigned to this company.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="table-panel">
            <div class="table-panel-header">
                <div>
                    <h2>Company Contracts</h2>
                    <p>Contracts currently owned by this company.</p>
                </div>
                <span class="record-count">{{ $company->contracts_count }} contracts</span>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Sales Employee</th>
                            <th>Final Price</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($company->contracts as $contract)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><a href="{{ route('contracts.show', $contract->id) }}" class="table-link"><span
                                            class="role-badge">{{ $contract->type }}</span></a></td>
                                <td>{{ ucfirst($contract->status) }}</td>
                                <td>{{ $contract->user->name }}</td>
                                <td><span class="price-badge">{{ number_format((float) $contract->final_price, 2) }}</span></td>
                                <td>{{ $contract->created_at->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-table-state">No contracts found for this company.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection