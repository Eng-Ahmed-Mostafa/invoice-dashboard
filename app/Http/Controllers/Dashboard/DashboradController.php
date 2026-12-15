<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Http\Controllers\Controller;

class DashboradController extends Controller
{
    /**
     * Display a listing of the dashboard.
     */
    public function index()
    {
        $invoices = Invoice::with('client')->latest()->get();

        $totalProducts = InvoiceItem::distinct()->count('product_id');

        $totalCustomers = Client::count();

        $totalUsers = Client::distinct()->count('user_id');

        return view('dashboard.dashboard', compact('invoices', 'totalProducts', 'totalCustomers', 'totalUsers'));
    }
}
