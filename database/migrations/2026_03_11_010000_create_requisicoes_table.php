<?php

use App\Enums\RequisicaoStatus;
use App\Enums\Urgencia;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('requisicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('equipe');
            $table->string('item_solicitado');
            $table->boolean('tem_tarefa')->default(false);
            $table->string('descricao_tarefa')->nullable();

            $table->string('marca')->nullable();
            $table->string('modelo')->nullable();
            $table->text('especificacao');
            $table->decimal('quantidade', 12, 3);
            $table->enum('unidade', ['Un', 'Kg', 'M']);
            $table->text('link_referencia')->nullable();
            $table->decimal('valor_estimado', 14, 2)->nullable();

            $table->enum('urgencia', array_map(static fn (Urgencia $urgencia) => $urgencia->value, Urgencia::cases()));
            $table->enum('status', array_map(static fn (RequisicaoStatus $status) => $status->value, RequisicaoStatus::cases()))
                ->default(RequisicaoStatus::NovaSolicitacao->value);

            $table->boolean('assistente_de_acordo')->default(false);
            $table->timestamp('assistente_validado_at')->nullable();
            $table->timestamp('ssa_aprovado_at')->nullable();
            $table->decimal('quantidade_recebida', 12, 3)->nullable();
            $table->timestamp('recebido_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'urgencia']);
            $table->index('equipe');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requisicoes');
    }
};
