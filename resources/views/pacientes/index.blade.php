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
        $pendingTotal = (float) $patient->transacoes->where('status', 'pendente')->sum('valor');
        $paidCount = $patient->transacoes->where('status', 'pago')->count();
        $treatmentLabel = \Illuminate\Support\Str::limit(
            $nextConsulta?->observacoes ?? $lastConsulta?->observacoes ?? $patient->observacoes ?? 'Acompanhamento clínico',
            26
        );

        $status = match (true) {
            $nextConsulta !== null => ['label' => 'Em tratamento', 'class' => 'status-blue'],
            $lastConsulta === null => ['label' => 'Novo', 'class' => 'status-purple'],
            $lastConsulta->data_hora->gte($now->copy()->subDays(90)) => ['label' => 'Ativo', 'class' => 'status-green'],
            $lastConsulta->data_hora->gte($now->copy()->subDays(180)) => ['label' => 'Retorno', 'class' => 'status-orange'],
            default => ['label' => 'Inativo', 'class' => 'status-slate'],
        };

        $isPlanPatient = $patient->modalidade_atendimento === 'plano' && $patient->plano;
        $planItems = collect($patient->plano?->itens_inclusos ?? [])->filter()->values();

        $tags = collect([
            $patient->preferencia_lembrete ? ucfirst($patient->preferencia_lembrete) : null,
            $nextConsulta ? 'Retorno' : null,
            $pendingTotal > 0 ? 'Financeiro' : null,
            $paidCount >= 2 ? 'Frequente' : null,
            $isPlanPatient ? 'Plano' : 'Avulso',
            $patient->cpf && $patient->email ? 'Cadastro' : null,
        ])->filter()->unique()->take(3)->values();

        return [
            'initials' => $initials($patient->nome),
            'last_consulta' => $lastConsulta,
            'last_consulta_label' => $formatDate($lastConsulta?->data_hora),
            'last_consulta_notes' => $lastConsulta?->atendimentoRegistro?->notas_clinicas ?? 'Nenhuma nota registrada nesta consulta.',
            'last_consulta_procedures' => collect($lastConsulta?->atendimentoRegistro?->plano_dia ?? [])
                ->filter(fn($p) => $p['done'] ?? false)
                ->pluck('label')
                ->values()
                ->all(),
            'next_consulta' => $nextConsulta,
            'next_consulta_label' => $formatDate($nextConsulta?->data_hora, $nextConsulta !== null),
            'dentist' => $dentist,
            'status' => $status,
            'tags' => $tags,
            'pending_total' => $pendingTotal,
            'treatment' => $treatmentLabel,
            'modalidade_atendimento' => $isPlanPatient ? 'plano' : 'avulso',
            'plan_name' => $patient->plano?->nome,
            'plan_value' => $patient->plano ? 'R$ ' . number_format((float) $patient->plano->valor, 2, ',', '.') : null,
            'plan_recurrence' => $patient->plano ? (\App\Models\Plano::RECORRENCIAS[$patient->plano->recorrencia] ?? ucfirst($patient->plano->recorrencia)) : null,
            'plan_items' => $planItems->all(),
            'plan_started_at' => $formatDate($patient->plano_inicio),
            'plan_ends_at' => $formatDate($patient->plano_fim),
            'age' => $patient->data_nascimento ? $patient->data_nascimento->age . ' anos' : 'Idade não informada',
            'cpf' => $patient->cpf,
            'email' => $patient->email,
            'celular' => $patient->celular,
            'observacoes' => $patient->observacoes,
            'id' => $patient->id,
            'nome' => $patient->nome,
            'foto_perfil' => $patient->foto_perfil ? asset('storage/' . $patient->foto_perfil) : null,
            'data_nascimento' => $patient->data_nascimento ? $patient->data_nascimento->format('Y-m-d') : null,
            'tipo_prontuario' => $patient->tipo_prontuario,
            'responsavel_nome' => $patient->responsavel_nome,
            'responsavel_cpf' => $patient->responsavel_cpf,
            'responsavel_telefone' => $patient->responsavel_telefone,
        ];
    };

    $featuredSnapshot = $featuredPatient ? $patientSnapshot($featuredPatient) : null;
@endphp

@push('styles')
<style>
    .patients-page {
        display: grid;
        gap: 20px;
    }

    .patients-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.62fr) 332px;
        gap: 18px;
        align-items: start;
        min-width: 0;
    }

    .patients-main,
    .patients-sidebar {
        display: grid;
        gap: 18px;
        min-width: 0;
    }

    .page-card,
    .patient-table-card,
    .side-card,
    .metric-card {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(202, 217, 237, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
    }

    .page-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 12px 14px 12px 18px;
    }

    .toolbar-note {
        display: flex;
        align-items: center;
        gap: 12px;
        color: var(--muted);
        font-size: 0.93rem;
        line-height: 1.5;
    }

    .toolbar-note i {
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        border-radius: 12px;
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
        flex-shrink: 0;
    }

    .toolbar-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .ghost-button,
    .primary-button {
        min-height: 46px;
        padding: 0 18px;
        border-radius: 16px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        text-decoration: none;
        font-size: 0.92rem;
        font-weight: 800;
    }

    .ghost-button {
        background: #ffffff;
        color: var(--ink);
    }

    .primary-button {
        background: linear-gradient(90deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: white;
        border-color: transparent;
        box-shadow: 0 18px 34px rgba(24, 184, 190, 0.24);
    }

    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .metric-card {
        padding: 20px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        min-height: 110px;
    }

    .metric-icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        font-size: 1.32rem;
        flex-shrink: 0;
    }

    .metric-icon.is-teal {
        background: rgba(24, 184, 190, 0.1);
        color: var(--accent-dark);
    }

    .metric-icon.is-blue {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .metric-icon.is-purple {
        background: rgba(168, 85, 247, 0.11);
        color: #9333ea;
    }

    .metric-icon.is-orange {
        background: rgba(249, 115, 22, 0.12);
        color: #ea580c;
    }

    .metric-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.84rem;
        margin-bottom: 6px;
    }

    .metric-copy strong {
        display: block;
        font-size: 2rem;
        line-height: 1;
        letter-spacing: -0.05em;
        margin-bottom: 10px;
    }

    .metric-trend {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.8rem;
        font-weight: 800;
    }

    .metric-trend.positive {
        color: var(--success);
    }

    .metric-trend.negative {
        color: var(--danger);
    }

    .metric-trend.neutral {
        color: var(--muted);
    }

    .patient-table-card {
        padding: 20px 18px 16px;
        min-width: 0;
    }

    .table-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
    }

    .table-header h3 {
        font-size: 1.28rem;
        letter-spacing: -0.04em;
        margin-bottom: 6px;
    }

    .table-header p {
        color: var(--muted);
        font-size: 0.86rem;
    }

    .table-controls {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) repeat(4, auto) auto 96px;
        gap: 10px;
        align-items: center;
        margin-bottom: 16px;
    }

    .search-field {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
        max-width: 380px;
    }

    .search-field i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
        pointer-events: none;
        z-index: 2;
    }

    .search-field input {
        width: 100%;
        height: 44px;
        padding: 0 90px 0 46px;
        border-radius: 14px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        background: #ffffff;
        color: var(--ink);
        font-size: 0.9rem;
        transition: all 0.2s ease;
    }

    .search-field input:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 4px rgba(24, 184, 190, 0.1);
        outline: none;
    }

    .search-field .search-btn {
        position: absolute;
        right: 6px;
        top: 6px;
        bottom: 6px;
        padding: 0 16px;
        background: var(--accent);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        z-index: 3;
    }

    .search-field .search-btn:hover {
        background: var(--accent-dark);
        transform: translateY(-1px);
    }

    .filter-chip,
    .view-button {
        height: 44px;
        padding: 0 14px;
        border-radius: 14px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        background: #ffffff;
        color: var(--ink);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 0.88rem;
        font-weight: 700;
        cursor: pointer;
    }

    .view-toggle {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }

    .view-button.active {
        color: var(--accent-dark);
        box-shadow: inset 0 0 0 1px rgba(24, 184, 190, 0.3);
    }

    .table-meta {
        color: var(--muted);
        font-size: 0.84rem;
        margin-bottom: 14px;
    }

    .table-shell {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        border-radius: 20px;
        border: 1px solid rgba(217, 228, 241, 0.92);
        background: rgba(255, 255, 255, 0.92);
    }

    .patients-table {
        width: 100%;
        min-width: 1160px;
        border-collapse: collapse;
    }

    .patients-table thead th {
        padding: 14px 14px;
        text-align: left;
        background: #f8fbff;
        color: var(--muted);
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .patients-table tbody td {
        padding: 14px 14px;
        border-top: 1px solid rgba(225, 233, 243, 0.92);
        font-size: 0.9rem;
        color: var(--ink);
        vertical-align: middle;
    }

    .check-cell {
        width: 36px;
    }

    .table-check {
        width: 18px;
        height: 18px;
        accent-color: var(--accent);
    }

    .patient-cell {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .patient-avatar {
        width: 38px;
        height: 38px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        color: white;
        font-size: 0.84rem;
        font-weight: 800;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
        flex-shrink: 0;
    }

    .patient-name {
        font-size: 0.92rem;
        font-weight: 800;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .patient-subtitle,
    .contact-cell small,
    .table-date-sub {
        display: block;
        color: var(--muted);
        font-size: 0.78rem;
        line-height: 1.45;
        margin-top: 4px;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 30px;
        padding: 0 12px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .status-green {
        background: rgba(18, 161, 80, 0.12);
        color: var(--success);
    }

    .status-blue {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .status-purple {
        background: rgba(147, 51, 234, 0.12);
        color: #9333ea;
    }

    .status-orange {
        background: rgba(249, 115, 22, 0.12);
        color: #ea580c;
    }

    .status-slate {
        background: rgba(148, 163, 184, 0.14);
        color: #64748b;
    }

    .tag-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .tag-chip {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        padding: 0 10px;
        border-radius: 999px;
        background: #eef4fa;
        color: #5d7394;
        font-size: 0.74rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .plan-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 30px;
        padding: 0 12px;
        border-radius: 999px;
        background: rgba(113, 135, 165, 0.12);
        color: var(--muted);
        font-size: 0.76rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .plan-pill.is-plan {
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
    }

    .action-group {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--muted);
    }

    .action-group button {
        width: 32px;
        height: 32px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: inherit;
        cursor: pointer;
    }

    .action-group button:hover {
        background: #eff5fb;
        color: var(--ink);
    }

    .table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 16px 2px 0;
        color: var(--muted);
        font-size: 0.86rem;
    }

    /* Pagination Overrides */
    .pagination,
    .pagination-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .page-item {
        display: inline-block;
    }

    .page-link,
    .page-size {
        min-width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1px solid rgba(217, 228, 241, 0.92);
        background: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--muted);
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .page-item.active .page-link {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.08);
        box-shadow: inset 0 0 0 1px rgba(24, 184, 190, 0.26);
        border-color: transparent;
    }

    .page-item.disabled .page-link {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .page-link:hover:not(.active) {
        background: #f8fbff;
        border-color: var(--accent);
        color: var(--accent-dark);
    }

    .side-card {
        padding: 18px;
    }

    .side-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .side-card-head h4 {
        font-size: 1.02rem;
        letter-spacing: -0.03em;
    }

    .featured-person {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
    }

    .featured-avatar {
        width: 58px;
        height: 58px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
        color: white;
        font-size: 1rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .featured-name {
        font-size: 1.18rem;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .featured-meta {
        color: var(--muted);
        font-size: 0.82rem;
        line-height: 1.45;
    }

    .featured-contact-list,
    .featured-detail-list,
    .reminder-list {
        display: grid;
        gap: 10px;
    }

    .featured-contact,
    .featured-detail {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        color: var(--ink);
        font-size: 0.87rem;
    }

    .featured-contact i,
    .featured-detail i {
        width: 18px;
        color: var(--muted);
        margin-top: 2px;
        flex-shrink: 0;
    }

    .featured-section {
        padding-top: 14px;
        margin-top: 14px;
        border-top: 1px solid rgba(224, 232, 243, 0.92);
    }

    .featured-observation {
        color: var(--muted);
        font-size: 0.84rem;
        line-height: 1.65;
    }

    .featured-plan-list {
        display: grid;
        gap: 8px;
        margin-top: 10px;
    }

    .featured-plan-list li {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        color: var(--muted);
        font-size: 0.8rem;
        line-height: 1.45;
    }

    .featured-plan-list i {
        color: var(--accent-dark);
        margin-top: 3px;
        font-size: 0.72rem;
    }

    .full-button {
        width: 100%;
        min-height: 48px;
        border-radius: 16px;
        border: 0;
        margin-top: 16px;
        background: linear-gradient(90deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: white;
        font-size: 0.92rem;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 18px 34px rgba(24, 184, 190, 0.22);
    }

    .segment-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .segment-card {
        padding: 12px;
        border-radius: 18px;
        background: #f8fbff;
        border: 1px solid rgba(223, 232, 244, 0.9);
    }

    .segment-card i {
        margin-bottom: 10px;
        color: var(--accent-dark);
    }

    .segment-card strong {
        display: block;
        font-size: 1rem;
        margin-bottom: 4px;
    }

    .segment-card span {
        color: var(--muted);
        font-size: 0.78rem;
        line-height: 1.4;
    }

    .reminder-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 0;
        border-top: 1px solid rgba(224, 232, 243, 0.92);
        color: var(--ink);
        font-size: 0.88rem;
    }

    .reminder-item:first-child {
        border-top: 0;
        padding-top: 0;
    }

    .reminder-item small {
        display: block;
        color: var(--muted);
        font-size: 0.78rem;
        margin-top: 4px;
    }

    .reminder-item i:first-child {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        background: #f7fbff;
        color: var(--accent-dark);
        flex-shrink: 0;
    }

    .empty-sidebar {
        color: var(--muted);
        font-size: 0.9rem;
        line-height: 1.6;
    }

    @media (max-width: 1680px) {
        .patients-layout {
            grid-template-columns: 1fr;
        }

        .patients-sidebar {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 1360px) {
        .metrics-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 980px) {
        .table-controls {
            grid-template-columns: 1fr 1fr;
        }

        .patients-sidebar {
            grid-template-columns: 1fr;
        }

        .page-toolbar,
        .table-header,
        .table-footer {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media (max-width: 680px) {
        .metrics-grid,
        .segment-grid {
            grid-template-columns: 1fr;
        }

        .table-controls {
            grid-template-columns: 1fr;
        }

        .plan-fields {
            grid-template-columns: 1fr;
        }

        .toolbar-actions,
        .view-toggle,
        .pagination,
        .pagination-meta {
            flex-wrap: wrap;
        }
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

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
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

    /* Grid View */
    .patients-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
        display: none; /* Hidden by default */
    }

    .patients-grid.is-active {
        display: grid;
    }

    .table-shell.is-hidden {
        display: none;
    }

    .patient-card-item {
        padding: 24px;
        border-radius: 24px;
        background: #ffffff;
        border: 1px solid rgba(210, 223, 240, 0.8);
        transition: all 0.2s ease;
        position: relative;
    }

    .patient-card-item:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px rgba(22, 53, 102, 0.08);
        border-color: var(--accent);
    }

    .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 18px;
    }

    .card-avatar {
        width: 52px;
        height: 52px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
        color: white;
        font-size: 1.1rem;
        font-weight: 800;
    }

    .card-info h4 {
        font-size: 1.1rem;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .card-info span {
        color: var(--muted);
        font-size: 0.84rem;
    }

    .card-body {
        display: grid;
        gap: 12px;
        margin-bottom: 20px;
    }

    .card-detail {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.88rem;
        color: var(--ink);
    }

    .card-detail i {
        width: 20px;
        color: var(--muted);
        font-size: 0.9rem;
    }

    .card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 18px;
        border-top: 1px solid rgba(210, 223, 240, 0.4);
    }
</style>
@endpush

@section('content')
<div class="patients-page">
    <div class="patients-layout">
        <div class="patients-main">
            <section class="page-card page-toolbar">
                <div class="toolbar-note">
                    <i class="fas fa-staff-snake"></i>
                    <span>Gerencie o relacionamento, histórico e jornada dos seus pacientes.</span>
                </div>

                <div class="toolbar-actions">
                    <button type="button" class="ghost-button" id="openImportModal">
                        <i class="fas fa-upload"></i>
                        <span>Importar pacientes</span>
                    </button>
                    <button type="button" class="primary-button" id="openNewPatientModal">
                        <i class="fas fa-plus"></i>
                        <span>Novo paciente</span>
                    </button>
                </div>
            </section>

            <section class="metrics-grid">
                <article class="metric-card">
                    <div class="metric-icon is-teal">
                        <i class="fas fa-user-group"></i>
                    </div>
                    <div class="metric-copy">
                        <span>Total de pacientes</span>
                        <strong>{{ number_format($totalPatients, 0, ',', '.') }}</strong>
                        <div class="metric-trend {{ $trends['total']['class'] }}">
                            <i class="fas {{ $trends['total']['icon'] }}"></i>
                            <span>{{ $trends['total']['label'] }}</span>
                        </div>
                    </div>
                </article>

                <article class="metric-card">
                    <div class="metric-icon is-blue">
                        <i class="far fa-user"></i>
                    </div>
                    <div class="metric-copy">
                        <span>Pacientes ativos</span>
                        <strong>{{ number_format($activePatients, 0, ',', '.') }}</strong>
                        <div class="metric-trend {{ $trends['active']['class'] }}">
                            <i class="fas {{ $trends['active']['icon'] }}"></i>
                            <span>{{ $trends['active']['label'] }}</span>
                        </div>
                    </div>
                </article>

                <article class="metric-card">
                    <div class="metric-icon is-purple">
                        <i class="fas fa-cake-candles"></i>
                    </div>
                    <div class="metric-copy">
                        <span>Aniversariantes do mês</span>
                        <strong>{{ number_format($birthdaysMonth, 0, ',', '.') }}</strong>
                        <div class="metric-trend {{ $trends['birthdays']['class'] }}">
                            <i class="fas {{ $trends['birthdays']['icon'] }}"></i>
                            <span>{{ $trends['birthdays']['label'] }}</span>
                        </div>
                    </div>
                </article>

                <article class="metric-card">
                    <div class="metric-icon is-orange">
                        <i class="fas fa-rotate"></i>
                    </div>
                    <div class="metric-copy">
                        <span>Retorno pendente</span>
                        <strong>{{ number_format($returnPending, 0, ',', '.') }}</strong>
                        <div class="metric-trend {{ $trends['returns']['class'] }}">
                            <i class="fas {{ $trends['returns']['icon'] }}"></i>
                            <span>{{ $trends['returns']['label'] }}</span>
                        </div>
                    </div>
                </article>
            </section>

            <section class="patient-table-card">
                <div class="table-header">
                    <div>
                        <h3>Base de pacientes</h3>
                        <p>Visualize contatos, retornos, profissional responsável e indicadores do atendimento.</p>
                    </div>
                </div>

                <div class="table-controls">
                    <form action="{{ route('pacientes.index') }}" method="GET" class="search-field">
                        @foreach(request()->except('search', 'page') as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar paciente...">
                        <button type="submit" class="search-btn">Buscar</button>
                    </form>

                    <div class="dropdown-wrapper">
                        <button type="button" class="filter-chip dropdown-trigger">
                            <span>Status</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.7rem;"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a href="{{ request()->fullUrlWithQuery(['status' => 'ativo']) }}" class="dropdown-item">Ativos</a>
                            <a href="{{ request()->fullUrlWithQuery(['status' => 'inativo']) }}" class="dropdown-item">Inativos</a>
                            <a href="{{ request()->fullUrlWithQuery(['status' => 'novo']) }}" class="dropdown-item">Novos</a>
                            <a href="{{ request()->url() }}" class="dropdown-item">Limpar filtro</a>
                        </div>
                    </div>

                    <div class="dropdown-wrapper">
                        <button type="button" class="filter-chip dropdown-trigger">
                            <span>Preferência</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.7rem;"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a href="{{ request()->fullUrlWithQuery(['preferencia' => 'whatsapp']) }}" class="dropdown-item">WhatsApp</a>
                            <a href="{{ request()->fullUrlWithQuery(['preferencia' => 'email']) }}" class="dropdown-item">E-mail</a>
                            <a href="{{ request()->fullUrlWithQuery(['preferencia' => 'sms']) }}" class="dropdown-item">SMS</a>
                            <a href="{{ request()->url() }}" class="dropdown-item">Limpar filtro</a>
                        </div>
                    </div>

                    <div class="dropdown-wrapper">
                        <button type="button" class="filter-chip dropdown-trigger">
                            <span>Modalidade</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.7rem;"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a href="{{ request()->fullUrlWithQuery(['modalidade' => 'plano']) }}" class="dropdown-item">Pacientes em plano</a>
                            <a href="{{ request()->fullUrlWithQuery(['modalidade' => 'avulso']) }}" class="dropdown-item">Consultas avulsas</a>
                            <a href="{{ request()->url() }}" class="dropdown-item">Limpar filtro</a>
                        </div>
                    </div>

                    <div class="dropdown-wrapper">
                        <button type="button" class="filter-chip dropdown-trigger">
                            <span>Última consulta</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.7rem;"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a href="{{ request()->fullUrlWithQuery(['consulta' => '7d']) }}" class="dropdown-item">Últimos 7 dias</a>
                            <a href="{{ request()->fullUrlWithQuery(['consulta' => '30d']) }}" class="dropdown-item">Últimos 30 dias</a>
                            <a href="{{ request()->fullUrlWithQuery(['consulta' => '90d']) }}" class="dropdown-item">Mais de 90 dias</a>
                            <a href="{{ request()->url() }}" class="dropdown-item">Limpar filtro</a>
                        </div>
                    </div>

                    <button type="button" class="filter-chip" id="openSegmentModal">
                        <i class="fas fa-plus"></i>
                        <span>Segmentar</span>
                    </button>

                    <div class="view-toggle">
                        <button type="button" class="view-button active" data-view="table">
                            <i class="fas fa-table"></i>
                        </button>
                        <button type="button" class="view-button" data-view="grid">
                            <i class="fas fa-border-all"></i>
                        </button>
                    </div>
                </div>

                <div class="table-meta">
                    Mostrando {{ $patients->firstItem() ?? 0 }}-{{ $patients->lastItem() ?? 0 }} de {{ number_format($patients->total(), 0, ',', '.') }} pacientes
                </div>

                <div class="patients-grid">
                    @forelse ($patients as $patient)
                        @php
                            $snapshot = $patientSnapshot($patient);
                        @endphp
                        <article class="patient-card-item">
                            <div class="card-head">
                                <div class="card-avatar">
                                    @if(!empty($snapshot['foto_perfil']))
                                        <img src="{{ $snapshot['foto_perfil'] }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                    @else
                                        {{ $snapshot['initials'] }}
                                    @endif
                                </div>
                                <div class="status-badge {{ $snapshot['status']['class'] }}">{{ $snapshot['status']['label'] }}</div>
                            </div>
                            
                            <div class="card-body">
                                <div class="card-info">
                                    <h4>{{ $patient->nome }}</h4>
                                    <span>{{ $snapshot['age'] }}</span>
                                </div>
                                
                                <div class="card-detail">
                                    <i class="fas fa-phone"></i>
                                    <span>{{ $patient->celular }}</span>
                                </div>
                                
                                <div class="card-detail">
                                    <i class="far fa-calendar-check"></i>
                                    <span>Última: {{ $snapshot['last_consulta_label'] }}</span>
                                </div>

                                <div class="card-detail">
                                    <i class="fas fa-stethoscope"></i>
                                    <span>{{ $snapshot['dentist'] }}</span>
                                </div>

                                <div class="card-detail">
                                    <i class="fas fa-id-card"></i>
                                    <span>{{ $snapshot['modalidade_atendimento'] === 'plano' ? 'Plano ' . $snapshot['plan_name'] : 'Consulta avulsa' }}</span>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div class="tag-group" style="gap: 4px;">
                                    @foreach ($snapshot['tags'] as $tag)
                                        <span class="tag-item">{{ $tag }}</span>
                                    @endforeach
                                </div>
                                <div class="action-group">
                                    <button type="button" class="view-patient-btn" data-snapshot="{{ json_encode($snapshot) }}" style="background: none; border: none; color: var(--muted); cursor: pointer;"><i class="far fa-eye"></i></button>
                                    <button type="button" class="edit-patient-btn" data-patient="{{ json_encode($patient) }}" style="background: none; border: none; color: var(--muted); cursor: pointer;"><i class="far fa-pen-to-square"></i></button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div style="grid-column: 1 / -1; padding: 40px; text-align: center; color: var(--muted); background: #ffffff; border-radius: 24px; border: 1px dashed var(--line);">
                            Nenhum paciente encontrado para os filtros selecionados.
                        </div>
                    @endforelse
                </div>
                <div class="table-shell">
                    <table class="patients-table">
                        <thead>
                            <tr>
                                <th class="check-cell"><input type="checkbox" class="table-check"></th>
                                <th>Paciente</th>
                                <th>Contato</th>
                                <th>Plano</th>
                                <th>Última consulta</th>
                                <th>Próxima consulta</th>
                                <th>Dentista responsável</th>
                                <th>Status</th>
                                <th>Tags</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($patients as $patient)
                                @php
                                    $snapshot = $patientSnapshot($patient);
                                @endphp
                                <tr>
                                    <td class="check-cell"><input type="checkbox" class="table-check"></td>
                                    <td>
                                        <div class="patient-cell">
                                            <div class="patient-avatar">
                                                @if(!empty($snapshot['foto_perfil']))
                                                    <img src="{{ $snapshot['foto_perfil'] }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                                @else
                                                    {{ $snapshot['initials'] }}
                                                @endif
                                            </div>
                                            <div>
                                                <div class="patient-name">{{ $patient->nome }}</div>
                                                <span class="patient-subtitle">{{ $snapshot['age'] }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="contact-cell">
                                        {{ $patient->celular }}
                                        <small>{{ $patient->email ?: 'Sem e-mail cadastrado' }}</small>
                                    </td>
                                    <td>
                                        <span class="plan-pill {{ $snapshot['modalidade_atendimento'] === 'plano' ? 'is-plan' : '' }}">
                                            <i class="fas {{ $snapshot['modalidade_atendimento'] === 'plano' ? 'fa-id-card' : 'fa-receipt' }}"></i>
                                            {{ $snapshot['modalidade_atendimento'] === 'plano' ? $snapshot['plan_name'] : 'Avulso' }}
                                        </span>
                                        <span class="table-date-sub">
                                            {{ $snapshot['modalidade_atendimento'] === 'plano' ? $snapshot['plan_value'] . ' / ' . $snapshot['plan_recurrence'] : 'Por consulta' }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ $snapshot['last_consulta_label'] }}
                                        <span class="table-date-sub">{{ $snapshot['treatment'] }}</span>
                                    </td>
                                    <td>
                                        {{ $snapshot['next_consulta_label'] }}
                                        <span class="table-date-sub">{{ $snapshot['next_consulta'] ? 'Retorno agendado' : 'Sem retorno definido' }}</span>
                                    </td>
                                    <td>{{ $snapshot['dentist'] }}</td>
                                    <td>
                                        <span class="status-pill {{ $snapshot['status']['class'] }}">{{ $snapshot['status']['label'] }}</span>
                                    </td>
                                    <td>
                                        <div class="tag-list">
                                            @forelse ($snapshot['tags'] as $tag)
                                                <span class="tag-chip">{{ $tag }}</span>
                                            @empty
                                                <span class="tag-chip">Sem tag</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-group">
                                            <button type="button" class="view-patient-btn" data-snapshot="{{ json_encode($snapshot) }}" aria-label="Visualizar"><i class="far fa-eye"></i></button>
                                            <button type="button" class="edit-patient-btn" data-patient="{{ json_encode($patient) }}" aria-label="Editar"><i class="far fa-pen-to-square"></i></button>
                                            <form action="{{ route('pacientes.destroy', $patient) }}" method="POST" onsubmit="return confirm('Tem certeza que deseja remover este paciente?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Excluir" style="color: var(--danger);"><i class="far fa-trash-can"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" style="padding: 34px; text-align: center; color: var(--muted);">
                                        Nenhum paciente cadastrado até o momento.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <div class="pagination-meta">
                        <span>Itens por página:</span>
                        <div class="dropdown-wrapper">
                            <span class="page-size" style="cursor: pointer;">{{ request('per_page', 10) }} <i class="fas fa-chevron-down" style="font-size: 0.7rem; margin-left: 8px;"></i></span>
                        </div>
                    </div>

                    <div class="pagination">
                        {{ $patients->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            </section>
        </div>

        <aside class="patients-sidebar">
            <section class="side-card">
                <div class="side-card-head">
                    <h4>Perfil em destaque</h4>
                    <i class="fas fa-ellipsis"></i>
                </div>

                @if ($featuredPatient && $featuredSnapshot)
                    <div class="featured-person">
                        <div class="featured-avatar" id="side-avatar">
                            @if(!empty($featuredSnapshot['foto_perfil']))
                                <img src="{{ $featuredSnapshot['foto_perfil'] }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                            @else
                                {{ $featuredSnapshot['initials'] }}
                            @endif
                        </div>
                        <div>
                            <div class="featured-name" id="side-nome">{{ $featuredPatient->nome }}</div>
                            <div class="featured-meta">
                                <span id="side-age">{{ $featuredSnapshot['age'] }}</span>
                                <span id="side-cpf">@if ($featuredPatient->cpf) • CPF {{ $featuredPatient->cpf }} @endif</span>
                            </div>
                        </div>
                    </div>

                    <div class="featured-contact-list">
                        <div class="featured-contact">
                            <i class="fas fa-phone"></i>
                            <span id="side-celular">{{ $featuredPatient->celular }}</span>
                        </div>
                        <div class="featured-contact">
                            <i class="far fa-envelope"></i>
                            <span id="side-email">{{ $featuredPatient->email ?: 'Sem e-mail cadastrado' }}</span>
                        </div>
                    </div>

                    <div class="featured-section featured-detail-list">
                        <div class="featured-detail">
                            <i class="far fa-calendar"></i>
                            <div>
                                <strong>Última consulta</strong>
                                <div class="featured-meta" id="side-last-date">{{ $featuredSnapshot['last_consulta_label'] }}</div>
                            </div>
                        </div>
                        <div class="featured-detail">
                            <i class="far fa-calendar-check"></i>
                            <div>
                                <strong>Próximo retorno</strong>
                                <div class="featured-meta" id="side-next-date">{{ $featuredSnapshot['next_consulta_label'] }}</div>
                            </div>
                        </div>
                        <div class="featured-detail">
                            <i class="fas fa-id-card"></i>
                            <div>
                                <strong>Modalidade</strong>
                                <div class="featured-meta" id="side-plan-label">
                                    {{ $featuredSnapshot['modalidade_atendimento'] === 'plano' ? 'Plano ' . $featuredSnapshot['plan_name'] . ' - ' . $featuredSnapshot['plan_value'] . ' / ' . $featuredSnapshot['plan_recurrence'] : 'Consulta avulsa' }}
                                </div>
                                @if ($featuredSnapshot['modalidade_atendimento'] === 'plano' && count($featuredSnapshot['plan_items']))
                                    <ul class="featured-plan-list" id="side-plan-items">
                                        @foreach ($featuredSnapshot['plan_items'] as $item)
                                            <li><i class="fas fa-check"></i><span>{{ $item }}</span></li>
                                        @endforeach
                                    </ul>
                                @else
                                    <ul class="featured-plan-list" id="side-plan-items"></ul>
                                @endif
                            </div>
                        </div>
                        <div class="featured-detail">
                            <i class="fas fa-tooth"></i>
                            <div>
                                <strong>Tratamento atual</strong>
                                <div class="featured-meta" id="side-treatment">{{ $featuredSnapshot['treatment'] }}</div>
                            </div>
                        </div>
                        <div class="featured-detail">
                            <i class="far fa-note-sticky"></i>
                            <div>
                                <strong>Observação</strong>
                                <div class="featured-observation" id="side-obs">
                                    {{ $featuredPatient->observacoes ?: 'Paciente com histórico consistente e acompanhamento recorrente pela equipe.' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('pacientes.show', $featuredPatient) }}" class="full-button" id="side-btn-prontuario" style="text-decoration: none; display: flex; align-items: center; justify-content: center;">Abrir prontuário</a>
                @else
                    <div class="empty-sidebar">
                        Cadastre pacientes para começar a acompanhar perfis, retornos e oportunidades de relacionamento.
                    </div>
                @endif
            </section>

            <section class="side-card">
                <div class="side-card-head">
                    <h4>Segmentações rápidas</h4>
                </div>

                <div class="segment-grid">
                    <div class="segment-card">
                        <i class="far fa-gem"></i>
                        <strong>{{ $segments['vip'] }}</strong>
                        <span>Pacientes recorrentes</span>
                    </div>
                    <div class="segment-card">
                        <i class="far fa-calendar-plus"></i>
                        <strong>{{ $segments['first'] }}</strong>
                        <span>Primeira consulta</span>
                    </div>
                    <div class="segment-card">
                        <i class="far fa-face-frown"></i>
                        <strong>{{ $segments['inactive'] }}</strong>
                        <span>Inativos 90 dias</span>
                    </div>
                    <div class="segment-card">
                        <i class="fab fa-whatsapp"></i>
                        <strong>{{ $segments['whatsapp'] }}</strong>
                        <span>Preferem WhatsApp</span>
                    </div>
                    <div class="segment-card">
                        <i class="fas fa-cake-candles"></i>
                        <strong>{{ $birthdaysMonth }}</strong>
                        <span>Aniversariantes</span>
                    </div>
                    <div class="segment-card">
                        <i class="fas fa-stethoscope"></i>
                        <strong>{{ $segments['post'] }}</strong>
                        <span>Pós-consulta recente</span>
                    </div>
                    <div class="segment-card">
                        <i class="fas fa-id-card"></i>
                        <strong>{{ $segments['plan'] }}</strong>
                        <span>Pacientes em plano</span>
                    </div>
                    <div class="segment-card">
                        <i class="fas fa-receipt"></i>
                        <strong>{{ $segments['single'] }}</strong>
                        <span>Consultas avulsas</span>
                    </div>
                </div>
            </section>

            <section class="side-card">
                <div class="side-card-head">
                    <h4>Lembretes</h4>
                </div>

                <div class="reminder-list">
                    <div class="reminder-item">
                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <i class="far fa-calendar-xmark"></i>
                            <div>
                                <div>{{ $reminders['no_return_6m'] }} pacientes sem retorno há 6 meses</div>
                                <small>Boa oportunidade para reativação</small>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                    </div>

                    <div class="reminder-item">
                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <i class="far fa-address-card"></i>
                            <div>
                                <div>{{ $reminders['incomplete'] }} fichas cadastrais incompletas</div>
                                <small>Revise CPF e e-mail ausentes</small>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                    </div>

                    <div class="reminder-item">
                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <i class="fas fa-cake-candles"></i>
                            <div>
                                <div>{{ $reminders['upcoming_birthdays'] }} aniversariantes na próxima semana</div>
                                <small>Envie uma mensagem personalizada</small>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</div>

<!-- Modal Novo Paciente -->
<div class="modal-overlay" id="newPatientModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Novo Paciente</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('pacientes.store') }}" method="POST" enctype="multipart/form-data" id="newPatientForm">
            @csrf
            <div class="modal-body">
                {{-- Área da Foto de Perfil --}}
                <div class="form-group full" style="display: flex; flex-direction: column; align-items: center; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 20px;">
                    <label style="font-weight: 700; color: var(--ink);">Foto de Perfil</label>
                    <div style="position: relative; width: 100px; height: 100px; border-radius: 50%; overflow: hidden; background: #eef7ff; border: 2px solid var(--accent); display: grid; place-items: center;" id="new-photo-preview-container">
                        <img id="new-photo-preview" src="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                        <i class="fas fa-user" id="new-photo-placeholder" style="font-size: 3rem; color: var(--muted);"></i>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" class="ghost-button" onclick="triggerFileInput('new')" style="padding: 6px 14px; font-size: 0.82rem;"><i class="fas fa-upload"></i> Upload</button>
                        <button type="button" class="ghost-button" onclick="startWebcam('new')" style="padding: 6px 14px; font-size: 0.82rem;"><i class="fas fa-camera"></i> Webcam</button>
                    </div>
                    <input type="file" name="foto_perfil_file" id="new_foto_perfil_file" accept="image/*" style="display: none;" onchange="previewFile(this, 'new')">
                    <input type="hidden" name="foto_perfil_base64" id="new_foto_perfil_base64">
                    
                    {{-- Vídeo e captura da Webcam --}}
                    <div id="new-webcam-container" style="display: none; flex-direction: column; align-items: center; gap: 10px; width: 100%; max-width: 320px; margin-top: 15px;">
                        <video id="new-webcam-video" autoplay playsinline style="width: 100%; max-width: 320px; height: 240px; border-radius: 12px; background: #000; transform: scaleX(-1);"></video>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" class="primary-button" onclick="capturePhoto('new')" style="padding: 6px 12px; font-size: 0.8rem;"><i class="fas fa-circle-dot"></i> Capturar</button>
                            <button type="button" class="ghost-button" onclick="stopWebcam('new')" style="padding: 6px 12px; font-size: 0.8rem;"><i class="fas fa-times"></i> Cancelar</button>
                        </div>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group full">
                        <label>Nome Completo</label>
                        <input type="text" name="nome" required placeholder="Ex: João Silva">
                    </div>
                    <div class="form-group">
                        <label>Celular / WhatsApp</label>
                        <input type="text" name="celular" required placeholder="(00) 00000-0000">
                    </div>
                    <div class="form-group">
                        <label>CPF</label>
                        <input type="text" name="cpf" placeholder="000.000.000-00">
                    </div>
                    <div class="form-group">
                        <label>E-mail</label>
                        <input type="email" name="email" placeholder="email@exemplo.com">
                    </div>
                    <div class="form-group">
                        <label>Data de Nascimento</label>
                        <input type="date" name="data_nascimento" id="new_data_nascimento" onchange="onBirthdateChange('new')">
                        <span id="new_age_badge" style="font-size: 0.82rem; font-weight: 700; color: var(--accent); margin-top: 6px; display: none;"></span>
                    </div>

                    {{-- Campos de Responsável Legal (Exibido apenas para menores de 12 anos) --}}
                    <div class="form-group full" id="new_responsavel_fields" style="display: none; border: 1px dashed var(--line); padding: 16px; border-radius: 16px; background: rgba(24, 184, 190, 0.03); margin-top: 10px;">
                        <h4 style="font-size: 0.9rem; font-weight: 700; color: var(--ink); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-shield-halved" style="color: var(--accent)"></i> Dados do Responsável Legal (Menor de 12 anos)
                        </h4>
                        <div class="form-grid" style="gap: 12px;">
                            <div class="form-group full">
                                <label>Nome do Responsável</label>
                                <input type="text" name="responsavel_nome" placeholder="Ex: Maria Silva">
                            </div>
                            <div class="form-group">
                                <label>CPF do Responsável</label>
                                <input type="text" name="responsavel_cpf" placeholder="000.000.000-00">
                            </div>
                            <div class="form-group">
                                <label>Telefone do Responsável</label>
                                <input type="text" name="responsavel_telefone" placeholder="(00) 00000-0000">
                            </div>
                        </div>
                    </div>
                    <div class="form-group full">
                        <label>Preferência de Lembrete</label>
                        <select name="preferencia_lembrete">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                            <option value="email">E-mail</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label>Forma de atendimento</label>
                        <select name="modalidade_atendimento" id="new_modalidade_atendimento">
                            <option value="avulso">Consulta avulsa</option>
                            <option value="plano">Plano recorrente</option>
                        </select>
                    </div>
                    <div class="plan-fields" id="new_plan_fields">
                        <div class="form-group full">
                            <label>Plano do paciente</label>
                            <select name="plano_id" id="new_plano_id" class="plan-select" data-preview="new_plan_preview">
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
                            <input type="date" name="plano_inicio" id="new_plano_inicio">
                        </div>
                        <div class="form-group">
                            <label>Fim do plano</label>
                            <input type="date" name="plano_fim" id="new_plano_fim">
                        </div>
                        <div class="plan-inclusions-preview" id="new_plan_preview">
                            Selecione um plano para visualizar o que ele inclui.
                        </div>
                    </div>
                    <div class="form-group full">
                        <label>Observações Clínicas</label>
                        <textarea name="observacoes" rows="3" placeholder="Alergias, restrições ou histórico relevante..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ghost-button close-modal">Cancelar</button>
                <button type="submit" class="primary-button">Cadastrar Paciente</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Paciente -->
<div class="modal-overlay" id="editPatientModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Editar Paciente</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form id="editPatientForm" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-body">
                {{-- Área da Foto de Perfil --}}
                <div class="form-group full" style="display: flex; flex-direction: column; align-items: center; gap: 10px; margin-bottom: 20px; border-bottom: 1px solid var(--line); padding-bottom: 20px;">
                    <label style="font-weight: 700; color: var(--ink);">Foto de Perfil</label>
                    <div style="position: relative; width: 100px; height: 100px; border-radius: 50%; overflow: hidden; background: #eef7ff; border: 2px solid var(--accent); display: grid; place-items: center;" id="edit-photo-preview-container">
                        <img id="edit-photo-preview" src="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                        <i class="fas fa-user" id="edit-photo-placeholder" style="font-size: 3rem; color: var(--muted);"></i>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" class="ghost-button" onclick="triggerFileInput('edit')" style="padding: 6px 14px; font-size: 0.82rem;"><i class="fas fa-upload"></i> Upload</button>
                        <button type="button" class="ghost-button" onclick="startWebcam('edit')" style="padding: 6px 14px; font-size: 0.82rem;"><i class="fas fa-camera"></i> Webcam</button>
                    </div>
                    <input type="file" name="foto_perfil_file" id="edit_foto_perfil_file" accept="image/*" style="display: none;" onchange="previewFile(this, 'edit')">
                    <input type="hidden" name="foto_perfil_base64" id="edit_foto_perfil_base64">
                    
                    {{-- Vídeo e captura da Webcam --}}
                    <div id="edit-webcam-container" style="display: none; flex-direction: column; align-items: center; gap: 10px; width: 100%; max-width: 320px; margin-top: 15px;">
                        <video id="edit-webcam-video" autoplay playsinline style="width: 100%; max-width: 320px; height: 240px; border-radius: 12px; background: #000; transform: scaleX(-1);"></video>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" class="primary-button" onclick="capturePhoto('edit')" style="padding: 6px 12px; font-size: 0.8rem;"><i class="fas fa-circle-dot"></i> Capturar</button>
                            <button type="button" class="ghost-button" onclick="stopWebcam('edit')" style="padding: 6px 12px; font-size: 0.8rem;"><i class="fas fa-times"></i> Cancelar</button>
                        </div>
                    </div>
                </div>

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
                        <input type="date" name="data_nascimento" id="edit_data_nascimento" onchange="onBirthdateChange('edit')">
                        <span id="edit_age_badge" style="font-size: 0.82rem; font-weight: 700; color: var(--accent); margin-top: 6px; display: none;"></span>
                    </div>

                    {{-- Campos de Responsável Legal (Exibido apenas para menores de 12 anos) --}}
                    <div class="form-group full" id="edit_responsavel_fields" style="display: none; border: 1px dashed var(--line); padding: 16px; border-radius: 16px; background: rgba(24, 184, 190, 0.03); margin-top: 10px;">
                        <h4 style="font-size: 0.9rem; font-weight: 700; color: var(--ink); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-shield-halved" style="color: var(--accent)"></i> Dados do Responsável Legal (Menor de 12 anos)
                        </h4>
                        <div class="form-grid" style="gap: 12px;">
                            <div class="form-group full">
                                <label>Nome do Responsável</label>
                                <input type="text" name="responsavel_nome" id="edit_responsavel_nome" placeholder="Ex: Maria Silva">
                            </div>
                            <div class="form-group">
                                <label>CPF do Responsável</label>
                                <input type="text" name="responsavel_cpf" id="edit_responsavel_cpf" placeholder="000.000.000-00">
                            </div>
                            <div class="form-group">
                                <label>Telefone do Responsável</label>
                                <input type="text" name="responsavel_telefone" id="edit_responsavel_telefone" placeholder="(00) 00000-0000">
                            </div>
                        </div>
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

<!-- Modal Importar Pacientes -->
<div class="modal-overlay" id="importModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Importar Pacientes</h3>
            <button type="button" class="close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form action="#" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div style="text-align: center; padding: 20px; border: 2px dashed var(--line); border-radius: 20px; background: #f8fbff;">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: var(--accent); margin-bottom: 16px; opacity: 0.6;"></i>
                    <p style="font-weight: 700; margin-bottom: 8px;">Arraste sua planilha aqui</p>
                    <p style="color: var(--muted); font-size: 0.88rem; margin-bottom: 20px;">Suporta arquivos .csv, .xlsx ou .xls</p>
                    <input type="file" name="file" id="importFile" style="display: none;">
                    <button type="button" class="ghost-button" onclick="document.getElementById('importFile').click()">Selecionar arquivo</button>
                </div>
                <div style="margin-top: 24px;">
                    <a href="#" style="color: var(--accent-dark); font-weight: 700; text-decoration: none; font-size: 0.88rem;">
                        <i class="fas fa-download" style="margin-right: 6px;"></i> Baixar planilha modelo
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ghost-button close-modal">Cancelar</button>
                <button type="button" class="primary-button" onclick="window.showToast('Processamento de arquivos em desenvolvimento', 'fa-code')">Iniciar Importação</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Segmentar -->
<div class="modal-overlay" id="segmentModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Criar Nova Segmentação</h3>
            <button type="button" class="close-modal"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group full">
                <label>Nome da Segmentação</label>
                <input type="text" placeholder="Ex: Pacientes Inativos 2023">
            </div>
            <div style="margin-top: 20px;">
                <p style="font-weight: 700; font-size: 0.88rem; margin-bottom: 12px;">Regras do Segmento</p>
                <div style="padding: 16px; background: #f8fbff; border-radius: 16px; border: 1px solid var(--line);">
                    <p style="color: var(--muted); font-size: 0.84rem;">Utilize o construtor de regras para filtrar sua base dinamicamente.</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="ghost-button close-modal">Cancelar</button>
            <button type="button" class="primary-button" onclick="window.showToast('Módulo de segmentação em desenvolvimento', 'fa-code')">Criar Segmento</button>
        </div>
    </div>
</div>

<!-- Modal Ver Paciente / Última Consulta -->
<div class="modal-overlay" id="viewPatientModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3 id="view-patient-name">Detalhes do Paciente</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div style="background: #f8fbff; border-radius: 20px; padding: 24px; border: 1px solid var(--line);">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <i class="fas fa-clock-rotate-left" style="color: var(--accent); font-size: 1.2rem;"></i>
                    <h4 style="font-size: 1.1rem; font-weight: 800;">Última Consulta</h4>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px;">
                    <div>
                        <small style="display: block; color: var(--muted); margin-bottom: 4px; font-weight: 700; text-transform: uppercase; font-size: 0.7rem;">Data</small>
                        <span id="view-last-date" style="font-weight: 700; color: var(--ink);">--</span>
                    </div>
                    <div>
                        <small style="display: block; color: var(--muted); margin-bottom: 4px; font-weight: 700; text-transform: uppercase; font-size: 0.7rem;">Profissional</small>
                        <span id="view-last-dentist" style="font-weight: 700; color: var(--ink);">--</span>
                    </div>
                </div>

                <div>
                    <small style="display: block; color: var(--muted); margin-bottom: 8px; font-weight: 700; text-transform: uppercase; font-size: 0.7rem;">Notas Clínicas / Evolução</small>
                    <div id="view-last-notes" style="background: white; border: 1px solid var(--line); border-radius: 12px; padding: 16px; font-size: 0.92rem; color: var(--ink); line-height: 1.6; min-height: 80px; white-space: pre-wrap; margin-bottom: 20px;">
                        Nenhuma nota registrada.
                    </div>
                </div>

                <div>
                    <small style="display: block; color: var(--muted); margin-bottom: 8px; font-weight: 700; text-transform: uppercase; font-size: 0.7rem;">Procedimentos Realizados</small>
                    <div id="view-last-procedures" style="display: flex; flex-wrap: wrap; gap: 8px;">
                        <span style="color: var(--muted); font-size: 0.86rem; font-style: italic;">Nenhum procedimento registrado.</span>
                    </div>
                </div>
            </div>

            <div style="margin-top: 24px; text-align: center;">
                <p style="color: var(--muted); font-size: 0.88rem;">Para ver o histórico completo de consultas, exames e documentos, acesse o prontuário completo.</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="ghost-button close-modal">Fechar</button>
            <button type="button" class="primary-button" id="modal-btn-prontuario">Ir para Prontuário</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal helpers
        const openModal = (id) => {
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('is-active');
        };
        const closeModal = (id) => {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('is-active');
        };

        // Triggers
        document.getElementById('openNewPatientModal')?.addEventListener('click', () => openModal('newPatientModal'));
        document.getElementById('openImportModal')?.addEventListener('click', () => openModal('importModal'));
        document.getElementById('openSegmentModal')?.addEventListener('click', () => openModal('segmentModal'));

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

        ['new', 'edit'].forEach(prefix => {
            document.getElementById(`${prefix}_modalidade_atendimento`)?.addEventListener('change', () => updatePlanFields(prefix, true));
            document.getElementById(`${prefix}_plano_id`)?.addEventListener('change', () => renderPlanPreview(prefix));
            updatePlanFields(prefix);
        });

        // Dropdown Toggle for Filters
        document.querySelectorAll('.dropdown-trigger').forEach(trigger => {
            trigger.addEventListener('click', function(e) {
                e.stopPropagation();
                const menu = this.nextElementSibling;
                
                // Close others
                document.querySelectorAll('.dropdown-menu.is-active').forEach(m => {
                    if (m !== menu) m.classList.remove('is-active');
                });
                
                menu.classList.toggle('is-active');
            });
        });

        // View Toggle
        document.querySelectorAll('.view-button').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.view-button').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const view = this.dataset.view;
                const tableShell = document.querySelector('.table-shell');
                const patientsGrid = document.querySelector('.patients-grid');
                
                if (view === 'grid') {
                    tableShell.classList.add('is-hidden');
                    patientsGrid.classList.add('is-active');
                } else {
                    tableShell.classList.remove('is-hidden');
                    patientsGrid.classList.remove('is-active');
                }
            });
        });

        // Edit Patient Modal
        document.querySelectorAll('.edit-patient-btn').forEach(btn => {
            btn.addEventListener('click', function() {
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
                
                // Limpar campos de webcam e base64 anteriores
                document.getElementById('edit_foto_perfil_base64').value = '';
                document.getElementById('edit_foto_perfil_file').value = '';
                stopWebcam('edit');

                // Visualização de foto de perfil
                const previewImg = document.getElementById('edit-photo-preview');
                const placeholder = document.getElementById('edit-photo-placeholder');
                if (patient.foto_perfil) {
                    previewImg.src = `/storage/${patient.foto_perfil}`;
                    previewImg.style.display = 'block';
                    placeholder.style.display = 'none';
                } else {
                    previewImg.src = '';
                    previewImg.style.display = 'none';
                    placeholder.style.display = 'block';
                }

                // Preencher campos de responsável legal
                document.getElementById('edit_responsavel_nome').value = patient.responsavel_nome || '';
                document.getElementById('edit_responsavel_cpf').value = patient.responsavel_cpf || '';
                document.getElementById('edit_responsavel_telefone').value = patient.responsavel_telefone || '';

                updatePlanFields('edit');
                onBirthdateChange('edit');
                
                openModal('editPatientModal');
            });
        });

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

        // Close dropdowns on click outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown-menu.is-active').forEach(m => m.classList.remove('is-active'));
        });

        // View Patient Logic
        document.querySelectorAll('.view-patient-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const snapshot = JSON.parse(this.dataset.snapshot);
                
                // Update Sidebar
                const avatar = document.getElementById('side-avatar');
                const nome = document.getElementById('side-nome');
                const age = document.getElementById('side-age');
                const cpf = document.getElementById('side-cpf');
                const celular = document.getElementById('side-celular');
                const email = document.getElementById('side-email');
                const lastDate = document.getElementById('side-last-date');
                const nextDate = document.getElementById('side-next-date');
                const sidePlanLabel = document.getElementById('side-plan-label');
                const sidePlanItems = document.getElementById('side-plan-items');
                const treatment = document.getElementById('side-treatment');
                const obs = document.getElementById('side-obs');

                if (avatar) {
                    if (snapshot.foto_perfil) {
                        avatar.innerHTML = `<img src="${snapshot.foto_perfil}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">`;
                    } else {
                        avatar.innerHTML = snapshot.initials;
                    }
                }
                if (nome) nome.innerText = snapshot.nome;
                if (age) age.innerText = snapshot.age;
                if (cpf) cpf.innerText = snapshot.cpf ? ` • CPF ${snapshot.cpf}` : '';
                if (celular) celular.innerText = snapshot.celular;
                if (email) email.innerText = snapshot.email || 'Sem e-mail cadastrado';
                if (lastDate) lastDate.innerText = snapshot.last_consulta_label;
                if (nextDate) nextDate.innerText = snapshot.next_consulta_label;
                if (sidePlanLabel) {
                    sidePlanLabel.innerText = snapshot.modalidade_atendimento === 'plano'
                        ? `Plano ${snapshot.plan_name} - ${snapshot.plan_value} / ${snapshot.plan_recurrence}`
                        : 'Consulta avulsa';
                }
                if (sidePlanItems) {
                    sidePlanItems.innerHTML = snapshot.modalidade_atendimento === 'plano' && snapshot.plan_items?.length
                        ? snapshot.plan_items.map(item => `<li><i class="fas fa-check"></i><span>${escapeHtml(item)}</span></li>`).join('')
                        : '';
                }
                if (treatment) treatment.innerText = snapshot.treatment;
                if (obs) obs.innerText = snapshot.observacoes || 'Paciente com histórico consistente e acompanhamento recorrente pela equipe.';
                
                // Update Button
                const prontuarioBtn = document.getElementById('side-btn-prontuario');
                if (prontuarioBtn) {
                    prontuarioBtn.onclick = () => window.location.href = `/pacientes/${snapshot.id}`;
                }

                // Show detailed modal
                document.getElementById('view-patient-name').innerText = snapshot.nome;
                document.getElementById('view-last-date').innerText = snapshot.last_consulta_label;
                document.getElementById('view-last-dentist').innerText = snapshot.dentist;
                document.getElementById('view-last-notes').innerText = snapshot.last_consulta_notes;

                // Procedures
                const procContainer = document.getElementById('view-last-procedures');
                procContainer.innerHTML = '';
                if (snapshot.last_consulta_procedures && snapshot.last_consulta_procedures.length > 0) {
                    snapshot.last_consulta_procedures.forEach(proc => {
                        const span = document.createElement('span');
                        span.style.cssText = 'font-size: 0.78rem; background: #eef4fa; padding: 5px 12px; border-radius: 99px; color: #3b82f6; font-weight: 700; border: 1px solid rgba(59, 130, 246, 0.2); display: inline-flex; align-items: center; gap: 6px;';
                        span.innerHTML = '<i class="fas fa-check" style="font-size: 0.65rem;"></i> ' + proc;
                        procContainer.appendChild(span);
                    });
                } else {
                    procContainer.innerHTML = '<span style="color: var(--muted); font-size: 0.86rem; font-style: italic;">Nenhum procedimento registrado nesta consulta.</span>';
                }

                // Modal Prontuario Button
                const modalProntuarioBtn = document.getElementById('modal-btn-prontuario');
                if (modalProntuarioBtn) {
                    modalProntuarioBtn.onclick = () => window.location.href = `/pacientes/${snapshot.id}`;
                }
                
                openModal('viewPatientModal');
            });
        });

        // Show toast from session
        @if(session('success'))
            if (window.showToast) {
                window.showToast("{{ session('success') }}", 'fa-check-circle');
            }
        @endif
    });

    // Funções auxiliares para Foto de Perfil e Webcam (Milestone 2)
    function triggerFileInput(prefix) {
        document.getElementById(prefix + '_foto_perfil_file').click();
    }

    function previewFile(input, prefix) {
        const file = input.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImg = document.getElementById(prefix + '-photo-preview');
                const placeholder = document.getElementById(prefix + '-photo-placeholder');
                
                previewImg.src = e.target.result;
                previewImg.style.display = 'block';
                placeholder.style.display = 'none';
                
                document.getElementById(prefix + '_foto_perfil_base64').value = '';
                stopWebcam(prefix);
            };
            reader.readAsDataURL(file);
        }
    }

    const webcamStreams = {};

    function startWebcam(prefix) {
        const video = document.getElementById(prefix + '-webcam-video');
        const container = document.getElementById(prefix + '-webcam-container');
        
        if (!video || !container) return;
        
        container.style.display = 'flex';
        stopWebcam(prefix);
        
        navigator.mediaDevices.getUserMedia({ video: true, audio: false })
            .then(function(stream) {
                webcamStreams[prefix] = stream;
                video.srcObject = stream;
            })
            .catch(function(err) {
                console.error("Camera access error: ", err);
                alert("Não foi possível acessar a câmera. Verifique se o navegador tem permissão ou se o endereço usa HTTPS/localhost.");
                container.style.display = 'none';
            });
    }

    function capturePhoto(prefix) {
        const video = document.getElementById(prefix + '-webcam-video');
        const previewImg = document.getElementById(prefix + '-photo-preview');
        const placeholder = document.getElementById(prefix + '-photo-placeholder');
        const base64Input = document.getElementById(prefix + '_foto_perfil_base64');
        
        if (!video || !previewImg || !placeholder || !base64Input) return;
        
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        
        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        const dataUrl = canvas.toDataURL('image/jpeg');
        
        previewImg.src = dataUrl;
        previewImg.style.display = 'block';
        placeholder.style.display = 'none';
        
        base64Input.value = dataUrl;
        document.getElementById(prefix + '_foto_perfil_file').value = '';
        
        stopWebcam(prefix);
    }

    function stopWebcam(prefix) {
        const stream = webcamStreams[prefix];
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            delete webcamStreams[prefix];
        }
        
        const video = document.getElementById(prefix + '-webcam-video');
        if (video) video.srcObject = null;
        
        const container = document.getElementById(prefix + '-webcam-container');
        if (container) container.style.display = 'none';
    }

    function onBirthdateChange(prefix) {
        const input = document.getElementById(prefix + '_data_nascimento');
        const badge = document.getElementById(prefix + '_age_badge');
        const respFields = document.getElementById(prefix + '_responsavel_fields');
        
        if (!input || !input.value) {
            if (badge) badge.style.display = 'none';
            if (respFields) respFields.style.display = 'none';
            return;
        }
        
        const birthDate = new Date(input.value);
        const today = new Date();
        
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }
        
        if (badge) {
            badge.innerText = `Idade calculada: ${age} ano${age !== 1 ? 's' : ''} (Perfil: ${age <= 12 ? 'Infantil' : 'Adulto'})`;
            badge.style.display = 'inline-block';
        }
        
        if (respFields) {
            const respNome = document.getElementById(prefix + '_responsavel_nome');
            if (age <= 12) {
                respFields.style.display = 'block';
                if (respNome) respNome.setAttribute('required', 'required');
            } else {
                respFields.style.display = 'none';
                if (respNome) respNome.removeAttribute('required');
            }
        }
    }
</script>
@endpush
@endsection
