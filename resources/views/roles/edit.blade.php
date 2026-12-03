@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')
    <div class="dashboard-content">

        {{-- Page Header --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Edit Role</h1>
                <p class="banner-subtitle">Update the name of the <strong>{{ $role->name }}</strong> role.</p>
            </div>
            <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                ← Back to Roles
            </a>
        </div>

        {{-- Form Card --}}
        <div class="stat-card" style="max-width: 560px;">
            <form action="{{ route('roles.update', $role) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="name" class="form-label">Role Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-input @error('name') is-invalid @enderror"
                        value="{{ old('name', $role->name) }}"
                        placeholder="e.g. manager, editor, viewer"
                        autofocus
                    >
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Role</button>
                    <a href="{{ route('roles.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

    </div>
@endsection

