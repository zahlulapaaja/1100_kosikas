<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('images/logo-kosikas-web.png') }}">
    <title>@yield('title', 'Kosikas Travel')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @include('layouts.partials.styles')
    @stack('styles')
</head>

<body>

    @include('layouts.partials.navbar')

    <div class="kt-shell">

        @auth
            @include('layouts.partials.sidebar')
        @endauth

        <main class="kt-main @auth kt-main-with-sidebar @endauth">
            <div class="container-fluid p-3 p-lg-4">
                @foreach (['success' => 'success', 'error' => 'danger'] as $key => $type)
                    @if (session($key))
                        <div class="alert alert-{{ $type }}">{{ session($key) }}</div>
                    @endif
                @endforeach
                @yield('content')
            </div>
        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
