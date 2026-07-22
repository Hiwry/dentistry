<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracaoProcedimento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConfiguracaoProcedimentoController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin(), 403);

        $validated = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('configuracoes_procedimentos', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->whereNull('deleted_at'),
            ],
            'codigo_tuss' => 'nullable|string|max:50',
            'valor_sugerido' => 'required|numeric|min:0',
        ]);

        ConfiguracaoProcedimento::create([
            'tenant_id' => $user->tenant_id,
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'procedimentos'])
            ->with('success', 'Procedimento clínico cadastrado com sucesso!');
    }

    public function update(Request $request, ConfiguracaoProcedimento $procedimento)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $procedimento->tenant_id === $user->tenant_id, 403);

        $validated = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('configuracoes_procedimentos', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->ignore($procedimento->id)
                    ->whereNull('deleted_at'),
            ],
            'codigo_tuss' => 'nullable|string|max:50',
            'valor_sugerido' => 'required|numeric|min:0',
        ]);

        $procedimento->update($validated);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'procedimentos'])
            ->with('success', 'Procedimento clínico atualizado com sucesso!');
    }

    public function destroy(ConfiguracaoProcedimento $procedimento)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $procedimento->tenant_id === $user->tenant_id, 403);

        $procedimento->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'procedimentos'])
            ->with('success', 'Procedimento clínico removido com sucesso!');
    }
}
