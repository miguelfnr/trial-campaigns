<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactList;
use Illuminate\Http\Request;

class ContactListController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $lists = ContactList::withCount('contacts')->get();
        return response()->json($lists);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
        ]);

        $list = ContactList::create($data);

        return response()->json($list, 201);
    }

    public function addContact(Request $request, ContactList $list)
    {
        $data = $request->validate([
            'contact_ids' => 'required|array',
            'contact_ids.*' => 'exists:contacts,id'
        ]);

        $list->contacts()->syncWithoutDetaching($data['contact_ids']);

        return response()->json([
            'message' => 'Contacts added to list'
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $list = ContactList::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string',
        ]);

        $list->update($data);

        return response()->json(['message' => 'Contact list updated', 'list' => $list]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $list = ContactList::with('campaigns', 'contacts')->findOrFail($id);

        if ($list->campaigns()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete list with campaigns.'
            ], 400);
        }

        $list->contacts()->detach();

        $list->delete();

        return response()->json(['message' => 'Contact list deleted']);
    }
}
