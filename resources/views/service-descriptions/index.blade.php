@extends('layouts.app')
@section('content')
<div class="topbar"><div><h1>Service Descriptions</h1><div class="muted">Reusable invoice line descriptions</div></div></div>
<div class="grid grid-2"><div class="card"><h3>Add Description</h3><form method="post" action="{{ route('service-descriptions.store') }}">@csrf<div class="field"><label>Name</label><input class="input" name="name" required></div><div class="field" style="margin-top12px"><label>Description</label><textarea class="input" name="description" rows="3"></textarea></div><button class="btn btn-primary" style="margin-top16px">Add</button></form></div>
<div class="card"><h3>Saved Descriptions</h3><table class="table"><thead><tr><th>Service</th><th></th></tr></thead><tbody>@foreach($items as $item)<tr><td><strong>{{ $item->name }}</strong><br><span class="muted">{{ $item->description }}</span></td><td><form method="post" action="{{ route('service-descriptions.destroy',$item) }}" onsubmit="return confirm('Delete this description?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form></td></tr>@endforeach</tbody></table>{{ $items->links() }}</div></div>
@endsection
