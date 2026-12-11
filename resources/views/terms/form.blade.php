@extends('layouts.app')

@section('content')
<div class="topbar">
    <div><h1>{{ $template->exists ? 'Edit' : 'Add' }} Terms Template</h1></div>
    <a class="btn btn-secondary" href="{{ route('terms.index') }}">Back</a>
</div>

<div class="card">
    <form method="post" action="{{ $template->exists ? route('terms.update', $template) : route('terms.store') }}">
        @csrf
        @if($template->exists)
            @method('PUT')
        @endif

        <div class="field">
            <label>Template Name</label>
            <input class="input" name="name" value="{{ old('name', $template->name) }}" required>
        </div>

        <div id="points" style="margin-top:16px">
            <label><strong>Points</strong></label>
            @php($savedPoints = old('points', $template->points->pluck('point')->all() ?: ['']))
            @foreach($savedPoints as $point)
                <div style="display:flex;gap:8px;margin-top:8px">
                    <textarea class="input" name="points[]" rows="2">{{ $point }}</textarea>
                    <button type="button" class="btn btn-danger" onclick="this.parentElement.remove()">Remove</button>
                </div>
            @endforeach
        </div>

        <button type="button" class="btn btn-secondary" style="margin-top:12px" onclick="document.querySelector('#points').insertAdjacentHTML('beforeend','<div style=&quot;display:flex;gap:8px;margin-top:8px&quot;><textarea class=&quot;input&quot; name=&quot;points[]&quot; rows=&quot;2&quot;></textarea><button type=&quot;button&quot; class=&quot;btn btn-danger&quot; onclick=&quot;this.parentElement.remove()&quot;>Remove</button></div>')">+ Add Point</button>

        <div style="margin-top:20px">
            <button type="submit" class="btn btn-primary">Save Template</button>
        </div>
    </form>
</div>
@endsection
