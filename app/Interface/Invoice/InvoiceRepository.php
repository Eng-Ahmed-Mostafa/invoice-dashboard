<?php

namespace App\Interface\Invoice;

use App\Http\Requests\Invoice\InvoiceRequest;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceRepository implements InvoiceInterface
{

    public function invoiceQuery($query)
    {
        // A % or _ the user types is a character they are looking for, not a SQL wildcard.
        //
        // The escape character is ! and not \ because MySQL and MariaDB read a backslash
        // inside a string literal as an escape, so ESCAPE '\' is a syntax error there and
        // every search came back as a 500. ! means the same thing to every driver.
        $term = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], (string) $query) . '%';

        return Invoice::query()->whereRelation('client.user', 'id', Auth::id())
            ->when(filled($query), function ($q) use ($term) {
                $q->where(function ($search) use ($term) {
                    $search->whereRaw("invoice_number like ? escape '!'", [$term])
                        ->orWhereHas('client', function ($client) use ($term) {
                            $client->whereRaw("username like ? escape '!'", [$term]);
                        });
                });
            })
            ->with(['client', 'invoiceItems'])
            ->orderByDesc('id');
    }

    /**
     * The price a line was entered at. The invoice form lets the price be edited
     * and adds that edited price up on screen, so it is the number that has to be
     * stored; the catalogue price is only the fallback when the field is empty.
     */
    public function linePrice(array $item, Product $product): float
    {
        $price = $item['price'] ?? null;

        if ($price === null || $price === '' || ! is_numeric($price)) {
            return (float) $product->price;
        }

        return (float) $price;
    }

    public function calcTotalAmount(array $items)
    {
        $total_amount = 0;
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);

            if ($item['quantity'] > $product->quantity) {
                throw ValidationException::withMessages([
                    'products_json' => "The quantity for {$product->title} is not available (only {$product->quantity} left).",
                ]);
            }

            $total_amount += $this->linePrice($item, $product) * $item['quantity'];
        }
        return $total_amount;
    }

    public function createInvoice(InvoiceRequest $request, array $items)
    {
        return DB::transaction(function () use ($request, $items) {
            $total_amount = $this->calcTotalAmount($items);

            $invoice = Invoice::create([
                'user_id' => Auth::id(),
                'invoice_number' => $request->invoice_number,
                'invoice_date' => $request->invoice_date,
                'due_date' => $request->due_date,
                'client_id' => $request->client_id,
                'total_amount' => $total_amount,
            ]);

            $this->createInvoiceItems($invoice->id, $items);

            return $invoice;
        });
    }

    public function createInvoiceItems(int $invoice_id, array $items)
    {
        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            InvoiceItem::firstOrCreate([
                'invoice_id' => $invoice_id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'description' => $item['description'] ?? $product->description,
                'unit_price' => $this->linePrice($item, $product),
            ]);

            $product->quantity -= $item['quantity'];
            $product->save();
        }
    }

    public function getInvoiceByIdWithItems(int $id)
    {
        return Invoice::whereRelation('client.user', 'id', Auth::id())->with('invoiceItems')->findOrFail($id);
    }

    public function toggleStatus(int $id)
    {
        $invoice = Invoice::whereRelation('client.user', 'id', Auth::id())->findOrFail($id);

        $invoice->update([
            'status' => $invoice->status === 'paid' ? 'unpaid' : 'paid',
        ]);

        return $invoice;
    }

    public function updateInvoice(InvoiceRequest $request, int $id, array $items)
    {
        return DB::transaction(function () use ($request, $id, $items) {
            $invoice = Invoice::whereRelation('client.user', 'id', Auth::id())
                ->with('invoiceItems')
                ->findOrFail($id);

            // Give the old lines' quantities back before validating and applying the new ones,
            // otherwise editing an invoice counts its own quantities against the stock twice.
            $this->increaseProductQuantity($invoice->invoiceItems);
            $invoice->invoiceItems()->delete();

            $total_amount = $this->calcTotalAmount($items);

            $invoice->update([
                'user_id' => Auth::id(),
                'invoice_number' => $request->invoice_number,
                'invoice_date' => $request->invoice_date,
                'due_date' => $request->due_date,
                'client_id' => $request->client_id,
                'total_amount' => $total_amount,
            ]);

            $this->createInvoiceItems($invoice->id, $items);

            return $invoice;
        });
    }

    public function increaseProductQuantity(iterable $items)
    {
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);

            if (! $product) {
                continue;
            }

            $product->quantity += $item['quantity'];
            $product->save();
        }
    }

    public function decreaseProductQuantity(iterable $items)
    {
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);

            if (! $product) {
                continue;
            }

            $product->quantity -= $item['quantity'];
            $product->save();
        }
    }
}
