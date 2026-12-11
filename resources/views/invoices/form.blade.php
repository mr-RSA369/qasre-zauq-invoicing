@extends('layouts.app')
@section('content')
@php
$lines = old('lines', $invoice->exists ? $invoice->lines->map(fn($l)=>[
    'description' => $l->description,
    'billing_mode' => $l->billing_mode ?: 'per_qty',
    'quantity' => $l->quantity,
    'rate' => $l->rate,
    'service_description_id' => $l->service_description_id,
])->all() : []);
$discountMode = old('discount_mode', $invoice->discount_percent > 0 ? 'percent' : 'amount');
$discountValue = old('discount_value', $discountMode === 'percent' ? $invoice->discount_percent : $invoice->discount_amount);
$serviceMode = old('service_charge_mode', $invoice->service_charge_percent > 0 ? 'percent' : 'amount');
$serviceValue = old('service_charge_value', $serviceMode === 'percent' ? $invoice->service_charge_percent : $invoice->service_charge_amount);
$invoiceNumber = $invoice->exists ? $invoice->invoice_number : ($invoice->invoice_number ?: 'Auto-generated');
@endphp
<div class="topbar"><div><h1>{{ $invoice->exists ? 'Edit Invoice' : 'Create Invoice' }}</h1><div class="muted">Invoice #: <strong>{{ $invoiceNumber }}</strong></div></div><a class="btn btn-secondary" href="{{ route('invoices.index') }}">Back</a></div>
<form method="post" action="{{ $invoice->exists ? route('invoices.update',$invoice) : route('invoices.store') }}">@csrf @if($invoice->exists)@method('PUT')@endif
<div class="card"><h3>Client & Event Details</h3><div class="grid grid-3">
<div class="field"><label>Customer *</label><select class="input" name="customer_id" required><option value="">Select customer</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected((string)old('customer_id',$customer?->id)===(string)$c->id)>{{ $c->name }} - {{ $c->phone }}</option>@endforeach</select></div>
<div class="field"><label>Event Date</label><input class="input" type="date" name="event_date" value="{{ old('event_date',$invoice->event_date?->format('Y-m-d')) }}"></div>
<div class="field"><label>Event Type</label><select class="input" id="eventTypeSelect" name="event_type_id"><option value="">Select event type</option>@foreach($eventTypes as $type)<option value="{{ $type->id }}" @selected((string)old('event_type_id',$invoice->event_type_id)===(string)$type->id)>{{ $type->name }}</option>@endforeach<option value="__new__">+ Add New Event Type</option></select><input type="hidden" name="event_type" id="eventTypeName" value="{{ old('event_type',$invoice->event_type) }}"></div>
<div class="field"><label>Start Time</label><input class="input" type="time" name="event_start_time" value="{{ old('event_start_time',$invoice->event_start_time) }}"></div>
<div class="field"><label>End Time</label><input class="input" type="time" name="event_end_time" value="{{ old('event_end_time',$invoice->event_end_time) }}"></div>
<div class="field"><label>Hall & Capacity</label><select class="input" id="hallSelect" name="hall_id"><option value="">Select hall</option>@foreach($halls as $hall)<option value="{{ $hall->id }}" data-name="{{ $hall->name }}" data-capacity="{{ $hall->capacity }}" @selected((string)old('hall_id',$invoice->hall_id)===(string)$hall->id)>{{ $hall->name }} ({{ $hall->capacity }} guests)</option>@endforeach<option value="__new__">+ Add New Hall</option></select><input type="hidden" name="hall" id="hallName" value="{{ old('hall',$invoice->hall) }}"></div>
<div class="field"><label>Overall Guest Count</label><input class="input" type="number" min="0" step="1" name="guest_count" value="{{ old('guest_count',$invoice->guest_count) }}" oninput="calculateTotals()"></div>
<div class="field"><label>Booking Reference</label><input class="input" name="booking_reference" value="{{ old('booking_reference',$invoice->booking_reference) }}"></div>
<div class="field"><label>Payment Mode</label><input class="input" name="payment_mode" value="{{ old('payment_mode',$invoice->payment_mode) }}" placeholder="Bank / Cash"></div>
</div></div>

<div class="card"><div class="topbar"><h3>Service Lines</h3><button type="button" class="btn btn-secondary" id="addLine">+ Add Line</button></div>
<div id="lines">@foreach($lines as $i=>$line)<div class="invoice-line" data-index="{{ $i }}" style="display:grid;grid-template-columns:minmax(220px,2fr) 100px 100px 130px 130px 60px;gap8px;align-items:end;margin-bottom10px">
<div class="field"><label>Description</label><input class="input description" name="lines[{{ $i }}][description]" list="descriptionOptions" value="{{ $line['description'] ?? '' }}"><input type="hidden" name="lines[{{ $i }}][service_description_id]" value="{{ $line['service_description_id'] ?? '' }}"></div>
<div class="field"><label>Qty</label><input class="input qty" type="number" step="0.01" min="0" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? 1 }}"></div>
<div class="field"><label>Guests</label><input class="input guests" type="number" step="0.01" min="0" name="lines[{{ $i }}][guests]" value="{{ $line['guests'] ?? '' }}" placeholder="—"></div>
<div class="field"><label>Rate (PKR)</label><input class="input rate" type="number" step="0.01" min="0" name="lines[{{ $i }}][rate]" value="{{ $line['rate'] ?? 0 }}"></div>
<div class="field"><label>Amount</label><input class="input amount" readonly value="0"></div>
<button type="button" class="btn btn-danger remove-line">×</button></div>@endforeach</div><datalist id="descriptionOptions">@foreach($descriptions as $d)<option value="{{ $d->description ?: $d->name }}"></option>@endforeach</datalist></div>

<div class="grid grid-2"><div class="card"><h3>Terms & Conditions</h3><select class="input" id="termsTemplate"><option value="">Select reusable terms</option>@foreach($templates as $template)<option value="{{ $template->points->pluck('point')->implode("\n") }}">{{ $template->name }}</option>@endforeach</select><textarea class="input" id="termsText" name="terms" rows="8" style="margin-top12px">{{ old('terms',$invoice->terms) }}</textarea></div>
<div class="card"><h3>Totals</h3><div class="grid grid-2"><div class="field"><label>Discount (PKR)</label><input class="input calc" type="number" step="0.01" min="0" name="discount" value="{{ old('discount',$invoice->discount) }}"></div><div class="field"><label>Tax (%)</label><input class="input calc" type="number" step="0.01" min="0" max="100" name="tax_percent" value="{{ old('tax_percent',$invoice->tax_percent) }}"></div><div class="field"><label>Service Charges</label><input class="input calc" type="number" step="0.01" min="0" name="service_charges" value="{{ old('service_charges',$invoice->service_charges) }}"></div><div class="field"><label>Advance Paid</label><input class="input calc" type="number" step="0.01" min="0" name="advance_paid" value="{{ old('advance_paid',$invoice->advance_paid) }}"></div></div><div style="margin-top16px;border-top1px solid #ddd;padding-top12px"><div style="display:flex;justify-contentspace-between"><span>Subtotal</span><strong id="subtotal">0</strong></div><div style="display:flex;justify-contentspace-between"><span>Grand Total</span><strong id="grand">0</strong></div><div style="display:flex;justify-contentspace-between"><span>Balance Due</span><strong id="balance">0</strong></div></div></div></div>
@if($errors->any())<div class="card" style="color:#a73535">{{ $errors->first() }}</div>@endif
<div style="display:flex;justify-content:flex-end;gap10px;margin-top16px"><button class="btn btn-primary">Save Invoice</button></div>
</form>
<script>
const lines=document.querySelector('#lines');
function calc(){let subtotal=0;lines.querySelectorAll('.invoice-line').forEach(row=>{const q=parseFloat(row.querySelector('.qty').value)||1;const g=parseFloat(row.querySelector('.guests').value);const r=parseFloat(row.querySelector('.rate').value)||0;const amount=r*q*(g&&g>0?g:1);row.querySelector('.amount').value=amount.toLocaleString('en-PK',{maximumFractionDigits:2});subtotal+=amount});const discount=parseFloat(document.querySelector('[name=discount]').value)||0;const tax=parseFloat(document.querySelector('[name=tax_percent]').value)||0;const service=parseFloat(document.querySelector('[name=service_charges]').value)||0;const advance=parseFloat(document.querySelector('[name=advance_paid]').value)||0;const taxBase=Math.max(0,subtotal-discount+service);const grand=taxBase+(taxBase*tax/100);const balance=Math.max(0,grand-advance);document.querySelector('#subtotal').textContent=subtotal.toLocaleString('en-PK',{maximumFractionDigits:2});document.querySelector('#grand').textContent=grand.toLocaleString('en-PK',{maximumFractionDigits:2});document.querySelector('#balance').textContent=balance.toLocaleString('en-PK',{maximumFractionDigits:2})}
lines.addEventListener('input',calc);document.querySelectorAll('.calc').forEach(i=>i.addEventListener('input',calc));
document.querySelector('#termsTemplate').addEventListener('change',e=>{if(e.target.value)document.querySelector('#termsText').value=e.target.selectedOptions[0].text===e.target.selectedOptions[0].text?e.target.value:''});
document.querySelector('#addLine').addEventListener('click',()=>{const i=lines.querySelectorAll('.invoice-line').length;lines.insertAdjacentHTML('beforeend',`<div class="invoice-line" style="display:grid;grid-template-columns:minmax(220px,2fr) 100px 100px 130px 130px 60px;gap:8px;align-items:end;margin-bottom:10px"><div class="field"><label>Description</label><input class="input description" name="lines[${i}][description]" list="descriptionOptions"></div><div class="field"><label>Qty</label><input class="input qty" type="number" step="0.01" min="0" name="lines[${i}][quantity]" value="1"></div><div class="field"><label>Guests</label><input class="input guests" type="number" step="0.01" min="0" name="lines[${i}][guests]" placeholder="—"></div><div class="field"><label>Rate (PKR)</label><input class="input rate" type="number" step="0.01" min="0" name="lines[${i}][rate]" value="0"></div><div class="field"><label>Amount</label><input class="input amount" readonly value="0"></div><button type="button" class="btn btn-danger remove-line">×</button></div>`);calc()});
lines.addEventListener('click',e=>{if(e.target.classList.contains('remove-line'))e.target.closest('.invoice-line').remove();calc()});calc();
</script>
@endsection
