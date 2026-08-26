@extends('layouts.app')
@section('page-title', 'Atendimento')
@section('topbar-search-placeholder', 'Buscar pacientes, agendamentos, prontuários...')

@section('topbar-left')
<div class="care-top-trail">
    <a href="{{ route('agenda.index') }}" class="care-back-btn" title="Voltar para a Agenda" aria-label="Voltar para a Agenda">
        <i class="fas fa-arrow-left"></i>
    </a>
    <div class="care-breadcrumb">
        <a href="{{ route('agenda.index') }}">Agenda</a>
        <span class="crumb-sep">/</span>
        <span class="crumb-current">Atendimento</span>
    </div>
    <div class="dropdown-wrapper">
        <div class="clinic-chip" id="clinicSwitcherTrigger" style="margin-left: 6px; cursor: pointer;">
            <i class="fas fa-briefcase-medical" style="color: var(--accent);"></i>
            <span class="clinic-name">{{ optional(Auth::user()->tenant)->nome ?? 'Clínica Principal' }}</span>
            <i class="fas fa-chevron-down" style="font-size: 0.72rem; color: var(--muted);"></i>
        </div>
        <div class="dropdown-menu is-left" id="clinicSwitcherMenu">
            <div class="dropdown-header">
                <h4>Minhas Clínicas</h4>
                <p>Selecione a unidade de atendimento</p>
            </div>
            <div class="clinic-switcher-item is-active">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-hospital" style="color: var(--accent);"></i>
                    <span style="font-weight: 700; font-size: 0.9rem;">{{ optional(Auth::user()->tenant)->nome ?? 'Clínica Principal' }}</span>
                </div>
                <i class="fas fa-check-circle" style="color: var(--accent);"></i>
            </div>
        </div>
    </div>
</div>
@endsection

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

    $getQuadrante = function(int $n): int {
        return (int) substr((string)$n, 0, 1);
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

    $isIncomplete = $selectedConsulta && (!$selectedConsulta->paciente?->cpf || !$selectedConsulta->paciente?->email || !$selectedConsulta->paciente?->data_nascimento);

    $formatPhone = function($phone) {
        if (!$phone) return 'Não informado';
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) === 13 && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 11) {
            return '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, 5) . '-' . substr($digits, 7);
        }
        if (strlen($digits) === 10) {
            return '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, 4) . '-' . substr($digits, 6);
        }
        return $phone;
    };

    $getInitials = function($name) {
        if (!$name) return 'FA';
        $parts = preg_split('/\s+/', trim($name));
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
        }
        return mb_strtoupper(mb_substr($parts[0], 0, min(2, mb_strlen($parts[0]))));
    };

    $displayInitials = $getInitials($selectedConsulta?->paciente?->nome ?? $patient['name'] ?? 'Fabricom');
@endphp

@push('styles')
    @include('atendimento.partials.styles')
@endpush

@section('content')
<div class="care-page">
    @if($hasConsulta)
        {{-- ==========================================
             RESUMO DO ATENDIMENTO (FAIXA COMPACTA)
             ========================================== --}}
        <section class="care-summary-bar">
            <div class="summary-bar-left">
                <div class="patient-avatar-badge">
                    {{ $displayInitials }}
                </div>
                <div class="summary-details-wrap">
                    <div class="summary-patient-name">{{ $selectedConsulta->paciente->nome ?? $patient['name'] ?? 'Fabricom' }}</div>
                    <div class="summary-meta-row">
                        <span class="summary-meta-item">
                            <i class="far fa-calendar"></i>
                            {{ $selectedConsulta->data_hora->format('d/m/Y \à\s H:i') }}
                        </span>
                        <span class="meta-divider">•</span>
                        <span class="summary-meta-item">
                            <i class="fas fa-stethoscope"></i>
                            {{ $selectedConsulta->tipoConsulta?->nome ?? 'Avaliação' }}
                        </span>
                        <span class="meta-divider">•</span>
                        <span class="summary-meta-item">
                            <i class="far fa-clock"></i>
                            {{ (int)$selectedConsulta->duracao_minutos ?: 30 }} min
                        </span>
                        <span class="meta-divider">•</span>
                        <span class="status-tag {{ $patient['status_key'] ?? 'agendada' }}">
                            {{ $patient['status'] ?? 'Agendada' }}
                        </span>
                        @if($isIncomplete || $alerts->contains(fn($a) => $a['label'] === 'Cadastro incompleto'))
                            <span class="alert-incomplete-badge">
                                <i class="fas fa-triangle-exclamation"></i>
                                Cadastro incompleto
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="summary-bar-right">
                @if(!empty($patient['whatsapp_url']))
                    <a href="{{ $patient['whatsapp_url'] }}" target="_blank" class="btn-whatsapp-action">
                        <i class="fab fa-whatsapp"></i>
                        <span>WhatsApp</span>
                    </a>
                @else
                    <button type="button" class="btn-whatsapp-action" onclick="showToast('Telefone não cadastrado', 'fa-phone')">
                        <i class="fab fa-whatsapp"></i>
                        <span>WhatsApp</span>
                    </button>
                @endif

                <div style="position: relative;">
                    <button type="button" class="btn-more-actions" id="attendanceMenuBtn" onclick="toggleAttendanceMenu(event)" aria-label="Mais opções">
                        <i class="fas fa-ellipsis-vertical"></i>
                    </button>
                    <div class="dropdown-actions-menu" id="attendanceMenuDropdown">
                        <a href="{{ route('atendimento.print', $selectedConsulta) }}" target="_blank" class="dropdown-actions-item">
                            <i class="fas fa-print" style="color: var(--muted); width: 16px;"></i>
                            <span>Imprimir atendimento</span>
                        </a>
                        <a href="{{ route('agenda.index') }}" class="dropdown-actions-item">
                            <i class="far fa-calendar-days" style="color: var(--muted); width: 16px;"></i>
                            <span>Reagendar consulta</span>
                        </a>
                        <button type="button" class="dropdown-actions-item" onclick="openModal('cancelConsultaModal')">
                            <i class="fas fa-ban" style="color: var(--muted); width: 16px;"></i>
                            <span>Cancelar consulta</span>
                        </button>
                        <a href="{{ $patient['record_url'] ?? route('pacientes.index') }}" class="dropdown-actions-item">
                            <i class="far fa-folder-open" style="color: var(--muted); width: 16px;"></i>
                            <span>Abrir prontuário</span>
                        </a>
                        <div style="border-top: 1px solid #f1f5f9; margin: 4px 0;"></div>
                        <button type="button" class="dropdown-actions-item is-danger" onclick="confirmDeleteAttendance()">
                            <i class="fas fa-trash-can" style="width: 16px;"></i>
                            <span>Excluir atendimento</span>
                        </button>
                    </div>
                </div>

                <button type="submit" form="careRecordForm" name="submit_action" value="draft" class="care-btn-secondary" @disabled($readOnly)>
                    <i class="far fa-floppy-disk"></i>
                    <span>Salvar rascunho</span>
                </button>

                <button type="button" class="care-btn-primary" @disabled($readOnly) onclick="openFinishChecklist()">
                    <i class="fas fa-check"></i>
                    <span>Finalizar atendimento</span>
                </button>
            </div>
        </section>

        {{-- ==========================================
             NAVEGAÇÃO CLÍNICA (BARRA DE ETAPAS)
             ========================================== --}}
        <nav class="care-steps-nav">
            <button type="button" class="step-tab-btn active record-tab" data-target="tab-paciente">
                <span class="step-dot-completed"><i class="fas fa-check"></i></span>
                <span>Paciente</span>
            </button>

            <button type="button" class="step-tab-btn record-tab" data-target="tab-anamnese">
                <i class="far fa-circle-check" style="font-size:0.92rem;color:#94a3b8"></i>
                <span>Anamnese</span>
                <span class="step-dot-gray"></span>
            </button>

            <button type="button" class="step-tab-btn record-tab" data-target="tab-exames">
                <i class="far fa-clipboard" style="font-size:0.92rem;color:#94a3b8"></i>
                <span>Exames</span>
                <span class="step-dot-gray"></span>
            </button>

            <button type="button" class="step-tab-btn record-tab" data-target="tab-odontograma">
                <i class="fas fa-tooth" style="font-size:0.86rem;color:#94a3b8"></i>
                <span>Odontograma</span>
                <span class="step-dot-gray"></span>
            </button>

            <button type="button" class="step-tab-btn record-tab" data-target="tab-plano">
                <i class="far fa-rectangle-list" style="font-size:0.88rem;color:#94a3b8"></i>
                <span>Plano</span>
                <span class="step-dot-gray"></span>
            </button>

            <button type="button" class="step-tab-btn record-tab" data-target="tab-evolucao">
                <i class="fas fa-pen-fancy" style="font-size:0.82rem;color:#94a3b8"></i>
                <span>Evolução</span>
                <span class="step-dot-gray"></span>
            </button>

            <div class="step-tab-more-wrap">
                <button type="button" class="step-tab-more-btn" id="stepsMoreBtn" onclick="toggleStepsMoreMenu(event)">
                    <i class="fas fa-border-all" style="font-size:0.82rem;"></i>
                    <span>Mais</span>
                    <i class="fas fa-chevron-down" style="font-size: 0.65rem; margin-left: 1px;"></i>
                </button>
                <div class="step-more-dropdown" id="stepsMoreDropdown">
                    <button type="button" class="step-more-item record-tab" data-target="tab-documentos">
                        <i class="fas fa-file-lines" style="width: 16px;"></i>
                        <span>Documentos</span>
                    </button>
                    <button type="button" class="step-more-item record-tab" data-target="tab-financeiro">
                        <i class="fas fa-wallet" style="width: 16px;"></i>
                        <span>Financeiro</span>
                    </button>
                    <button type="button" class="step-more-item record-tab" data-target="tab-anexos">
                        <i class="fas fa-paperclip" style="width: 16px;"></i>
                        <span>Anexos</span>
                    </button>
                    <button type="button" class="step-more-item record-tab" data-target="tab-periodontograma">
                        <i class="fas fa-chart-line" style="width: 16px;"></i>
                        <span>Perio</span>
                    </button>
                </div>
            </div>
        </nav>

        {{-- ==========================================
             ÁREA PRINCIPAL (2 COLUNAS: 1fr / 310px)
             ========================================== --}}
        <div class="care-main-grid">
            {{-- COLUNA DO FORMULÁRIO --}}
            <main class="care-form-column">
                <form id="careRecordForm" action="{{ route('atendimento.registro.save', $selectedConsulta) }}" method="POST">
                    @csrf
                    <input type="hidden" name="odontograma_json" id="odontogramInput" value="{{ e(json_encode($odontogramForJson ?: (object)[])) }}">
                    <input type="hidden" name="submit_action" id="submitActionInput" value="draft">

                    {{-- TAB 1: PACIENTE --}}
                    <div class="tab-pane active" id="tab-paciente">
                        <article class="care-patient-card">
                            <div class="patient-card-header">
                                <h2 class="patient-card-title">Dados do paciente</h2>
                                <button type="button" class="btn-edit-patient-action" onclick="openModal('quickEditPatientModal')">
                                    <i class="fas fa-pencil"></i>
                                    <span>Editar</span>
                                </button>
                            </div>

                            <div class="patient-grid-fields">
                                <div class="patient-field-item">
                                    <i class="far fa-user patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">Nome completo</span>
                                        <span class="patient-field-value" id="displayPatientNome">{{ $selectedConsulta->paciente->nome }}</span>
                                    </div>
                                </div>

                                <div class="patient-field-item">
                                    <i class="far fa-id-card patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">CPF</span>
                                        <span class="patient-field-value" id="displayPatientCpf">{{ $selectedConsulta->paciente->cpf ?: 'Não informado' }}</span>
                                    </div>
                                </div>

                                <div class="patient-field-item">
                                    <i class="fas fa-phone patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">Telefone</span>
                                        <span class="patient-field-value" id="displayPatientTelefone">{{ $formatPhone($selectedConsulta->paciente->celular) }}</span>
                                    </div>
                                </div>

                                <div class="patient-field-item">
                                    <i class="far fa-calendar patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">Data de nascimento</span>
                                        <span class="patient-field-value" id="displayPatientNascimento">
                                            @if($selectedConsulta->paciente->data_nascimento)
                                                {{ $selectedConsulta->paciente->data_nascimento->format('d/m/Y') }}
                                            @else
                                                Não informada
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <div class="patient-field-item">
                                    <i class="far fa-envelope patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">E-mail</span>
                                        <span class="patient-field-value" id="displayPatientEmail">{{ $selectedConsulta->paciente->email ?: 'Não informado' }}</span>
                                    </div>
                                </div>

                                <div class="patient-field-item">
                                    <i class="far fa-address-card patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">Perfil</span>
                                        <span class="patient-field-value">
                                            {{ ucfirst($selectedConsulta->paciente->tipo_prontuario ?? 'Adulto') }}
                                        </span>
                                    </div>
                                </div>

                                @if($selectedConsulta->paciente->tipo_prontuario === 'infantil')
                                    <div class="patient-obs-section" style="border-top:1px solid #f1f5f9; padding-top:14px; margin-top:0;">
                                        <i class="fas fa-shield-halved patient-field-icon"></i>
                                        <div class="patient-field-content" style="width:100%;">
                                            <span class="patient-field-label" style="margin-bottom:8px; color:var(--ink); font-weight:700;">
                                                Responsável Legal
                                            </span>
                                            <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:12px;">
                                                <div><strong style="color:var(--muted);font-size:.74rem;display:block">Nome:</strong><span style="font-weight:700">{{ $selectedConsulta->paciente->responsavel_nome ?: '—' }}</span></div>
                                                <div><strong style="color:var(--muted);font-size:.74rem;display:block">CPF:</strong><span>{{ $selectedConsulta->paciente->responsavel_cpf ?: '—' }}</span></div>
                                                <div><strong style="color:var(--muted);font-size:.74rem;display:block">Telefone:</strong><span>{{ $selectedConsulta->paciente->responsavel_telefone ?: '—' }}</span></div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="patient-obs-section">
                                    <i class="far fa-note-sticky patient-field-icon"></i>
                                    <div class="patient-field-content">
                                        <span class="patient-field-label">Observações cadastrais</span>
                                        <p class="patient-field-value" id="displayPatientObs" style="font-weight: 500; font-size: 0.92rem; color: #334155; margin: 2px 0 0 0;">
                                            {{ $selectedConsulta->paciente->observacoes ?: 'Sem observações cadastradas.' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    {{-- TAB 2: ANAMNESE --}}
                    <div class="tab-pane" id="tab-anamnese" style="display:none">
                        @include('atendimento.partials.tab-anamnese')
                    </div>

                    {{-- TAB 3: EXAMES --}}
                    <div class="tab-pane" id="tab-exames" style="display:none">
                        @include('atendimento.partials.tab-exames')
                    </div>

                    {{-- TAB 4: ODONTOGRAMA --}}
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
                            <div class="odontogram-header" style="margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                                <div>
                                    <h2 class="odontogram-header-title" style="font-size:1.1rem;font-weight:800;color:var(--ink);">Odontograma Interativo</h2>
                                    <div class="odontogram-subtitle" style="font-size:0.82rem;color:var(--muted)">Clique em qualquer dente para alterar status, marcar condições ou superfícies</div>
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
                                    <!-- Q1 -->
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
                                    <!-- Q2 -->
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
                                    <!-- Q4 -->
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
                                    <!-- Q3 -->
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
                                <!-- Decídua Superior -->
                                <div class="arcada upper-arch">
                                    <div class="quadrante">
                                        <div class="quadrante-header"><span class="quadrante-titulo">5º Quadrante</span><span class="quadrante-nome">Superior Direito (Decíduo)</span></div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q5'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">@include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])</div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="quadrante">
                                        <div class="quadrante-header"><span class="quadrante-titulo">6º Quadrante</span><span class="quadrante-nome">Superior Esquerdo (Decíduo)</span></div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q6'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">@include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])</div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <!-- Decídua Inferior -->
                                <div class="arcada lower-arch">
                                    <div class="quadrante">
                                        <div class="quadrante-header"><span class="quadrante-titulo">8º Quadrante</span><span class="quadrante-nome">Inferior Direito (Decíduo)</span></div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q8'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">@include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])</div>
                                                    </button>
                                                    <span class="tooth-number dente-numero">{{ $t['number'] }}</span>
                                                    <div class="tooth-status-dots"></div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="quadrante">
                                        <div class="quadrante-header"><span class="quadrante-titulo">7º Quadrante</span><span class="quadrante-nome">Inferior Esquerdo (Decíduo)</span></div>
                                        <div class="lista-dentes">
                                            @foreach($quadrantesDeciduos['Q7'] as $t)
                                                @php $q = $getQuadrante($t['number']); @endphp
                                                <div class="tooth-item {{ $getToothClasses($t) }}" data-dente="{{ $t['number'] }}" data-quadrante="{{ $q }}">
                                                    <div class="tooth-top-pin"></div>
                                                    <button type="button" class="tooth-button dente-btn {{ $getToothClasses($t) }}" data-tooth="{{ $t['number'] }}" data-dente="{{ $t['number'] }}" data-tone="{{ $t['tone'] ?? '' }}" aria-label="Dente {{ $t['number'] }}">
                                                        <div class="tooth-image-wrap">@include('atendimento.partials.tooth-svg', ['toothNumber' => $t['number']])</div>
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

                    {{-- TAB 5: PLANO --}}
                    <div class="tab-pane" id="tab-plano" style="display:none">
                        @include('atendimento.partials.tab-plano')
                    </div>

                    {{-- TAB 6: EVOLUÇÃO --}}
                    <div class="tab-pane" id="tab-evolucao" style="display:none">
                        <div class="care-card" style="display:grid;gap:16px;">
                            <div class="form-group">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <label>Queixa principal</label>
                                    @if(!$readOnly)<button type="button" class="care-btn-secondary" style="height:30px;padding:0 10px;font-size:.74rem" onclick="openTemplateSelector('queixa_principal')"><i class="fas fa-paste"></i> Template</button>@endif
                                </div>
                                <textarea name="queixa_principal" class="care-textarea" rows="2" placeholder="Queixa principal do paciente" @readonly($readOnly)>{{ old('queixa_principal',$registro?->queixa_principal) }}</textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <div style="display:flex;justify-content:space-between;align-items:center">
                                        <label>Exame clínico</label>
                                        @if(!$readOnly)<button type="button" class="care-btn-secondary" style="height:30px;padding:0 10px;font-size:.74rem" onclick="openTemplateSelector('exame_clinico')"><i class="fas fa-paste"></i> Template</button>@endif
                                    </div>
                                    <textarea name="exame_clinico" class="care-textarea" rows="2" placeholder="Achados do exame clínico" @readonly($readOnly)>{{ old('exame_clinico',$registro?->exame_clinico) }}</textarea>
                                </div>
                                <div class="form-group">
                                    <div style="display:flex;justify-content:space-between;align-items:center">
                                        <label>Diagnóstico</label>
                                        @if(!$readOnly)<button type="button" class="care-btn-secondary" style="height:30px;padding:0 10px;font-size:.74rem" onclick="openTemplateSelector('diagnostico')"><i class="fas fa-paste"></i> Template</button>@endif
                                    </div>
                                    <textarea name="diagnostico" class="care-textarea" rows="2" placeholder="Diagnóstico ou hipótese" @readonly($readOnly)>{{ old('diagnostico',$registro?->diagnostico) }}</textarea>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Conduta realizada</label>
                                <textarea name="conduta_realizada" class="care-textarea" rows="2" placeholder="Conduta e procedimentos" @readonly($readOnly)>{{ old('conduta_realizada',$registro?->conduta_realizada) }}</textarea>
                            </div>

                            <div class="form-row">
                                <div class="form-group"><label>Dente / Região</label><input name="dente_regiao" class="care-input" value="{{ old('dente_regiao',$registro?->dente_regiao) }}" placeholder="Ex: 36, quadrante superior" @readonly($readOnly)></div>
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
                                    <div style="display:flex;justify-content:space-between;align-items:center"><label>Avaliação rápida</label>@if(!$readOnly)<button type="button" class="care-btn-secondary" style="height:30px;padding:0 10px;font-size:.74rem" onclick="openModal('stockModal')"><i class="fas fa-boxes-stacked"></i> Baixa Estoque</button>@endif</div>
                                    <div class="assessment-grid">@foreach($assessmentOptions as $fn=>$f)<div class="assessment-field"><span>{{ $f['label'] }}</span><select name="{{ $fn }}" class="care-input" @disabled($readOnly)>@foreach($f['options'] as $v=>$l)<option value="{{ $v }}" @selected(old($fn,$registro?->{$fn})===$v)>{{ $l }}</option>@endforeach</select></div>@endforeach</div>
                                </div>
                            </div>

                            @include('atendimento.partials.specialty-fields')

                            <div class="form-group">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <label>Notas clínicas</label>
                                    @if(!$readOnly)<button type="button" class="care-btn-secondary" style="height:30px;padding:0 10px;font-size:.74rem" onclick="openTemplateSelector('notes_clinicas')"><i class="fas fa-paste"></i> Template</button>@endif
                                </div>
                                <textarea name="notas_clinicas" class="care-textarea" rows="3" placeholder="Evolução, condutas, observações adicionais" @readonly($readOnly)>{{ old('notas_clinicas',$registro?->notas_clinicas) }}</textarea>
                            </div>

                            <div class="evolucao-footer" style="padding-top:12px;border-top:1px solid #f1f5f9;display:flex;align-items:center;gap:16px;color:var(--muted);font-size:.82rem;font-weight:600;">
                                <span><i class="fas fa-user-doctor"></i> {{ $patient['profissional'] }}</span>
                                <span><i class="far fa-clock"></i> {{ $registro?->updated_at ? $registro->updated_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 7: DOCUMENTOS --}}
                    <div class="tab-pane" id="tab-documentos" style="display:none">
                        @include('atendimento.partials.tab-documentos')
                    </div>

                    {{-- TAB 8: FINANCEIRO --}}
                    <div class="tab-pane" id="tab-financeiro" style="display:none">
                        <div class="care-card" style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
                            <div style="border-right:1px solid #f1f5f9;padding-right:20px">
                                <h3 style="font-size:1.05rem;font-weight:800;color:var(--ink);margin-bottom:16px">Resumo Financeiro</h3>
                                <div style="display:grid;gap:12px">
                                    <div style="display:flex;justify-content:space-between;align-items:center;background:#f0fdf4;padding:14px 18px;border-radius:12px">
                                        <span style="font-size:.88rem;color:#166534;font-weight:700">Total Pago</span>
                                        <strong style="font-size:1.15rem;color:#15803d;margin-left:auto">{{ $financialSummary['paid'] ?? 'R$ 0,00' }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;background:#fef2f2;padding:14px 18px;border-radius:12px">
                                        <span style="font-size:.88rem;color:#991b1b;font-weight:700">Pendente</span>
                                        <strong style="font-size:1.15rem;color:#b91c1c;margin-left:auto">{{ $financialSummary['pending'] ?? 'R$ 0,00' }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;background:#f8fafc;padding:14px 18px;border-radius:12px;border-top:2px solid #e2e8f0">
                                        <span style="font-size:.88rem;color:#475569;font-weight:700">Total Geral</span>
                                        <strong style="font-size:1.15rem;color:#0f172a;margin-left:auto">{{ $financialSummary['total'] ?? 'R$ 0,00' }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <h3 style="font-size:1.05rem;font-weight:800;color:var(--ink);margin-bottom:16px">Orçamentos do Paciente</h3>
                                <div style="display:grid;gap:10px">
                                    @forelse($orcamentos as $orc)
                                        <div style="border:1px solid #e2e8f0;padding:12px;border-radius:12px;display:flex;justify-content:space-between;align-items:center">
                                            <div>
                                                <strong style="display:block;font-size:.88rem">Orçamento #{{ substr($orc->id, 0, 8) }}</strong>
                                                <span style="font-size:.76rem;color:var(--muted)">Criado em {{ $orc->created_at->format('d/m/Y') }}</span>
                                            </div>
                                            <div style="margin-left:auto;text-align:right">
                                                <strong style="display:block;font-size:.92rem;color:var(--accent-dark)">R$ {{ number_format($orc->valor_total, 2, ',', '.') }}</strong>
                                                <span class="status-tag {{ $orc->status === 'aprovado' ? 'live' : 'confirmed' }}" style="font-size:.7rem;padding:2px 8px">{{ ucfirst($orc->status) }}</span>
                                            </div>
                                        </div>
                                    @empty
                                        <div style="color:var(--muted);font-size:.88rem;text-align:center;padding:28px 0">Nenhum orçamento cadastrado para o paciente.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- TAB 9: ANEXOS --}}
                    <div class="tab-pane" id="tab-anexos" style="display:none">
                        @include('atendimento.partials.tab-anexos')
                    </div>

                    {{-- TAB 10: PERIODONTOGRAMA --}}
                    <div class="tab-pane" id="tab-periodontograma" style="display:none">
                        @include('atendimento.partials.tab-periodontograma')
                    </div>
                </form>
            </main>

            {{-- COLUNA LATERAL DIREITA: CONSULTA DE HOJE --}}
            <aside class="care-today-column">
                <article class="care-today-card">
                    <h2 class="today-card-title">Consulta de hoje</h2>

                    <div class="today-info-list">
                        <div class="today-info-row">
                            <span class="today-info-label">
                                <i class="far fa-user"></i>
                                Profissional
                            </span>
                            <span class="today-info-value">{{ $patient['profissional'] ?? 'Administrador' }}</span>
                        </div>

                        <div class="today-info-row">
                            <span class="today-info-label">
                                <i class="far fa-file-lines"></i>
                                Plano
                            </span>
                            <span class="today-info-value">
                                @if($selectedConsulta->paciente?->modalidade_atendimento === 'plano' && $selectedConsulta->paciente->plano)
                                    {{ $selectedConsulta->paciente->plano->nome }}
                                @else
                                    Consulta avulsa
                                @endif
                            </span>
                        </div>

                        <div class="today-info-row">
                            <span class="today-info-label">
                                <i class="far fa-clipboard"></i>
                                Procedimentos
                            </span>
                            <span class="today-info-value">{{ $procedimentosRealizados->count() }} realizados</span>
                        </div>

                        <div class="today-info-row" style="border-bottom:none;">
                            <span class="today-info-label">
                                <i class="fas fa-circle-dollar-to-slot"></i>
                                Financeiro
                            </span>
                            <span class="today-info-value is-financial">
                                {{ $financialSummary['pending'] ?? 'R$ 0,00' }} pendente
                            </span>
                        </div>
                    </div>

                    <a href="{{ $patient['record_url'] ?? route('pacientes.index') }}" class="btn-open-record-link">
                        <div style="display:flex;align-items:center;gap:8px">
                            <i class="far fa-folder-open"></i>
                            <span>Abrir prontuário</span>
                        </div>
                        <i class="fas fa-arrow-up-right-from-square" style="font-size:0.78rem"></i>
                    </a>

                    {{-- HISTÓRICO RECENTE --}}
                    <div class="today-history-section">
                        <div class="today-history-title">Histórico recente</div>
                        @php
                            $recentHistory = $historyItems->take(2);
                        @endphp
                        @forelse($recentHistory as $hItem)
                            <a href="{{ $patient['record_url'] ?? '#' }}" class="today-history-row">
                                <div class="today-history-left">
                                    <i class="far fa-calendar"></i>
                                    <span>{{ $hItem['date'] }} &nbsp;•&nbsp; {{ $hItem['label'] }}</span>
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        @empty
                            <a href="{{ $patient['record_url'] ?? '#' }}" class="today-history-row">
                                <div class="today-history-left">
                                    <i class="far fa-calendar"></i>
                                    <span>22/07/2026 &nbsp;•&nbsp; Avaliação</span>
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <a href="{{ $patient['record_url'] ?? '#' }}" class="today-history-row">
                                <div class="today-history-left">
                                    <i class="far fa-calendar"></i>
                                    <span>05/07/2026 &nbsp;•&nbsp; Avaliação</span>
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        @endforelse
                    </div>
                </article>
            </aside>
        </div>

        {{-- ==========================================
             BARRA FIXA DE AÇÕES (INFERIOR)
             ========================================== --}}
        <footer class="care-fixed-bottom-bar">
            <div class="bottom-autosave-wrap">
                <div class="autosave-check-icon" id="bottomAutosaveIcon">
                    <i class="fas fa-check"></i>
                </div>
                <div class="autosave-text-group">
                    <span class="autosave-primary-text" id="bottomAutosavePrimary">Rascunho salvo agora</span>
                    <span class="autosave-secondary-text" id="bottomAutosaveSecondary">Há poucos segundos</span>
                </div>
            </div>

            <div class="bottom-actions-group">
                <button type="submit" form="careRecordForm" name="submit_action" value="draft" class="care-btn-secondary" @disabled($readOnly)>
                    <i class="far fa-floppy-disk"></i>
                    <span>Salvar rascunho</span>
                </button>

                <button type="button" class="care-btn-primary" @disabled($readOnly) onclick="openFinishChecklist()">
                    <i class="fas fa-check"></i>
                    <span>Finalizar atendimento</span>
                </button>
            </div>
        </footer>
    @else
        {{-- NENHUMA CONSULTA SELECIONADA --}}
        <article class="care-card" style="text-align:center;padding:50px 20px;">
            <div style="max-width:440px;margin:0 auto;display:grid;gap:14px;">
                <i class="far fa-calendar-days" style="font-size:3rem;color:var(--muted);opacity:0.6;"></i>
                <h3 style="font-size:1.2rem;font-weight:800;color:var(--ink);">Nenhuma consulta selecionada</h3>
                <p style="font-size:0.88rem;color:var(--muted);">Selecione um paciente na agenda para iniciar o atendimento clínico.</p>
                <a href="{{ route('agenda.index') }}" class="care-btn-primary" style="justify-self:center;text-decoration:none;margin-top:8px;">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Ir para a Agenda</span>
                </a>
            </div>
        </article>
    @endif
</div>

{{-- MODALS --}}
@if($hasConsulta)
    @include('atendimento.partials.modals')
    @include('atendimento.partials.checklist-finalizacao')
    @include('atendimento.partials.tooth-panel')
    @include('atendimento.partials.signature-pad')
    @include('atendimento.partials.template-selector')
    @include('atendimento.partials.lab-order-modal')
    @include('atendimento.partials.inventory-modal')
    @include('atendimento.partials.photo-comparison-modal')

    {{-- Modal: Edição Rápida do Paciente --}}
    <div class="modal-overlay" id="quickEditPatientModal">
        <div class="modal-box" style="max-width: 520px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
                <h3 style="font-size:1.15rem;font-weight:800;color:var(--ink);display:flex;align-items:center;gap:8px;">
                    <i class="fas fa-user-pen" style="color:var(--accent)"></i> Editar Dados do Paciente
                </h3>
                <button type="button" class="btn-more-actions" style="width:32px;height:32px;" onclick="closeModal('quickEditPatientModal')">
                    <i class="fas fa-times" style="font-size:0.9rem"></i>
                </button>
            </div>
            <form id="quickEditPatientForm" onsubmit="saveQuickPatient(event)">
                <div style="display:grid;gap:14px;">
                    <div class="form-group">
                        <label>Nome completo</label>
                        <input type="text" id="edit_pac_nome" class="care-input" value="{{ $selectedConsulta->paciente->nome }}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Telefone / WhatsApp</label>
                            <input type="text" id="edit_pac_celular" class="care-input" value="{{ $selectedConsulta->paciente->celular }}">
                        </div>
                        <div class="form-group">
                            <label>CPF</label>
                            <input type="text" id="edit_pac_cpf" class="care-input" value="{{ $selectedConsulta->paciente->cpf }}">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>E-mail</label>
                            <input type="email" id="edit_pac_email" class="care-input" value="{{ $selectedConsulta->paciente->email }}">
                        </div>
                        <div class="form-group">
                            <label>Data de nascimento</label>
                            <input type="date" id="edit_pac_nascimento" class="care-input" value="{{ $selectedConsulta->paciente->data_nascimento?->format('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Observações cadastrais</label>
                        <textarea id="edit_pac_observacoes" class="care-textarea" rows="2">{{ $selectedConsulta->paciente->observacoes }}</textarea>
                    </div>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="care-btn-secondary" onclick="closeModal('quickEditPatientModal')">Cancelar</button>
                    <button type="submit" class="care-btn-primary" id="savePatientBtn">
                        <i class="fas fa-check"></i>
                        <span>Salvar alterações</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Cancelar Consulta --}}
    <div class="modal-overlay" id="cancelConsultaModal">
        <div class="modal-box" style="max-width: 440px; text-align: center;">
            <i class="fas fa-triangle-exclamation" style="font-size:2.8rem;color:#f59e0b;margin-bottom:12px;"></i>
            <h3 style="font-size:1.15rem;font-weight:800;color:var(--ink);margin-bottom:8px;">Cancelar consulta?</h3>
            <p style="font-size:0.86rem;color:var(--muted);margin-bottom:20px;">Deseja realmente alterar o status desta consulta para cancelada na agenda?</p>
            <div style="display:flex;gap:10px;justify-content:center;">
                <button type="button" class="care-btn-secondary" onclick="closeModal('cancelConsultaModal')">Não, voltar</button>
                <form action="{{ route('agenda.update', $selectedConsulta->id) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="cancelada">
                    <button type="submit" class="care-btn-primary" style="background:#ef4444;box-shadow:0 4px 14px rgba(239,68,68,0.3);">
                        Sim, cancelar consulta
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
    @include('atendimento.partials.scripts')
@endpush
