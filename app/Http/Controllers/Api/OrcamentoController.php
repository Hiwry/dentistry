<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ContratarFinanciamentoRequest;
use App\Http\Requests\Api\SimularFinanciamentoRequest;
use App\Http\Requests\Api\StoreOrcamentoRequest;
use App\Models\Financiamento;
use App\Models\Orcamento;
use App\Models\Transacao;
use App\Services\FinanciamentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrcamentoController extends Controller
{
    use RespondsWithApiResponse;

    public function store(StoreOrcamentoRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $orcamento = new Orcamento([
            'tenant_id' => $request->user()->tenant_id,
            'status' => 'pendente',
            'token_aceite' => Orcamento::gerarTokenAceite(),
            'parcelamento' => $validated['parcelamento'] ?? 1,
            ...$validated,
        ]);
        $orcamento->calcularTotal();
        $orcamento->save();

        return $this->success([
            'orcamento' => $orcamento->load(['paciente', 'dentista']),
            'link_publico' => url('/orcamento/' . $orcamento->token_aceite),
        ], 'Orçamento criado com sucesso.', 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $orcamento = Orcamento::doTenant($request->user()->tenant_id)
            ->with(['paciente', 'dentista', 'financiamentos'])
            ->find($id);

        if (!$orcamento) {
            return $this->failure('Orçamento não encontrado.', 404);
        }

        return $this->success([
            'orcamento' => $orcamento,
        ], 'Orçamento encontrado.');
    }

    public function aceitar(string $token): JsonResponse
    {
        $orcamento = Orcamento::where('token_aceite', $token)->first();

        if (!$orcamento) {
            return $this->failure('Orçamento não encontrado.', 404);
        }

        if ($orcamento->status !== 'pendente') {
            return $this->failure('Este orçamento não está pendente de aceite.', 422);
        }

        if ($orcamento->validade->isPast()) {
            $orcamento->update(['status' => 'expirado']);

            return $this->failure('Este orçamento está expirado.', 422);
        }

        DB::transaction(function () use ($orcamento) {
            $orcamento->update([
                'status' => 'aceito',
                'aceito_em' => now(),
            ]);

            $parcelas = max(1, (int) $orcamento->parcelamento);
            $valorFinal = (float) $orcamento->valor_final;
            $valorParcela = round($valorFinal / $parcelas, 2);

            for ($i = 1; $i <= $parcelas; $i++) {
                $valor = $i === $parcelas
                    ? round($valorFinal - ($valorParcela * ($parcelas - 1)), 2)
                    : $valorParcela;
                $vencimento = today()->addMonthsNoOverflow($i - 1);

                Transacao::create([
                    'tenant_id' => $orcamento->tenant_id,
                    'paciente_id' => $orcamento->paciente_id,
                    'tipo' => 'receita',
                    'categoria' => 'consulta',
                    'descricao' => "Parcela {$i}/{$parcelas} - Orçamento #{$orcamento->id}",
                    'valor' => $valor,
                    'vencimento' => $vencimento,
                    'data_vencimento' => $vencimento,
                    'status' => 'pendente',
                ]);
            }
        });

        return $this->success([
            'orcamento' => $orcamento->fresh(['paciente', 'dentista']),
        ], 'Orçamento aceito com sucesso.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $orcamento = Orcamento::doTenant($request->user()->tenant_id)->find($id);

        if (!$orcamento) {
            return $this->failure('Orçamento não encontrado.', 404);
        }

        $orcamento->delete();

        return $this->success([], 'Orçamento removido com sucesso.');
    }

    public function simularFinanciamento(SimularFinanciamentoRequest $request, FinanciamentoService $service, string $token): JsonResponse
    {
        $orcamento = Orcamento::where('token_aceite', $token)->first();

        if (!$orcamento) {
            return $this->failure('Orçamento não encontrado.', 404);
        }

        $opcoes = $service->simularParcelas((float) $orcamento->valor_final, $request->validated('cpf'));

        return $this->success([
            'orcamento_id' => $orcamento->id,
            'opcoes' => $opcoes,
        ], 'Simulação de financiamento gerada com sucesso.');
    }

    public function contratarFinanciamento(ContratarFinanciamentoRequest $request, FinanciamentoService $service, string $token): JsonResponse
    {
        $orcamento = Orcamento::where('token_aceite', $token)->first();

        if (!$orcamento) {
            return $this->failure('Orçamento não encontrado.', 404);
        }

        $validated = $request->validated();
        $contrato = $service->criarContrato($orcamento->id, $validated['opcao_escolhida'], $validated['cpf']);

        $financiamento = Financiamento::create([
            'tenant_id' => $orcamento->tenant_id,
            'paciente_id' => $orcamento->paciente_id,
            'orcamento_id' => $orcamento->id,
            'contrato_id_parceiro' => $contrato['contrato_id'] ?? ('local-' . uniqid()),
            'valor_financiado' => $orcamento->valor_final,
            'parcelas' => $validated['opcao_escolhida']['parcelas'],
            'valor_parcela' => $validated['opcao_escolhida']['valor_parcela'],
            'taxa_juros' => $validated['opcao_escolhida']['taxa_juros'] ?? 0,
            'comissao_saas' => $contrato['comissao_saas'] ?? 0,
            'status' => 'contrato_enviado',
            'link_assinatura' => $contrato['link_assinatura'] ?? null,
        ]);

        return $this->success([
            'financiamento' => $financiamento,
            'link_assinatura' => $financiamento->link_assinatura,
        ], 'Contrato de financiamento criado com sucesso.', 201);
    }
}
