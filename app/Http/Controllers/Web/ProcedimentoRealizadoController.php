<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\ProcedimentoRealizado;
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
        ]);

        $proc = ProcedimentoRealizado::create(array_merge($v, [
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'consulta_id' => $consulta->id,
            'profissional_id' => $consulta->profissional_id,
        ]));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'procedimento' => $proc]);
        }

        return back()->with('success', 'Procedimento registrado.');
    }
}
