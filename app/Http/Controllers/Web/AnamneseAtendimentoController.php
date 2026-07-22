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
            'doencas_sistemicas.*' => 'nullable',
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

            // Infantil
            'habito_chupeta' => 'nullable|boolean',
            'habito_mamadeira' => 'nullable|boolean',
            'habito_succao_digital' => 'nullable|boolean',
            'historico_pediatrico' => 'nullable|string|max:5000',
            'tipo_denticao' => 'nullable|string|max:50',
            'prevencao' => 'nullable|string|max:5000',

            // Idoso
            'uso_protese' => 'nullable|string|max:100',
            'xerostomia' => 'nullable|boolean',
            'mobilidade_dentaria' => 'nullable|boolean',
            'grau_mobilidade' => 'nullable|string|max:50',
            'doencas_cronicas' => 'nullable|string|max:5000',
            'risco_periodontal' => 'nullable|string|max:50',

            // Ortodontico
            'tipo_aparelho' => 'nullable|string|max:100',
            'data_instalacao_aparelho' => 'nullable|date',
            'manutencoes_aparelho' => 'nullable|string|max:5000',
            'elasticos_aparelho' => 'nullable|string|max:5000',
            'quebras_aparelho' => 'nullable|string|max:5000',
            'evolucao_ortodontica' => 'nullable|string|max:5000',
            'previsao_termino_aparelho' => 'nullable|date',
        ]);

        $pacienteId = $consulta->paciente_id;

        $anamnese = Anamnese::where('tenant_id', $tenantId)
            ->where('paciente_id', $pacienteId)
            ->first();

        // Sincronizar as doenças sistêmicas na tabela pivô
        $doencaIds = $request->input('doencas_sistemicas', []);
        $consulta->paciente->doencas()->sync($doencaIds);

        // Preencher doencas_sistemicas com os nomes das doenças para retrocompatibilidade
        $doencasNomes = \App\Models\ConfiguracaoDoenca::whereIn('id', $doencaIds)->pluck('nome')->toArray();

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

            // Booleanos específicos
            'habito_chupeta' => $request->boolean('habito_chupeta'),
            'habito_mamadeira' => $request->boolean('habito_mamadeira'),
            'habito_succao_digital' => $request->boolean('habito_succao_digital'),
            'xerostomia' => $request->boolean('xerostomia'),
            'mobilidade_dentaria' => $request->boolean('mobilidade_dentaria'),
            
            // Array de nomes
            'doencas_sistemicas' => $doencasNomes,
        ]);

        if ($anamnese) {
            $anamnese->update($payload);
        } else {
            $payload['token_publico'] = Anamnese::gerarTokenPublico();
            $anamnese = Anamnese::create($payload);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Anamnese salva com sucesso.']);
        }

        return redirect()
            ->route('atendimento.index', ['consulta_id' => $consulta->id])
            ->with('success', 'Anamnese salva com sucesso.');
    }
}
