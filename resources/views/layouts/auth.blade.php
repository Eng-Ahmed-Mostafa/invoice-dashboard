<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · {{ config('app.name', 'Invoices') }}</title>
    <link rel="preload" href="{{ asset('assets/fonts/inter-normal-400-700.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/all.min.css') }}">
    @vite(['resources/sass/app.scss', 'resources/css/designs/a.css', 'resources/js/app.js'])
</head>
<body class="app app--auth">
    <main class="auth">
        <div class="auth__card">
            <a class="auth__brand" href="{{ url('/') }}">
                <span class="brand__mark" aria-hidden="true"></span>
                <span class="brand__text">Invoices<span class="brand__sub">billing desk</span></span>
            </a>

            <h1 class="auth__title">@yield('heading')</h1>
            @hasSection('sub')
                <p class="auth__sub">@yield('sub')</p>
            @endif

            @include('layouts.partials.flash')

            @yield('content')

            @hasSection('foot')
                <div class="auth__foot">@yield('foot')</div>
            @endif
        </div>
    </main>
</body>
</html>
