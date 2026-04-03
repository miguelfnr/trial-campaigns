<?php

namespace App\Models;

use App\Enums\CampaignSendStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignSend extends Model
{
    use HasFactory;

    protected $fillable = ['campaign_id', 'contact_id', 'error_message'];

    protected $casts = [
        'status' => CampaignSendStatus::class,
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

}
