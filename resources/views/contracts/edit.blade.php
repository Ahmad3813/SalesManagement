@extends('layouts.app')

@section('title', 'Edit Contract')
@section('page_title', 'Edit Contract')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner"><div class="banner-text"><h1 class="banner-title">Edit Contract #{{ $contract->id }}</h1><p class="banner-subtitle">Update the contract ownership, value, type, or status.</p></div><a href="{{ route('contracts.index') }}" class="btn btn-secondary">← Back to Contracts</a></div>
        <div class="form-card">
            <div class="form-card-header"><div><h2>Contract Details</h2><p>Changes apply to this contract only.</p></div></div>
            <form action="{{ route('contracts.update', $contract->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="form-group">
                        <label for="type" class="form-label">Contract Type</label>
                        <select id="type" name="type" class="form-input @error('type') is-invalid @enderror">
                            <option value="service" @selected(old('type', $contract->type) === 'service')>Service</option>
                            <option value="tech" @selected(old('type', $contract->type) === 'tech')>Tech</option>
                        </select>
                        @error('type')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="status" class="form-label">Status</label>
                        <select id="status" name="status" class="form-input @error('status') is-invalid @enderror">
                            <option value="pending" @selected(old('status', $contract->status) === 'pending')>Pending</option>
                            <option value="completed" @selected(old('status', $contract->status) === 'completed')>Completed</option>
                            <option value="cancelled" @selected(old('status', $contract->status) === 'cancelled')>Cancelled</option>
                        </select>
                        @error('status')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="final_price" class="form-label">Final Price</label>
                        <input type="number" id="final_price" name="final_price" class="form-input @error('final_price') is-invalid @enderror" value="{{ old('final_price', $contract->final_price) }}" min="0" max="9999999999.99" step="0.01">
                        @error('final_price')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="company_id" class="form-label">Company</label>
                        <select id="company_id" name="company_id" class="form-input @error('company_id') is-invalid @enderror">
                            @foreach ($companies as $company)<option value="{{ $company->id }}" @selected((string) old('company_id', $contract->company_id) === (string) $company->id)>{{ $company->name }}</option>@endforeach
                        </select>
                        @error('company_id')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group form-group-full">
                        <label for="user_id" class="form-label">Sales Employee</label>
                        <select id="user_id" name="user_id" class="form-input @error('user_id') is-invalid @enderror">
                            @foreach ($users as $user)<option value="{{ $user->id }}" @selected((string) old('user_id', $contract->user_id) === (string) $user->id)>{{ $user->name }} — {{ $user->email }}</option>@endforeach
                        </select>
                        @error('user_id')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-actions"><a href="{{ route('contracts.index') }}" class="btn btn-secondary">Cancel</a><button type="submit" class="btn btn-primary">Update Contract</button></div>
            </form>
        </div>
    </div>
@endsection
