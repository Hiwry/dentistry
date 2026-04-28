<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('gatilho', 40);
            $table->integer('delay_horas')->default(0);
            $table->text('template_mensagem');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'gatilho', 'ativo'], 'automacoes_tenant_gatilho_ativo_idx');
        });

        Schema::create('logs_automacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('automacao_id')->nullable()->constrained('automacoes')->nullOnDelete();
            $table->foreignId('paciente_id')->nullable()->constrained('pacientes')->nullOnDelete();
            $table->string('telefone')->nullable();
            $table->text('mensagem_enviada');
            $table->string('status', 20)->default('enviado');
            $table->dateTime('enviado_em')->nullable();
            $table->text('erro_descricao')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'automacao_id', 'enviado_em'], 'logs_automacao_tenant_auto_enviado_idx');
            $table->index(['tenant_id', 'paciente_id', 'status'], 'logs_automacao_tenant_paciente_status_idx');
        });

        Schema::create('financiamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('orcamento_id')->constrained('orcamentos')->cascadeOnDelete();
            $table->string('contrato_id_parceiro');
            $table->decimal('valor_financiado', 10, 2);
            $table->integer('parcelas');
            $table->decimal('valor_parcela', 10, 2);
            $table->decimal('taxa_juros', 5, 2);
            $table->decimal('comissao_saas', 10, 2)->default(0);
            $table->string('status', 30)->default('simulado');
            $table->string('link_assinatura')->nullable();
            $table->dateTime('aprovado_em')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'orcamento_id', 'status'], 'financiamentos_tenant_orcamento_status_idx');
            $table->index('contrato_id_parceiro');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financiamentos');
        Schema::dropIfExists('logs_automacao');
        Schema::dropIfExists('automacoes');
    }
};
