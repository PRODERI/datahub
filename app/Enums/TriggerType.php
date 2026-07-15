<?php

namespace App\Enums;

enum TriggerType: string
{
    case Manual = 'manual';
    case Webhook = 'webhook';
    case Sistema = 'sistema';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Webhook => 'Webhook de pago',
            self::Sistema => 'Sistema',
        };
    }
}
