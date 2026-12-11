@extends('layouts.app')
@section('content')
<div class="topbar"><div><h1>Invoices</h1><div class="muted">Create, manage and accept customer invoices</div></div><a class="btn btn-primary" href="{{ route('invoices.create') }}">+ New Invoice</a></div>
<div class="card">
<form method="get" style="display:flex;gap:8px;margin-bottom:16px">
<input class="input" name="search" value="{{ request('search') }}" placeholder="Search invoice or customer">
<select name="status" style="max-width:180px"><option value="">All statuses</option><option value="draft" @selected(request('status')==='draft')>Draft</option><option value="accepted" @selected(request('status')==='accepted')>Accepted</option></select>
<button class="btn btn-primary">Filter</button>
</form>
<table class="table"><thead><tr><th>Invoice</th><th>Customer</th><th>Event</th><th>Status</th><th class="right">Amount</th><th></th></tr></thead><tbody>
@forelse($invoices as $invoice)<tr>
<td><strong>{{ $invoice->invoice_number }}</strong><br><span class="muted">{{ $invoice->invoice_date->format('d M Y') }}</span></td>
<td>{{ $invoice->customer->name }}</td>
<td>{{ $invoice->event_type ?: '—' }}<br><span class="muted">{{ $invoice->event_date?->format('d M Y') ?: '—' }}</span></td>
<td><strong>{{ ucfirst($invoice->status) }}</strong></td><td class="right"><strong>PKR {{ number_format($invoice->grand_total,2) }}</strong></td>
<td><div class="actions"><a class="btn btn-secondary" href="{{ route('invoices.show',$invoice) }}">View</a>@if($invoice->status !== 'accepted')<a class="btn btn-secondary" href="{{ route('invoices.edit',$invoice) }}">Edit</a>@endif</div></td>
</tr>@empty<tr><td colspan="6" class="muted">No invoices found.</td></tr>@endforelse
</tbody></table>{{ $invoices->links() }}
</div>
@endsection
