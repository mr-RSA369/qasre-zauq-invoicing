<?php

namespace App\Http\Controllers;

use App\Models\EventType;
use Illuminate\Http\Request;

class EventTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('settings.event-types', ['items' => EventType::orderBy('name')->get()]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:event_types,name']);
        $item = EventType::create($data);
        if ($request->expectsJson()) {
            return response()->json(['id' => $item->id, 'name' => $item->name]);
        }

        return back()->with('success', 'Event type added.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, EventType $event_type)
    {
        $data = $request->validate(['name' => 'required|string|max:255|unique:event_types,name,'.$event_type->id]);
        $event_type->update($data);

        return back()->with('success', 'Event type updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(EventType $event_type)
    {
        $event_type->delete();

        return back()->with('success', 'Event type deleted.');
    }
}
