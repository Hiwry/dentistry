<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Models\Consulta;
use App\Models\AuditLog;
use App\Models\WhatsAppMessage;
use App\Services\EvolutionApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppController extends Controller
{
    public function __construct(
        private EvolutionApiService $evolutionApi
    ) {}

    /**
     * Webhook para receber mensagens da Evolution API
     */
    public function webhook(Request $request): JsonResponse
    {
        try {
            $data = $request->all();
            
            Log::info('Webhook Evolution API recebido', ['data' => $data]);

            // Processa diferentes tipos de eventos
            $event = $data['event'] ?? null;

            switch ($event) {
                case 'messages.upsert':
                    $this->handleIncomingMessage($data);
                    break;
                    
                case 'connection.update':
                    $this->handleConnectionUpdate($data);
                    break;
                    
                default:
                    Log::info('Evento não tratado', ['event' => $event]);
            }

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Webhook processado com sucesso.',
            ]);
        } catch (\Exception $e) {
            Log::error('Erro no webhook Evolution API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'data' => [],
                'message' => 'Erro ao processar webhook.',
            ], 500);
        }
    }

    /**
     * Envia mensagem via WhatsApp
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'paciente_id' => 'required|exists:pacientes,id',
            'mensagem' => 'required|string',
        ]);

        $paciente = Paciente::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['paciente_id']);

        $result = $this->evolutionApi->forTenant($request->user()->tenant)->sendTextMessage(
            $paciente->celular,
            $validated['mensagem']
        );

        if ($result['success']) {
            // Salva mensagem no banco
            WhatsAppMessage::create([
                'tenant_id' => $request->user()->tenant_id,
                'paciente_id' => $paciente->id,
                'tipo' => 'enviada',
                'conteudo' => $validated['mensagem'],
                'status' => 'enviada',
            ]);

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Mensagem enviada com sucesso!',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Erro ao enviar mensagem',
            'data' => [
                'error' => $result['error'] ?? null,
            ],
            'error' => $result['error'] ?? null,
        ], 500);
    }

    /**
     * Envia lembrete de consulta
     */
    public function sendAppointmentReminder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'paciente_id' => 'required|exists:pacientes,id',
            'data' => 'required|string',
            'horario' => 'required|string',
            'profissional' => 'nullable|string',
        ]);

        $paciente = Paciente::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($validated['paciente_id']);

        $appointmentData = [
            'paciente_nome' => $paciente->nome,
            'data' => $validated['data'],
            'horario' => $validated['horario'],
            'profissional' => $validated['profissional'] ?? '',
        ];

        $result = $this->evolutionApi->forTenant($request->user()->tenant)->sendAppointmentReminder(
            $paciente->celular,
            $appointmentData
        );

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Lembrete enviado com sucesso!',
            ]);
        }

        return response()->json([
            'success' => false,
            'data' => [],
            'message' => 'Erro ao enviar lembrete',
        ], 500);
    }

    /**
     * Verifica status da conexão WhatsApp
     */
    public function status(Request $request): JsonResponse
    {
        $result = $this->evolutionApi->forTenant($request->user()->tenant)->getInstanceStatus();

        return response()->json([
            'success' => (bool) ($result['success'] ?? true),
            'data' => $result,
            'message' => 'Status do WhatsApp consultado.',
        ] + $result);
    }

    /**
    }

    /**
     * Processa mensagem recebida
     */
    private function handleIncomingMessage(array $data): void
    {
        $messageData = $data['data'] ?? [];
        
        if (empty($messageData)) {
            return;
        }

        $message = $messageData['message'] ?? [];
        $key = $messageData['key'] ?? [];
        
        // Ignora mensagens enviadas pela própria instância
        if ($key['fromMe'] ?? false) {
            return;
        }

        $remoteJid = $key['remoteJid'] ?? '';
        $phoneNumber = str_replace(['@s.whatsapp.net', '@c.us'], '', $remoteJid);
        
        $messageText = $message['conversation'] ?? 
                      $message['extendedTextMessage']['text'] ?? 
                      '';

        if (empty($phoneNumber) || empty($messageText)) {
            return;
        }

        // Busca paciente pelo número
        $paciente = Paciente::whereRaw(
            "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') LIKE ?",
            ["%{$phoneNumber}"]
        )->first();

        if ($paciente) {
            // Salva mensagem recebida
            WhatsAppMessage::create([
                'tenant_id' => $paciente->tenant_id,
                'paciente_id' => $paciente->id,
                'tipo' => 'recebida',
                'conteudo' => $messageText,
                'status' => 'recebida',
                'metadata' => json_encode($messageData),
            ]);

            // Lógica de confirmação automática por texto
            $textNormalized = strtolower(trim($messageText));
            // Remover acentos básicos
            $textNormalized = str_replace(['á', 'à', 'â', 'ã', 'é', 'ê', 'í', 'ó', 'ô', 'õ', 'ú'], ['a', 'a', 'a', 'a', 'e', 'e', 'i', 'o', 'o', 'o', 'u'], $textNormalized);

            $confirmWords = ['sim', 'confirmar', 'confirmo', '1', 'yes', 'ok', 'quero confirmar', 'confirmada', 'confirmado'];
            $cancelWords = ['nao', 'não', 'cancelar', 'cancelo', '2', 'no', 'desmarcar', 'cancelada', 'cancelado'];

            $isConfirm = false;
            $isCancel = false;

            foreach ($confirmWords as $word) {
                if ($textNormalized === $word || str_contains($textNormalized, " {$word} ") || str_starts_with($textNormalized, "{$word} ") || str_ends_with($textNormalized, " {$word}")) {
                    $isConfirm = true;
                    break;
                }
            }

            if (!$isConfirm) {
                foreach ($cancelWords as $word) {
                    if ($textNormalized === $word || str_contains($textNormalized, " {$word} ") || str_starts_with($textNormalized, "{$word} ") || str_ends_with($textNormalized, " {$word}")) {
                        $isCancel = true;
                        break;
                    }
                }
            }

            if ($isConfirm || $isCancel) {
                $consulta = Consulta::where('paciente_id', $paciente->id)
                    ->whereIn('status', ['agendada', 'agendado'])
                    ->where('data_hora', '>=', now()->startOfDay())
                    ->orderBy('data_hora', 'asc')
                    ->first();

                if ($consulta) {
                    if ($isConfirm) {
                        $consulta->status = 'confirmada';
                        $consulta->save();

                        AuditLog::create([
                            'tenant_id' => $consulta->tenant_id,
                            'user_id' => null,
                            'acao' => 'confirmacao_whatsapp',
                            'entidade' => 'Consulta',
                            'entidade_id' => $consulta->id,
                            'paciente_id' => $paciente->id,
                            'detalhes' => "Consulta confirmada automaticamente via resposta de WhatsApp.",
                        ]);

                        $dentistaNome = $consulta->profissional->name ?? $consulta->dentista->name ?? 'Dentista';
                        $replyText = "Sua presença para a consulta com o Dr(a). *{$dentistaNome}* em *{$consulta->data_hora->format('d/m/Y \à\s H:i')}* foi *CONFIRMADA* com sucesso! Obrigado! 🦷";
                    } else {
                        $consulta->status = 'cancelada';
                        $consulta->save();

                        AuditLog::create([
                            'tenant_id' => $consulta->tenant_id,
                            'user_id' => null,
                            'acao' => 'cancelamento_whatsapp',
                            'entidade' => 'Consulta',
                            'entidade_id' => $consulta->id,
                            'paciente_id' => $paciente->id,
                            'detalhes' => "Consulta cancelada automaticamente via resposta de WhatsApp.",
                        ]);

                        $replyText = "Seu agendamento para o dia *{$consulta->data_hora->format('d/m/Y')}* foi *CANCELADO* no nosso sistema. Se precisar remarcar, por favor entre em contato com nossa equipe. 📞";
                    }

                    // Envia resposta automática de volta para o WhatsApp
                    $service = $this->evolutionApi->forTenant($paciente->tenant);
                    if ($service->isConfigured()) {
                        $result = $service->sendTextMessage($paciente->celular, $replyText);

                        WhatsAppMessage::create([
                            'tenant_id' => $paciente->tenant_id,
                            'paciente_id' => $paciente->id,
                            'tipo' => 'enviada',
                            'conteudo' => $replyText,
                            'status' => ($result['success'] ?? false) ? 'enviada' : 'erro',
                            'metadata' => $result,
                        ]);
                    }
                }
            }
        }

        Log::info('Mensagem recebida', [
            'phone' => $phoneNumber,
            'message' => $messageText,
            'paciente_encontrado' => $paciente ? true : false,
        ]);
    }

    /**
     * Processa atualização de conexão
     */
    private function handleConnectionUpdate(array $data): void
    {
        Log::info('Status de conexão atualizado', ['data' => $data]);
    }
}
