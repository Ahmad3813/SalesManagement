@extends('layouts.app')

@section('title', 'Edit User')
@section('page_title', 'Edit User')

@section('content')
    <div class="dashboard-content">

        {{-- Page Header --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Edit User</h1>
                <p class="banner-subtitle">Update details for <strong>{{ $user->name }}</strong>.</p>
            </div>
            <a href="{{ route('user.index') }}" class="btn btn-secondary">
                ← Back to Users
            </a>
        </div>

        {{-- Form Card --}}
        <div class="form-card">
            <div class="form-card-header">
                <span class="form-card-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                    </svg>
                </span>
                <div>
                    <h2>Account Details</h2>
                    <p>Update profile information, role, or password.</p>
                </div>
            </div>

            <form action="{{ route('user.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-grid">

                    {{-- Name --}}
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" id="name" name="name" class="form-input @error('name') is-invalid @enderror"
                            value="{{ old('name', $user->name) }}" autofocus>
                        @error('name')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input @error('email') is-invalid @enderror"
                            value="{{ old('email', $user->email) }}">
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Phone <span class="optional-label">(optional)</span></label>
                        <input type="text" id="phone" name="phone" class="form-input @error('phone') is-invalid @enderror"
                            value="{{ old('phone', $user->phone) }}">
                        @error('phone')<span class="form-error">{{ $message }}</span>@enderror
                    </div>

                    {{-- Role --}}
                    <div class="form-group form-group-full">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-input @error('role') is-invalid @enderror">
                            <option value="">— Select a role —</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}" {{ old('role', $userRole) === $role->name ? 'selected' : '' }}>
                                    {{ ucfirst($role->name) }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Password (optional) --}}
                    <div class="form-group">
                        <label for="password" class="form-label">
                            New Password
                            <span class="optional-label">(leave blank to keep current)</span>
                        </label>
                        <input type="password" id="password" name="password"
                            class="form-input @error('password') is-invalid @enderror" placeholder="Minimum 8 characters">
                        @error('password')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Password Confirmation --}}
                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-input"
                            placeholder="Repeat new password">
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update User</button>
                    <a href="{{ route('user.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

    </div>
@endsection