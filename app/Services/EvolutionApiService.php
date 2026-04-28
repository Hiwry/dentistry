<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionApiService
{
    private string $baseUrl;
    private string $apiKey;
    private string $instanceName;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.evolution.base_url'), '/');
        $this->apiKey = config('services.evolution.api_key');
        $this->instanceName = config('services.evolution.instance_name');
    }

    /**
     * Envia mensagem de texto
     */
    public function sendTextMessage(string $number, string $message): array
    {
        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/message/sendText/{$this->instanceName}", [
                'number' => $this->formatPhoneNumber($number),
                'text' => $message,
            ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao enviar mensagem WhatsApp', [
                'error' => $e->getMessage(),
                'number' => $number,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Envia mensagem com mídia
     */
    public function sendMediaMessage(string $number, string $mediaUrl, string $caption = ''): array
    {
        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/message/sendMedia/{$this->instanceName}", [
                'number' => $this->formatPhoneNumber($number),
                'mediaUrl' => $mediaUrl,
                'caption' => $caption,
            ]);

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('Erro ao enviar mídia WhatsApp', [
                'error' => $e->getMessage(),
                'number' => $number,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Envia lembrete de consulta
     */
    public function sendAppointmentReminder(string $number, array $appointmentData): array
    {
        $message = "🦷 *Lembrete de Consulta*\n\n";
        $message .= "Olá {$appointmentData['paciente_nome']}!\n\n";
        $message .= "Você tem uma consulta agendada:\n";
        $message .= "📅 Data: {$appointmentData['data']}\n";
        $message .= "🕐 Horário: {$appointmentData['horario']}\n";
        
        if (!empty($appointmentData['profissional'])) {
            $message .= "👨‍⚕️ Profissional: {$appointmentData['profissional']}\n";
        }
        
        $message .= "\nNos vemos em breve! 😊";

        return $this->sendTextMessage($number, $message);
    }

    /**
     * Envia confirmação de agendamento
     */
    public function sendAppointmentConfirmation(string $number, array $appointmentData): array
    {
        $message = "✅ *Consulta Agendada com Sucesso!*\n\n";
        $message .= "Olá {$appointmentData['paciente_nome']}!\n\n";
        $message .= "Sua consulta foi agendada:\n";
        $message .= "📅 Data: {$appointmentData['data']}\n";
        $message .= "🕐 Horário: {$appointmentData['horario']}\n";
        
        if (!empty($appointmentData['profissional'])) {
            $message .= "👨‍⚕️ Profissional: {$appointmentData['profissional']}\n";
        }
        
        $message .= "\nAguardamos você! 🦷";

        return $this->sendTextMessage($number, $message);
    }

    /**
     * Verifica status da instância
     */
    public function getInstanceStatus(): array
    {
        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
            ])->get("{$this->baseUrl}/instance/connectionState/{$this->instanceName}");

            return [
                'success' => $response->successful(),
                'data' => $response->json(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Formata número de telefone para padrão brasileiro
     */
    private function formatPhoneNumber(string $number): string
    {
        // Remove caracteres não numéricos
        $cleaned = preg_replace('/\D/', '', $number);
        
        // Se não tem código do país, adiciona 55 (Brasil)
        if (strlen($cleaned) <= 11) {
            $cleaned = '55' . $cleaned;
        }
        
        return $cleaned;
    }
}
