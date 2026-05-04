<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\Orcamento;
use App\Models\PlanoTratamentoItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlanoTratamentoController extends Controller
{
    public function store(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $v = $request->validate([
            'procedimento' => 'required|string|max:255',
            'diagnostico' => 'nullable|string|max:500',
            'dente_regiao' => 'nullable|string|max:100',
            'prioridade' => 'nullable|in:baixa,media,alta,urgente',
            'sessoes' => 'nullable|integer|min:1|max:50',
            'valor_estimado' => 'nullable|numeric|min:0',
            'alternativas' => 'nullable|string|max:2000',
            'riscos_beneficios' => 'nullable|string|max:2000',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        $item = PlanoTratamentoItem::create(array_merge($v, [
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'consulta_id' => $consulta->id,
            'profissional_id' => $consulta->profissional_id,
        ]));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'item' => $item]);
        }

        return back()->with('success', 'Item adicionado ao plano de tratamento.');
    }

    public function update(Request $request, Consulta $consulta, PlanoTratamentoItem $item)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $item->tenant_id === $tenantId, 404);

        $v = $request->validate([
            'procedimento' => 'sometimes|string|max:255',
            'diagnostico' => 'nullable|string|max:500',
            'dente_regiao' => 'nullable|string|max:100',
            'prioridade' => 'nullable|in:baixa,media,alta,urgente',
            'sessoes' => 'nullable|integer|min:1|max:50',
            'valor_estimado' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:planejado,aceito,recusado,em_andamento,concluido,cancelado',
            'alternativas' => 'nullable|string|max:2000',
            'riscos_beneficios' => 'nullable|string|max:2000',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        if (isset($v['status']) && $v['status'] === 'aceito' && !$item->aprovado_em) {
            $v['aprovado_em'] = now();
        }

        $item->update($v);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'item' => $item->fresh()]);
        }

        return back()->with('success', 'Item do plano atualizado.');
    }

    public function destroy(Request $request, Consulta $consulta, PlanoTratamentoItem $item)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $item->tenant_id === $tenantId, 404);

        $item->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Item removido do plano.');
    }

    public function gerarOrcamento(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $v = $request->validate([
            'item_ids' => 'required|array|min:1',
            'item_ids.*' => 'integer|exists:plano_tratamento_itens,id',
            'desconto' => 'nullable|numeric|min:0',
            'parcelamento' => 'nullable|integer|min:1|max:24',
            'forma_pagamento' => 'nullable|string|max:30',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        $itens = PlanoTratamentoItem::where('tenant_id', $tenantId)
            ->whereIn('id', $v['item_ids'])
            ->get();

        $orcamentoItens = $itens->map(fn ($i) => [
            'procedimento' => $i->procedimento,
            'dente_regiao' => $i->dente_regiao,
            'quantidade' => $i->sessoes,
            'valor_unitario' => (float) $i->valor_estimado,
            'valor_total' => round((float) $i->valor_estimado * $i->sessoes, 2),
        ])->values()->all();

        $orcamento = new Orcamento([
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'dentista_id' => $consulta->profissional_id,
            'consulta_id' => $consulta->id,
            'itens' => $orcamentoItens,
            'plano_itens_ids' => $v['item_ids'],
            'desconto' => $v['desconto'] ?? 0,
            'parcelamento' => $v['parcelamento'] ?? 1,
            'forma_pagamento' => $v['forma_pagamento'] ?? null,
            'token_aceite' => Orcamento::gerarTokenAceite(),
            'validade' => now()->addDays(30)->toDateString(),
            'observacoes' => $v['observacoes'] ?? null,
        ]);

        $orcamento->calcularTotal();
        $orcamento->save();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'orcamento' => $orcamento, 'url' => route('orcamento.publico', $orcamento->token_aceite)]);
        }

        return back()->with('success', 'Orçamento gerado com sucesso.');
    }
}
