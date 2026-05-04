<article class="care-card card-pad">
    <div class="card-head"><h2 class="card-title">Linha do tempo</h2></div>
    <div class="timeline-list">
        @forelse($timelineItems as $item)
        <div class="timeline-item {{ $item['state'] }}"><div class="timeline-time">{{ $item['time'] }}</div><div class="timeline-icon"><i class="fas {{ $item['icon'] }}"></i></div><div class="timeline-content">{{ $item['label'] }}</div></div>
        @empty<div class="empty-state"><strong>Sem atendimento</strong><span>Selecione uma consulta.</span></div>@endforelse
    </div>
</article>
{{-- Performance Dashboard --}}
<article class="care-card card-pad" style="border: 1px solid rgba(24, 184, 190, 0.1); background: linear-gradient(135deg, #ffffff 0%, #f7fafc 100%);">
    <div class="card-head" style="margin-bottom:10px">
        <h2 class="card-title" style="color:var(--text-dark); font-size: 0.95rem">Performance do Paciente</h2>
    </div>
    @if($financialSummary)
    <div class="financial-summary-grid" style="gap:8px">
        <div class="financial-summary-item" style="background: rgba(24, 184, 190, 0.04); border: 1px solid rgba(24, 184, 190, 0.1); border-radius: 12px; padding: 10px">
            <span style="color:var(--muted); font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em">Conversão</span>
            <strong style="font-size:1.3rem; color:var(--accent); display: block; margin-top: 2px">{{ $financialSummary['conversao'] }}%</strong>
        </div>
        <div class="financial-summary-item" style="background: rgba(24, 184, 190, 0.04); border: 1px solid rgba(24, 184, 190, 0.1); border-radius: 12px; padding: 10px">
            <span style="color:var(--muted); font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em">Ticket Médio</span>
            <strong style="color:var(--text-dark); font-size: 1.2rem; display: block; margin-top: 2px">{{ $financialSummary['ticket_medio'] }}</strong>
        </div>
    </div>
    <div style="margin-top:10px; font-size:.68rem; color:var(--muted); display: flex; align-items: center; gap: 5px">
        <i class="fas fa-chart-line" style="color:var(--accent); font-size: 0.8rem"></i> 
        <span>Dados consolidados do paciente.</span>
    </div>
    @else
    <div class="empty-state">Selecione um paciente</div>
    @endif
</article>
{{-- Financial - Enhanced --}}
<article class="care-card card-pad">
    <div class="card-head"><h2 class="card-title">Financeiro do paciente</h2></div>
    @if($financialSummary)
    <div class="financial-summary-grid">
        <div class="financial-summary-item"><span>Recebido</span><strong style="color:#059669">{{ $financialSummary['paid'] }}</strong></div>
        <div class="financial-summary-item"><span>Pendente</span><strong style="color:#d97706">{{ $financialSummary['pending'] }}</strong></div>
        <div class="financial-summary-item"><span>Transações</span><strong>{{ $financialSummary['transactions'] }}</strong></div>
    </div>
    <div class="financial-summary-grid" style="margin-top:10px">
        <div class="financial-summary-item"><span>Previsto</span><strong>{{ $financialSummary['valor_previsto'] }}</strong></div>
        <div class="financial-summary-item"><span>Executado</span><strong>{{ $financialSummary['valor_executado'] }}</strong></div>
        <div class="financial-summary-item"><span>Não cobrados</span><strong style="color:#dc2626">{{ $financialSummary['nao_cobrados'] }}</strong></div>
    </div>
    <div class="financial-coverage"><div class="financial-coverage-copy"><span>Percentual pago</span><strong>{{ $financialSummary['coverage'] }}%</strong></div><div class="financial-gauge" style="--value:{{ $financialSummary['coverage'] }}"></div></div>

    {{-- Financial alerts --}}
    @if($financialSummary['nao_cobrados'] > 0)
    <div class="financial-alert warning" style="margin-top:12px"><i class="fas fa-triangle-exclamation"></i><span>{{ $financialSummary['nao_cobrados'] }} procedimento(s) realizado(s) sem cobrança</span></div>
    @endif

    @if($financialSummary['orcamentos']->count() > 0)
    <div style="margin-top:14px"><div class="section-title" style="font-size:.78rem;margin-bottom:8px">Orçamentos recentes</div>
        @foreach($financialSummary['orcamentos'] as $orc)
        <div class="orcamento-mini" style="margin-bottom:6px">
            <span><span class="status-badge {{ $orc->status }}">{{ ucfirst($orc->status) }}</span> {{ $orc->created_at->format('d/m') }}</span>
            <strong>R$ {{ number_format($orc->valor_final, 2, ',', '.') }}</strong>
        </div>
        @endforeach
    </div>
    @endif
    @else<div class="empty-state"><strong>Nenhum paciente</strong><span>Resumo financeiro via transações.</span></div>@endif
</article>

{{-- Next Steps - Actionable with alerts --}}
<article class="care-card card-pad">
    <div class="card-head"><h2 class="card-title">Próximos passos</h2></div>
    <div class="steps-list">
        @forelse($nextSteps as $step)
        @php $isSubmit = !empty($step['target']); $stepUrl = $step['url'] ?? $step['anchor'] ?? null; $action = $step['action'] ?? null; @endphp
        @if($action)
            <div class="step-item" data-action="{{ $action }}" data-doctype="{{ $step['doctype'] ?? '' }}" data-tab-target="{{ $step['tabTarget'] ?? '' }}" style="cursor:pointer">
        @elseif($isSubmit)
            <button type="submit" form="{{ $step['target'] }}" name="submit_action" value="{{ !empty($step['finish']) ? 'finish' : 'draft' }}" class="step-item" style="width:100%;border:0;text-align:left;cursor:pointer">
        @elseif($stepUrl)
            <a href="{{ $stepUrl }}" class="step-item" style="text-decoration:none">
        @else
            <div class="step-item">
        @endif
            <div class="step-main"><i class="fas {{ $step['icon'] }}"></i><div class="step-copy"><strong>{{ $step['label'] }}</strong></div></div>
            <i class="fas fa-chevron-right" style="font-size:.78rem;color:var(--muted)"></i>
        @if($action)</div>@elseif($isSubmit)</button>@elseif($stepUrl)</a>@else</div>@endif
        @empty<div class="empty-state"><strong>Sem ações</strong><span>Selecione uma consulta.</span></div>@endforelse
    </div>
</article>

{{-- Record Status --}}
<article class="care-card card-pad">
    <div class="card-head"><h2 class="card-title">Status do registro</h2></div>
    <div class="signature-item">
        <div class="signature-main">
            <i class="fas {{ $recordStatus === 'finalizado' ? 'fa-circle-check' : 'fa-pen-to-square' }}"></i>
            <div class="signature-copy">
                <strong>{{ $recordStatus === 'finalizado' ? 'Atendimento finalizado' : 'Rascunho em aberto' }}</strong>
                <span>@if($registro?->finalizado_em)Finalizado em {{ $registro->finalizado_em->format('d/m/Y H:i') }}@elseif($registro)Última atualização {{ $registro->updated_at->format('d/m/Y H:i') }}@else Nenhum registro salvo @endif</span>
            </div>
        </div>
    </div>
</article>
