<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Prontuário Clínico - {{ $patient['name'] }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --ink: #1e293b; --muted: #64748b; --accent: #18b8be; }
        body { font-family: 'Inter', system-ui, sans-serif; color: var(--ink); line-height: 1.5; margin: 0; padding: 40px; background: #fff; font-size: 12px; }
        @media print { body { padding: 0; } .no-print { display: none; } }
        
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 30px; }
        .clinic-info h1 { margin: 0; font-size: 1.5rem; letter-spacing: -0.02em; color: var(--accent); }
        .clinic-info p { margin: 4px 0; color: var(--muted); }
        
        .patient-info-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 30px; }
        .info-item span { display: block; font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--muted); margin-bottom: 4px; }
        .info-item strong { font-size: 1rem; color: var(--ink); }

        .section { margin-bottom: 30px; page-break-inside: avoid; }
        .section-title { font-size: 14px; font-weight: 800; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; text-transform: uppercase; letter-spacing: 0.05em; }
        .section-title i { color: var(--accent); }

        .content-grid { display: grid; gap: 15px; }
        .content-item { display: grid; gap: 5px; }
        .content-item label { font-weight: 800; color: var(--muted); font-size: 11px; }
        .content-item div { background: #fff; padding: 10px; border: 1px solid #f1f5f9; border-radius: 8px; min-height: 20px; }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 10px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 10px; text-transform: uppercase; color: var(--muted); }
        td { padding: 10px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }

        .perio-chart { display: grid; grid-template-columns: repeat(16, 1fr); gap: 2px; margin-top: 10px; }
        .perio-tooth { border: 1px solid #e2e8f0; padding: 4px; text-align: center; font-size: 9px; }
        .perio-tooth strong { display: block; margin-bottom: 4px; border-bottom: 1px solid #f1f5f9; }

        .footer { margin-top: 50px; text-align: center; color: var(--muted); font-size: 10px; border-top: 1px solid #e2e8f0; padding-top: 20px; }
        .signature-lines { display: flex; justify-content: space-around; margin-top: 60px; }
        .sig-line { width: 250px; border-top: 1px solid var(--ink); text-align: center; padding-top: 10px; }

        .toolbar-print { position: fixed; top: 20px; right: 20px; background: var(--accent); color: #fff; padding: 10px 20px; border-radius: 99px; cursor: pointer; border: none; font-weight: 800; box-shadow: 0 10px 20px rgba(24,184,190,0.3); display: flex; align-items: center; gap: 8px; z-index: 100; }
    </style>
</head>
<body>
    <button class="toolbar-print no-print" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>

    <div class="header">
        <div class="clinic-info">
            <h1>{{ Auth::user()->tenant->nome ?? 'Clínica Odontológica' }}</h1>
            <p><i class="fas fa-location-dot"></i> {{ Auth::user()->tenant->endereco ?? 'Endereço não configurado' }}</p>
            <p><i class="fas fa-phone"></i> {{ Auth::user()->tenant->telefone ?? 'Telefone não configurado' }}</p>
        </div>
        <div style="text-align: right">
            <div style="font-size: 1.2rem; font-weight: 800">Prontuário Clínico</div>
            <p>Emitido em: {{ now()->format('d/m/Y H:i') }}</p>
        </div>
    </div>

    <div class="patient-info-box">
        <div class="info-item"><span>Paciente</span><strong>{{ $patient['name'] }}</strong></div>
        <div class="info-item"><span>CPF</span><strong>{{ $patient['cpf'] ?? '-' }}</strong></div>
        <div class="info-item"><span>Data de Nasc.</span><strong>{{ $patient['birth_date'] ?? '-' }}</strong></div>
        <div class="info-item"><span>Convênio</span><strong>{{ $patient['plan'] ?? 'Particular' }}</strong></div>
        <div class="info-item"><span>Profissional</span><strong>{{ $selectedConsulta->profissional->name }}</strong></div>
        <div class="info-item"><span>Data do Atendimento</span><strong>{{ $selectedConsulta->data->format('d/m/Y') }}</strong></div>
    </div>

    <div class="section">
        <div class="section-title"><i class="fas fa-notes-medical"></i> Evolução Clínica</div>
        <div class="content-grid">
            <div class="content-item"><label>Queixa Principal</label><div>{{ $registro->queixa_principal ?? 'Não informada' }}</div></div>
            <div class="content-item"><label>Exame Clínico</label><div>{{ $registro->exame_clinico ?? 'Não informado' }}</div></div>
            <div class="content-item"><label>Diagnóstico</label><div>{{ $registro->diagnostico ?? 'Não definido' }}</div></div>
            <div class="content-item"><label>Conduta Realizada</label><div>{{ $registro->conduta_realizada ?? 'Não informada' }}</div></div>
            @if($registro->notas_clinicas)
            <div class="content-item"><label>Notas Adicionais</label><div>{{ $registro->notas_clinicas }}</div></div>
            @endif
        </div>
    </div>

    @if($anamnese)
    <div class="section">
        <div class="section-title"><i class="fas fa-clipboard-list"></i> Anamnese (Resumo)</div>
        <div class="content-grid" style="grid-template-columns: 1fr 1fr">
            <div class="content-item"><label>Alergias</label><div>{{ $anamnese->alergias ?: 'Nenhuma' }}</div></div>
            <div class="content-item"><label>Medicamentos</label><div>{{ $anamnese->medicamentos ?: 'Nenhum' }}</div></div>
            <div class="content-item"><label>Doenças Sistêmicas</label><div>{{ is_array($anamnese->doencas_sistemicas) ? implode(', ', $anamnese->doencas_sistemicas) : ($anamnese->doencas_sistemicas ?: 'Nenhuma') }}</div></div>
            <div class="content-item"><label>Histórico Médico</label><div>{{ $anamnese->historico_medico ?: 'Sem observações' }}</div></div>
        </div>
    </div>
    @endif

    <div class="section">
        <div class="section-title"><i class="fas fa-list-check"></i> Procedimentos Realizados</div>
        <table>
            <thead><tr><th>Procedimento</th><th>Dente/Região</th><th>Valor</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($procedimentosRealizados as $proc)
                <tr>
                    <td><strong>{{ $proc->procedimento }}</strong></td>
                    <td>{{ $proc->dente_regiao ?: '-' }}</td>
                    <td>R$ {{ number_format($proc->valor, 2, ',', '.') }}</td>
                    <td>{{ ucfirst($proc->status_financeiro) }}</td>
                </tr>
                @empty
                <tr><td colspan="4">Nenhum procedimento registrado nesta consulta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($periodontograma && $periodontograma->dados)
    <div class="section">
        <div class="section-title"><i class="fas fa-chart-line"></i> Periodontograma</div>
        <div class="perio-chart">
            @foreach($periodontograma->dados as $tooth => $d)
            <div class="perio-tooth">
                <strong>{{ $tooth }}</strong>
                {{ implode('|', array_slice($d['vals'], 0, 3)) }}<br>
                {{ implode('|', array_slice($d['vals'], 3, 3)) }}<br>
                @if($d['bleed']) <i class="fas fa-droplet" style="color:red"></i> @endif
                @if($d['plaque']) <i class="fas fa-circle" style="color:gray"></i> @endif
            </div>
            @endforeach
        </div>
        @if($periodontograma->observacoes)
        <div style="margin-top: 10px; font-size: 10px; color: var(--muted)"><strong>Obs Perio:</strong> {{ $periodontograma->observacoes }}</div>
        @endif
    </div>
    @endif

    <div class="signature-lines">
        <div class="sig-line">
            @if($registro->assinatura_profissional)
                <img src="{{ $registro->assinatura_profissional }}" style="height: 60px; margin-bottom: -10px"><br>
            @endif
            <strong>{{ $selectedConsulta->profissional->name }}</strong><br>
            {{ $selectedConsulta->profissional->conselho ?? 'CRO' }}: {{ $selectedConsulta->profissional->conselho_numero ?? '-' }}
        </div>
        <div class="sig-line">
            @if($registro->assinatura_paciente)
                <img src="{{ $registro->assinatura_paciente }}" style="height: 60px; margin-bottom: -10px"><br>
            @endif
            <strong>{{ $patient['name'] }}</strong><br>
            Paciente / Responsável
        </div>
    </div>

    <div class="footer">
        Este documento é um registro clínico gerado pelo sistema Hiwry Dental Clinic.
        A validade deste prontuário está sujeita à assinatura manual ou digital dos envolvidos.
    </div>
</body>
</html>
