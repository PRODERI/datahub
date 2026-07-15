<?php

namespace App\Enums;

enum ProfileMatchStatus: string
{
    case Created = 'created';
    case Matched = 'matched';
    case Conflict = 'conflict';
}
