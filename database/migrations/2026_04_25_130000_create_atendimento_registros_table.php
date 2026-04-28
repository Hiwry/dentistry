<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atendimento_registros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consulta_id')->unique()->constrained('consultas')->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->foreignId('profissional_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('queixa_principal')->nullable();
            $table->string('dor')->nullable();
            $table->string('urgencia')->nullable();
            $table->string('risco')->nullable();
            $table->json('plano_dia')->nullable();
            $table->json('odontograma')->nullable();
            $table->text('notas_clinicas')->nullable();
            $table->string('status')->default('rascunho');
            $table->timestamp('finalizado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atendimento_registros');
    }
};
