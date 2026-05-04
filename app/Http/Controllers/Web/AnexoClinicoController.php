<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AnexoClinico;
use App\Models\Consulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnexoClinicoController extends Controller
{
    public function store(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $request->validate([
            'arquivo' => 'required|file|max:10240|mimes:jpg,jpeg,png,gif,webp,pdf,dicom',
            'categoria' => 'nullable|in:' . implode(',', array_keys(AnexoClinico::CATEGORIAS)),
            'dente' => 'nullable|string|max:10',
            'observacoes' => 'nullable|string|max:2000',
        ]);

        $file = $request->file('arquivo');
        $path = $file->store("anexos/{$consulta->paciente_id}", 'public');

        $anexo = AnexoClinico::create([
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'consulta_id' => $consulta->id,
            'categoria' => $request->input('categoria', 'foto_intraoral'),
            'dente' => $request->input('dente'),
            'caminho' => $path,
            'nome_original' => $file->getClientOriginalName(),
            'observacoes' => $request->input('observacoes'),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'anexo' => $anexo]);
        }

        return back()->with('success', 'Anexo enviado com sucesso.');
    }

    public function destroy(Request $request, Consulta $consulta, AnexoClinico $anexo)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $anexo->tenant_id === $tenantId, 404);

        $anexo->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Anexo removido.');
    }
}
