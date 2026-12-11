@extends('layouts.app')

@section('content')
<div class="topbar"><div><h1>Settings</h1><div class="muted">Company branding, event types and halls</div></div></div>

<div class="card">
    <h3>Company Details</h3>
    <form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-2">
            <div class="field"><label>Company Name</label><input class="input" name="company_name" value="{{ old('company_name', $setting->company_name ?: 'QASR E ZAUQ') }}" required></div>
            <div class="field"><label>Phone</label><input class="input" name="phone" value="{{ old('phone', $setting->phone) }}"></div>
            <div class="field"><label>Email</label><input class="input" type="email" name="email" value="{{ old('email', $setting->email) }}"></div>
            <div class="field"><label>Address</label><input class="input" name="address" value="{{ old('address', $setting->address) }}"></div>
        </div>
        <div class="field" style="margin-top:16px">
            <label>Company Logo</label>
            @if($setting->logo)<div style="margin-bottom:10px"><img src="{{ route('settings.logo') }}" style="height:80px;object-fit:contain"></div>@endif
            <input class="input" type="file" name="logo" accept="image/png,image/jpeg">
            <div class="muted" style="margin-top:6px">PNG or JPG, up to 5 MB.</div>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-top:16px">Save Company Settings</button>
    </form>
</div>

<div class="grid grid-2" style="margin-top:16px">
    <div class="card">
        <h3>Event Types</h3>
        <form method="post" action="{{ route('event-types.store') }}">
            @csrf
            <div style="display:flex;gap:8px"><input class="input" name="name" placeholder="New event type" required><button class="btn btn-primary" type="submit">Add</button></div>
        </form>
        <table class="table" style="margin-top:12px"><thead><tr><th>Name</th><th></th></tr></thead><tbody>
        @foreach($eventTypes as $eventType)
            <tr><td><form method="post" action="{{ route('event-types.update', $eventType) }}" style="display:flex;gap:8px">@csrf @method('PUT')<input class="input" name="name" value="{{ $eventType->name }}"><button class="btn btn-secondary">Save</button></form></td><td><form method="post" action="{{ route('event-types.destroy', $eventType) }}" onsubmit="return confirm('Delete event type?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form></td></tr>
        @endforeach
        </tbody></table>
    </div>

    <div class="card">
        <h3>Halls</h3>
        <form method="post" action="{{ route('halls.store') }}">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 140px auto;gap:8px"><input class="input" name="name" placeholder="Hall name" required><input class="input" name="capacity" type="number" min="0" step="1" placeholder="Capacity" required><button class="btn btn-primary" type="submit">Add</button></div>
        </form>
        <table class="table" style="margin-top:12px"><thead><tr><th>Hall</th><th>Capacity</th><th></th></tr></thead><tbody>
        @foreach($halls as $hall)
            <tr><td colspan="2"><form method="post" action="{{ route('halls.update', $hall) }}" style="display:grid;grid-template-columns:1fr 140px auto;gap:8px">@csrf @method('PUT')<input class="input" name="name" value="{{ $hall->name }}"><input class="input" name="capacity" type="number" min="0" step="1" value="{{ $hall->capacity }}"><button class="btn btn-secondary">Save</button></form></td><td><form method="post" action="{{ route('halls.destroy', $hall) }}" onsubmit="return confirm('Delete hall?')">@csrf @method('DELETE')<button class="btn btn-danger">Delete</button></form></td></tr>
        @endforeach
        </tbody></table>
    </div>
</div>

<div class="card" style="margin-top:16px">
    <h3>Complete Backup &amp; Restore</h3>
    <p class="muted">A complete backup includes invoices, customers, services, terms templates, halls, event types, company details, and uploaded company logo files. Your data stays outside the application package and survives updates.</p>
    <div class="actions"><a class="btn btn-primary" href="{{ route('settings.database.backup') }}">Download Complete Backup</a></div>
    <form method="post" action="{{ route('settings.database.restore') }}" enctype="multipart/form-data" style="margin-top:12px">
        @csrf
        <div class="field"><label>Restore Complete Backup</label><input class="input" type="file" name="database_file" accept=".qez-backup,.zip" required></div>
        <button type="submit" class="btn btn-danger" style="margin-top:12px" onclick="return confirm('Restore this complete backup? A safety backup of the current data will be saved automatically first.')">Restore Complete Backup</button>
    </form>
</div>
@endsection
