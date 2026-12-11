@extends('layouts.app')
@section('content')
<div class="topbar"><div><h1>Terms & Conditions</h1><div class="muted">Reusable points for invoices</div></div><a class="btn btn-primary" href="{{ route('terms.create') }}">+ Add Template</a></div>
<div class="card"><table class="table"><thead><tr><th>Template</th><th>Points</th><th></th></tr></thead><tbody>@forelse($items as $item)<tr><td><strong>{{ $item->name }}</strong></td><td>{{ $item->points->count() }}</td><td><div class="actions"><a class="btn btn-secondary" href="{{ route('terms.edit',$item) }}">Edit</a><form method="post" action="{{ route('terms.destroy',$item) }}" onsubmit="return confirm('Delete this template?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form></div></td></tr>@empty<tr><td colspan="3" class="muted">No terms templates.</td></tr>@endforelse</tbody></table>{{ $items->links() }}</div>
@endsection
