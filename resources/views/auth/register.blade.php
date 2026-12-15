@extends('layouts.auth')

@section('title', 'Create an account')
@section('heading', 'Create an account')
@section('sub', 'You will start with an empty workspace.')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="auth__form">
        @csrf

        <x-field name="name" label="Name" :value="old('name')" placeholder="Your name" required autocomplete="name" autofocus />
        <x-field name="email" type="email" label="Email" :value="old('email')" placeholder="you@company.com" required autocomplete="email" />
        <x-field name="password" type="password" label="Password" placeholder="At least 8 characters" required autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" label="Confirm password" placeholder="Repeat the password" required autocomplete="new-password" />

        <button type="submit" class="btn btn-primary" style="width:100%;height:42px">Create account</button>
    </form>
@endsection

@section('foot')
    <span>Already have an account? <a href="{{ route('login') }}">Sign in</a></span>
@endsection
