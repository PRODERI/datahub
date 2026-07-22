<?php

namespace App\Enums;

enum EmailFrequency: string
{
    case Diario = 'diario';
    case Semanal = 'semanal';
    case Mensual = 'mensual';

    public function label(): string
    {
        return match ($this) {
            self::Diario => 'Diario',
            self::Semanal => 'Semanal',
            self::Mensual => 'Mensual',
        };
    }
}
