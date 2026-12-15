@props(['code', 'title', 'text'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ config('app.name', 'Invoices') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/all.min.css') }}">
    @vite(['resources/sass/app.scss', 'resources/css/designs/a.css'])
</head>
<body class="app app--auth">
    <main class="error-page">
        <div class="error-page__inner">
            <p class="error-page__code">{{ $code }}</p>
            <h1 class="error-page__title">{{ $title }}</h1>
            <p class="error-page__text">{{ $text }}</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Back to the dashboard</a>
        </div>
    </main>
</body>
</html>
