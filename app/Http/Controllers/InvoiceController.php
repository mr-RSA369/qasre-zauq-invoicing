<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Hall;
use App\Models\Invoice;
use App\Models\ServiceDescription;
use App\Models\TermsTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $invoices = Invoice::query()
            ->with('customer')
            ->when($request->search, fn ($q, $search) => $q->where('invoice_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest('invoice_date')->latest('id')->paginate(15)->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $customer = $request->customer_id ? Customer::find($request->customer_id) : null;
        $customers = Customer::orderBy('name')->get();
        $descriptions = ServiceDescription::orderBy('name')->get();
        $templates = TermsTemplate::with('points')->orderBy('name')->get();
        $eventTypes = EventType::orderBy('name')->get();
        $halls = Hall::orderBy('name')->get();
        $setting = AppSetting::first();

        $invoice = new Invoice([
            'invoice_number' => $this->nextInvoiceNumber(),
            'invoice_date' => now()->toDateString(),
            'event_date' => now()->toDateString(),
            'status' => 'draft',
            'tax_percent' => 0,
            'discount' => 0,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'service_charges' => 0,
            'service_charge_percent' => 0,
            'service_charge_amount' => 0,
            'advance_paid' => 0,
        ]);

        return view('invoices.form_v2', compact('invoice', 'customer', 'customers', 'descriptions', 'templates', 'eventTypes', 'halls', 'setting'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $invoice = DB::transaction(function () use ($request) {
            $data = $this->validateInvoice($request);
            $data['invoice_number'] = $this->nextInvoiceNumber();
            $data['status'] = 'draft';
            $invoice = Invoice::create($this->headerData($data));
            $this->syncLines($invoice, $request->input('lines', []));
            $this->recalculate($invoice);

            return $invoice;
        });

        return redirect()->route('invoices.edit', $invoice)->with('success', 'Invoice created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        $invoice->load(['customer', 'lines']);

        return view('invoices.show', compact('invoice'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Invoice $invoice)
    {
        abort_if($invoice->status === 'accepted', 403, 'Accepted invoices cannot be edited.');
        $invoice->load(['customer', 'lines']);
        $customers = Customer::orderBy('name')->get();
        $descriptions = ServiceDescription::orderBy('name')->get();
        $templates = TermsTemplate::with('points')->orderBy('name')->get();
        $eventTypes = EventType::orderBy('name')->get();
        $halls = Hall::orderBy('name')->get();
        $setting = AppSetting::first();
        $customer = $invoice->customer;

        return view('invoices.form_v2', compact('invoice', 'customer', 'customers', 'descriptions', 'templates', 'eventTypes', 'halls', 'setting'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Invoice $invoice)
    {
        abort_if($invoice->status === 'accepted', 403, 'Accepted invoices cannot be edited.');

        DB::transaction(function () use ($request, $invoice) {
            $data = $this->validateInvoice($request);
            $invoice->update($this->headerData($data));
            $invoice->lines()->delete();
            $this->syncLines($invoice, $request->input('lines', []));
            $this->recalculate($invoice);
        });

        return redirect()->route('invoices.edit', $invoice)->with('success', 'Invoice updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Invoice $invoice)
    {
        abort_if($invoice->status === 'accepted', 403, 'Accepted invoices cannot be deleted.');
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Invoice deleted successfully.');
    }

    public function accept(Invoice $invoice)
    {
        if ($invoice->status !== 'accepted') {
            $this->recalculate($invoice);
            $invoice->update(['status' => 'accepted', 'accepted_at' => now()]);
        }

        return back()->with('success', 'Invoice accepted and locked.');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['customer', 'lines']);
        $setting = AppSetting::first();
        $companyLogoDataUri = $this->companyLogoDataUri($setting);
        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'setting', 'companyLogoDataUri'))
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultPaperSize', 'A4')
            ->setOption('dpi', 96);

        return $pdf->stream($invoice->invoice_number.'.pdf');
    }

    private function validateInvoice(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'event_date' => ['nullable', 'date'],
            'event_start_time' => ['nullable', 'date_format:H:i'],
            'event_end_time' => ['nullable', 'date_format:H:i'],
            'event_type_id' => ['nullable', 'exists:event_types,id'],
            'event_type' => ['nullable', 'string', 'max:255'],
            'hall_id' => ['nullable', 'exists:halls,id'],
            'hall' => ['nullable', 'string', 'max:255'],
            'guest_count' => ['nullable', 'integer', 'min:0'],
            'booking_reference' => ['nullable', 'string', 'max:255'],
            'payment_mode' => ['nullable', 'string', 'max:255'],
            'discount_mode' => ['nullable', 'in:amount,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'service_charge_mode' => ['nullable', 'in:amount,percent'],
            'service_charge_value' => ['nullable', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'advance_paid' => ['nullable', 'integer', 'min:0'],
            'terms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:2000'],
            'lines.*.billing_mode' => ['nullable', 'in:per_guest,per_qty'],
            'lines.*.quantity' => ['nullable', 'integer', 'min:1'],
            'lines.*.rate' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function headerData(array $data): array
    {
        $discountValue = (float) ($data['discount_value'] ?? $data['discount'] ?? 0);
        $serviceChargeValue = (float) ($data['service_charge_value'] ?? $data['service_charges'] ?? 0);

        $header = [
            'customer_id' => $data['customer_id'],
            'invoice_date' => now()->toDateString(),
            'event_date' => $data['event_date'] ?? null,
            'event_start_time' => $data['event_start_time'] ?? null,
            'event_end_time' => $data['event_end_time'] ?? null,
            'event_type_id' => $data['event_type_id'] ?? null,
            'event_type' => $data['event_type'] ?? null,
            'session_time' => isset($data['event_start_time'], $data['event_end_time'])
                ? trim($data['event_start_time'].' - '.$data['event_end_time'], ' -')
                : null,
            'hall_id' => $data['hall_id'] ?? null,
            'hall' => $data['hall'] ?? null,
            'guest_count' => $data['guest_count'] ?? null,
            'booking_reference' => $data['booking_reference'] ?? null,
            'payment_mode' => $data['payment_mode'] ?? null,
            'discount_percent' => ($data['discount_mode'] ?? 'amount') === 'percent' ? $discountValue : 0,
            'discount_amount' => ($data['discount_mode'] ?? 'amount') === 'amount' ? $discountValue : 0,
            'discount' => $discountValue,
            'tax_percent' => (float) ($data['tax_percent'] ?? 0),
            'service_charge_percent' => ($data['service_charge_mode'] ?? 'amount') === 'percent' ? $serviceChargeValue : 0,
            'service_charge_amount' => ($data['service_charge_mode'] ?? 'amount') === 'amount' ? $serviceChargeValue : 0,
            'service_charges' => $serviceChargeValue,
            'advance_paid' => (int) ($data['advance_paid'] ?? 0),
            'terms' => $data['terms'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];

        if (isset($data['invoice_number'])) {
            $header['invoice_number'] = $data['invoice_number'];
        }

        if (isset($data['status'])) {
            $header['status'] = $data['status'];
        }

        return $header;
    }

    private function syncLines(Invoice $invoice, array $lines): void
    {
        foreach (array_values($lines) as $index => $line) {
            $mode = $line['billing_mode']
                ?? (isset($line['guests']) && $line['guests'] !== '' ? 'per_guest' : 'per_qty');
            $quantity = (int) ($line['quantity'] ?? 1);
            $rate = (int) ($line['rate'] ?? 0);

            if ($mode === 'per_guest') {
                $guests = (int) ($invoice->guest_count ?? 0);
                $amount = round($rate * $guests, 2);
                $quantity = 1;
            } else {
                $guests = null;
                $amount = round($rate * max(1, $quantity), 2);
            }

            $invoice->lines()->create([
                'service_description_id' => ! empty($line['service_description_id']) ? (int) $line['service_description_id'] : null,
                'description' => trim($line['description']),
                'billing_mode' => $mode,
                'quantity' => $quantity,
                'guests' => $guests,
                'rate' => $rate,
                'amount' => $amount,
                'sort_order' => $index,
            ]);
        }
    }

    private function recalculate(Invoice $invoice): void
    {
        $subtotal = (float) $invoice->lines()->sum('amount');

        $discount = $invoice->discount_percent > 0
            ? round($subtotal * ((float) $invoice->discount_percent / 100), 2)
            : round((float) $invoice->discount_amount, 2);

        $discount = min($discount, $subtotal);

        $serviceCharges = $invoice->service_charge_percent > 0
            ? round($subtotal * ((float) $invoice->service_charge_percent / 100), 2)
            : round((float) $invoice->service_charge_amount, 2);

        $taxBase = max(0, $subtotal - $discount + $serviceCharges);
        $tax = round($taxBase * ((float) $invoice->tax_percent / 100), 2);
        $grandTotal = round($taxBase + $tax, 2);
        $balanceDue = round($grandTotal - (float) $invoice->advance_paid, 2);

        $invoice->update([
            'discount' => $discount,
            'service_charges' => $serviceCharges,
            'subtotal' => round($subtotal, 2),
            'tax' => $tax,
            'grand_total' => $grandTotal,
            'balance_due' => max(0, $balanceDue),
        ]);
    }

    private function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'QZ-'.$year.'-';
        $last = Invoice::where('invoice_number', 'like', $prefix.'%')->orderByDesc('id')->value('invoice_number');
        $number = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

        return $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private function companyLogoDataUri(?AppSetting $setting): ?string
    {
        if (! $setting?->logo || ! str_starts_with($setting->logo, 'logos/')) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($setting->logo)) {
            return null;
        }

        $mimeType = $disk->mimeType($setting->logo) ?: 'image/png';

        return 'data:'.$mimeType.';base64,'.base64_encode($disk->get($setting->logo));
    }
}
