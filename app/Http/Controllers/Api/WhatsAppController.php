<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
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
