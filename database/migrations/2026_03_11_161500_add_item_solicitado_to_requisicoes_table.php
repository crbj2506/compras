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
        if (! Schema::hasColumn('requisicoes', 'item_solicitado')) {
            Schema::table('requisicoes', function (Blueprint $table) {
                $table->string('item_solicitado')->nullable()->after('categoria');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('requisicoes', 'item_solicitado')) {
            Schema::table('requisicoes', function (Blueprint $table) {
                $table->dropColumn('item_solicitado');
            });
        }
    }
};
