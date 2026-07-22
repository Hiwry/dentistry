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
        Schema::table('anamneses', function (Blueprint $table) {
            // Infantil (0 a 12 anos)
            $table->boolean('habito_chupeta')->default(false)->after('observacoes_medicas');
            $table->boolean('habito_mamadeira')->default(false)->after('habito_chupeta');
            $table->boolean('habito_succao_digital')->default(false)->after('habito_mamadeira');
            $table->text('historico_pediatrico')->nullable()->after('habito_succao_digital');
            $table->string('tipo_denticao', 50)->nullable()->after('historico_pediatrico');
            $table->text('prevencao')->nullable()->after('tipo_denticao');

            // Idoso
            $table->string('uso_protese', 100)->nullable()->after('prevencao');
            $table->boolean('xerostomia')->default(false)->after('uso_protese');
            $table->boolean('mobilidade_dentaria')->default(false)->after('xerostomia');
            $table->string('grau_mobilidade', 50)->nullable()->after('mobilidade_dentaria');
            $table->text('doencas_cronicas')->nullable()->after('grau_mobilidade');
            $table->string('risco_periodontal', 50)->nullable()->after('doencas_cronicas');

            // Ortodôntico/Aparelho
            $table->string('tipo_aparelho', 100)->nullable()->after('risco_periodontal');
            $table->date('data_instalacao_aparelho')->nullable()->after('tipo_aparelho');
            $table->text('manutencoes_aparelho')->nullable()->after('data_instalacao_aparelho');
            $table->text('elasticos_aparelho')->nullable()->after('manutencoes_aparelho');
            $table->text('quebras_aparelho')->nullable()->after('elasticos_aparelho');
            $table->text('evolucao_ortodontica')->nullable()->after('quebras_aparelho');
            $table->date('previsao_termino_aparelho')->nullable()->after('evolucao_ortodontica');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anamneses', function (Blueprint $table) {
            $table->dropColumn([
                'habito_chupeta',
                'habito_mamadeira',
                'habito_succao_digital',
                'historico_pediatrico',
                'tipo_denticao',
                'prevencao',
                'uso_protese',
                'xerostomia',
                'mobilidade_dentaria',
                'grau_mobilidade',
                'doencas_cronicas',
                'risco_periodontal',
                'tipo_aparelho',
                'data_instalacao_aparelho',
                'manutencoes_aparelho',
                'elasticos_aparelho',
                'quebras_aparelho',
                'evolucao_ortodontica',
                'previsao_termino_aparelho'
            ]);
        });
    }
};
