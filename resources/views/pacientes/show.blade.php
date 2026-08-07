@extends('layouts.app')

@section('page-title', 'Prontuário - ' . $paciente->nome)

@php
    $initials = function (?string $name) {
        return collect(preg_split('/\s+/', trim($name ?: 'Paciente')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('');
    };

    $formatDate = fn ($date, $withTime = false) => $date ? $date->format($withTime ? 'd/m/Y \à\s H:i' : 'd/m/Y') : '—';
    $isPlanPatient = $paciente->modalidade_atendimento === 'plano' && $paciente->plano;
    $planItems = collect($paciente->plano?->itens_inclusos ?? [])->filter()->values();
    $planPrice = $paciente->plano ? 'R$ ' . number_format((float) $paciente->plano->valor, 2, ',', '.') : null;
    $planRecurrence = $paciente->plano ? (\App\Models\Plano::RECORRENCIAS[$paciente->plano->recorrencia] ?? ucfirst($paciente->plano->recorrencia)) : null;
@endphp

@push('styles')
<style>
    .prontuario-page {
        display: grid;
        gap: 20px;
    }

    .prontuario-header {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(202, 217, 237, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
        padding: 24px 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
    }

    .patient-identity {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .patient-avatar {
        width: 84px;
        height: 84px;
        border-radius: 28px;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
        color: white;
        display: grid;
        place-items: center;
        font-size: 1.8rem;
        font-weight: 800;
        box-shadow: 0 12px 24px rgba(24, 184, 190, 0.2);
    }

    .patient-info h1 {
        font-size: 1.8rem;
        letter-spacing: -0.05em;
        margin-bottom: 6px;
    }

    .patient-badges {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--muted);
        font-size: 0.94rem;
    }

    .header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .prontuario-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 20px;
        align-items: start;
    }

    .main-content, .side-content {
        display: grid;
        gap: 20px;
    }

    .record-card {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(202, 217, 237, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
        overflow: hidden;
    }

    .card-head {
        padding: 24px 24px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .card-head h3 {
        font-size: 1.15rem;
        letter-spacing: -0.03em;
    }

    .tabs-nav {
        display: flex;
        gap: 24px;
        padding: 0 24px;
        border-bottom: 1px solid rgba(223, 233, 244, 0.8);
    }

    .tab-item {
        padding: 12px 0;
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--muted);
        cursor: pointer;
        position: relative;
    }

    .tab-item.active {
        color: var(--accent-dark);
    }

    .tab-item.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--accent);
        border-radius: 99px;
    }

    .tab-content {
        padding: 24px;
    }

    .history-timeline {
        display: grid;
        gap: 20px;
    }

    .timeline-entry {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 24px;
        position: relative;
    }

    .timeline-entry::before {
        content: '';
        position: absolute;
        left: 140px;
        top: 0;
        bottom: -20px;
        width: 1px;
        background: rgba(223, 233, 244, 0.8);
        transform: translateX(-50%);
    }

    .timeline-entry:last-child::before {
        display: none;
    }

    .entry-date {
        text-align: right;
        padding-top: 4px;
    }

    .entry-date strong {
        display: block;
        font-size: 0.94rem;
        color: var(--ink);
    }

    .entry-date span {
        font-size: 0.78rem;
        color: var(--muted);
    }

    .entry-content {
        background: #f8fbff;
        border: 1px solid rgba(223, 233, 244, 0.8);
        border-radius: 20px;
        padding: 20px;
        position: relative;
    }

    .entry-content::after {
        content: '';
        position: absolute;
        left: -12px;
        top: 14px;
        width: 12px;
        height: 12px;
        background: var(--accent);
        border: 3px solid white;
        border-radius: 99px;
        transform: translateX(-50%);
        z-index: 2;
    }

    .entry-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .entry-type {
        font-size: 0.94rem;
        font-weight: 800;
        color: var(--ink);
    }

    .entry-meta {
        font-size: 0.82rem;
        color: var(--muted);
    }

    .entry-notes {
        font-size: 0.9rem;
        line-height: 1.6;
        color: #4b5e7a;
        background: white;
        padding: 14px;
        border-radius: 12px;
        border: 1px solid rgba(223, 233, 244, 0.6);
        white-space: pre-wrap;
    }

    .empty-state {
        text-align: center;
        padding: 48px;
        color: var(--muted);
    }

    .empty-state i {
        font-size: 2.5rem;
        opacity: 0.3;
        margin-bottom: 16px;
    }

    .financial-card {
        padding: 20px;
    }

    .stat-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .stat-row:last-child {
        margin-bottom: 0;
    }

    .stat-label {
        font-size: 0.88rem;
        color: var(--muted);
    }

    .stat-value {
        font-size: 1rem;
        font-weight: 800;
        color: var(--ink);
    }

    .progress-bar {
        height: 8px;
        background: #eef2f8;
        border-radius: 99px;
        margin-top: 16px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: var(--accent);
        border-radius: 99px;
    }

    .side-section {
        padding: 20px;
    }

    .obs-box {
        background: #fff9eb;
        border: 1px solid #ffeeba;
        color: #856404;
        border-radius: 16px;
        padding: 14px;
        font-size: 0.88rem;
        line-height: 1.6;
    }

    .plan-box {
        display: grid;
        gap: 12px;
        padding: 16px;
        border-radius: 18px;
        background: #f8fbff;
        border: 1px solid rgba(210, 223, 240, 0.82);
    }

    .plan-box-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .plan-box strong {
        display: block;
        font-size: 0.98rem;
        color: var(--ink);
    }

    .plan-box span,
    .plan-box p {
        color: var(--muted);
        font-size: 0.84rem;
        line-height: 1.5;
    }

    .plan-list {
        display: grid;
        gap: 8px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .plan-list li {
        display: flex;
        gap: 8px;
        color: var(--muted);
        font-size: 0.84rem;
        line-height: 1.45;
    }

    .plan-list i {
        color: var(--accent-dark);
        margin-top: 3px;
        font-size: 0.74rem;
    }

    .ghost-button {
        min-height: 44px;
        padding: 0 16px;
        border-radius: 14px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 700;
        background: white;
        color: var(--ink);
    }

    .primary-button {
        min-height: 44px;
        padding: 0 20px;
        border-radius: 14px;
        border: 0;
        background: var(--accent);
        color: white;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 800;
        box-shadow: 0 8px 16px rgba(24, 184, 190, 0.2);
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--muted);
        text-decoration: none;
        font-size: 0.9rem;
        margin-bottom: 12px;
        font-weight: 700;
    }

    .back-link:hover {
        color: var(--accent-dark);
    }

    /* Modais */
    .modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(22, 53, 102, 0.42);
        backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        padding: 20px;
        overflow-y: auto;
    }

    .modal-overlay.is-active {
        opacity: 1;
        visibility: visible;
    }

    .modal-card {
        width: 100%;
        max-width: 580px;
        max-height: calc(100vh - 40px);
        background: #ffffff;
        border-radius: 32px;
        box-shadow: 0 32px 64px rgba(22, 53, 102, 0.18);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transform: translateY(20px);
        transition: transform 0.4s cubic-bezier(0.23, 1, 0.32, 1);
        margin: auto;
    }

    .modal-card > form {
        display: flex;
        flex-direction: column;
        max-height: 100%;
        overflow: hidden;
        flex: 1;
    }

    .modal-overlay.is-active .modal-card {
        transform: translateY(0);
    }

    .modal-head {
        padding: 28px 32px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
        border-bottom: 1px solid rgba(210, 223, 240, 0.5);
        flex-shrink: 0;
    }

    .modal-head h3 {
        font-size: 1.4rem;
        letter-spacing: -0.04em;
    }

    .btn-close-modal {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        border: 0;
        background: rgba(113, 135, 165, 0.1);
        color: var(--muted);
        cursor: pointer;
        display: grid;
        place-items: center;
        transition: all 0.2s ease;
    }

    .btn-close-modal:hover {
        background: rgba(113, 135, 165, 0.2);
        color: var(--ink);
    }

    .modal-body {
        padding: 32px;
        overflow-y: auto;
        flex: 1;
    }

    @media (max-width: 640px) {
        .modal-overlay {
            padding: 12px;
        }

        .modal-card {
            border-radius: 20px;
            max-height: calc(100vh - 24px);
        }

        .modal-head {
            padding: 18px 20px;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-footer {
            padding: 16px 20px 20px;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-group.full {
            grid-column: span 1;
        }
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group.full {
        grid-column: span 2;
    }

    .plan-fields {
        grid-column: 1 / -1;
        display: none;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        padding: 16px;
        border-radius: 18px;
        background: rgba(248, 251, 255, 0.9);
        border: 1px solid rgba(210, 223, 240, 0.72);
    }

    .plan-fields.is-active {
        display: grid;
    }

    .plan-inclusions-preview {
        grid-column: 1 / -1;
        padding: 14px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px dashed rgba(210, 223, 240, 0.96);
        color: var(--muted);
        font-size: 0.84rem;
        line-height: 1.55;
    }

    .plan-inclusions-preview strong {
        display: block;
        color: var(--ink);
        margin-bottom: 8px;
        font-size: 0.88rem;
    }

    .plan-inclusions-preview ul {
        display: grid;
        gap: 6px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .plan-inclusions-preview li {
        display: flex;
        gap: 8px;
    }

    .plan-inclusions-preview li::before {
        content: '✓';
        color: var(--accent-dark);
        font-weight: 800;
    }

    .form-group label {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--ink);
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        height: 48px;
        padding: 0 16px;
        border-radius: 14px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        background: #fcfdfe;
        font-size: 0.94rem;
        color: var(--ink);
        transition: all 0.2s ease;
    }

    .form-group textarea {
        height: auto;
        padding: 12px 16px;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 4px rgba(24, 184, 190, 0.08);
        background: #ffffff;
    }

    .modal-footer {
        padding: 24px 32px 32px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        border-top: 1px solid rgba(210, 223, 240, 0.4);
    }
</style>
@endpush

@section('content')
<div class="prontuario-page">
    <a href="{{ route('pacientes.index') }}" class="back-link">
        <i class="fas fa-arrow-left"></i>
        Voltar para lista de pacientes
    </a>

    <header class="prontuario-header">
        <div class="patient-identity">
            <div class="patient-avatar">
                @if($paciente->foto_perfil)
                    <img src="{{ asset('storage/' . $paciente->foto_perfil) }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                @else
                    {{ $initials($paciente->nome) }}
                @endif
            </div>
            <div class="patient-info">
                <h1>{{ $paciente->nome }}</h1>
                <div class="patient-badges">
                    <span>{{ $paciente->data_nascimento ? $paciente->data_nascimento->age . ' anos' : 'Idade não informada' }}</span>
                    @if($paciente->cpf)
                        • <span>CPF: {{ $paciente->cpf }}</span>
                    @endif
                    • <span>{{ $paciente->celular }}</span>
                    • <span>{{ $isPlanPatient ? 'Plano ' . $paciente->plano->nome : 'Consulta avulsa' }}</span>
                </div>
            </div>
        </div>

        <div class="header-actions">
            <a href="https://wa.me/55{{ preg_replace('/\D/', '', $paciente->celular) }}" target="_blank" class="ghost-button">
                <i class="fab fa-whatsapp"></i>
                WhatsApp
            </a>
            <a href="{{ route('agenda.index', ['patient_id' => $paciente->id]) }}" class="primary-button">
                <i class="fas fa-calendar-plus"></i>
                Novo Agendamento
            </a>
        </div>
    </header>

    <div class="prontuario-layout">
        <div class="main-content">
            <section class="record-card">
                <div class="card-head">
                    <h3>Histórico Clínico e Evolução</h3>
                    <div class="header-actions">
                         <div class="ghost-button" style="padding: 0 10px;"><i class="fas fa-filter"></i></div>
                    </div>
                </div>

                <div class="tabs-nav">
                    <div class="tab-item active">Timeline</div>
                    <div class="tab-item">Consultas</div>
                    <div class="tab-item">Arquivos</div>
                    <div class="tab-item">Financeiro</div>
                </div>

                <div class="tab-content">
                    <div class="history-timeline">
                        @forelse($paciente->consultas as $consulta)
                            <article class="timeline-entry">
                                <div class="entry-date">
                                    <strong>{{ $consulta->data_hora->format('d/m/Y') }}</strong>
                                    <span>{{ $consulta->data_hora->format('H:i') }}</span>
                                </div>
                                <div class="entry-content">
                                    <div class="entry-head">
                                        <div class="entry-type">{{ $consulta->tipoConsulta?->nome ?? 'Consulta' }}</div>
                                        <div class="entry-meta">
                                            <i class="fas fa-user-doctor"></i> {{ $consulta->profissional?->name ?? 'Profissional' }}
                                        </div>
                                    </div>
                                    
                                    @if($consulta->atendimentoRegistro)
                                        <div class="entry-notes">
                                            {{ $consulta->atendimentoRegistro->notas_clinicas ?: 'Consulta finalizada sem notas adicionais.' }}
                                        </div>
                                        @php
                                            $procedimentosRealizados = collect($consulta->atendimentoRegistro->plano_dia ?? [])->filter(fn($p) => $p['done'] ?? false);
                                        @endphp
                                        
                                        @if($procedimentosRealizados->isNotEmpty())
                                            <div style="margin-top: 12px;">
                                                <small style="display: block; color: var(--muted); font-size: 0.7rem; font-weight: 800; text-transform: uppercase; margin-bottom: 6px;">Procedimentos Realizados</small>
                                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                    @foreach($procedimentosRealizados as $item)
                                                        <span style="font-size: 0.75rem; background: #eef4fa; padding: 4px 12px; border-radius: 99px; color: #3b82f6; font-weight: 700; border: 1px solid rgba(59, 130, 246, 0.15);">
                                                            <i class="fas fa-check" style="font-size: 0.6rem; color: var(--success);"></i> {{ $item['label'] }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        <p style="color: var(--muted); font-size: 0.88rem; font-style: italic;">
                                            Registro clínico ainda não preenchido para esta consulta.
                                        </p>
                                    @endif

                                    <div style="margin-top: 14px; display: flex; justify-content: flex-end;">
                                        <a href="{{ route('atendimento.index', ['consulta_id' => $consulta->id]) }}" class="ghost-button" style="font-size: 0.8rem; min-height: 32px;">
                                            Ver atendimento completo
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="empty-state">
                                <i class="fas fa-folder-open"></i>
                                <p>Este paciente ainda não possui histórico clínico registrado.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>

        <div class="side-content">
            <section class="record-card side-section">
                <div class="card-head" style="padding: 0 0 16px;">
                    <h3>Plano do Paciente</h3>
                </div>
                <div class="plan-box">
                    <div class="plan-box-head">
                        <div>
                            <strong>{{ $isPlanPatient ? $paciente->plano->nome : 'Consulta avulsa' }}</strong>
                            <span>{{ $isPlanPatient ? $planPrice . ' / ' . $planRecurrence : 'Paciente paga por consulta ou procedimento realizado.' }}</span>
                        </div>
                        <i class="fas {{ $isPlanPatient ? 'fa-id-card' : 'fa-receipt' }}" style="color: var(--accent-dark);"></i>
                    </div>

                    @if($isPlanPatient)
                        @if($paciente->plano->descricao)
                            <p>{{ $paciente->plano->descricao }}</p>
                        @endif

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                            <div>
                                <small style="color: var(--muted); font-size: 0.7rem; text-transform: uppercase; font-weight: 700;">Início</small>
                                <div style="font-size: 0.88rem; font-weight: 800;">{{ $formatDate($paciente->plano_inicio) }}</div>
                            </div>
                            <div>
                                <small style="color: var(--muted); font-size: 0.7rem; text-transform: uppercase; font-weight: 700;">Fim</small>
                                <div style="font-size: 0.88rem; font-weight: 800;">{{ $formatDate($paciente->plano_fim) }}</div>
                            </div>
                        </div>

                        @if($planItems->isNotEmpty())
                            <ul class="plan-list">
                                @foreach($planItems as $item)
                                    <li><i class="fas fa-check"></i><span>{{ $item }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                </div>
            </section>

            <section class="record-card side-section">
                <div class="card-head" style="padding: 0 0 16px;">
                    <h3>Observações Fixas</h3>
                </div>
                <div class="obs-box">
                    <i class="fas fa-triangle-exclamation" style="margin-right: 6px;"></i>
                    {{ $paciente->observacoes ?: 'Nenhuma observação clínica crítica registrada para este paciente.' }}
                </div>
            </section>

            <section class="record-card financial-card">
                <div class="card-head" style="padding: 0 0 16px;">
                    <h3>Resumo Financeiro</h3>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Total Pago</span>
                    <span class="stat-value" style="color: var(--success);">{{ $financialSummary['paid'] }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Pendente</span>
                    <span class="stat-value" style="color: var(--danger);">{{ $financialSummary['pending'] }}</span>
                </div>
                <div class="stat-row" style="margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(223, 233, 244, 0.8);">
                    <span class="stat-label" style="font-weight: 800; color: var(--ink);">Total Geral</span>
                    <span class="stat-value">{{ $financialSummary['total'] }}</span>
                </div>
                
                <div class="progress-bar">
                    <div class="progress-fill" style="width: {{ $financialSummary['coverage'] }}%;"></div>
                </div>
                <p style="font-size: 0.78rem; color: var(--muted); margin-top: 10px; text-align: center;">
                    {{ $financialSummary['coverage'] }}% do valor total já foi liquidado.
                </p>
            </section>

            <section class="record-card side-section">
                <div class="card-head" style="padding: 0 0 16px;">
                    <h3>Dados Cadastrais</h3>
                </div>
                <div style="display: grid; gap: 12px;">
                    <div>
                        <small style="color: var(--muted); font-size: 0.7rem; text-transform: uppercase; font-weight: 700;">E-mail</small>
                        <div style="font-size: 0.9rem; font-weight: 700;">{{ $paciente->email ?: 'Não informado' }}</div>
                    </div>
                    <div>
                        <small style="color: var(--muted); font-size: 0.7rem; text-transform: uppercase; font-weight: 700;">Data Nasc.</small>
                        <div style="font-size: 0.9rem; font-weight: 700;">{{ $formatDate($paciente->data_nascimento) }}</div>
                    </div>
                    <div>
                        <small style="color: var(--muted); font-size: 0.7rem; text-transform: uppercase; font-weight: 700;">Preferência Lembrete</small>
                        <div style="font-size: 0.9rem; font-weight: 700; text-transform: capitalize;">{{ $paciente->preferencia_lembrete ?: 'Não informado' }}</div>
                    </div>
                    <div>
                        <small style="color: var(--muted); font-size: 0.7rem; text-transform: uppercase; font-weight: 700;">Modalidade</small>
                        <div style="font-size: 0.9rem; font-weight: 700;">{{ $isPlanPatient ? 'Plano recorrente' : 'Consulta avulsa' }}</div>
                    </div>
                </div>
                <button type="button" class="ghost-button" style="width: 100%; margin-top: 16px;" id="openEditModal" data-patient="{{ json_encode($paciente) }}">
                    Editar Cadastro
                </button>
            </section>
        </div>
    </div>
</div>

<!-- Modal Editar Paciente -->
<div class="modal-overlay" id="editPatientModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Editar Paciente</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form id="editPatientForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Nome Completo</label>
                        <input type="text" name="nome" id="edit_nome" required>
                    </div>
                    <div class="form-group">
                        <label>Celular / WhatsApp</label>
                        <input type="text" name="celular" id="edit_celular" required>
                    </div>
                    <div class="form-group">
                        <label>CPF</label>
                        <input type="text" name="cpf" id="edit_cpf">
                    </div>
                    <div class="form-group">
                        <label>E-mail</label>
                        <input type="email" name="email" id="edit_email">
                    </div>
                    <div class="form-group">
                        <label>Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="edit_data_nascimento">
                    </div>
                    <div class="form-group full">
                        <label>Preferência de Lembrete</label>
                        <select name="preferencia_lembrete" id="edit_preferencia_lembrete">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                            <option value="email">E-mail</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label>Forma de atendimento</label>
                        <select name="modalidade_atendimento" id="edit_modalidade_atendimento">
                            <option value="avulso">Consulta avulsa</option>
                            <option value="plano">Plano recorrente</option>
                        </select>
                    </div>
                    <div class="plan-fields" id="edit_plan_fields">
                        <div class="form-group full">
                            <label>Plano do paciente</label>
                            <select name="plano_id" id="edit_plano_id" class="plan-select" data-preview="edit_plan_preview">
                                <option value="">Selecione um plano</option>
                                @foreach ($planos as $plano)
                                    <option
                                        value="{{ $plano->id }}"
                                        data-price="{{ 'R$ ' . number_format((float) $plano->valor, 2, ',', '.') }}"
                                        data-recurrence="{{ \App\Models\Plano::RECORRENCIAS[$plano->recorrencia] ?? ucfirst($plano->recorrencia) }}"
                                        data-items='@json($plano->itens_inclusos ?? [])'
                                    >
                                        {{ $plano->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Início do plano</label>
                            <input type="date" name="plano_inicio" id="edit_plano_inicio">
                        </div>
                        <div class="form-group">
                            <label>Fim do plano</label>
                            <input type="date" name="plano_fim" id="edit_plano_fim">
                        </div>
                        <div class="plan-inclusions-preview" id="edit_plan_preview">
                            Selecione um plano para visualizar o que ele inclui.
                        </div>
                    </div>
                    <div class="form-group full">
                        <label>Observações Clínicas</label>
                        <textarea name="observacoes" id="edit_observacoes" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ghost-button close-modal">Cancelar</button>
                <button type="submit" class="primary-button">Salvar Alterações</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        const renderPlanPreview = (prefix) => {
            const select = document.getElementById(`${prefix}_plano_id`);
            const preview = document.getElementById(`${prefix}_plan_preview`);
            if (!select || !preview) return;

            const option = select.options[select.selectedIndex];
            if (!option || !option.value) {
                preview.innerHTML = 'Selecione um plano para visualizar o que ele inclui.';
                return;
            }

            let items = [];
            try {
                items = JSON.parse(option.dataset.items || '[]');
            } catch (error) {
                items = [];
            }

            const price = option.dataset.price || 'R$ 0,00';
            const recurrence = option.dataset.recurrence || 'Mensal';
            const list = items.length
                ? `<ul>${items.map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>`
                : '<span>Nenhum item incluso informado para este plano.</span>';

            preview.innerHTML = `<strong>${escapeHtml(option.text.trim())} - ${escapeHtml(price)} / ${escapeHtml(recurrence)}</strong>${list}`;
        };

        const updatePlanFields = (prefix, clear = false) => {
            const mode = document.getElementById(`${prefix}_modalidade_atendimento`);
            const fields = document.getElementById(`${prefix}_plan_fields`);
            const select = document.getElementById(`${prefix}_plano_id`);
            const startsAt = document.getElementById(`${prefix}_plano_inicio`);
            const endsAt = document.getElementById(`${prefix}_plano_fim`);
            if (!mode || !fields) return;

            const isPlan = mode.value === 'plano';
            fields.classList.toggle('is-active', isPlan);

            if (!isPlan && clear) {
                if (select) select.value = '';
                if (startsAt) startsAt.value = '';
                if (endsAt) endsAt.value = '';
            }

            renderPlanPreview(prefix);
        };

        ['edit'].forEach(prefix => {
            document.getElementById(`${prefix}_modalidade_atendimento`)?.addEventListener('change', () => updatePlanFields(prefix, true));
            document.getElementById(`${prefix}_plano_id`)?.addEventListener('change', () => renderPlanPreview(prefix));
            updatePlanFields(prefix);
        });

        // Edit Patient Modal
        const btnEdit = document.getElementById('openEditModal');
        if (btnEdit) {
            btnEdit.addEventListener('click', function() {
                const patient = JSON.parse(this.dataset.patient);
                const form = document.getElementById('editPatientForm');
                
                // Set form action
                form.action = `/pacientes/${patient.id}`;
                
                // Fill fields
                document.getElementById('edit_nome').value = patient.nome;
                document.getElementById('edit_celular').value = patient.celular;
                document.getElementById('edit_cpf').value = patient.cpf || '';
                document.getElementById('edit_email').value = patient.email || '';
                document.getElementById('edit_data_nascimento').value = patient.data_nascimento ? patient.data_nascimento.split('T')[0] : '';
                document.getElementById('edit_preferencia_lembrete').value = patient.preferencia_lembrete || 'whatsapp';
                document.getElementById('edit_modalidade_atendimento').value = patient.modalidade_atendimento || 'avulso';
                document.getElementById('edit_plano_id').value = patient.plano_id || '';
                document.getElementById('edit_plano_inicio').value = patient.plano_inicio ? patient.plano_inicio.split('T')[0] : '';
                document.getElementById('edit_plano_fim').value = patient.plano_fim ? patient.plano_fim.split('T')[0] : '';
                document.getElementById('edit_observacoes').value = patient.observacoes || '';
                updatePlanFields('edit');
                
                document.getElementById('editPatientModal').classList.add('is-active');
            });
        }

        // Close modals on button click or overlay click
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const modal = e.target.closest('.modal-overlay');
                if (modal) modal.classList.remove('is-active');
            });
        });

        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) overlay.classList.remove('is-active');
            });
        });
    });
</script>
@endpush
