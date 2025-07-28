<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sermon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SermonController extends Controller
{
    private function validateSermon()
    {
        return [
            'title' => 'required|string|max:50',
            'date' => 'required|date'
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index() : View
    {
        $sermons = Sermon::paginate(20);
        return view('admin.sermons.index', compact('sermons'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create() : View
    {
        return view('admin.sermons.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request) : RedirectResponse
    {
        // Validate the request
        $request->validate($this->validateSermon());

        // Create the object
        $sermon = Sermon::create($request->all());

        return redirect()->route('admin.sermons.index')
            ->with('success', 'Ibadah baru berhasil dibuat');
    }

    /**
     * Display the specified resource.
     */
    public function show(Sermon $sermon) : View
    {
        $sermon->load('attendanceRecords.member');
        return view('admin.sermons.show', compact('sermon'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Sermon $sermon) : View
    {
        return view('admin.sermons.edit', compact('sermon'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Sermon $sermon): RedirectResponse
    {
        $request->validate($this->validateSermon());
        $sermon->update($request->all());
        return redirect()->route('admin.sermons.index')->with('success', 'Sermon updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Sermon $sermon) : RedirectResponse
    {
        $sermon->delete();
        return redirect()->route('admin.sermons.index')->with('success', 'Sermon deleted successfully.');
    }
}
