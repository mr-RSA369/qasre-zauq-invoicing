@extends('layouts.app')

@section('content')
<div class="topbar">
    <div>
        <h1>{{ $invoice->invoice_number }}</h1>
        <div class="muted">{{ ucfirst($invoice->status) }} · {{ $invoice->customer->name }}</div>
    </div>
    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank">Open PDF</a>
        @if($invoice->status !== 'accepted')
            <a class="btn btn-secondary" href="{{ route('invoices.edit', $invoice) }}">Edit</a>
            <form method="post" action="{{ route('invoices.accept', $invoice) }}" onsubmit="return confirm('Accept and permanently lock this invoice?')">
                @csrf
                <button type="submit" class="btn btn-primary">Accept Invoice</button>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="grid grid-3">
        <div>
            <strong>Client</strong><br>
            {{ $invoice->customer->name }}<br>
            {{ $invoice->customer->phone ?: '—' }}
        </div>
        <div>
            <strong>Event</strong><br>
            {{ $invoice->event_type ?: '—' }}<br>
            {{ $invoice->event_date ? $invoice->event_date->format('d F Y') : '—' }}
        </div>
        <div>
            <strong>Session</strong><br>
            {{ $invoice->session_time ?: '—' }}<br>
            {{ $invoice->hall ?: '—' }}
        </div>
    </div>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>#</th><th>Description</th><th>Qty / Guests</th>
                <th class="right">Rate</th><th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
        @foreach($invoice->lines as $index => $line)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $line->description }}</td>
                <td>
                    {{ rtrim(rtrim(number_format((float) $line->quantity, 2, '.', ''), '0'), '.') }}
                    @if($line->guests)
                        × {{ rtrim(rtrim(number_format((float) $line->guests, 2, '.', ''), '0'), '.') }} guests
                    @endif
                </td>
                <td class="right">{{ number_format((float) $line->rate, 2) }}</td>
                <td class="right">{{ number_format((float) $line->amount, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div style="max-width:420px;margin-left:auto;margin-top:16px">
        <div style="display:flex;justify-content:space-between"><span>Subtotal</span><strong>{{ number_format((float) $invoice->subtotal, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between"><span>Discount</span><strong>{{ number_format((float) $invoice->discount, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between"><span>Tax ({{ number_format((float) $invoice->tax_percent, 2) }}%)</span><strong>{{ number_format((float) $invoice->tax, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between"><span>Service Charges</span><strong>{{ number_format((float) $invoice->service_charges, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between;border-top:2px solid var(--wine);margin-top:8px;padding-top:8px"><strong>Grand Total</strong><strong>PKR {{ number_format((float) $invoice->grand_total, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between"><span>Advance Paid</span><strong>{{ number_format((float) $invoice->advance_paid, 2) }}</strong></div>
        <div style="display:flex;justify-content:space-between"><span>Balance Due</span><strong>{{ number_format((float) $invoice->balance_due, 2) }}</strong></div>
    </div>
</div>
@endsection
