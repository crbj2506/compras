<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requisicoes', function (Blueprint $table) {
            $table->timestamp('entregue_at')->nullable()->after('recebido_at');
            $table->timestamp('retirado_at')->nullable()->after('entregue_at');

            $table->index('entregue_at');
            $table->index('retirado_at');
        });
    }

    public function down(): void
    {
        Schema::table('requisicoes', function (Blueprint $table) {
            $table->dropIndex(['entregue_at']);
            $table->dropIndex(['retirado_at']);
            $table->dropColumn(['entregue_at', 'retirado_at']);
        });
    }
};
