<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracaoExame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConfiguracaoExameController extends Controller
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
                Rule::unique('configuracoes_exames', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->whereNull('deleted_at'),
            ],
            'descricao' => 'nullable|string',
            'valor' => 'nullable|numeric|min:0',
        ]);

        ConfiguracaoExame::create([
            'tenant_id' => $user->tenant_id,
            'valor' => $validated['valor'] ?? 0.00,
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'exames'])
            ->with('success', 'Tipo de exame cadastrado com sucesso!');
    }

    public function update(Request $request, ConfiguracaoExame $exame)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $exame->tenant_id === $user->tenant_id, 403);

        $validated = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('configuracoes_exames', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->ignore($exame->id)
                    ->whereNull('deleted_at'),
            ],
            'descricao' => 'nullable|string',
            'valor' => 'nullable|numeric|min:0',
        ]);

        $exame->update($validated);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'exames'])
            ->with('success', 'Tipo de exame atualizado com sucesso!');
    }

    public function destroy(ConfiguracaoExame $exame)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $exame->tenant_id === $user->tenant_id, 403);

        $exame->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'exames'])
            ->with('success', 'Tipo de exame removido com sucesso!');
    }
}
