<?php
namespace App\Enums;

enum CampaignSendStatus: string {
    case PENDING = 'pending';
    case SENT = 'sent';
    case FAILED = 'failed';
}
