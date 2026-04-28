<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function enviarMensagem($telefone, $mensagem): bool
    {
        $apiKey = config('services.dialog360.api_key');
        $url = rtrim(config('services.dialog360.url', 'https://waba.360dialog.io/v1'), '/');

        if (!$apiKey) {
            Log::warning('360dialog API key não configurada. Mensagem não enviada.', [
                'telefone' => $telefone,
            ]);

            return false;
        }

        $response = Http::withHeaders([
            'D360-API-KEY' => $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(20)->post($url . '/messages', [
            'to' => preg_replace('/\D/', '', (string) $telefone),
            'type' => 'text',
            'text' => [
                'body' => $mensagem,
            ],
        ]);

        if (!$response->successful()) {
            Log::error('Erro ao enviar mensagem 360dialog', [
                'telefone' => $telefone,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $response->successful();
    }

    public function processarTemplate($template, $variaveis): string
    {
        $mensagem = (string) $template;

        foreach ($variaveis as $chave => $valor) {
            $mensagem = str_replace('{' . $chave . '}', (string) $valor, $mensagem);
        }

        return $mensagem;
    }

    public function configurarWebhook(): void
    {
        $apiKey = config('services.dialog360.api_key');
        $callbackUrl = config('services.dialog360.webhook_url');

        if (!$apiKey || !$callbackUrl) {
            return;
        }

        Http::withHeaders([
            'D360-API-KEY' => $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(20)->post(rtrim(config('services.dialog360.url', 'https://waba.360dialog.io/v1'), '/') . '/configs/webhook', [
            'url' => $callbackUrl,
        ]);
    }
}
