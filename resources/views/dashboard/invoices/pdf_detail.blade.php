<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            color: #0f1729;
            font-size: 11px;
            line-height: 1.5;
            margin: 0;
        }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 26px; }
        .head td { vertical-align: top; padding: 0; }
        .brand { font-size: 17px; font-weight: bold; letter-spacing: 0.02em; }
        .brand-sub { color: #8c96a6; font-size: 8px; letter-spacing: 0.18em; text-transform: uppercase; }
        .doc-title { text-align: right; font-size: 22px; font-weight: bold; color: #4f46e5; letter-spacing: -0.01em; }
        .doc-meta { text-align: right; color: #566274; font-size: 10px; }
        .rule { height: 1px; background: #e9ebef; margin: 18px 0; }
        .cols { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        .cols td { vertical-align: top; width: 50%; padding: 0; }
        .label {
            color: #8c96a6;
            font-size: 8px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .value { font-size: 11px; color: #0f1729; }
        .items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .items th {
            text-align: left;
            font-size: 8px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #8c96a6;
            border-bottom: 1px solid #0f1729;
            padding: 8px 6px;
        }
        .items td { padding: 9px 6px; border-bottom: 1px solid #e9ebef; vertical-align: top; }
        .items .right { text-align: right; }
        .totals { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .totals td { padding: 4px 6px; }
        .totals .label-cell { text-align: right; color: #566274; }
        .totals .amount-cell { text-align: right; width: 120px; }
        .grand { font-size: 16px; font-weight: bold; }
        .status {
            display: inline-block;
            padding: 3px 10px;
            border: 1px solid #d7dbe2;
            color: #566274;
            font-size: 9px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .foot { margin-top: 30px; color: #8c96a6; font-size: 9px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <div class="brand">Invoices</div>
                <div class="brand-sub">Billing desk</div>
            </td>
            <td>
                <div class="doc-title">Invoice</div>
                <div class="doc-meta">#{{ $invoice->invoice_number }}</div>
                <div class="doc-meta">{{ $invoice->status }}</div>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table class="cols">
        <tr>
            <td>
                <div class="label">Billed to</div>
                <div class="value"><strong>{{ $invoice->client->username ?? 'Deleted client' }}</strong></div>
                @if ($invoice->client?->address)
                    <div class="value">{{ $invoice->client->address }}</div>
                @endif
                @if ($invoice->client?->email)
                    <div class="value">{{ $invoice->client->email }}</div>
                @endif
                @if ($invoice->client?->phone)
                    <div class="value">{{ $invoice->client->phone }}</div>
                @endif
            </td>
            <td>
                <div class="label">Issued</div>
                <div class="value">{{ $invoice->invoice_date?->format('j F Y') }}</div>
                <div class="label" style="margin-top:10px">Due</div>
                <div class="value">{{ $invoice->due_date?->format('j F Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:34px">#</th>
                <th>Product</th>
                <th class="right" style="width:80px">Unit price</th>
                <th class="right" style="width:50px">Qty</th>
                <th class="right" style="width:90px">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->invoiceItems as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $item->product->title ?? 'Deleted product' }}
                        @if ($item->description)
                            <div style="color:#8c96a6;font-size:9px">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td class="right">${{ number_format($item->unit_price, 2) }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">${{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label-cell">Total due</td>
            <td class="amount-cell grand">${{ number_format($invoice->total_amount, 2) }}</td>
        </tr>
    </table>

    <div class="foot">
        Generated from {{ config('app.name', 'Invoices') }} on {{ now()->format('j F Y') }}.
    </div>
</body>
</html>
