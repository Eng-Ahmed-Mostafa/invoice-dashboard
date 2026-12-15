@extends('layouts.auth')

@section('title', 'Confirm password')
@section('heading', 'Confirm your password')
@section('sub', 'This area is protected, so confirm your password to continue.')

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" class="auth__form">
        @csrf
        <x-field name="password" type="password" label="Password" required autocomplete="current-password" autofocus />
        <button type="submit" class="btn btn-primary" style="width:100%;height:42px">Confirm</button>
    </form>
@endsection

@section('foot')
    @if (Route::has('password.request'))
        <a href="{{ route('password.request') }}">Forgot your password?</a>
    @endif
@endsection
