<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Consulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PublicConfirmationController extends Controller
{
    public function show(string $token, Request $request)
    {
        $consulta = Consulta::with(['paciente', 'tenant', 'profissional', 'tipoConsulta'])
            ->where('token_confirmacao', $token)
            ->firstOrFail();

        // Se o usuário passou um parâmetro de ação na URL (ex: pelo e-mail)
        $acao = $request->query('acao');
        if (in_array($acao, ['confirmar', 'cancelar'], true)) {
            $this->processarAcao($consulta, $acao);
            return redirect()->route('agenda.confirmacao', ['token' => $token]);
        }

        return view('agenda.confirmacao', compact('consulta'));
    }

    public function confirm(string $token, Request $request)
    {
        $consulta = Consulta::with(['paciente', 'tenant', 'profissional', 'tipoConsulta'])
            ->where('token_confirmacao', $token)
            ->firstOrFail();

        $acao = $request->input('acao');
        if (!in_array($acao, ['confirmar', 'cancelar'], true)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Ação inválida.'], 400);
            }
            return redirect()->back()->with('error', 'Ação inválida.');
        }

        $this->processarAcao($consulta, $acao);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $acao === 'confirmar' ? 'Consulta confirmada com sucesso!' : 'Consulta cancelada com sucesso.',
                'status' => $consulta->status,
            ]);
        }

        $mensagem = $acao === 'confirmar' ? 'Consulta confirmada com sucesso!' : 'Consulta cancelada com sucesso.';
        return redirect()->back()->with('success', $mensagem);
    }

    private function processarAcao(Consulta $consulta, string $acao): void
    {
        if ($acao === 'confirmar') {
            // Aceita agendado ou agendada
            $consulta->status = 'confirmada';
            $consulta->save();

            AuditLog::create([
                'tenant_id' => $consulta->tenant_id,
                'user_id' => null,
                'acao' => 'confirmacao_paciente',
                'entidade' => 'Consulta',
                'entidade_id' => $consulta->id,
                'paciente_id' => $consulta->paciente_id,
                'detalhes' => "Consulta confirmada pelo paciente através do link público.",
            ]);

            Log::info("Consulta #{$consulta->id} confirmada pelo paciente.");
        } elseif ($acao === 'cancelar') {
            $consulta->status = 'cancelada';
            $consulta->save();

            AuditLog::create([
                'tenant_id' => $consulta->tenant_id,
                'user_id' => null,
                'acao' => 'cancelamento_paciente',
                'entidade' => 'Consulta',
                'entidade_id' => $consulta->id,
                'paciente_id' => $consulta->paciente_id,
                'detalhes' => "Consulta cancelada pelo paciente através do link público.",
            ]);

            Log::info("Consulta #{$consulta->id} cancelada pelo paciente.");
        }
    }
}
