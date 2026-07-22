<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add evolution tracking fields to procedimentos_realizados
        Schema::table('procedimentos_realizados', function (Blueprint $table) {
            if (!Schema::hasColumn('procedimentos_realizados', 'notas_evolucao')) {
                $table->text('notas_evolucao')->nullable()->after('status_financeiro');
            }
            if (!Schema::hasColumn('procedimentos_realizados', 'anexos_ids')) {
                $table->json('anexos_ids')->nullable()->after('notas_evolucao');
            }
        });

        // Add session tracking fields to plano_tratamento_itens
        Schema::table('plano_tratamento_itens', function (Blueprint $table) {
            if (!Schema::hasColumn('plano_tratamento_itens', 'sessoes_realizadas')) {
                $table->integer('sessoes_realizadas')->default(0)->after('sessoes');
            }
            if (!Schema::hasColumn('plano_tratamento_itens', 'concluido_em')) {
                $table->dateTime('concluido_em')->nullable()->after('aprovado_em');
            }
        });
    }

    public function down(): void
    {
        Schema::table('procedimentos_realizados', function (Blueprint $table) {
            foreach (['notas_evolucao', 'anexos_ids'] as $col) {
                if (Schema::hasColumn('procedimentos_realizados', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('plano_tratamento_itens', function (Blueprint $table) {
            foreach (['sessoes_realizadas', 'concluido_em'] as $col) {
                if (Schema::hasColumn('plano_tratamento_itens', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
