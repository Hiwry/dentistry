<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Consulta;
use App\Models\PlanoTratamentoItem;
use App\Models\ProcedimentoRealizado;
use App\Models\Transacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProcedimentoRealizadoController extends Controller
{
    public function store(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $v = $request->validate([
            'procedimento' => 'required|string|max:255',
            'dente_regiao' => 'nullable|string|max:100',
            'codigo_tuss' => 'nullable|string|max:20',
            'quantidade' => 'nullable|integer|min:1',
            'materiais' => 'nullable|string|max:2000',
            'valor' => 'nullable|numeric|min:0',
            'plano_item_id' => 'nullable|integer|exists:plano_tratamento_itens,id',
            'orcamento_id' => 'nullable|integer|exists:orcamentos,id',
            'notas_evolucao' => 'nullable|string|max:5000',
            'anexos_ids' => 'nullable|array',
            'anexos_ids.*' => 'integer',
        ]);

        $proc = ProcedimentoRealizado::create(array_merge($v, [
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'consulta_id' => $consulta->id,
            'profissional_id' => $consulta->profissional_id,
        ]));

        // === Sync with Plano de Tratamento ===
        $syncInfo = null;
        if (!empty($v['plano_item_id'])) {
            $syncInfo = $this->syncPlanoItem($v['plano_item_id'], $tenantId, $consulta);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'procedimento' => $proc,
                'sync' => $syncInfo,
            ]);
        }

        return back()->with('success', 'Procedimento registrado.' . ($syncInfo ? ' Plano atualizado automaticamente.' : ''));
    }

    public function destroy(Request $request, Consulta $consulta, ProcedimentoRealizado $procedimento)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $procedimento->tenant_id === $tenantId, 404);

        $planoItemId = $procedimento->plano_item_id;

        $procedimento->delete();

        // Reverse sync: decrement session count on plan item
        $syncInfo = null;
        if ($planoItemId) {
            $syncInfo = $this->reverseSyncPlanoItem($planoItemId, $tenantId);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'sync' => $syncInfo,
            ]);
        }

        return back()->with('success', 'Procedimento removido.' . ($syncInfo ? ' Plano atualizado automaticamente.' : ''));
    }

    /**
     * Sync plan item: increment sessions, update status.
     */
    private function syncPlanoItem(int $planoItemId, int $tenantId, Consulta $consulta): ?array
    {
        $item = PlanoTratamentoItem::where('tenant_id', $tenantId)->find($planoItemId);
        if (!$item) return null;

        $oldStatus = $item->status;
        $item->increment('sessoes_realizadas');
        $item->refresh();

        $newStatus = $oldStatus;
        if ($item->isCompleted()) {
            $newStatus = 'concluido';
            $item->update([
                'status' => 'concluido',
                'concluido_em' => now(),
            ]);
        } elseif (in_array($oldStatus, ['aceito', 'planejado'])) {
            $newStatus = 'em_andamento';
            $item->update(['status' => 'em_andamento']);
        }

        // Audit sync
        if ($oldStatus !== $newStatus) {
            AuditLog::registrar('edicao', 'PlanoTratamentoItem', $item->id, [
                'paciente_id' => $consulta->paciente_id,
                'detalhes' => "Status sincronizado automaticamente: {$oldStatus} → {$newStatus} (sessão {$item->sessoes_realizadas}/{$item->sessoes})",
            ]);
        }

        return [
            'item_id' => $item->id,
            'old_status' => $oldStatus,
            'new_status' => $item->status,
            'sessoes_realizadas' => $item->sessoes_realizadas,
            'sessoes_total' => $item->sessoes,
            'progress' => $item->progressPercent(),
            'completed' => $item->isCompleted(),
        ];
    }

    /**
     * Reverse sync when a procedure is deleted.
     */
    private function reverseSyncPlanoItem(int $planoItemId, int $tenantId): ?array
    {
        $item = PlanoTratamentoItem::where('tenant_id', $tenantId)->find($planoItemId);
        if (!$item || $item->sessoes_realizadas <= 0) return null;

        $oldStatus = $item->status;
        $item->decrement('sessoes_realizadas');
        $item->refresh();

        // Revert status if needed
        if ($oldStatus === 'concluido' && !$item->isCompleted()) {
            $item->update([
                'status' => 'em_andamento',
                'concluido_em' => null,
            ]);
        } elseif ($item->sessoes_realizadas === 0 && $oldStatus === 'em_andamento') {
            $item->update(['status' => 'aceito']);
        }

        return [
            'item_id' => $item->id,
            'old_status' => $oldStatus,
            'new_status' => $item->status,
            'sessoes_realizadas' => $item->sessoes_realizadas,
        ];
    }

    public function registrarPagamento(Request $request, Consulta $consulta, ProcedimentoRealizado $procedimento)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $procedimento->tenant_id === $tenantId, 404);

        $request->validate([
            'forma_pagamento' => 'required|string|in:dinheiro,pix,cartao_credito,cartao_debito,boleto,convenio',
        ]);

        $procedimento->update([
            'status_financeiro' => 'pago'
        ]);

        $transacao = Transacao::create([
            'tenant_id' => $tenantId,
            'paciente_id' => $procedimento->paciente_id,
            'consulta_id' => $procedimento->consulta_id,
            'tipo' => 'entrada',
            'categoria' => 'Procedimento Clínico',
            'descricao' => "Recebimento: " . $procedimento->procedimento . ($procedimento->dente_regiao ? " (Dente {$procedimento->dente_regiao})" : ""),
            'valor' => $procedimento->valor,
            'data_vencimento' => now(),
            'data_pagamento' => now(),
            'status' => 'pago',
            'forma_pagamento' => $request->input('forma_pagamento'),
        ]);

        AuditLog::registrar('recebimento', 'ProcedimentoRealizado', $procedimento->id, [
            'paciente_id' => $procedimento->paciente_id,
            'detalhes' => "Pagamento registrado para procedimento: {$procedimento->procedimento} no valor de R$ " . number_format($procedimento->valor, 2, ',', '.') . " via " . ucfirst($request->input('forma_pagamento')),
            'transacao_id' => $transacao->id
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'procedimento' => $procedimento,
                'transacao' => $transacao
            ]);
        }

        return back()->with('success', 'Pagamento do procedimento registrado com sucesso.');
    }
}
