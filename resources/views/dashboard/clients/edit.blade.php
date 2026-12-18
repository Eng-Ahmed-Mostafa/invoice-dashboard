@extends('layouts.dashboard')

@section('page-title', 'Edit client')
@section('page-sub', $client->username)

@section('content')
    <form action="{{ route('dashboard.clients.update', ['client' => $client->id]) }}" method="POST" class="panel">
        @method('PUT')
        @csrf
        <div class="panel__body form">
            <div class="form-grid">
                <x-field name="username" label="Name" :value="$client->username" placeholder="Acme Trading" required />
                <x-field name="email" type="email" label="Email" required :value="$client->email" placeholder="billing@acme.com" />
                <x-field name="phone" label="Phone" :value="$client->phone" placeholder="+20 100 000 0000" />
                <x-field name="address" label="Address" :value="$client->address" placeholder="Street, city, country" />
                <x-field name="payment_terms" type="number" label="Payment terms (days)" :value="$client->payment_terms" hint="Added to the issue date to fill the due date on a new invoice." />
                <x-field name="note" type="textarea" label="Note" :value="$client->note" full />
            </div>

            <div class="form__actions">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('dashboard.clients.index') }}" class="btn btn--ghost">Cancel</a>
            </div>
        </div>
    </form>
@endsection
