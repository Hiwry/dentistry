@extends('layouts.app')

@section('page-title', 'Pacientes / ' . $paciente->nome)

@section('topbar-left')
<div class="topbar-prontuario-left">
    <a href="{{ route('pacientes.index') }}" class="topbar-back-arrow" title="Voltar para Pacientes">
        <i class="fas fa-arrow-left"></i>
    </a>

    <nav class="topbar-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('pacientes.index') }}" class="breadcrumb-parent">Pacientes</a>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current">{{ $paciente->nome }}</span>
    </nav>

    <div class="dropdown-wrapper">
        <div class="clinic-chip" id="clinicSwitcherTrigger">
            <i class="fas fa-briefcase-medical"></i>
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
            <div class="clinic-switcher-item">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-hospital" style="color: var(--muted);"></i>
                    <span style="font-weight: 600; font-size: 0.9rem;">Unidade Sul</span>
                </div>
            </div>
            <div class="clinic-switcher-item">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-hospital" style="color: var(--muted);"></i>
                    <span style="font-weight: 600; font-size: 0.9rem;">Unidade Norte</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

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

    // Calcular idade
    $idadeTexto = $paciente->data_nascimento ? $paciente->data_nascimento->age . ' anos' : 'Idade não informada';
    $modalidadeTexto = $isPlanPatient ? ('Plano ' . $paciente->plano->nome) : 'Consulta avulsa';

    // Formatar WhatsApp link
    $cleanPhone = preg_replace('/\D/', '', $paciente->celular ?? '');
    $whatsappUrl = $cleanPhone ? 'https://wa.me/55' . $cleanPhone : '#';

    // Consultas ou atendimentos de demonstração se lista estiver vazia
    $hasRealConsultas = $paciente->consultas->isNotEmpty();
@endphp

@push('styles')
<style>
    /* Topbar styling adjustments */
    .topbar-prontuario-left {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .topbar-back-arrow {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #475569;
        background: #ffffff;
        border: 1px solid rgba(205, 219, 238, 0.9);
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
    }

    .topbar-back-arrow:hover {
        background: #f1f7fe;
        color: #18b8be;
        border-color: #18b8be;
        transform: translateX(-2px);
    }

    .topbar-breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.98rem;
        margin-right: 4px;
    }

    .breadcrumb-parent {
        color: #64748b;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.18s ease;
    }

    .breadcrumb-parent:hover {
        color: #18b8be;
    }

    .breadcrumb-sep {
        color: #94a3b8;
        font-size: 0.88rem;
    }

    .breadcrumb-current {
        color: #163566;
        font-weight: 800;
        letter-spacing: -0.02em;
    }

    /* Prontuario container */
    .prontuario-wrapper {
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* 1. Patient Identity Card (Ficha Horizontal Compacta) */
    .patient-header-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(210, 226, 243, 0.85);
        box-shadow: 0 4px 18px rgba(30, 64, 110, 0.04);
        padding: 16px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .patient-main-info {
        display: flex;
        align-items: center;
        gap: 18px;
        min-width: 0;
    }

    .patient-avatar-box {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0284c7 0%, #06b6d4 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(6, 182, 212, 0.25);
        overflow: hidden;
    }

    .patient-avatar-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .patient-meta-block {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }

    .patient-name-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #163566;
        letter-spacing: -0.03em;
        line-height: 1.2;
    }

    .patient-subdetails {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 0.88rem;
        color: #64748b;
        font-weight: 500;
    }

    .patient-subdetails .dot-sep {
        color: #cbd5e1;
        font-size: 0.8rem;
    }

    .btn-edit-patient-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        font-weight: 600;
        color: #0284c7;
        text-decoration: none;
        margin-top: 2px;
        cursor: pointer;
        width: fit-content;
        transition: color 0.18s ease;
    }

    .btn-edit-patient-link:hover {
        color: #0369a1;
        text-decoration: underline;
    }

    .patient-header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
    }

    .btn-whatsapp-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 42px;
        padding: 0 18px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid rgba(203, 219, 237, 0.9);
        color: #163566;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
    }

    .btn-whatsapp-action i {
        color: #22c55e;
        font-size: 1.1rem;
    }

    .btn-whatsapp-action:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        transform: translateY(-1px);
    }

    .btn-novo-atendimento-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 42px;
        padding: 0 20px;
        border-radius: 12px;
        background: #18b8be;
        border: none;
        color: #ffffff;
        font-size: 0.9rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 14px rgba(24, 184, 190, 0.3);
    }

    .btn-novo-atendimento-action:hover {
        background: #109aa7;
        box-shadow: 0 6px 18px rgba(16, 154, 167, 0.35);
        transform: translateY(-1px);
    }

    /* 2. Navigation Tabs (Navegação do Prontuário) */
    .prontuario-tabs-bar {
        display: flex;
        align-items: center;
        gap: 28px;
        padding: 0 8px;
        border-bottom: 1px solid rgba(219, 231, 245, 0.9);
        margin-top: 4px;
        overflow-x: auto;
    }

    .prontuario-tab-btn {
        padding: 10px 4px 14px;
        font-size: 0.95rem;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        background: none;
        border: none;
        cursor: pointer;
        position: relative;
        white-space: nowrap;
        transition: color 0.2s ease;
    }

    .prontuario-tab-btn:hover {
        color: #163566;
    }

    .prontuario-tab-btn.is-active {
        color: #18b8be;
        font-weight: 700;
    }

    .prontuario-tab-btn.is-active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 3px;
        background: #18b8be;
        border-radius: 99px;
    }

    /* 3. Main Grid Layout (75% / 25%) */
    .prontuario-layout-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 1100px) {
        .prontuario-layout-grid {
            grid-template-columns: 1fr;
        }
    }

    /* 4. Left Column: Histórico Clínico (75%) */
    .history-card-container {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(210, 226, 243, 0.85);
        box-shadow: 0 4px 18px rgba(30, 64, 110, 0.04);
        padding: 22px 26px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .history-header-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .history-title {
        font-size: 1.18rem;
        font-weight: 800;
        color: #163566;
        letter-spacing: -0.02em;
    }

    .history-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .history-search-wrap {
        position: relative;
        min-width: 200px;
    }

    .history-search-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.85rem;
    }

    .history-search-input {
        height: 38px;
        padding: 0 14px 0 34px;
        border-radius: 10px;
        border: 1px solid rgba(203, 219, 237, 0.9);
        background: #f8fafc;
        font-size: 0.86rem;
        color: #163566;
        width: 100%;
        transition: all 0.2s ease;
    }

    .history-search-input:focus {
        outline: none;
        background: #ffffff;
        border-color: #18b8be;
        box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.12);
    }

    .btn-history-filters {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid rgba(203, 219, 237, 0.9);
        background: #ffffff;
        color: #334155;
        font-size: 0.86rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-history-filters:hover,
    .btn-history-filters.is-active {
        background: #f1f7fe;
        border-color: #94a3b8;
        color: #163566;
    }

    .btn-nova-evolucao-trigger {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 38px;
        padding: 0 16px;
        border-radius: 10px;
        border: none;
        background: #18b8be;
        color: #ffffff;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(24, 184, 190, 0.25);
    }

    .btn-nova-evolucao-trigger:hover {
        background: #109aa7;
        box-shadow: 0 4px 12px rgba(16, 154, 167, 0.3);
        transform: translateY(-1px);
    }

    /* Collapsible Filter Panel */
    .history-filters-collapse {
        display: none;
        padding: 14px 18px;
        background: #f8fbff;
        border-radius: 12px;
        border: 1px solid rgba(210, 226, 243, 0.9);
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        align-items: center;
    }

    .history-filters-collapse.is-open {
        display: grid;
    }

    .filter-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .filter-field label {
        font-size: 0.76rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
    }

    .filter-field select,
    .filter-field input {
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid rgba(203, 219, 237, 0.9);
        background: #ffffff;
        font-size: 0.84rem;
        color: #163566;
    }

    /* Timeline Section */
    .clinical-timeline-wrapper {
        position: relative;
        padding-left: 110px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* Vertical line running through the timeline */
    .clinical-timeline-wrapper::before {
        content: '';
        position: absolute;
        left: 118px;
        top: 24px;
        bottom: 24px;
        width: 2px;
        background: #e2e8f0;
        z-index: 1;
    }

    .timeline-record-row {
        position: relative;
        display: flex;
        align-items: center;
        gap: 20px;
    }

    /* Left timestamp */
    .record-timestamp-col {
        position: absolute;
        left: -110px;
        width: 90px;
        text-align: right;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .record-date-str {
        font-size: 0.88rem;
        font-weight: 800;
        color: #163566;
        line-height: 1.2;
    }

    .record-time-str {
        font-size: 0.8rem;
        color: #94a3b8;
        font-weight: 600;
    }

    /* Connecting dot on the line */
    .record-timeline-dot {
        position: absolute;
        left: 3px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #18b8be;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 2px #18b8be;
        z-index: 2;
    }

    /* Compact Record Card */
    .timeline-item-card {
        flex: 1;
        margin-left: 24px;
        background: #ffffff;
        border: 1px solid rgba(219, 231, 245, 0.95);
        border-radius: 14px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
    }

    .timeline-item-card:hover {
        border-color: #18b8be;
        box-shadow: 0 4px 14px rgba(24, 184, 190, 0.1);
        transform: translateX(2px);
    }

    .record-main-block {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .record-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: rgba(24, 184, 190, 0.1);
        color: #18b8be;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .record-text-group {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }

    .record-item-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #163566;
    }

    .record-item-summary {
        font-size: 0.84rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 380px;
    }

    .record-meta-actions {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-shrink: 0;
    }

    .record-responsible-user {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        color: #475569;
        font-weight: 500;
    }

    .record-responsible-user i {
        color: #94a3b8;
        font-size: 0.82rem;
    }

    /* Status Pills */
    .status-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .status-badge-pill.status-pending {
        background: #fef3c7;
        color: #b45309;
    }

    .status-badge-pill.status-completed {
        background: #dcfce7;
        color: #15803d;
    }

    .link-view-attendance {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.86rem;
        font-weight: 700;
        color: #0284c7;
        text-decoration: none;
        transition: color 0.18s ease;
        white-space: nowrap;
    }

    .link-view-attendance:hover {
        color: #0369a1;
    }

    .link-view-attendance i {
        font-size: 0.72rem;
        transition: transform 0.18s ease;
    }

    .link-view-attendance:hover i {
        transform: translateX(2px);
    }

    /* 5. Right Column: Resumo do Paciente (~25%) */
    .patient-summary-card {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(210, 226, 243, 0.85);
        box-shadow: 0 4px 18px rgba(30, 64, 110, 0.04);
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .summary-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
    }

    .summary-card-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #163566;
        letter-spacing: -0.02em;
    }

    .btn-summary-collapse {
        background: none;
        border: none;
        color: #64748b;
        font-size: 0.85rem;
        cursor: pointer;
        padding: 4px;
        transition: color 0.18s ease;
    }

    .btn-summary-collapse:hover {
        color: #163566;
    }

    .summary-section-block {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-bottom: 14px;
        border-bottom: 1px solid rgba(241, 245, 249, 0.9);
    }

    .summary-section-block:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .section-head-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .section-label-with-icon {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        font-weight: 700;
        color: #163566;
    }

    .section-label-with-icon i {
        color: #64748b;
        font-size: 0.92rem;
        width: 16px;
        text-align: center;
    }

    .btn-three-dots {
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        font-size: 0.95rem;
        padding: 2px 4px;
        line-height: 1;
        transition: color 0.18s ease;
    }

    .btn-three-dots:hover {
        color: #163566;
    }

    .section-val-text {
        font-size: 0.88rem;
        color: #475569;
        font-weight: 500;
        padding-left: 24px;
    }

    /* Alerta box */
    .alert-compact-box {
        background: #fffbeb;
        border: 1px solid #fef3c7;
        border-radius: 10px;
        padding: 9px 12px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #b45309;
        margin-top: 2px;
    }

    .alert-compact-box i {
        color: #d97706;
        font-size: 0.9rem;
    }

    /* Financial rows */
    .financial-compact-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding-left: 24px;
        margin-top: 2px;
    }

    .fin-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.86rem;
    }

    .fin-row-label {
        color: #64748b;
        font-weight: 500;
    }

    .fin-row-val-paid {
        color: #16a34a;
        font-weight: 800;
    }

    .fin-row-val-pending {
        color: #dc2626;
        font-weight: 800;
    }

    /* Collapsible Dados Cadastrais */
    .cadastrais-header-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        user-select: none;
    }

    .cadastrais-toggle-icons {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .cadastrais-toggle-icons .chevron-icon {
        font-size: 0.74rem;
        color: #94a3b8;
        transition: transform 0.2s ease;
    }

    .cadastrais-toggle-icons.is-expanded .chevron-icon {
        transform: rotate(180deg);
    }

    .cadastrais-body-collapse {
        display: none;
        flex-direction: column;
        gap: 8px;
        padding-left: 24px;
        margin-top: 6px;
        font-size: 0.84rem;
        color: #475569;
    }

    .cadastrais-body-collapse.is-open {
        display: flex;
    }

    .cadastrais-field-item {
        display: flex;
        flex-direction: column;
        gap: 1px;
    }

    .cadastrais-field-item small {
        font-size: 0.72rem;
        color: #94a3b8;
        text-transform: uppercase;
        font-weight: 700;
    }

    .cadastrais-field-item span {
        font-weight: 600;
        color: #163566;
    }

    /* Modal / Drawer Styling */
    .prontuario-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 999;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        padding: 20px;
    }

    .prontuario-modal-backdrop.is-visible {
        opacity: 1;
        visibility: visible;
    }

    .prontuario-modal-box {
        background: #ffffff;
        border-radius: 20px;
        width: 100%;
        max-width: 620px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
        border: 1px solid rgba(226, 232, 240, 0.9);
        transform: translateY(16px);
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        overflow: hidden;
    }

    .prontuario-modal-backdrop.is-visible .prontuario-modal-box {
        transform: translateY(0);
    }

    .modal-box-head {
        padding: 20px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(226, 232, 240, 0.9);
    }

    .modal-box-head h3 {
        font-size: 1.15rem;
        font-weight: 800;
        color: #163566;
        letter-spacing: -0.02em;
    }

    .btn-close-box {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #f1f5f9;
        border: none;
        color: #64748b;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.18s ease;
    }

    .btn-close-box:hover {
        background: #e2e8f0;
        color: #163566;
    }

    .modal-box-body {
        padding: 24px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .modal-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .modal-form-grid .full-width {
        grid-column: 1 / -1;
    }

    .modal-field-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .modal-field-group label {
        font-size: 0.84rem;
        font-weight: 700;
        color: #163566;
    }

    .modal-field-group input,
    .modal-field-group select,
    .modal-field-group textarea {
        height: 42px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid rgba(203, 219, 237, 0.9);
        background: #f8fafc;
        font-size: 0.9rem;
        color: #163566;
        transition: all 0.2s ease;
    }

    .modal-field-group textarea {
        height: 120px;
        padding: 12px 14px;
        resize: vertical;
        font-family: inherit;
        line-height: 1.5;
    }

    .modal-field-group input:focus,
    .modal-field-group select:focus,
    .modal-field-group textarea:focus {
        outline: none;
        background: #ffffff;
        border-color: #18b8be;
        box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.12);
    }

    .modal-box-foot {
        padding: 16px 24px;
        border-top: 1px solid rgba(226, 232, 240, 0.9);
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        background: #fafcff;
    }

    .btn-modal-cancel {
        height: 40px;
        padding: 0 18px;
        border-radius: 10px;
        border: 1px solid rgba(203, 219, 237, 0.9);
        background: #ffffff;
        color: #475569;
        font-size: 0.88rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .btn-modal-cancel:hover {
        background: #f1f5f9;
        color: #163566;
    }

    .btn-modal-submit {
        height: 40px;
        padding: 0 20px;
        border-radius: 10px;
        border: none;
        background: #18b8be;
        color: #ffffff;
        font-size: 0.88rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 2px 8px rgba(24, 184, 190, 0.25);
    }

    .btn-modal-submit:hover {
        background: #109aa7;
        transform: translateY(-1px);
    }

    /* Tab Panes */
    .tab-content-pane {
        display: none;
    }

    .tab-content-pane.is-active {
        display: block;
    }

    @media (max-width: 768px) {
        .patient-header-card {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
        }

        .patient-header-actions {
            width: 100%;
            justify-content: stretch;
        }

        .patient-header-actions .btn-whatsapp-action,
        .patient-header-actions .btn-novo-atendimento-action {
            flex: 1;
            justify-content: center;
        }

        .clinical-timeline-wrapper {
            padding-left: 0;
        }

        .clinical-timeline-wrapper::before {
            display: none;
        }

        .timeline-record-row {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        .record-timestamp-col {
            position: static;
            width: auto;
            text-align: left;
            flex-direction: row;
            gap: 8px;
        }

        .record-timeline-dot {
            display: none;
        }

        .timeline-item-card {
            margin-left: 0;
            width: 100%;
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .record-meta-actions {
            width: 100%;
            justify-content: space-between;
        }

        .modal-form-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="prontuario-wrapper">
    
    <!-- 1. IDENTIFICAÇÃO DO PACIENTE (Ficha Horizontal Compacta) -->
    <section class="patient-header-card">
        <div class="patient-main-info">
            <div class="patient-avatar-box">
                @if($paciente->foto_perfil)
                    <img src="{{ asset('storage/' . $paciente->foto_perfil) }}" alt="{{ $paciente->nome }}">
                @else
                    {{ $initials($paciente->nome) }}
                @endif
            </div>

            <div class="patient-meta-block">
                <h1 class="patient-name-title">{{ $paciente->nome }}</h1>
                <div class="patient-subdetails">
                    <span>{{ $idadeTexto }}</span>
                    <span class="dot-sep">•</span>
                    <span>{{ $paciente->celular ?: 'Sem telefone' }}</span>
                    <span class="dot-sep">•</span>
                    <span>{{ $modalidadeTexto }}</span>
                </div>
                <a href="javascript:void(0)" class="btn-edit-patient-link" id="triggerEditPatientModal">
                    <i class="fas fa-pencil-alt" style="font-size: 0.76rem;"></i>
                    <span>Editar dados</span>
                </a>
            </div>
        </div>

        <div class="patient-header-actions">
            <a href="{{ $whatsappUrl }}" target="_blank" class="btn-whatsapp-action" title="Abrir WhatsApp">
                <i class="fab fa-whatsapp"></i>
                <span>WhatsApp</span>
            </a>
            <a href="{{ route('atendimento.index', ['patient_id' => $paciente->id]) }}" class="btn-novo-atendimento-action">
                <i class="fas fa-plus"></i>
                <span>Novo atendimento</span>
            </a>
        </div>
    </section>

    <!-- 2. NAVEGAÇÃO DO PRONTUÁRIO (Abas Horizontais Compactas) -->
    <nav class="prontuario-tabs-bar" role="tablist">
        <button type="button" class="prontuario-tab-btn is-active" data-tab="historico" role="tab">Histórico</button>
        <button type="button" class="prontuario-tab-btn" data-tab="consultas" role="tab">Consultas</button>
        <button type="button" class="prontuario-tab-btn" data-tab="odontograma" role="tab">Odontograma</button>
        <button type="button" class="prontuario-tab-btn" data-tab="arquivos" role="tab">Arquivos</button>
        <button type="button" class="prontuario-tab-btn" data-tab="financeiro" role="tab">Financeiro</button>
    </nav>

    <!-- 3. ÁREA PRINCIPAL (75% Histórico Clínico + 25% Resumo do Paciente) -->
    <div class="prontuario-layout-grid">
        
        <!-- COLUNA ESQUERDA (~75%) -->
        <main class="prontuario-left-pane">
            
            <!-- TAB: HISTÓRICO (Ativa por padrão) -->
            <div class="tab-content-pane is-active" id="pane-historico">
                <section class="history-card-container">
                    
                    <!-- CABEÇALHO DO HISTÓRICO -->
                    <div class="history-header-bar">
                        <h2 class="history-title">Histórico clínico</h2>

                        <div class="history-controls">
                            <div class="history-search-wrap">
                                <i class="fas fa-magnifying-glass"></i>
                                <input type="text" id="historySearchInput" class="history-search-input" placeholder="Buscar no histórico...">
                            </div>

                            <button type="button" class="btn-history-filters" id="btnToggleHistoryFilters">
                                <i class="fas fa-sliders-h"></i>
                                <span>Filtros</span>
                            </button>

                            <button type="button" class="btn-nova-evolucao-trigger" id="btnOpenNewEvolutionModal">
                                <i class="fas fa-plus"></i>
                                <span>Nova evolução</span>
                            </button>
                        </div>
                    </div>

                    <!-- FILTROS EXPANSÍVEIS (Recolhidos por padrão) -->
                    <div class="history-filters-collapse" id="historyFiltersCollapse">
                        <div class="filter-field">
                            <label for="filterPeriodo">Período</label>
                            <select id="filterPeriodo">
                                <option value="all">Todo o período</option>
                                <option value="30">Últimos 30 dias</option>
                                <option value="90">Últimos 90 dias</option>
                                <option value="365">Este ano</option>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="filterProfissional">Profissional</label>
                            <select id="filterProfissional">
                                <option value="all">Todos os profissionais</option>
                                @foreach($profissionais as $prof)
                                    <option value="{{ $prof->name }}">{{ $prof->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="filterTipo">Tipo de atendimento</label>
                            <select id="filterTipo">
                                <option value="all">Todos os tipos</option>
                                <option value="Avaliação">Avaliação</option>
                                <option value="Consulta">Consulta</option>
                                <option value="Procedimento">Procedimento</option>
                                <option value="Retorno">Retorno</option>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="filterStatus">Status do registro</label>
                            <select id="filterStatus">
                                <option value="all">Todos os status</option>
                                <option value="pendente">Pendente</option>
                                <option value="concluido">Concluído</option>
                            </select>
                        </div>
                    </div>

                    <!-- TIMELINE CLÍNICA -->
                    <div class="clinical-timeline-wrapper" id="clinicalTimeline">
                        @if($hasRealConsultas)
                            @foreach($paciente->consultas as $consulta)
                                @php
                                    $dataFmt = $consulta->data_hora ? $consulta->data_hora->format('d/m/Y') : '—';
                                    $horaFmt = $consulta->data_hora ? $consulta->data_hora->format('H:i') : '—';
                                    $tituloAtendimento = $consulta->tipoConsulta?->nome ?? $consulta->observacoes ?? 'Avaliação';
                                    $isConcluido = $consulta->atendimentoRegistro && $consulta->atendimentoRegistro->status === 'finalizado';
                                    $statusLabel = $isConcluido ? 'Concluído' : 'Pendente';
                                    $statusClass = $isConcluido ? 'status-completed' : 'status-pending';
                                    $statusIcon = $isConcluido ? 'fa-check' : 'fa-clock';
                                    $nomeProfissional = $consulta->profissional?->name ?? 'Administrador';
                                    
                                    $resumoTexto = 'Registro clínico ainda não preenchido';
                                    if ($consulta->atendimentoRegistro && !empty($consulta->atendimentoRegistro->notas_clinicas)) {
                                        $resumoTexto = $consulta->atendimentoRegistro->notas_clinicas;
                                    } elseif ($consulta->atendimentoRegistro && !empty($consulta->atendimentoRegistro->conduta_realizada)) {
                                        $resumoTexto = $consulta->atendimentoRegistro->conduta_realizada;
                                    }
                                @endphp
                                <article class="timeline-record-row" 
                                    data-title="{{ strtolower($tituloAtendimento) }}"
                                    data-summary="{{ strtolower($resumoTexto) }}"
                                    data-prof="{{ strtolower($nomeProfissional) }}"
                                    data-status="{{ $isConcluido ? 'concluido' : 'pendente' }}">
                                    
                                    <div class="record-timestamp-col">
                                        <span class="record-date-str">{{ $dataFmt }}</span>
                                        <span class="record-time-str">{{ $horaFmt }}</span>
                                    </div>

                                    <div class="record-timeline-dot"></div>

                                    <div class="timeline-item-card">
                                        <div class="record-main-block">
                                            <div class="record-icon-box">
                                                <i class="fas fa-clipboard-list"></i>
                                            </div>
                                            <div class="record-text-group">
                                                <h4 class="record-item-title">{{ $tituloAtendimento }}</h4>
                                                <p class="record-item-summary">{{ $resumoTexto }}</p>
                                            </div>
                                        </div>

                                        <div class="record-meta-actions">
                                            <div class="record-responsible-user">
                                                <i class="fas fa-user"></i>
                                                <span>{{ $nomeProfissional }}</span>
                                            </div>

                                            <span class="status-badge-pill {{ $statusClass }}">
                                                <i class="far {{ $statusIcon }}"></i>
                                                <span>{{ $statusLabel }}</span>
                                            </span>

                                            <a href="{{ route('atendimento.index', ['consulta_id' => $consulta->id]) }}" class="link-view-attendance">
                                                <span>Ver atendimento</span>
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        @else
                            {{-- Exemplo demonstrativo conforme solicitado na especificação e mockup --}}
                            <article class="timeline-record-row" data-title="avaliação" data-summary="registro clínico ainda não preenchido" data-prof="administrador" data-status="pendente">
                                <div class="record-timestamp-col">
                                    <span class="record-date-str">28/07/2026</span>
                                    <span class="record-time-str">08:30</span>
                                </div>
                                <div class="record-timeline-dot"></div>
                                <div class="timeline-item-card">
                                    <div class="record-main-block">
                                        <div class="record-icon-box"><i class="fas fa-clipboard-list"></i></div>
                                        <div class="record-text-group">
                                            <h4 class="record-item-title">Avaliação</h4>
                                            <p class="record-item-summary">Registro clínico ainda não preenchido</p>
                                        </div>
                                    </div>
                                    <div class="record-meta-actions">
                                        <div class="record-responsible-user"><i class="fas fa-user"></i><span>Administrador</span></div>
                                        <span class="status-badge-pill status-pending"><i class="far fa-clock"></i><span>Pendente</span></span>
                                        <a href="{{ route('atendimento.index', ['patient_id' => $paciente->id]) }}" class="link-view-attendance">
                                            <span>Ver atendimento</span><i class="fas fa-chevron-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>

                            <article class="timeline-record-row" data-title="avaliação" data-summary="registro clínico ainda não preenchido" data-prof="administrador" data-status="pendente">
                                <div class="record-timestamp-col">
                                    <span class="record-date-str">22/07/2026</span>
                                    <span class="record-time-str">09:00</span>
                                </div>
                                <div class="record-timeline-dot"></div>
                                <div class="timeline-item-card">
                                    <div class="record-main-block">
                                        <div class="record-icon-box"><i class="fas fa-clipboard-list"></i></div>
                                        <div class="record-text-group">
                                            <h4 class="record-item-title">Avaliação</h4>
                                            <p class="record-item-summary">Registro clínico ainda não preenchido</p>
                                        </div>
                                    </div>
                                    <div class="record-meta-actions">
                                        <div class="record-responsible-user"><i class="fas fa-user"></i><span>Administrador</span></div>
                                        <span class="status-badge-pill status-pending"><i class="far fa-clock"></i><span>Pendente</span></span>
                                        <a href="{{ route('atendimento.index', ['patient_id' => $paciente->id]) }}" class="link-view-attendance">
                                            <span>Ver atendimento</span><i class="fas fa-chevron-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>

                            <article class="timeline-record-row" data-title="avaliação" data-summary="registro clínico ainda não preenchido" data-prof="administrador" data-status="pendente">
                                <div class="record-timestamp-col">
                                    <span class="record-date-str">05/07/2026</span>
                                    <span class="record-time-str">09:00</span>
                                </div>
                                <div class="record-timeline-dot"></div>
                                <div class="timeline-item-card">
                                    <div class="record-main-block">
                                        <div class="record-icon-box"><i class="fas fa-clipboard-list"></i></div>
                                        <div class="record-text-group">
                                            <h4 class="record-item-title">Avaliação</h4>
                                            <p class="record-item-summary">Registro clínico ainda não preenchido</p>
                                        </div>
                                    </div>
                                    <div class="record-meta-actions">
                                        <div class="record-responsible-user"><i class="fas fa-user"></i><span>Administrador</span></div>
                                        <span class="status-badge-pill status-pending"><i class="far fa-clock"></i><span>Pendente</span></span>
                                        <a href="{{ route('atendimento.index', ['patient_id' => $paciente->id]) }}" class="link-view-attendance">
                                            <span>Ver atendimento</span><i class="fas fa-chevron-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endif
                    </div>
                </section>
            </div>

            <!-- TAB: CONSULTAS -->
            <div class="tab-content-pane" id="pane-consultas">
                <section class="history-card-container">
                    <div class="history-header-bar">
                        <h2 class="history-title">Consultas do Paciente</h2>
                        <a href="{{ route('agenda.index', ['patient_id' => $paciente->id]) }}" class="btn-nova-evolucao-trigger">
                            <i class="fas fa-calendar-plus"></i>
                            <span>Agendar consulta</span>
                        </a>
                    </div>
                    @if($paciente->consultas->isNotEmpty())
                        <div style="display: flex; flex-direction: column; gap: 12px;">
                            @foreach($paciente->consultas as $c)
                                <div style="display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; background: #f8fbff; border: 1px solid rgba(210, 226, 243, 0.85); border-radius: 12px;">
                                    <div>
                                        <strong style="color: #163566; font-size: 0.95rem;">{{ $c->tipoConsulta?->nome ?? 'Consulta Geral' }}</strong>
                                        <div style="font-size: 0.84rem; color: #64748b; margin-top: 2px;">
                                            <i class="far fa-calendar-alt"></i> {{ $c->data_hora?->format('d/m/Y \à\s H:i') }} • <i class="far fa-user"></i> {{ $c->profissional?->name ?? 'Dr. Responsável' }}
                                        </div>
                                    </div>
                                    <a href="{{ route('atendimento.index', ['consulta_id' => $c->id]) }}" class="link-view-attendance">
                                        <span>Ir para atendimento</span> <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div style="text-align: center; padding: 36px 20px; color: #94a3b8;">
                            <i class="fas fa-calendar-times" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                            <p style="font-size: 0.92rem; font-weight: 600;">Nenhuma consulta agendada ou realizada.</p>
                        </div>
                    @endif
                </section>
            </div>

            <!-- TAB: ODONTOGRAMA -->
            <div class="tab-content-pane" id="pane-odontograma">
                <section class="history-card-container">
                    <div class="history-header-bar">
                        <h2 class="history-title">Odontograma</h2>
                        <a href="{{ route('atendimento.index', ['patient_id' => $paciente->id]) }}" class="btn-nova-evolucao-trigger">
                            <i class="fas fa-tooth"></i>
                            <span>Abrir odontograma interativo</span>
                        </a>
                    </div>
                    <div style="text-align: center; padding: 32px 20px; background: #f8fbff; border-radius: 14px; border: 1px dashed rgba(203, 219, 237, 0.9);">
                        <i class="fas fa-tooth" style="font-size: 2.4rem; color: #18b8be; margin-bottom: 12px;"></i>
                        <h3 style="font-size: 1.05rem; font-weight: 700; color: #163566; margin-bottom: 6px;">Visualização Odontológica</h3>
                        <p style="font-size: 0.88rem; color: #64748b; max-width: 480px; margin: 0 auto 16px;">
                            Acesse a tela de atendimento para marcar procedimentos em dentes específicos, faces oclusais, mesiais, distais e acompanhamento em 3D.
                        </p>
                        <a href="{{ route('atendimento.index', ['patient_id' => $paciente->id]) }}" class="btn-novo-atendimento-action" style="display: inline-flex;">
                            <i class="fas fa-external-link-alt"></i> Acessar Módulo de Atendimento
                        </a>
                    </div>
                </section>
            </div>

            <!-- TAB: ARQUIVOS -->
            <div class="tab-content-pane" id="pane-arquivos">
                <section class="history-card-container">
                    <div class="history-header-bar">
                        <h2 class="history-title">Arquivos e Documentos</h2>
                        <button type="button" class="btn-nova-evolucao-trigger" onclick="document.getElementById('btnOpenNewEvolutionModal').click()">
                            <i class="fas fa-upload"></i>
                            <span>Novo anexo</span>
                        </button>
                    </div>
                    @if($paciente->anexosClinicos && $paciente->anexosClinicos->isNotEmpty())
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px;">
                            @foreach($paciente->anexosClinicos as $anexo)
                                <div style="padding: 14px; border-radius: 12px; border: 1px solid rgba(210, 226, 243, 0.85); background: #f8fbff; display: flex; flex-direction: column; gap: 8px;">
                                    <div style="font-size: 1.6rem; color: #0284c7;"><i class="far fa-file-alt"></i></div>
                                    <strong style="font-size: 0.86rem; color: #163566; word-break: break-all;">{{ $anexo->nome_original }}</strong>
                                    <span style="font-size: 0.76rem; color: #94a3b8;">{{ $anexo->created_at?->format('d/m/Y H:i') }}</span>
                                    <a href="{{ asset('storage/' . $anexo->caminho) }}" target="_blank" class="link-view-attendance" style="margin-top: 4px;">
                                        <span>Download</span> <i class="fas fa-arrow-down"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div style="text-align: center; padding: 36px 20px; color: #94a3b8;">
                            <i class="far fa-folder-open" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                            <p style="font-size: 0.92rem; font-weight: 600;">Nenhum anexo ou documento clínico registrado.</p>
                        </div>
                    @endif
                </section>
            </div>

            <!-- TAB: FINANCEIRO -->
            <div class="tab-content-pane" id="pane-financeiro">
                <section class="history-card-container">
                    <div class="history-header-bar">
                        <h2 class="history-title">Extrato Financeiro</h2>
                        <a href="{{ route('financeiro.index') }}" class="btn-history-filters" style="text-decoration: none;">
                            <i class="fas fa-circle-dollar-to-slot"></i>
                            <span>Módulo financeiro</span>
                        </a>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 16px;">
                        <div style="padding: 16px; border-radius: 12px; background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <small style="font-size: 0.76rem; font-weight: 700; color: #15803d; text-transform: uppercase;">Total Pago</small>
                            <div style="font-size: 1.3rem; font-weight: 800; color: #16a34a; margin-top: 4px;">{{ $financialSummary['paid'] }}</div>
                        </div>
                        <div style="padding: 16px; border-radius: 12px; background: #fef2f2; border: 1px solid #fecaca;">
                            <small style="font-size: 0.76rem; font-weight: 700; color: #b91c1c; text-transform: uppercase;">Pendente</small>
                            <div style="font-size: 1.3rem; font-weight: 800; color: #dc2626; margin-top: 4px;">{{ $financialSummary['pending'] }}</div>
                        </div>
                        <div style="padding: 16px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0;">
                            <small style="font-size: 0.76rem; font-weight: 700; color: #475569; text-transform: uppercase;">Total Geral</small>
                            <div style="font-size: 1.3rem; font-weight: 800; color: #163566; margin-top: 4px;">{{ $financialSummary['total'] }}</div>
                        </div>
                    </div>

                    @if($paciente->transacoes->isNotEmpty())
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            @foreach($paciente->transacoes as $t)
                                <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-radius: 10px; background: #ffffff; border: 1px solid rgba(226, 232, 240, 0.9);">
                                    <div>
                                        <strong style="color: #163566; font-size: 0.88rem;">{{ $t->descricao ?: 'Transação' }}</strong>
                                        <div style="font-size: 0.78rem; color: #64748b;">{{ $t->created_at?->format('d/m/Y') }} • {{ ucfirst($t->forma_pagamento ?? 'Dinheiro') }}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <span style="font-weight: 800; font-size: 0.92rem; color: {{ $t->status === 'pago' ? '#16a34a' : '#dc2626' }};">
                                            R$ {{ number_format((float) $t->valor, 2, ',', '.') }}
                                        </span>
                                        <div style="font-size: 0.75rem; text-transform: capitalize; color: #94a3b8;">{{ $t->status }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p style="font-size: 0.88rem; color: #94a3b8; text-align: center; padding: 20px;">Nenhuma movimentação financeira registrada.</p>
                    @endif
                </section>
            </div>

        </main>

        <!-- COLUNA DIREITA (~25% RESUMO DO PACIENTE) -->
        <aside class="prontuario-right-pane">
            <div class="patient-summary-card">
                
                <div class="summary-card-header">
                    <h3 class="summary-card-title">Resumo do paciente</h3>
                    <button type="button" class="btn-summary-collapse" id="btnToggleAllSummary" title="Recolher/Expandir">
                        <i class="fas fa-chevron-up"></i>
                    </button>
                </div>

                <div id="summaryCardContent" style="display: flex; flex-direction: column; gap: 16px;">
                    
                    <!-- SEÇÃO PLANO -->
                    <div class="summary-section-block">
                        <div class="section-head-row">
                            <div class="section-label-with-icon">
                                <i class="far fa-file-lines"></i>
                                <span>Plano</span>
                            </div>
                            <button type="button" class="btn-three-dots" title="Opções do plano" id="triggerPlanEdit">
                                <i class="fas fa-ellipsis"></i>
                            </button>
                        </div>
                        <div class="section-val-text">
                            {{ $modalidadeTexto }}
                        </div>
                    </div>

                    <!-- SEÇÃO ALERTA -->
                    <div class="summary-section-block">
                        <div class="section-head-row">
                            <div class="section-label-with-icon">
                                <i class="fas fa-triangle-exclamation"></i>
                                <span>Alerta</span>
                            </div>
                            <button type="button" class="btn-three-dots" title="Opções de alerta" id="triggerAlertEdit">
                                <i class="fas fa-ellipsis"></i>
                            </button>
                        </div>
                        <div class="alert-compact-box">
                            <i class="fas fa-circle-exclamation"></i>
                            <span>{{ $paciente->observacoes ?: 'Alergia informada' }}</span>
                        </div>
                    </div>

                    <!-- SEÇÃO FINANCEIRO -->
                    <div class="summary-section-block">
                        <div class="section-head-row">
                            <div class="section-label-with-icon">
                                <i class="fas fa-dollar-sign"></i>
                                <span>Financeiro</span>
                            </div>
                            <button type="button" class="btn-three-dots" title="Opções financeiras">
                                <i class="fas fa-ellipsis"></i>
                            </button>
                        </div>

                        <div class="financial-compact-list">
                            <div class="fin-row">
                                <span class="fin-row-label">Pago</span>
                                <span class="fin-row-val-paid">{{ $financialSummary['paid'] }}</span>
                            </div>
                            <div class="fin-row">
                                <span class="fin-row-label">Pendente</span>
                                <span class="fin-row-val-pending">{{ $financialSummary['pending'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- SEÇÃO DADOS CADASTRAIS (Recolhida por padrão) -->
                    <div class="summary-section-block">
                        <div class="cadastrais-header-toggle" id="btnToggleCadastrais">
                            <div class="section-label-with-icon">
                                <i class="far fa-user"></i>
                                <span>Dados cadastrais</span>
                            </div>
                            <div class="cadastrais-toggle-icons" id="cadastraisIconWrapper">
                                <button type="button" class="btn-three-dots" style="pointer-events: auto;" title="Opções cadastrais">
                                    <i class="fas fa-ellipsis"></i>
                                </button>
                                <i class="fas fa-chevron-down chevron-icon"></i>
                            </div>
                        </div>

                        <div class="cadastrais-body-collapse" id="cadastraisBodyCollapse">
                            <div class="cadastrais-field-item">
                                <small>CPF</small>
                                <span>{{ $paciente->cpf ?: 'Não informado' }}</span>
                            </div>
                            <div class="cadastrais-field-item">
                                <small>Data de nascimento</small>
                                <span>{{ $formatDate($paciente->data_nascimento) }}</span>
                            </div>
                            <div class="cadastrais-field-item">
                                <small>Telefone</small>
                                <span>{{ $paciente->celular ?: 'Não informado' }}</span>
                            </div>
                            <div class="cadastrais-field-item">
                                <small>E-mail</small>
                                <span>{{ $paciente->email ?: 'Não informado' }}</span>
                            </div>
                            <div class="cadastrais-field-item">
                                <small>Modalidade</small>
                                <span>{{ $isPlanPatient ? 'Plano recorrente' : 'Consulta avulsa' }}</span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </aside>

    </div>
</div>

<!-- ================= MODAIS ================= -->

<!-- 1. MODAL NOVA EVOLUÇÃO -->
<div class="prontuario-modal-backdrop" id="modalNovaEvolucao">
    <div class="prontuario-modal-box">
        <div class="modal-box-head">
            <h3>Nova Evolução Clínica</h3>
            <button type="button" class="btn-close-box js-close-modal"><i class="fas fa-times"></i></button>
        </div>

        <form action="{{ route('pacientes.evolucao.store', $paciente) }}" method="POST" enctype="multipart/form-data" id="formNovaEvolucao">
            @csrf
            <div class="modal-box-body">
                <div class="modal-form-grid">
                    <div class="modal-field-group">
                        <label for="evol_data_hora">Data e Horário</label>
                        <input type="datetime-local" name="data_hora" id="evol_data_hora" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="modal-field-group">
                        <label for="evol_tipo_registro">Tipo de Registro</label>
                        <select name="tipo_registro" id="evol_tipo_registro">
                            <option value="Avaliação">Avaliação</option>
                            <option value="Evolução clínica" selected>Evolução clínica</option>
                            <option value="Procedimento cirúrgico">Procedimento cirúrgico</option>
                            <option value="Retorno de rotina">Retorno de rotina</option>
                            <option value="Anamnese">Anamnese</option>
                        </select>
                    </div>

                    <div class="modal-field-group full-width">
                        <label for="evol_profissional_id">Profissional Responsável</label>
                        <select name="profissional_id" id="evol_profissional_id">
                            @foreach($profissionais as $prof)
                                <option value="{{ $prof->id }}" {{ $prof->id === Auth::id() ? 'selected' : '' }}>
                                    {{ $prof->name }} ({{ ucfirst($prof->role ?? 'Equipe') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="modal-field-group full-width">
                        <label for="evol_notas_clinicas">Evolução Clínica / Procedimentos Realizados</label>
                        <textarea name="notas_clinicas" id="evol_notas_clinicas" placeholder="Descreva os achados clínicos, procedimentos realizados, materiais utilizados e orientações..." required></textarea>
                    </div>

                    <div class="modal-field-group full-width">
                        <label for="evol_anexos">Anexos / Imagens (Opcional)</label>
                        <input type="file" name="anexos[]" id="evol_anexos" multiple accept="image/*,application/pdf" style="padding-top: 8px;">
                    </div>
                </div>
            </div>

            <div class="modal-box-foot">
                <button type="button" class="btn-modal-cancel js-close-modal">Cancelar</button>
                <button type="submit" class="btn-modal-submit" id="btnSalvarEvolucao">
                    <i class="fas fa-check"></i> Salvar evolução
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. MODAL EDITAR DADOS DO PACIENTE -->
<div class="prontuario-modal-backdrop" id="modalEditarPaciente">
    <div class="prontuario-modal-box">
        <div class="modal-box-head">
            <h3>Editar Dados do Paciente</h3>
            <button type="button" class="btn-close-box js-close-modal"><i class="fas fa-times"></i></button>
        </div>

        <form action="{{ route('pacientes.update', $paciente) }}" method="POST" id="formEditarPaciente">
            @csrf
            @method('PUT')
            <div class="modal-box-body">
                <div class="modal-form-grid">
                    <div class="modal-field-group full-width">
                        <label for="pac_nome">Nome Completo</label>
                        <input type="text" name="nome" id="pac_nome" value="{{ $paciente->nome }}" required>
                    </div>

                    <div class="modal-field-group">
                        <label for="pac_celular">Celular / WhatsApp</label>
                        <input type="text" name="celular" id="pac_celular" value="{{ $paciente->celular }}" required>
                    </div>

                    <div class="modal-field-group">
                        <label for="pac_cpf">CPF</label>
                        <input type="text" name="cpf" id="pac_cpf" value="{{ $paciente->cpf }}">
                    </div>

                    <div class="modal-field-group">
                        <label for="pac_email">E-mail</label>
                        <input type="email" name="email" id="pac_email" value="{{ $paciente->email }}">
                    </div>

                    <div class="modal-field-group">
                        <label for="pac_data_nascimento">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="pac_data_nascimento" value="{{ $paciente->data_nascimento ? $paciente->data_nascimento->format('Y-m-d') : '' }}">
                    </div>

                    <div class="modal-field-group">
                        <label for="pac_modalidade">Modalidade</label>
                        <select name="modalidade_atendimento" id="pac_modalidade">
                            <option value="avulso" {{ $paciente->modalidade_atendimento === 'avulso' ? 'selected' : '' }}>Consulta avulsa</option>
                            <option value="plano" {{ $paciente->modalidade_atendimento === 'plano' ? 'selected' : '' }}>Plano recorrente</option>
                        </select>
                    </div>

                    <div class="modal-field-group">
                        <label for="pac_plano_id">Plano</label>
                        <select name="plano_id" id="pac_plano_id">
                            <option value="">Nenhum / Não aplicável</option>
                            @foreach($planos as $pl)
                                <option value="{{ $pl->id }}" {{ $paciente->plano_id === $pl->id ? 'selected' : '' }}>
                                    {{ $pl->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="modal-field-group full-width">
                        <label for="pac_observacoes">Alertas / Alergias / Observações Fixas</label>
                        <textarea name="observacoes" id="pac_observacoes" rows="2">{{ $paciente->observacoes }}</textarea>
                    </div>
                </div>
            </div>

            <div class="modal-box-foot">
                <button type="button" class="btn-modal-cancel js-close-modal">Cancelar</button>
                <button type="submit" class="btn-modal-submit">Salvar alterações</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- 1. Gerenciamento de Abas ---
    const tabButtons = document.querySelectorAll('.prontuario-tab-btn');
    const tabPanes = document.querySelectorAll('.tab-content-pane');

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetTab = button.dataset.tab;

            tabButtons.forEach(b => b.classList.remove('is-active'));
            tabPanes.forEach(p => p.classList.remove('is-active'));

            button.classList.add('is-active');
            const targetPane = document.getElementById('pane-' + targetTab);
            if (targetPane) {
                targetPane.classList.add('is-active');
            }
        });
    });

    // --- 2. Filtros e Busca no Histórico Clínico ---
    const btnToggleFilters = document.getElementById('btnToggleHistoryFilters');
    const filtersCollapse = document.getElementById('historyFiltersCollapse');
    const historySearchInput = document.getElementById('historySearchInput');
    const filterStatus = document.getElementById('filterStatus');
    const filterProf = document.getElementById('filterProfissional');
    const filterTipo = document.getElementById('filterTipo');
    const timelineRecords = document.querySelectorAll('.timeline-record-row');

    if (btnToggleFilters && filtersCollapse) {
        btnToggleFilters.addEventListener('click', () => {
            filtersCollapse.classList.toggle('is-open');
            btnToggleFilters.classList.toggle('is-active');
        });
    }

    function applyHistoryFilters() {
        const query = (historySearchInput?.value || '').toLowerCase().trim();
        const statusVal = filterStatus?.value || 'all';
        const profVal = (filterProf?.value || 'all').toLowerCase();
        const tipoVal = (filterTipo?.value || 'all').toLowerCase();

        timelineRecords.forEach(row => {
            const title = (row.dataset.title || '');
            const summary = (row.dataset.summary || '');
            const prof = (row.dataset.prof || '');
            const status = (row.dataset.status || '');

            let matchQuery = !query || title.includes(query) || summary.includes(query) || prof.includes(query);
            let matchStatus = statusVal === 'all' || status === statusVal;
            let matchProf = profVal === 'all' || prof.includes(profVal);
            let matchTipo = tipoVal === 'all' || title.includes(tipoVal);

            if (matchQuery && matchStatus && matchProf && matchTipo) {
                row.style.display = 'flex';
            } else {
                row.style.display = 'none';
            }
        });
    }

    if (historySearchInput) {
        historySearchInput.addEventListener('input', applyHistoryFilters);
    }
    if (filterStatus) {
        filterStatus.addEventListener('change', applyHistoryFilters);
    }
    if (filterProf) {
        filterProf.addEventListener('change', applyHistoryFilters);
    }
    if (filterTipo) {
        filterTipo.addEventListener('change', applyHistoryFilters);
    }

    // --- 3. Accordion Dados Cadastrais ---
    const btnToggleCadastrais = document.getElementById('btnToggleCadastrais');
    const cadastraisBody = document.getElementById('cadastraisBodyCollapse');
    const cadastraisIconWrap = document.getElementById('cadastraisIconWrapper');

    if (btnToggleCadastrais && cadastraisBody) {
        btnToggleCadastrais.addEventListener('click', (e) => {
            // Evita abrir modal se clicou no menu de 3 pontos
            if (e.target.closest('.btn-three-dots')) {
                document.getElementById('modalEditarPaciente').classList.add('is-visible');
                return;
            }
            cadastraisBody.classList.toggle('is-open');
            if (cadastraisIconWrap) {
                cadastraisIconWrap.classList.toggle('is-expanded');
            }
        });
    }

    // --- 4. Colapso Geral do Resumo ---
    const btnToggleAllSummary = document.getElementById('btnToggleAllSummary');
    const summaryCardContent = document.getElementById('summaryCardContent');
    if (btnToggleAllSummary && summaryCardContent) {
        btnToggleAllSummary.addEventListener('click', () => {
            const isHidden = summaryCardContent.style.display === 'none';
            summaryCardContent.style.display = isHidden ? 'flex' : 'none';
            btnToggleAllSummary.innerHTML = isHidden ? '<i class="fas fa-chevron-up"></i>' : '<i class="fas fa-chevron-down"></i>';
        });
    }

    // --- 5. Abertura e Fechamento de Modais ---
    const modalEvolucao = document.getElementById('modalNovaEvolucao');
    const modalEditar = document.getElementById('modalEditarPaciente');

    const btnOpenEvol = document.getElementById('btnOpenNewEvolutionModal');
    if (btnOpenEvol && modalEvolucao) {
        btnOpenEvol.addEventListener('click', () => {
            modalEvolucao.classList.add('is-visible');
        });
    }

    const btnEditPatient = document.getElementById('triggerEditPatientModal');
    const triggerPlanEdit = document.getElementById('triggerPlanEdit');
    const triggerAlertEdit = document.getElementById('triggerAlertEdit');

    [btnEditPatient, triggerPlanEdit, triggerAlertEdit].forEach(btn => {
        if (btn && modalEditar) {
            btn.addEventListener('click', () => {
                modalEditar.classList.add('is-visible');
            });
        }
    });

    document.querySelectorAll('.js-close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            if (modalEvolucao) modalEvolucao.classList.remove('is-visible');
            if (modalEditar) modalEditar.classList.remove('is-visible');
        });
    });

    [modalEvolucao, modalEditar].forEach(modal => {
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('is-visible');
                }
            });
        }
    });

    // Submissão assíncrona com feedback para Nova Evolução
    const formEvol = document.getElementById('formNovaEvolucao');
    if (formEvol) {
        formEvol.addEventListener('submit', function(e) {
            const btnSalvar = document.getElementById('btnSalvarEvolucao');
            if (btnSalvar) {
                btnSalvar.disabled = true;
                btnSalvar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
            }
        });
    }
});
</script>
@endpush
