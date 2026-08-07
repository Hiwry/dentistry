<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ConsultaTipo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ConsultaTipoController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin(), 403);

        $validated = $this->validateType($request, $user->tenant_id);

        ConsultaTipo::create([
            'tenant_id' => $user->tenant_id,
            'chave' => ConsultaTipo::makeUniqueKey($user->tenant_id, $validated['nome']),
            'ativo' => $request->boolean('ativo', true),
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'procedimentos'])
            ->with('success', 'Tipo de consulta/exame cadastrado com sucesso!');
    }

    public function update(Request $request, ConsultaTipo $consultaTipo)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $consultaTipo->tenant_id === $user->tenant_id, 403);

        $validated = $this->validateType($request, $user->tenant_id, $consultaTipo->id);

        $consultaTipo->update([
            'chave' => ConsultaTipo::makeUniqueKey($user->tenant_id, $validated['nome'], $consultaTipo->id),
            'ativo' => $request->boolean('ativo'),
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'procedimentos'])
            ->with('success', 'Tipo de consulta/exame atualizado com sucesso!');
    }

    public function destroy(ConsultaTipo $consultaTipo)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() && $consultaTipo->tenant_id === $user->tenant_id, 403);

        $consultaTipo->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'procedimentos'])
            ->with('success', 'Tipo de consulta/exame removido com sucesso!');
    }

    private function validateType(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        $uniqueName = Rule::unique('consulta_tipos', 'nome')
            ->where(fn ($query) => $query->where('tenant_id', $tenantId));

        if ($ignoreId) {
            $uniqueName->ignore($ignoreId);
        }

        return $request->validate([
            'nome' => [
                'required',
                'string',
                'max:120',
                $uniqueName,
            ],
            'categoria' => ['required', Rule::in(array_keys(ConsultaTipo::CATEGORIAS))],
            'duracao_padrao_minutos' => ['required', 'integer', 'min:15', 'max:240'],
            'valor' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
