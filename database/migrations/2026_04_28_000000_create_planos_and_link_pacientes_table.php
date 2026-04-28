<?php

use App\Models\Plano;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('nome');
            $table->text('descricao')->nullable();
            $table->decimal('valor', 10, 2)->default(0);
            $table->string('recorrencia')->default('mensal');
            $table->json('itens_inclusos')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'ativo']);
        });

        Schema::table('pacientes', function (Blueprint $table) {
            if (!Schema::hasColumn('pacientes', 'modalidade_atendimento')) {
                $table->string('modalidade_atendimento')->default('avulso')->after('preferencia_lembrete');
            }

            if (!Schema::hasColumn('pacientes', 'plano_id')) {
                $table->foreignId('plano_id')
                    ->nullable()
                    ->after('modalidade_atendimento')
                    ->constrained('planos')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('pacientes', 'plano_inicio')) {
                $table->date('plano_inicio')->nullable()->after('plano_id');
            }

            if (!Schema::hasColumn('pacientes', 'plano_fim')) {
                $table->date('plano_fim')->nullable()->after('plano_inicio');
            }
        });

        $now = now();
        $defaultPlans = Plano::defaultPlans();

        DB::table('tenants')
            ->select('id')
            ->orderBy('id')
            ->get()
            ->each(function ($tenant) use ($defaultPlans, $now) {
                foreach ($defaultPlans as $plan) {
                    DB::table('planos')->insert([
                        'tenant_id' => $tenant->id,
                        'nome' => $plan['nome'],
                        'descricao' => $plan['descricao'],
                        'valor' => $plan['valor'],
                        'recorrencia' => $plan['recorrencia'],
                        'itens_inclusos' => json_encode($plan['itens_inclusos']),
                        'ativo' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            if (Schema::hasColumn('pacientes', 'plano_id')) {
                $table->dropConstrainedForeignId('plano_id');
            }

            foreach (['modalidade_atendimento', 'plano_inicio', 'plano_fim'] as $column) {
                if (Schema::hasColumn('pacientes', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('planos');
    }
};
