<?php

namespace App\Jobs;

use App\Models\Automacao;
use App\Models\Consulta;
use App\Models\LogAutomacao;
use App\Models\Paciente;
use App\Models\Transacao;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DisparoAutomacaoJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $automacaoId,
        public array $contexto = []
    ) {
    }

    public function handle(WhatsAppService $whatsApp): void
    {
        $automacao = Automacao::find($this->automacaoId);

        if (!$automacao || !$automacao->ativo) {
            return;
        }

        $consulta = isset($this->contexto['consulta_id'])
            ? Consulta::with(['paciente', 'dentista', 'profissional'])->find($this->contexto['consulta_id'])
            : null;
        $transacao = isset($this->contexto['transacao_id'])
            ? Transacao::with('paciente')->find($this->contexto['transacao_id'])
            : null;
        $paciente = $consulta?->paciente
            ?? $transacao?->paciente
            ?? (isset($this->contexto['paciente_id']) ? Paciente::find($this->contexto['paciente_id']) : null);

        if (!$paciente || !$paciente->celular) {
            $this->registrar($automacao, $paciente, null, '', 'erro', 'Paciente ou telefone não encontrado.');

            return;
        }

        $mensagem = $whatsApp->processarTemplate($automacao->template_mensagem, $this->variaveis($paciente, $consulta, $transacao));
        $enviado = $whatsApp->enviarMensagem($paciente->celular, $mensagem);

        $this->registrar(
            $automacao,
            $paciente,
            $paciente->celular,
            $mensagem,
            $enviado ? 'enviado' : 'erro',
            $enviado ? null : 'Falha ao enviar pela API 360dialog.'
        );
    }

    private function variaveis(Paciente $paciente, ?Consulta $consulta, ?Transacao $transacao): array
    {
        return [
            'nome' => $paciente->nome,
            'data' => $consulta?->data_hora?->format('d/m/Y H:i') ?? $transacao?->vencimento?->format('d/m/Y') ?? '',
            'valor' => $transacao ? number_format((float) $transacao->valor, 2, ',', '.') : '',
            'link' => $this->contexto['link'] ?? '',
            'dentista' => $consulta?->dentista?->name ?? $consulta?->profissional?->name ?? '',
        ];
    }

    private function registrar(Automacao $automacao, ?Paciente $paciente, ?string $telefone, string $mensagem, string $status, ?string $erro = null): void
    {
        LogAutomacao::create([
            'tenant_id' => $automacao->tenant_id,
            'automacao_id' => $automacao->id,
            'paciente_id' => $paciente?->id,
            'telefone' => $telefone,
            'mensagem_enviada' => $mensagem,
            'status' => $status,
            'enviado_em' => now(),
            'erro_descricao' => $erro,
        ]);
    }
}
