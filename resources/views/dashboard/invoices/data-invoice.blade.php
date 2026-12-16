@forelse ($invoices as $invoice)
    <tr>
        <th scope="row" class="num">{{ $loop->iteration + $invoices->firstItem() - 1 }}</th>
        <td class="mono cell-primary">
            {{ $invoice->invoice_number }}<span class="status-dot {{ $invoice->status === 'paid' ? 'status-dot--paid' : 'status-dot--unpaid' }}" aria-hidden="true"></span><span class="visually-hidden">{{ $invoice->status }}</span>
        </td>
        <td class="name cell-secondary">{{ $invoice->client->username ?? 'Deleted client' }}</td>
        <td class="muted hide-sm">
            <span class="truncate" title="{{ $invoice->client->address ?? '' }}">{{ $invoice->client->address ?? '-' }}</span>
        </td>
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
                <a href="{{ route('dashboard.invoices.edit', $invoice->id) }}" class="btn"
                   title="Edit invoice {{ $invoice->invoice_number }}" aria-label="Edit invoice {{ $invoice->invoice_number }}">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                </a>

                <form action="{{ route('dashboard.invoices.status', $invoice->id) }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="btn {{ $invoice->status === 'paid' ? 'btn-danger' : 'btn-success' }}"
                        title="{{ $invoice->status === 'paid' ? 'Mark as unpaid' : 'Mark as paid' }}"
                        aria-label="{{ $invoice->status === 'paid' ? 'Mark invoice ' . $invoice->invoice_number . ' as unpaid' : 'Mark invoice ' . $invoice->invoice_number . ' as paid' }}">
                        <i class="fa-solid {{ $invoice->status === 'paid' ? 'fa-rotate-left' : 'fa-check' }}" aria-hidden="true"></i>
                    </button>
                </form>

                <button type="button" class="btn btn-danger openDeleteModal"
                    data-url="{{ route('dashboard.invoices.destroy', $invoice->id) }}"
                    title="Delete invoice {{ $invoice->invoice_number }}"
                    aria-label="Delete invoice {{ $invoice->invoice_number }}">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                </button>
            </div>
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9">
            @if (filled(request('query')))
                <x-empty icon="fa-regular fa-file-lines" title="No invoices match that search"
                    text="Try a different invoice number, or part of the client name.">
                    <a href="{{ route('dashboard.invoices.index') }}" class="btn btn--ghost">Clear the search</a>
                </x-empty>
            @else
                <x-empty icon="fa-regular fa-file-lines" title="No invoices yet"
                    text="Create your first invoice and it will show up here.">
                    <a href="{{ route('dashboard.invoices.create') }}" class="btn btn--ghost">New invoice</a>
                </x-empty>
            @endif
        </td>
    </tr>
@endforelse
