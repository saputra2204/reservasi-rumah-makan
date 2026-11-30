<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'MYCI - Kedai Receh')</title>

    <meta name="description" content="@yield('meta_description', 'MYCI adalah kedai receh dengan sistem reservasi rumah makan berbasis web.')">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('assets/css/public-home.css') }}">
</head>

<body>

    @php
$isInternalPage = request()->is('admin*') || request()->is('kasir*');
$isLoginPage = request()->is('masuk');
@endphp

@unless ($isLoginPage)
    @if ($isInternalPage)
    @include('partials.navbar-internal')
    @else
    @include('partials.navbar')
    @endif
@endunless

    <main>
        @yield('content')
    </main>

    @unless ($isLoginPage || $isInternalPage)
    @include('partials.footer')
@endunless

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')
</body>

</html>