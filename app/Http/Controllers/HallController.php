<?php

namespace App\Http\Controllers;

use App\Models\Hall;
use Illuminate\Http\Request;

class HallController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('settings.halls', ['items' => Hall::orderBy('name')->get()]);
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
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:halls,name',
            'capacity' => 'required|integer|min:0',
        ]);
        $item = Hall::create($data);
        if ($request->expectsJson()) {
            return response()->json(['id' => $item->id, 'name' => $item->name, 'capacity' => $item->capacity]);
        }

        return back()->with('success', 'Hall added.');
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
    public function update(Request $request, Hall $hall)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:halls,name,'.$hall->id,
            'capacity' => 'required|integer|min:0',
        ]);
        $hall->update($data);

        return back()->with('success', 'Hall updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Hall $hall)
    {
        $hall->delete();

        return back()->with('success', 'Hall deleted.');
    }
}
