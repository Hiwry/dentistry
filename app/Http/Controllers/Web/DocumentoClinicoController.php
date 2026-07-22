<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\DocumentoClinico;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Dompdf\Dompdf;
use Dompdf\Options;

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

        $conteudoOriginal = $v['conteudo'] ?? $this->gerarTemplate($v['tipo'], $paciente, $profissional);
        $conteudoProcessado = $this->substituirVariaveis($conteudoOriginal, $paciente, $profissional, $consulta);

        $doc = DocumentoClinico::create([
            'tenant_id' => $tenantId,
            'paciente_id' => $consulta->paciente_id,
            'consulta_id' => $consulta->id,
            'profissional_id' => Auth::id(),
            'tipo' => $v['tipo'],
            'titulo' => $titulo,
            'conteudo' => $conteudoProcessado,
            'status' => 'rascunho',
        ]);
        
        // Audit event: Criação de Documento
        AuditLog::registrar('criacao', 'DocumentoClinico', $doc->id, [
            'paciente_id' => $consulta->paciente_id,
            'detalhes' => "Documento clínico criado: {$titulo} (Tipo: {$v['tipo']})"
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'documento' => $doc]);
        }

        return back()->with('success', 'Documento criado.');
    }

    public function show(Request $request, Consulta $consulta, DocumentoClinico $documento)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $documento->tenant_id === $tenantId, 404);

        return response()->json([
            'success' => true,
            'documento' => [
                'id' => $documento->id,
                'titulo' => $documento->titulo,
                'tipo' => $documento->tipo,
                'tipo_label' => DocumentoClinico::TIPOS[$documento->tipo] ?? $documento->tipo,
                'conteudo' => $documento->conteudo,
                'status' => $documento->status,
                'assinado_em' => $documento->assinado_em?->format('d/m/Y H:i'),
                'profissional' => $documento->profissional?->name ?? 'Dentista',
            ]
        ]);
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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'documento' => $documento->fresh()]);
        }

        return back()->with('success', 'Documento atualizado.');
    }

    public function pdf(Request $request, Consulta $consulta, DocumentoClinico $documento)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId && $documento->tenant_id === $tenantId, 404);

        $paciente = $documento->paciente;
        $profissional = $documento->profissional;
        $tenant = $consulta->tenant;

        // Premium HTML layout for PDF
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <style>
                body {
                    font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
                    color: #2d3748;
                    margin: 40px;
                    line-height: 1.6;
                }
                .header {
                    border-bottom: 2px solid #10b981;
                    padding-bottom: 20px;
                    margin-bottom: 30px;
                }
                .clinic-name {
                    font-size: 24px;
                    font-weight: bold;
                    color: #0f172a;
                    margin: 0;
                }
                .clinic-sub {
                    font-size: 12px;
                    color: #64748b;
                    margin: 2px 0 0 0;
                }
                .title-box {
                    text-align: center;
                    margin: 40px 0;
                }
                .doc-title {
                    font-size: 20px;
                    font-weight: bold;
                    color: #0f172a;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                    margin: 0;
                }
                .patient-info {
                    background-color: #f8fafc;
                    border: 1px solid #e2e8f0;
                    border-radius: 6px;
                    padding: 15px;
                    margin-bottom: 30px;
                    font-size: 13px;
                }
                .info-row {
                    margin-bottom: 6px;
                }
                .info-label {
                    font-weight: bold;
                    color: #475569;
                }
                .content-box {
                    font-size: 15px;
                    white-space: pre-wrap;
                    color: #1e293b;
                    min-height: 250px;
                    margin-bottom: 50px;
                }
                .footer-box {
                    text-align: center;
                    margin-top: 80px;
                }
                .signature-line {
                    width: 250px;
                    border-bottom: 1px solid #cbd5e1;
                    margin: 0 auto 10px auto;
                }
                .prof-name {
                    font-size: 14px;
                    font-weight: bold;
                    color: #0f172a;
                }
                .prof-sub {
                    font-size: 12px;
                    color: #64748b;
                }
                .signed-badge {
                    color: #10b981;
                    font-size: 11px;
                    font-weight: bold;
                    margin-top: 5px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="clinic-name">' . e($tenant?->nome ?? 'Dental Clinic') . '</div>
                <div class="clinic-sub">Telefone: ' . e($tenant?->telefone ?? '_______________') . ' • E-mail: ' . e($tenant?->email ?? '_______________') . '</div>
            </div>

            <div class="title-box">
                <h1 class="doc-title">' . e(DocumentoClinico::TIPOS[$documento->tipo] ?? 'Documento Clínico') . '</h1>
            </div>

            <div class="patient-info">
                <div class="info-row">
                    <span class="info-label">Paciente:</span> ' . e($paciente?->nome ?? '_______________') . '
                </div>
                <div class="info-row">
                    <span class="info-label">CPF:</span> ' . e($paciente?->cpf ?? '_______________') . ' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <span class="info-label">Data:</span> ' . e($documento->created_at->format('d/m/Y')) . '
                </div>
            </div>

            <div class="content-box">' . e($documento->conteudo) . '</div>

            <div class="footer-box">
                <div class="signature-line"></div>
                <div class="prof-name">' . e($profissional?->name ?? '_______________') . '</div>
                <div class="prof-sub">Cirurgião-Dentista</div>
                ' . ($documento->status === 'assinado' ? '<div class="signed-badge">✓ Assinado eletronicamente em ' . $documento->assinado_em->format('d/m/Y H:i') . '</div>' : '') . '
            </div>
        </body>
        </html>
        ';

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->stream($documento->titulo . '.pdf', ['Attachment' => false]);
    }

    private function substituirVariaveis(string $conteudo, $paciente, $profissional, $consulta): string
    {
        $idade = $paciente?->data_nascimento ? $paciente->data_nascimento->age . ' anos' : '_______________';
        $cpf = $paciente?->cpf ?? '_______________';
        $nome = $paciente?->nome ?? '_______________';
        $tel = $paciente?->celular ?? '_______________';
        $email = $paciente?->email ?? '_______________';
        $resp = $paciente?->responsavel_nome ?? '_______________';
        $prof = $profissional?->name ?? '_______________';
        $dataAtual = now()->format('d/m/Y');
        $clinica = $consulta->tenant?->nome ?? 'Clínica Principal';
        $consData = $consulta->data_hora->format('d/m/Y');
        $consHora = $consulta->data_hora->format('H:i');

        $variaveis = [
            '{{paciente_nome}}' => $nome,
            '{{paciente_cpf}}' => $cpf,
            '{{paciente_idade}}' => $idade,
            '{{paciente_telefone}}' => $tel,
            '{{paciente_email}}' => $email,
            '{{responsavel_nome}}' => $resp,
            '{{dentista_nome}}' => $prof,
            '{{data_atual}}' => $dataAtual,
            '{{clinica_nome}}' => $clinica,
            '{{consulta_data}}' => $consData,
            '{{consulta_hora}}' => $consHora,
        ];

        return str_replace(array_keys($variaveis), array_values($variaveis), $conteudo);
    }

    private function gerarTemplate(string $tipo, $paciente, $profissional): string
    {
        $nome = $paciente?->nome ?? '_______________';
        $cpf = $paciente?->cpf ?? '_______________';
        $prof = $profissional?->name ?? '_______________';
        $data = now()->format('d/m/Y');

        return match ($tipo) {
            'receita' => "RECEITA ODONTOLÓGICA\n\nPaciente: {{paciente_nome}}\nCPF: {{paciente_cpf}}\nData: {{data_atual}}\n\nPrescrição:\n\n\n\n{{dentista_nome}}\nCirurgião(ã)-Dentista\nCRO:",
            'atestado' => "ATESTADO ODONTOLÓGICO\n\nAtesto para os devidos fins que {{paciente_nome}}, CPF {{paciente_cpf}}, esteve sob meus cuidados profissionais na data de {{data_atual}}, necessitando de afastamento de suas atividades por ___ dia(s).\n\n{{dentista_nome}}\nCirurgião(ã)-Dentista\nCRO:",
            'declaracao' => "DECLARAÇÃO DE COMPARECIMENTO\n\nDeclaro que {{paciente_nome}}, CPF {{paciente_cpf}}, compareceu a esta clínica na data de {{data_atual}}, das ___:___ às ___:___, para atendimento odontológico.\n\n{{dentista_nome}}\nCirurgião(ã)-Dentista\nCRO:",
            'exame' => "SOLICITAÇÃO DE EXAME\n\nPaciente: {{paciente_nome}}\nCPF: {{paciente_cpf}}\nData: {{data_atual}}\n\nSolicito:\n\n\nJustificativa clínica:\n\n\n{{dentista_nome}}\nCirurgião(ã)-Dentista\nCRO:",
            'consentimento' => "TERMO DE CONSENTIMENTO INFORMADO\n\nEu, {{paciente_nome}}, CPF {{paciente_cpf}}, declaro que fui informado(a) sobre o procedimento proposto, seus riscos, benefícios e alternativas. Consinto livremente com a realização do tratamento.\n\nData: {{data_atual}}\n\nAssinatura do paciente: _______________\n\n{{dentista_nome}}\nCirurgião(ã)-Dentista\nCRO:",
            default => "DOCUMENTO CLÍNICO\n\nPaciente: {{paciente_nome}}\nCPF: {{paciente_cpf}}\nData: {{data_atual}}\n\n\n\n{{dentista_nome}}\nCirurgião(ã)-Dentista\nCRO:",
        };
    }
}
