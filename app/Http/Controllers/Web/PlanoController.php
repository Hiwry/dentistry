<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PlanoController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin(), 403);

        $validated = $this->validatePlan($request, $user->tenant_id);

        Plano::create([
            'tenant_id' => $user->tenant_id,
            'ativo' => $request->boolean('ativo', true),
            'valor' => $validated['valor'] ?? 0,
            'itens_inclusos' => $this->parseIncludedItems($validated['itens_inclusos'] ?? ''),
            ...collect($validated)->except(['valor', 'itens_inclusos'])->all(),
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'planos'])
            ->with('success', 'Plano cadastrado com sucesso!');
    }

    public function update(Request $request, Plano $plano)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $plano->tenant_id === $user->tenant_id, 403);

        $validated = $this->validatePlan($request, $user->tenant_id, $plano->id);

        $plano->update([
            'ativo' => $request->boolean('ativo'),
            'valor' => $validated['valor'] ?? 0,
            'itens_inclusos' => $this->parseIncludedItems($validated['itens_inclusos'] ?? ''),
            ...collect($validated)->except(['valor', 'itens_inclusos'])->all(),
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'planos'])
            ->with('success', 'Plano atualizado com sucesso!');
    }

    public function destroy(Plano $plano)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $plano->tenant_id === $user->tenant_id, 403);

        $plano->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'planos'])
            ->with('success', 'Plano removido com sucesso!');
    }

    private function validatePlan(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        $uniqueName = Rule::unique('planos', 'nome')
            ->where(fn ($query) => $query->where('tenant_id', $tenantId)->whereNull('deleted_at'));

        if ($ignoreId) {
            $uniqueName->ignore($ignoreId);
        }

        return $request->validate([
            'nome' => ['required', 'string', 'max:120', $uniqueName],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'valor' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'recorrencia' => ['required', Rule::in(array_keys(Plano::RECORRENCIAS))],
            'itens_inclusos' => ['nullable', 'string', 'max:3000'],
        ]);
    }

    private function parseIncludedItems(string $items): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $items))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
