@extends('layouts.dashboard')

@section('page-title', $client->username)
@section('page-sub', 'Client since ' . $client->created_at?->format('j M Y'))

@section('page-actions')
    <a href="{{ route('dashboard.clients.edit', ['client' => $client->id]) }}" class="btn btn--ghost">
        <i class="fa-solid fa-pen" aria-hidden="true"></i>
        <span>Edit client</span>
    </a>
    <a href="{{ route('dashboard.invoices.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>New invoice</span>
    </a>
@endsection

@section('content')
    <div class="detail">
        <section class="panel">
            <header class="panel__head">
                <h2 class="panel__title">Invoices</h2>
                <span class="pager__info">{{ $invoices->count() }} total</span>
            </header>

            @if ($invoices->count() > 0)
                <div class="table-wrap">
                    <table class="table data-table">
                        <thead>
                            <tr>
                                <th scope="col" class="num">#</th>
                                <th scope="col" class="col-invoice">Invoice</th>
                                <th scope="col" class="hide-sm">Issued</th>
                                <th scope="col" class="hide-sm">Due</th>
                                <th scope="col" class="amount col-amount">Amount</th>
                                <th scope="col" class="col-status">Status</th>
                                <th scope="col" class="actions-cell col-actions"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <th scope="row" class="num">{{ $loop->iteration }}</th>
                                    <td class="mono cell-primary">{{ $invoice->invoice_number }}</td>
                                    <td class="mono hide-sm">{{ $invoice->invoice_date?->format('j M Y') }}</td>
                                    <td class="mono hide-sm">{{ $invoice->due_date?->format('j M Y') }}</td>
                                    <td class="amount">${{ number_format($invoice->total_amount, 2) }}</td>
                                    <td class="col-status">
                                        <span class="pill {{ $invoice->status === 'paid' ? 'pill--paid' : 'pill--unpaid' }}">{{ $invoice->status }}</span>
                                    </td>
                                    <td class="actions-cell">
                                        <div class="row-actions">
                                            <a href="{{ route('dashboard.invoices.show', $invoice->id) }}" class="btn"
                                               title="View invoice {{ $invoice->invoice_number }}" aria-label="View invoice {{ $invoice->invoice_number }}">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-empty icon="fa-regular fa-file-lines" title="No invoices for this client yet"
                    text="Create an invoice and pick this client to start billing them.">
                    <a href="{{ route('dashboard.invoices.create') }}" class="btn btn--ghost">New invoice</a>
                </x-empty>
            @endif
        </section>

        <aside class="detail-side">
            <section class="panel">
                <header class="panel__head">
                    <h2 class="panel__title">Contact</h2>
                </header>
                <div class="panel__body">
                    <div class="detail-grid" style="grid-template-columns: 1fr">
                        <div class="detail-item">
                            <p class="detail-item__label">Email</p>
                            <p class="detail-item__value">{{ $client->email ?: '-' }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Phone</p>
                            <p class="detail-item__value">{{ $client->phone ?: '-' }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Address</p>
                            <p class="detail-item__value">{{ $client->address ?: '-' }}</p>
                        </div>
                        @if (!empty($client->note))
                            <div class="detail-item">
                                <p class="detail-item__label">Note</p>
                                <p class="detail-item__value">{{ $client->note }}</p>
                            </div>
                        @endif
                        <div class="detail-item">
                            <p class="detail-item__label">Owner</p>
                            <p class="detail-item__value">{{ $client->user->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </aside>
    </div>
@endsection
