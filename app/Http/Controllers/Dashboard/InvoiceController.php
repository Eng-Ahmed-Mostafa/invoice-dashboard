<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\InvoiceRequest;
use App\Interface\Client\ClientInterface;
use App\Interface\Invoice\InvoiceInterface;
use App\Interface\Product\ProductInterface;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    protected InvoiceInterface $invoiceRepository;

    protected ProductInterface $productRepository;

    protected ClientInterface $clientRepository;

    public function __construct(InvoiceInterface $invoiceRepository, ProductInterface $productRepository, ClientInterface $clientRepository)
    {
        $this->invoiceRepository = $invoiceRepository;
        $this->productRepository = $productRepository;
        $this->clientRepository = $clientRepository;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = $request->input('query');

        $invoices = $this->invoiceRepository->invoiceQuery($query)->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('dashboard.invoices.data-invoice', compact('invoices'))->render(),
                'pagination' => view('dashboard.invoices.invoices-pagination', compact('invoices'))->render(),
            ]);
        }

        return view('dashboard.invoices.index', compact('invoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $clients = $this->clientRepository->getAllClients();
        $products = $this->productRepository->getAllProducts();

        // A save the rules refused comes back here with the lines that were on the form.
        $selectedProducts = $this->pickedProducts();

        if ($request->ajax()) {
            return view('dashboard.invoices.data', compact('products'))->render();
        }

        return view('dashboard.invoices.create', compact('products', 'clients', 'selectedProducts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(InvoiceRequest $request)
    {
        $request->validated();

        $items = json_decode($request->products_json, true);

        $this->invoiceRepository->createInvoice($request, $items);

        return redirect()->route('dashboard.invoices.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $invoice = $this->invoiceRepository->getInvoiceByIdWithItems($id);

        return view('dashboard.invoices.details', compact('invoice'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $clients = $this->clientRepository->getAllClients();
        $products = $this->productRepository->getAllProducts();
        $invoice = $this->invoiceRepository->getInvoiceByIdWithItems($id);

        // The line-item table is drawn by the form script, so hand it the invoice's
        // existing lines. A save the rules refused wins, because those are the lines
        // the user was working on. The stock ceiling adds this line's own quantity
        // back, because saving restores the old quantities before it validates the
        // new ones.
        $selectedProducts = $this->pickedProducts();

        if ($selectedProducts === []) {
            $selectedProducts = $invoice->invoiceItems->loadMissing('product')->mapWithKeys(function ($item) {
                $stock = $item->product?->quantity ?? 0;

                return [$item->product_id => [
                    'product_id' => $item->product_id,
                    'title' => $item->product?->title ?? 'Product #' . $item->product_id,
                    'basePrice' => $item->product?->price ?? $item->unit_price,
                    'price' => $item->unit_price,
                    'description' => $item->description ?? '',
                    'quantity' => $item->quantity,
                    'baseQuantity' => $stock + $item->quantity,
                ]];
            });
        }

        return view('dashboard.invoices.edit', compact('invoice', 'clients', 'products', 'selectedProducts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(InvoiceRequest $request, string $id)
    {
        $request->validated();
        $items = json_decode($request->products_json, true);

        $this->invoiceRepository->updateInvoice($request, $id, $items);

        return redirect()->route('dashboard.invoices.index');
    }

    /**
     * The lines the invoice form should draw when a save comes back refused.
     *
     * The picked products live only in the form's script, so a failed save used to
     * redraw an empty invoice and every line the user had picked was gone. Laravel
     * hands the posted lines back in products_json; this puts them in the shape the
     * script expects, keyed by product so one product is never drawn twice.
     */
    private function pickedProducts(): array
    {
        $json = old('products_json');

        if (! is_string($json) || $json === '') {
            return [];
        }

        $items = json_decode($json, true);

        if (! is_array($items)) {
            return [];
        }

        $picked = [];

        foreach ($items as $item) {
            if (! is_array($item) || empty($item['product_id'])) {
                continue;
            }

            $price = $item['price'] ?? $item['basePrice'] ?? 0;

            $picked[$item['product_id']] = [
                'product_id' => $item['product_id'],
                'title' => $item['title'] ?? 'Product #' . $item['product_id'],
                'basePrice' => $item['basePrice'] ?? $price,
                'price' => $price,
                'description' => $item['description'] ?? '',
                'quantity' => $item['quantity'] ?? 1,
                'baseQuantity' => $item['baseQuantity'] ?? 0,
            ];
        }

        return $picked;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $invoice = $this->invoiceRepository->getInvoiceByIdWithItems($id);

        $items = $invoice->invoiceItems;

        $this->invoiceRepository->increaseProductQuantity($items);

        $invoice->invoiceItems()->delete();

        $invoice->delete();

        return redirect()->route('dashboard.invoices.index');
    }

    /**
     * Move an invoice between paid and unpaid.
     */
    public function toggleStatus(string $id)
    {
        $invoice = $this->invoiceRepository->toggleStatus($id);

        return redirect()->back()->with(
            'success',
            $invoice->status === 'paid' ? 'Invoice marked as paid.' : 'Invoice marked as unpaid.'
        );
    }

    /**
     * Generate PDF for the specified invoice.
     */
    public function generatePdf(Invoice $invoice)
    {
        // Ensure the authenticated user owns the invoice
        if ($invoice->client?->user_id !== Auth::id()) {
            return redirect()->route('dashboard.invoices.index')->with('error', 'Unauthorized access to invoice PDF.');
        }
        // Generate PDF logic here (using a PDF library like Dompdf or Snappy)
        $pdf = app('dompdf.wrapper');
        $pdf->loadView('dashboard.invoices.pdf_detail', compact('invoice'));

        return $pdf->download('invoice_'.$invoice->invoice_number.'.pdf');
    }
}
