@extends('layouts.auth')

@section('title', 'Verify your email')
@section('heading', 'Verify your email')
@section('sub', 'Check your inbox for the verification link before continuing.')

@section('content')
    @if (session('resent'))
        <div class="flash flash--ok" role="status">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span>A fresh verification link is on its way.</span>
        </div>
    @endif

    <form method="POST" action="{{ route('verification.resend') }}" class="auth__form">
        @csrf
        <button type="submit" class="btn btn-primary" style="width:100%;height:42px">Send the link again</button>
    </form>
@endsection
