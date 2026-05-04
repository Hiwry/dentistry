<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plano_tratamento_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('diagnostico')->nullable();
            $table->string('procedimento');
            $table->string('dente_regiao')->nullable();
            $table->string('prioridade', 20)->default('media');
            $table->integer('sessoes')->default(1);
            $table->decimal('valor_estimado', 10, 2)->default(0);
            $table->string('status', 20)->default('planejado');
            $table->text('alternativas')->nullable();
            $table->text('riscos_beneficios')->nullable();
            $table->text('observacoes')->nullable();
            $table->dateTime('aprovado_em')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'paciente_id', 'status']);
        });

        Schema::create('procedimentos_realizados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->foreignId('plano_item_id')->nullable()->constrained('plano_tratamento_itens')->nullOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('auxiliar_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('orcamento_id')->nullable()->constrained('orcamentos')->nullOnDelete();
            $table->string('procedimento');
            $table->string('dente_regiao')->nullable();
            $table->string('codigo_tuss')->nullable();
            $table->integer('quantidade')->default(1);
            $table->text('materiais')->nullable();
            $table->decimal('valor', 10, 2)->default(0);
            $table->string('status_financeiro', 20)->default('pendente');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'paciente_id']);
            $table->index(['tenant_id', 'consulta_id']);
        });

        Schema::create('documentos_clinicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 30);
            $table->string('titulo');
            $table->longText('conteudo')->nullable();
            $table->string('status', 20)->default('rascunho');
            $table->text('assinatura_paciente')->nullable();
            $table->text('assinatura_profissional')->nullable();
            $table->dateTime('assinado_em')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'paciente_id', 'tipo']);
            $table->index(['tenant_id', 'consulta_id']);
        });

        Schema::create('anexos_clinicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->foreignId('procedimento_id')->nullable()->constrained('procedimentos_realizados')->nullOnDelete();
            $table->string('dente')->nullable();
            $table->string('categoria', 30)->default('foto_intraoral');
            $table->string('caminho');
            $table->string('nome_original');
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'paciente_id']);
            $table->index(['tenant_id', 'consulta_id']);
        });

        // Expand orcamentos
        Schema::table('orcamentos', function (Blueprint $table) {
            if (!Schema::hasColumn('orcamentos', 'consulta_id')) {
                $table->foreignId('consulta_id')->nullable()->after('dentista_id')->constrained('consultas')->nullOnDelete();
            }
            if (!Schema::hasColumn('orcamentos', 'plano_itens_ids')) {
                $table->json('plano_itens_ids')->nullable()->after('itens');
            }
            if (!Schema::hasColumn('orcamentos', 'forma_pagamento')) {
                $table->string('forma_pagamento', 30)->nullable()->after('parcelamento');
            }
            if (!Schema::hasColumn('orcamentos', 'motivo_recusa')) {
                $table->text('motivo_recusa')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anexos_clinicos');
        Schema::dropIfExists('documentos_clinicos');
        Schema::dropIfExists('procedimentos_realizados');
        Schema::dropIfExists('plano_tratamento_itens');

        Schema::table('orcamentos', function (Blueprint $table) {
            foreach (['consulta_id', 'plano_itens_ids', 'forma_pagamento', 'motivo_recusa'] as $col) {
                if (Schema::hasColumn('orcamentos', $col)) {
                    if ($col === 'consulta_id') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
