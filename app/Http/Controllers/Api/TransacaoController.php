<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTransacaoRequest;
use App\Http\Requests\Api\UpdateTransacaoRequest;
use App\Models\Transacao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TransacaoController extends Controller
{
    use RespondsWithApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Transacao::doTenant($request->user()->tenant_id)
            ->with(['paciente', 'consulta'])
            ->orderBy('vencimento');

        foreach (['tipo', 'status', 'paciente_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        if ($request->filled('periodo_inicio')) {
            $query->whereDate('vencimento', '>=', Carbon::parse($request->query('periodo_inicio'))->toDateString());
        }

        if ($request->filled('periodo_fim')) {
            $query->whereDate('vencimento', '<=', Carbon::parse($request->query('periodo_fim'))->toDateString());
        }

        return $this->success([
            'transacoes' => $query->paginate(50),
        ], 'Transações listadas com sucesso.');
    }

    public function store(StoreTransacaoRequest $request): JsonResponse
    {
        $validated = $this->compatibilizarCampos($request->validated());

        $transacao = Transacao::create([
            'tenant_id' => $request->user()->tenant_id,
            'status' => 'pendente',
            ...$validated,
        ]);

        return $this->success([
            'transacao' => $transacao->load(['paciente', 'consulta']),
        ], 'Transação criada com sucesso.', 201);
    }

    public function update(UpdateTransacaoRequest $request, int $id): JsonResponse
    {
        $transacao = Transacao::doTenant($request->user()->tenant_id)->find($id);

        if (!$transacao) {
            return $this->failure('Transação não encontrada.', 404);
        }

        $validated = $this->compatibilizarCampos($request->validated());

        if (($validated['status'] ?? null) === 'pago' && empty($validated['pago_em']) && !$transacao->pago_em) {
            $validated['pago_em'] = today();
            $validated['data_pagamento'] = today();
        }

        $transacao->update($validated);

        return $this->success([
            'transacao' => $transacao->fresh(['paciente', 'consulta']),
        ], 'Transação atualizada com sucesso.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $transacao = Transacao::doTenant($request->user()->tenant_id)->find($id);

        if (!$transacao) {
            return $this->failure('Transação não encontrada.', 404);
        }

        $transacao->delete();

        return $this->success([], 'Transação removida com sucesso.');
    }

    public function resumo(Request $request): JsonResponse
    {
        $inicio = $request->filled('periodo_inicio')
            ? Carbon::parse($request->query('periodo_inicio'))->startOfDay()
            : now()->startOfMonth();
        $fim = $request->filled('periodo_fim')
            ? Carbon::parse($request->query('periodo_fim'))->endOfDay()
            : now()->endOfMonth();

        $base = Transacao::doTenant($request->user()->tenant_id)
            ->whereBetween('vencimento', [$inicio->toDateString(), $fim->toDateString()])
            ->where('status', '!=', 'cancelado');

        $totalReceitas = (float) (clone $base)->where('tipo', 'receita')->sum('valor');
        $totalDespesas = (float) (clone $base)->where('tipo', 'despesa')->sum('valor');
        $inadimplencia = (float) Transacao::doTenant($request->user()->tenant_id)
            ->where('tipo', 'receita')
            ->where('status', 'pendente')
            ->whereDate('vencimento', '<', today())
            ->sum('valor');

        return $this->success([
            'periodo' => [
                'inicio' => $inicio->toDateString(),
                'fim' => $fim->toDateString(),
            ],
            'total_receitas' => round($totalReceitas, 2),
            'total_despesas' => round($totalDespesas, 2),
            'saldo' => round($totalReceitas - $totalDespesas, 2),
            'inadimplencia' => round($inadimplencia, 2),
        ], 'Resumo financeiro gerado com sucesso.');
    }

    private function compatibilizarCampos(array $dados): array
    {
        if (isset($dados['vencimento'])) {
            $dados['data_vencimento'] = $dados['vencimento'];
        }

        if (array_key_exists('pago_em', $dados)) {
            $dados['data_pagamento'] = $dados['pago_em'];
        }

        return $dados;
    }
}
