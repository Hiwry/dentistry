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
        // Tabela de Clínicas (Tenants)
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->string('cnpj')->nullable();
            $table->string('telefone')->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('cor_primaria')->default('#10b981'); // Verde jade
            $table->string('cor_secundaria')->default('#ffffff');
            $table->boolean('ativo')->default(true);
            $table->date('data_expiracao')->nullable();
            $table->timestamps();
        });

        // Adiciona tenant_id à tabela users
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->onDelete('cascade');
            $table->enum('role', ['admin', 'recepcionista', 'dentista'])->default('admin')->after('email');
        });

        // Tabela de Pacientes
        Schema::create('pacientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('nome');
            $table->string('celular', 20);
            $table->string('cpf', 14)->nullable();
            $table->string('email')->nullable();
            $table->date('data_nascimento')->nullable();
            $table->string('foto_perfil')->nullable();
            $table->enum('preferencia_lembrete', ['whatsapp', 'sms', 'email'])->default('whatsapp');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'celular']);
        });

        // Tabela de Consultas
        Schema::create('consultas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('paciente_id')->constrained()->onDelete('cascade');
            $table->foreignId('profissional_id')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('data_hora');
            $table->integer('duracao_minutos')->default(30);
            $table->enum('status', ['agendada', 'confirmada', 'realizada', 'cancelada'])->default('agendada');
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        // Tabela de Transações Financeiras
        Schema::create('transacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('paciente_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('tipo', ['entrada', 'saida']);
            $table->decimal('valor', 10, 2);
            $table->enum('forma_pagamento', ['dinheiro', 'credito', 'debito', 'pix', 'boleto', 'cheque'])->nullable();
            $table->string('descricao')->nullable();
            $table->date('data_vencimento')->nullable();
            $table->date('data_pagamento')->nullable();
            $table->enum('status', ['pendente', 'pago', 'atrasado'])->default('pendente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transacoes');
        Schema::dropIfExists('consultas');
        Schema::dropIfExists('pacientes');
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn(['tenant_id', 'role']);
        });
        
        Schema::dropIfExists('tenants');
    }
};
