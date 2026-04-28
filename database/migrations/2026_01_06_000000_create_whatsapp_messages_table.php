<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('paciente_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('tipo', ['enviada', 'recebida']);
            $table->text('conteudo');
            $table->enum('status', ['enviada', 'recebida', 'lida', 'erro'])->default('enviada');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'paciente_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
