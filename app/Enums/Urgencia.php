<?php

namespace App\Enums;

enum Urgencia: string
{
    case Baixa = 'baixa';
    case Media = 'media';
    case Alta = 'alta';
    case Emergencial = 'emergencial';

    public function label(): string
    {
        return match ($this) {
            self::Baixa => 'Baixa',
            self::Media => 'Média',
            self::Alta => 'Alta',
            self::Emergencial => 'Emergencial',
        };
    }
}
