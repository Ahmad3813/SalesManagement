@extends('layouts.app')

@section('title', 'Create User')
@section('page_title', 'Create User')

@section('content')
    <div class="dashboard-content">

        {{-- Page Header --}}
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Create New User</h1>
                <p class="banner-subtitle">Fill in the details to add a new system user.</p>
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
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <line x1="19" y1="8" x2="19" y2="14"></line>
                        <line x1="22" y1="11" x2="16" y2="11"></line>
                    </svg>
                </span>
                <div>
                    <h2>User Details</h2>
                    <p>Enter the account information and choose an access role.</p>
                </div>
            </div>

            <form action="{{ route('user.store') }}" method="POST">
                @csrf
                @method('POST')

                <div class="form-grid">

                    {{-- Name --}}
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" id="name" name="name" class="form-input @error('name') is-invalid @enderror"
                            value="{{ old('name') }}" placeholder="John Doe" autocomplete="name" maxlength="255" required
                            autofocus>
                        @error('name')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" placeholder="john@example.com" autocomplete="email" maxlength="255"
                            required>
                        @error('email')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group form-group-full">
                        <label for="phone" class="form-label">Phone <span class="optional-label">(optional)</span></label>
                        <div
                            class="phone-input @error('phone') has-error @enderror @error('phone_country') has-error @enderror">
                            <select class="phone-country" id="phone_country" name="phone_country"
                                aria-label="User phone country">
                                @foreach ($countries as $country)
                                    <option value="{{ $country['region'] }}" @selected(old('phone_country', 'JO') === $country['region'])>
                                        {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                    </option>
                                @endforeach
                            </select>
                            <input type="text" id="phone" name="phone"
                                class="form-input @error('phone') is-invalid @enderror" value="{{ old('phone') }}"
                                inputmode="numeric" pattern="[0-9]+" maxlength="20" autocomplete="tel-national"
                                placeholder="Phone number" data-phone-only>
                        </div>
                        @error('phone_country')<span class="form-error">{{ $message }}</span>@enderror
                        @error('phone')<span class="form-error">{{ $message }}</span>@enderror
                        <span class="form-help">Choose the country, then enter the local phone number.</span>
                    </div>

                    {{-- Role --}}
                    <div class="form-group form-group-full">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-input @error('role') is-invalid @enderror" required>
                            <option value="">— Select a role —</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}" {{ old('role') === $role->name ? 'selected' : '' }}>
                                    {{ ucfirst($role->name) }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="password-input-wrapper">
                            <input type="password" id="password" name="password"
                                class="form-input @error('password') is-invalid @enderror"
                                placeholder="Minimum 8 characters" autocomplete="new-password" required>
                            <button type="button" class="password-toggle-btn" data-password-toggle data-target="password"
                                aria-controls="password" aria-pressed="false">Show</button>
                        </div>
                        @error('password')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Password Confirmation --}}
                    <div class="form-group">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <div class="password-input-wrapper">
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                class="form-input" placeholder="Repeat password" autocomplete="new-password" required>
                            <button type="button" class="password-toggle-btn" data-password-toggle
                                data-target="password_confirmation" aria-controls="password_confirmation"
                                aria-pressed="false">Show</button>
                        </div>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create User</button>
                    <a href="{{ route('user.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>

    </div>

    <script>
        document.querySelectorAll('[data-phone-only]').forEach(input => {
            input.addEventListener('input', () => input.value = input.value.replace(/\D/g, ''));
        });

        document.querySelectorAll('[data-password-toggle]').forEach(button => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.target);
                const isVisible = input.type === 'text';

                input.type = isVisible ? 'password' : 'text';
                button.textContent = isVisible ? 'Show' : 'Hide';
                button.setAttribute('aria-pressed', String(!isVisible));
            });
        });
    </script>
@endsection