@extends('layouts.app')
@section('page-title', 'Atendimento')
@php
    $hasConsulta = (bool) $selectedConsulta;
    $recordStatus = $registro?->status ?? 'rascunho';
    $odontogramForJson = old('odontograma_json') ? json_decode(old('odontograma_json'), true) : $odontogramMap;
    $upperTeethNumbers = [18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28];
    $upperTeeth = collect($upperTeethNumbers)->map(fn($n) => ['number'=>$n,'tone'=>$odontogramForJson[(string)$n]['tone']??null]);
    $lowerTeethNumbers = [48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38];
    $lowerTeeth = collect($lowerTeethNumbers)->map(fn($n) => ['number'=>$n,'tone'=>$odontogramForJson[(string)$n]['tone']??null]);

    $upperDeciduousNumbers = [55,54,53,52,51,61,62,63,64,65];
    $upperDeciduous = collect($upperDeciduousNumbers)->map(fn($n) => ['number'=>$n,'tone'=>$odontogramForJson[(string)$n]['tone']??null]);
    $lowerDeciduousNumbers = [85,84,83,82,81,71,72,73,74,75];
    $lowerDeciduous = collect($lowerDeciduousNumbers)->map(fn($n) => ['number'=>$n,'tone'=>$odontogramForJson[(string)$n]['tone']??null]);

    $oldPlanText = old('plano_text'); $oldPlanDone = old('plano_done');
    $planInputs = collect($oldPlanText ?? collect($planItems)->pluck('label')->all())->map(function($label,$i) use($planItems,$oldPlanDone) {
        return ['label'=>$label,'done'=>is_array($oldPlanDone)?array_key_exists($i,$oldPlanDone):($planItems[$i]['done']??false)];
    })->values();
    while ($planInputs->count() < 4) $planInputs->push(['label'=>'','done'=>false]);
@endphp
@push('styles')@include('atendimento.partials.styles')@endpush
@section('content')
<div class="care-page">
    {{-- Critical Alert Banner --}}
    @if($hasCriticalAlert)
    <div class="critical-banner"><i class="fas fa-exclamation-triangle"></i><span>ATENÇÃO: Existem alertas clínicos críticos para este paciente. Verifique antes de prosseguir.</span></div>
    @endif

    {{-- Enhanced Toolbar --}}
    <section class="care-toolbar">
        <div class="care-toolbar-left">
            <div class="care-toolbar-note"><i class="fas fa-clipboard-list"></i><span>{{ $hasConsulta ? 'Consulta: '.$patient['appointment'] : 'Selecione uma consulta para iniciar.' }}</span></div>
            @if($hasConsulta)
            <div class="toolbar-badges">
                <span class="toolbar-badge type"><i class="fas fa-stethoscope"></i> {{ $patient['tipo_atendimento'] }}</span>
                <span class="toolbar-badge status {{ $patient['status_key'] }}"><i class="fas fa-circle"></i> {{ $patient['status'] }}</span>
                @if($patient['is_live'] && $patient['start_iso'])
                <span class="toolbar-badge timer" id="liveTimer" data-start="{{ $patient['start_iso'] }}"><i class="fas fa-stopwatch"></i> <span id="timerValue">{{ $patient['elapsed_min'] }} min</span></span>
                @elseif($patient['elapsed_min'] > 0)
                <span class="toolbar-badge timer finished"><i class="fas fa-stopwatch"></i> {{ $patient['elapsed_min'] }} min</span>
                @endif
                <span class="toolbar-badge info"><i class="fas fa-user-doctor"></i> {{ $patient['profissional'] }}</span>
                <span class="toolbar-badge info" style="background:rgba(124,58,237,0.08);color:#7c3aed"><i class="fas fa-hospital"></i> {{ $patient['unidade'] }}</span>
            </div>
            @endif
        </div>
        <div class="care-toolbar-actions">
            <form action="{{ route('atendimento.index') }}" method="GET" class="appointment-picker">
                <select name="consulta_id" class="care-input" onchange="this.form.submit()">
                    @forelse($appointmentQueue as $item)<option value="{{ $item['id'] }}" @selected($item['active'])>{{ $item['time'] }} - {{ $item['patient'] }} ({{ $item['state']['label'] }})</option>
                    @empty<option value="">Nenhuma consulta</option>@endforelse
                </select>
            </form>
            <span id="autosaveStatus" class="autosave-status"></span>
            @if($hasConsulta)
                <a href="{{ route('atendimento.print', $selectedConsulta) }}" target="_blank" class="care-button is-secondary"><i class="fas fa-print"></i><span>Imprimir</span></a>
            @endif
            <button type="submit" form="careRecordForm" name="submit_action" value="draft" class="care-button is-secondary" @disabled(!$hasConsulta||$readOnly)><i class="far fa-floppy-disk"></i><span>Salvar rascunho</span></button>
            <button type="button" class="care-button is-primary" @disabled(!$hasConsulta||$readOnly) onclick="openFinishChecklist()"><i class="fas fa-check"></i><span>Finalizar</span></button>
        </div>
    </section>
    
    @if($hasConsulta)
        @include('atendimento.partials.indicators-bar')
    @endif

    @if($errors->any())<div class="empty-state" style="text-align:left"><strong>Revise os campos</strong>@foreach($errors->all() as $error)<span>{{ $error }}</span>@endforeach</div>@endif

    {{-- Summary Cards --}}
    <section class="care-stats">
        @foreach($summaryCards as $card)
        <article class="care-stat"><div class="care-stat-icon {{ $card['tone'] }}"><i class="fas {{ $card['icon'] }}"></i></div><div class="care-stat-copy"><span>{{ $card['label'] }}</span><strong>{{ $card['value'] }}</strong><div class="care-stat-meta {{ $card['status']??'' }}">{{ $card['meta'] }}</div></div></article>
        @endforeach
    </section>

    {{-- Main Layout --}}
    <section class="care-layout">
        {{-- LEFT SIDEBAR --}}
        <aside class="care-left">
            {{-- Patient Card --}}
            <article class="care-card card-pad">
                <div class="card-head"><h2 class="card-title">Paciente</h2></div>
                @if($patient)
                <div class="patient-profile"><div class="patient-avatar">{{ $patient['initials'] }}</div><div><h3 class="patient-name">{{ $patient['name'] }}</h3><div class="patient-meta">{{ $patient['age'] }} • {{ $patient['cpf'] }}</div></div></div>
                <div class="patient-contact-list">
                    <div class="patient-contact"><i class="fas fa-phone"></i><span>{{ $patient['phone'] }}</span></div>
                    <div class="patient-contact"><i class="fas fa-user-doctor"></i><span>{{ $patient['profissional'] }}</span></div>
                    <div class="patient-contact"><i class="fas fa-shield-heart"></i><span>{{ $patient['insurance'] }}</span></div>
                    <div class="patient-contact"><i class="fas fa-clock"></i><span>Agendado {{ $patient['horario_agendado'] }}{{ $patient['horario_inicio'] ? ' • Início '.$patient['horario_inicio'] : '' }}</span></div>
                </div>
                <div class="patient-status-wrap"><span class="status-pill {{ $patient['status_key'] }}">{{ $patient['status'] }}</span></div>
                <div class="patient-actions">
                    <a href="{{ $patient['record_url'] }}" class="care-button is-primary"><i class="far fa-folder-open"></i><span>Prontuário</span></a>
                    @if($patient['whatsapp_url'])<a href="{{ $patient['whatsapp_url'] }}" target="_blank" class="care-button is-secondary"><i class="fab fa-whatsapp"></i><span>WhatsApp</span></a>@endif
                </div>
                @else<div class="empty-state"><strong>Nenhum paciente</strong><span>Selecione uma consulta.</span></div>@endif
            </article>

            {{-- History --}}
            <article class="care-card card-pad">
                <div class="card-head"><h2 class="card-title">Histórico recente</h2></div>
                <div class="history-list">
                    @forelse($historyItems as $item)
                    <div class="history-item" style="flex-direction:column;align-items:flex-start;gap:8px">
                        <div class="history-main"><i class="far fa-calendar"></i><div class="history-copy"><strong>{{ $item['date'] }}</strong><span>{{ $item['label'] }} • {{ $item['status'] }}</span></div></div>
                        @if(!empty($item['procedures']))<div style="display:flex;flex-wrap:wrap;gap:4px;padding-left:26px">@foreach($item['procedures'] as $proc)<span style="font-size:.65rem;background:#eef4fa;padding:2px 8px;border-radius:99px;color:#3b82f6;font-weight:700">{{ $proc }}</span>@endforeach</div>@endif
                    </div>
                    @empty<div class="empty-state"><strong>Sem histórico</strong><span>Atendimentos aparecerão aqui.</span></div>@endforelse
                </div>
            </article>

            {{-- Alerts --}}
            <article class="care-card card-pad">
                <div class="card-head"><h2 class="card-title">Alertas clínicos</h2></div>
                <div class="alerts-list">
                    @forelse($alerts as $alert)<div class="alert-item {{ $alert['tone'] }}"><i class="fas {{ $alert['icon'] }}"></i><span>{{ $alert['label'] }}</span></div>
                    @empty<div class="empty-state"><strong>Nenhum alerta</strong><span>Sem observações cadastradas.</span></div>@endforelse
                </div>
            </article>
        </aside>

        {{-- CENTER --}}
        <main class="care-center">
            @if($hasConsulta)
            <form id="careRecordForm" action="{{ route('atendimento.registro.save', $selectedConsulta) }}" method="POST">@csrf
                <input type="hidden" name="odontograma_json" id="odontogramInput" value="{{ e(json_encode($odontogramForJson ?: (object)[])) }}">
                <input type="hidden" name="submit_action" id="submitActionInput" value="draft">
            <article class="care-card">
                <div class="record-card-head"><div class="card-head" style="margin-bottom:14px"><h2 class="card-title">Registro do atendimento</h2></div></div>
                <div class="record-tabs">
                    <div class="record-tab active" data-target="tab-evolucao"><i class="fas fa-notes-medical"></i> Evolução</div>
                    <div class="record-tab" data-target="tab-anamnese"><i class="fas fa-clipboard-list"></i> Anamnese</div>
                    <div class="record-tab" data-target="tab-odontograma"><i class="fas fa-tooth"></i> Odontograma</div>
                    <div class="record-tab" data-target="tab-plano"><i class="fas fa-list-check"></i> Plano</div>
                    <div class="record-tab" data-target="tab-documentos"><i class="fas fa-file-lines"></i> Documentos</div>
                    <div class="record-tab" data-target="tab-anexos"><i class="fas fa-paperclip"></i> Anexos</div>
                    <div class="record-tab" data-target="tab-periodontograma"><i class="fas fa-chart-line"></i> Perio</div>
                </div>
                <div class="record-body">
                    {{-- TAB: Evolução --}}
                    <div class="tab-pane active" id="tab-evolucao">
                        <div class="form-group">
                            <div style="display:flex;justify-content:space-between;align-items:center">
                                <label>Queixa principal</label>
                                @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" style="min-height:28px;padding:0 8px;font-size:.7rem" onclick="openTemplateSelector('queixa_principal')"><i class="fas fa-paste"></i> Template</button>@endif
                            </div>
                            <textarea name="queixa_principal" class="care-textarea" rows="2" placeholder="Queixa principal do paciente" @readonly($readOnly)>{{ old('queixa_principal',$registro?->queixa_principal) }}</textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <label>Exame clínico</label>
                                    @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" style="min-height:28px;padding:0 8px;font-size:.7rem" onclick="openTemplateSelector('exame_clinico')"><i class="fas fa-paste"></i> Template</button>@endif
                                </div>
                                <textarea name="exame_clinico" class="care-textarea" rows="2" placeholder="Achados do exame clínico" @readonly($readOnly)>{{ old('exame_clinico',$registro?->exame_clinico) }}</textarea>
                            </div>
                            <div class="form-group">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <label>Diagnóstico</label>
                                    @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" style="min-height:28px;padding:0 8px;font-size:.7rem" onclick="openTemplateSelector('diagnostico')"><i class="fas fa-paste"></i> Template</button>@endif
                                </div>
                                <textarea name="diagnostico" class="care-textarea" rows="2" placeholder="Diagnóstico ou hipótese" @readonly($readOnly)>{{ old('diagnostico',$registro?->diagnostico) }}</textarea>
                            </div>
                        </div>
                        <div class="form-group"><label>Conduta realizada</label><textarea name="conduta_realizada" class="care-textarea" rows="2" placeholder="Conduta e procedimentos" @readonly($readOnly)>{{ old('conduta_realizada',$registro?->conduta_realizada) }}</textarea></div>
                        <div class="form-row">
                            <div class="form-group"><label>Dente/Região</label><input name="dente_regiao" class="care-input" value="{{ old('dente_regiao',$registro?->dente_regiao) }}" placeholder="Ex: 36, quadrante superior" @readonly($readOnly)></div>
                            <div class="form-group"><label>Anestésico</label><select name="anestesico" class="care-input" @disabled($readOnly)><option value="">Nenhum</option>@foreach(['Lidocaína 2%','Articaína 4%','Mepivacaína 3%','Prilocaína 3%'] as $a)<option value="{{ $a }}" @selected(old('anestesico',$registro?->anestesico)===$a)>{{ $a }}</option>@endforeach</select></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Materiais utilizados</label><textarea name="materiais_utilizados" class="care-textarea" rows="1" placeholder="Materiais" @readonly($readOnly)>{{ old('materiais_utilizados',$registro?->materiais_utilizados) }}</textarea></div>
                            <div class="form-group"><label>Intercorrências</label><textarea name="intercorrencias" class="care-textarea" rows="1" placeholder="Se houver" @readonly($readOnly)>{{ old('intercorrencias',$registro?->intercorrencias) }}</textarea></div>
                        </div>
                        <div class="form-group"><label>Orientações ao paciente</label><textarea name="orientacoes_paciente" class="care-textarea" rows="2" placeholder="Orientações pós-atendimento" @readonly($readOnly)>{{ old('orientacoes_paciente',$registro?->orientacoes_paciente) }}</textarea></div>
                        <div class="form-row">
                            <div class="form-group"><label>Retorno recomendado</label><select name="retorno_recomendado" class="care-input" @disabled($readOnly)><option value="">Não definido</option>@foreach(['7 dias','15 dias','30 dias','60 dias','90 dias','6 meses','1 ano'] as $r)<option value="{{ $r }}" @selected(old('retorno_recomendado',$registro?->retorno_recomendado)===$r)>{{ $r }}</option>@endforeach</select></div>
                            <div class="form-group">
                                <div class="section-title" style="display:flex;justify-content:space-between;align-items:center">
                                    <span>Avaliação rápida</span>
                                    @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" style="min-height:28px;padding:0 8px;font-size:.7rem" onclick="openModal('stockModal')"><i class="fas fa-boxes-stacked"></i> Baixa Estoque</button>@endif
                                </div>
                                <div class="assessment-grid">@foreach($assessmentOptions as $fn=>$f)<div class="assessment-field"><span>{{ $f['label'] }}</span><select name="{{ $fn }}" class="care-input" @disabled($readOnly)>@foreach($f['options'] as $v=>$l)<option value="{{ $v }}" @selected(old($fn,$registro?->{$fn})===$v)>{{ $l }}</option>@endforeach</select></div>@endforeach</div>
                            </div>
                        </div>

                        {{-- Specialty Fields --}}
                        @include('atendimento.partials.specialty-fields')

                        <div class="form-group">
                            <div style="display:flex;justify-content:space-between;align-items:center">
                                <label>Notas clínicas</label>
                                @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" style="min-height:28px;padding:0 8px;font-size:.7rem" onclick="openTemplateSelector('notas_clinicas')"><i class="fas fa-paste"></i> Template</button>@endif
                            </div>
                            <textarea name="notas_clinicas" class="care-textarea" rows="3" placeholder="Evolução, condutas, observações" @readonly($readOnly)>{{ old('notas_clinicas',$registro?->notas_clinicas) }}</textarea>
                        </div>

                        {{-- Evolução footer: profissional e data/hora --}}
                        <div class="evolucao-footer">
                            <span><i class="fas fa-user-doctor"></i> {{ $patient['profissional'] }}</span>
                            <span><i class="fas fa-clock"></i> {{ $registro?->updated_at ? $registro->updated_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>

                    {{-- TAB: Anamnese --}}
                    <div class="tab-pane" id="tab-anamnese" style="display:none">
                        @include('atendimento.partials.tab-anamnese')
                    </div>

                    {{-- TAB: Odontograma --}}
                    <div class="tab-pane" id="tab-odontograma" style="display:none">
                        <div class="odontogram-shell">
                            <div class="odontogram-header">
                                <span class="section-title" style="margin:0">🦷 Odontograma</span>
                                <div style="display:flex;gap:12px;align-items:center">
                                    <label class="decidual-toggle" style="display:flex;align-items:center;gap:6px;font-size:.75rem;font-weight:700;cursor:pointer;background:#f1f5f9;padding:4px 10px;border-radius:20px;color:var(--muted)">
                                        <input type="checkbox" id="toggleDecidual" style="accent-color:var(--accent)">
                                        Dentição Decídua
                                    </label>
                                    <button type="button" class="care-button is-small is-secondary" id="fullscreenOdontoBtn" title="Tela cheia"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="odontogram-arch-container permanent-arch">
                                <div class="odontogram-row upper-arch">@foreach($upperTeeth as $t)<div class="tooth-item {{ $t['tone'] }}" data-tooth="{{ $t['number'] }}" data-tone="{{ $t['tone'] }}"><span class="tooth-dot"></span>@include('atendimento.partials.tooth-svg',['toothNumber'=>$t['number']])<span class="tooth-number">{{ $t['number'] }}</span></div>@endforeach</div>
                                <div class="odontogram-midline"></div>
                                <div class="odontogram-row lower-arch">@foreach($lowerTeeth as $t)<div class="tooth-item {{ $t['tone'] }}" data-tooth="{{ $t['number'] }}" data-tone="{{ $t['tone'] }}"><span class="tooth-number">{{ $t['number'] }}</span>@include('atendimento.partials.tooth-svg',['toothNumber'=>$t['number']])<span class="tooth-dot"></span></div>@endforeach</div>
                            </div>
                            <div class="odontogram-arch-container deciduous-arch" style="display:none; justify-content:center">
                                <div class="odontogram-row upper-arch deciduous" style="justify-content:center; gap:20px">@foreach($upperDeciduous as $t)<div class="tooth-item {{ $t['tone'] }}" data-tooth="{{ $t['number'] }}" data-tone="{{ $t['tone'] }}"><span class="tooth-dot"></span>@include('atendimento.partials.tooth-svg',['toothNumber'=>$t['number']])<span class="tooth-number">{{ $t['number'] }}</span></div>@endforeach</div>
                                <div class="odontogram-midline"></div>
                                <div class="odontogram-row lower-arch deciduous" style="justify-content:center; gap:20px">@foreach($lowerDeciduous as $t)<div class="tooth-item {{ $t['tone'] }}" data-tooth="{{ $t['number'] }}" data-tone="{{ $t['tone'] }}"><span class="tooth-number">{{ $t['number'] }}</span>@include('atendimento.partials.tooth-svg',['toothNumber'=>$t['number']])<span class="tooth-dot"></span></div>@endforeach</div>
                            </div>
                            <div class="record-legend"><span class="legend-observation">Observação</span><span class="legend-treatment">Tratamento</span><span class="legend-in-progress">Em andamento</span><span class="legend-done">Realizado</span><span class="legend-follow-up">Acompanhamento</span><span class="legend-urgent">Urgência</span></div>
                        </div>
                    </div>

                    {{-- TAB: Plano --}}
                    <div class="tab-pane" id="tab-plano" style="display:none">
                        @include('atendimento.partials.tab-plano')
                    </div>

                    {{-- TAB: Documentos --}}
                    <div class="tab-pane" id="tab-documentos" style="display:none">
                        @include('atendimento.partials.tab-documentos')
                    </div>

                    {{-- TAB: Anexos --}}
                    <div class="tab-pane" id="tab-anexos" style="display:none">
                        @include('atendimento.partials.tab-anexos')
                    </div>

                    {{-- TAB: Periodontograma --}}
                    <div class="tab-pane" id="tab-periodontograma" style="display:none">
                        @include('atendimento.partials.tab-periodontograma')
                    </div>

                    <div class="record-footer-actions">
                        <button type="submit" name="submit_action" value="draft" class="care-button is-secondary" @disabled($readOnly)><i class="far fa-floppy-disk"></i><span>Salvar rascunho</span></button>
                        <button type="button" class="care-button is-primary" @disabled($readOnly) onclick="openFinishChecklist()"><i class="fas fa-check"></i><span>Finalizar atendimento</span></button>
                    </div>
                </div>
            </article>
            </form>
            @else
            <article class="care-card card-pad"><div class="empty-state"><strong>Nenhuma consulta disponível</strong><span>Crie um agendamento na agenda.</span><a href="{{ route('agenda.index') }}" class="care-button is-primary" style="justify-self:center;text-decoration:none"><i class="fas fa-calendar-days"></i><span>Ir para agenda</span></a></div></article>
            @endif
        </main>

        {{-- RIGHT SIDEBAR --}}
        <aside class="care-right">
            @include('atendimento.partials.sidebar-right')
        </aside>
    </section>
</div>

{{-- Modals --}}
@if($hasConsulta)
@include('atendimento.partials.modals')
@include('atendimento.partials.checklist-finalizacao')
@include('atendimento.partials.tooth-panel')
@include('atendimento.partials.signature-pad')
@include('atendimento.partials.template-selector')
@include('atendimento.partials.lab-order-modal')
@include('atendimento.partials.inventory-modal')
@include('atendimento.partials.photo-comparison-modal')
@endif
@endsection
@push('scripts')@include('atendimento.partials.scripts')@endpush
