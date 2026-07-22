<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracaoMedicamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConfiguracaoMedicamentoController extends Controller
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
                Rule::unique('configuracoes_medicamentos', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->whereNull('deleted_at'),
            ],
            'principio_ativo' => 'nullable|string|max:255',
            'doencas' => 'nullable|array',
            'doencas.*' => [
                'required',
                Rule::exists('configuracoes_doencas', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->whereNull('deleted_at'),
            ],
        ]);

        $medicamento = ConfiguracaoMedicamento::create([
            'tenant_id' => $user->tenant_id,
            'nome' => $validated['nome'],
            'principio_ativo' => $validated['principio_ativo'],
        ]);

        if (!empty($validated['doencas'])) {
            $medicamento->doencasRelacionadas()->sync($validated['doencas']);
        }

        return redirect()
            ->route('configuracoes.index', ['tab' => 'medicamentos'])
            ->with('success', 'Medicamento cadastrado com sucesso!');
    }

    public function update(Request $request, ConfiguracaoMedicamento $medicamento)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $medicamento->tenant_id === $user->tenant_id, 403);

        $validated = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('configuracoes_medicamentos', 'nome')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->ignore($medicamento->id)
                    ->whereNull('deleted_at'),
            ],
            'principio_ativo' => 'nullable|string|max:255',
            'doencas' => 'nullable|array',
            'doencas.*' => [
                'required',
                Rule::exists('configuracoes_doencas', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $user->tenant_id))
                    ->whereNull('deleted_at'),
            ],
        ]);

        $medicamento->update([
            'nome' => $validated['nome'],
            'principio_ativo' => $validated['principio_ativo'],
        ]);

        $medicamento->doencasRelacionadas()->sync($validated['doencas'] ?? []);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'medicamentos'])
            ->with('success', 'Medicamento atualizado com sucesso!');
    }

    public function destroy(ConfiguracaoMedicamento $medicamento)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $medicamento->tenant_id === $user->tenant_id, 403);

        $medicamento->doencasRelacionadas()->detach();
        $medicamento->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'medicamentos'])
            ->with('success', 'Medicamento removido com sucesso!');
    }
}
