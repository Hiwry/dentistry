<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adiciona o campo 'face' na tabela pivô odontograma_condicoes,
     * permitindo registrar em qual face do dente a condição foi detectada.
     */
    public function up(): void
    {
        Schema::table('odontograma_condicoes', function (Blueprint $table) {
            $table->string('face', 20)->nullable()->default(null)->after('condicao_id');
            // Valores aceitos: mesial, distal, oclusal, cervical,
            // vestibular, lingual, palatina, incisal, geral
            // null = compatível com registros antigos (sem face)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('odontograma_condicoes', function (Blueprint $table) {
            $table->dropColumn('face');
        });
    }
};
