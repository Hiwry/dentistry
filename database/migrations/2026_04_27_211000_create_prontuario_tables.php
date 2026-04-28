<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prontuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->longText('evolucao')->nullable();
            $table->json('dentes')->nullable();
            $table->json('procedimentos_realizados')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'paciente_id', 'created_at'], 'prontuarios_tenant_paciente_created_idx');
            $table->index(['tenant_id', 'consulta_id'], 'prontuarios_tenant_consulta_idx');
        });

        Schema::create('imagens_prontuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prontuario_id')->constrained('prontuarios')->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->string('nome_original');
            $table->string('caminho');
            $table->string('tipo', 30);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'prontuario_id'], 'imagens_prontuario_tenant_prontuario_idx');
            $table->index(['tenant_id', 'paciente_id'], 'imagens_prontuario_tenant_paciente_idx');
        });

        Schema::create('anamneses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->string('token_publico', 64)->unique();
            $table->dateTime('preenchida_em')->nullable();
            $table->text('alergias')->nullable();
            $table->text('medicamentos_uso')->nullable();
            $table->json('doencas_sistemicas')->nullable();
            $table->string('pressao_arterial')->nullable();
            $table->boolean('gravidez')->default(false);
            $table->boolean('fumante')->default(false);
            $table->text('observacoes_medicas')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'paciente_id'], 'anamneses_tenant_paciente_idx');
            $table->index('token_publico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anamneses');
        Schema::dropIfExists('imagens_prontuario');
        Schema::dropIfExists('prontuarios');
    }
};
