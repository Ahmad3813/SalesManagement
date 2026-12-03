@extends('layouts.app')

@section('title', 'Create Role')

@section('content')
    <div class="dashboard-content">

        {{-- Page Header --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Create New Role</h1>
                <p class="banner-subtitle">Define a new role to assign to users.</p>
            </div>
            <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                ← Back to Roles
            </a>
        </div>

        {{-- Form Card --}}
        <div class="stat-card" style="max-width: 560px;">
            <form action="{{ route('roles.store') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="name" class="form-label">Role Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-input @error('name') is-invalid @enderror"
                        value="{{ old('name') }}"
                        placeholder="e.g. manager, editor, viewer"
                        autofocus
                    >
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create Role</button>
                    <a href="{{ route('roles.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

    </div>
@endsection

