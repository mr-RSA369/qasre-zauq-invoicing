<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::query()->with('customer');

        $query->when($request->status, fn ($q, $status) => $q->where('status', $status));
        $query->when($request->customer_id, fn ($q, $customerId) => $q->where('customer_id', $customerId));
        $query->when($request->from, fn ($q, $from) => $q->whereDate('invoice_date', '>=', $from));
        $query->when($request->to, fn ($q, $to) => $q->whereDate('invoice_date', '<=', $to));

        $filtered = (clone $query);
        $invoices = $query->latest('invoice_date')->latest('id')->paginate(20)->withQueryString();

        $summary = [
            'count' => (clone $filtered)->count(),
            'sales' => (clone $filtered)->sum('grand_total'),
            'accepted' => (clone $filtered)->where('status', 'accepted')->sum('grand_total'),
            'outstanding' => (clone $filtered)->where('status', 'accepted')->sum('balance_due'),
        ];

        $customers = Customer::orderBy('name')->get();

        return view('sales.index', compact('invoices', 'summary', 'customers'));
    }
}
