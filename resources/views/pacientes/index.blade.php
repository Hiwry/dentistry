@extends('layouts.app')

@section('page-title', 'Pacientes')

@php
    $now = now();
    $initials = function (?string $name) {
        return collect(preg_split('/\s+/', trim($name ?: 'Paciente')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('');
    };

    $formatDate = fn ($date, $withTime = false) => $date ? $date->format($withTime ? 'd/m/Y \à\s H:i' : 'd/m/Y') : '—';

    $activeFiltersCount = collect([request('status'), request('modalidade'), request('preferencia'), request('consulta')])->filter()->count();

    $patientSnapshot = function ($patient) use ($now, $initials, $formatDate) {
        $consultas = $patient->consultas->sortBy('data_hora')->values();
        $lastConsulta = $consultas
            ->filter(fn ($consulta) => $consulta->data_hora && $consulta->data_hora->lte($now))
            ->sortByDesc('data_hora')
            ->first();
        $nextConsulta = $consultas
            ->filter(fn ($consulta) => $consulta->data_hora && $consulta->data_hora->gt($now))
            ->sortBy('data_hora')
            ->first();
        
        $dentist = $nextConsulta?->profissional?->name ?? $lastConsulta?->profissional?->name ?? 'Equipe Dentistry';
        
        // Status conforme a especificação visual limpa
        $status = match (true) {
            $nextConsulta !== null && $nextConsulta->data_hora->gt($now) => ['key' => 'agendado', 'label' => 'Agendado', 'class' => 'status-agendado'],
            $lastConsulta !== null && $lastConsulta->data_hora->gte($now->copy()->subDays(60)) => ['key' => 'ativo', 'label' => 'Ativo', 'class' => 'status-ativo'],
            $lastConsulta !== null && $lastConsulta->data_hora->gte($now->copy()->subDays(180)) => ['key' => 'acompanhamento', 'label' => 'Em acompanhamento', 'class' => 'status-acompanhamento'],
            $lastConsulta === null => ['key' => 'ativo', 'label' => 'Ativo', 'class' => 'status-ativo'],
            default => ['key' => 'inativo', 'label' => 'Inativo', 'class' => 'status-inativo'],
        };

        $isPlanPatient = $patient->modalidade_atendimento === 'plano' && $patient->plano;
        $planItems = collect($patient->plano?->itens_inclusos ?? [])->filter()->values();

        return [
            'id' => $patient->id,
            'nome' => $patient->nome,
            'initials' => $initials($patient->nome),
            'age' => $patient->data_nascimento ? $patient->data_nascimento->age . ' anos' : 'Idade não informada',
            'cpf' => $patient->cpf,
            'email' => $patient->email,
            'celular' => $patient->celular,
            'foto_perfil' => $patient->foto_perfil ? asset('storage/' . $patient->foto_perfil) : null,
            'data_nascimento' => $patient->data_nascimento ? $patient->data_nascimento->format('Y-m-d') : null,
            'preferencia_lembrete' => $patient->preferencia_lembrete,
            'observacoes' => $patient->observacoes,
            'modalidade_atendimento' => $isPlanPatient ? 'plano' : 'avulso',
            'plano_id' => $patient->plano_id,
            'plan_name' => $patient->plano?->nome,
            'plan_value' => $patient->plano ? 'R$ ' . number_format((float) $patient->plano->valor, 2, ',', '.') : null,
            'plan_recurrence' => $patient->plano ? (\App\Models\Plano::RECORRENCIAS[$patient->plano->recorrencia] ?? ucfirst($patient->plano->recorrencia)) : null,
            'plan_items' => $planItems->all(),
            'plan_started_at' => $formatDate($patient->plano_inicio),
            'plan_ends_at' => $formatDate($patient->plano_fim),
            'status' => $status,
            'last_consulta' => $lastConsulta,
            'last_consulta_label' => $formatDate($lastConsulta?->data_hora),
            'last_consulta_type' => $isPlanPatient ? 'Plano ' . $patient->plano->nome : 'por consulta',
            'last_consulta_notes' => $lastConsulta?->atendimentoRegistro?->notas_clinicas ?? 'Nenhuma nota registrada nesta consulta.',
            'last_consulta_procedures' => collect($lastConsulta?->atendimentoRegistro?->plano_dia ?? [])
                ->filter(fn($p) => $p['done'] ?? false)
                ->pluck('label')
                ->values()
                ->all(),
            'next_consulta' => $nextConsulta,
            'next_consulta_label' => $formatDate($nextConsulta?->data_hora),
            'next_consulta_sub' => $nextConsulta ? 'retorno clínico' : 'sem retorno definido',
            'dentist' => $dentist,
        ];
    };
@endphp

@push('styles')
<style>
    /* Estilo Geral da Página Redesenhada */
    .pacientes-view-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 100%;
        color: #0f172a;
    }

    /* Cabeçalho da Página */
    .page-action-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .page-title-group h1 {
        font-size: 1.85rem;
        font-weight: 800;
        color: #0f2942;
        letter-spacing: -0.02em;
        margin: 0 0 4px;
        line-height: 1.2;
    }

    .page-title-group p {
        font-size: 0.95rem;
        color: #64748b;
        margin: 0;
    }

    .page-buttons-group {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .btn-secondary-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        background: #ffffff;
        color: #334155;
        font-size: 0.9rem;
        font-weight: 600;
        border: 1px solid rgba(203, 213, 225, 0.8);
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        text-decoration: none;
    }

    .btn-secondary-action:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .btn-primary-teal {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: #0d9488;
        color: #ffffff;
        font-size: 0.92rem;
        font-weight: 700;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.18s ease;
        box-shadow: 0 4px 14px rgba(13, 148, 136, 0.25);
        text-decoration: none;
    }

    .btn-primary-teal:hover {
        background: #0f766e;
        box-shadow: 0 6px 18px rgba(13, 148, 136, 0.35);
        transform: translateY(-1px);
    }

    /* Faixa de Resumo Compacta */
    .summary-strip-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        padding: 18px 28px;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }

    .summary-indicator-item {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .summary-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .summary-icon-box.teal {
        background: #e6fffa;
        color: #0d9488;
    }

    .summary-icon-box.blue {
        background: #eff6ff;
        color: #2563eb;
    }

    .summary-icon-box.orange {
        background: #fff7ed;
        color: #ea580c;
    }

    .summary-metric-content {
        display: flex;
        align-items: baseline;
        gap: 8px;
    }

    .summary-metric-number {
        font-size: 1.7rem;
        font-weight: 800;
        color: #0f2942;
        line-height: 1;
    }

    .summary-metric-label {
        font-size: 0.95rem;
        color: #64748b;
        font-weight: 500;
    }

    /* Card Principal de Pacientes */
    .patients-main-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    /* Barra Superior do Card Principal */
    .table-control-bar {
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        border-bottom: 1px solid rgba(241, 245, 249, 0.9);
        flex-wrap: wrap;
    }

    .search-input-wrapper {
        position: relative;
        flex: 1;
        min-width: 260px;
    }

    .search-input-wrapper i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.95rem;
        pointer-events: none;
    }

    .search-input-wrapper input {
        width: 100%;
        height: 44px;
        padding: 0 16px 0 44px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 0.92rem;
        color: #0f172a;
        transition: all 0.18s ease;
    }

    .search-input-wrapper input:focus {
        outline: none;
        background: #ffffff;
        border-color: #0d9488;
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
    }

    .search-input-wrapper input::placeholder {
        color: #94a3b8;
    }

    .btn-filter-toggle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 44px;
        padding: 0 18px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .btn-filter-toggle:hover,
    .btn-filter-toggle.is-active {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    .btn-filter-toggle.has-filters {
        border-color: #0d9488;
        background: #f0fdfa;
        color: #0d9488;
    }

    .filter-badge-count {
        background: #0d9488;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 99px;
        line-height: 1;
    }

    .view-mode-toggle {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 10px;
        gap: 2px;
    }

    .btn-view-mode {
        width: 36px;
        height: 36px;
        display: grid;
        place-items: center;
        border: none;
        background: transparent;
        color: #64748b;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.95rem;
        transition: all 0.18s ease;
    }

    .btn-view-mode.is-active {
        background: #ffffff;
        color: #0d9488;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    /* Painel Expansível de Filtros Avançados */
    .advanced-filters-panel {
        display: none;
        padding: 18px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        animation: fadeInFilter 0.2s ease-in-out;
    }

    .advanced-filters-panel.is-open {
        display: block;
    }

    @keyframes fadeInFilter {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        align-items: flex-end;
    }

    .filter-field-item label {
        display: block;
        font-size: 0.78rem;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 6px;
    }

    .filter-field-item select {
        width: 100%;
        height: 40px;
        padding: 0 12px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.88rem;
        color: #0f172a;
        cursor: pointer;
    }

    .filter-field-item select:focus {
        outline: none;
        border-color: #0d9488;
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
    }

    .filters-actions-item {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 40px;
    }

    .btn-apply-filter {
        flex: 1;
        height: 100%;
        background: #0d9488;
        color: white;
        border: none;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .btn-apply-filter:hover {
        background: #0f766e;
    }

    .btn-clear-filter {
        height: 100%;
        padding: 0 14px;
        background: #ffffff;
        color: #64748b;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.18s ease;
    }

    .btn-clear-filter:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Tabela de Pacientes */
    .table-container-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .clean-patients-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .clean-patients-table thead tr {
        background: #fcfdfe;
        border-bottom: 1px solid #edf2f7;
    }

    .clean-patients-table th {
        padding: 14px 20px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .clean-patients-table tbody tr {
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.15s ease;
        cursor: pointer;
    }

    .clean-patients-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .clean-patients-table tbody tr:last-child {
        border-bottom: none;
    }

    .clean-patients-table td {
        padding: 16px 20px;
        font-size: 0.9rem;
        vertical-align: middle;
    }

    /* Coluna Paciente */
    .patient-cell-profile {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .patient-avatar-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #0d9488;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.88rem;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        overflow: hidden;
    }

    .patient-avatar-circle img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .patient-name-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .patient-name-title {
        font-weight: 700;
        color: #0f2942;
        font-size: 0.95rem;
    }

    .patient-meta-sub {
        font-size: 0.8rem;
        color: #94a3b8;
    }

    /* Coluna Contato */
    .contact-cell-content {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .contact-phone-main {
        font-weight: 600;
        color: #334155;
        font-size: 0.88rem;
    }

    .contact-email-sub {
        font-size: 0.8rem;
        color: #94a3b8;
    }

    /* Coluna Data / Consulta */
    .date-cell-content {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .date-main-text {
        font-weight: 600;
        color: #334155;
        font-size: 0.88rem;
    }

    .date-sub-text {
        font-size: 0.78rem;
        color: #94a3b8;
    }

    /* Badges de Status Discretos */
    .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 12px;
        border-radius: 99px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        white-space: nowrap;
    }

    .status-badge.status-ativo {
        background: #ecfdf5;
        color: #059669;
    }

    .status-badge.status-acompanhamento {
        background: #eff6ff;
        color: #2563eb;
    }

    .status-badge.status-agendado {
        background: #fffbeb;
        color: #d97706;
    }

    .status-badge.status-inativo {
        background: #f3f4f6;
        color: #6b7280;
    }

    /* Botão de Menu de Ações (3 pontos) */
    .action-dropdown-wrapper {
        position: relative;
        text-align: right;
    }

    .btn-action-dots {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: transparent;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        transition: all 0.15s ease;
    }

    .btn-action-dots:hover {
        background: #f1f5f9;
        color: #334155;
    }

    .actions-popover-menu {
        position: absolute;
        right: 0;
        top: 100%;
        margin-top: 4px;
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.95);
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        min-width: 190px;
        padding: 6px;
        z-index: 50;
        display: none;
        text-align: left;
    }

    .actions-popover-menu.is-visible {
        display: block;
    }

    .action-popover-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
        text-decoration: none;
        border: none;
        background: transparent;
        width: 100%;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .action-popover-item:hover {
        background: #f8fafc;
        color: #0d9488;
    }

    .action-popover-item.text-danger:hover {
        background: #fef2f2;
        color: #dc2626;
    }

    .action-popover-item i {
        font-size: 0.9rem;
        width: 16px;
        text-align: center;
    }

    /* Visualização em Grade (Grid View) */
    .patients-grid-view {
        display: none;
        padding: 20px;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 16px;
    }

    .patients-grid-view.is-visible {
        display: grid;
    }

    .patient-grid-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px;
        display: flex;
        flex-direction: column;
        gap: 14px;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .patient-grid-card:hover {
        border-color: #0d9488;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
        transform: translateY(-2px);
    }

    .grid-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .grid-card-body {
        display: flex;
        flex-direction: column;
        gap: 8px;
        font-size: 0.84rem;
        color: #64748b;
        border-top: 1px solid #f1f5f9;
        padding-top: 12px;
    }

    .grid-card-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    /* Rodapé com Paginação */
    .table-pagination-footer {
        padding: 16px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-top: 1px solid #f1f5f9;
        flex-wrap: wrap;
        gap: 16px;
    }

    .pagination-counter-info {
        font-size: 0.88rem;
        color: #64748b;
        font-weight: 500;
    }

    .pagination-controls-wrap {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .page-nav-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .page-nav-btn:hover:not(.disabled) {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    .page-nav-btn.is-active {
        background: #f0fdfa;
        border-color: #0d9488;
        color: #0d9488;
        font-weight: 700;
    }

    .page-nav-btn.disabled {
        opacity: 0.4;
        cursor: not-allowed;
        pointer-events: none;
    }

    .per-page-selector {
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
    }

    /* Estado Vazio */
    .empty-patients-state {
        padding: 60px 20px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
    }

    .empty-patients-state i {
        font-size: 2.8rem;
        color: #cbd5e1;
    }

    .empty-patients-state h3 {
        font-size: 1.1rem;
        font-weight: 700;
        color: #334155;
        margin: 0;
    }

    .empty-patients-state p {
        font-size: 0.9rem;
        color: #64748b;
        margin: 0;
        max-width: 360px;
    }

    /* DRAWER LATERAL DESLIZANTE (Slide-Over Offcanvas) */
    .drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.35);
        backdrop-filter: blur(4px);
        z-index: 100;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    .drawer-backdrop.is-open {
        opacity: 1;
        visibility: visible;
    }

    .patient-slideover-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        max-width: 460px;
        background: #ffffff;
        box-shadow: -8px 0 32px rgba(15, 23, 42, 0.12);
        z-index: 101;
        transform: translateX(100%);
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
    }

    .patient-slideover-drawer.is-open {
        transform: translateX(0);
    }

    .drawer-header {
        padding: 20px 24px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .drawer-header h3 {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f2942;
        margin: 0;
    }

    .btn-close-drawer {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #f1f5f9;
        border: none;
        color: #64748b;
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .btn-close-drawer:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .drawer-body-content {
        flex: 1;
        overflow-y: auto;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .drawer-profile-card {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
    }

    .drawer-avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: #0d9488;
        color: white;
        font-size: 1.3rem;
        font-weight: 800;
        display: grid;
        place-items: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .drawer-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .drawer-profile-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .drawer-profile-name {
        font-size: 1.1rem;
        font-weight: 800;
        color: #0f2942;
    }

    .drawer-profile-meta {
        font-size: 0.84rem;
        color: #64748b;
    }

    .drawer-section-box {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .drawer-section-title {
        font-size: 0.75rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .drawer-info-tile {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .drawer-info-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.88rem;
    }

    .drawer-info-row span.label {
        color: #64748b;
    }

    .drawer-info-row span.val {
        font-weight: 600;
        color: #0f172a;
    }

    .drawer-footer-actions {
        padding: 20px 24px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        gap: 10px;
        background: #ffffff;
    }

    .btn-drawer-main {
        width: 100%;
        padding: 12px;
        background: #0d9488;
        color: white;
        font-size: 0.95rem;
        font-weight: 700;
        border-radius: 12px;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(13, 148, 136, 0.25);
        transition: all 0.18s ease;
    }

    .btn-drawer-main:hover {
        background: #0f766e;
    }

    .drawer-secondary-actions-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .btn-drawer-sub {
        padding: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        color: #334155;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .btn-drawer-sub:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    /* Responsividade */
    @media (max-width: 900px) {
        .summary-strip-card {
            grid-template-columns: 1fr;
            gap: 16px;
            padding: 16px;
        }

        .table-control-bar {
            flex-direction: column;
            align-items: stretch;
        }

        .search-input-wrapper {
            width: 100%;
        }

        .patient-slideover-drawer {
            max-width: 100%;
        }
    }
</style>
@endpush

@section('content')
<div class="pacientes-view-container">

    {{-- CABEÇALHO DA PÁGINA --}}
    <div class="page-action-header">
        <div class="page-title-group">
            <h1>Pacientes</h1>
            <p>Gerencie seus pacientes em um só lugar.</p>
        </div>

        <div class="page-buttons-group">
            <button type="button" class="btn-secondary-action" id="openImportModal">
                <i class="fas fa-arrow-up-from-bracket"></i>
                <span>Importar</span>
            </button>
            <button type="button" class="btn-primary-teal" id="openNewPatientModal">
                <i class="fas fa-plus"></i>
                <span>Novo paciente</span>
            </button>
        </div>
    </div>

    {{-- RESUMO DOS PACIENTES (FAIXA COMPACTA) --}}
    <section class="summary-strip-card">
        <div class="summary-indicator-item">
            <div class="summary-icon-box teal">
                <i class="fas fa-users"></i>
            </div>
            <div class="summary-metric-content">
                <span class="summary-metric-number">{{ $totalPatients }}</span>
                <span class="summary-metric-label">pacientes</span>
            </div>
        </div>

        <div class="summary-indicator-item">
            <div class="summary-icon-box blue">
                <i class="fas fa-user"></i>
            </div>
            <div class="summary-metric-content">
                <span class="summary-metric-number">{{ $activePatients }}</span>
                <span class="summary-metric-label">ativos</span>
            </div>
        </div>

        <div class="summary-indicator-item">
            <div class="summary-icon-box orange">
                <i class="fas fa-arrows-rotate"></i>
            </div>
            <div class="summary-metric-content">
                <span class="summary-metric-number">{{ $returnPending }}</span>
                <span class="summary-metric-label">retornos pendentes</span>
            </div>
        </div>
    </section>

    {{-- BASE DE PACIENTES (CARD PRINCIPAL 100% LARGURA) --}}
    <div class="patients-main-card">

        {{-- BARRA DE CONTROLES SUPERIOR --}}
        <div class="table-control-bar">
            <form action="{{ route('pacientes.index') }}" method="GET" class="search-input-wrapper" id="patientSearchForm">
                @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
                @if(request('modalidade')) <input type="hidden" name="modalidade" value="{{ request('modalidade') }}"> @endif
                @if(request('preferencia')) <input type="hidden" name="preferencia" value="{{ request('preferencia') }}"> @endif
                @if(request('consulta')) <input type="hidden" name="consulta" value="{{ request('consulta') }}"> @endif
                @if(request('per_page')) <input type="hidden" name="per_page" value="{{ request('per_page') }}"> @endif

                <i class="fas fa-magnifying-glass"></i>
                <input type="text" name="search" id="patientSearchInput" value="{{ request('search') }}" placeholder="Buscar por nome, telefone ou CPF">
            </form>

            <button type="button" class="btn-filter-toggle {{ $activeFiltersCount > 0 ? 'has-filters' : '' }}" id="toggleFiltersBtn">
                <i class="fas fa-filter"></i>
                <span>Filtros</span>
                @if($activeFiltersCount > 0)
                    <span class="filter-badge-count">{{ $activeFiltersCount }}</span>
                @endif
            </button>

            <div class="view-mode-toggle">
                <button type="button" class="btn-view-mode is-active" id="viewListBtn" title="Visualização em lista">
                    <i class="fas fa-list"></i>
                </button>
                <button type="button" class="btn-view-mode" id="viewGridBtn" title="Visualização em grade">
                    <i class="fas fa-table-cells-large"></i>
                </button>
            </div>
        </div>

        {{-- PAINEL EXPANSÍVEL DE FILTROS AVANÇADOS --}}
        <div class="advanced-filters-panel {{ $activeFiltersCount > 0 ? 'is-open' : '' }}" id="advancedFiltersPanel">
            <form action="{{ route('pacientes.index') }}" method="GET">
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif

                <div class="filters-grid">
                    <div class="filter-field-item">
                        <label>Status</label>
                        <select name="status">
                            <option value="">Todos os status</option>
                            <option value="ativo" {{ request('status') === 'ativo' ? 'selected' : '' }}>Ativo</option>
                            <option value="novo" {{ request('status') === 'novo' ? 'selected' : '' }}>Novo</option>
                            <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                        </select>
                    </div>

                    <div class="filter-field-item">
                        <label>Modalidade</label>
                        <select name="modalidade">
                            <option value="">Todas as modalidades</option>
                            <option value="avulso" {{ request('modalidade') === 'avulso' ? 'selected' : '' }}>Particular / Avulso</option>
                            <option value="plano" {{ request('modalidade') === 'plano' ? 'selected' : '' }}>Plano Odontológico</option>
                        </select>
                    </div>

                    <div class="filter-field-item">
                        <label>Preferência Lembrete</label>
                        <select name="preferencia">
                            <option value="">Todas as preferências</option>
                            <option value="whatsapp" {{ request('preferencia') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                            <option value="sms" {{ request('preferencia') === 'sms' ? 'selected' : '' }}>SMS</option>
                            <option value="email" {{ request('preferencia') === 'email' ? 'selected' : '' }}>E-mail</option>
                        </select>
                    </div>

                    <div class="filter-field-item">
                        <label>Última Consulta</label>
                        <select name="consulta">
                            <option value="">Qualquer período</option>
                            <option value="7d" {{ request('consulta') === '7d' ? 'selected' : '' }}>Últimos 7 dias</option>
                            <option value="30d" {{ request('consulta') === '30d' ? 'selected' : '' }}>Últimos 30 dias</option>
                            <option value="90d" {{ request('consulta') === '90d' ? 'selected' : '' }}>Há mais de 90 dias</option>
                        </select>
                    </div>

                    <div class="filters-actions-item">
                        <button type="submit" class="btn-apply-filter">Aplicar</button>
                        <a href="{{ route('pacientes.index') }}" class="btn-clear-filter" title="Limpar filtros">Limpar</a>
                    </div>
                </div>
            </form>
        </div>

        {{-- VISUALIZAÇÃO EM LISTA (TABELA) --}}
        <div class="table-container-responsive" id="patientsTableView">
            @if($patients->count() > 0)
                <table class="clean-patients-table">
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Contato</th>
                            <th>Última consulta</th>
                            <th>Próximo retorno</th>
                            <th>Status</th>
                            <th style="width: 48px; text-align: right;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($patients as $patient)
                            @php
                                $snapshot = $patientSnapshot($patient);
                            @endphp
                            <tr onclick="openPatientDrawer({{ json_encode($snapshot) }})">
                                {{-- Paciente --}}
                                <td>
                                    <div class="patient-cell-profile">
                                        <div class="patient-avatar-circle">
                                            @if($snapshot['foto_perfil'])
                                                <img src="{{ $snapshot['foto_perfil'] }}" alt="{{ $snapshot['nome'] }}">
                                            @else
                                                {{ $snapshot['initials'] }}
                                            @endif
                                        </div>
                                        <div class="patient-name-info">
                                            <span class="patient-name-title">{{ $snapshot['nome'] }}</span>
                                            <span class="patient-meta-sub">{{ $snapshot['age'] }}</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- Contato --}}
                                <td>
                                    <div class="contact-cell-content">
                                        <span class="contact-phone-main">{{ $snapshot['celular'] }}</span>
                                        <span class="contact-email-sub">{{ $snapshot['email'] ?: 'Sem e-mail' }}</span>
                                    </div>
                                </td>

                                {{-- Última consulta --}}
                                <td>
                                    <div class="date-cell-content">
                                        <span class="date-main-text">{{ $snapshot['last_consulta_label'] }}</span>
                                        <span class="date-sub-text">{{ $snapshot['last_consulta_type'] }}</span>
                                    </div>
                                </td>

                                {{-- Próximo retorno --}}
                                <td>
                                    <div class="date-cell-content">
                                        <span class="date-main-text">{{ $snapshot['next_consulta_label'] }}</span>
                                        <span class="date-sub-text">{{ $snapshot['next_consulta_sub'] }}</span>
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td>
                                    <span class="status-badge {{ $snapshot['status']['class'] }}">
                                        {{ $snapshot['status']['label'] }}
                                    </span>
                                </td>

                                {{-- Ações (3 pontos) --}}
                                <td style="text-align: right;" onclick="event.stopPropagation();">
                                    <div class="action-dropdown-wrapper">
                                        <button type="button" class="btn-action-dots" onclick="toggleActionMenu(this, event)">
                                            <i class="fas fa-ellipsis-vertical"></i>
                                        </button>
                                        <div class="actions-popover-menu">
                                            <a href="{{ route('pacientes.show', $patient->id) }}" class="action-popover-item">
                                                <i class="fas fa-folder-open"></i>
                                                <span>Abrir prontuário</span>
                                            </a>
                                            <a href="{{ route('agenda.index', ['patient_id' => $patient->id]) }}" class="action-popover-item">
                                                <i class="fas fa-calendar-plus"></i>
                                                <span>Novo agendamento</span>
                                            </a>
                                            <button type="button" class="action-popover-item" onclick="openEditPatientModal({{ json_encode($patient) }})">
                                                <i class="fas fa-pen-to-square"></i>
                                                <span>Editar cadastro</span>
                                            </button>
                                            @if($patient->celular)
                                                <a href="https://wa.me/55{{ preg_replace('/\D/', '', $patient->celular) }}" target="_blank" class="action-popover-item">
                                                    <i class="fab fa-whatsapp"></i>
                                                    <span>Conversar no WhatsApp</span>
                                                </a>
                                            @endif
                                            <div style="height: 1px; background: #f1f5f9; margin: 4px 0;"></div>
                                            <button type="button" class="action-popover-item text-danger" onclick="confirmDeletePatient({{ $patient->id }}, '{{ addslashes($patient->nome) }}')">
                                                <i class="fas fa-trash"></i>
                                                <span>Excluir paciente</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-patients-state">
                    <i class="fas fa-user-group"></i>
                    <h3>Nenhum paciente encontrado</h3>
                    <p>Tente ajustar os filtros de busca ou cadastre um novo paciente para começar.</p>
                    <button type="button" class="btn-primary-teal" style="margin-top: 8px;" onclick="document.getElementById('openNewPatientModal').click();">
                        <i class="fas fa-plus"></i>
                        <span>Novo paciente</span>
                    </button>
                </div>
            @endif
        </div>

        {{-- VISUALIZAÇÃO EM GRADE (GRID VIEW) --}}
        <div class="patients-grid-view" id="patientsGridView">
            @foreach($patients as $patient)
                @php
                    $snapshot = $patientSnapshot($patient);
                @endphp
                <div class="patient-grid-card" onclick="openPatientDrawer({{ json_encode($snapshot) }})">
                    <div class="grid-card-head">
                        <div class="patient-cell-profile">
                            <div class="patient-avatar-circle">
                                @if($snapshot['foto_perfil'])
                                    <img src="{{ $snapshot['foto_perfil'] }}" alt="{{ $snapshot['nome'] }}">
                                @else
                                    {{ $snapshot['initials'] }}
                                @endif
                            </div>
                            <div class="patient-name-info">
                                <span class="patient-name-title">{{ $snapshot['nome'] }}</span>
                                <span class="patient-meta-sub">{{ $snapshot['age'] }}</span>
                            </div>
                        </div>
                        <span class="status-badge {{ $snapshot['status']['class'] }}">
                            {{ $snapshot['status']['label'] }}
                        </span>
                    </div>

                    <div class="grid-card-body">
                        <div class="grid-card-row">
                            <span>Telefone:</span>
                            <strong style="color: #334155;">{{ $snapshot['celular'] }}</strong>
                        </div>
                        <div class="grid-card-row">
                            <span>Última consulta:</span>
                            <span style="color: #334155;">{{ $snapshot['last_consulta_label'] }}</span>
                        </div>
                        <div class="grid-card-row">
                            <span>Próximo retorno:</span>
                            <span style="color: #334155;">{{ $snapshot['next_consulta_label'] }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- RODAPÉ COM PAGINAÇÃO --}}
        @if($patients->total() > 0)
            <div class="table-pagination-footer">
                <div class="pagination-counter-info">
                    Mostrando {{ $patients->firstItem() }}–{{ $patients->lastItem() }} de {{ $patients->total() }} pacientes
                </div>

                <div class="pagination-controls-wrap">
                    {{-- Botão Anterior --}}
                    @if($patients->onFirstPage())
                        <span class="page-nav-btn disabled">&lsaquo; Anterior</span>
                    @else
                        <a href="{{ $patients->previousPageUrl() }}" class="page-nav-btn">&lsaquo; Anterior</a>
                    @endif

                    {{-- Páginas --}}
                    @foreach($patients->getUrlRange(max(1, $patients->currentPage() - 2), min($patients->lastPage(), $patients->currentPage() + 2)) as $page => $url)
                        <a href="{{ $url }}" class="page-nav-btn {{ $page == $patients->currentPage() ? 'is-active' : '' }}">{{ $page }}</a>
                    @endforeach

                    {{-- Botão Próxima --}}
                    @if($patients->hasMorePages())
                        <a href="{{ $patients->nextPageUrl() }}" class="page-nav-btn">Próxima &rsaquo;</a>
                    @else
                        <span class="page-nav-btn disabled">Próxima &rsaquo;</span>
                    @endif

                    {{-- Seletor de itens por página --}}
                    <select class="per-page-selector" onchange="changePerPage(this.value)">
                        <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 por página</option>
                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25 por página</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 por página</option>
                    </select>
                </div>
            </div>
        @endif

    </div>

</div>

{{-- DRAWER LATERAL DESLIZANTE (SLIDE-OVER DETALHES DO PACIENTE) --}}
<div class="drawer-backdrop" id="patientDrawerBackdrop" onclick="closePatientDrawer()"></div>
<aside class="patient-slideover-drawer" id="patientSlideoverDrawer">
    <div class="drawer-header">
        <h3>Detalhes do Paciente</h3>
        <button type="button" class="btn-close-drawer" onclick="closePatientDrawer()" aria-label="Fechar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="drawer-body-content">
        {{-- Card de Perfil --}}
        <div class="drawer-profile-card">
            <div class="drawer-avatar" id="drawerAvatar"></div>
            <div class="drawer-profile-info">
                <span class="drawer-profile-name" id="drawerName"></span>
                <span class="drawer-profile-meta" id="drawerAgeCpf"></span>
                <div style="margin-top: 4px;">
                    <span class="status-badge" id="drawerStatusBadge"></span>
                </div>
            </div>
        </div>

        {{-- Seção Contato --}}
        <div class="drawer-section-box">
            <span class="drawer-section-title">Informações de Contato</span>
            <div class="drawer-info-tile">
                <div class="drawer-info-row">
                    <span class="label">Telefone / WhatsApp</span>
                    <span class="val" id="drawerPhone"></span>
                </div>
                <div class="drawer-info-row">
                    <span class="label">E-mail</span>
                    <span class="val" id="drawerEmail"></span>
                </div>
                <div class="drawer-info-row">
                    <span class="label">Preferência de lembrete</span>
                    <span class="val" id="drawerReminderPref" style="text-transform: capitalize;"></span>
                </div>
            </div>
        </div>

        {{-- Seção Atendimento & Modalidade --}}
        <div class="drawer-section-box">
            <span class="drawer-section-title">Modalidade & Plano</span>
            <div class="drawer-info-tile">
                <div class="drawer-info-row">
                    <span class="label">Modalidade</span>
                    <span class="val" id="drawerModalidade"></span>
                </div>
                <div id="drawerPlanDetails" style="display: none; flex-direction: column; gap: 6px; padding-top: 6px; border-top: 1px dashed #e2e8f0;">
                    <div class="drawer-info-row">
                        <span class="label">Plano contratado</span>
                        <span class="val" id="drawerPlanName"></span>
                    </div>
                    <div class="drawer-info-row">
                        <span class="label">Valor e vigência</span>
                        <span class="val" id="drawerPlanPriceRecurrence"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Seção Histórico Clínico --}}
        <div class="drawer-section-box">
            <span class="drawer-section-title">Histórico de Consultas</span>
            <div class="drawer-info-tile">
                <div class="drawer-info-row">
                    <span class="label">Última consulta</span>
                    <span class="val" id="drawerLastDate"></span>
                </div>
                <div class="drawer-info-row">
                    <span class="label">Dentista</span>
                    <span class="val" id="drawerDentist"></span>
                </div>
                <div class="drawer-info-row">
                    <span class="label">Próximo retorno</span>
                    <span class="val" id="drawerNextDate"></span>
                </div>
            </div>
        </div>

        {{-- Observações Fixas --}}
        <div class="drawer-section-box">
            <span class="drawer-section-title">Observações Clínicas</span>
            <div class="drawer-info-tile" style="background: #fffbeb; border-color: #fef3c7;">
                <p id="drawerObservacoes" style="margin: 0; font-size: 0.88rem; color: #92400e; line-height: 1.5;"></p>
            </div>
        </div>
    </div>

    {{-- Rodapé do Drawer --}}
    <div class="drawer-footer-actions">
        <a href="#" id="drawerProntuarioBtn" class="btn-drawer-main">
            <i class="fas fa-folder-open"></i>
            <span>Abrir prontuário completo</span>
        </a>

        <div class="drawer-secondary-actions-row">
            <button type="button" id="drawerEditBtn" class="btn-drawer-sub">
                <i class="fas fa-pen-to-square"></i>
                <span>Editar cadastro</span>
            </button>
            <a href="#" id="drawerAgendaBtn" class="btn-drawer-sub">
                <i class="fas fa-calendar-plus"></i>
                <span>Agendar consulta</span>
            </a>
        </div>
    </div>
</aside>

{{-- MODAL: NOVO PACIENTE --}}
<div class="modal-overlay" id="newPatientModal">
    <div class="modal-card" style="max-width: 600px;">
        <div class="modal-head">
            <h3>Novo Paciente</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('pacientes.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group" style="grid-column: span 2;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Nome Completo *</label>
                        <input type="text" name="nome" required style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;" placeholder="Ex: João da Silva">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Celular / WhatsApp *</label>
                        <input type="text" name="celular" required style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;" placeholder="(00) 00000-0000">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">CPF</label>
                        <input type="text" name="cpf" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;" placeholder="000.000.000-00">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">E-mail</label>
                        <input type="email" name="email" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;" placeholder="email@exemplo.com">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Modalidade</label>
                        <select name="modalidade_atendimento" id="modalidade_select" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;" onchange="togglePlanFields(this.value, 'create')">
                            <option value="avulso">Particular / Avulso</option>
                            <option value="plano">Plano Odontológico</option>
                        </select>
                    </div>
                    <div class="form-group" id="plan_select_group" style="display: none;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Selecione o Plano</label>
                        <select name="plano_id" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                            @foreach($planos as $plano)
                                <option value="{{ $plano->id }}">{{ $plano->nome }} (R$ {{ number_format($plano->valor, 2, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Preferência de Lembrete</label>
                        <select name="preferencia_lembrete" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                            <option value="email">E-mail</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Observações Clínicas Fixas</label>
                        <textarea name="observacoes" rows="2" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:10px; resize:vertical;" placeholder="Alergias, cuidados especiais, observações gerais..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="padding:16px 20px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-secondary-action close-modal">Cancelar</button>
                <button type="submit" class="btn-primary-teal">Salvar Paciente</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: EDITAR PACIENTE --}}
<div class="modal-overlay" id="editPatientModal">
    <div class="modal-card" style="max-width: 600px;">
        <div class="modal-head">
            <h3>Editar Paciente</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form id="editPatientForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group" style="grid-column: span 2;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Nome Completo *</label>
                        <input type="text" name="nome" id="edit_nome" required style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Celular / WhatsApp *</label>
                        <input type="text" name="celular" id="edit_celular" required style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">CPF</label>
                        <input type="text" name="cpf" id="edit_cpf" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">E-mail</label>
                        <input type="email" name="email" id="edit_email" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="edit_data_nascimento" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                    </div>
                    <div class="form-group">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Modalidade</label>
                        <select name="modalidade_atendimento" id="edit_modalidade" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;" onchange="togglePlanFields(this.value, 'edit')">
                            <option value="avulso">Particular / Avulso</option>
                            <option value="plano">Plano Odontológico</option>
                        </select>
                    </div>
                    <div class="form-group" id="edit_plan_group" style="display: none;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Plano</label>
                        <select name="plano_id" id="edit_plano_id" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                            @foreach($planos as $plano)
                                <option value="{{ $plano->id }}">{{ $plano->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Preferência de Lembrete</label>
                        <select name="preferencia_lembrete" id="edit_preferencia" style="width:100%; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px;">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                            <option value="email">E-mail</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label style="display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:4px;">Observações</label>
                        <textarea name="observacoes" id="edit_observacoes" rows="2" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:10px; resize:vertical;"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="padding:16px 20px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-secondary-action close-modal">Cancelar</button>
                <button type="submit" class="btn-primary-teal">Atualizar Paciente</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: IMPORTAR PACIENTES --}}
<div class="modal-overlay" id="importModal">
    <div class="modal-card" style="max-width: 500px;">
        <div class="modal-head">
            <h3>Importar Pacientes</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('pacientes.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <p style="font-size: 0.9rem; color: #64748b; margin-top:0;">Envie uma planilha nos formatos <strong>.CSV</strong> ou <strong>.XLSX</strong> contendo os dados dos pacientes.</p>
                <div style="border: 2px dashed #cbd5e1; border-radius: 12px; padding: 24px; text-align: center; background: #f8fafc; cursor: pointer;" onclick="document.getElementById('importFileInput').click();">
                    <i class="fas fa-file-arrow-up" style="font-size: 2rem; color: #0d9488; margin-bottom: 8px;"></i>
                    <p style="font-size: 0.88rem; font-weight: 600; color: #334155; margin:0;">Clique para selecionar ou arraste o arquivo aqui</p>
                    <span id="importFileName" style="display:block; font-size: 0.8rem; color: #0d9488; margin-top: 6px; font-weight: 700;"></span>
                    <input type="file" name="arquivo" id="importFileInput" style="display: none;" accept=".csv, .xlsx, .xls" required onchange="document.getElementById('importFileName').innerText = this.files[0]?.name || '';">
                </div>
            </div>
            <div class="modal-footer" style="padding:16px 20px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-secondary-action close-modal">Cancelar</button>
                <button type="submit" class="btn-primary-teal">Iniciar Importação</button>
            </div>
        </form>
    </div>
</div>

{{-- FORMULÁRIO OCULTO PARA EXCLUSÃO --}}
<form id="deletePatientForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle de Filtros Avançados
        const toggleFiltersBtn = document.getElementById('toggleFiltersBtn');
        const advancedFiltersPanel = document.getElementById('advancedFiltersPanel');
        if (toggleFiltersBtn && advancedFiltersPanel) {
            toggleFiltersBtn.addEventListener('click', function() {
                advancedFiltersPanel.classList.toggle('is-open');
                toggleFiltersBtn.classList.toggle('is-active');
            });
        }

        // Alternador Lista / Grade
        const viewListBtn = document.getElementById('viewListBtn');
        const viewGridBtn = document.getElementById('viewGridBtn');
        const tableView = document.getElementById('patientsTableView');
        const gridView = document.getElementById('patientsGridView');

        if (viewListBtn && viewGridBtn && tableView && gridView) {
            viewListBtn.addEventListener('click', function() {
                viewListBtn.classList.add('is-active');
                viewGridBtn.classList.remove('is-active');
                tableView.style.display = 'block';
                gridView.classList.remove('is-visible');
            });

            viewGridBtn.addEventListener('click', function() {
                viewGridBtn.classList.add('is-active');
                viewListBtn.classList.remove('is-active');
                tableView.style.display = 'none';
                gridView.classList.add('is-visible');
            });
        }

        // Modais Gerais
        const openModal = (id) => {
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('is-active');
        };

        const closeModal = (id) => {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('is-active');
        };

        document.getElementById('openNewPatientModal')?.addEventListener('click', () => openModal('newPatientModal'));
        document.getElementById('openImportModal')?.addEventListener('click', () => openModal('importModal'));

        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', function() {
                this.closest('.modal-overlay')?.classList.remove('is-active');
            });
        });

        // Fechar dropdowns de ação ao clicar fora
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.action-dropdown-wrapper')) {
                document.querySelectorAll('.actions-popover-menu').forEach(menu => {
                    menu.classList.remove('is-visible');
                });
            }
        });
    });

    // Toggle menu 3 pontos
    function toggleActionMenu(button, event) {
        event.stopPropagation();
        const menu = button.nextElementSibling;
        document.querySelectorAll('.actions-popover-menu').forEach(m => {
            if (m !== menu) m.classList.remove('is-visible');
        });
        menu.classList.toggle('is-visible');
    }

    // DRAWER LATERAL: ABRIR E PREENCHER
    let currentDrawerPatient = null;

    function openPatientDrawer(snapshot) {
        currentDrawerPatient = snapshot;
        const drawer = document.getElementById('patientSlideoverDrawer');
        const backdrop = document.getElementById('patientDrawerBackdrop');
        if (!drawer || !backdrop) return;

        // Preencher dados
        const avatarBox = document.getElementById('drawerAvatar');
        if (snapshot.foto_perfil) {
            avatarBox.innerHTML = `<img src="${snapshot.foto_perfil}" alt="${snapshot.nome}">`;
        } else {
            avatarBox.innerText = snapshot.initials;
        }

        document.getElementById('drawerName').innerText = snapshot.nome;
        document.getElementById('drawerAgeCpf').innerText = `${snapshot.age}${snapshot.cpf ? ' • CPF ' + snapshot.cpf : ''}`;

        const statusBadge = document.getElementById('drawerStatusBadge');
        statusBadge.className = `status-badge ${snapshot.status.class}`;
        statusBadge.innerText = snapshot.status.label;

        document.getElementById('drawerPhone').innerText = snapshot.celular || '—';
        document.getElementById('drawerEmail').innerText = snapshot.email || 'Não informado';
        document.getElementById('drawerReminderPref').innerText = snapshot.preferencia_lembrete || 'WhatsApp';

        document.getElementById('drawerModalidade').innerText = snapshot.modalidade_atendimento === 'plano' ? 'Plano Odontológico' : 'Particular / Avulso';

        const planDetails = document.getElementById('drawerPlanDetails');
        if (snapshot.modalidade_atendimento === 'plano' && snapshot.plan_name) {
            planDetails.style.display = 'flex';
            document.getElementById('drawerPlanName').innerText = snapshot.plan_name;
            document.getElementById('drawerPlanPriceRecurrence').innerText = `${snapshot.plan_value || ''} / ${snapshot.plan_recurrence || ''}`;
        } else {
            planDetails.style.display = 'none';
        }

        document.getElementById('drawerLastDate').innerText = snapshot.last_consulta_label || '—';
        document.getElementById('drawerDentist').innerText = snapshot.dentist || 'Equipe Dentistry';
        document.getElementById('drawerNextDate').innerText = snapshot.next_consulta_label !== '—' ? snapshot.next_consulta_label : 'Sem retorno agendado';

        document.getElementById('drawerObservacoes').innerText = snapshot.observacoes || 'Nenhuma observação ou alerta clínico registrado para este paciente.';

        // Links de Ação do Drawer
        document.getElementById('drawerProntuarioBtn').href = `/pacientes/${snapshot.id}`;
        document.getElementById('drawerAgendaBtn').href = `/agenda?patient_id=${snapshot.id}`;
        
        document.getElementById('drawerEditBtn').onclick = () => {
            closePatientDrawer();
            openEditPatientModal(snapshot);
        };

        // Abrir Drawer
        backdrop.classList.add('is-open');
        drawer.classList.add('is-open');
    }

    function closePatientDrawer() {
        document.getElementById('patientDrawerBackdrop')?.classList.remove('is-open');
        document.getElementById('patientSlideoverDrawer')?.classList.remove('is-open');
    }

    // Modal de Edição
    function openEditPatientModal(patient) {
        const modal = document.getElementById('editPatientModal');
        const form = document.getElementById('editPatientForm');
        if (!modal || !form) return;

        form.action = `/pacientes/${patient.id}`;
        document.getElementById('edit_nome').value = patient.nome || '';
        document.getElementById('edit_celular').value = patient.celular || '';
        document.getElementById('edit_cpf').value = patient.cpf || '';
        document.getElementById('edit_email').value = patient.email || '';
        document.getElementById('edit_data_nascimento').value = patient.data_nascimento || '';
        document.getElementById('edit_preferencia').value = patient.preferencia_lembrete || 'whatsapp';
        document.getElementById('edit_observacoes').value = patient.observacoes || '';

        const modalidade = patient.modalidade_atendimento || 'avulso';
        document.getElementById('edit_modalidade').value = modalidade;
        togglePlanFields(modalidade, 'edit');
        if (patient.plano_id) {
            document.getElementById('edit_plano_id').value = patient.plano_id;
        }

        modal.classList.add('is-active');
    }

    function togglePlanFields(val, type) {
        const group = document.getElementById(type === 'create' ? 'plan_select_group' : 'edit_plan_group');
        if (group) {
            group.style.display = (val === 'plano') ? 'block' : 'none';
        }
    }

    // Confirmação de Exclusão
    function confirmDeletePatient(id, name) {
        if (confirm(`Tem certeza que deseja excluir o cadastro do paciente "${name}"? Esta ação não pode ser desfeita.`)) {
            const form = document.getElementById('deletePatientForm');
            form.action = `/pacientes/${id}`;
            form.submit();
        }
    }

    // Mudar paginação por página
    function changePerPage(perPage) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', perPage);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }
</script>
@endpush
@endsection
