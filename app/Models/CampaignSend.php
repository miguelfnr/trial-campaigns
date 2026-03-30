<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignSend extends Model
{
    use HasFactory;

    protected $fillable = ['campaign_id', 'contact_id', 'status', 'error_message'];

    public function contact() {
        return $this->belongsTo(Contact::class);
    }

    public function campaign() {
        return $this->belongsTo(Campaign::class);
    }

}
