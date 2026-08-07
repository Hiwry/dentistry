<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WipeTestData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:wipe-test-data {--force : Executa sem pedir confirmação}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpa todos os cadastros de clientes, atendimentos, prontuários e movimentações mantendo os usuários intactos.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!$this->option('force') && !$this->confirm('Atenção: Isso irá apagar todos os pacientes, consultas, prontuários e movimentações. Deseja continuar?')) {
            $this->info('Operação cancelada.');
            return 0;
        }

        $tables = [
            'pacientes',
            'consultas',
            'atendimento_registros',
            'transacoes',
            'orcamentos',
            'prontuarios',
            'anamneses',
            'evolucoes_clinicas',
            'odontograma_condicoes',
            'odontograma_snapshots',
            'whatsapp_messages',
            'automacoes_logs',
            'estoque_movimentacoes',
            'procedimentos_realizados',
            'plano_pacientes',
        ];

        $this->info('Iniciando limpeza de dados operacionais...');

        Schema::disableForeignKeyConstraints();

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $this->line("<comment>Tabela '{$table}' limpa com sucesso.</comment>");
            }
        }

        Schema::enableForeignKeyConstraints();

        $this->info('Limpeza concluída! Usuários e configurações do sistema foram preservados.');

        return 0;
    }
}
