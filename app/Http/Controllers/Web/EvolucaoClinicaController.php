<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AtendimentoRegistro;
use App\Models\Consulta;
use App\Models\AuditLog;
use App\Models\ProcedimentoRealizado;
use App\Models\AnexoClinico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EvolucaoClinicaController extends Controller
{
    /**
     * List all clinical evolutions for a patient (via consultation).
     */
    public function index(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $evolucoes = AtendimentoRegistro::where('tenant_id', $tenantId)
            ->where('paciente_id', $consulta->paciente_id)
            ->where('status', 'finalizado')
            ->with(['consulta.profissional', 'consulta.tipoConsulta', 'profissional'])
            ->orderByDesc('finalizado_em')
            ->get()
            ->map(function ($reg) use ($tenantId) {
                $procedimentos = ProcedimentoRealizado::where('tenant_id', $tenantId)
                    ->where('consulta_id', $reg->consulta_id)
                    ->with('planoItem')
                    ->get();

                $anexos = AnexoClinico::where('tenant_id', $tenantId)
                    ->where('consulta_id', $reg->consulta_id)
                    ->get();

                return [
                    'id' => $reg->id,
                    'consulta_id' => $reg->consulta_id,
                    'data' => $reg->finalizado_em?->format('d/m/Y'),
                    'hora' => $reg->finalizado_em?->format('H:i'),
                    'data_iso' => $reg->finalizado_em?->toIso8601String(),
                    'profissional' => $reg->profissional?->name ?? $reg->consulta?->profissional?->name ?? 'Dentista',
                    'tipo_consulta' => $reg->consulta?->tipoConsulta?->nome ?? 'Consulta',
                    'queixa_principal' => $reg->queixa_principal,
                    'exame_clinico' => $reg->exame_clinico,
                    'diagnostico' => $reg->diagnostico,
                    'conduta_realizada' => $reg->conduta_realizada,
                    'notas_clinicas' => $reg->notas_clinicas,
                    'orientacoes_paciente' => $reg->orientacoes_paciente,
                    'dente_regiao' => $reg->dente_regiao,
                    'materiais_utilizados' => $reg->materiais_utilizados,
                    'anestesico' => $reg->anestesico,
                    'intercorrencias' => $reg->intercorrencias,
                    'is_locked' => $reg->isLocked(),
                    'lock_label' => $reg->lockLabel(),
                    'procedimentos' => $procedimentos->map(fn($p) => [
                        'id' => $p->id,
                        'procedimento' => $p->procedimento,
                        'dente_regiao' => $p->dente_regiao,
                        'valor' => 'R$ ' . number_format($p->valor, 2, ',', '.'),
                        'plano_item' => $p->planoItem ? $p->planoItem->procedimento : null,
                        'plano_item_id' => $p->plano_item_id,
                        'notas_evolucao' => $p->notas_evolucao,
                    ]),
                    'anexos' => $anexos->map(fn($a) => [
                        'id' => $a->id,
                        'nome_original' => $a->nome_original,
                        'categoria' => $a->categoria,
                        'caminho' => asset('storage/' . $a->caminho),
                        'is_image' => in_array(strtolower(pathinfo($a->nome_original, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif']),
                    ]),
                ];
            });

        return response()->json([
            'success' => true,
            'evolucoes' => $evolucoes,
        ]);
    }

    /**
     * Update a clinical evolution (only if not locked).
     */
    public function update(Request $request, AtendimentoRegistro $registro)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($registro->tenant_id === $tenantId, 404);

        // Enforce 24-hour immutability
        if ($registro->isLocked()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta evolução está bloqueada. Registros finalizados há mais de 24 horas não podem ser editados.',
            ], 403);
        }

        $v = $request->validate([
            'notas_clinicas' => 'nullable|string|max:10000',
            'conduta_realizada' => 'nullable|string|max:5000',
            'orientacoes_paciente' => 'nullable|string|max:5000',
            'intercorrencias' => 'nullable|string|max:5000',
        ]);

        // Audit: capture old values
        $oldValues = [
            'notas_clinicas' => $registro->notas_clinicas,
            'conduta_realizada' => $registro->conduta_realizada,
            'orientacoes_paciente' => $registro->orientacoes_paciente,
            'intercorrencias' => $registro->intercorrencias,
        ];

        $registro->update($v);

        // Audit log with old/new values
        AuditLog::registrar('edicao', 'AtendimentoRegistro', $registro->id, [
            'paciente_id' => $registro->paciente_id,
            'detalhes' => 'Evolução clínica editada retroativamente (dentro do prazo de 24h).',
            'campos_alterados' => collect($v)->filter(fn($val, $key) => $val !== $oldValues[$key])->keys()->all(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Evolução atualizada com sucesso.',
            'registro' => $registro->fresh(),
        ]);
    }
}
