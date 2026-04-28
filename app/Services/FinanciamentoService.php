<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FinanciamentoService
{
    public function simularParcelas($valor, $cpf): array
    {
        $endpoint = config('services.financiamento.url');
        $apiKey = config('services.financiamento.api_key');

        if ($endpoint && $apiKey) {
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post(rtrim($endpoint, '/') . '/simulacoes', [
                    'valor' => (float) $valor,
                    'cpf' => preg_replace('/\D/', '', (string) $cpf),
                ]);

            if ($response->successful()) {
                return $response->json('opcoes', $response->json());
            }
        }

        return collect([3, 6, 12])->map(function (int $parcelas) use ($valor) {
            $taxa = match ($parcelas) {
                3 => 1.2,
                6 => 1.8,
                default => 2.4,
            };
            $valorFinal = (float) $valor * (1 + (($taxa / 100) * $parcelas));

            return [
                'parcelas' => $parcelas,
                'valor_parcela' => round($valorFinal / $parcelas, 2),
                'taxa_juros' => $taxa,
                'valor_total' => round($valorFinal, 2),
            ];
        })->all();
    }

    public function criarContrato($orcamento_id, $opcao_escolhida, $cpf): array
    {
        $endpoint = config('services.financiamento.url');
        $apiKey = config('services.financiamento.api_key');

        if ($endpoint && $apiKey) {
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post(rtrim($endpoint, '/') . '/contratos', [
                    'orcamento_id' => $orcamento_id,
                    'opcao_escolhida' => $opcao_escolhida,
                    'cpf' => preg_replace('/\D/', '', (string) $cpf),
                ]);

            if ($response->successful()) {
                return $response->json();
            }
        }

        $contratoId = 'local-' . $orcamento_id . '-' . uniqid();

        return [
            'contrato_id' => $contratoId,
            'link_assinatura' => url('/financiamento/contratos/' . $contratoId),
            'comissao_saas' => round(((float) ($opcao_escolhida['valor_parcela'] ?? 0) * (int) ($opcao_escolhida['parcelas'] ?? 1)) * 0.02, 2),
        ];
    }

    public function consultarStatus($contrato_id): string
    {
        $endpoint = config('services.financiamento.url');
        $apiKey = config('services.financiamento.api_key');

        if ($endpoint && $apiKey) {
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->get(rtrim($endpoint, '/') . '/contratos/' . $contrato_id);

            if ($response->successful()) {
                return $response->json('status', 'pendente');
            }
        }

        return 'pendente';
    }
}
