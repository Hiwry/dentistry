<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            if (!Schema::hasColumn('consultas', 'convenio')) {
                $table->string('convenio')->nullable()->after('duracao_minutos');
            }
            // Alterando o status para suportar remarcada (SQLite/MySQL friendly)
            $table->string('status')->default('agendada')->change();
        });
    }

    public function down(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->dropColumn('convenio');
        });
    }
};
