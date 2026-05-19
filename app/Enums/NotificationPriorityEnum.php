<?php

namespace App\Enums;

enum NotificationPriorityEnum: string
{
    case Transactional = 'transactional';
    case Marketing = 'marketing';
}
