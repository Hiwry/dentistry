@extends('layouts.app')

@section('page-title', 'Campanhas')
@section('topbar-search-placeholder', 'Buscar campanha, paciente, segmento ou template...')

@php
    $formatNumber = fn ($value) => number_format($value, 0, ',', '.');
    $formatPercent = fn ($value, $decimals = 0) => number_format($value, $decimals, ',', '.') . '%';
    $formatDate = fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('d/m/Y');
    $now = now();
    $monthName = ucfirst($now->copy()->locale('pt_BR')->translatedFormat('F'));

    $topMetrics = [
        [
            'label' => 'Campanhas ativas',
            'value' => '12',
            'delta' => '3 este mês',
            'icon' => 'fas fa-bullhorn',
            'tone' => 'teal',
        ],
        [
            'label' => 'Mensagens enviadas',
            'value' => $formatNumber(4280),
            'delta' => '18% vs mês anterior',
            'icon' => 'far fa-paper-plane',
            'tone' => 'blue',
        ],
        [
            'label' => 'Taxa de abertura',
            'value' => $formatPercent(68),
            'delta' => '6pp vs mês anterior',
            'icon' => 'far fa-envelope',
            'tone' => 'violet',
        ],
        [
            'label' => 'Conversões',
            'value' => '94',
            'delta' => '12% vs mês anterior',
            'icon' => 'fas fa-bullseye',
            'tone' => 'orange',
        ],
    ];

    $quickSummary = [
        [
            'label' => 'WhatsApp',
            'value' => $formatNumber(1920),
            'icon' => 'fab fa-whatsapp',
            'tone' => 'whatsapp',
        ],
        [
            'label' => 'E-mail',
            'value' => $formatNumber(1480),
            'icon' => 'far fa-envelope',
            'tone' => 'violet',
        ],
        [
            'label' => 'SMS',
            'value' => $formatNumber(880),
            'icon' => 'far fa-message',
            'tone' => 'blue',
        ],
        [
            'label' => 'Conversão média',
            'value' => $formatPercent(12.4, 1),
            'icon' => 'fas fa-bullseye',
            'tone' => 'orange',
        ],
    ];

    $channelMeta = [
        'whatsapp' => [
            'label' => 'WhatsApp',
            'icon' => 'fab fa-whatsapp',
            'class' => 'is-whatsapp',
        ],
        'email' => [
            'label' => 'E-mail',
            'icon' => 'far fa-envelope',
            'class' => 'is-email',
        ],
        'sms' => [
            'label' => 'SMS',
            'icon' => 'far fa-message',
            'class' => 'is-sms',
        ],
        'instagram' => [
            'label' => 'Instagram',
            'icon' => 'fab fa-instagram',
            'class' => 'is-instagram',
        ],
    ];

    $statusMeta = [
        'active' => ['label' => 'Ativa', 'class' => 'is-success'],
        'auto' => ['label' => 'Automática', 'class' => 'is-info'],
        'review' => ['label' => 'Em análise', 'class' => 'is-warning'],
        'draft' => ['label' => 'Rascunho', 'class' => 'is-muted'],
        'approved' => ['label' => 'Aprovado', 'class' => 'is-success'],
    ];

    $campaignRows = [
        [
            'name' => 'Retorno de avaliação',
            'channel' => 'whatsapp',
            'segment' => 'Pacientes sem retorno 30 dias',
            'send' => $formatDate($now->copy()->addDays(2)),
            'performance' => 'Abertura 74% • Cliques 41',
            'status' => 'active',
        ],
        [
            'name' => 'Lembrete de consulta',
            'channel' => 'sms',
            'segment' => 'Consultas amanhã',
            'send' => 'Diário 18:00',
            'performance' => 'Entrega 96% • Respostas 32',
            'status' => 'auto',
        ],
        [
            'name' => 'Campanha de clareamento',
            'channel' => 'email',
            'segment' => 'Pacientes VIP',
            'send' => $formatDate($now->copy()->addDays(4)),
            'performance' => 'Abertura 62% • Conversões 12',
            'status' => 'review',
        ],
        [
            'name' => 'Reativação ortodontia',
            'channel' => 'whatsapp',
            'segment' => 'Inativos 90 dias',
            'send' => $formatDate($now->copy()->addDays(6)),
            'performance' => 'Abertura 57% • Cliques 18',
            'status' => 'active',
        ],
        [
            'name' => 'Aniversariantes do mês',
            'channel' => 'whatsapp',
            'segment' => 'Aniversariantes',
            'send' => 'Automática',
            'performance' => 'Entrega 98% • Respostas 26',
            'status' => 'auto',
        ],
        [
            'name' => 'Pesquisa pós-atendimento',
            'channel' => 'email',
            'segment' => 'Pós-procedimento',
            'send' => 'Após consulta',
            'performance' => 'Abertura 71% • NPS 92',
            'status' => 'active',
        ],
    ];

    $templateRows = [
        [
            'name' => 'Confirmação de consulta',
            'channel' => 'whatsapp',
            'goal' => 'Confirmação',
            'edited_at' => $formatDate($now->copy()->subDay()) . ' 14:32',
            'status' => 'approved',
        ],
        [
            'name' => 'Oferta de limpeza',
            'channel' => 'email',
            'goal' => 'Promoção',
            'edited_at' => $formatDate($now->copy()->subDays(2)) . ' 10:15',
            'status' => 'approved',
        ],
        [
            'name' => 'Boas-vindas',
            'channel' => 'whatsapp',
            'goal' => 'Boas-vindas',
            'edited_at' => $formatDate($now->copy()->subDays(3)) . ' 09:08',
            'status' => 'draft',
        ],
        [
            'name' => 'Pós-procedimento',
            'channel' => 'email',
            'goal' => 'Relacionamento',
            'edited_at' => $formatDate($now->copy()->subDays(5)) . ' 16:45',
            'status' => 'approved',
        ],
    ];

    $performanceChannels = [
        ['label' => 'WhatsApp', 'share' => 46, 'color' => '#18b8be'],
        ['label' => 'E-mail', 'share' => 31, 'color' => '#70a4ff'],
        ['label' => 'SMS', 'share' => 15, 'color' => '#b895ff'],
        ['label' => 'Instagram', 'share' => 8, 'color' => '#ffad4d'],
    ];

    $gradientCursor = 0;
    $performanceGradient = [];
    foreach ($performanceChannels as $channel) {
        $nextCursor = $gradientCursor + $channel['share'];
        $performanceGradient[] = $channel['color'] . ' ' . $gradientCursor . '% ' . $nextCursor . '%';
        $gradientCursor = $nextCursor;
    }
    $performanceGradient = 'conic-gradient(' . implode(', ', $performanceGradient) . ')';

    $upcomingLaunches = [
        [
            'date' => $now->copy()->addDays(2),
            'title' => 'Lembrete de consulta',
            'contacts' => 184,
        ],
        [
            'date' => $now->copy()->addDays(3),
            'title' => 'Aniversariantes do mês',
            'contacts' => 36,
        ],
        [
            'date' => $now->copy()->addDays(5),
            'title' => 'Retorno de avaliação',
            'contacts' => 92,
        ],
        [
            'date' => $now->copy()->addDays(6),
            'title' => 'Pesquisa pós-atendimento',
            'contacts' => 58,
        ],
    ];

    $segments = [
        ['label' => 'Pacientes VIP', 'count' => 128, 'class' => 'is-violet'],
        ['label' => 'Inativos 90 dias', 'count' => 112, 'class' => 'is-teal'],
        ['label' => 'Consultas amanhã', 'count' => 84, 'class' => 'is-blue'],
        ['label' => 'Pós-procedimento', 'count' => 96, 'class' => 'is-orange'],
        ['label' => 'Aniversariantes', 'count' => 36, 'class' => 'is-lilac'],
        ['label' => 'Ortodontia', 'count' => 218, 'class' => 'is-peach'],
    ];

    $alerts = [
        [
            'icon' => 'fas fa-triangle-exclamation',
            'class' => 'is-danger',
            'text' => '2 campanhas com baixo CTR',
        ],
        [
            'icon' => 'far fa-clock',
            'class' => 'is-warning',
            'text' => '1 template aguardando aprovação',
        ],
        [
            'icon' => 'fas fa-chart-line',
            'class' => 'is-info',
            'text' => "Segmento 'Inativos 90 dias' cresceu 8%",
        ],
    ];

    $automationSteps = [
        ['label' => 'Consulta agendada', 'icon' => 'far fa-calendar-check', 'class' => 'is-teal'],
        ['label' => 'Lembrete 24h antes', 'icon' => 'far fa-bell', 'class' => 'is-blue'],
        ['label' => 'Confirmação', 'icon' => 'far fa-circle-check', 'class' => 'is-green'],
        ['label' => 'Mensagem pós-atendimento', 'icon' => 'far fa-heart', 'class' => 'is-violet'],
    ];

    $goalProgress = 76;
    $goalTarget = 120;
    $goalReached = 91;
    $goalRemaining = $goalTarget - $goalReached;
    $goalGradient = 'conic-gradient(#18b8be 0 ' . $goalProgress . '%, rgba(225, 234, 243, 0.92) ' . $goalProgress . '% 100%)';
@endphp

@push('styles')
<style>
    .campaigns-page {
        display: grid;
        gap: 18px;
    }

    .campaigns-toolbar,
    .campaigns-overview,
    .campaigns-main-grid,
    .campaigns-actions,
    .metric-grid,
    .summary-mini-grid,
    .table-tools,
    .table-footer,
    .pagination,
    .automation-flow,
    .goal-panel,
    .performance-panel {
        display: flex;
    }

    .campaigns-toolbar,
    .campaigns-overview,
    .campaigns-main-grid {
        gap: 18px;
    }

    .campaigns-toolbar,
    .table-tools,
    .table-footer,
    .section-head,
    .section-head-inline,
    .launch-item,
    .alert-item,
    .goal-panel,
    .automation-card,
    .performance-panel {
        align-items: center;
        justify-content: space-between;
    }

    .campaign-card,
    .metric-card,
    .summary-card {
        border-radius: 26px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(201, 218, 238, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
    }

    .campaigns-toolbar {
        flex-wrap: wrap;
    }

    .campaigns-alert {
        flex: 1;
        min-width: 280px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px 20px;
        border-radius: 20px;
        background: linear-gradient(180deg, rgba(246, 250, 255, 0.96), rgba(240, 247, 255, 0.88));
        border: 1px solid rgba(208, 223, 240, 0.94);
        color: var(--ink);
    }

    .campaigns-alert i {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
        flex-shrink: 0;
    }

    .campaigns-alert strong {
        display: block;
        font-size: 0.94rem;
        margin-bottom: 3px;
    }

    .campaigns-alert span {
        color: var(--muted);
        font-size: 0.86rem;
        line-height: 1.55;
    }

    .campaigns-actions {
        gap: 12px;
        flex-wrap: wrap;
    }

    .action-button {
        min-height: 48px;
        padding: 0 18px;
        border-radius: 16px;
        border: 1px solid rgba(207, 222, 240, 0.94);
        background: #ffffff;
        color: var(--ink);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-weight: 700;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }

    .action-button:hover {
        transform: translateY(-1px);
        box-shadow: var(--shadow-soft);
    }

    .action-button.primary {
        color: #ffffff;
        border-color: transparent;
        background: linear-gradient(135deg, #18b8be, #14a5b0);
    }

    .campaigns-overview {
        align-items: stretch;
    }

    .metric-grid {
        flex: 1.65;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
    }

    .metric-card,
    .summary-card {
        padding: 20px;
    }

    .metric-card {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .metric-icon {
        width: 58px;
        height: 58px;
        border-radius: 20px;
        display: grid;
        place-items: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .metric-icon.is-teal {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.11);
    }

    .metric-icon.is-blue {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }

    .metric-icon.is-violet {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.11);
    }

    .metric-icon.is-orange {
        color: #f97316;
        background: rgba(249, 115, 22, 0.11);
    }

    .metric-copy {
        min-width: 0;
    }

    .metric-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.84rem;
        margin-bottom: 8px;
    }

    .metric-copy strong {
        display: block;
        font-size: clamp(1.8rem, 2vw, 2.2rem);
        letter-spacing: -0.05em;
        line-height: 1;
        margin-bottom: 10px;
    }

    .metric-delta {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--success);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .summary-card {
        flex: 1;
        min-width: 320px;
    }

    .section-head {
        display: flex;
        gap: 14px;
        margin-bottom: 16px;
    }

    .section-head h2,
    .section-head h3 {
        font-size: 1.08rem;
        letter-spacing: -0.03em;
    }

    .section-head p {
        color: var(--muted);
        font-size: 0.84rem;
        margin-top: 4px;
        line-height: 1.55;
    }

    .section-head-inline {
        display: flex;
        gap: 14px;
        margin-bottom: 18px;
    }

    .section-link {
        color: var(--accent-dark);
        text-decoration: none;
        font-size: 0.84rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .section-link:hover {
        text-decoration: underline;
    }

    .summary-mini-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .summary-mini-card {
        padding: 16px;
        border-radius: 18px;
        border: 1px solid rgba(219, 230, 243, 0.95);
        background: #ffffff;
    }

    .summary-mini-label {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--muted);
        font-size: 0.79rem;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .summary-mini-label i {
        width: 28px;
        height: 28px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 0.94rem;
    }

    .summary-mini-label.is-whatsapp i {
        color: #12a150;
        background: rgba(18, 161, 80, 0.1);
    }

    .summary-mini-label.is-violet i {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.1);
    }

    .summary-mini-label.is-blue i {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }

    .summary-mini-label.is-orange i {
        color: #f97316;
        background: rgba(249, 115, 22, 0.11);
    }

    .summary-mini-card strong {
        display: block;
        font-size: 1.5rem;
        letter-spacing: -0.04em;
    }

    .campaigns-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.62fr) minmax(320px, 0.88fr);
        align-items: start;
    }

    .campaigns-primary,
    .campaigns-secondary {
        display: grid;
        gap: 18px;
    }

    .campaign-card {
        padding: 22px 24px;
        overflow: hidden;
    }

    .table-tools {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .table-search,
    .table-filter,
    .table-chip,
    .page-chip {
        min-height: 44px;
        border-radius: 14px;
        border: 1px solid rgba(212, 224, 240, 0.95);
        background: #ffffff;
    }

    .table-search {
        position: relative;
        flex: 1;
        min-width: 220px;
    }

    .table-search i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #8093af;
    }

    .table-search input {
        width: 100%;
        height: 44px;
        padding: 0 14px 0 42px;
        border: 0;
        background: transparent;
        color: var(--ink);
    }

    .table-search input:focus {
        outline: none;
    }

    .table-filter,
    .table-chip,
    .page-chip {
        padding: 0 14px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: var(--ink);
        font-size: 0.85rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .table-filter,
    .table-chip {
        cursor: pointer;
    }

    .table-shell {
        overflow-x: auto;
        border-radius: 18px;
        border: 1px solid rgba(222, 232, 244, 0.95);
    }

    .campaign-table,
    .template-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 860px;
    }

    .campaign-table thead th,
    .template-table thead th {
        padding: 14px 18px;
        text-align: left;
        color: var(--muted);
        font-size: 0.76rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        background: rgba(247, 250, 255, 0.95);
    }

    .campaign-table tbody td,
    .template-table tbody td {
        padding: 15px 18px;
        border-top: 1px solid rgba(223, 233, 244, 0.92);
        color: var(--ink);
        font-size: 0.9rem;
        vertical-align: middle;
        background: #ffffff;
    }

    .campaign-table tbody tr:hover td,
    .template-table tbody tr:hover td {
        background: rgba(247, 251, 255, 0.98);
    }

    .campaign-name {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .campaign-name strong,
    .template-name {
        display: block;
        font-size: 0.92rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .channel-icon,
    .template-icon {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .channel-icon.is-whatsapp,
    .template-icon.is-whatsapp {
        color: #10a25b;
        background: rgba(16, 162, 91, 0.11);
    }

    .channel-icon.is-email,
    .template-icon.is-email {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.1);
    }

    .channel-icon.is-sms,
    .template-icon.is-sms {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }

    .channel-icon.is-instagram,
    .template-icon.is-instagram {
        color: #f97316;
        background: rgba(249, 115, 22, 0.1);
    }

    .channel-badge,
    .status-badge,
    .segment-chip,
    .automation-step {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 32px;
        padding: 0 12px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .channel-badge.is-whatsapp {
        color: #109a57;
        background: rgba(16, 154, 87, 0.1);
    }

    .channel-badge.is-email {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.11);
    }

    .channel-badge.is-sms {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }

    .status-badge.is-success {
        color: #109a57;
        background: rgba(16, 154, 87, 0.1);
    }

    .status-badge.is-info {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }

    .status-badge.is-warning {
        color: #d97706;
        background: rgba(245, 158, 11, 0.14);
    }

    .status-badge.is-muted {
        color: #667a96;
        background: rgba(148, 163, 184, 0.12);
    }

    .actions-cell {
        white-space: nowrap;
    }

    .row-action {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 1px solid rgba(214, 226, 241, 0.92);
        background: #ffffff;
        color: var(--muted);
        margin-right: 6px;
        cursor: pointer;
    }

    .row-action:last-child {
        margin-right: 0;
    }

    .table-footer {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 14px;
        color: var(--muted);
        font-size: 0.84rem;
    }

    .table-footer-left,
    .table-footer-right,
    .pagination {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pagination button,
    .page-nav {
        min-width: 36px;
        height: 36px;
        border-radius: 12px;
        border: 1px solid rgba(214, 226, 241, 0.92);
        background: #ffffff;
        color: var(--ink);
        font-weight: 700;
        cursor: pointer;
    }

    .pagination .current-page {
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
        border-color: rgba(24, 184, 190, 0.18);
    }

    .performance-panel {
        gap: 20px;
        align-items: center;
    }

    .donut-chart,
    .goal-ring {
        position: relative;
        width: 144px;
        height: 144px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .donut-chart {
        background: {!! json_encode($performanceGradient) !!};
    }

    .donut-chart::after,
    .goal-ring::after {
        content: '';
        position: absolute;
        inset: 22px;
        border-radius: 999px;
        background: #ffffff;
        box-shadow: inset 0 0 0 1px rgba(221, 231, 243, 0.92);
    }

    .donut-center,
    .goal-ring span {
        position: relative;
        z-index: 1;
        text-align: center;
    }

    .donut-center strong,
    .goal-ring strong {
        display: block;
        font-size: 1.6rem;
        letter-spacing: -0.04em;
    }

    .donut-center small,
    .goal-ring span {
        color: var(--muted);
        font-size: 0.8rem;
    }

    .performance-legend {
        flex: 1;
        display: grid;
        gap: 12px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 0.9rem;
    }

    .legend-item strong {
        font-size: 0.9rem;
    }

    .legend-label {
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .legend-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .launch-list,
    .alert-list {
        display: grid;
        gap: 14px;
    }

    .launch-item {
        display: flex;
        gap: 14px;
    }

    .launch-date {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        background: rgba(24, 184, 190, 0.1);
        color: var(--accent-dark);
        display: grid;
        place-items: center;
        text-align: center;
        font-weight: 800;
        line-height: 1.05;
        flex-shrink: 0;
    }

    .launch-date small {
        font-size: 0.72rem;
        text-transform: uppercase;
    }

    .launch-copy {
        flex: 1;
        min-width: 0;
    }

    .launch-copy strong {
        display: block;
        font-size: 0.92rem;
        margin-bottom: 4px;
    }

    .launch-copy span {
        color: var(--muted);
        font-size: 0.82rem;
    }

    .launch-contacts {
        color: var(--muted);
        font-size: 0.82rem;
        white-space: nowrap;
    }

    .segment-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .segment-chip {
        min-height: 68px;
        padding: 14px 16px;
        border-radius: 18px;
        align-items: flex-start;
        justify-content: space-between;
        flex-direction: column;
        border: 1px solid rgba(219, 229, 242, 0.92);
        background: #ffffff;
        color: var(--ink);
    }

    .segment-chip strong {
        font-size: 1rem;
        letter-spacing: -0.03em;
    }

    .segment-chip span {
        font-size: 0.8rem;
        color: var(--muted);
    }

    .segment-chip.is-teal {
        background: rgba(24, 184, 190, 0.08);
    }

    .segment-chip.is-violet {
        background: rgba(139, 92, 246, 0.08);
    }

    .segment-chip.is-blue {
        background: rgba(37, 99, 235, 0.08);
    }

    .segment-chip.is-orange {
        background: rgba(245, 158, 11, 0.09);
    }

    .segment-chip.is-lilac {
        background: rgba(168, 85, 247, 0.08);
    }

    .segment-chip.is-peach {
        background: rgba(249, 115, 22, 0.08);
    }

    .alert-item {
        display: flex;
        gap: 12px;
        font-size: 0.9rem;
    }

    .alert-item i {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .alert-item.is-danger i {
        color: #dc2626;
        background: rgba(239, 68, 68, 0.1);
    }

    .alert-item.is-warning i {
        color: #d97706;
        background: rgba(245, 158, 11, 0.12);
    }

    .alert-item.is-info i {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
    }

    .goal-ring {
        background: {!! json_encode($goalGradient) !!};
    }

    .goal-copy h3 {
        font-size: 1.02rem;
        margin-bottom: 8px;
    }

    .goal-copy p {
        color: var(--muted);
        font-size: 0.86rem;
        line-height: 1.6;
    }

    .automation-card {
        display: flex;
        gap: 18px;
        flex-wrap: wrap;
    }

    .automation-flow {
        flex: 1;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .automation-step {
        min-height: 40px;
        padding: 0 16px;
        font-size: 0.82rem;
        border: 1px solid rgba(219, 229, 242, 0.92);
        background: #ffffff;
    }

    .automation-step.is-teal {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
    }

    .automation-step.is-blue {
        color: #2563eb;
        background: rgba(37, 99, 235, 0.09);
    }

    .automation-step.is-green {
        color: #109a57;
        background: rgba(16, 154, 87, 0.09);
    }

    .automation-step.is-violet {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.1);
    }

    .automation-arrow {
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
    }

    .muted-copy {
        color: var(--muted);
        font-size: 0.84rem;
    }

    @media (max-width: 1380px) {
        .metric-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1240px) {
        .campaigns-main-grid {
            grid-template-columns: 1fr;
        }

        .summary-card {
            min-width: 0;
        }
    }

    @media (max-width: 920px) {
        .campaigns-overview {
            flex-direction: column;
        }

        .metric-grid {
            grid-template-columns: 1fr 1fr;
        }

        .performance-panel,
        .goal-panel {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media (max-width: 760px) {
        .campaign-card,
        .metric-card,
        .summary-card {
            padding: 18px;
            border-radius: 22px;
        }

        .metric-grid,
        .summary-mini-grid,
        .segment-grid {
            grid-template-columns: 1fr;
        }

        .automation-card {
            align-items: stretch;
        }

        .action-button {
            width: 100%;
            justify-content: center;
        }

        .campaigns-actions {
            width: 100%;
        }
    }

    @media (max-width: 560px) {
        .metric-grid {
            grid-template-columns: 1fr;
        }

        .table-footer {
            align-items: flex-start;
        }

        .pagination {
            flex-wrap: wrap;
        }

        .donut-chart,
        .goal-ring {
            width: 124px;
            height: 124px;
        }
    }
</style>
@endpush

@section('content')
<div class="campaigns-page">
    <div class="campaigns-toolbar">
        <div class="campaigns-alert">
            <i class="fas fa-circle-info"></i>
            <div>
                <strong>Crie campanhas inteligentes</strong>
                <span>Acompanhe resultados, organize disparos e fortaleça o relacionamento com seus pacientes em todos os canais.</span>
            </div>
        </div>

        <div class="campaigns-actions">
            <button type="button" class="action-button">
                <i class="far fa-rectangle-list"></i>
                <span>Biblioteca de templates</span>
            </button>

            <button type="button" class="action-button primary">
                <i class="fas fa-plus"></i>
                <span>Nova campanha</span>
            </button>
        </div>
    </div>

    <section class="campaigns-overview">
        <div class="metric-grid">
            @foreach ($topMetrics as $metric)
                <article class="metric-card">
                    <div class="metric-icon is-{{ $metric['tone'] }}">
                        <i class="{{ $metric['icon'] }}"></i>
                    </div>

                    <div class="metric-copy">
                        <span>{{ $metric['label'] }}</span>
                        <strong>{{ $metric['value'] }}</strong>
                        <div class="metric-delta">
                            <i class="fas fa-arrow-up"></i>
                            <span>{{ $metric['delta'] }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <aside class="summary-card">
            <div class="section-head">
                <div>
                    <h3>Resumo rápido</h3>
                    <p>Volume por canal e taxa média de conversão.</p>
                </div>
            </div>

            <div class="summary-mini-grid">
                @foreach ($quickSummary as $item)
                    <div class="summary-mini-card">
                        <div class="summary-mini-label is-{{ $item['tone'] }}">
                            <i class="{{ $item['icon'] }}"></i>
                            <span>{{ $item['label'] }}</span>
                        </div>

                        <strong>{{ $item['value'] }}</strong>
                    </div>
                @endforeach
            </div>
        </aside>
    </section>

    <section class="campaigns-main-grid">
        <div class="campaigns-primary">
            <article class="campaign-card">
                <div class="section-head">
                    <div>
                        <h2>Campanhas em andamento</h2>
                        <p>Monitore envios, segmentos, status e performance das campanhas mais recentes.</p>
                    </div>
                </div>

                <div class="table-tools">
                    <label class="table-search">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" placeholder="Buscar campanha...">
                    </label>

                    <button type="button" class="table-filter">
                        <span>Canal</span>
                        <i class="fas fa-chevron-down" style="font-size: 0.72rem;"></i>
                    </button>

                    <button type="button" class="table-filter">
                        <span>Status</span>
                        <i class="fas fa-chevron-down" style="font-size: 0.72rem;"></i>
                    </button>

                    <button type="button" class="table-filter">
                        <span>Período</span>
                        <i class="fas fa-chevron-down" style="font-size: 0.72rem;"></i>
                    </button>

                    <button type="button" class="table-chip">
                        <i class="fas fa-plus"></i>
                        <span>Segmentar</span>
                    </button>
                </div>

                <div class="table-shell">
                    <table class="campaign-table">
                        <thead>
                            <tr>
                                <th>Campanha</th>
                                <th>Canal</th>
                                <th>Segmento</th>
                                <th>Envio</th>
                                <th>Performance</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($campaignRows as $row)
                                @php
                                    $channel = $channelMeta[$row['channel']];
                                    $status = $statusMeta[$row['status']];
                                @endphp
                                <tr>
                                    <td>
                                        <div class="campaign-name">
                                            <div class="channel-icon {{ $channel['class'] }}">
                                                <i class="{{ $channel['icon'] }}"></i>
                                            </div>
                                            <strong>{{ $row['name'] }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="channel-badge {{ $channel['class'] }}">
                                            <i class="{{ $channel['icon'] }}"></i>
                                            <span>{{ $channel['label'] }}</span>
                                        </span>
                                    </td>
                                    <td>{{ $row['segment'] }}</td>
                                    <td>{{ $row['send'] }}</td>
                                    <td>{{ $row['performance'] }}</td>
                                    <td>
                                        <span class="status-badge {{ $status['class'] }}">{{ $status['label'] }}</span>
                                    </td>
                                    <td class="actions-cell">
                                        <button type="button" class="row-action" aria-label="Visualizar">
                                            <i class="far fa-eye"></i>
                                        </button>
                                        <button type="button" class="row-action" aria-label="Editar">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button type="button" class="row-action" aria-label="Mais ações">
                                            <i class="fas fa-ellipsis"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <div class="table-footer-left">
                        <span>Itens por página:</span>
                        <div class="page-chip">
                            <span>10</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.72rem;"></i>
                        </div>
                    </div>

                    <div class="pagination">
                        <button type="button" class="page-nav" aria-label="Página anterior">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button type="button" class="current-page">1</button>
                        <button type="button">2</button>
                        <button type="button">3</button>
                        <button type="button">4</button>
                        <button type="button">5</button>
                        <span class="muted-copy">...</span>
                        <button type="button">12</button>
                        <button type="button" class="page-nav" aria-label="Próxima página">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>

                    <div class="table-footer-right">
                        <span>Ir para página:</span>
                        <div class="page-chip">1</div>
                    </div>
                </div>
            </article>

            <article class="campaign-card">
                <div class="section-head-inline">
                    <div>
                        <h3>Templates recentes</h3>
                        <p>Mensagens revisadas e prontas para reaproveitar nas próximas campanhas.</p>
                    </div>

                    <a href="#" class="section-link">Ver todos</a>
                </div>

                <div class="table-shell">
                    <table class="template-table">
                        <thead>
                            <tr>
                                <th>Template</th>
                                <th>Canal</th>
                                <th>Objetivo</th>
                                <th>Última edição</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($templateRows as $row)
                                @php
                                    $channel = $channelMeta[$row['channel']];
                                    $status = $statusMeta[$row['status']];
                                @endphp
                                <tr>
                                    <td>
                                        <div class="campaign-name">
                                            <div class="template-icon {{ $channel['class'] }}">
                                                <i class="{{ $channel['icon'] }}"></i>
                                            </div>
                                            <span class="template-name">{{ $row['name'] }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $channel['label'] }}</td>
                                    <td>{{ $row['goal'] }}</td>
                                    <td>{{ $row['edited_at'] }}</td>
                                    <td>
                                        <span class="status-badge {{ $status['class'] }}">{{ $status['label'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="campaign-card">
                <div class="section-head">
                    <div>
                        <h3>Automação sugerida</h3>
                        <p>Fluxo recomendado para confirmação e relacionamento após a consulta.</p>
                    </div>
                </div>

                <div class="automation-card">
                    <div class="automation-flow">
                        @foreach ($automationSteps as $step)
                            <div class="automation-step {{ $step['class'] }}">
                                <i class="{{ $step['icon'] }}"></i>
                                <span>{{ $step['label'] }}</span>
                            </div>

                            @if (! $loop->last)
                                <span class="automation-arrow">
                                    <i class="fas fa-arrow-right"></i>
                                </span>
                            @endif
                        @endforeach
                    </div>

                    <button type="button" class="action-button primary">
                        <span>Criar automação</span>
                    </button>
                </div>
            </article>
        </div>

        <aside class="campaigns-secondary">
            <article class="campaign-card">
                <div class="section-head">
                    <div>
                        <h3>Canais por desempenho</h3>
                        <p>Participação das conversões por canal nos últimos disparos.</p>
                    </div>
                </div>

                <div class="performance-panel">
                    <div class="donut-chart">
                        <div class="donut-center">
                            <strong>46%</strong>
                            <small>WhatsApp</small>
                        </div>
                    </div>

                    <div class="performance-legend">
                        @foreach ($performanceChannels as $channel)
                            <div class="legend-item">
                                <div class="legend-label">
                                    <span class="legend-dot" style="background: {{ $channel['color'] }};"></span>
                                    <span>{{ $channel['label'] }}</span>
                                </div>
                                <strong>{{ $channel['share'] }}%</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>

            <article class="campaign-card">
                <div class="section-head-inline">
                    <div>
                        <h3>Próximos disparos</h3>
                        <p>Campanhas programadas para os próximos dias.</p>
                    </div>

                    <a href="#" class="section-link">Ver todos</a>
                </div>

                <div class="launch-list">
                    @foreach ($upcomingLaunches as $launch)
                        <div class="launch-item">
                            <div class="launch-date">
                                <strong>{{ $launch['date']->format('d') }}</strong>
                                <small>{{ $launch['date']->locale('pt_BR')->translatedFormat('M') }}</small>
                            </div>

                            <div class="launch-copy">
                                <strong>{{ $launch['title'] }}</strong>
                                <span>{{ $launch['date']->locale('pt_BR')->translatedFormat('l') }}</span>
                            </div>

                            <div class="launch-contacts">{{ $launch['contacts'] }} contatos</div>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="campaign-card">
                <div class="section-head">
                    <div>
                        <h3>Segmentações rápidas</h3>
                        <p>Audiências com maior potencial para novas ativações.</p>
                    </div>
                </div>

                <div class="segment-grid">
                    @foreach ($segments as $segment)
                        <div class="segment-chip {{ $segment['class'] }}">
                            <span>{{ $segment['label'] }}</span>
                            <strong>{{ $segment['count'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="campaign-card">
                <div class="section-head">
                    <div>
                        <h3>Alertas da campanha</h3>
                        <p>Sinais que merecem atenção antes do próximo disparo.</p>
                    </div>
                </div>

                <div class="alert-list">
                    @foreach ($alerts as $alert)
                        <div class="alert-item {{ $alert['class'] }}">
                            <i class="{{ $alert['icon'] }}"></i>
                            <span>{{ $alert['text'] }}</span>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="campaign-card">
                <div class="section-head">
                    <div>
                        <h3>Meta do mês</h3>
                        <p>Conversões previstas para fechar {{ $monthName }} com folga.</p>
                    </div>
                </div>

                <div class="goal-panel">
                    <div class="goal-ring">
                        <span>
                            <strong>{{ $goalProgress }}%</strong>
                            desempenho
                        </span>
                    </div>

                    <div class="goal-copy">
                        <h3>Meta: {{ $goalTarget }} conversões</h3>
                        <p>Já foram registradas {{ $goalReached }} conversões. Faltam {{ $goalRemaining }} para atingir a meta mensal.</p>
                    </div>
                </div>
            </article>
        </aside>
    </section>
</div>
@endsection
