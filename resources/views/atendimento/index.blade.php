@extends('layouts.app')
@section('page-title', 'Atendimento')
@php
    $hasConsulta = (bool) $selectedConsulta;
    $recordStatus = $registro?->status ?? 'rascunho';
    $odontogramForJson = old('odontograma_json') ? json_decode(old('odontograma_json'), true) : $odontogramMap;
    $mapTooth = function($n) use ($odontogramForJson) {
        $data = $odontogramForJson[(string)$n] ?? [];
        return [
            'number'            => $n,
            'tone'              => $data['tone'] ?? null,
            'condicoes_codigos' => $data['condicoes_codigos'] ?? [],
            'condicoes_ids'     => $data['condicoes_ids'] ?? [],
            'condicoes'         => $data['condicoes'] ?? [],
            'face'              => $data['face'] ?? null,
        ];
    };

    // Helper: get quadrant number (1-8) from tooth number
    $getQuadrante = function(int $n): int {
        return (int) substr((string)$n, 0, 1);
    };

    // Helper: dado uma face e o dente, retorna a classe CSS correta para o marcador
    // Q1, Q4: mesial = lado direito visual, distal = lado esquerdo visual
    // Q2, Q3: mesial = lado esquerdo visual, distal = lado direito visual
    $getFaceClass = function(string $face, int $quadrante): string {
        $mesialNaDireita = in_array($quadrante, [1, 4, 5, 8]);
        if ($face === 'oclusal')  return 'face-oclusal';
        if ($face === 'cervical') return 'face-cervical';
        if ($face === 'mesial')   return $mesialNaDireita ? 'face-right' : 'face-left';
        if ($face === 'distal')   return $mesialNaDireita ? 'face-left'  : 'face-right';
        return 'face-oclusal'; // fallback
    };

    $quadrantesMap = [
        'Q1' => [18, 17, 16, 15, 14, 13, 12, 11],
        'Q2' => [21, 22, 23, 24, 25, 26, 27, 28],
        'Q4' => [48, 47, 46, 45, 44, 43, 42, 41],
        'Q3' => [31, 32, 33, 34, 35, 36, 37, 38]
    ];
    $quadrantes = [];
    foreach ($quadrantesMap as $qKey => $teethList) {
        $quadrantes[$qKey] = collect($teethList)->map($mapTooth);
    }

    $quadrantesDeciduosMap = [
        'Q5' => [55, 54, 53, 52, 51],
        'Q6' => [61, 62, 63, 64, 65],
        'Q8' => [85, 84, 83, 82, 81],
        'Q7' => [71, 72, 73, 74, 75]
    ];
    $quadrantesDeciduos = [];
    foreach ($quadrantesDeciduosMap as $qKey => $teethList) {
        $quadrantesDeciduos[$qKey] = collect($teethList)->map($mapTooth);
    }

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
            <button type="button" class="care-button is-secondary" onclick="openModal('sideInfoModal')"><i class="fas fa-chart-pie"></i><span>Resumo & Financeiro</span></button>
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
                    <div class="record-tab active" data-target="tab-paciente"><i class="fas fa-user"></i> Paciente</div>
                    <div class="record-tab" data-target="tab-anamnese"><i class="fas fa-clipboard-list"></i> Anamnese</div>
                    <div class="record-tab" data-target="tab-exames"><i class="fas fa-file-medical"></i> Exames</div>
                    <div class="record-tab" data-target="tab-odontograma"><i class="fas fa-tooth"></i> Odontograma</div>
                    <div class="record-tab" data-target="tab-plano"><i class="fas fa-list-check"></i> Plano</div>
                    <div class="record-tab" data-target="tab-evolucao"><i class="fas fa-notes-medical"></i> Evolução</div>
                    <div class="record-tab" data-target="tab-documentos"><i class="fas fa-file-lines"></i> Documentos</div>
                    <div class="record-tab" data-target="tab-financeiro"><i class="fas fa-wallet"></i> Financeiro</div>
                    <div class="record-tab" data-target="tab-anexos"><i class="fas fa-paperclip"></i> Anexos</div>
                    <div class="record-tab" data-target="tab-periodontograma"><i class="fas fa-chart-line"></i> Perio</div>
                </div>
                <div class="record-body">
                    {{-- TAB: Paciente --}}
                    <div class="tab-pane active" id="tab-paciente">
                        <div class="patient-detail-tab" style="display:grid;grid-template-columns:140px 1fr;gap:24px;background:#fff;padding:20px;border-radius:18px;border:1px solid rgba(223, 233, 244, 0.8)">
                            <div style="display:flex;flex-direction:column;align-items:center;gap:12px">
                                <div class="patient-avatar" style="width:120px;height:120px;border-radius:24px;font-size:2.5rem;display:grid;place-items:center;background:linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);color:white;box-shadow: 0 12px 24px rgba(24, 184, 190, 0.2)">
                                    @if($selectedConsulta->paciente->foto_perfil)
                                        <img src="{{ asset('storage/' . $selectedConsulta->paciente->foto_perfil) }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 24px;">
                                    @else
                                        {{ collect(preg_split('/\s+/', trim($selectedConsulta->paciente->nome)))->take(2)->map(fn($p)=>strtoupper(substr($p,0,1)))->implode('') }}
                                    @endif
                                </div>
                                <span class="status-pill {{ $selectedConsulta->paciente->tipo_prontuario === 'infantil' ? 'rescheduled' : 'live' }}" style="font-weight:800;text-transform:capitalize">
                                    Perfil {{ $selectedConsulta->paciente->tipo_prontuario }}
                                </span>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                                <div><strong style="color:var(--muted);font-size:.78rem;display:block">Nome Completo</strong><span style="font-weight:700;font-size:1.1rem;color:var(--ink)">{{ $selectedConsulta->paciente->nome }}</span></div>
                                <div><strong style="color:var(--muted);font-size:.78rem;display:block">WhatsApp / Celular</strong><span style="font-weight:700;color:var(--ink)">{{ $selectedConsulta->paciente->celular }}</span></div>
                                <div><strong style="color:var(--muted);font-size:.78rem;display:block">E-mail</strong><span style="font-weight:700;color:var(--ink)">{{ $selectedConsulta->paciente->email ?: 'Não informado' }}</span></div>
                                <div><strong style="color:var(--muted);font-size:.78rem;display:block">CPF</strong><span style="font-weight:700;color:var(--ink)">{{ $selectedConsulta->paciente->cpf ?: 'Não informado' }}</span></div>
                                <div><strong style="color:var(--muted);font-size:.78rem;display:block">Data de Nascimento</strong><span style="font-weight:700;color:var(--ink)">{{ $selectedConsulta->paciente->data_nascimento?->format('d/m/Y') ?: '—' }} ({{ $selectedConsulta->paciente->data_nascimento?->age }} anos)</span></div>
                                
                                @if($selectedConsulta->paciente->tipo_prontuario === 'infantil')
                                    <div style="grid-column:1/-1;border-top:1px dashed #cbd5e1;padding-top:16px;margin-top:8px">
                                        <h4 style="font-size:.88rem;font-weight:800;color:var(--ink);margin-bottom:12px"><i class="fas fa-shield-halved"></i> Responsável Legal (Menor de Idade)</h4>
                                        <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:16px">
                                            <div><strong style="color:var(--muted);font-size:.74rem;display:block">Nome do Responsável</strong><span style="font-weight:700">{{ $selectedConsulta->paciente->responsavel_nome }}</span></div>
                                            <div><strong style="color:var(--muted);font-size:.74rem;display:block">CPF do Responsável</strong><span>{{ $selectedConsulta->paciente->responsavel_cpf ?: '—' }}</span></div>
                                            <div><strong style="color:var(--muted);font-size:.74rem;display:block">Telefone do Responsável</strong><span>{{ $selectedConsulta->paciente->responsavel_telefone ?: '—' }}</span></div>
                                        </div>
                                    </div>
                                @endif
                                
                                <div style="grid-column:1/-1;border-top:1px dashed #cbd5e1;padding-top:16px;margin-top:8px">
                                    <strong style="color:var(--muted);font-size:.78rem;display:block">Observações Cadastrais</strong>
                                    <p style="margin:4px 0 0;font-size:.88rem;color:#4b5e7a">{{ $selectedConsulta->paciente->observacoes ?: 'Sem observações.' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB: Anamnese --}}
                    <div class="tab-pane" id="tab-anamnese" style="display:none">
                        @include('atendimento.partials.tab-anamnese')
                    </div>

                    {{-- TAB: Exames --}}
                    <div class="tab-pane" id="tab-exames" style="display:none">
                        @include('atendimento.partials.tab-exames')
                    </div>

                    {{-- TAB: Odontograma --}}
                    <div class="tab-pane" id="tab-odontograma" style="display:none">
                        @php
                            $getToothClasses = function($t) {
                                $classes = $t['tone'] ?? '';
                                if (!empty($t['condicoes_codigos'])) {
                                    foreach ($t['condicoes_codigos'] as $code) {
                                        $classes .= ' cond-' . $code;
                                    }
                                }
                                return $classes;
                            };
                        @endphp
                        <div class="odontogram-shell">
                            <div class="odontogram-header" style="margin-bottom:16px">
                                <div>
                                    <h2 class="odontogram-header-title">Odontograma Interativo</h2>
                                    <div class="odontogram-subtitle">Clique em qualquer dente para alterar status, marcar extração ou gerenciar pinos de análise</div>
                                </div>
                                <div style="display:flex;gap:12px;align-items:center">
                                    <label class="decidual-toggle" style="display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;cursor:pointer;background:#f1f5f9;padding:6px 12px;border-radius:20px;color:var(--muted)">
                                        <input type="checkbox" id="toggleDecidual" style="accent-color:var(--accent)">
                                        Dentição Decídua (Infantil)
                                    </label>
                                    <button type="button" class="care-button is-small is-secondary" id="fullscreenOdontoBtn" title="Tela cheia"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="odontogram-quadrantes permanent-arch">
                                <!-- Arcada Superior -->
                                <div class="arcada upper-arch">
                                    <!-- Q1 - Superior Direito -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">1º Quadrante</span>
                                            <span class="quadrante-nome">Superior Direito</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantes['Q1'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Q2 - Superior Esquerdo -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">2º Quadrante</span>
                                            <span class="quadrante-nome">Superior Esquerdo</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantes['Q2'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <!-- Arcada Inferior -->
                                <div class="arcada lower-arch">
                                    <!-- Q4 - Inferior Direito -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">4º Quadrante</span>
                                            <span class="quadrante-nome">Inferior Direito</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantes['Q4'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Q3 - Inferior Esquerdo -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">3º Quadrante</span>
                                            <span class="quadrante-nome">Inferior Esquerdo</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantes['Q3'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="odontogram-quadrantes deciduous-arch" style="display:none">
                                <!-- Arcada Superior Decídua -->
                                <div class="arcada upper-arch">
                                    <!-- Q5 - Superior Direito -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">5º Quadrante</span>
                                            <span class="quadrante-nome">Superior Direito (Decíduo)</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q5'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Q6 - Superior Esquerdo -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">6º Quadrante</span>
                                            <span class="quadrante-nome">Superior Esquerdo (Decíduo)</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q6'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <!-- Arcada Inferior Decídua -->
                                <div class="arcada lower-arch">
                                    <!-- Q8 - Inferior Direito -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">8º Quadrante</span>
                                            <span class="quadrante-nome">Inferior Direito (Decíduo)</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q8'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Q7 - Inferior Esquerdo -->
                                    <div class="quadrante">
                                        <div class="quadrante-header">
                                            <span class="quadrante-titulo">7º Quadrante</span>
                                            <span class="quadrante-nome">Inferior Esquerdo (Decíduo)</span>
                                        </div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q7'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">
                                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])
                                                        </div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="record-legend">
                                <div class="legend-items">
                                    <span class="legend-item-dot obs">Observação</span>
                                    <span class="legend-item-dot treat">Tratamento</span>
                                    <span class="legend-item-dot progress">Em andamento</span>
                                    <span class="legend-item-dot done">Realizado</span>
                                    <span class="legend-item-dot followup">Acompanhamento</span>
                                    <span class="legend-item-dot urgent">Urgência</span>
                                </div>
                                <button type="button" class="legend-extracted-btn" id="filterExtractedBtn">
                                    <strong style="font-weight:900;color:#ef4444">✕</strong> Dente Extraído / Ausente
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- TAB: Plano --}}
                    <div class="tab-pane" id="tab-plano" style="display:none">
                        @include('atendimento.partials.tab-plano')
                    </div>

                    {{-- TAB: Evolução --}}
                    <div class="tab-pane" id="tab-evolucao" style="display:none">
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
                                @if(!$readOnly)<button type="button" class="care-button is-small is-secondary" style="min-height:28px;padding:0 8px;font-size:.7rem" onclick="openTemplateSelector('notes_clinicas')"><i class="fas fa-paste"></i> Template</button>@endif
                            </div>
                            <textarea name="notas_clinicas" class="care-textarea" rows="3" placeholder="Evolução, condutas, observações" @readonly($readOnly)>{{ old('notas_clinicas',$registro?->notas_clinicas) }}</textarea>
                        </div>

                        {{-- Evolução footer: profissional e data/hora --}}
                        <div class="evolucao-footer">
                            <span><i class="fas fa-user-doctor"></i> {{ $patient['profissional'] }}</span>
                            <span><i class="fas fa-clock"></i> {{ $registro?->updated_at ? $registro->updated_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>

                    {{-- TAB: Documentos --}}
                    <div class="tab-pane" id="tab-documentos" style="display:none">
                        @include('atendimento.partials.tab-documentos')
                    </div>

                    {{-- TAB: Financeiro --}}
                    <div class="tab-pane" id="tab-financeiro" style="display:none">
                        <div class="financial-tab-container" style="display:grid;grid-template-columns:1fr 1fr;gap:20px;background:#fff;padding:20px;border-radius:18px;border:1px solid rgba(223, 233, 244, 0.8)">
                            <div style="border-right:1px solid rgba(223, 233, 244, 0.8);padding-right:20px">
                                <h3 style="font-size:1.1rem;font-weight:700;color:var(--ink);margin-bottom:16px">Resumo Financeiro</h3>
                                <div style="display:grid;gap:12px">
                                    <div style="display:flex;justify-content:space-between;align-items:center;background:#f0fdf4;padding:12px 18px;border-radius:12px">
                                        <span style="font-size:.88rem;color:#166534;font-weight:700">Total Pago</span>
                                        <strong style="font-size:1.15rem;color:#15803d;margin-left:auto">{{ $financialSummary['paid'] ?? 'R$ 0,00' }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;background:#fef2f2;padding:12px 18px;border-radius:12px">
                                        <span style="font-size:.88rem;color:#991b1b;font-weight:700">Pendente</span>
                                        <strong style="font-size:1.15rem;color:#b91c1c;margin-left:auto">{{ $financialSummary['pending'] ?? 'R$ 0,00' }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;background:#f8fafc;padding:12px 18px;border-radius:12px;border-top:2px solid #e2e8f0">
                                        <span style="font-size:.88rem;color:#475569;font-weight:700">Total Geral</span>
                                        <strong style="font-size:1.15rem;color:#0f172a;margin-left:auto">{{ $financialSummary['total'] ?? 'R$ 0,00' }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <h3 style="font-size:1.1rem;font-weight:700;color:var(--ink);margin-bottom:16px">Orçamentos do Paciente</h3>
                                <div style="display:grid;gap:10px">
                                    @forelse($orcamentos as $orc)
                                        <div style="border:1px solid rgba(223, 233, 244, 0.8);padding:12px;border-radius:12px;display:flex;justify-content:space-between;align-items:center">
                                            <div>
                                                <strong style="display:block;font-size:.88rem">Orçamento #{{ substr($orc->id, 0, 8) }}</strong>
                                                <span style="font-size:.76rem;color:var(--muted)">Criado em {{ $orc->created_at->format('d/m/Y') }}</span>
                                            </div>
                                            <div style="margin-left:auto;text-align:right">
                                                <strong style="display:block;font-size:.9rem;color:var(--accent-dark)">R$ {{ number_format($orc->valor_total, 2, ',', '.') }}</strong>
                                                <span class="status-pill {{ $orc->status === 'aprovado' ? 'live' : 'confirmed' }}" style="font-size:.7rem;padding:2px 8px">{{ ucfirst($orc->status) }}</span>
                                            </div>
                                        </div>
                                    @empty
                                        <div style="color:var(--muted);font-size:.88rem;text-align:center;padding:20px 0">Nenhum orçamento cadastrado para o paciente.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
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
