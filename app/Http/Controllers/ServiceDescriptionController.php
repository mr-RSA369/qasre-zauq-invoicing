<?php

namespace App\Http\Controllers;

use App\Models\ServiceDescription;
use Illuminate\Http\Request;

class ServiceDescriptionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('service-descriptions.index', ['items' => ServiceDescription::latest()->paginate(20)]);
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
        $data = $request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:2000']);
        ServiceDescription::create($data);

        return back()->with('success', 'Service description added.');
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
    public function update(Request $request, ServiceDescription $service_description)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:2000']);
        $service_description->update($data);

        return back()->with('success', 'Service description updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ServiceDescription $service_description)
    {
        $service_description->delete();

        return back()->with('success', 'Service description deleted.');
    }
}
