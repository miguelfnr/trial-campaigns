<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ContactController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $page = $request->query('page', 1);
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        $contacts = Contact::offset($offset)->limit($perPage)->get();

        $total = Contact::count();
        $lastPage = ceil($total / $perPage);

        return response()->json([
            'current_page' => (int)$page,
            'last_page' => $lastPage,
            'per_page' => $perPage,
            'total' => $total,
            'data' => $contacts,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:contacts,email',
            'status' => 'in:active,unsubscribed',
        ]);

        $contact = Contact::create($data);

        return response()->json($contact, 201);
    }

    public function unsubscribe(string $id)
    {
        $contact = Contact::find($id);

        if (!$contact) {
            return response()->json(['message'=>'Contact not found'], 404);
        }

        $contact->status = 'unsubscribed';
        $contact->save();

        return response()->json(['message'=>'Contact unsubscribed successfully']);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    public function allContacts()
    {
        return Contact::select('id', 'name', 'email')->get();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {

        $contact = Contact::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'status' => 'required|in:active,unsubscribed',
        ]);

        $contact->update($data);

        return response()->json([
            'message' => 'Contact updated successfully',
            'contact' => $contact
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $contact = Contact::find($id);

        if (!$contact) {
            return response()->json([
                'message' => 'Contact not found.'
            ], 404);
        }

        $contact->delete();

        return response()->json([
            'message' => 'Contact deleted successfully.'
        ]);
    }
}
