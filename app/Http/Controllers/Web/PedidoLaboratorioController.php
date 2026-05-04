<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PedidoLaboratorio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PedidoLaboratorioController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'consulta_id' => 'required|exists:consultas,id',
            'paciente_id' => 'required|exists:pacientes,id',
            'tipo_trabalho' => 'required|string|max:255',
            'dente_regiao' => 'nullable|string|max:255',
            'cor' => 'nullable|string|max:50',
            'material' => 'nullable|string|max:255',
            'laboratorio' => 'nullable|string|max:255',
            'data_prevista' => 'nullable|date',
            'custo' => 'nullable|numeric',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        $pedido = PedidoLaboratorio::create([
            'tenant_id' => Auth::user()->tenant_id,
            'profissional_id' => Auth::id(),
            'status' => 'pendente',
            'data_envio' => now(),
            ...$validated
        ]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Pedido de laboratório criado.']);
        }

        return back()->with('success', 'Pedido de laboratório criado com sucesso.');
    }
}
