<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            if (!Schema::hasColumn('consultas', 'dentista_id')) {
                $table->foreignId('dentista_id')
                    ->nullable()
                    ->after('profissional_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('consultas', 'cadeira')) {
                $table->string('cadeira')->nullable()->after('duracao_minutos');
            }

            if (!Schema::hasColumn('consultas', 'origem')) {
                $table->string('origem', 20)->default('sistema')->after('observacoes');
            }

            if (!Schema::hasColumn('consultas', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->index(['tenant_id', 'dentista_id', 'data_hora'], 'consultas_tenant_dentista_data_idx');
            $table->index(['tenant_id', 'cadeira', 'data_hora'], 'consultas_tenant_cadeira_data_idx');
        });

        DB::table('consultas')
            ->whereNull('dentista_id')
            ->whereNotNull('profissional_id')
            ->update(['dentista_id' => DB::raw('profissional_id')]);

        $this->relaxStringColumnsForRoadmap();

        $this->addSoftDeletes('users');
        $this->addSoftDeletes('tenants');
        $this->addSoftDeletes('pacientes');
        $this->addSoftDeletes('consulta_tipos');
        $this->addSoftDeletes('atendimento_registros');
        $this->addSoftDeletes('whatsapp_messages');

        Schema::table('transacoes', function (Blueprint $table) {
            if (!Schema::hasColumn('transacoes', 'consulta_id')) {
                $table->foreignId('consulta_id')
                    ->nullable()
                    ->after('paciente_id')
                    ->constrained('consultas')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('transacoes', 'categoria')) {
                $table->string('categoria')->default('consulta')->after('tipo');
            }

            if (!Schema::hasColumn('transacoes', 'vencimento')) {
                $table->date('vencimento')->nullable()->after('valor');
            }

            if (!Schema::hasColumn('transacoes', 'pago_em')) {
                $table->date('pago_em')->nullable()->after('vencimento');
            }

            if (!Schema::hasColumn('transacoes', 'comprovante')) {
                $table->string('comprovante')->nullable()->after('forma_pagamento');
            }

            if (!Schema::hasColumn('transacoes', 'deleted_at')) {
                $table->softDeletes();
            }

            $table->index(['tenant_id', 'tipo', 'status', 'vencimento'], 'transacoes_tenant_tipo_status_venc_idx');
            $table->index(['tenant_id', 'paciente_id', 'status', 'vencimento'], 'transacoes_tenant_paciente_status_venc_idx');
        });

        DB::table('transacoes')
            ->whereNull('vencimento')
            ->whereNotNull('data_vencimento')
            ->update(['vencimento' => DB::raw('data_vencimento')]);

        DB::table('transacoes')
            ->whereNull('pago_em')
            ->whereNotNull('data_pagamento')
            ->update(['pago_em' => DB::raw('data_pagamento')]);

        DB::table('transacoes')->where('tipo', 'entrada')->update(['tipo' => 'receita']);
        DB::table('transacoes')->where('tipo', 'saida')->update(['tipo' => 'despesa']);
        DB::table('transacoes')->where('forma_pagamento', 'credito')->update(['forma_pagamento' => 'cartao_credito']);
        DB::table('transacoes')->where('forma_pagamento', 'debito')->update(['forma_pagamento' => 'cartao_debito']);
        DB::table('transacoes')->where('status', 'atrasado')->update(['status' => 'pendente']);
    }

    public function down(): void
    {
        Schema::table('transacoes', function (Blueprint $table) {
            $table->dropIndex('transacoes_tenant_tipo_status_venc_idx');
            $table->dropIndex('transacoes_tenant_paciente_status_venc_idx');

            if (Schema::hasColumn('transacoes', 'consulta_id')) {
                $table->dropConstrainedForeignId('consulta_id');
            }

            foreach (['categoria', 'vencimento', 'pago_em', 'comprovante'] as $column) {
                if (Schema::hasColumn('transacoes', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('transacoes', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        foreach (['whatsapp_messages', 'atendimento_registros', 'consulta_tipos', 'pacientes', 'tenants', 'users'] as $tableName) {
            $this->dropSoftDeletes($tableName);
        }

        Schema::table('consultas', function (Blueprint $table) {
            $table->dropIndex('consultas_tenant_dentista_data_idx');
            $table->dropIndex('consultas_tenant_cadeira_data_idx');

            if (Schema::hasColumn('consultas', 'dentista_id')) {
                $table->dropConstrainedForeignId('dentista_id');
            }

            foreach (['cadeira', 'origem'] as $column) {
                if (Schema::hasColumn('consultas', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('consultas', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }

    private function addSoftDeletes(string $tableName): void
    {
        if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'deleted_at')) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    private function dropSoftDeletes(string $tableName): void
    {
        if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'deleted_at')) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }

    private function relaxStringColumnsForRoadmap(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE consultas MODIFY status VARCHAR(20) NOT NULL DEFAULT 'agendado'");
        DB::statement('ALTER TABLE consultas MODIFY duracao_minutos INT NOT NULL DEFAULT 60');

        DB::table('transacoes')->whereNull('descricao')->update(['descricao' => '']);

        DB::statement("ALTER TABLE transacoes MODIFY tipo VARCHAR(20) NOT NULL DEFAULT 'receita'");
        DB::statement("ALTER TABLE transacoes MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pendente'");
        DB::statement('ALTER TABLE transacoes MODIFY forma_pagamento VARCHAR(30) NULL');
        DB::statement('ALTER TABLE transacoes MODIFY descricao VARCHAR(255) NOT NULL DEFAULT ""');
    }
};
