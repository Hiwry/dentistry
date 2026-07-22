<?php

namespace App\Observers;

use App\Jobs\DisparoAutomacaoJob;
use App\Models\Automacao;
use App\Models\Consulta;

class ConsultaObserver
{
    public function created(Consulta $consulta): void
    {
        $this->disparar($consulta, 'consulta_agendada');

        if (in_array($consulta->status, ['agendada', 'agendado'], true)) {
            \App\Jobs\EnviarConfirmacaoConsultaJob::dispatch($consulta->id);
        }
    }

    public function updated(Consulta $consulta): void
    {
        if ($consulta->wasChanged('status') && in_array($consulta->status, ['realizado', 'realizada'], true)) {
            $this->disparar($consulta, 'pos_consulta');
        }
    }

    private function disparar(Consulta $consulta, string $gatilho): void
    {
        Automacao::where('tenant_id', $consulta->tenant_id)
            ->where('gatilho', $gatilho)
            ->where('ativo', true)
            ->get()
            ->each(function (Automacao $automacao) use ($consulta) {
                DisparoAutomacaoJob::dispatch($automacao->id, [
                    'consulta_id' => $consulta->id,
                    'paciente_id' => $consulta->paciente_id,
                ])->delay(now()->addHours((int) $automacao->delay_horas));
            });
    }
}
