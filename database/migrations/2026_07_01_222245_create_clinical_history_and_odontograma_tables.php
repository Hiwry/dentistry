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
        // 1. Tabela: configuracoes_doencas
        Schema::create('configuracoes_doencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->text('cuidados_odontologicos')->nullable();
            $table->text('contraindicacoes')->nullable();
            $table->string('alerta_clinico_grau', 20)->default('baixo'); // baixo, medio, alto, critico
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'nome']);
        });

        // 2. Tabela: paciente_doencas
        Schema::create('paciente_doencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('doenca_id')->constrained('configuracoes_doencas')->restrictOnDelete();
            $table->text('observacao')->nullable();
            $table->timestamps();
        });

        // 3. Tabela: configuracoes_medicamentos
        Schema::create('configuracoes_medicamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('principio_ativo')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'nome']);
        });

        // 4. Tabela: configuracoes_doencas_medicamentos (tabela pivô para sugestão de medicamentos)
        Schema::create('configuracoes_doencas_medicamentos', function (Blueprint $table) {
            $table->foreignId('doenca_id')->constrained('configuracoes_doencas')->cascadeOnDelete();
            $table->foreignId('medicamento_id')->constrained('configuracoes_medicamentos')->cascadeOnDelete();
            $table->primary(['doenca_id', 'medicamento_id'], 'doencas_medicamentos_primary');
        });

        // 5. Tabela: medicamentos_paciente (farmácia do paciente)
        Schema::create('medicamentos_paciente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('medicamento_id')->nullable()->constrained('configuracoes_medicamentos')->nullOnDelete();
            $table->string('nome_medicamento'); // Permite digitação manual rápida
            $table->string('dosagem');
            $table->string('frequencia');
            $table->string('indicacao')->nullable();
            $table->foreignId('doenca_relacionada_id')->nullable()->constrained('configuracoes_doencas')->nullOnDelete();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        // 6. Tabela: configuracoes_condicoes (condições visuais do odontograma)
        Schema::create('configuracoes_condicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome'); // Ex: Cárie Mesial, Ausente
            $table->string('codigo'); // Ex: carie_mesial, ausente
            $table->string('cor_legenda', 7); // Hexadecimal, ex: #FF0000
            $table->string('icone_legenda')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'codigo']);
        });

        // 7. Tabela: odontograma
        Schema::create('odontograma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->integer('dente_numero');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'paciente_id', 'dente_numero']);
        });

        // 8. Tabela: odontograma_condicoes
        Schema::create('odontograma_condicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('odontograma_id')->constrained('odontograma')->cascadeOnDelete();
            $table->foreignId('condicao_id')->constrained('configuracoes_condicoes')->restrictOnDelete();
            $table->timestamps();
        });

        // 9. Tabela: configuracoes_exames
        Schema::create('configuracoes_exames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome'); // Radiografia, Tomografia, etc.
            $table->text('descricao')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'nome']);
        });

        // 10. Tabela: exames
        Schema::create('exames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('exame_tipo_id')->constrained('configuracoes_exames')->restrictOnDelete();
            $table->integer('dente_numero')->nullable();
            $table->date('data_solicitacao');
            $table->date('data_realizacao')->nullable();
            $table->text('resultado')->nullable();
            $table->string('status', 30)->default('solicitado'); // solicitado, realizado, cancelado
            $table->timestamps();
            $table->softDeletes();
        });

        // 11. Tabela: exames_anexos
        Schema::create('exames_anexos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exame_id')->constrained('exames')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->timestamps();
        });

        // 12. Adicionar novos campos de perfil do paciente na tabela pacientes
        Schema::table('pacientes', function (Blueprint $table) {
            $table->string('tipo_prontuario', 30)->default('adulto')->after('preferencia_lembrete'); // infantil, adulto, idoso, ortodontico
            $table->string('responsavel_nome')->nullable()->after('observacoes');
            $table->string('responsavel_cpf', 14)->nullable()->after('responsavel_nome');
            $table->string('responsavel_telefone', 20)->nullable()->after('responsavel_cpf');
            $table->string('termo_responsavel_path')->nullable()->after('responsavel_telefone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remover campos extras da tabela pacientes
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropColumn([
                'tipo_prontuario',
                'responsavel_nome',
                'responsavel_cpf',
                'responsavel_telefone',
                'termo_responsavel_path',
            ]);
        });

        Schema::dropIfExists('exames_anexos');
        Schema::dropIfExists('exames');
        Schema::dropIfExists('configuracoes_exames');
        Schema::dropIfExists('odontograma_condicoes');
        Schema::dropIfExists('odontograma');
        Schema::dropIfExists('configuracoes_condicoes');
        Schema::dropIfExists('medicamentos_paciente');
        Schema::dropIfExists('configuracoes_doencas_medicamentos');
        Schema::dropIfExists('configuracoes_medicamentos');
        Schema::dropIfExists('paciente_doencas');
        Schema::dropIfExists('configuracoes_doencas');
    }
};
