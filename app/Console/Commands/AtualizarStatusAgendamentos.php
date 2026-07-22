<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Consulta;
use App\Models\AuditLog;

class AtualizarStatusAgendamentos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'appointments:update-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Atualiza automaticamente consultas pendentes passadas para o status falta (Não Compareceu).';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cutoff = now()->subHours(2);

        $consultas = Consulta::whereIn('status', ['agendada', 'agendado', 'confirmada', 'confirmado'])
            ->where('data_hora', '<', $cutoff)
            ->get();

        $count = 0;
        foreach ($consultas as $consulta) {
            $statusAnterior = $consulta->status;
            $consulta->status = 'falta';
            $consulta->save();

            AuditLog::create([
                'tenant_id' => $consulta->tenant_id,
                'user_id' => null,
                'acao' => 'falta_automatica',
                'entidade' => 'Consulta',
                'entidade_id' => $consulta->id,
                'paciente_id' => $consulta->paciente_id,
                'detalhes' => "Status da consulta alterado automaticamente de '{$statusAnterior}' para 'falta' (Não Compareceu) por tempo expirado.",
            ]);

            $count++;
        }

        $this->info("Atualização concluída: {$count} agendamentos marcados como 'falta'.");
    }
}
