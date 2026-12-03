<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Laravel') }} - Log In</title>

    <link rel="stylesheet" href="{{ asset('assets/style/style.css') }}">
    <script src="{{ asset('assets/app/app.js') }}" defer></script>
</head>
<body>
    <main class="login-wrapper">
        <div class="login-card">
            {{-- Header --}}
            <header class="login-header">
                <h1 class="login-title">Welcome Back</h1>
                <p class="login-subtitle">Please sign in to your account</p>
            </header>

            {{-- Session Messages --}}
            @if (session('status'))
                <div class="alert alert-success" role="alert">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-error" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Login Form --}}
            <form 
                method="POST" 
                action="{{ Route::has('login') ? route('login') : '#' }}" 
                class="login-form" 
                id="loginForm"
                novalidate
            >
                @csrf

                {{-- Email Field --}}
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="{{ old('email') }}" 
                        class="form-input @error('email') is-invalid @enderror" 
                        autocomplete="email" 
                        required
                        aria-required="true"
                        @error('email')
                            aria-invalid="true"
                            aria-describedby="email-server-error"
                        @enderror
                    >
                    <div id="email-client-error" class="error-message" role="alert" aria-live="polite"></div>
                    @error('email')
                        <div id="email-server-error" class="error-message" role="alert">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Password Field --}}
                <div class="form-group">
                    <div class="label-row">
                        <label for="password" class="form-label">Password</label>
                        {{-- Forgot Password Link: Render only if the named route exists --}}
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="forgot-password-link">
                                Forgot password?
                            </a>
                        @endif
                    </div>
                    <div class="password-input-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input @error('password') is-invalid @enderror" 
                            autocomplete="current-password" 
                            required
                            aria-required="true"
                            @error('password')
                                aria-invalid="true"
                                aria-describedby="password-server-error"
                            @enderror
                        >
                        <button 
                            type="button" 
                            id="togglePassword" 
                            class="password-toggle-btn" 
                            aria-label="Show password" 
                            aria-controls="password" 
                            aria-pressed="false"
                        >
                            <span class="toggle-text">Show</span>
                        </button>
                    </div>
                    <div id="password-client-error" class="error-message" role="alert" aria-live="polite"></div>
                    @error('password')
                        <div id="password-server-error" class="error-message" role="alert">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Remember Me Checkbox --}}
                <div class="form-group form-check">
                    <input 
                        type="checkbox" 
                        id="remember" 
                        name="remember" 
                        class="form-check-input" 
                        {{ old('remember') ? 'checked' : '' }}
                    >
                    <label for="remember" class="form-check-label">Remember me</label>
                </div>

                {{-- Submit Button --}}
                <button type="submit" id="submitBtn" class="btn btn-primary">
                    <span class="btn-text">Sign In</span>
                    <span class="btn-loader" aria-hidden="true"></span>
                </button>
            </form>
        </div>
    </main>
</body>
</html>

