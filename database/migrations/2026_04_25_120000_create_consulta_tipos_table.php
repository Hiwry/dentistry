<?php

use App\Models\ConsultaTipo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consulta_tipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('nome');
            $table->string('chave');
            $table->string('categoria')->default('consulta');
            $table->integer('duracao_padrao_minutos')->default(30);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'chave']);
        });

        Schema::table('consultas', function (Blueprint $table) {
            if (!Schema::hasColumn('consultas', 'tipo_consulta_id')) {
                $table->foreignId('tipo_consulta_id')
                    ->nullable()
                    ->after('profissional_id')
                    ->constrained('consulta_tipos')
                    ->nullOnDelete();
            }
        });

        $now = now();
        $defaultTypes = ConsultaTipo::defaultTypes();

        DB::table('tenants')
            ->select('id')
            ->orderBy('id')
            ->get()
            ->each(function ($tenant) use ($defaultTypes, $now) {
                foreach ($defaultTypes as $type) {
                    DB::table('consulta_tipos')->insert([
                        'tenant_id' => $tenant->id,
                        'nome' => $type['nome'],
                        'chave' => $type['chave'],
                        'categoria' => $type['categoria'],
                        'duracao_padrao_minutos' => $type['duracao_padrao_minutos'],
                        'ativo' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            if (Schema::hasColumn('consultas', 'tipo_consulta_id')) {
                $table->dropConstrainedForeignId('tipo_consulta_id');
            }
        });

        Schema::dropIfExists('consulta_tipos');
    }
};
