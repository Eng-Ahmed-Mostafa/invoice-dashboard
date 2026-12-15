@extends('layouts.dashboard')

@section('page-title', 'Invoice ' . $invoice->invoice_number)
@section('page-sub', $invoice->client->username ?? 'Deleted client')

@section('page-actions')
    <a href="{{ route('dashboard.invoices.pdf', ['invoice' => $invoice->id]) }}" class="btn btn--ghost">
        <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
        <span>Download PDF</span>
    </a>
    <form action="{{ route('dashboard.invoices.status', $invoice->id) }}" method="POST" class="d-inline-flex">
        @csrf
        <button type="submit" class="btn {{ $invoice->status === 'paid' ? 'btn-secondary' : 'btn-primary' }}">
            <i class="fa-solid {{ $invoice->status === 'paid' ? 'fa-rotate-left' : 'fa-check' }}" aria-hidden="true"></i>
            <span>{{ $invoice->status === 'paid' ? 'Mark as unpaid' : 'Mark as paid' }}</span>
        </button>
    </form>
    <a href="{{ route('dashboard.invoices.edit', $invoice->id) }}" class="btn btn--ghost">
        <i class="fa-solid fa-pen" aria-hidden="true"></i>
        <span>Edit</span>
    </a>
@endsection

@section('content')
    <div class="detail">
        <section class="panel">
            <header class="panel__head">
                <h2 class="panel__title">Line items</h2>
                <span class="pill {{ $invoice->status === 'paid' ? 'pill--paid' : 'pill--unpaid' }}">{{ $invoice->status }}</span>
            </header>

            <div class="table-wrap">
                <table class="table data-table">
                    <thead>
                        <tr>
                            <th scope="col" class="num">#</th>
                            <th scope="col" class="hide-sm"></th>
                            <th scope="col">Product</th>
                            <th scope="col" class="amount hide-sm">Unit price</th>
                            <th scope="col" class="amount hide-sm">Qty</th>
                            <th scope="col" class="amount col-amount">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoice->invoiceItems as $item)
                            <tr>
                                <th scope="row" class="num">{{ $loop->iteration }}</th>
                                <td class="hide-sm">
                                    @if ($item->product?->image)
                                        <img class="thumb" src="{{ asset('storage/' . $item->product->image) }}" alt="">
                                    @else
                                        <span class="thumb thumb--empty" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                    @endif
                                </td>
                                <td>
                                    <span class="name d-block">{{ $item->product->title ?? 'Deleted product' }}</span>
                                    @if ($item->description)
                                        <span class="mono">{{ $item->description }}</span>
                                    @endif
                                </td>
                                <td class="amount hide-sm">${{ number_format($item->unit_price, 2) }}</td>
                                <td class="amount hide-sm">{{ $item->quantity }}</td>
                                <td class="amount">${{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty icon="fa-regular fa-file-lines" title="This invoice has no line items" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="panel__foot">
                <div class="detail-total" style="margin:0;padding-top:0;border-top:0">
                    <span>Total due</span>
                    <strong>${{ number_format($invoice->total_amount, 2) }}</strong>
                </div>
            </div>
        </section>

        <aside class="detail-side">
            <section class="panel">
                <header class="panel__head">
                    <h2 class="panel__title">Invoice</h2>
                </header>
                <div class="panel__body">
                    <div class="detail-grid" style="grid-template-columns: 1fr">
                        <div class="detail-item">
                            <p class="detail-item__label">Number</p>
                            <p class="detail-item__value mono">{{ $invoice->invoice_number }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Issued</p>
                            <p class="detail-item__value">{{ $invoice->invoice_date?->format('j M Y') }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Due</p>
                            <p class="detail-item__value">{{ $invoice->due_date?->format('j M Y') }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel">
                <header class="panel__head">
                    <h2 class="panel__title">Client</h2>
                </header>
                <div class="panel__body">
                    <div class="detail-grid" style="grid-template-columns: 1fr">
                        <div class="detail-item">
                            <p class="detail-item__label">Name</p>
                            <p class="detail-item__value">{{ $invoice->client->username ?? 'Deleted client' }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Email</p>
                            <p class="detail-item__value">{{ $invoice->client->email ?? '-' }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Phone</p>
                            <p class="detail-item__value">{{ $invoice->client->phone ?? '-' }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Address</p>
                            <p class="detail-item__value">{{ $invoice->client->address ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </aside>
    </div>
@endsection
