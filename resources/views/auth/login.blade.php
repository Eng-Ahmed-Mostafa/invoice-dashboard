@extends('layouts.auth')

@section('title', 'Sign in')
@section('heading', 'Sign in')
@section('sub', 'Use the email and password on your account.')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="auth__form">
        @csrf

        <x-field name="email" type="email" label="Email" :value="old('email')" placeholder="you@company.com" required autocomplete="email" autofocus />
        <x-field name="password" type="password" label="Password" placeholder="Your password" required autocomplete="current-password" />

        <div class="auth__row">
            <label class="checkbox" for="remember">
                <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <span>Remember me</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;height:42px">Sign in</button>
    </form>
@endsection

@section('foot')
    @if (Route::has('password.request'))
        <a href="{{ route('password.request') }}">Forgot your password?</a>
    @endif
    @if (Route::has('register'))
        <span>New here? <a href="{{ route('register') }}">Create an account</a></span>
    @endif
@endsection
