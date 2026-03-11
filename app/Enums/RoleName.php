<?php

namespace App\Enums;

enum RoleName: string
{
    case Solicitante = 'solicitante';
    case Assistente = 'assistente';
    case Orcamentista = 'orcamentista';
    case Comprador = 'comprador';
    case SSA = 'ssa';
    case Almoxarifado = 'almoxarifado';

    public static function values(): array
    {
        return array_map(static fn (self $role) => $role->value, self::cases());
    }
}
