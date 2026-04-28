<?php

namespace App\Observers;

use App\Jobs\DisparoAutomacaoJob;
use App\Models\Automacao;
use App\Models\Transacao;

class TransacaoObserver
{
    public function updated(Transacao $transacao): void
    {
        $vencimento = $transacao->vencimento ?? $transacao->data_vencimento;

        if (
            $transacao->status === 'pendente'
            && $vencimento
            && $vencimento->isPast()
            && $transacao->wasChanged(['status', 'vencimento', 'data_vencimento'])
        ) {
            Automacao::where('tenant_id', $transacao->tenant_id)
                ->where('gatilho', 'parcela_vencida')
                ->where('ativo', true)
                ->get()
                ->each(function (Automacao $automacao) use ($transacao) {
                    DisparoAutomacaoJob::dispatch($automacao->id, [
                        'transacao_id' => $transacao->id,
                        'paciente_id' => $transacao->paciente_id,
                    ])->delay(now()->addHours((int) $automacao->delay_horas));
                });
        }
    }
}
