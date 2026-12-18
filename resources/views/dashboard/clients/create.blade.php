@extends('layouts.dashboard')

@section('page-title', 'New client')
@section('page-sub', 'Everything except the name is optional, but the address is what shows on the invoice.')

@section('content')
    <form action="{{ route('dashboard.clients.store') }}" method="POST" class="panel">
        @csrf
        <div class="panel__body form">
            <div class="form-grid">
                <x-field name="username" label="Name" :value="old('username')" placeholder="Acme Trading" required />
                <x-field name="email" type="email" label="Email" required :value="old('email')" placeholder="billing@acme.com" />
                <x-field name="phone" label="Phone" :value="old('phone')" placeholder="+20 100 000 0000" />
                <x-field name="address" label="Address" :value="old('address')" placeholder="Street, city, country" />
                <x-field name="payment_terms" type="number" label="Payment terms (days)" :value="old('payment_terms', 30)" hint="Added to the issue date to fill the due date on a new invoice." />
                <x-field name="note" type="textarea" label="Note" :value="old('note')" placeholder="Anything worth remembering about this client" full />
            </div>

            <div class="form__actions">
                <button type="submit" class="btn btn-primary">Add client</button>
                <a href="{{ route('dashboard.clients.index') }}" class="btn btn--ghost">Cancel</a>
            </div>
        </div>
    </form>
@endsection
