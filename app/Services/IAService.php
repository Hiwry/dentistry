<?php

namespace App\Services;

use App\Models\Anamnese;
use App\Models\Paciente;
use App\Models\Prontuario;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class IAService
{
    public function analisarPaciente(Paciente $paciente): array
    {
        $payload = $this->montarPayloadPaciente($paciente);
        $apiKey = config('services.anthropic.key');

        if (!$apiKey) {
            throw new RuntimeException('ANTHROPIC_API_KEY não configurada.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => config('services.anthropic.version', '2023-06-01'),
            'content-type' => 'application/json',
        ])->timeout(30)->post(config('services.anthropic.url', 'https://api.anthropic.com/v1/messages'), [
            'model' => config('services.anthropic.model', 'claude-sonnet-4-20250514'),
            'max_tokens' => 700,
            'temperature' => 0.2,
            'messages' => [[
                'role' => 'user',
                'content' => $this->prompt() . "\n\nHistórico:\n" . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ]],
        ]);

        if (!$response->successful()) {
            throw new RuntimeException('Erro na Anthropic API: ' . $response->body());
        }

        $texto = collect($response->json('content', []))
            ->pluck('text')
            ->filter()
            ->implode("\n");

        $texto = trim((string) Str::of($texto)->replace(['```json', '```'], ''));
        $sugestoes = json_decode($texto, true);

        return is_array($sugestoes) ? array_slice($sugestoes, 0, 3) : [];
    }

    private function montarPayloadPaciente(Paciente $paciente): array
    {
        $ultimaConsulta = $paciente->consultas()->latest('data_hora')->first();
        $prontuarios = Prontuario::where('tenant_id', $paciente->tenant_id)
            ->where('paciente_id', $paciente->id)
            ->latest()
            ->limit(10)
            ->get();
        $anamnese = Anamnese::where('tenant_id', $paciente->tenant_id)
            ->where('paciente_id', $paciente->id)
            ->latest()
            ->first();

        $procedimentos = $prontuarios
            ->flatMap(fn (Prontuario $prontuario) => $prontuario->procedimentos_realizados ?? [])
            ->filter()
            ->take(5)
            ->values()
            ->all();

        $ultimaLimpeza = $prontuarios
            ->first(function (Prontuario $prontuario) {
                return collect($prontuario->procedimentos_realizados ?? [])
                    ->contains(fn ($procedimento) => Str::contains(Str::lower(json_encode($procedimento, JSON_UNESCAPED_UNICODE)), ['limpeza', 'profilaxia']));
            });

        $condicoes = $prontuarios
            ->pluck('dentes')
            ->filter()
            ->reduce(function (array $carry, array $dentes) {
                foreach ($dentes as $numero => $dados) {
                    $condicao = Arr::get($dados, 'condicao');
                    if ($condicao && in_array($condicao, ['carie', 'cárie', 'restauracao', 'restauração', 'extracao', 'extração', 'ausente'], true)) {
                        $carry[$numero] = $dados;
                    }
                }

                return $carry;
            }, []);

        return [
            'idade' => $paciente->data_nascimento?->age,
            'sexo' => $paciente->sexo ?? null,
            'ultima_consulta' => $ultimaConsulta?->data_hora?->toDateTimeString(),
            'intervalo_desde_ultima_limpeza_dias' => $ultimaLimpeza?->created_at?->diffInDays(now()),
            'ultimos_5_procedimentos' => $procedimentos,
            'condicoes_odontograma' => $condicoes,
            'alertas_anamnese' => [
                'fumante' => (bool) ($anamnese?->fumante),
                'diabetico' => $this->contemAlerta($anamnese?->doencas_sistemicas, 'diabet'),
                'bruxismo' => $this->contemAlerta($anamnese?->observacoes_medicas, 'brux'),
                'alergias' => $anamnese?->alergias,
                'medicamentos_uso' => $anamnese?->medicamentos_uso,
            ],
        ];
    }

    private function contemAlerta(mixed $valor, string $busca): bool
    {
        return Str::contains(Str::lower(json_encode($valor, JSON_UNESCAPED_UNICODE)), $busca);
    }

    private function prompt(): string
    {
        return 'Você é um assistente clínico odontológico. Com base no histórico abaixo,
sugira até 3 tratamentos que este paciente provavelmente necessita e ainda
não realizou. Para cada sugestão, informe: tratamento, justificativa clínica
(1 frase), e urgência (alta/média/baixa). Responda APENAS em JSON no formato:
[{ tratamento, justificativa, urgencia }]';
    }
}
