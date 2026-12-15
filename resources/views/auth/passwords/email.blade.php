@extends('layouts.auth')

@section('title', 'Reset password')
@section('heading', 'Reset your password')
@section('sub', 'We will email you a link to set a new one.')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="auth__form">
        @csrf
        <x-field name="email" type="email" label="Email" :value="old('email')" placeholder="you@company.com" required autocomplete="email" autofocus />
        <button type="submit" class="btn btn-primary" style="width:100%;height:42px">Send reset link</button>
    </form>
@endsection

@section('foot')
    <a href="{{ route('login') }}">Back to sign in</a>
@endsection
