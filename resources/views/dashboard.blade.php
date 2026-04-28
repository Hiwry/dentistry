@extends('layouts.app')

@section('page-title', 'Dashboard')

@php
    $user = Auth::user();
    $tenantId = $user->tenant_id;
    $dateParam = request('date');
    $now = $dateParam ? \Illuminate\Support\Carbon::parse($dateParam) : now();
    $today = $now->copy()->startOfDay();
    $yesterday = $today->copy()->subDay();
    $tomorrow = $today->copy()->addDay();
    $monthStart = $now->copy()->startOfMonth();
    $monthEnd = $now->copy()->endOfMonth();
    $previousMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
    $previousMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();
    $firstName = explode(' ', trim($user->name))[0];
    $greeting = match (true) {
        now()->hour < 12 => 'Bom dia',
        now()->hour < 18 => 'Boa tarde',
        default => 'Boa noite',
    };
    $fullDate = ucfirst($today->copy()->locale('pt_BR')->translatedFormat('d \d\e F \d\e Y'));
    $todayLabel = ucfirst($today->copy()->locale('pt_BR')->translatedFormat('d \d\e F'));
    $monthLabel = ucfirst($monthStart->copy()->locale('pt_BR')->translatedFormat('F'));
    $formatMoney = fn ($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
    $trend = function ($current, $previous, $suffix) {
        if ($previous <= 0) {
            if ($current <= 0) {
                return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
            }

            return ['class' => 'positive', 'icon' => 'fa-arrow-up', 'label' => '+100% ' . $suffix];
        }

        $change = (($current - $previous) / $previous) * 100;

        if (abs($change) < 0.5) {
            return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
        }

        return [
            'class' => $change > 0 ? 'positive' : 'negative',
            'icon' => $change > 0 ? 'fa-arrow-up' : 'fa-arrow-down',
            'label' => ($change > 0 ? '+' : '-') . abs((int) round($change)) . '% ' . $suffix,
        ];
    };
    $statusMap = [
        'agendada' => ['label' => 'Agendada', 'class' => 'scheduled'],
        'confirmada' => ['label' => 'Confirmada', 'class' => 'confirmed'],
        'realizada' => ['label' => 'Realizada', 'class' => 'completed'],
        'cancelada' => ['label' => 'Cancelada', 'class' => 'cancelled'],
    ];

    $consultasHojeCollection = \App\Models\Consulta::with('paciente')
        ->where('tenant_id', $tenantId)
        ->whereDate('data_hora', $today)
        ->orderBy('data_hora')
        ->take(5)
        ->get();

    $consultasHojeCount = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereDate('data_hora', $today)
        ->count();
    $consultasOntemCount = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereDate('data_hora', $yesterday)
        ->count();
    $consultasTrend = $trend($consultasHojeCount, $consultasOntemCount, 'vs ontem');

    $patientsTotal = \App\Models\Paciente::where('tenant_id', $tenantId)->count();
    $patientsBeforeMonth = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->where('created_at', '<', $monthStart)
        ->count();
    $patientsTrend = $trend($patientsTotal, $patientsBeforeMonth, 'vs mês anterior');

    $revenueCurrent = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('tipo', 'entrada')
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->sum('valor');
    $revenuePrevious = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('tipo', 'entrada')
        ->whereBetween('created_at', [$previousMonthStart, $previousMonthEnd])
        ->sum('valor');
    $revenueTrend = $trend($revenueCurrent, $revenuePrevious, 'vs mês anterior');

    $monthConsultationsBase = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$monthStart, $monthEnd]);
    $previousMonthConsultationsBase = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$previousMonthStart, $previousMonthEnd]);
    $monthConsultationsTotal = (clone $monthConsultationsBase)->count();
    $confirmedMonthConsultations = (clone $monthConsultationsBase)
        ->whereIn('status', ['confirmada', 'realizada'])
        ->count();
    $previousMonthConsultationsTotal = (clone $previousMonthConsultationsBase)->count();
    $previousMonthConfirmed = (clone $previousMonthConsultationsBase)
        ->whereIn('status', ['confirmada', 'realizada'])
        ->count();
    $confirmationRate = $monthConsultationsTotal > 0 ? (int) round(($confirmedMonthConsultations / $monthConsultationsTotal) * 100) : 0;
    $previousConfirmationRate = $previousMonthConsultationsTotal > 0 ? (int) round(($previousMonthConfirmed / $previousMonthConsultationsTotal) * 100) : 0;
    $confirmationTrend = $trend($confirmationRate, $previousConfirmationRate, 'vs mês anterior');

    $monthTransactions = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('tipo', 'entrada')
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->get();
    $daysInMonth = $monthStart->daysInMonth;
    $dailyRevenue = collect(range(1, $daysInMonth))->map(function ($day) use ($monthTransactions) {
        return (float) $monthTransactions
            ->filter(fn ($transaction) => $transaction->created_at->day === $day)
            ->sum('valor');
    });
    $maxRevenue = max((float) $dailyRevenue->max(), 1);
    $chartWidth = 560;
    $chartHeight = 214;
    $chartPoints = $dailyRevenue->values()->map(function ($value, $index) use ($chartWidth, $chartHeight, $daysInMonth, $maxRevenue) {
        $x = $daysInMonth === 1 ? 24 : 24 + (($chartWidth - 48) * $index / ($daysInMonth - 1));
        $y = 18 + (($chartHeight - 56) * (1 - ($value / $maxRevenue)));

        return round($x, 2) . ',' . round($y, 2);
    })->implode(' ');
    $chartArea = '24,' . $chartHeight . ' ' . $chartPoints . ' ' . ($chartWidth - 24) . ',' . $chartHeight;
    $chartTicks = collect([1, min(8, $daysInMonth), min(15, $daysInMonth), min(22, $daysInMonth), $daysInMonth])->unique()->values();

    $newContacts = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->count();
    $newContactsPrevious = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->whereBetween('created_at', [$previousMonthStart, $previousMonthEnd])
        ->count();
    $newContactsTrend = $trend($newContacts, $newContactsPrevious, '');

    $contactedPatients = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$monthStart, $monthEnd])
        ->whereIn('status', ['confirmada', 'realizada'])
        ->distinct()
        ->count('paciente_id');
    $contactedPatientsPrevious = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$previousMonthStart, $previousMonthEnd])
        ->whereIn('status', ['confirmada', 'realizada'])
        ->distinct()
        ->count('paciente_id');
    $contactedPatientsTrend = $trend($contactedPatients, $contactedPatientsPrevious, '');

    $proposalCount = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->where('status', 'pendente')
        ->count();
    $proposalCountPrevious = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->whereBetween('created_at', [$previousMonthStart, $previousMonthEnd])
        ->where('status', 'pendente')
        ->count();
    $proposalTrend = $trend($proposalCount, $proposalCountPrevious, '');

    $awaitingDecisionCount = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$monthStart, $monthEnd])
        ->where('status', 'agendada')
        ->count();
    $awaitingDecisionPrevious = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$previousMonthStart, $previousMonthEnd])
        ->where('status', 'agendada')
        ->count();
    $awaitingDecisionTrend = $trend($awaitingDecisionCount, $awaitingDecisionPrevious, '');

    $convertedPatients = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->where('status', 'pago')
        ->distinct()
        ->count('paciente_id');
    $convertedPatientsPrevious = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->whereBetween('created_at', [$previousMonthStart, $previousMonthEnd])
        ->where('status', 'pago')
        ->distinct()
        ->count('paciente_id');
    $convertedPatientsTrend = $trend($convertedPatients, $convertedPatientsPrevious, '');

    $recentPatients = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->with(['consultas' => fn ($query) => $query->orderBy('data_hora')])
        ->latest()
        ->take(5)
        ->get();

    $pendingTransactionsCount = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('status', 'pendente')
        ->count();
    $pendingTransactionsTotal = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('status', 'pendente')
        ->sum('valor');
    $upcomingAppointmentsCount = \App\Models\Consulta::where('tenant_id', $tenantId)
        ->whereBetween('data_hora', [$today, $today->copy()->addDays(7)->endOfDay()])
        ->where('status', 'agendada')
        ->count();
    $inactivePatientsCount = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->whereDoesntHave('consultas', fn ($query) => $query->where('data_hora', '>=', $now->copy()->subDays(90)))
        ->count();
    $incompleteProfilesCount = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->where(function ($query) {
            $query->whereNull('email')->orWhereNull('cpf');
        })
        ->count();

    $paidTransactionsCount = \App\Models\Transacao::where('tenant_id', $tenantId)
        ->where('tipo', 'entrada')
        ->whereBetween('created_at', [$monthStart, $monthEnd])
        ->count();
    $ticketAverage = $paidTransactionsCount > 0 ? $revenueCurrent / $paidTransactionsCount : 0;

    $dailyCapacity = 16;
    $occupancyRate = min(100, (int) round(($consultasHojeCount / $dailyCapacity) * 100));
    $activePatients90d = \App\Models\Paciente::where('tenant_id', $tenantId)
        ->whereHas('consultas', fn ($query) => $query->where('data_hora', '>=', $now->copy()->subDays(90)))
        ->count();
    $retentionRate = $patientsTotal > 0 ? (int) round(($activePatients90d / $patientsTotal) * 100) : 0;
    $conversionRate = $newContacts > 0 ? (int) round(($convertedPatients / $newContacts) * 100) : 0;
    $occupancyTone = $occupancyRate >= 80 ? 'Ótimo' : ($occupancyRate >= 60 ? 'Bom' : 'Atenção');
    $retentionTone = $retentionRate >= 75 ? 'Saudável' : ($retentionRate >= 50 ? 'Em evolução' : 'Atenção');
@endphp

@push('styles')
<style>
    .dashboard-page {
        display: grid;
        gap: 26px;
    }

    .hero-panel,
    .metric-card,
    .dash-card {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.86);
        border: 1px solid rgba(201, 218, 238, 0.9);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
    }

    .hero-panel {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        padding: 32px 34px;
        position: relative;
        overflow: hidden;
    }

    .hero-panel::before {
        content: '';
        position: absolute;
        inset: auto -90px -110px auto;
        width: 260px;
        height: 260px;
        background: radial-gradient(circle, rgba(24, 184, 190, 0.1), transparent 70%);
        border-radius: 999px;
        pointer-events: none;
    }

    .hero-copy {
        position: relative;
        z-index: 1;
    }

    .hero-copy h2 {
        font-size: clamp(1.8rem, 3vw, 2.45rem);
        line-height: 1.04;
        letter-spacing: -0.05em;
        margin-bottom: 8px;
    }

    .hero-copy p {
        color: var(--muted);
        font-size: 0.97rem;
        line-height: 1.7;
    }

    .hero-copy i {
        color: #f59e0b;
        margin-left: 6px;
    }

    .hero-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 22px;
        position: relative;
        z-index: 1;
    }

    .hero-btn {
        height: 48px;
        padding: 0 20px;
        border-radius: 16px;
        border: 1px solid rgba(24, 184, 190, 0.24);
        background: rgba(255, 255, 255, 0.8);
        color: var(--accent-dark);
        font-size: 0.92rem;
        font-weight: 800;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.2s ease;
    }

    .hero-btn:hover {
        background: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 12px 24px rgba(24, 184, 190, 0.12);
        border-color: var(--accent);
    }

    .hero-btn.is-primary {
        background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: #ffffff;
        border: 0;
        box-shadow: 0 14px 28px rgba(24, 184, 190, 0.28);
    }

    .hero-btn.is-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 18px 36px rgba(24, 184, 190, 0.36);
    }

    .date-controls {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        gap: 12px;
        padding: 8px;
        border-radius: 20px;
        background: #ffffff;
        border: 1px solid rgba(210, 223, 240, 0.96);
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.8);
    }

    .date-nav-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1px solid rgba(214, 226, 241, 0.9);
        background: #ffffff;
        color: var(--muted);
        display: grid;
        place-items: center;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .date-nav-btn:hover {
        background: #f8fafc;
        color: var(--accent-dark);
        border-color: var(--accent);
    }

    .date-chip {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 0 16px;
        min-height: 38px;
        border-radius: 12px;
        background: #f6fbff;
        color: var(--ink);
        font-size: 0.94rem;
        font-weight: 700;
    }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 22px;
    }

    .metric-card {
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .metric-icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .metric-icon.is-teal {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
    }

    .metric-icon.is-blue {
        color: #3b82f6;
        background: rgba(59, 130, 246, 0.12);
    }

    .metric-icon.is-violet {
        color: #7c3aed;
        background: rgba(124, 58, 237, 0.11);
    }

    .metric-icon.is-green {
        color: var(--success);
        background: rgba(18, 161, 80, 0.11);
    }

    .metric-copy {
        min-width: 0;
    }

    .metric-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.84rem;
        margin-bottom: 6px;
    }

    .metric-copy strong {
        display: block;
        font-size: clamp(1.6rem, 2vw, 2.1rem);
        line-height: 1;
        letter-spacing: -0.05em;
        margin-bottom: 10px;
    }

    .metric-trend,
    .pipeline-trend,
    .quick-delta {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .metric-trend.positive,
    .pipeline-trend.positive,
    .quick-delta.positive {
        color: var(--success);
    }

    .metric-trend.negative,
    .pipeline-trend.negative,
    .quick-delta.negative {
        color: var(--danger);
    }

    .metric-trend.neutral,
    .pipeline-trend.neutral,
    .quick-delta.neutral {
        color: var(--muted);
    }

    .dashboard-grid {
        display: grid;
        grid-template-columns: 1.58fr 1.24fr 1fr;
        gap: 24px;
    }

    .dash-card {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .dash-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 28px 56px rgba(87, 120, 162, 0.16);
    }

    .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 22px 24px 16px;
    }

    .card-head h3 {
        font-size: 1.15rem;
        letter-spacing: -0.03em;
        font-weight: 800;
    }

    .card-head small {
        color: var(--muted);
        display: block;
        margin-top: 6px;
        font-size: 0.86rem;
    }

    .card-link {
        color: var(--accent-dark);
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .card-link:hover {
        text-decoration: underline;
    }

    .card-chip {
        min-height: 38px;
        padding: 0 14px;
        border-radius: 14px;
        border: 1px solid rgba(212, 224, 240, 0.96);
        background: #ffffff;
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 0.84rem;
        font-weight: 700;
    }

    .agenda-table,
    .patients-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .agenda-table thead th,
    .patients-table thead th {
        padding: 0 24px 14px;
        text-align: left;
        color: var(--muted);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .agenda-table td,
    .patients-table td {
        padding: 16px 24px;
        border-top: 1px solid rgba(223, 233, 244, 0.92);
        font-size: 0.92rem;
        color: var(--ink);
        vertical-align: middle;
    }

    .agenda-time {
        font-weight: 800;
        font-size: 0.96rem;
        width: 80px;
    }

    .patient-inline {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .patient-avatar,
    .patient-avatar-table {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        border-radius: 999px;
        color: white;
        font-weight: 800;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
    }

    .patient-avatar {
        width: 36px;
        height: 36px;
        font-size: 0.82rem;
    }

    .patient-avatar-table {
        width: 38px;
        height: 38px;
        font-size: 0.84rem;
    }

    .patient-name {
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .patient-meta {
        color: var(--muted);
        font-size: 0.82rem;
        margin-top: 4px;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 32px;
        padding: 0 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
    }

    .status-pill.scheduled {
        background: rgba(59, 130, 246, 0.11);
        color: #2563eb;
    }

    .status-pill.confirmed {
        background: rgba(16, 185, 129, 0.12);
        color: #0f9f5b;
    }

    .status-pill.completed {
        background: rgba(24, 184, 190, 0.14);
        color: var(--accent-dark);
    }

    .status-pill.cancelled {
        background: rgba(239, 68, 68, 0.12);
        color: #dc2626;
    }

    .empty-state {
        padding: 32px 24px 36px;
        color: var(--muted);
        text-align: center;
    }

    .empty-state i {
        font-size: 2rem;
        margin-bottom: 12px;
        opacity: 0.45;
    }

    .card-footer-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 18px 24px 22px;
        text-decoration: none;
        color: var(--accent-dark);
        font-size: 0.9rem;
        font-weight: 800;
    }

    .finance-summary {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        padding: 0 24px 8px;
    }

    .finance-summary small {
        color: var(--muted);
        display: block;
        margin-bottom: 8px;
        font-size: 0.8rem;
    }

    .finance-summary strong {
        display: block;
        font-size: 2rem;
        line-height: 1;
        letter-spacing: -0.05em;
    }

    .finance-chart-wrap {
        padding: 0 18px 6px;
    }

    .finance-chart {
        position: relative;
        width: 100%;
        height: 250px;
        border-radius: 24px;
        background:
            linear-gradient(180deg, rgba(24, 184, 190, 0.06), rgba(24, 184, 190, 0) 55%),
            linear-gradient(180deg, #f6fbff 0%, #ffffff 100%);
        overflow: hidden;
    }

    .finance-chart::before {
        content: '';
        position: absolute;
        inset: 22px 24px 42px;
        background-image: linear-gradient(rgba(214, 227, 242, 0.82) 1px, transparent 1px);
        background-size: 100% 25%;
        pointer-events: none;
    }

    .finance-chart svg {
        position: absolute;
        inset: 18px 18px 34px;
        width: calc(100% - 36px);
        height: calc(100% - 52px);
    }

    .chart-labels {
        display: flex;
        justify-content: space-between;
        padding: 0 26px 20px;
        color: var(--muted);
        font-size: 0.78rem;
        font-weight: 700;
    }

    .pipeline-list {
        padding: 0 18px 8px;
        display: grid;
        gap: 10px;
    }

    .pipeline-item {
        display: grid;
        grid-template-columns: auto 1fr auto;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        border-radius: 20px;
        background: linear-gradient(90deg, rgba(247, 250, 255, 0.98), rgba(255, 255, 255, 0.88));
        border: 1px solid rgba(221, 231, 242, 0.9);
        text-decoration: none;
        color: inherit;
        transition: all 0.2s ease;
    }

    .pipeline-item:hover {
        background: #ffffff;
        transform: translateX(4px);
        border-color: var(--accent);
        box-shadow: 0 8px 16px rgba(24, 184, 190, 0.08);
    }

    .pipeline-icon {
        width: 44px;
        height: 44px;
        border-radius: 16px;
        display: grid;
        place-items: center;
        font-size: 1rem;
    }

    .pipeline-icon.is-blue {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .pipeline-icon.is-teal {
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
    }

    .pipeline-icon.is-violet {
        background: rgba(124, 58, 237, 0.11);
        color: #7c3aed;
    }

    .pipeline-icon.is-amber {
        background: rgba(245, 158, 11, 0.12);
        color: #d97706;
    }

    .pipeline-icon.is-green {
        background: rgba(18, 161, 80, 0.11);
        color: var(--success);
    }

    .pipeline-title {
        font-size: 0.92rem;
        font-weight: 700;
    }

    .pipeline-meta {
        color: var(--muted);
        font-size: 0.79rem;
        margin-top: 4px;
    }

    .pipeline-count {
        text-align: right;
    }

    .pipeline-count strong {
        display: block;
        font-size: 1.55rem;
        line-height: 1;
        letter-spacing: -0.05em;
    }

    .reminder-list {
        padding: 0 18px 10px;
        display: grid;
        gap: 10px;
    }

    .reminder-item {
        display: grid;
        grid-template-columns: auto 1fr auto;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.95);
        border: 1px solid rgba(221, 231, 242, 0.92);
        text-decoration: none;
        color: inherit;
        transition: all 0.2s ease;
    }

    .reminder-item:hover {
        background: #ffffff;
        transform: translateX(4px);
        border-color: var(--accent);
        box-shadow: 0 8px 16px rgba(24, 184, 190, 0.08);
    }

    .reminder-icon {
        width: 42px;
        height: 42px;
        border-radius: 15px;
        display: grid;
        place-items: center;
        font-size: 1rem;
    }

    .reminder-icon.is-amber {
        background: rgba(245, 158, 11, 0.11);
        color: #d97706;
    }

    .reminder-icon.is-blue {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .reminder-icon.is-rose {
        background: rgba(244, 63, 94, 0.12);
        color: #e11d48;
    }

    .reminder-icon.is-teal {
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
    }

    .reminder-title {
        font-size: 0.92rem;
        font-weight: 700;
        line-height: 1.45;
    }

    .reminder-meta {
        color: var(--muted);
        font-size: 0.8rem;
        margin-top: 4px;
    }

    .quick-grid {
        padding: 0 18px 18px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .quick-card {
        padding: 18px 18px 16px;
        border-radius: 22px;
        background: rgba(255, 255, 255, 0.98);
        border: 1px solid rgba(219, 229, 241, 0.96);
    }

    .quick-card h4 {
        color: var(--ink);
        font-size: 0.9rem;
        margin-bottom: 10px;
        letter-spacing: -0.02em;
    }

    .gauge {
        position: relative;
        width: 100%;
        aspect-ratio: 2 / 1;
        overflow: hidden;
        margin-bottom: 8px;
    }

    .gauge::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 220px 220px 0 0;
        background: conic-gradient(from 180deg at 50% 100%, var(--gauge-color) calc(var(--value) * 1.8deg), #e6eef7 0deg);
    }

    .gauge::after {
        content: '';
        position: absolute;
        inset: 12px 12px 0;
        border-radius: 220px 220px 0 0;
        background: #ffffff;
    }

    .gauge-value {
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0px;
        z-index: 1;
        text-align: center;
    }

    .gauge-value strong {
        display: block;
        font-size: 1.5rem;
        line-height: 1;
        letter-spacing: -0.05em;
        margin-bottom: 2px;
    }

    .gauge-value span {
        display: block;
        font-size: 0.76rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }

    .gauge-value span.is-success { color: var(--success); }
    .gauge-value span.is-warning { color: #f59e0b; }
    .gauge-value span.is-danger { color: var(--danger); }

    .quick-number {
        font-size: 2rem;
        line-height: 1;
        letter-spacing: -0.05em;
        margin-bottom: 10px;
    }

    .quick-note {
        color: var(--muted);
        font-size: 0.82rem;
        line-height: 1.6;
    }

    @media (max-width: 1280px) {
        .metric-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-grid {
            grid-template-columns: 1fr 1fr;
        }

        .dashboard-grid > :last-child {
            grid-column: span 2;
        }
    }

    @media (max-width: 900px) {
        .hero-panel {
            flex-direction: column;
            align-items: flex-start;
        }

        .metric-grid,
        .dashboard-grid,
        .quick-grid {
            grid-template-columns: 1fr;
        }

        .dashboard-grid > :last-child {
            grid-column: auto;
        }

        .date-controls {
            width: 100%;
            justify-content: space-between;
        }
    }

    @media (max-width: 680px) {
        .hero-panel,
        .metric-card,
        .card-head,
        .finance-summary,
        .quick-card,
        .pipeline-item,
        .reminder-item {
            padding-left: 18px;
            padding-right: 18px;
        }

        .agenda-table,
        .patients-table {
            display: block;
            overflow-x: auto;
        }

        .metric-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="dashboard-page">
    <section class="hero-panel">
        <div class="hero-copy">
            <h2>{{ $greeting }}, {{ $firstName }} <i class="fas fa-sun"></i></h2>
            <p>Veja o desempenho da sua clínica hoje, {{ $fullDate }}.</p>
            
            <div class="hero-actions">
                <a href="{{ route('agenda.index') }}" class="hero-btn is-primary">
                    <i class="fas fa-calendar-plus"></i>
                    Novo agendamento
                </a>
                <a href="{{ route('pacientes.index') }}" class="hero-btn">
                    <i class="fas fa-user-plus"></i>
                    Novo paciente
                </a>
                <a href="{{ route('financeiro.index') }}" class="hero-btn">
                    <i class="fas fa-plus-circle"></i>
                    Novo lançamento
                </a>
            </div>
        </div>

        <div class="date-controls">
            <a href="{{ route('dashboard', ['date' => $yesterday->format('Y-m-d')]) }}" class="date-nav-btn" title="Dia anterior">
                <i class="fas fa-chevron-left"></i>
            </a>
            <div class="date-chip">
                <i class="far fa-calendar"></i>
                <span>{{ $today->isToday() ? 'Hoje, ' : '' }}{{ $todayLabel }}</span>
            </div>
            <a href="{{ route('dashboard', ['date' => $tomorrow->format('Y-m-d')]) }}" class="date-nav-btn" title="Próximo dia">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    </section>

    <section class="metric-grid">
        <article class="metric-card">
            <div class="metric-icon is-teal">
                <i class="far fa-calendar-check"></i>
            </div>
            <div class="metric-copy">
                <span>Consultas hoje</span>
                <strong>{{ $consultasHojeCount }}</strong>
                <div class="metric-trend {{ $consultasTrend['class'] }}">
                    <i class="fas {{ $consultasTrend['icon'] }}"></i>
                    <span>{{ $consultasTrend['label'] }}</span>
                </div>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon is-blue">
                <i class="fas fa-user-group"></i>
            </div>
            <div class="metric-copy">
                <span>Pacientes ativos</span>
                <strong>{{ number_format($patientsTotal, 0, ',', '.') }}</strong>
                <div class="metric-trend {{ $patientsTrend['class'] }}">
                    <i class="fas {{ $patientsTrend['icon'] }}"></i>
                    <span>{{ $patientsTrend['label'] }}</span>
                </div>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon is-violet">
                <i class="fas fa-sack-dollar"></i>
            </div>
            <div class="metric-copy">
                <span>Faturamento do mês</span>
                <strong>{{ $formatMoney($revenueCurrent) }}</strong>
                <div class="metric-trend {{ $revenueTrend['class'] }}">
                    <i class="fas {{ $revenueTrend['icon'] }}"></i>
                    <span>{{ $revenueTrend['label'] }}</span>
                </div>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon is-green">
                <i class="far fa-circle-check"></i>
            </div>
            <div class="metric-copy">
                <span>Confirmação de consultas</span>
                <strong>{{ $confirmationRate }}%</strong>
                <div class="metric-trend {{ $confirmationTrend['class'] }}">
                    <i class="fas {{ $confirmationTrend['icon'] }}"></i>
                    <span>{{ $confirmationTrend['label'] }}</span>
                </div>
            </div>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="dash-card">
            <div class="card-head">
                <div>
                    <h3>Agenda de hoje</h3>
                    <small>Próximos atendimentos e status da agenda</small>
                </div>
                <a href="{{ route('agenda.index') }}" class="card-link">Ver agenda</a>
            </div>

            @if ($consultasHojeCollection->isNotEmpty())
                <table class="agenda-table">
                    <thead>
                        <tr>
                            <th>Horário</th>
                            <th>Paciente</th>
                            <th>Procedimento</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($consultasHojeCollection as $consulta)
                            @php
                                $status = $statusMap[$consulta->status] ?? ['label' => ucfirst($consulta->status), 'class' => 'scheduled'];
                                $patientInitials = collect(preg_split('/\s+/', trim($consulta->paciente->nome ?? 'Paciente')))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                                    ->implode('');
                                $procedureLabel = $consulta->observacoes
                                    ? \Illuminate\Support\Str::limit($consulta->observacoes, 28)
                                    : 'Consulta • ' . $consulta->duracao_minutos . ' min';
                            @endphp
                            <tr>
                                <td class="agenda-time">{{ $consulta->data_hora->format('H:i') }}</td>
                                <td>
                                    <div class="patient-inline">
                                        <div class="patient-avatar">{{ $patientInitials }}</div>
                                        <div>
                                            <div class="patient-name">{{ $consulta->paciente->nome ?? 'Paciente não identificado' }}</div>
                                            <div class="patient-meta">{{ $consulta->paciente->celular ?? 'Sem celular' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $procedureLabel }}</td>
                                <td>
                                    <span class="status-pill {{ $status['class'] }}">{{ $status['label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <a href="{{ route('agenda.index') }}" class="card-footer-link">
                    Ver agenda completa
                    <i class="fas fa-arrow-right"></i>
                </a>
            @else
                <div class="empty-state">
                    <i class="far fa-calendar-xmark"></i>
                    <div>Nenhuma consulta agendada para hoje.</div>
                </div>
            @endif
        </article>

        <article class="dash-card">
            <div class="card-head">
                <div>
                    <h3>Resumo financeiro</h3>
                    <small>Entradas registradas em {{ $monthLabel }}</small>
                </div>
                <div class="card-chip">
                    <span>Este mês</span>
                    <i class="fas fa-chevron-down" style="font-size: 0.74rem;"></i>
                </div>
            </div>

            <div class="finance-summary">
                <div>
                    <small>Faturamento</small>
                    <strong>{{ $formatMoney($revenueCurrent) }}</strong>
                </div>
                <div class="metric-trend {{ $revenueTrend['class'] }}">
                    <i class="fas {{ $revenueTrend['icon'] }}"></i>
                    <span>{{ $revenueTrend['label'] }}</span>
                </div>
            </div>

            <div class="finance-chart-wrap">
                <div class="finance-chart">
                    <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" fill="none" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="financeArea" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#18b8be" stop-opacity="0.34"/>
                                <stop offset="100%" stop-color="#18b8be" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M{{ $chartArea }} Z" fill="url(#financeArea)"/>
                        <polyline
                            points="{{ $chartPoints }}"
                            fill="none"
                            stroke="#18b8be"
                            stroke-width="4"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
            </div>

            <div class="chart-labels">
                @foreach ($chartTicks as $tick)
                    <span>{{ str_pad((string) $tick, 2, '0', STR_PAD_LEFT) }}</span>
                @endforeach
            </div>

            <a href="{{ route('financeiro.index') }}" class="card-footer-link">
                Ver relatório financeiro
                <i class="fas fa-arrow-right"></i>
            </a>
        </article>

        <article class="dash-card">
            <div class="card-head">
                <div>
                    <h3>Pipeline de relacionamento</h3>
                    <small>Volume comercial do mês</small>
                </div>
                <div class="card-chip">
                    <span>Todos os funis</span>
                    <i class="fas fa-chevron-down" style="font-size: 0.74rem;"></i>
                </div>
            </div>

            <div class="pipeline-list">
                <a href="{{ route('pacientes.index') }}" class="pipeline-item">
                    <div class="pipeline-icon is-blue"><i class="fas fa-user-plus"></i></div>
                    <div>
                        <div class="pipeline-title">Novos contatos</div>
                        <div class="pipeline-meta">Pacientes cadastrados em {{ $monthLabel }}</div>
                    </div>
                    <div class="pipeline-count">
                        <strong>{{ $newContacts }}</strong>
                        <div class="pipeline-trend {{ $newContactsTrend['class'] }}">
                            <i class="fas {{ $newContactsTrend['icon'] }}"></i>
                            <span>{{ $newContactsTrend['label'] }}</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('agenda.index') }}" class="pipeline-item">
                    <div class="pipeline-icon is-teal"><i class="fas fa-phone-volume"></i></div>
                    <div>
                        <div class="pipeline-title">Contato realizado</div>
                        <div class="pipeline-meta">Pacientes com consulta confirmada</div>
                    </div>
                    <div class="pipeline-count">
                        <strong>{{ $contactedPatients }}</strong>
                        <div class="pipeline-trend {{ $contactedPatientsTrend['class'] }}">
                            <i class="fas {{ $contactedPatientsTrend['icon'] }}"></i>
                            <span>{{ $contactedPatientsTrend['label'] }}</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('financeiro.index') }}" class="pipeline-item">
                    <div class="pipeline-icon is-violet"><i class="fas fa-file-invoice-dollar"></i></div>
                    <div>
                        <div class="pipeline-title">Proposta enviada</div>
                        <div class="pipeline-meta">Lançamentos pendentes de pagamento</div>
                    </div>
                    <div class="pipeline-count">
                        <strong>{{ $proposalCount }}</strong>
                        <div class="pipeline-trend {{ $proposalTrend['class'] }}">
                            <i class="fas {{ $proposalTrend['icon'] }}"></i>
                            <span>{{ $proposalTrend['label'] }}</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('agenda.index') }}" class="pipeline-item">
                    <div class="pipeline-icon is-amber"><i class="fas fa-hourglass-half"></i></div>
                    <div>
                        <div class="pipeline-title">Aguardando decisão</div>
                        <div class="pipeline-meta">Consultas agendadas aguardando confirmação</div>
                    </div>
                    <div class="pipeline-count">
                        <strong>{{ $awaitingDecisionCount }}</strong>
                        <div class="pipeline-trend {{ $awaitingDecisionTrend['class'] }}">
                            <i class="fas {{ $awaitingDecisionTrend['icon'] }}"></i>
                            <span>{{ $awaitingDecisionTrend['label'] }}</span>
                        </div>
                    </div>
                </a>

                <a href="{{ route('financeiro.index') }}" class="pipeline-item">
                    <div class="pipeline-icon is-green"><i class="fas fa-check-circle"></i></div>
                    <div>
                        <div class="pipeline-title">Convertidos</div>
                        <div class="pipeline-meta">Pacientes com receita paga no mês</div>
                    </div>
                    <div class="pipeline-count">
                        <strong>{{ $convertedPatients }}</strong>
                        <div class="pipeline-trend {{ $convertedPatientsTrend['class'] }}">
                            <i class="fas {{ $convertedPatientsTrend['icon'] }}"></i>
                            <span>{{ $convertedPatientsTrend['label'] }}</span>
                        </div>
                    </div>
                </a>
            </div>

            <a href="{{ route('campanhas.index') }}" class="card-footer-link">
                Ver funil completo
                <i class="fas fa-arrow-right"></i>
            </a>
        </article>

        <article class="dash-card">
            <div class="card-head">
                <div>
                    <h3>Pacientes recentes</h3>
                    <small>Últimos cadastros e próximos retornos</small>
                </div>
                <a href="{{ route('pacientes.index') }}" class="card-link">Ver todos</a>
            </div>

            @if ($recentPatients->isNotEmpty())
                <table class="patients-table">
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Última visita</th>
                            <th>Próxima consulta</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPatients as $patient)
                            @php
                                $patientInitials = collect(preg_split('/\s+/', trim($patient->nome)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
                                    ->implode('');
                                $lastVisit = $patient->consultas
                                    ->filter(fn ($consulta) => $consulta->data_hora && $consulta->data_hora->lt($now))
                                    ->sortByDesc('data_hora')
                                    ->first();
                                $nextVisit = $patient->consultas
                                    ->filter(fn ($consulta) => $consulta->data_hora && $consulta->data_hora->gte($now))
                                    ->sortBy('data_hora')
                                    ->first();
                                $isActive = $lastVisit ? $lastVisit->data_hora->gte($now->copy()->subDays(90)) : false;
                            @endphp
                            <tr>
                                <td>
                                    <div class="patient-inline">
                                        <div class="patient-avatar-table">{{ $patientInitials }}</div>
                                        <div>
                                            <div class="patient-name">{{ $patient->nome }}</div>
                                            <div class="patient-meta">{{ $patient->celular }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $lastVisit ? $lastVisit->data_hora->format('d/m/Y') : 'Sem histórico' }}</td>
                                <td>{{ $nextVisit ? $nextVisit->data_hora->format('d/m/Y \à\s H:i') : 'Sem retorno agendado' }}</td>
                                <td>
                                    <span class="status-pill {{ $isActive ? 'confirmed' : 'cancelled' }}">
                                        {{ $isActive ? 'Ativo' : 'Inativo' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty-state">
                    <i class="fas fa-user-group"></i>
                    <div>Nenhum paciente cadastrado ainda.</div>
                </div>
            @endif
        </article>

        <article class="dash-card">
            <div class="card-head">
                <div>
                    <h3>Pendências e lembretes</h3>
                    <small>Itens que pedem ação do time</small>
                </div>
                <a href="{{ route('agenda.index') }}" class="card-link">Ver todas</a>
            </div>

            <div class="reminder-list">
                <a href="{{ route('financeiro.index') }}" class="reminder-item">
                    <div class="reminder-icon is-amber"><i class="fas fa-wallet"></i></div>
                    <div>
                        <div class="reminder-title">{{ $pendingTransactionsCount }} cobranças pendentes</div>
                        <div class="reminder-meta">Total em aberto: {{ $formatMoney($pendingTransactionsTotal) }}</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                </a>

                <a href="{{ route('agenda.index') }}" class="reminder-item">
                    <div class="reminder-icon is-blue"><i class="far fa-calendar-check"></i></div>
                    <div>
                        <div class="reminder-title">{{ $upcomingAppointmentsCount }} consultas para confirmar</div>
                        <div class="reminder-meta">Próximos 7 dias da agenda</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                </a>

                <a href="{{ route('pacientes.index') }}" class="reminder-item">
                    <div class="reminder-icon is-rose"><i class="fas fa-user-clock"></i></div>
                    <div>
                        <div class="reminder-title">{{ $inactivePatientsCount }} pacientes sem retorno recente</div>
                        <div class="reminder-meta">Sem consulta registrada nos últimos 90 dias</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                </a>

                <a href="{{ route('pacientes.index') }}" class="reminder-item">
                    <div class="reminder-icon is-teal"><i class="far fa-address-card"></i></div>
                    <div>
                        <div class="reminder-title">{{ $incompleteProfilesCount }} cadastros incompletos</div>
                        <div class="reminder-meta">Pacientes sem e-mail ou CPF preenchidos</div>
                    </div>
                    <i class="fas fa-chevron-right" style="color: var(--muted);"></i>
                </a>
            </div>
        </article>

        <article class="dash-card">
            <div class="card-head">
                <div>
                    <h3>Visão rápida</h3>
                    <small>Leitura rápida dos indicadores-chave</small>
                </div>
            </div>

            <div class="quick-grid">
                <div class="quick-card">
                    <h4>Taxa de ocupação</h4>
                    <div class="gauge" style="--value: {{ $occupancyRate }}; --gauge-color: #18b8be;">
                        <div class="gauge-value">
                            <strong>{{ $occupancyRate }}%</strong>
                            <span class="{{ $occupancyRate >= 80 ? 'is-success' : ($occupancyRate >= 60 ? 'is-warning' : 'is-danger') }}">
                                {{ $occupancyTone }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="quick-card">
                    <h4>Retenção de pacientes</h4>
                    <div class="gauge" style="--value: {{ $retentionRate }}; --gauge-color: #34c18f;">
                        <div class="gauge-value">
                            <strong>{{ $retentionRate }}%</strong>
                            <span class="{{ $retentionRate >= 75 ? 'is-success' : ($retentionRate >= 50 ? 'is-warning' : 'is-danger') }}">
                                {{ $retentionTone }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="quick-card">
                    <h4>Conversão de tratamentos</h4>
                    <div class="quick-number">{{ $conversionRate }}%</div>
                    <div class="quick-delta {{ $convertedPatientsTrend['class'] }}">
                        <i class="fas {{ $convertedPatientsTrend['icon'] }}"></i>
                        <span>{{ $convertedPatientsTrend['label'] }}</span>
                    </div>
                    <div class="quick-note">Pacientes convertidos em relação aos novos contatos do mês.</div>
                </div>

                <div class="quick-card">
                    <h4>Ticket médio</h4>
                    <div class="quick-number">{{ $formatMoney($ticketAverage) }}</div>
                    <div class="quick-delta {{ $revenueTrend['class'] }}">
                        <i class="fas {{ $revenueTrend['icon'] }}"></i>
                        <span>{{ $revenueTrend['label'] }}</span>
                    </div>
                    <div class="quick-note">Média por lançamento de entrada registrado em {{ $monthLabel }}.</div>
                </div>
            </div>
        </article>
    </section>
</div>
@endsection
