<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard')</title>

    <link rel="stylesheet" href="{{ asset('assets/style/style.css') }}">
</head>

<body>
    <div class="app-layout">

        @include('layouts.parts.sidebar')

        <div class="app-content">

            @include('layouts.parts.navbar')

            <main class="main-content">
                @yield('content')
            </main>

            @include('layouts.parts.footer')

        </div>
    </div>

    <script src="{{ asset('assets/app/app.js') }}" defer></script>
</body>

</html>