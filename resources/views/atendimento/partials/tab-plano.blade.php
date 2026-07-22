{{-- Plano de Tratamento Tab - Enhanced with progress, sync badges, and evolve actions --}}
<div style="display:grid;gap:20px">
    {{-- Plano do Dia --}}
    <div class="plan-card">
        <div class="section-title">📋 Plano do dia</div>
        <div class="plan-list">
            @foreach($planInputs as $i => $item)
            <div class="plan-item {{ $item['done'] ? 'done' : '' }}">
                <label class="plan-check"><input type="checkbox" name="plano_done[{{ $i }}]" value="1" @checked($item['done']) @disabled($readOnly)><i class="fas fa-check"></i></label>
                <input type="text" class="plan-input" name="plano_text[{{ $i }}]" value="{{ $item['label'] }}" placeholder="Ação do atendimento" @readonly($readOnly)>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Progress Summary Cards --}}
    @if($planoTratamento->count() > 0)
    @php
        $totalItens = $planoTratamento->count();
        $planejados = $planoTratamento->where('status', 'planejado')->count();
        $aceitos = $planoTratamento->where('status', 'aceito')->count();
        $emAndamento = $planoTratamento->where('status', 'em_andamento')->count();
        $concluidos = $planoTratamento->where('status', 'concluido')->count();
        $recusados = $planoTratamento->where('status', 'recusado')->count();
        $progressPercent = $totalItens > 0 ? (int) round(($concluidos / $totalItens) * 100) : 0;
        $totalPrevisto = $planoTratamento->sum('valor_estimado');
        $totalAceito = $planoTratamento->whereIn('status', ['aceito','em_andamento','concluido'])->sum('valor_estimado');
        $totalConcluido = $planoTratamento->where('status', 'concluido')->sum('valor_estimado');
        $totalSessoes = $planoTratamento->sum('sessoes');
        $totalSessoesRealizadas = $planoTratamento->sum('sessoes_realizadas');
        $sessaoPercent = $totalSessoes > 0 ? (int) round(($totalSessoesRealizadas / $totalSessoes) * 100) : 0;
    @endphp
    <div class="plano-summary-cards">
        <div class="plano-summary-card">
            <div class="plano-summary-card-icon" style="background:rgba(99,102,241,0.1);color:#6366f1">
                <svg class="plano-progress-ring" viewBox="0 0 36 36">
                    <path class="plano-ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    <path class="plano-ring-fill" stroke="#6366f1" stroke-dasharray="{{ $progressPercent }}, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    <text x="18" y="20.5" class="plano-ring-text">{{ $progressPercent }}%</text>
                </svg>
            </div>
            <div><strong>{{ $concluidos }}/{{ $totalItens }}</strong><span>Itens concluídos</span></div>
        </div>
        <div class="plano-summary-card">
            <div class="plano-summary-card-icon" style="background:rgba(16,185,129,0.1);color:#10b981"><i class="fas fa-coins"></i></div>
            <div><strong>R$ {{ number_format($totalConcluido, 2, ',', '.') }}</strong><span>de R$ {{ number_format($totalPrevisto, 2, ',', '.') }}</span></div>
        </div>
        <div class="plano-summary-card">
            <div class="plano-summary-card-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b"><i class="fas fa-calendar-check"></i></div>
            <div><strong>{{ $totalSessoesRealizadas }}/{{ $totalSessoes }}</strong><span>Sessões realizadas</span></div>
        </div>
        <div class="plano-summary-card">
            <div class="plano-summary-card-icon" style="background:rgba(59,130,246,0.1);color:#3b82f6"><i class="fas fa-check-double"></i></div>
            <div><strong>R$ {{ number_format($totalAceito, 2, ',', '.') }}</strong><span>Valor aceito</span></div>
        </div>
    </div>
    @endif

    {{-- Plano de Tratamento Completo --}}
    <div class="plan-card">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center">
            <span>🦷 Plano de tratamento</span>
            <div style="display:flex;gap:8px;align-items:center">
                @if(!$readOnly)<button type="button" class="care-button is-small is-primary" onclick="openModal('planoModal')"><i class="fas fa-plus"></i> Adicionar</button>@endif
            </div>
        </div>

        {{-- Filtros de status --}}
        @if($planoTratamento->count() > 0)
        <div class="plano-filters" style="display:flex;gap:6px;flex-wrap:wrap;margin:12px 0 8px">
            <button type="button" class="plano-filter-btn active" data-filter="all" onclick="filterPlano('all',this)">Todos ({{ $planoTratamento->count() }})</button>
            @foreach(['planejado'=>'Planejado','aceito'=>'Aceito','em_andamento'=>'Em andamento','concluido'=>'Concluído','recusado'=>'Recusado'] as $sk=>$sl)
            @php $cnt = $planoTratamento->where('status',$sk)->count(); @endphp
            @if($cnt > 0)<button type="button" class="plano-filter-btn" data-filter="{{ $sk }}" onclick="filterPlano('{{ $sk }}',this)">{{ $sl }} ({{ $cnt }})</button>@endif
            @endforeach
        </div>

        <div style="overflow-x:auto;margin-top:8px">
            <table class="plano-table">
                <thead><tr><th>Procedimento</th><th>Dente</th><th>Prior.</th><th>Progresso</th><th>Valor</th><th>Status</th>@if(!$readOnly)<th style="width:120px">Ações</th>@endif</tr></thead>
                <tbody>
                @foreach($planoTratamento as $pi)
                <tr class="plano-row" data-status="{{ $pi->status }}">
                    <td><strong>{{ $pi->procedimento }}</strong>@if($pi->diagnostico)<br><span style="font-size:.75rem;color:var(--muted)">{{ $pi->diagnostico }}</span>@endif
                    @if($pi->alternativas)<br><span style="font-size:.72rem;color:#7c3aed"><i class="fas fa-code-branch"></i> {{ Str::limit($pi->alternativas,40) }}</span>@endif</td>
                    <td>{{ $pi->dente_regiao ?: '-' }}</td>
                    <td><span class="status-badge {{ $pi->prioridade }}">{{ ucfirst($pi->prioridade) }}</span></td>
                    <td>
                        <div class="plano-session-progress">
                            <div class="plano-session-bar">
                                <div class="plano-session-fill" style="width:{{ $pi->progressPercent() }}%"></div>
                            </div>
                            <span class="plano-session-text">{{ $pi->sessoes_realizadas }}/{{ $pi->sessoes }}</span>
                        </div>
                    </td>
                    <td>R$ {{ number_format($pi->valor_estimado, 2, ',', '.') }}</td>
                    <td>
                        <span class="status-badge {{ $pi->status }}">{{ str_replace('_',' ',ucfirst($pi->status)) }}</span>
                        @if($pi->concluido_em)<br><span style="font-size:.68rem;color:var(--muted)">{{ $pi->concluido_em->format('d/m') }}</span>
                        @elseif($pi->aprovado_em)<br><span style="font-size:.68rem;color:var(--muted)">{{ $pi->aprovado_em->format('d/m') }}</span>@endif
                        @if($pi->sessoes_realizadas > 0 && $pi->status !== 'concluido')
                        <br><span class="plano-sync-badge"><i class="fas fa-sync-alt"></i> Sincronizado</span>
                        @endif
                    </td>
                    @if(!$readOnly)
                    <td>
                        <div style="display:flex;gap:4px;flex-wrap:wrap">
                            @if($pi->status === 'planejado')
                            <button type="button" class="plano-action-btn accept" onclick="updatePlanoStatus({{ $pi->id }},'aceito')" title="Aprovar"><i class="fas fa-check"></i></button>
                            <button type="button" class="plano-action-btn reject" onclick="updatePlanoStatus({{ $pi->id }},'recusado')" title="Recusar"><i class="fas fa-times"></i></button>
                            @elseif($pi->status === 'aceito')
                            <button type="button" class="plano-evolve-btn" onclick="evolveFromPlano({{ $pi->id }},'{{ addslashes($pi->procedimento) }}','{{ $pi->dente_regiao }}',{{ $pi->valor_estimado }},'{{ $pi->codigo_tuss ?? '' }}')" title="Evoluir (registrar procedimento)"><i class="fas fa-play"></i> Evoluir</button>
                            <button type="button" class="plano-action-btn consent" onclick="generateConsent({{ $pi->id }})" title="Gerar Consentimento" style="color:var(--accent-dark); background:rgba(24,184,190,0.1); border-color:var(--accent)"><i class="fas fa-file-signature"></i></button>
                            @elseif($pi->status === 'em_andamento')
                            <button type="button" class="plano-evolve-btn" onclick="evolveFromPlano({{ $pi->id }},'{{ addslashes($pi->procedimento) }}','{{ $pi->dente_regiao }}',{{ $pi->valor_estimado }},'{{ $pi->codigo_tuss ?? '' }}')" title="Evoluir (registrar procedimento)"><i class="fas fa-play"></i> Evoluir</button>
                            @if($pi->isCompleted())
                            <button type="button" class="plano-action-btn complete" onclick="updatePlanoStatus({{ $pi->id }},'concluido')" title="Concluir"><i class="fas fa-check-double"></i></button>
                            @endif
                            @endif
                        </div>
                    </td>
                    @endif
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Resumo do plano --}}
        <div class="plano-summary">
            <div class="plano-summary-item"><span>Total previsto</span><strong>R$ {{ number_format($planoTratamento->sum('valor_estimado'), 2, ',', '.') }}</strong></div>
            <div class="plano-summary-item"><span>Aceito</span><strong style="color:#059669">R$ {{ number_format($planoTratamento->whereIn('status',['aceito','em_andamento','concluido'])->sum('valor_estimado'), 2, ',', '.') }}</strong></div>
            <div class="plano-summary-item"><span>Sessões</span><strong>{{ $totalSessoesRealizadas ?? 0 }}/{{ $totalSessoes ?? $planoTratamento->sum('sessoes') }}</strong></div>
        </div>

        @if(!$readOnly)
        <div style="margin-top:12px;display:flex;gap:8px">
            <button type="button" class="care-button is-small is-secondary" onclick="openModal('orcamentoModal')"><i class="fas fa-file-invoice-dollar"></i> Gerar orçamento</button>
            <button type="button" class="care-button is-small is-secondary" onclick="openModal('labModal')"><i class="fas fa-flask"></i> Pedido Laboratório</button>
        </div>
        @endif
        @else
        <div class="empty-state" style="margin-top:12px"><strong>Nenhum item no plano</strong><span>Adicione procedimentos ao plano de tratamento.</span></div>
        @endif
    </div>

    {{-- Procedimentos Realizados --}}
    <div class="plan-card">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center">
            <span>✅ Procedimentos realizados nesta consulta</span>
            @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" onclick="openModal('procModal')"><i class="fas fa-plus"></i> Registrar</button>@endif
        </div>
        @if($procedimentosRealizados->count() > 0)
        <div style="display:grid;gap:8px;margin-top:12px">
            @foreach($procedimentosRealizados as $pr)
            <div class="doc-item">
                <div class="doc-item-info"><i class="fas fa-check-circle" style="color:#10b981"></i><div class="doc-item-text"><strong>{{ $pr->procedimento }}</strong><span>{{ $pr->dente_regiao ?: '' }} {{ $pr->codigo_tuss ? '• TUSS: '.$pr->codigo_tuss : '' }} • R$ {{ number_format($pr->valor,2,',','.') }}{{ $pr->planoItem ? ' • Plano: '.$pr->planoItem->procedimento : '' }}</span>
                @if($pr->notas_evolucao)<br><span style="font-size:.75rem;color:#6366f1"><i class="fas fa-note-sticky"></i> {{ Str::limit($pr->notas_evolucao, 60) }}</span>@endif
                </div></div>
                <div style="display:flex;align-items:center;gap:6px">
                    @if($pr->plano_item_id)<span class="plano-sync-badge"><i class="fas fa-link"></i> Plano</span>@endif
                    <span class="status-badge {{ $pr->status_financeiro }}">{{ ucfirst($pr->status_financeiro) }}</span>
                    @if(!$readOnly)
                        @if($pr->status_financeiro === 'pendente')
                        <button type="button" class="plano-action-btn accept" onclick="openPaymentModal({{ $pr->id }}, {{ $pr->valor }})" title="Registrar recebimento" style="width:28px;height:28px;background:rgba(16,185,129,0.1);color:#10b981;border-color:rgba(16,185,129,0.2)"><i class="fas fa-dollar-sign"></i></button>
                        @endif
                    <button type="button" class="plano-action-btn reject" onclick="deleteProcedimento({{ $selectedConsulta->id }}, {{ $pr->id }})" title="Remover" style="width:28px;height:28px"><i class="fas fa-trash" style="font-size:.7rem"></i></button>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @if($procedimentosRealizados->where('status_financeiro','pendente')->count() > 0)
        <div class="plano-alert" style="margin-top:10px"><i class="fas fa-triangle-exclamation"></i> {{ $procedimentosRealizados->where('status_financeiro','pendente')->count() }} procedimento(s) sem cobrança registrada</div>
        @endif
        @else
        <div class="empty-state" style="margin-top:12px"><strong>Nenhum procedimento registrado</strong><span>Registre os procedimentos executados.</span></div>
        @endif
    </div>
</div>
