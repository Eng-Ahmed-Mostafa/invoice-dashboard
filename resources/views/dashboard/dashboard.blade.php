@extends('layouts.dashboard')

@section('page-title', 'Overview')
@section('page-sub', 'Where the money stands across ' . $invoices->count() . ' invoices and ' . $totalCustomers . ' clients.')

@section('page-actions')
    <a href="{{ route('dashboard.invoices.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>New invoice</span>
    </a>
@endsection

@section('content')
    <section class="kpis" aria-label="Invoice totals">
        <article class="kpi kpi--accent">
            <p class="kpi__label">Invoices</p>
            <p class="kpi__value">{{ $invoices->count() }}</p>
            <p class="kpi__meta">{{ $paidCount }} paid, {{ $unpaidCount }} unpaid</p>
        </article>
        <article class="kpi kpi--good">
            <p class="kpi__label">Collected</p>
            <p class="kpi__value">${{ number_format($paidAmount, 2) }}</p>
            <p class="kpi__meta">{{ $paidCount }} {{ \Illuminate\Support\Str::plural('invoice', $paidCount) }} paid</p>
        </article>
        <article class="kpi kpi--warn">
            <p class="kpi__label">Outstanding</p>
            <p class="kpi__value">${{ number_format($unpaidAmount, 2) }}</p>
            <p class="kpi__meta">{{ $unpaidCount }} {{ \Illuminate\Support\Str::plural('invoice', $unpaidCount) }} waiting</p>
        </article>
    </section>

    <section class="stats-strip" aria-label="Catalogue totals">
        <div class="stat">
            <span class="stat__label">Products on invoices</span>
            <span class="stat__value">{{ $totalProducts }}</span>
        </div>
        <div class="stat">
            <span class="stat__label">Clients</span>
            <span class="stat__value">{{ $totalCustomers }}</span>
        </div>
        <div class="stat">
            <span class="stat__label">Users</span>
            <span class="stat__value">{{ $totalUsers }}</span>
        </div>
    </section>

    <section class="panel">
        <header class="panel__head">
            <h2 class="panel__title">Latest invoices</h2>
            <a class="panel__link" href="{{ route('dashboard.invoices.index') }}">
                <span>All invoices</span>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </header>

        <div class="table-wrap">
            <table class="table data-table">
                <thead>
                    <tr>
                        <th scope="col" class="num">#</th>
                        <th scope="col" class="col-invoice">Invoice</th>
                        <th scope="col" class="col-client">Client</th>
                        <th scope="col" class="hide-sm">Issued</th>
                        <th scope="col" class="hide-sm">Due</th>
                        <th scope="col" class="amount col-amount">Amount</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices->take(8) as $invoice)
                        <tr>
                            <th scope="row" class="num">{{ $loop->iteration }}</th>
                            <td class="mono cell-primary">{{ $invoice->invoice_number }}</td>
                            <td class="name cell-secondary">{{ $invoice->client->username ?? 'Deleted client' }}</td>
                            <td class="mono hide-sm">{{ $invoice->invoice_date?->format('j M Y') }}</td>
                            <td class="mono hide-sm">{{ $invoice->due_date?->format('j M Y') }}</td>
                            <td class="amount">${{ number_format($invoice->total_amount, 2) }}</td>
                            <td>
                                <span class="pill {{ $invoice->status === 'paid' ? 'pill--paid' : 'pill--unpaid' }}">{{ $invoice->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">No invoices yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
