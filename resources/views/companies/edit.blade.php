@extends('layouts.app')

@section('title', 'Edit Company')
@section('page_title', 'Edit Company')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Edit Company</h1>
                <p class="banner-subtitle">Update details and assignments for <strong>{{ $company->name }}</strong>.</p>
            </div>
            <a href="{{ route('company.index') }}" class="btn btn-secondary">← Back to Companies</a>
        </div>

        <div class="form-card">
            <div class="form-card-header">
                <div>
                    <h2>Company Details</h2>
                    <p>Keep company contact and assignment information current.</p>
                </div>
            </div>
            <form action="{{ route('company.update', $company->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="form-group form-group-full">
                        <label for="name" class="form-label">Company Name</label>
                        <input type="text" id="name" name="name" class="form-input @error('name') is-invalid @enderror"
                            value="{{ old('name', $company->name) }}" autofocus>
                        @error('name')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="location" class="form-label">Location</label>
                        <input type="text" id="location" name="location"
                            class="form-input @error('location') is-invalid @enderror"
                            value="{{ old('location', $company->location) }}">
                        @error('location')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="tel" id="phone" name="phone" class="form-input @error('phone') is-invalid @enderror"
                            value="{{ old('phone', $company->phone) }}">
                        @error('phone')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group form-group-full">
                        <label for="user_ids" class="form-label">Company Representative <span
                                class="optional-label">(optional)</span></label>
                        <select id="user_ids" name="user_ids[]"
                            class="form-input form-multi-select @error('user_ids') is-invalid @enderror" multiple>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(in_array($user->id, $selectedUserIds, true))>
                                    {{ $user->name }} — {{ $user->email }}
                                </option>
                            @endforeach
                        </select>
                        <span class="form-help">Hold Ctrl or Command to select multiple employees.</span>
                        @error('user_ids')<span class="form-error">{{ $message }}</span>@enderror
                        @error('user_ids.*')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-actions"><a href="{{ route('company.index') }}" class="btn btn-secondary">Cancel</a><button
                        type="submit" class="btn btn-primary">Update
                        Company</button></div>
            </form>
        </div>
    </div>
@endsection