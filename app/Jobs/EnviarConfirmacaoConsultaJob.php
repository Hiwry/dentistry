<?php

namespace App\Jobs;

use App\Mail\ConfirmacaoConsultaMail;
use App\Models\AuditLog;
use App\Models\Consulta;
use App\Models\WhatsAppMessage;
use App\Services\EvolutionApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EnviarConfirmacaoConsultaJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $consultaId
    ) {}

    public function handle(EvolutionApiService $evolutionApi): void
    {
        $consulta = Consulta::with(['paciente', 'tenant', 'profissional', 'tipoConsulta'])->find($this->consultaId);

        if (!$consulta || !$consulta->paciente) {
            Log::error("Agendamento ou paciente não encontrado para o Job de Confirmação.", ['consulta_id' => $this->consultaId]);
            return;
        }

        $paciente = $consulta->paciente;
        $preferencia = $paciente->preferencia_lembrete ?: 'whatsapp';
        $url = route('agenda.confirmacao', ['token' => $consulta->token_confirmacao]);

        switch ($preferencia) {
            case 'email':
                $this->enviarPorEmail($consulta, $url);
                break;
            case 'sms':
                $this->enviarPorSms($consulta, $url);
                break;
            case 'whatsapp':
            default:
                $this->enviarPorWhatsApp($consulta, $url, $evolutionApi);
                break;
        }
    }

    private function enviarPorWhatsApp(Consulta $consulta, string $url, EvolutionApiService $evolutionApi): void
    {
        $paciente = $consulta->paciente;
        $service = $evolutionApi->forTenant($consulta->tenant);

        if (!$service->isConfigured()) {
            Log::warning("Evolution API não configurada para o tenant {$consulta->tenant_id}. Enviando por e-mail como fallback.");
            $this->enviarPorEmail($consulta, $url);
            return;
        }

        $dataFormatada = $consulta->data_hora->format('d/m/Y \à\s H:i');
        $dentistaNome = $consulta->profissional->name ?? $consulta->dentista->name ?? 'Dentista';

        $message = "Olá, *{$paciente->nome}*! Sua consulta com o Dr(a). *{$dentistaNome}* está agendada para *{$dataFormatada}*.\n\nPor favor, confirme ou cancele sua presença pelo link abaixo:\n{$url}";

        $result = $service->sendTextMessage($paciente->celular, $message);

        WhatsAppMessage::create([
            'tenant_id' => $consulta->tenant_id,
            'paciente_id' => $paciente->id,
            'tipo' => 'enviada',
            'conteudo' => $message,
            'status' => ($result['success'] ?? false) ? 'enviada' : 'erro',
            'metadata' => $result,
        ]);

        if ($result['success'] ?? false) {
            AuditLog::create([
                'tenant_id' => $consulta->tenant_id,
                'user_id' => null,
                'acao' => 'envio_whatsapp',
                'entidade' => 'Consulta',
                'entidade_id' => $consulta->id,
                'paciente_id' => $paciente->id,
                'detalhes' => "Lembrete de confirmação de agendamento enviado por WhatsApp via Evolution API.",
            ]);
        } else {
            Log::error("Falha ao enviar mensagem de confirmação por WhatsApp.", ['consulta_id' => $consulta->id, 'result' => $result]);
        }
    }

    private function enviarPorEmail(Consulta $consulta, string $url): void
    {
        $paciente = $consulta->paciente;

        if (empty($paciente->email)) {
            Log::warning("Paciente sem e-mail cadastrado. Lembrete de consulta não pôde ser enviado por e-mail.", ['paciente_id' => $paciente->id]);
            return;
        }

        Mail::to($paciente->email)->send(new ConfirmacaoConsultaMail($consulta));

        AuditLog::create([
            'tenant_id' => $consulta->tenant_id,
            'user_id' => null,
            'acao' => 'envio_email',
            'entidade' => 'Consulta',
            'entidade_id' => $consulta->id,
            'paciente_id' => $paciente->id,
            'detalhes' => "Lembrete de confirmação de agendamento enviado por E-mail.",
        ]);
    }

    private function enviarPorSms(Consulta $consulta, string $url): void
    {
        $paciente = $consulta->paciente;
        $dataFormatada = $consulta->data_hora->format('d/m/Y \à\s H:i');
        
        Log::info("[SMS SIMULADO] Enviando para {$paciente->celular}: Olá {$paciente->nome}, sua consulta está agendada para {$dataFormatada}. Confirme sua presença clicando no link: {$url}");

        AuditLog::create([
            'tenant_id' => $consulta->tenant_id,
            'user_id' => null,
            'acao' => 'envio_sms',
            'entidade' => 'Consulta',
            'entidade_id' => $consulta->id,
            'paciente_id' => $paciente->id,
            'detalhes' => "[Simulado] Lembrete de confirmação de agendamento enviado por SMS.",
        ]);
    }
}
