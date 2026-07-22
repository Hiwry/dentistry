<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracaoDoenca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConfiguracaoDoencaController extends Controller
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
                Rule::unique('configuracoes_doencas', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->whereNull('deleted_at'),
            ],
            'descricao' => 'nullable|string',
            'cuidados_odontologicos' => 'nullable|string',
            'contraindicacoes' => 'nullable|string',
            'alerta_clinico_grau' => 'required|string|in:baixo,medio,alto,critico',
        ]);

        ConfiguracaoDoenca::create([
            'tenant_id' => $user->tenant_id,
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'doencas'])
            ->with('success', 'Doença cadastrada com sucesso!');
    }

    public function update(Request $request, ConfiguracaoDoenca $doenca)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $doenca->tenant_id === $user->tenant_id, 403);

        $validated = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('configuracoes_doencas', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->ignore($doenca->id)
                    ->whereNull('deleted_at'),
            ],
            'descricao' => 'nullable|string',
            'cuidados_odontologicos' => 'nullable|string',
            'contraindicacoes' => 'nullable|string',
            'alerta_clinico_grau' => 'required|string|in:baixo,medio,alto,critico',
        ]);

        $doenca->update($validated);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'doencas'])
            ->with('success', 'Doença atualizada com sucesso!');
    }

    public function destroy(ConfiguracaoDoenca $doenca)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $doenca->tenant_id === $user->tenant_id, 403);

        $doenca->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'doencas'])
            ->with('success', 'Doença removida com sucesso!');
    }
}
