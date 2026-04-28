<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Models\LogAutomacao;
use App\Models\Paciente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    use RespondsWithApiResponse;

    public function __invoke(Request $request): JsonResponse
    {
        if (!$this->assinaturaValida($request)) {
            return $this->failure('Assinatura inválida.', 403);
        }

        $payload = $request->all();
        $telefone = $this->extrairTelefone($payload);
        $mensagem = $this->extrairMensagem($payload);

        $paciente = $telefone
            ? Paciente::whereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') LIKE ?",
                ['%' . preg_replace('/\D/', '', $telefone)]
            )->first()
            : null;

        LogAutomacao::create([
            'tenant_id' => $paciente?->tenant_id,
            'paciente_id' => $paciente?->id,
            'telefone' => $telefone,
            'mensagem_enviada' => $mensagem ?: json_encode($payload),
            'status' => 'recebido',
            'enviado_em' => now(),
        ]);

        Log::info('Webhook WhatsApp 360dialog recebido', [
            'telefone' => $telefone,
            'paciente_id' => $paciente?->id,
        ]);

        return $this->success([], 'Webhook processado com sucesso.');
    }

    private function assinaturaValida(Request $request): bool
    {
        $secret = config('services.dialog360.webhook_secret');

        if (!$secret) {
            return true;
        }

        $signature = $request->header('X-Hub-Signature-256')
            ?? $request->header('X-360Dialog-Signature')
            ?? '';
        $body = $request->getContent();
        $hash = hash_hmac('sha256', $body, $secret);

        return hash_equals('sha256=' . $hash, $signature) || hash_equals($hash, $signature);
    }

    private function extrairTelefone(array $payload): ?string
    {
        return Arr::get($payload, 'contacts.0.wa_id')
            ?? Arr::get($payload, 'messages.0.from')
            ?? Arr::get($payload, 'entry.0.changes.0.value.contacts.0.wa_id')
            ?? Arr::get($payload, 'entry.0.changes.0.value.messages.0.from');
    }

    private function extrairMensagem(array $payload): ?string
    {
        return Arr::get($payload, 'messages.0.text.body')
            ?? Arr::get($payload, 'entry.0.changes.0.value.messages.0.text.body')
            ?? Arr::get($payload, 'messages.0.button.text')
            ?? Arr::get($payload, 'entry.0.changes.0.value.messages.0.button.text');
    }
}
