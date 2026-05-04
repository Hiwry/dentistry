<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\DocumentoClinico;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentoClinicoController extends Controller
{
    public function store(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $v = $request->validate([
            'tipo' => 'required|in:' . implode(',', array_keys(DocumentoClinico::TIPOS)),
            'titulo' => 'nullable|string|max:255',
            'conteudo' => 'nullable|string|max:50000',
        ]);

        $paciente = $consulta->paciente;
        $profissional = $consulta->profissional;

        $titulo = $v['titulo'] ?: (DocumentoClinico::TIPOS[$v['tipo']] ?? 'Documento') . ' - ' . ($paciente?->nome ?? 'Paciente');

        $doc = DocumentoClinico::create([
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'consulta_id' => $consulta->id,
            'profissional_id' => Auth::id(),
            'tipo' => $v['tipo'],
            'titulo' => $titulo,
            'conteudo' => $v['conteudo'] ?? $this->gerarTemplate($v['tipo'], $paciente, $profissional),
            'status' => 'rascunho',
        ]);
        
        // Audit event: Criação de Documento
        AuditLog::registrar('criacao', 'DocumentoClinico', $doc->id, [
            'paciente_id' => $consulta->paciente_id,
            'detalhes' => "Documento clínico criado: {$titulo} (Tipo: {$v['tipo']})"
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'documento' => $doc]);
        }

        return back()->with('success', 'Documento criado.');
    }

    public function update(Request $request, Consulta $consulta, DocumentoClinico $documento)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $documento->tenant_id === $tenantId, 404);

        $v = $request->validate([
            'conteudo' => 'nullable|string|max:50000',
            'status' => 'nullable|in:rascunho,emitido,assinado,cancelado',
            'assinatura_paciente' => 'nullable|string',
            'assinatura_profissional' => 'nullable|string',
        ]);

        if (isset($v['status']) && $v['status'] === 'assinado') {
            $v['assinado_em'] = now();
        }

        $documento->update($v);

        // Audit event: Edição/Assinatura de Documento
        $acao = (isset($v['status']) && $v['status'] === 'assinado') ? 'finalizacao' : 'edicao';
        AuditLog::registrar($acao, 'DocumentoClinico', $documento->id, [
            'paciente_id' => $consulta->paciente_id,
            'detalhes' => "Documento clínico atualizado/assinado: {$documento->titulo}. Novo status: " . ($v['status'] ?? $documento->status)
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'documento' => $documento->fresh()]);
        }

        return back()->with('success', 'Documento atualizado.');
    }

    private function gerarTemplate(string $tipo, $paciente, $profissional): string
    {
        $nome = $paciente?->nome ?? '_______________';
        $cpf = $paciente?->cpf ?? '_______________';
        $prof = $profissional?->name ?? '_______________';
        $data = now()->format('d/m/Y');

        return match ($tipo) {
            'receita' => "RECEITA ODONTOLÓGICA\n\nPaciente: {$nome}\nCPF: {$cpf}\nData: {$data}\n\nPrescrição:\n\n\n\n{$prof}\nCirurgião(ã)-Dentista\nCRO:",
            'atestado' => "ATESTADO ODONTOLÓGICO\n\nAtesto para os devidos fins que {$nome}, CPF {$cpf}, esteve sob meus cuidados profissionais na data de {$data}, necessitando de afastamento de suas atividades por ___ dia(s).\n\n{$prof}\nCirurgião(ã)-Dentista\nCRO:",
            'declaracao' => "DECLARAÇÃO DE COMPARECIMENTO\n\nDeclaro que {$nome}, CPF {$cpf}, compareceu a esta clínica na data de {$data}, das ___:___ às ___:___, para atendimento odontológico.\n\n{$prof}\nCirurgião(ã)-Dentista\nCRO:",
            'exame' => "SOLICITAÇÃO DE EXAME\n\nPaciente: {$nome}\nCPF: {$cpf}\nData: {$data}\n\nSolicito:\n\n\nJustificativa clínica:\n\n\n{$prof}\nCirurgião(ã)-Dentista\nCRO:",
            'consentimento' => "TERMO DE CONSENTIMENTO INFORMADO\n\nEu, {$nome}, CPF {$cpf}, declaro que fui informado(a) sobre o procedimento proposto, seus riscos, benefícios e alternativas. Consinto livremente com a realização do tratamento.\n\nData: {$data}\n\nAssinatura do paciente: _______________\n\n{$prof}\nCirurgião(ã)-Dentista\nCRO:",
            default => "DOCUMENTO CLÍNICO\n\nPaciente: {$nome}\nCPF: {$cpf}\nData: {$data}\n\n\n\n{$prof}\nCirurgião(ã)-Dentista\nCRO:",
        };
    }
}
