<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Contact;
use App\Models\ContactList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignFeatureTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    #[\PHPUnit\Framework\Attributes\Test]
    public function can_create_campaign_and_dispatch_emails(): void
    {
        $list = ContactList::factory()->create();
        $contacts = Contact::factory()->count(3)->create([
            'status' => 'active'
        ]);
        $list->contacts()->sync($contacts->pluck('id'));

        $response = $this->postJson('/api/campaigns', [
            'subject' => 'Test Campaign',
            'body' => 'This is a test email.',
            'contact_list_id' => $list->id,
            'scheduled_at' => now()->addMinute(),
        ]);

        $response->assertStatus(201);
        $campaign = Campaign::first();

        $dispatch = $this->postJson("/api/campaigns/{$campaign->id}/dispatch");
        $dispatch->assertStatus(200);

        $this->assertDatabaseCount('campaign_sends', 3);
    }
}
