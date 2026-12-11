<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
@page { size: A4 portrait; margin: 0; }
body { margin: 0; font-family: Arial, sans-serif; color: #34302c; }
.page { width: 210mm; min-height: 297mm; box-sizing: border-box; overflow: hidden; padding: 10mm 12mm 12mm; background: #fff; }
.header { display: table; width: 186mm; table-layout: fixed; }
.brand { display: table-cell; width: 108mm; padding-right: 4mm; vertical-align: top; }
.logo { width: 16mm; height: 16mm; object-fit: contain; vertical-align: middle; }
.brand-name { display: inline-block; font-family: Georgia, serif; color: #7a2b17; font-size: 18pt; font-weight: bold; letter-spacing: 1px; margin-left: 2mm; }
.tagline { font-size: 7pt; color: #7a2b17; margin: 1mm 0; }
.contact { font-size: 8pt; color: #4d555c; }
.invoice-block { display: table-cell; width: 78mm; text-align: right; vertical-align: top; }
.invoice-title { color: #263849; font-size: 20pt; font-weight: bold; letter-spacing: 2px; }
.invoice-meta { margin-top: 4mm; font-size: 8.8pt; }
.invoice-meta div { margin: 1.5mm 0; }
.invoice-meta b { display: inline-block; width: 31mm; border-bottom: 1px solid #263849; text-align: right; }
.client-box { display: table; width: 186mm; table-layout: fixed; box-sizing: border-box; margin-top: 4mm; border: 1px solid #ddd; background: #fcfaf5; }
.client, .event { display: table-cell; width: 93mm; box-sizing: border-box; padding: 2.5mm; word-break: break-word; }
.client { border-right: 1px solid #ddd; }
.box-title { color: #7a2b17; font-size: 9pt; font-weight: bold; margin-bottom: 1.5mm; }
.row { margin: 1mm 0; font-size: 8.8pt; }
.row b { display: inline-block; width: 25mm; color: #5f5a55; }
.table { width: 186mm; table-layout: fixed; border-collapse: collapse; margin-top: 4mm; }
.table th { background: #7a2b17; color: #fff; padding: 2mm 1.2mm; text-align: left; font-size: 7.8pt; }
.table th:nth-child(1) { width: 8mm; text-align: center; }
.table th:nth-child(2) { width: 76mm; }
.table th:nth-child(3) { width: 30mm; text-align: center; }
.table th:nth-child(4), .table th:nth-child(5) { width: 36mm; text-align: right; }
.table td { border: 1px solid #d9d9d6; padding: 1.8mm 1.2mm; vertical-align: top; min-height: 9mm; word-break: break-word; font-size: 8.5pt; }
.table td:nth-child(1) { text-align: center; }
.table td:nth-child(3), .table td:nth-child(4), .table td:nth-child(5) { text-align: right; }
.bottom { display: table; width: 186mm; table-layout: fixed; margin-top: 4mm; }
.terms { display: table-cell; width: 112mm; padding-right: 4mm; box-sizing: border-box; font-size: 8.2pt; vertical-align: top; }
.terms ol { margin: 1.5mm 0 0 4mm; padding: 0; }
.terms li { margin-bottom: 1mm; }
.totals { display: table-cell; width: 74mm; font-size: 8.8pt; vertical-align: top; }
.total-row { display: table; width: 74mm; table-layout: fixed; border-bottom: 1px solid #aaa; }
.total-row span, .total-row strong { display: table-cell; width: 37mm; padding: 1.2mm 1.5mm; }
.total-row strong { text-align: right; }
.total-row.grand { border-top: 1.5px solid #7a2b17; border-bottom: 1.5px solid #c69d32; font-size: 10pt; font-weight: bold; }
.signatures { display: table; width: 186mm; table-layout: fixed; margin-top: 14mm; }
.signature { display: table-cell; width: 93mm; box-sizing: border-box; border-top: 1px solid #777; padding: 2mm 2mm 0; font-weight: bold; font-size: 8.8pt; }
.signature.right { text-align: right; }
.footer { width: 186mm; border-top: 1px solid #eee; margin-top: 18mm; padding-top: 2mm; color: #9d9a95; font-size: 7.5pt; }
.footer-left { float: left; }
.footer-right { float: right; }
</style>
</head>
<body>
<div class="page">
    <div class="header">
        <div class="brand">
            <img class="logo" src="{{ $companyLogoDataUri ?: public_path('icon.png') }}">
            <span class="brand-name">{{ $setting?->company_name ?: 'QASR E ZAUQ' }}</span>
            <div class="tagline">GRAND MARQUEE · CATERING · EVENT DECOR</div>
            <div class="contact">{{ $setting?->address ?: 'Power Plant Road Adjacent to Changa Manga Forest' }}<br>Phone: {{ $setting?->phone ?: '____________' }} &nbsp; | &nbsp; Email: {{ $setting?->email ?: '____________' }}</div>
        </div>
        <div class="invoice-block">
            <div class="invoice-title">INVOICE</div>
            <div class="invoice-meta">
                <div>Invoice No: <b>{{ $invoice->invoice_number }}</b></div>
                <div>Invoice Date: <b>{{ $invoice->invoice_date->format('d F Y') }}</b></div>
                <div>Booking Ref: <b>{{ $invoice->booking_reference ?: '—' }}</b></div>
            </div>
        </div>
    </div>

    <div class="client-box">
        <div class="client">
            <div class="box-title">BILLED TO (CLIENT DETAILS)</div>
            <div class="row"><b>Client Name:</b> {{ $invoice->customer->name }}</div>
            <div class="row"><b>CNIC / ID:</b> {{ $invoice->customer->cnic ?: '' }}</div>
            <div class="row"><b>Contact No:</b> {{ $invoice->customer->phone ?: '' }}</div>
            <div class="row"><b>Address:</b> {{ $invoice->customer->address ?: '' }}</div>
        </div>
        <div class="event">
            <div class="box-title">EVENT &amp; HALL SCHEDULE</div>
            <div class="row"><b>Event Type:</b> {{ $invoice->event_type ?: '' }}</div>
            <div class="row"><b>Event Date:</b> {{ $invoice->event_date?->format('F d, Y') ?: '' }}</div>
            <div class="row"><b>Session / Time:</b> {{ $invoice->session_time ?: '' }}</div>
            <div class="row"><b>Hall &amp; Guests:</b> {{ $invoice->hall ?: '' }}@if($invoice->guest_count) ({{ $invoice->guest_count }} Approx.)@endif</div>
        </div>
    </div>

    <table class="table">
        <thead><tr><th>#</th><th>DESCRIPTION OF SERVICES</th><th>QTY / GUESTS</th><th>RATE (PKR)</th><th>AMOUNT (PKR)</th></tr></thead>
        <tbody>
        @foreach($invoice->lines as $index => $line)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $line->description }}</td>
                <td>@if($line->guests){{ rtrim(rtrim(number_format((float) $line->guests, 2, '.', ''), '0'), '.') }} guests@else{{ rtrim(rtrim(number_format((float) $line->quantity, 2, '.', ''), '0'), '.') }}@endif</td>
                <td>{{ number_format((float) $line->rate, 2) }}</td>
                <td>{{ number_format((float) $line->amount, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="bottom">
        <div class="terms">
            <strong style="color:#263849">TERMS &amp; PAYMENT INSTRUCTIONS</strong>
            <ol>
                @foreach(preg_split('/\r\n|\r|\n/', $invoice->terms ?: '') as $term)
                    @if(trim($term))<li>{{ trim($term) }}</li>@endif
                @endforeach
            </ol>
        </div>
        <div class="totals">
            <div class="total-row"><span>Subtotal</span><strong>{{ number_format((float) $invoice->subtotal, 2) }}</strong></div>
            <div class="total-row"><span>Discount</span><strong>{{ number_format((float) $invoice->discount, 2) }}</strong></div>
            <div class="total-row"><span>Applicable Tax</span><strong>{{ number_format((float) $invoice->tax, 2) }}</strong></div>
            <div class="total-row"><span>Service Charges</span><strong>{{ number_format((float) $invoice->service_charges, 2) }}</strong></div>
            <div class="total-row grand"><span>Grand Total</span><strong>{{ number_format((float) $invoice->grand_total, 2) }}</strong></div>
            <div class="total-row"><span>Advance Paid</span><strong>{{ number_format((float) $invoice->advance_paid, 2) }}</strong></div>
            <div class="total-row"><span>Balance Due</span><strong>{{ number_format((float) $invoice->balance_due, 2) }}</strong></div>
        </div>
    </div>

    <div class="signatures">
        <div class="signature">Client Signature</div>
        <div class="signature right">Authorized Signature — Qasr E Zauq</div>
    </div>

    <div class="footer">
        <span class="footer-left">Qasr E Zauq Marquee — Official Invoice</span>
        <span class="footer-right">Page 1 of 1</span>
    </div>
</div>
</body>
</html>
