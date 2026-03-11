<?php

namespace App\Enums;

enum RequisicaoStatus: string
{
    case NovaSolicitacao = 'nova_solicitacao';
    case EmProcessamento = 'em_processamento';
    case ValidadoCotado = 'validado_cotado';
    case AprovadoSSA = 'aprovado_ssa';
    case CompraRealizada = 'compra_realizada';
    case DisponivelAlmoxarifado = 'disponivel_almoxarifado';
    case Concluido = 'concluido';

    public function label(): string
    {
        return match ($this) {
            self::NovaSolicitacao => 'Nova Solicitação',
            self::EmProcessamento => 'Em Processamento',
            self::ValidadoCotado => 'Aguardando Aprovação SSA',
            self::AprovadoSSA => 'Aprovado SSA',
            self::CompraRealizada => 'Compra Realizada',
            self::DisponivelAlmoxarifado => 'Disponível no Almoxarifado',
            self::Concluido => 'Concluído',
        };
    }
}
