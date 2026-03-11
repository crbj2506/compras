<?php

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
        Schema::create('cotacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisicao_id')->constrained('requisicoes')->cascadeOnDelete();
            $table->string('fornecedor');
            $table->text('link_ou_contato');
            $table->decimal('valor_unitario_cotado', 14, 2);
            $table->decimal('frete', 14, 2)->default(0);
            $table->decimal('valor_total_real', 14, 2)->default(0);
            $table->timestamps();

            $table->index('requisicao_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cotacoes');
    }
};
