<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use App\Services\CampaignService;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    protected $service;

    public function __construct(CampaignService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $campaigns = Campaign::withCount([
            'sends as pending_count' => fn($q) => $q->where('status', 'pending'),
            'sends as sent_count' => fn($q) => $q->where('status', 'sent'),
            'sends as failed_count' => fn($q) => $q->where('status', 'failed'),
        ])->get();

        return response()->json($campaigns);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => 'required|string',
            'body' => 'required|string',
            'contact_list_id' => 'required|exists:contact_lists,id',
            'scheduled_at' => 'nullable|date',
        ]);

        $campaign = Campaign::create($data);

        return response()->json($campaign, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Campaign $campaign)
    {
        $campaign->loadCount([
            'sends as pending_count' => fn($q) => $q->where('status', 'pending'),
            'sends as sent_count'    => fn($q) => $q->where('status', 'sent'),
            'sends as failed_count'  => fn($q) => $q->where('status', 'failed'),
        ]);

        $campaign->load('contactList:id,name');

        return response()->json($campaign);
    }

    public function dispatch(Campaign $campaign)
    {
        if ($campaign->status === 'sent') {
            return response()->json(['message' => 'Campaign already dispatched'], 400);
        }

        $this->service->dispatch($campaign);

        return response()->json(['message' => 'Campaign dispatched']);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $campaign = Campaign::findOrFail($id);

        $data = $request->validate([
            'subject' => 'required|string',
        ]);

        $campaign->update($data);

        return response()->json(['message' => 'Campaign updated', 'campaign' => $campaign]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $contact = Campaign::find($id);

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
