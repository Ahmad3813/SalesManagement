@extends('layouts.app')

@section('title', 'Contract Details')
@section('page_title', 'Contract Details')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Contract #{{ $contract->id }}</h1>
                <p class="banner-subtitle">{{ $contract->company->name }} · {{ ucfirst($contract->type) }} contract</p>
            </div>
            <div class="banner-actions">
                <a href="{{ route('contracts.index') }}" class="btn btn-secondary">← Back to Contracts</a>
                <a href="{{ route('contracts.edit', $contract->id) }}" class="btn btn-primary">Edit Contract</a>
                @if ($contract->customer_care_payload !== null)
                    <form action="{{ route('sales-view.retry', $contract->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Retry Customer Care handoff</button>
                    </form>
                @endif
                <form action="{{ route('contracts.destroy', $contract->id) }}" method="POST"
                    onsubmit="return confirm('Are you sure you want to delete contract #{{ $contract->id }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete Contract</button>
                </form>
            </div>
        </div>

        <div class="contract-profile-grid">
            <section class="form-card contract-profile-card">
                <div class="form-card-header">
                    <div>
                        <h2>Contract Summary</h2>
                        <p>Ownership, status, and final agreement value.</p>
                    </div>
                </div>
                <div class="contract-profile-details">
                    <div class="detail-item"><span class="summary-label">Company</span><a
                            href="{{ route('company.show', $contract->company->id) }}">{{ $contract->company->name }}</a>
                    </div>
                    <div class="detail-item"><span class="summary-label">Sales
                            Employee</span><strong>{{ $contract->user->name }}</strong></div>
                    <div class="detail-item"><span
                            class="summary-label">Type</span><strong>{{ ucfirst($contract->type) }}</strong></div>
                    <div class="detail-item"><span
                            class="summary-label">Status</span><strong>{{ ucfirst($contract->status) }}</strong></div>
                    <div class="detail-item"><span class="summary-label">Final Price</span><strong
                            class="contract-final-price">{{ number_format((float) $contract->final_price, 2) }}</strong>
                    </div>
                    <div class="detail-item"><span
                            class="summary-label">Created</span><strong>{{ $contract->created_at->format('M d, Y') }}</strong>
                    </div>
                </div>
            </section>

            <section class="form-card contract-profile-card">
                <div class="form-card-header">
                    <div>
                        <h2>Contract Description</h2>
                        <p>Scope, deliverables, and special terms.</p>
                    </div>
                </div>
                <div class="contract-description">
                    <p>{{ $contract->description ?: 'No description provided for this contract.' }}</p>
                </div>
            </section>
        </div>

        <div class="contract-detail-grid">
            <section class="table-panel">
                <div class="table-panel-header">
                    <div>
                        <h2>Contract Items</h2>
                        <p>Services included in this contract.</p>
                    </div><span class="record-count">{{ $contract->contractDetails->count() }} items</span>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Description</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($contract->contractDetails as $detail)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $detail->item?->name ?? class_basename($detail->item_type) }}</strong></td>
                                    <td>{{ $detail->description ?: '—' }}</td>
                                    <td>{{ $detail->quantity ?? '—' }}</td>
                                    <td>{{ number_format((float) $detail->price, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="empty-table-state">No contract items found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="table-panel">
                <div class="table-panel-header">
                    <div>
                        <h2>Contract Notes</h2>
                        <p>Notes attached to this contract.</p>
                    </div><span class="record-count">{{ $contract->contractNotes->count() }} notes</span>
                </div>
                <div class="contract-notes-list">
                    @forelse ($contract->contractNotes as $note)
                        <div class="contract-note"><span
                                class="contract-note-date">{{ $note->created_at->format('M d, Y') }}</span>
                            <div class="contract-note-body">{!! $note->note !!}</div>
                        </div>
                    @empty
                        <p class="company-team-empty">No notes found for this contract.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
