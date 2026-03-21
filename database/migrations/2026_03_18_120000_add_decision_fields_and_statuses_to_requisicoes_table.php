<?php

use App\Enums\RequisicaoStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('requisicoes', function (Blueprint $table): void {
            if (! Schema::hasColumn('requisicoes', 'devolucao_motivo')) {
                $table->text('devolucao_motivo')->nullable()->after('ssa_aprovado_at');
            }

            if (! Schema::hasColumn('requisicoes', 'devolvido_por_role')) {
                $table->string('devolvido_por_role', 30)->nullable()->after('devolucao_motivo');
            }

            if (! Schema::hasColumn('requisicoes', 'devolvido_at')) {
                $table->timestamp('devolvido_at')->nullable()->after('devolvido_por_role');
            }

            if (! Schema::hasColumn('requisicoes', 'reprovacao_motivo')) {
                $table->text('reprovacao_motivo')->nullable()->after('devolvido_at');
            }

            if (! Schema::hasColumn('requisicoes', 'reprovado_por_role')) {
                $table->string('reprovado_por_role', 30)->nullable()->after('reprovacao_motivo');
            }

            if (! Schema::hasColumn('requisicoes', 'reprovado_at')) {
                $table->timestamp('reprovado_at')->nullable()->after('reprovado_por_role');
            }
        });

        $novosStatus = implode("','", array_map(
            static fn (RequisicaoStatus $status): string => $status->value,
            RequisicaoStatus::cases(),
        ));

        DB::statement(
            "ALTER TABLE requisicoes MODIFY status ENUM('{$novosStatus}') NOT NULL DEFAULT '".RequisicaoStatus::NovaSolicitacao->value."'"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $statusAntigos = implode("','", [
            RequisicaoStatus::NovaSolicitacao->value,
            RequisicaoStatus::EmProcessamento->value,
            RequisicaoStatus::ValidadoCotado->value,
            RequisicaoStatus::AprovadoSSA->value,
            RequisicaoStatus::CompraRealizada->value,
            RequisicaoStatus::DisponivelAlmoxarifado->value,
            RequisicaoStatus::Concluido->value,
        ]);

        DB::statement(
            "ALTER TABLE requisicoes MODIFY status ENUM('{$statusAntigos}') NOT NULL DEFAULT '".RequisicaoStatus::NovaSolicitacao->value."'"
        );

        Schema::table('requisicoes', function (Blueprint $table): void {
            if (Schema::hasColumn('requisicoes', 'reprovado_at')) {
                $table->dropColumn('reprovado_at');
            }

            if (Schema::hasColumn('requisicoes', 'reprovado_por_role')) {
                $table->dropColumn('reprovado_por_role');
            }

            if (Schema::hasColumn('requisicoes', 'reprovacao_motivo')) {
                $table->dropColumn('reprovacao_motivo');
            }

            if (Schema::hasColumn('requisicoes', 'devolvido_at')) {
                $table->dropColumn('devolvido_at');
            }

            if (Schema::hasColumn('requisicoes', 'devolvido_por_role')) {
                $table->dropColumn('devolvido_por_role');
            }

            if (Schema::hasColumn('requisicoes', 'devolucao_motivo')) {
                $table->dropColumn('devolucao_motivo');
            }
        });
    }
};
