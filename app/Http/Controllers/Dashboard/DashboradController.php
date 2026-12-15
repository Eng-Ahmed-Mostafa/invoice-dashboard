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

        $paidCount = Invoice::where('status', 'paid')->count();
        $paidAmount = (float) Invoice::where('status', 'paid')->sum('total_amount');

        $unpaidCount = Invoice::where('status', '!=', 'paid')->count();
        $unpaidAmount = (float) Invoice::where('status', '!=', 'paid')->sum('total_amount');

        $totalProducts = InvoiceItem::distinct()->count('product_id');

        $totalCustomers = Client::count();

        $totalUsers = Client::distinct()->count('user_id');

        return view('dashboard.dashboard', compact(
            'invoices',
            'paidCount',
            'paidAmount',
            'unpaidCount',
            'unpaidAmount',
            'totalProducts',
            'totalCustomers',
            'totalUsers'
        ));
    }
}
