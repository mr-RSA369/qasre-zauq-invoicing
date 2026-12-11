@extends('layouts.app')

@section('content')
<div class="topbar">
    <div>
        <h1>{{ $customer->exists ? 'Edit Customer' : 'Add Customer' }}</h1>
    </div>
    <a class="btn btn-secondary" href="{{ route('customers.index') }}">Back</a>
</div>

<div class="card">
    <form method="post" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf
        @if($customer->exists)
            @method('PUT')
        @endif

        <div class="grid grid-2">
            <div class="field">
                <label>Client Name *</label>
                <input class="input" name="name" value="{{ old('name', $customer->name) }}" required>
            </div>
            <div class="field">
                <label>CNIC / ID</label>
                <input class="input" name="cnic" value="{{ old('cnic', $customer->cnic) }}">
            </div>
            <div class="field">
                <label>Phone</label>
                <input class="input" name="phone" value="{{ old('phone', $customer->phone) }}">
            </div>
            <div class="field">
                <label>Email</label>
                <input class="input" type="email" name="email" value="{{ old('email', $customer->email) }}">
            </div>
        </div>

        <div class="field" style="margin-top:16px">
            <label>Address</label>
            <textarea class="input" name="address" rows="3">{{ old('address', $customer->address) }}</textarea>
        </div>

        @if($errors->any())
            <div style="color:#a73535;margin-top:12px">{{ $errors->first() }}</div>
        @endif

        <div style="margin-top:20px">
            <button class="btn btn-primary" type="submit">Save Customer</button>
        </div>
    </form>
</div>
@endsection
