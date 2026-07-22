<?php

namespace App\Enums;

enum EmailCampaignLogStatus: string
{
    case Enviado = 'enviado';
    case Fallido = 'fallido';

    public function label(): string
    {
        return match ($this) {
            self::Enviado => 'Enviado',
            self::Fallido => 'Fallido',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Enviado => 'success',
            self::Fallido => 'danger',
        };
    }
}
