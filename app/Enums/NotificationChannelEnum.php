<?php

namespace App\Enums;

enum NotificationChannelEnum: string
{
    case Sms = 'sms';
    case Email = 'email';
}
