<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Anamnese;
use App\Models\Consulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnamneseAtendimentoController extends Controller
{
    public function save(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $validated = $request->validate([
            'queixa_principal' => 'nullable|string|max:5000',
            'historia_doenca_atual' => 'nullable|string|max:5000',
            'historico_odontologico' => 'nullable|string|max:5000',
            'historico_medico' => 'nullable|string|max:5000',
            'cirurgias_anteriores' => 'nullable|string|max:5000',
            'alergias' => 'nullable|string|max:2000',
            'medicamentos_uso' => 'nullable|string|max:2000',
            'doencas_sistemicas' => 'nullable|array',
            'doencas_sistemicas.*' => 'string|max:255',
            'pressao_arterial' => 'nullable|string|max:20',
            'gravidez' => 'nullable|boolean',
            'fumante' => 'nullable|boolean',
            'habito_alcool' => 'nullable|boolean',
            'habito_bruxismo' => 'nullable|boolean',
            'habito_higiene_oral' => 'nullable|string|in:boa,regular,ruim',
            'dor_localizacao' => 'nullable|string|max:255',
            'dor_intensidade' => 'nullable|string|in:nenhuma,leve,moderada,intensa,insuportavel',
            'dor_duracao' => 'nullable|string|max:255',
            'dor_gatilhos' => 'nullable|string|max:255',
            'ansiedade_fobia' => 'nullable|boolean',
            'risco_sangramento' => 'nullable|boolean',
            'risco_infeccioso' => 'nullable|boolean',
            'profilaxia_antibiotica' => 'nullable|boolean',
            'termo_veracidade' => 'nullable|boolean',
            'observacoes_medicas' => 'nullable|string|max:5000',
        ]);

        $pacienteId = $consulta->paciente_id;

        $anamnese = Anamnese::where('tenant_id', $tenantId)
            ->where('paciente_id', $pacienteId)
            ->first();

        $payload = array_merge($validated, [
            'tenant_id' => $tenantId,
            'paciente_id' => $pacienteId,
            'preenchida_em' => now(),
            'preenchido_por_id' => Auth::id(),
            'gravidez' => $request->boolean('gravidez'),
            'fumante' => $request->boolean('fumante'),
            'habito_alcool' => $request->boolean('habito_alcool'),
            'habito_bruxismo' => $request->boolean('habito_bruxismo'),
            'ansiedade_fobia' => $request->boolean('ansiedade_fobia'),
            'risco_sangramento' => $request->boolean('risco_sangramento'),
            'risco_infeccioso' => $request->boolean('risco_infeccioso'),
            'profilaxia_antibiotica' => $request->boolean('profilaxia_antibiotica'),
            'termo_veracidade' => $request->boolean('termo_veracidade'),
        ]);

        if ($anamnese) {
            $anamnese->update($payload);
        } else {
            $payload['token_publico'] = Anamnese::gerarTokenPublico();
            Anamnese::create($payload);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Anamnese salva com sucesso.']);
        }

        return redirect()
            ->route('atendimento.index', ['consulta_id' => $consulta->id])
            ->with('success', 'Anamnese salva com sucesso.');
    }
}
