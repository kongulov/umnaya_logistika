<?php

namespace App\Contracts;

use App\Dto\GatewaySendResultDto;
use App\Models\Notification;

interface NotificationGatewayInterface
{
    public function send(Notification $notification): GatewaySendResultDto;
}
