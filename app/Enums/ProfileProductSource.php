<?php

namespace App\Enums;

enum ProfileProductSource: string
{
    case Manual = 'manual';
    case Webhook = 'webhook';
}
