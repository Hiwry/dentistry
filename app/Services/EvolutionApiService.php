<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionApiService
{
    private string $baseUrl;
    private ?string $apiKey;
    private ?string $instanceName;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.evolution.base_url'), '/');
        $this->apiKey = config('services.evolution.api_key');
        $this->instanceName = config('services.evolution.instance_name');
    }

    public function forTenant(?Tenant $tenant): self
    {
        $service = clone $this;

        if ($tenant?->evolution_api_url) {
            $service->baseUrl = rtrim($tenant->evolution_api_url, '/');
        }

        if ($tenant?->evolution_api_key) {
            $service->apiKey = $tenant->evolution_api_key;
        }

        if ($tenant?->evolution_instance) {
            $service->instanceName = $tenant->evolution_instance;
        }

        return $service;
    }

    public function isConfigured(): bool
    {
        return filled($this->baseUrl) && filled($this->apiKey) && filled($this->instanceName);
    }

    /**
     * Envia mensagem de texto
     */
    public function sendTextMessage(string $number, string $message): array
    {
        return $this->post("message/sendText/{$this->instanceName}", [
            'number' => $this->formatPhoneNumber($number),
            'text' => $message,
        ], 'Erro ao enviar mensagem WhatsApp', ['number' => $number]);
    }

    /**
     * Envia mensagem com mídia
     */
    public function sendMediaMessage(string $number, string $mediaUrl, string $caption = ''): array
    {
        return $this->post("message/sendMedia/{$this->instanceName}", [
            'number' => $this->formatPhoneNumber($number),
            'mediaUrl' => $mediaUrl,
            'caption' => $caption,
        ], 'Erro ao enviar mídia WhatsApp', ['number' => $number]);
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
        return $this->get("instance/connectionState/{$this->instanceName}", 'Erro ao consultar status da Evolution API');
    }

    public function findContacts(array $where = []): array
    {
        return $this->post("chat/findContacts/{$this->instanceName}", [
            'where' => $where,
        ], 'Erro ao buscar contatos na Evolution API');
    }

    public function findChats(array $query = []): array
    {
        return $this->post("chat/findChats/{$this->instanceName}", $query, 'Erro ao buscar conversas na Evolution API');
    }

    public function fetchProfilePictureUrl(string $numberOrJid): array
    {
        return $this->post("chat/fetchProfilePictureUrl/{$this->instanceName}", [
            'number' => $numberOrJid,
        ], 'Erro ao buscar foto de perfil na Evolution API');
    }

    public function resolveContact(array $contactData): array
    {
        $name = $this->cleanName($contactData['nome'] ?? $contactData['name'] ?? null);
        $photo = $this->cleanNullableString($contactData['foto'] ?? $contactData['photo'] ?? null);
        $remoteJid = $this->cleanNullableString($contactData['remote_jid'] ?? $contactData['remoteJid'] ?? null);
        $phone = $this->extractPhone($contactData['telefone'] ?? $contactData['phone'] ?? null)
            ?? $this->phoneFromIdentifier($remoteJid);

        if ($phone) {
            return $this->resolvedContactPayload($phone, $name, $photo, $remoteJid, 'input');
        }

        if (!$name) {
            return [
                'success' => true,
                'resolved' => false,
                'contact' => null,
                'message' => 'Nome ou telefone do contato não informado.',
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'resolved' => false,
                'contact' => null,
                'message' => 'Evolution API não configurada para esta clínica.',
            ];
        }

        $candidates = $this->findContactCandidates($name);
        $match = $this->bestContactMatch($name, $candidates);

        if (!$match) {
            return [
                'success' => true,
                'resolved' => false,
                'contact' => null,
                'message' => 'Contato não encontrado na Evolution API.',
            ];
        }

        $resolvedPhone = $this->phoneFromContact($match);

        if (!$resolvedPhone) {
            return [
                'success' => true,
                'resolved' => false,
                'contact' => [
                    'nome' => $this->contactName($match) ?: $name,
                    'remote_jid' => $this->contactJid($match),
                    'foto' => $this->contactPhoto($match) ?: $photo,
                    'source' => $match['_source'] ?? 'evolution',
                ],
                'message' => 'Contato encontrado na Evolution API, mas sem telefone resolvível.',
            ];
        }

        return $this->resolvedContactPayload(
            $resolvedPhone,
            $this->contactName($match) ?: $name,
            $this->contactPhoto($match) ?: $photo,
            $this->contactJid($match),
            $match['_source'] ?? 'evolution'
        );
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

    private function get(string $path, string $logMessage): array
    {
        return $this->request('get', $path, [], $logMessage);
    }

    private function post(string $path, array $payload, string $logMessage, array $context = []): array
    {
        return $this->request('post', $path, $payload, $logMessage, $context);
    }

    private function request(string $method, string $path, array $payload, string $logMessage, array $context = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'data' => null,
                'error' => 'Evolution API não configurada.',
            ];
        }

        try {
            $http = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->timeout(15);

            $url = "{$this->baseUrl}/" . ltrim($path, '/');
            $response = $method === 'get'
                ? $http->get($url)
                : $http->post($url, $payload);

            return [
                'success' => $response->successful(),
                'status' => $response->status(),
                'data' => $response->json(),
                'error' => $response->successful() ? null : $response->body(),
            ];
        } catch (\Exception $e) {
            Log::error($logMessage, [
                ...$context,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'data' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function findContactCandidates(string $name): array
    {
        $queries = [
            ['source' => 'contacts.pushName', 'type' => 'contacts', 'body' => ['pushName' => $name]],
            ['source' => 'contacts.name', 'type' => 'contacts', 'body' => ['name' => $name]],
            ['source' => 'chats.name', 'type' => 'chats', 'body' => ['where' => ['name' => $name], 'take' => 25]],
            ['source' => 'chats.pushName', 'type' => 'chats', 'body' => ['where' => ['pushName' => $name], 'take' => 25]],
            ['source' => 'chats.recent', 'type' => 'chats', 'body' => ['where' => [], 'take' => 100]],
            ['source' => 'contacts.all', 'type' => 'contacts', 'body' => []],
        ];

        $candidates = [];

        foreach ($queries as $query) {
            $result = $query['type'] === 'contacts'
                ? $this->findContacts($query['body'])
                : $this->findChats($query['body']);

            if (!($result['success'] ?? false)) {
                continue;
            }

            foreach ($this->recordsFromEvolutionData($result['data'] ?? []) as $record) {
                $record['_source'] = $query['source'];
                $candidates[] = $record;
            }

            $match = $this->bestContactMatch($name, $candidates);

            if ($match && $this->phoneFromContact($match)) {
                break;
            }
        }

        return $candidates;
    }

    private function recordsFromEvolutionData(mixed $data): array
    {
        if (!is_array($data)) {
            return [];
        }

        if (array_is_list($data)) {
            return array_values(array_filter($data, 'is_array'));
        }

        foreach (['contacts', 'chats', 'data', 'response', 'rows'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return $this->recordsFromEvolutionData($data[$key]);
            }
        }

        return isset($data['remoteJid']) || isset($data['id']) || isset($data['name']) || isset($data['pushName'])
            ? [$data]
            : [];
    }

    private function bestContactMatch(string $targetName, array $candidates): ?array
    {
        $best = null;
        $bestScore = 0;

        foreach ($candidates as $candidate) {
            if ($this->isGroupContact($candidate)) {
                continue;
            }

            $score = $this->contactMatchScore($targetName, $candidate);

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }

        return $bestScore >= 70 ? $best : null;
    }

    private function contactMatchScore(string $targetName, array $candidate): int
    {
        $target = $this->normalizeComparableName($targetName);
        $names = array_filter([
            $candidate['name'] ?? null,
            $candidate['pushName'] ?? null,
            $candidate['notify'] ?? null,
            $candidate['verifiedName'] ?? null,
            $candidate['displayName'] ?? null,
        ]);

        $score = 0;

        foreach ($names as $name) {
            $candidateName = $this->normalizeComparableName($name);

            if (!$candidateName) {
                continue;
            }

            if ($candidateName === $target) {
                $score = max($score, 100);
                continue;
            }

            if (strlen($target) >= 4 && (str_contains($candidateName, $target) || str_contains($target, $candidateName))) {
                $score = max($score, 80);
            }
        }

        if (($candidate['isMyContact'] ?? $candidate['isSaved'] ?? false) === true) {
            $score += 5;
        }

        if ($this->phoneFromContact($candidate)) {
            $score += 5;
        }

        return min($score, 100);
    }

    private function isGroupContact(array $candidate): bool
    {
        $jid = $this->contactJid($candidate);

        return ($candidate['isGroup'] ?? false) === true
            || ($jid && str_contains($jid, '@g.us'))
            || ($jid && str_contains($jid, 'status@broadcast'));
    }

    private function resolvedContactPayload(string $phone, ?string $name, ?string $photo, ?string $remoteJid, string $source): array
    {
        $photo ??= $this->profilePictureFor($remoteJid ?: $phone);

        return [
            'success' => true,
            'resolved' => true,
            'contact' => [
                'telefone' => $phone,
                'nome' => $name,
                'foto' => $photo,
                'remote_jid' => $remoteJid,
                'source' => $source,
            ],
            'message' => 'Contato resolvido.',
        ];
    }

    private function profilePictureFor(string $numberOrJid): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $result = $this->fetchProfilePictureUrl($numberOrJid);

        if (!($result['success'] ?? false) || !is_array($result['data'] ?? null)) {
            return null;
        }

        return $result['data']['profilePictureUrl']
            ?? $result['data']['profilePicUrl']
            ?? null;
    }

    private function phoneFromContact(array $contact): ?string
    {
        foreach (['phoneNumber', 'number', 'remoteJidAlt', 'remoteJid', 'jid', 'wuid', 'id'] as $key) {
            $phone = $this->phoneFromIdentifier($contact[$key] ?? null);

            if ($phone) {
                return $phone;
            }
        }

        return null;
    }

    private function phoneFromIdentifier(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        if (str_contains($value, '@g.us') || str_contains($value, 'status@broadcast') || str_contains($value, '@lid')) {
            return null;
        }

        return $this->extractPhone(strtok($value, '@') ?: $value);
    }

    private function extractPhone(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }

    private function contactJid(array $contact): ?string
    {
        foreach (['remoteJidAlt', 'remoteJid', 'jid', 'wuid', 'id'] as $key) {
            $value = $this->cleanNullableString($contact[$key] ?? null);

            if ($value && str_contains($value, '@')) {
                return $value;
            }
        }

        return null;
    }

    private function contactName(array $contact): ?string
    {
        foreach (['name', 'pushName', 'notify', 'verifiedName', 'displayName'] as $key) {
            $value = $this->cleanName($contact[$key] ?? null);

            if ($value) {
                return $value;
            }
        }

        return null;
    }

    private function contactPhoto(array $contact): ?string
    {
        foreach (['profilePictureUrl', 'profilePicUrl', 'picture', 'photo'] as $key) {
            $value = $this->cleanNullableString($contact[$key] ?? null);

            if ($value) {
                return $value;
            }
        }

        return null;
    }

    private function cleanName(?string $value): ?string
    {
        $value = $this->cleanNullableString($value);

        return $value ? preg_replace('/\s+/', ' ', $value) : null;
    }

    private function cleanNullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function normalizeComparableName(?string $value): string
    {
        $value = $this->cleanName($value);

        if (!$value) {
            return '';
        }

        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        return strtolower($ascii ?: $value);
    }
}
