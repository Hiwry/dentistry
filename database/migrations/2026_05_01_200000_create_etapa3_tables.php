<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Audit Logs (LGPD compliance)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('acao'); // acesso, criacao, edicao, exclusao, finalizacao, impressao, exportacao
            $table->string('entidade'); // atendimento_registro, anamnese, documento_clinico, etc.
            $table->unsignedBigInteger('entidade_id')->nullable();
            $table->foreignId('paciente_id')->nullable()->constrained('pacientes')->nullOnDelete();
            $table->string('campo')->nullable(); // campo alterado (para edições)
            $table->text('valor_anterior')->nullable();
            $table->text('valor_novo')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->text('detalhes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'entidade', 'entidade_id']);
            $table->index(['tenant_id', 'paciente_id']);
            $table->index(['tenant_id', 'user_id', 'created_at']);
        });

        // 2. Templates Clínicos
        Schema::create('templates_clinicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo'); // evolucao, anamnese, prescricao, atestado, orientacao, plano, encaminhamento, consentimento
            $table->string('especialidade')->nullable();
            $table->string('titulo');
            $table->text('conteudo');
            $table->boolean('ativo')->default(true);
            $table->integer('uso_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'tipo', 'ativo']);
        });

        // 3. Periodontograma
        Schema::create('periodontogramas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consulta_id')->constrained('consultas')->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('dados'); // JSON com dados por dente/face
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. Pedidos de Laboratório
        Schema::create('pedidos_laboratorio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo_trabalho'); // coroa, protese_parcial, protese_total, faceta, onlay, inlay, provisorio, moldeira, placa_oclusal
            $table->string('dente_regiao')->nullable();
            $table->string('cor')->nullable();
            $table->string('material')->nullable();
            $table->string('laboratorio')->nullable();
            $table->json('arquivos')->nullable(); // paths dos arquivos enviados
            $table->date('data_envio')->nullable();
            $table->date('data_prevista')->nullable();
            $table->date('data_entrega')->nullable();
            $table->string('status')->default('pendente'); // pendente, enviado, em_producao, pronto, entregue, ajuste
            $table->decimal('custo', 10, 2)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
        });

        // 5. Estoque de Materiais
        Schema::create('materiais_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('categoria')->nullable(); // consumivel, medicamento, instrumental, biomaterial, implante, protese
            $table->string('marca')->nullable();
            $table->string('lote')->nullable();
            $table->date('validade')->nullable();
            $table->integer('quantidade')->default(0);
            $table->integer('estoque_minimo')->default(0);
            $table->decimal('custo_unitario', 10, 2)->nullable();
            $table->string('unidade')->default('un'); // un, ml, g, cx, pct, kit
            $table->boolean('rastreavel')->default(false); // implantes, biomateriais
            $table->string('anvisa')->nullable(); // registro ANVISA
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'categoria', 'ativo']);
        });

        // 6. Movimentações de Estoque
        Schema::create('movimentacoes_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materiais_estoque')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->foreignId('paciente_id')->nullable()->constrained('pacientes')->nullOnDelete();
            $table->string('tipo'); // entrada, saida, ajuste, perda
            $table->integer('quantidade');
            $table->text('motivo')->nullable();
            $table->timestamps();
        });

        // 7. Expand atendimento_registros for specialty fields
        Schema::table('atendimento_registros', function (Blueprint $table) {
            if (!Schema::hasColumn('atendimento_registros', 'campos_especialidade')) {
                $table->json('campos_especialidade')->nullable()->after('checklist_finalizacao');
            }
            if (!Schema::hasColumn('atendimento_registros', 'rascunho_privado')) {
                $table->text('rascunho_privado')->nullable()->after('campos_especialidade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('atendimento_registros', function (Blueprint $table) {
            $columns = ['campos_especialidade', 'rascunho_privado'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('atendimento_registros', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('movimentacoes_estoque');
        Schema::dropIfExists('materiais_estoque');
        Schema::dropIfExists('pedidos_laboratorio');
        Schema::dropIfExists('periodontogramas');
        Schema::dropIfExists('templates_clinicos');
        Schema::dropIfExists('audit_logs');
    }
};
