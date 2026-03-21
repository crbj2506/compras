<?php

namespace App\Enums;

enum RequisicaoStatus: string
{
    case NovaSolicitacao = 'nova_solicitacao';
    case EmProcessamento = 'em_processamento';
    case DevolvidaAjuste = 'devolvida_ajuste';
    case ValidadoCotado = 'validado_cotado';
    case AprovadoSSA = 'aprovado_ssa';
    case Reprovada = 'reprovada';
    case CompraRealizada = 'compra_realizada';
    case DisponivelAlmoxarifado = 'disponivel_almoxarifado';
    case EntreguePendenteConfirmacao = 'entregue_pendente_confirmacao';
    case Concluido = 'concluido';

    public function label(): string
    {
        return match ($this) {
            self::NovaSolicitacao => 'Nova Solicitação',
            self::EmProcessamento => 'Em Processamento',
            self::DevolvidaAjuste => 'Devolvida para Ajustes',
            self::ValidadoCotado => 'Aguardando Aprovação SSA',
            self::AprovadoSSA => 'Aprovado SSA',
            self::Reprovada => 'Reprovada',
            self::CompraRealizada => 'Compra Realizada',
            self::DisponivelAlmoxarifado => 'Disponível no Almoxarifado',
            self::EntreguePendenteConfirmacao => 'Entregue, aguardando confirmação do solicitante',
            self::Concluido => 'Concluído',
        };
    }
}
