<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odontograma_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paciente_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consulta_id')->constrained()->cascadeOnDelete();
            $table->json('odontograma_json');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odontograma_snapshots');
    }
};
