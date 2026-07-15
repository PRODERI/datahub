<?php

namespace App\Enums;

enum MatchedBy: string
{
    case Documento = 'documento';
    case Email = 'email';
}
