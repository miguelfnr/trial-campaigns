<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasFactory;

    protected $fillable = ['subject', 'body', 'contact_list_id', 'status', 'scheduled_at'];


    protected $casts = [
        'status' => 'string',
    ];

    public function contactList(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ContactList::class);
    }

    public function sends(): HasMany
    {
        return $this->hasMany(CampaignSend::class);
    }

    public function refreshStatus(): void
    {
        if ($this->sends()->where('status', 'pending')->exists()) {
            $this->update(['status' => 'sending']);
            return;
        }

        $this->update(['status' => 'sent']);
    }

    public function getStatsAttribute(): array
    {
        return [
            'pending' => $this->sends()->where('status', 'pending')->count(),
            'sent'    => $this->sends()->where('status', 'sent')->count(),
            'failed'  => $this->sends()->where('status', 'failed')->count(),
            'total'   => $this->sends()->count(),
        ];
    }
}
