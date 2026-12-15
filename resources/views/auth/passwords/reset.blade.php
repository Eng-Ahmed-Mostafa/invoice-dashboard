@extends('layouts.auth')

@section('title', 'Set a new password')
@section('heading', 'Set a new password')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="auth__form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-field name="email" type="email" label="Email" :value="old('email', $email)" required autocomplete="email" />
        <x-field name="password" type="password" label="New password" required autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />

        <button type="submit" class="btn btn-primary" style="width:100%;height:42px">Save new password</button>
    </form>
@endsection

@section('foot')
    <a href="{{ route('login') }}">Back to sign in</a>
@endsection
