<?php

namespace App\Http\Controllers;

use App\Models\TermsTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TermsTemplateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('terms.index', ['items' => TermsTemplate::with('points')->latest()->paginate(20)]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('terms.form', ['template' => new TermsTemplate]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'points' => 'array', 'points.*' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($data) {
            $template = TermsTemplate::create(['name' => $data['name']]);
            foreach (array_values(array_filter($data['points'] ?? [], fn ($p) => trim((string) $p) !== '')) as $index => $point) {
                $template->points()->create(['point' => $point, 'sort_order' => $index]);
            }
        });

        return redirect()->route('terms.index')->with('success', 'Terms template added.');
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
    public function edit(TermsTemplate $term)
    {
        $term->load('points');

        return view('terms.form', ['template' => $term]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TermsTemplate $term)
    {
        $data = $request->validate(['name' => 'required|string|max:255', 'points' => 'array', 'points.*' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($term, $data) {
            $term->update(['name' => $data['name']]);
            $term->points()->delete();
            foreach (array_values(array_filter($data['points'] ?? [], fn ($p) => trim((string) $p) !== '')) as $index => $point) {
                $term->points()->create(['point' => $point, 'sort_order' => $index]);
            }
        });

        return redirect()->route('terms.index')->with('success', 'Terms template updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TermsTemplate $term)
    {
        $term->delete();

        return back()->with('success', 'Terms template deleted.');
    }
}
