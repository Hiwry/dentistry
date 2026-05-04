<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Expand atendimento_registros with structured clinical fields
        Schema::table('atendimento_registros', function (Blueprint $table) {
            if (!Schema::hasColumn('atendimento_registros', 'exame_clinico')) {
                $table->text('exame_clinico')->nullable()->after('queixa_principal');
            }
            if (!Schema::hasColumn('atendimento_registros', 'diagnostico')) {
                $table->text('diagnostico')->nullable()->after('exame_clinico');
            }
            if (!Schema::hasColumn('atendimento_registros', 'conduta_realizada')) {
                $table->text('conduta_realizada')->nullable()->after('diagnostico');
            }
            if (!Schema::hasColumn('atendimento_registros', 'procedimentos_executados')) {
                $table->json('procedimentos_executados')->nullable()->after('conduta_realizada');
            }
            if (!Schema::hasColumn('atendimento_registros', 'dente_regiao')) {
                $table->string('dente_regiao')->nullable()->after('procedimentos_executados');
            }
            if (!Schema::hasColumn('atendimento_registros', 'materiais_utilizados')) {
                $table->text('materiais_utilizados')->nullable()->after('dente_regiao');
            }
            if (!Schema::hasColumn('atendimento_registros', 'anestesico')) {
                $table->string('anestesico')->nullable()->after('materiais_utilizados');
            }
            if (!Schema::hasColumn('atendimento_registros', 'intercorrencias')) {
                $table->text('intercorrencias')->nullable()->after('anestesico');
            }
            if (!Schema::hasColumn('atendimento_registros', 'orientacoes_paciente')) {
                $table->text('orientacoes_paciente')->nullable()->after('intercorrencias');
            }
            if (!Schema::hasColumn('atendimento_registros', 'retorno_recomendado')) {
                $table->string('retorno_recomendado')->nullable()->after('orientacoes_paciente');
            }
            if (!Schema::hasColumn('atendimento_registros', 'tipo_atendimento')) {
                $table->string('tipo_atendimento', 30)->nullable()->after('retorno_recomendado');
            }
            if (!Schema::hasColumn('atendimento_registros', 'horario_inicio_real')) {
                $table->dateTime('horario_inicio_real')->nullable()->after('tipo_atendimento');
            }
            if (!Schema::hasColumn('atendimento_registros', 'checklist_finalizacao')) {
                $table->json('checklist_finalizacao')->nullable()->after('horario_inicio_real');
            }
        });

        // Expand anamneses with comprehensive clinical history fields
        Schema::table('anamneses', function (Blueprint $table) {
            if (!Schema::hasColumn('anamneses', 'queixa_principal')) {
                $table->text('queixa_principal')->nullable()->after('preenchida_em');
            }
            if (!Schema::hasColumn('anamneses', 'historia_doenca_atual')) {
                $table->text('historia_doenca_atual')->nullable()->after('queixa_principal');
            }
            if (!Schema::hasColumn('anamneses', 'historico_odontologico')) {
                $table->text('historico_odontologico')->nullable()->after('historia_doenca_atual');
            }
            if (!Schema::hasColumn('anamneses', 'historico_medico')) {
                $table->text('historico_medico')->nullable()->after('historico_odontologico');
            }
            if (!Schema::hasColumn('anamneses', 'cirurgias_anteriores')) {
                $table->text('cirurgias_anteriores')->nullable()->after('historico_medico');
            }
            if (!Schema::hasColumn('anamneses', 'habito_alcool')) {
                $table->boolean('habito_alcool')->default(false)->after('fumante');
            }
            if (!Schema::hasColumn('anamneses', 'habito_bruxismo')) {
                $table->boolean('habito_bruxismo')->default(false)->after('habito_alcool');
            }
            if (!Schema::hasColumn('anamneses', 'habito_higiene_oral')) {
                $table->string('habito_higiene_oral', 30)->nullable()->after('habito_bruxismo');
            }
            if (!Schema::hasColumn('anamneses', 'dor_localizacao')) {
                $table->string('dor_localizacao')->nullable()->after('habito_higiene_oral');
            }
            if (!Schema::hasColumn('anamneses', 'dor_intensidade')) {
                $table->string('dor_intensidade', 20)->nullable()->after('dor_localizacao');
            }
            if (!Schema::hasColumn('anamneses', 'dor_duracao')) {
                $table->string('dor_duracao')->nullable()->after('dor_intensidade');
            }
            if (!Schema::hasColumn('anamneses', 'dor_gatilhos')) {
                $table->string('dor_gatilhos')->nullable()->after('dor_duracao');
            }
            if (!Schema::hasColumn('anamneses', 'ansiedade_fobia')) {
                $table->boolean('ansiedade_fobia')->default(false)->after('dor_gatilhos');
            }
            if (!Schema::hasColumn('anamneses', 'risco_sangramento')) {
                $table->boolean('risco_sangramento')->default(false)->after('ansiedade_fobia');
            }
            if (!Schema::hasColumn('anamneses', 'risco_infeccioso')) {
                $table->boolean('risco_infeccioso')->default(false)->after('risco_sangramento');
            }
            if (!Schema::hasColumn('anamneses', 'profilaxia_antibiotica')) {
                $table->boolean('profilaxia_antibiotica')->default(false)->after('risco_infeccioso');
            }
            if (!Schema::hasColumn('anamneses', 'termo_veracidade')) {
                $table->boolean('termo_veracidade')->default(false)->after('profilaxia_antibiotica');
            }
            if (!Schema::hasColumn('anamneses', 'preenchido_por_id')) {
                $table->foreignId('preenchido_por_id')->nullable()->after('termo_veracidade')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('atendimento_registros', function (Blueprint $table) {
            $columns = [
                'exame_clinico', 'diagnostico', 'conduta_realizada',
                'procedimentos_executados', 'dente_regiao', 'materiais_utilizados',
                'anestesico', 'intercorrencias', 'orientacoes_paciente',
                'retorno_recomendado', 'tipo_atendimento', 'horario_inicio_real',
                'checklist_finalizacao',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('atendimento_registros', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('anamneses', function (Blueprint $table) {
            if (Schema::hasColumn('anamneses', 'preenchido_por_id')) {
                $table->dropConstrainedForeignId('preenchido_por_id');
            }

            $columns = [
                'queixa_principal', 'historia_doenca_atual', 'historico_odontologico',
                'historico_medico', 'cirurgias_anteriores', 'habito_alcool',
                'habito_bruxismo', 'habito_higiene_oral', 'dor_localizacao',
                'dor_intensidade', 'dor_duracao', 'dor_gatilhos', 'ansiedade_fobia',
                'risco_sangramento', 'risco_infeccioso', 'profilaxia_antibiotica',
                'termo_veracidade',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('anamneses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
