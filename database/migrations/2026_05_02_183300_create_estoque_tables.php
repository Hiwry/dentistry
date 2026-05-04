<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old tables if they exist to avoid confusion
        Schema::dropIfExists('movimentacoes_estoque');
        Schema::dropIfExists('materiais_estoque');

        Schema::create('estoque_produtos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('sku')->nullable();
            $table->string('categoria')->nullable();
            $table->string('unidade_medida')->default('un');
            $table->decimal('estoque_minimo', 10, 2)->default(0);
            $table->decimal('estoque_atual', 10, 2)->default(0);
            $table->decimal('preco_custo_medio', 10, 2)->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'ativo']);
        });

        Schema::create('estoque_movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('estoque_produtos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consulta_id')->nullable()->constrained('consultas')->nullOnDelete();
            $table->string('tipo'); // entrada, saida, ajuste
            $table->decimal('quantidade', 10, 2);
            $table->string('motivo')->nullable();
            $table->decimal('custo_unitario', 10, 2)->nullable();
            $table->decimal('saldo_anterior', 10, 2)->nullable();
            $table->decimal('saldo_novo', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estoque_movimentacoes');
        Schema::dropIfExists('estoque_produtos');
    }
};
