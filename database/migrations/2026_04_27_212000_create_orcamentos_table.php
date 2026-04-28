<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orcamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('dentista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('itens');
            $table->decimal('valor_total', 10, 2)->default(0);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('valor_final', 10, 2)->default(0);
            $table->integer('parcelamento')->default(1);
            $table->string('status', 20)->default('pendente');
            $table->string('token_aceite', 64)->unique();
            $table->dateTime('aceito_em')->nullable();
            $table->date('validade');
            $table->text('observacoes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'paciente_id', 'status'], 'orcamentos_tenant_paciente_status_idx');
            $table->index(['tenant_id', 'dentista_id'], 'orcamentos_tenant_dentista_idx');
            $table->index('token_aceite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orcamentos');
    }
};
