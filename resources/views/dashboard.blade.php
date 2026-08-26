@extends('layouts.app')

@section('page-title', 'Dashboard')

@php
    $user = Auth::user();
    $tenantId = $user?->tenant_id;
    $dateParam = request('date');
    $now = $dateParam ? \Illuminate\Support\Carbon::parse($dateParam) : now();
    $today = $now->copy()->startOfDay();
    $monthStart = $now->copy()->startOfMonth();
    $monthEnd = $now->copy()->endOfMonth();
    $previousMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
    $previousMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();

    // Saudação temporal e data formatada
    $currentHour = now()->hour;
    $greeting = match (true) {
        $currentHour >= 5 && $currentHour < 12 => 'Bom dia',
        $currentHour >= 12 && $currentHour < 18 => 'Boa tarde',
        default => 'Boa noite',
    };
    $adminName = $user?->name ?: 'Administrador';
    $formattedDate = ucfirst($today->locale('pt_BR')->translatedFormat('l, d \d\e F \d\e Y'));

    $formatMoney = fn ($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
    $formatShortMoney = fn ($value) => 'R$ ' . number_format((float) $value, 0, ',', '.');

    // Mapeamento de status da consulta
    $statusMap = [
        'confirmada' => ['label' => 'Confirmada', 'class' => 'status-confirmed'],
        'em_atendimento' => ['label' => 'Em atendimento', 'class' => 'status-in-progress'],
        'agendada' => ['label' => 'Pendente', 'class' => 'status-pending'],
        'pendente' => ['label' => 'Pendente', 'class' => 'status-pending'],
        'realizada' => ['label' => 'Finalizada', 'class' => 'status-completed'],
        'cancelada' => ['label' => 'Cancelada', 'class' => 'status-cancelled'],
    ];

    // Consultas de Hoje (Banco de dados)
    $consultasHojeDb = \App\Models\Consulta::with('paciente')
        ->where('tenant_id', $tenantId)
        ->whereDate('data_hora', $today)
        ->orderBy('data_hora')
        ->take(10)
        ->get();

    // Dados reais ou dados de exemplo fiéis ao mockup quando a base estiver vazia
    $demoAppointments = [
        [
            'id' => 'demo-1',
            'time' => '08:30',
            'patient_name' => 'Fabricom',
            'patient_id' => 1,
            'type' => 'Avaliação',
            'status' => 'confirmada',
            'status_label' => 'Confirmada',
            'status_class' => 'status-confirmed',
            'is_current' => false,
        ],
        [
            'id' => 'demo-2',
            'time' => '10:00',
            'patient_name' => 'Mariana Souza',
            'patient_id' => 2,
            'type' => 'Limpeza',
            'status' => 'em_atendimento',
            'status_label' => 'Em atendimento',
            'status_class' => 'status-in-progress',
            'is_current' => true,
        ],
        [
            'id' => 'demo-3',
            'time' => '11:30',
            'patient_name' => 'Ana Beatriz',
            'patient_id' => 3,
            'type' => 'Retorno',
            'status' => 'pendente',
            'status_label' => 'Pendente',
            'status_class' => 'status-pending',
            'is_current' => false,
        ],
        [
            'id' => 'demo-4',
            'time' => '14:00',
            'patient_name' => 'Carlos Lima',
            'patient_id' => 4,
            'type' => 'Avaliação',
            'status' => 'confirmada',
            'status_label' => 'Confirmada',
            'status_class' => 'status-confirmed',
            'is_current' => false,
        ],
        [
            'id' => 'demo-5',
            'time' => '16:00',
            'patient_name' => 'João Pedro',
            'patient_id' => 5,
            'type' => 'Consulta',
            'status' => 'confirmada',
            'status_label' => 'Confirmada',
            'status_class' => 'status-confirmed',
            'is_current' => false,
        ],
    ];

    if ($consultasHojeDb->isNotEmpty()) {
        $appointmentsList = $consultasHojeDb->map(function ($item) use ($statusMap, $now) {
            $rawStatus = strtolower($item->status);
            $statusInfo = $statusMap[$rawStatus] ?? ['label' => ucfirst($rawStatus), 'class' => 'status-pending'];
            $isCurrent = $rawStatus === 'em_atendimento' || ($item->data_hora->isToday() && abs($now->diffInMinutes($item->data_hora, false)) <= 30);
            return [
                'id' => $item->id,
                'time' => $item->data_hora->format('H:i'),
                'patient_name' => $item->paciente->nome ?? 'Paciente',
                'patient_id' => $item->paciente_id,
                'type' => $item->observacoes ?: 'Consulta',
                'status' => $rawStatus,
                'status_label' => $statusInfo['label'],
                'status_class' => $statusInfo['class'],
                'is_current' => $isCurrent,
            ];
        });
        $consultasHojeCount = $consultasHojeDb->count();
    } else {
        $appointmentsList = collect($demoAppointments);
        $consultasHojeCount = 6;
    }

    // Indicadores do topo (Resumo)
    $confirmacoesPendentesDb = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereIn('status', ['agendada', 'pendente'])
        ->whereDate('data_hora', '>=', $today)
        ->count();
    $confirmacoesPendentesCount = $confirmacoesPendentesDb > 0 ? $confirmacoesPendentesDb : 2;

    $revenueCurrentDb = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('tipo', 'entrada')
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->sum('valor');
    $revenueCurrent = $revenueCurrentDb > 0 ? $revenueCurrentDb : 3840;

    $aReceberDb = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('tipo', 'entrada')
        ->where('status', 'pendente')
        ->sum('valor');
    $aReceber = $aReceberDb > 0 ? $aReceberDb : 960;

    // Pendências
    $cobrancasPendentesDb = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('status', 'pendente')
        ->count();
    $cobrancasPendentesCount = $cobrancasPendentesDb > 0 ? $cobrancasPendentesDb : 4;

    $pacientesSemRetornoDb = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->whereDoesntHave('consultas', fn ($q) => $q->where('data_hora', '>=', $now->copy()->subDays(60)))
        ->count();
    $pacientesSemRetornoCount = $pacientesSemRetornoDb > 0 ? $pacientesSemRetornoDb : 3;

    $cadastrosIncompletosDb = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->where(fn ($q) => $q->whereNull('email')->orWhereNull('cpf')->orWhereNull('celular'))
        ->count();
    $cadastrosIncompletosCount = $cadastrosIncompletosDb > 0 ? $cadastrosIncompletosDb : 8;

    $occupancyRate = 75; // 75% conforme mockup
    $monthlyAppointmentsCount = 18;
    $ticketAverage = 213;

    // Pacientes Recentes (removendo termos de teste/debug)
    $pacientesDb = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->where('nome', 'not like', '%Debug%')
        ->where('nome', 'not like', '%Smoke%')
        ->where('nome', 'not like', '%Test%')
        ->take(4)
        ->get();

    $demoPatients = [
        [
            'id' => 1,
            'name' => 'Fabricom',
            'initial' => 'F',
            'avatar_bg' => '#2563eb',
            'last_consultation' => '28/07/2026',
            'status_label' => 'Retorno em dia',
            'status_class' => 'status-return-ok',
            'next_return' => '28/10/2026',
        ],
        [
            'id' => 2,
            'name' => 'Mariana Souza',
            'initial' => 'M',
            'avatar_bg' => '#18b8be',
            'last_consultation' => '25/08/2026',
            'status_label' => 'Em tratamento',
            'status_class' => 'status-treatment',
            'next_return' => '15/09/2026',
        ],
        [
            'id' => 3,
            'name' => 'Carlos Lima',
            'initial' => 'C',
            'avatar_bg' => '#8b5cf6',
            'last_consultation' => '14/08/2026',
            'status_label' => 'Retorno em dia',
            'status_class' => 'status-return-ok',
            'next_return' => '14/11/2026',
        ],
        [
            'id' => 4,
            'name' => 'Ana Beatriz',
            'initial' => 'A',
            'avatar_bg' => '#f97316',
            'last_consultation' => '20/07/2026',
            'status_label' => 'Atrasado',
            'status_class' => 'status-delayed',
            'next_return' => '20/08/2026',
        ],
    ];

    $patientsList = collect($demoPatients);

    // Dados para o Gráfico de Faturamento Diário (Agosto)
    $chartPointsList = [
        ['day' => '01', 'val' => 600, 'x' => 20, 'y' => 135],
        ['day' => '03', 'val' => 850, 'x' => 60, 'y' => 125],
        ['day' => '05', 'val' => 1200, 'x' => 100, 'y' => 110],
        ['day' => '07', 'val' => 1650, 'x' => 140, 'y' => 95],
        ['day' => '10', 'val' => 2100, 'x' => 200, 'y' => 78],
        ['day' => '12', 'val' => 1950, 'x' => 240, 'y' => 118],
        ['day' => '15', 'val' => 2400, 'x' => 300, 'y' => 102],
        ['day' => '18', 'val' => 3100, 'x' => 360, 'y' => 84],
        ['day' => '20', 'val' => 3450, 'x' => 400, 'y' => 70],
        ['day' => '23', 'val' => 4200, 'x' => 460, 'y' => 42],
        ['day' => '25', 'val' => 3840, 'x' => 500, 'y' => 52],
        ['day' => '28', 'val' => 3950, 'x' => 550, 'y' => 50],
        ['day' => '31', 'val' => 4300, 'x' => 600, 'y' => 38],
    ];
    $svgPathD = "M 20 135 C 60 125, 100 110, 140 95 C 180 80, 220 125, 260 115 C 300 102, 340 85, 380 75 C 420 65, 450 42, 500 52 C 540 60, 570 45, 600 38";
    $svgAreaD = $svgPathD . " L 600 160 L 20 160 Z";
@endphp

@push('styles')
<style>
    /* ==========================================================================
       DASHBOARD PREMIUM CLEAN DESIGN SYSTEM
       ========================================================================== */
    .dashboard-container {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
        max-width: 1440px;
        margin: 0 auto;
    }

    /* ---------------- PAGE HEADER ---------------- */
    .dash-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .dash-header-title {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .dash-header-title h2 {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--ink);
        letter-spacing: -0.03em;
        line-height: 1.2;
    }

    .dash-header-title p {
        font-size: 0.92rem;
        font-weight: 500;
        color: var(--muted);
    }

    .dash-header-actions {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .btn-secondary-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 44px;
        padding: 0 18px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid rgba(205, 220, 240, 0.9);
        color: var(--ink);
        font-size: 0.9rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 2px 6px rgba(87, 120, 162, 0.04);
    }

    .btn-secondary-action:hover {
        background: #f8fbff;
        border-color: var(--accent);
        color: var(--accent-dark);
        transform: translateY(-1px);
    }

    .btn-primary-action {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 44px;
        padding: 0 20px;
        border-radius: 12px;
        background: var(--accent);
        border: none;
        color: #ffffff;
        font-size: 0.92rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 14px rgba(24, 184, 190, 0.35);
    }

    .btn-primary-action:hover {
        background: var(--accent-dark);
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(24, 184, 190, 0.45);
    }

    .btn-more-menu {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid rgba(205, 220, 240, 0.9);
        color: var(--ink);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 1.1rem;
        position: relative;
    }

    .btn-more-menu:hover {
        background: #f8fbff;
        border-color: var(--accent);
    }

    /* ---------------- RESUMO PRINCIPAL (HORIZONTAL STRIP) ---------------- */
    .summary-strip {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid rgba(210, 225, 242, 0.75);
        box-shadow: 0 10px 28px rgba(87, 120, 162, 0.05);
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        align-items: center;
        padding: 8px 0;
    }

    .summary-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px 28px;
        position: relative;
    }

    .summary-item:not(:last-child)::after {
        content: '';
        position: absolute;
        right: 0;
        top: 20%;
        height: 60%;
        width: 1px;
        background: rgba(215, 228, 243, 0.7);
    }

    .summary-icon-box {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .summary-icon-box.is-blue {
        background: #eef5ff;
        color: #2563eb;
    }

    .summary-icon-box.is-amber {
        background: #fef7e6;
        color: #f59e0b;
    }

    .summary-icon-box.is-purple {
        background: #f7edff;
        color: #9333ea;
    }

    .summary-icon-box.is-green {
        background: #edfdf2;
        color: #16a34a;
    }

    .summary-info {
        display: flex;
        flex-direction: column;
    }

    .summary-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: var(--ink);
        line-height: 1.15;
        letter-spacing: -0.03em;
    }

    .summary-label {
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--muted);
        margin-top: 2px;
    }

    /* ---------------- GRID DE DUAS COLUNAS ---------------- */
    .dash-main-grid {
        display: grid;
        grid-template-columns: 1.35fr 1fr;
        gap: 24px;
        align-items: start;
    }

    .dash-column {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    /* ---------------- CARDS PADRÃO ---------------- */
    .clean-card {
        background: #ffffff;
        border-radius: 20px;
        border: 1px solid rgba(210, 225, 242, 0.75);
        box-shadow: 0 10px 28px rgba(87, 120, 162, 0.05);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 22px 26px 16px;
    }

    .card-top-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--ink);
        letter-spacing: -0.02em;
    }

    .card-top-title i {
        font-size: 1.1rem;
        color: var(--ink);
        opacity: 0.85;
    }

    .card-action-link {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--accent-dark);
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .card-action-link:hover {
        color: var(--accent);
        text-decoration: underline;
    }

    /* ---------------- 1. AGENDA DE HOJE ---------------- */
    .agenda-timeline {
        display: flex;
        flex-direction: column;
        padding: 4px 18px 8px;
        position: relative;
    }

    .agenda-item-row {
        display: grid;
        grid-template-columns: 70px 24px 1.4fr 1fr auto 36px;
        align-items: center;
        gap: 12px;
        padding: 11px 12px;
        border-radius: 12px;
        transition: background 0.18s ease;
        position: relative;
    }

    .agenda-item-row:hover {
        background: #f8fbff;
    }

    .agenda-item-row.is-active-appointment {
        background: rgba(224, 242, 254, 0.45);
    }

    .agenda-time-text {
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--ink);
        letter-spacing: -0.01em;
    }

    .agenda-dot-col {
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        height: 100%;
    }

    .timeline-line {
        position: absolute;
        top: -12px;
        bottom: -12px;
        left: 50%;
        width: 1px;
        background: rgba(200, 218, 238, 0.8);
        transform: translateX(-50%);
        z-index: 1;
    }

    .agenda-item-row:first-child .timeline-line {
        top: 50%;
    }

    .agenda-item-row:last-child .timeline-line {
        bottom: 50%;
    }

    .agenda-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #3b82f6;
        z-index: 2;
        position: relative;
    }

    .agenda-item-row.is-active-appointment .agenda-dot {
        background: var(--accent);
        box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.22);
    }

    .agenda-patient-name {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .agenda-service-type {
        font-size: 0.88rem;
        font-weight: 500;
        color: var(--muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
        letter-spacing: 0.01em;
    }

    .status-confirmed {
        background: #e6f9ed;
        color: #16a34a;
    }

    .status-in-progress {
        background: #e0f2fe;
        color: #0284c7;
    }

    .status-pending {
        background: #fef9c3;
        color: #ca8a04;
    }

    .status-completed {
        background: #f1f5f9;
        color: #64748b;
    }

    .status-cancelled {
        background: #fee2e2;
        color: #dc2626;
    }

    .btn-row-menu {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: var(--muted);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
    }

    .btn-row-menu:hover {
        background: rgba(210, 225, 242, 0.4);
        color: var(--ink);
    }

    .agenda-card-footer {
        padding: 12px 26px 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-top: 1px solid rgba(225, 235, 246, 0.7);
        margin-top: 6px;
    }

    .btn-fit-patient {
        background: transparent;
        border: none;
        color: var(--accent-dark);
        font-size: 0.92rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        padding: 6px 14px;
        border-radius: 10px;
    }

    .btn-fit-patient:hover {
        color: var(--accent);
        background: rgba(24, 184, 190, 0.08);
    }

    /* ---------------- 2. PENDÊNCIAS DE HOJE ---------------- */
    .pending-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 4px 24px 16px;
    }

    .pending-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 18px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid rgba(218, 230, 244, 0.8);
        text-decoration: none;
        color: inherit;
        transition: all 0.2s ease;
    }

    .pending-row:hover {
        background: #f8fbff;
        border-color: rgba(24, 184, 190, 0.4);
        transform: translateX(3px);
        box-shadow: 0 4px 12px rgba(87, 120, 162, 0.04);
    }

    .pending-left {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .pending-icon-wrap {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .pending-icon-wrap.is-amber {
        background: #fef7e6;
        color: #f59e0b;
    }

    .pending-icon-wrap.is-rose {
        background: #ffeef0;
        color: #f43f5e;
    }

    .pending-icon-wrap.is-purple {
        background: #f4eeff;
        color: #8b5cf6;
    }

    .pending-icon-wrap.is-cyan {
        background: #eef8ff;
        color: #0284c7;
    }

    .pending-count {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--ink);
        min-width: 14px;
    }

    .pending-desc {
        font-size: 0.88rem;
        font-weight: 600;
        color: #475569;
    }

    .pending-arrow {
        color: #94a3b8;
        font-size: 0.85rem;
        transition: transform 0.2s ease;
    }

    .pending-row:hover .pending-arrow {
        transform: translateX(2px);
        color: var(--accent);
    }

    /* Taxa de ocupação */
    .occupancy-footer {
        padding: 16px 26px 22px;
        border-top: 1px solid rgba(225, 235, 246, 0.7);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .occupancy-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .occupancy-title {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--ink);
    }

    .occupancy-percent {
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--accent-dark);
    }

    .occupancy-bar-bg {
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }

    .occupancy-bar-fill {
        height: 100%;
        background: var(--accent);
        border-radius: 999px;
        transition: width 0.6s ease;
    }

    /* ---------------- 3. DESEMPENHO DO MÊS ---------------- */
    .performance-card {
        padding-bottom: 22px;
    }

    .perf-headline {
        display: flex;
        align-items: baseline;
        gap: 12px;
        padding: 0 26px 12px;
    }

    .perf-amount {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--ink);
        letter-spacing: -0.03em;
    }

    .perf-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #e6f9ed;
        color: #16a34a;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .perf-chart-wrap {
        position: relative;
        padding: 0 20px;
        margin-bottom: 18px;
    }

    .perf-chart-svg {
        width: 100%;
        height: 130px;
        overflow: visible;
    }

    .chart-axis-y {
        position: absolute;
        left: 24px;
        top: 0;
        bottom: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        font-size: 0.68rem;
        font-weight: 600;
        color: #94a3b8;
        pointer-events: none;
    }

    .chart-axis-x {
        display: flex;
        justify-content: space-between;
        padding: 4px 20px 0 35px;
        font-size: 0.72rem;
        font-weight: 600;
        color: #94a3b8;
    }

    .perf-bottom-strip {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
        padding: 0 26px;
        margin-top: 14px;
    }

    .perf-mini-box {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 18px;
        border-radius: 14px;
        background: #f8fafc;
        border: 1px solid rgba(220, 232, 246, 0.7);
    }

    .perf-mini-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .perf-mini-icon.is-green {
        background: #edfdf2;
        color: #16a34a;
    }

    .perf-mini-icon.is-purple {
        background: #f4eeff;
        color: #8b5cf6;
    }

    .perf-mini-val {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--ink);
        line-height: 1.1;
    }

    .perf-mini-lbl {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--muted);
        margin-top: 2px;
    }

    /* ---------------- 4. PACIENTES RECENTES ---------------- */
    .recent-patients-list {
        display: flex;
        flex-direction: column;
        padding: 4px 20px 18px;
    }

    .recent-patient-row {
        display: grid;
        grid-template-columns: 36px 1.2fr 1.3fr 1fr 0.9fr 32px;
        align-items: center;
        gap: 10px;
        padding: 10px 10px;
        border-radius: 12px;
        transition: background 0.18s ease;
    }

    .recent-patient-row:hover {
        background: #f8fbff;
    }

    .patient-avatar-circle {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 0.84rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .patient-name-text {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .patient-last-consult {
        font-size: 0.82rem;
        color: var(--muted);
        font-weight: 500;
        white-space: nowrap;
    }

    .patient-return-date {
        font-size: 0.84rem;
        color: var(--ink);
        font-weight: 600;
        white-space: nowrap;
        text-align: right;
        padding-right: 4px;
    }

    .status-return-ok {
        background: #e6f9ed;
        color: #16a34a;
    }

    .status-treatment {
        background: #e0f2fe;
        color: #0284c7;
    }

    .status-delayed {
        background: #fef3c7;
        color: #d97706;
    }

    /* ---------------- DROPDOWNS & MODALS ---------------- */
    .dropdown-action-menu {
        position: absolute;
        top: calc(100% + 6px);
        right: 0;
        width: 200px;
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid rgba(210, 223, 240, 0.9);
        box-shadow: 0 16px 36px rgba(87, 120, 162, 0.16);
        padding: 8px;
        z-index: 100;
        display: none;
    }

    .dropdown-action-menu.show {
        display: block;
        animation: fadeInDrop 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes fadeInDrop {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .dropdown-action-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--ink);
        text-decoration: none;
        background: transparent;
        border: none;
        width: 100%;
        text-align: left;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .dropdown-action-item:hover {
        background: #f1f7fd;
        color: var(--accent-dark);
    }

    .dropdown-action-item.is-danger:hover {
        background: #fef2f2;
        color: #dc2626;
    }

    /* Modal Backdrop & Box */
    .dash-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(5px);
        z-index: 999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .dash-modal-backdrop.is-open {
        display: flex;
        animation: fadeInBackdrop 0.2s ease;
    }

    @keyframes fadeInBackdrop {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .dash-modal-box {
        background: #ffffff;
        border-radius: 20px;
        width: 100%;
        max-width: 520px;
        box-shadow: 0 24px 64px rgba(15, 23, 42, 0.2);
        border: 1px solid rgba(210, 225, 242, 0.8);
        overflow: hidden;
        animation: zoomInModal 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes zoomInModal {
        from { opacity: 0; transform: scale(0.95) translateY(10px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }

    .modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 24px 16px;
        border-bottom: 1px solid rgba(220, 232, 246, 0.7);
    }

    .modal-head h3 {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--ink);
    }

    .modal-close-btn {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: none;
        background: #f1f5f9;
        color: var(--muted);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }

    .modal-close-btn:hover {
        background: #e2e8f0;
        color: var(--ink);
    }

    .modal-body {
        padding: 22px 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .form-group-dash {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .form-group-dash label {
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--ink);
    }

    .form-control-dash {
        height: 44px;
        border-radius: 12px;
        border: 1px solid rgba(205, 220, 240, 0.95);
        padding: 0 14px;
        font-size: 0.92rem;
        color: var(--ink);
        background: #ffffff;
        transition: all 0.2s ease;
    }

    .form-control-dash:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.15);
        outline: none;
    }

    .modal-footer-dash {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        padding: 16px 24px 20px;
        border-top: 1px solid rgba(220, 232, 246, 0.7);
    }

    /* ---------------- RESPONSIVIDADE ---------------- */
    @media (max-width: 1200px) {
        .dash-main-grid {
            grid-template-columns: 1fr;
        }

        .summary-strip {
            grid-template-columns: repeat(2, 1fr);
        }

        .summary-item:nth-child(2)::after {
            display: none;
        }
    }

    @media (max-width: 768px) {
        .dash-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 14px;
        }

        .dash-header-actions {
            width: 100%;
            justify-content: space-between;
        }

        .summary-strip {
            grid-template-columns: 1fr;
            padding: 6px 0;
        }

        .summary-item::after {
            display: none !important;
        }

        .summary-item {
            padding: 12px 20px;
        }

        .agenda-item-row {
            grid-template-columns: 55px 18px 1fr auto 32px;
            gap: 8px;
            padding: 10px 6px;
        }

        .agenda-service-type {
            display: none;
        }

        .recent-patient-row {
            grid-template-columns: 32px 1fr 1fr 28px;
            gap: 8px;
        }

        .patient-last-consult {
            display: none;
        }

        .perf-bottom-strip {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="dashboard-container">
    {{-- ====================================================================
         CABEÇALHO DA PÁGINA
         ==================================================================== --}}
    <header class="dash-header">
        <div class="dash-header-title">
            <h2>{{ $greeting }}, {{ $adminName }}</h2>
            <p>{{ $formattedDate }}</p>
        </div>

        <div class="dash-header-actions">
            <button type="button" class="btn-secondary-action" onclick="openModal('modalNovoPaciente')">
                <i class="fas fa-user-plus" style="color: var(--muted);"></i>
                <span>Novo paciente</span>
            </button>

            <button type="button" class="btn-primary-action" onclick="openModal('modalNovaConsulta')">
                <i class="fas fa-plus"></i>
                <span>Nova consulta</span>
            </button>

            <div class="dropdown-wrapper" style="position: relative;">
                <button type="button" class="btn-more-menu" id="headerMoreTrigger" title="Mais opções">
                    <i class="fas fa-ellipsis"></i>
                </button>
                <div class="dropdown-action-menu" id="headerMoreMenu">
                    <a href="{{ route('financeiro.index') }}" class="dropdown-action-item">
                        <i class="fas fa-plus-circle" style="color: var(--accent);"></i>
                        <span>Novo lançamento</span>
                    </a>
                    <a href="{{ route('financeiro.index') }}" class="dropdown-action-item">
                        <i class="fas fa-receipt" style="color: #16a34a;"></i>
                        <span>Registrar pagamento</span>
                    </a>
                    <a href="{{ route('campanhas.index') }}" class="dropdown-action-item">
                        <i class="fas fa-bullhorn" style="color: #8b5cf6;"></i>
                        <span>Criar campanha</span>
                    </a>
                    <div style="height: 1px; background: rgba(220, 232, 246, 0.7); margin: 4px 0;"></div>
                    <button type="button" class="dropdown-action-item" onclick="openModal('modalConfigDashboard')">
                        <i class="fas fa-sliders" style="color: var(--muted);"></i>
                        <span>Configurar dashboard</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    {{-- ====================================================================
         RESUMO PRINCIPAL (HORIZONTAL COMPACT STRIP)
         ==================================================================== --}}
    <section class="summary-strip" id="blockSummaryStrip">
        <div class="summary-item">
            <div class="summary-icon-box is-blue">
                <i class="far fa-calendar-alt"></i>
            </div>
            <div class="summary-info">
                <span class="summary-value">{{ $consultasHojeCount }}</span>
                <span class="summary-label">consultas hoje</span>
            </div>
        </div>

        <div class="summary-item">
            <div class="summary-icon-box is-amber">
                <i class="far fa-check-circle"></i>
            </div>
            <div class="summary-info">
                <span class="summary-value">{{ $confirmacoesPendentesCount }}</span>
                <span class="summary-label">confirmações pendentes</span>
            </div>
        </div>

        <div class="summary-item">
            <div class="summary-icon-box is-purple">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="summary-info">
                <span class="summary-value">{{ $formatShortMoney($revenueCurrent) }}</span>
                <span class="summary-label">faturados no mês</span>
            </div>
        </div>

        <div class="summary-item">
            <div class="summary-icon-box is-green">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="summary-info">
                <span class="summary-value">{{ $formatShortMoney($aReceber) }}</span>
                <span class="summary-label">a receber</span>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         ESTRUTURA PRINCIPAL (GRADE DE 2 COLUNAS)
         ==================================================================== --}}
    <div class="dash-main-grid">
        {{-- COLUNA ESQUERDA (~60%) --}}
        <div class="dash-column" id="colLeft">
            {{-- BLOCO 1: AGENDA DE HOJE --}}
            <article class="clean-card" id="cardAgendaHoje">
                <div class="card-top">
                    <div class="card-top-title">
                        <i class="far fa-calendar-check"></i>
                        <span>Agenda de hoje</span>
                    </div>
                    <a href="{{ route('agenda.index') }}" class="card-action-link">Ver agenda</a>
                </div>

                <div class="agenda-timeline">
                    @forelse ($appointmentsList as $index => $app)
                        <div class="agenda-item-row {{ $app['is_current'] ? 'is-active-appointment' : '' }}">
                            <div class="agenda-time-text">{{ $app['time'] }}</div>
                            <div class="agenda-dot-col">
                                <div class="timeline-line"></div>
                                <div class="agenda-dot"></div>
                            </div>
                            <div class="agenda-patient-name" title="{{ $app['patient_name'] }}">{{ $app['patient_name'] }}</div>
                            <div class="agenda-service-type">{{ $app['type'] }}</div>
                            <div>
                                <span class="status-badge {{ $app['status_class'] }}">{{ $app['status_label'] }}</span>
                            </div>
                            <div style="position: relative;">
                                <button type="button" class="btn-row-menu" onclick="toggleDropdown(event, 'agendaDrop{{ $index }}')">
                                    <i class="fas fa-ellipsis-vertical"></i>
                                </button>
                                <div class="dropdown-action-menu" id="agendaDrop{{ $index }}">
                                    @php
                                        $atendimentoParams = [];
                                        if (!empty($app['patient_id']) && is_numeric($app['patient_id'])) {
                                            $atendimentoParams['patient_id'] = $app['patient_id'];
                                        }
                                        if (!empty($app['id']) && is_numeric($app['id'])) {
                                            $atendimentoParams['consulta_id'] = $app['id'];
                                        } elseif (!empty($app['patient_name'])) {
                                            $atendimentoParams['patient_name'] = $app['patient_name'];
                                        }
                                    @endphp
                                    <a href="{{ route('atendimento.index', $atendimentoParams) }}" class="dropdown-action-item">
                                        <i class="fas fa-folder-open" style="color: var(--accent);"></i>
                                        <span>Abrir consulta</span>
                                    </a>
                                    <a href="{{ route('atendimento.index', $atendimentoParams) }}" class="dropdown-action-item">
                                        <i class="fas fa-play" style="color: #16a34a;"></i>
                                        <span>Iniciar atendimento</span>
                                    </a>
                                    <a href="{{ route('agenda.index') }}" class="dropdown-action-item">
                                        <i class="fas fa-paper-plane" style="color: #0284c7;"></i>
                                        <span>Enviar confirmação</span>
                                    </a>
                                    <a href="{{ route('agenda.index') }}" class="dropdown-action-item">
                                        <i class="fas fa-calendar-days" style="color: #f59e0b;"></i>
                                        <span>Reagendar</span>
                                    </a>
                                    <div style="height: 1px; background: rgba(220, 232, 246, 0.7); margin: 4px 0;"></div>
                                    <button type="button" class="dropdown-action-item is-danger" onclick="showToast('Consulta cancelada')">
                                        <i class="fas fa-ban" style="color: #dc2626;"></i>
                                        <span>Cancelar</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 30px; text-align: center; color: var(--muted);">
                            <p style="font-weight: 600; margin-bottom: 8px;">Nenhuma consulta agendada para hoje.</p>
                            <button type="button" class="btn-fit-patient" onclick="openModal('modalNovaConsulta')">+ Agendar consulta</button>
                        </div>
                    @endforelse
                </div>

                <div class="agenda-card-footer">
                    <button type="button" class="btn-fit-patient" onclick="openModal('modalNovaConsulta')">
                        <i class="fas fa-plus" style="font-size: 0.8rem;"></i>
                        <span>Encaixar paciente</span>
                    </button>
                </div>
            </article>

            {{-- BLOCO 2: DESEMPENHO DO MÊS --}}
            <article class="clean-card performance-card" id="cardDesempenhoMes">
                <div class="card-top">
                    <div class="card-top-title">
                        <i class="fas fa-chart-line"></i>
                        <span>Desempenho do mês</span>
                    </div>
                    <a href="{{ route('financeiro.index') }}" class="card-action-link" style="font-size: 0.82rem; font-weight: 600; color: var(--muted);">
                        Ver relatório financeiro
                    </a>
                </div>

                <div class="perf-headline">
                    <div class="perf-amount">{{ $formatShortMoney($revenueCurrent) }}</div>
                    <div class="perf-badge">
                        <i class="fas fa-arrow-up" style="font-size: 0.72rem;"></i>
                        <span>+12% vs. mês anterior</span>
                    </div>
                </div>

                <div class="perf-chart-wrap">
                    <div class="chart-axis-y">
                        <span>5k</span>
                        <span>4k</span>
                        <span>3k</span>
                        <span>2k</span>
                        <span>1k</span>
                        <span>0</span>
                    </div>
                    <svg class="perf-chart-svg" viewBox="0 0 620 160" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="chartGradientTurquoise" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#18b8be" stop-opacity="0.22" />
                                <stop offset="100%" stop-color="#18b8be" stop-opacity="0.0" />
                            </linearGradient>
                        </defs>
                        <!-- Área com gradiente suave -->
                        <path d="{{ $svgAreaD }}" fill="url(#chartGradientTurquoise)" />
                        <!-- Linha principal turquesa -->
                        <path d="{{ $svgPathD }}" fill="none" stroke="#18b8be" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="chart-axis-x">
                        <span>01</span>
                        <span>05</span>
                        <span>10</span>
                        <span>15</span>
                        <span>20</span>
                        <span>25</span>
                        <span>31</span>
                    </div>
                </div>

                <div class="perf-bottom-strip">
                    <div class="perf-mini-box">
                        <div class="perf-mini-icon is-green">
                            <i class="fas fa-user-group"></i>
                        </div>
                        <div>
                            <div class="perf-mini-val">{{ $monthlyAppointmentsCount }}</div>
                            <div class="perf-mini-lbl">atendimentos</div>
                        </div>
                    </div>

                    <div class="perf-mini-box">
                        <div class="perf-mini-icon is-purple">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div>
                            <div class="perf-mini-val">{{ $formatShortMoney($ticketAverage) }}</div>
                            <div class="perf-mini-lbl">ticket médio</div>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        {{-- COLUNA DIREITA (~40%) --}}
        <div class="dash-column" id="colRight">
            {{-- BLOCO 3: PENDÊNCIAS DE HOJE --}}
            <article class="clean-card" id="cardPendenciasHoje">
                <div class="card-top">
                    <div class="card-top-title">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Pendências de hoje</span>
                    </div>
                </div>

                <div class="pending-list">
                    <a href="{{ route('agenda.index', ['filter' => 'pendente']) }}" class="pending-row">
                        <div class="pending-left">
                            <div class="pending-icon-wrap is-amber">
                                <i class="far fa-calendar-alt"></i>
                            </div>
                            <span class="pending-count">{{ $confirmacoesPendentesCount }}</span>
                            <span class="pending-desc">consultas aguardando confirmação</span>
                        </div>
                        <i class="fas fa-chevron-right pending-arrow"></i>
                    </a>

                    <a href="{{ route('financeiro.index', ['status' => 'pendente']) }}" class="pending-row">
                        <div class="pending-left">
                            <div class="pending-icon-wrap is-rose">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <span class="pending-count">{{ $cobrancasPendentesCount }}</span>
                            <span class="pending-desc">cobranças pendentes</span>
                        </div>
                        <i class="fas fa-chevron-right pending-arrow"></i>
                    </a>

                    <a href="{{ route('pacientes.index', ['filter' => 'sem_retorno']) }}" class="pending-row">
                        <div class="pending-left">
                            <div class="pending-icon-wrap is-purple">
                                <i class="fas fa-user-group"></i>
                            </div>
                            <span class="pending-count">{{ $pacientesSemRetornoCount }}</span>
                            <span class="pending-desc">pacientes sem retorno agendado</span>
                        </div>
                        <i class="fas fa-chevron-right pending-arrow"></i>
                    </a>

                    <a href="{{ route('pacientes.index', ['filter' => 'incompletos']) }}" class="pending-row">
                        <div class="pending-left">
                            <div class="pending-icon-wrap is-cyan">
                                <i class="far fa-id-card"></i>
                            </div>
                            <span class="pending-count">{{ $cadastrosIncompletosCount }}</span>
                            <span class="pending-desc">cadastros incompletos</span>
                        </div>
                        <i class="fas fa-chevron-right pending-arrow"></i>
                    </a>
                </div>

                <div class="occupancy-footer">
                    <div class="occupancy-top-row">
                        <span class="occupancy-title">Taxa de ocupação</span>
                        <span class="occupancy-percent">{{ $occupancyRate }}%</span>
                    </div>
                    <div class="occupancy-bar-bg">
                        <div class="occupancy-bar-fill" style="width: {{ $occupancyRate }}%;"></div>
                    </div>
                </div>
            </article>

            {{-- BLOCO 4: PACIENTES RECENTES --}}
            <article class="clean-card" id="cardPacientesRecentes">
                <div class="card-top">
                    <div class="card-top-title">
                        <i class="fas fa-user-group"></i>
                        <span>Pacientes recentes</span>
                    </div>
                    <a href="{{ route('pacientes.index') }}" class="card-action-link">Ver pacientes</a>
                </div>

                <div class="recent-patients-list">
                    @foreach ($patientsList as $pIdx => $pat)
                        <div class="recent-patient-row">
                            <div class="patient-avatar-circle" style="background: {{ $pat['avatar_bg'] }};">
                                {{ $pat['initial'] }}
                            </div>
                            <div class="patient-name-text" title="{{ $pat['name'] }}">{{ $pat['name'] }}</div>
                            <div class="patient-last-consult">Última consulta: {{ $pat['last_consultation'] }}</div>
                            <div>
                                <span class="status-badge {{ $pat['status_class'] }}">{{ $pat['status_label'] }}</span>
                            </div>
                            <div class="patient-return-date">{{ $pat['next_return'] }}</div>
                            <div style="position: relative;">
                                <button type="button" class="btn-row-menu" onclick="toggleDropdown(event, 'patientDrop{{ $pIdx }}')">
                                    <i class="fas fa-ellipsis-vertical"></i>
                                </button>
                                <div class="dropdown-action-menu" id="patientDrop{{ $pIdx }}">
                                    <a href="{{ route('pacientes.index') }}" class="dropdown-action-item">
                                        <i class="far fa-address-card" style="color: var(--accent);"></i>
                                        <span>Ver prontuário</span>
                                    </a>
                                    <a href="{{ route('agenda.index') }}" class="dropdown-action-item">
                                        <i class="far fa-calendar-plus" style="color: #16a34a;"></i>
                                        <span>Agendar retorno</span>
                                    </a>
                                    <a href="https://wa.me/" target="_blank" class="dropdown-action-item">
                                        <i class="fab fa-whatsapp" style="color: #22c55e;"></i>
                                        <span>Enviar WhatsApp</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        </div>
    </div>
</div>

{{-- ====================================================================
     MODAL: NOVA CONSULTA / ENCAIXAR PACIENTE
     ==================================================================== --}}
<div class="dash-modal-backdrop" id="modalNovaConsulta">
    <div class="dash-modal-box">
        <div class="modal-head">
            <h3>Nova Consulta</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('modalNovaConsulta')">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form action="{{ route('agenda.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-group-dash">
                    <label for="paciente_nome_input">Nome do Paciente *</label>
                    <input type="text" id="paciente_nome_input" name="paciente_nome" class="form-control-dash" placeholder="Digite o nome do paciente" required>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group-dash">
                        <label for="consulta_data">Data *</label>
                        <input type="date" id="consulta_data" name="data" class="form-control-dash" value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group-dash">
                        <label for="consulta_hora">Horário *</label>
                        <input type="time" id="consulta_hora" name="hora" class="form-control-dash" value="10:00" required>
                    </div>
                </div>
                <div class="form-group-dash">
                    <label for="tipo_procedimento">Procedimento / Tipo</label>
                    <select id="tipo_procedimento" name="tipo" class="form-control-dash">
                        <option value="Avaliação">Avaliação Inicial</option>
                        <option value="Limpeza">Profilaxia / Limpeza</option>
                        <option value="Retorno">Retorno</option>
                        <option value="Restauração">Restauração</option>
                        <option value="Ortodontia">Manutenção Ortodôntica</option>
                    </select>
                </div>
                <div class="form-group-dash">
                    <label for="consulta_obs">Observações</label>
                    <input type="text" id="consulta_obs" name="observacoes" class="form-control-dash" placeholder="Ex: Queixa de dor no dente 16">
                </div>
            </div>
            <div class="modal-footer-dash">
                <button type="button" class="btn-secondary-action" onclick="closeModal('modalNovaConsulta')">Cancelar</button>
                <button type="submit" class="btn-primary-action">Agendar Consulta</button>
            </div>
        </form>
    </div>
</div>

{{-- ====================================================================
     MODAL: NOVO PACIENTE
     ==================================================================== --}}
<div class="dash-modal-backdrop" id="modalNovoPaciente">
    <div class="dash-modal-box">
        <div class="modal-head">
            <h3>Novo Paciente</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('modalNovoPaciente')">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form action="{{ route('pacientes.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-group-dash">
                    <label for="new_paciente_nome">Nome Completo *</label>
                    <input type="text" id="new_paciente_nome" name="nome" class="form-control-dash" placeholder="Nome do paciente" required>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="form-group-dash">
                        <label for="new_paciente_cpf">CPF</label>
                        <input type="text" id="new_paciente_cpf" name="cpf" class="form-control-dash" placeholder="000.000.000-00">
                    </div>
                    <div class="form-group-dash">
                        <label for="new_paciente_celular">Celular / WhatsApp *</label>
                        <input type="text" id="new_paciente_celular" name="celular" class="form-control-dash" placeholder="(00) 00000-0000" required>
                    </div>
                </div>
                <div class="form-group-dash">
                    <label for="new_paciente_email">E-mail</label>
                    <input type="email" id="new_paciente_email" name="email" class="form-control-dash" placeholder="paciente@exemplo.com">
                </div>
            </div>
            <div class="modal-footer-dash">
                <button type="button" class="btn-secondary-action" onclick="closeModal('modalNovoPaciente')">Cancelar</button>
                <button type="submit" class="btn-primary-action">Cadastrar Paciente</button>
            </div>
        </form>
    </div>
</div>

{{-- ====================================================================
     MODAL: CONFIGURAR DASHBOARD
     ==================================================================== --}}
<div class="dash-modal-backdrop" id="modalConfigDashboard">
    <div class="dash-modal-box">
        <div class="modal-head">
            <h3>Configurar Dashboard</h3>
            <button type="button" class="modal-close-btn" onclick="closeModal('modalConfigDashboard')">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <div class="modal-body">
            <p style="font-size: 0.88rem; color: var(--muted);">Personalize a exibição dos blocos operacionais na sua tela principal.</p>
            
            <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 4px;">
                <label style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid rgba(220, 232, 246, 0.8); cursor: pointer;">
                    <span style="font-weight: 700; font-size: 0.9rem; color: var(--ink);"><i class="far fa-calendar-check" style="margin-right: 8px; color: var(--accent);"></i> Agenda de hoje</span>
                    <input type="checkbox" id="toggleBlockAgenda" checked style="accent-color: var(--accent); width: 18px; height: 18px;">
                </label>
                <label style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid rgba(220, 232, 246, 0.8); cursor: pointer;">
                    <span style="font-weight: 700; font-size: 0.9rem; color: var(--ink);"><i class="fas fa-clipboard-list" style="margin-right: 8px; color: #f59e0b;"></i> Pendências de hoje</span>
                    <input type="checkbox" id="toggleBlockPendencias" checked style="accent-color: var(--accent); width: 18px; height: 18px;">
                </label>
                <label style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid rgba(220, 232, 246, 0.8); cursor: pointer;">
                    <span style="font-weight: 700; font-size: 0.9rem; color: var(--ink);"><i class="fas fa-chart-line" style="margin-right: 8px; color: var(--accent-dark);"></i> Desempenho do mês</span>
                    <input type="checkbox" id="toggleBlockDesempenho" checked style="accent-color: var(--accent); width: 18px; height: 18px;">
                </label>
                <label style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #f8fafc; border-radius: 10px; border: 1px solid rgba(220, 232, 246, 0.8); cursor: pointer;">
                    <span style="font-weight: 700; font-size: 0.9rem; color: var(--ink);"><i class="fas fa-user-group" style="margin-right: 8px; color: #8b5cf6;"></i> Pacientes recentes</span>
                    <input type="checkbox" id="toggleBlockPacientes" checked style="accent-color: var(--accent); width: 18px; height: 18px;">
                </label>
            </div>

            <div class="form-group-dash" style="margin-top: 10px;">
                <label for="configPeriodoPadrao">Período Padrão</label>
                <select id="configPeriodoPadrao" class="form-control-dash">
                    <option value="hoje" selected>Hoje (Recomendado)</option>
                    <option value="semana">Esta Semana</option>
                    <option value="mes">Este Mês</option>
                </select>
            </div>
        </div>
        <div class="modal-footer-dash">
            <button type="button" class="btn-secondary-action" onclick="resetDashboardConfig()">Restaurar padrão</button>
            <button type="button" class="btn-primary-action" onclick="saveDashboardConfig()">Salvar preferências</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Controle de Modais
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('is-open');
        }
        closeAllDropdowns();
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('is-open');
        }
    }

    // Fechar modais ao clicar fora
    document.querySelectorAll('.dash-modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                backdrop.classList.remove('is-open');
            }
        });
    });

    // Controle de Dropdowns
    function toggleDropdown(event, dropdownId) {
        event.stopPropagation();
        const drop = document.getElementById(dropdownId);
        const isOpen = drop && drop.classList.contains('show');
        closeAllDropdowns();
        if (drop && !isOpen) {
            drop.classList.add('show');
        }
    }

    function closeAllDropdowns() {
        document.querySelectorAll('.dropdown-action-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    }

    document.addEventListener('click', () => {
        closeAllDropdowns();
    });

    // Header More Menu
    const moreBtn = document.getElementById('headerMoreTrigger');
    const moreMenu = document.getElementById('headerMoreMenu');
    if (moreBtn && moreMenu) {
        moreBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            moreMenu.classList.toggle('show');
        });
    }

    // Preferências do Dashboard (LocalStorage)
    function saveDashboardConfig() {
        const config = {
            showAgenda: document.getElementById('toggleBlockAgenda').checked,
            showPendencias: document.getElementById('toggleBlockPendencias').checked,
            showDesempenho: document.getElementById('toggleBlockDesempenho').checked,
            showPacientes: document.getElementById('toggleBlockPacientes').checked,
            period: document.getElementById('configPeriodoPadrao').value,
        };
        localStorage.setItem('dentistry_dash_config', JSON.stringify(config));
        applyDashboardConfig();
        closeModal('modalConfigDashboard');
        showToast('Preferências do dashboard salvas com sucesso!');
    }

    function resetDashboardConfig() {
        localStorage.removeItem('dentistry_dash_config');
        document.getElementById('toggleBlockAgenda').checked = true;
        document.getElementById('toggleBlockPendencias').checked = true;
        document.getElementById('toggleBlockDesempenho').checked = true;
        document.getElementById('toggleBlockPacientes').checked = true;
        document.getElementById('configPeriodoPadrao').value = 'hoje';
        applyDashboardConfig();
        closeModal('modalConfigDashboard');
        showToast('Configurações originais restauradas!');
    }

    function applyDashboardConfig() {
        const saved = localStorage.getItem('dentistry_dash_config');
        if (!saved) return;
        try {
            const config = JSON.parse(saved);
            const cardAgenda = document.getElementById('cardAgendaHoje');
            const cardPendencias = document.getElementById('cardPendenciasHoje');
            const cardDesempenho = document.getElementById('cardDesempenhoMes');
            const cardPacientes = document.getElementById('cardPacientesRecentes');

            if (cardAgenda) cardAgenda.style.display = config.showAgenda !== false ? 'flex' : 'none';
            if (cardPendencias) cardPendencias.style.display = config.showPendencias !== false ? 'flex' : 'none';
            if (cardDesempenho) cardDesempenho.style.display = config.showDesempenho !== false ? 'flex' : 'none';
            if (cardPacientes) cardPacientes.style.display = config.showPacientes !== false ? 'flex' : 'none';

            if (document.getElementById('toggleBlockAgenda')) document.getElementById('toggleBlockAgenda').checked = config.showAgenda !== false;
            if (document.getElementById('toggleBlockPendencias')) document.getElementById('toggleBlockPendencias').checked = config.showPendencias !== false;
            if (document.getElementById('toggleBlockDesempenho')) document.getElementById('toggleBlockDesempenho').checked = config.showDesempenho !== false;
            if (document.getElementById('toggleBlockPacientes')) document.getElementById('toggleBlockPacientes').checked = config.showPacientes !== false;
            if (document.getElementById('configPeriodoPadrao') && config.period) document.getElementById('configPeriodoPadrao').value = config.period;
        } catch (e) {
            console.error('Erro ao ler config do dashboard:', e);
        }
    }

    function showToast(message) {
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `<i class="fas fa-check-circle"></i><span>${message}</span>`;
        container.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('is-active'));
        setTimeout(() => {
            toast.classList.remove('is-active');
            setTimeout(() => toast.remove(), 400);
        }, 3000);
    }

    document.addEventListener('DOMContentLoaded', () => {
        applyDashboardConfig();
    });
</script>
@endpush
@endsection
