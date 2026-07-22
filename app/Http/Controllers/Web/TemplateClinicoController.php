<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TemplateClinico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TemplateClinicoController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() || $user?->role === 'dentista', 403);

        $validated = $request->validate([
            'tipo' => ['required', 'string', Rule::in(array_keys(TemplateClinico::TIPOS))],
            'especialidade' => 'nullable|string|max:255',
            'titulo' => 'required|string|max:255',
            'conteudo' => 'required|string',
            'ativo' => 'nullable|boolean',
        ]);

        TemplateClinico::create([
            'tenant_id' => $user->tenant_id,
            'profissional_id' => $user->id,
            'ativo' => $request->boolean('ativo', true),
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'templates'])
            ->with('success', 'Modelo de documento clínico cadastrado com sucesso!');
    }

    public function update(Request $request, TemplateClinico $template)
    {
        $user = Auth::user();
        abort_unless($template->tenant_id === $user->tenant_id, 403);

        $validated = $request->validate([
            'tipo' => ['required', 'string', Rule::in(array_keys(TemplateClinico::TIPOS))],
            'especialidade' => 'nullable|string|max:255',
            'titulo' => 'required|string|max:255',
            'conteudo' => 'required|string',
            'ativo' => 'nullable|boolean',
        ]);

        $template->update([
            'ativo' => $request->boolean('ativo', $template->ativo),
            ...$validated,
        ]);

        return redirect()
            ->route('configuracoes.index', ['tab' => 'templates'])
            ->with('success', 'Modelo de documento clínico atualizado com sucesso!');
    }

    public function destroy(TemplateClinico $template)
    {
        $user = Auth::user();
        abort_unless($template->tenant_id === $user->tenant_id, 403);

        $template->delete();

        return redirect()
            ->route('configuracoes.index', ['tab' => 'templates'])
            ->with('success', 'Modelo de documento clínico removido com sucesso!');
    }
}
