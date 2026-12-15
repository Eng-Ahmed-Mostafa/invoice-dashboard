@php
    use Illuminate\Support\Str;

    $segments = request()->segments();
    $section = $segments[1] ?? 'dashboard';
    $action = $segments[2] ?? null;

    $sectionTitles = [
        'dashboard' => 'Overview',
        'invoices' => 'Invoices',
        'clients' => 'Clients',
        'products' => 'Products',
        'carts' => 'Carts',
    ];

    $sectionTitle = $sectionTitles[$section] ?? Str::headline($section);
    $singular = Str::lower(Str::rtrim($sectionTitle, 's'));

    $autoTitle = match (true) {
        $section === 'dashboard' => 'Overview',
        $action === 'create' => 'New ' . $singular,
        in_array($action, ['edit', 'update'], true) => 'Edit ' . $singular,
        $action === 'show' || is_numeric($action) => Str::headline($singular) . ' details',
        default => $sectionTitle,
    };

    $user = auth()->user();
    $initials = $user
        ? Str::of($user->name)->explode(' ')->filter()->map(fn ($part) => Str::substr($part, 0, 1))->take(2)->implode('')
        : 'ID';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', $autoTitle) · {{ config('app.name', 'Invoices') }}</title>

    <link rel="preload" href="{{ asset('assets/fonts/inter-normal-400-700.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/all.min.css') }}">
    @vite(['resources/sass/app.scss', 'resources/css/designs/a.css', 'resources/js/app.js'])
    @stack('header')
</head>
<body class="app">
    <div class="app__grid">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard.index') }}">
                <span class="brand__mark" aria-hidden="true"></span>
                <span class="brand__text">Invoices<span class="brand__sub">billing desk</span></span>
            </a>

            <nav class="nav" aria-label="Main">
                <p class="nav__label">Overview</p>
                <a class="nav__item {{ request()->routeIs('dashboard.index') ? 'is-active' : '' }}"
                   href="{{ route('dashboard.index') }}" @if (request()->routeIs('dashboard.index')) aria-current="page" @endif>
                    <i class="fa-solid fa-chart-pie" aria-hidden="true"></i><span>Dashboard</span>
                </a>

                <p class="nav__label">Billing</p>
                <a class="nav__item {{ request()->routeIs('dashboard.invoices.*') ? 'is-active' : '' }}"
                   href="{{ route('dashboard.invoices.index') }}" @if (request()->routeIs('dashboard.invoices.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-file-invoice" aria-hidden="true"></i><span>Invoices</span>
                </a>
                <a class="nav__item {{ request()->routeIs('dashboard.clients.*') ? 'is-active' : '' }}"
                   href="{{ route('dashboard.clients.index') }}" @if (request()->routeIs('dashboard.clients.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-user-group" aria-hidden="true"></i><span>Clients</span>
                </a>
                <a class="nav__item {{ request()->routeIs('dashboard.products.*') ? 'is-active' : '' }}"
                   href="{{ route('dashboard.products.index') }}" @if (request()->routeIs('dashboard.products.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-box" aria-hidden="true"></i><span>Products</span>
                </a>
            </nav>

            <div class="sidebar__foot">
                <div class="user">
                    <span class="user__avatar" aria-hidden="true">{{ $initials }}</span>
                    <span class="user__meta">
                        <span class="user__name">{{ $user->name ?? 'Guest' }}</span>
                        <span class="user__role">{{ $user->role ?? 'member' }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="user__out" title="{{ __('Sign out') }}" aria-label="{{ __('Sign out') }}">
                            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <header class="topbar">
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('dashboard.index') }}">Dashboard</a>
                <span class="sep" aria-hidden="true">/</span>
                <span>{{ $sectionTitle }}</span>
            </nav>
            <div class="topbar__right">
                <span class="today">{{ now()->format('D, j M Y') }}</span>
                <div class="avatar-wrap dropdown">
                    <button class="avatar" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="{{ __('Account menu') }}">{{ $initials }}</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header">{{ $user->email ?? '' }}</li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">{{ __('Sign out') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="main" id="main">
            <div class="page">
                <header class="page__head">
                    <div class="page__heading">
                        @hasSection('eyebrow')
                            <p class="eyebrow">@yield('eyebrow')</p>
                        @endif
                        <h1 class="page__title">@yield('page-title', $autoTitle)</h1>
                        @hasSection('page-sub')
                            <p class="page__sub">@yield('page-sub')</p>
                        @endif
                    </div>
                    <div class="page__actions">
                        @yield('page-actions')
                    </div>
                </header>

                @include('layouts.partials.flash')

                @yield('content')
            </div>
        </main>
    </div>

    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
