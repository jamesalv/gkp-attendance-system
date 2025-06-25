<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    private function validateMember()
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:15|regex:/^(\+62|62|0)8[1-9][0-9]{6,10}$/',
            'type' => 'required|in:jemaat,pelayan',
            'address' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date|before_or_equal:today',
            'description' => 'nullable|string|max:500',
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $members = Member::paginate(20);
        return view('admin.members.index', compact('members'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.members.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate($this->validateMember());
        Member::create($request->all());
        return redirect()->route('admin.members.index')->with('success', 'Member created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member)
    {
        return view('admin.members.show', compact('member'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Member $member)
    {
        return view('admin.members.edit', compact('member'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Member $member)
    {
        $request->validate($this->validateMember());
        $member->update($request->all());
        return redirect()->route('admin.members.index')->with('success', 'Member updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member)
    {
        $member->delete();
        return redirect()->route('admin.members.index')->with('success', 'Member deleted successfully.');
    }
}
