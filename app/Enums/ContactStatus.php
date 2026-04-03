<?php

namespace App\Enums;

enum ContactStatus: string
{
    case ACTIVE = 'active';
    case UNSUBSCRIBED = 'unsubscribed';
}
