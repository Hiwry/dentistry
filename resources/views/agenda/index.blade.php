@extends('layouts.app')

@section('page-title', 'Agenda')

@php
    $user = Auth::user();
    $tenantId = $user?->tenant_id;

    $agendaUrl = function (\Illuminate\Support\Carbon $date, ?string $filter = null, ?string $viewType = null, $selectedId = null) use ($activeFilter, $view) {
        return route('agenda.index', array_filter([
            'date' => $date->format('Y-m-d'),
            'filtro' => $filter && $filter !== 'todos' ? $filter : ($filter === null ? ($activeFilter !== 'todos' ? $activeFilter : null) : null),
            'view' => ($viewType ?? $view) !== 'week' ? ($viewType ?? $view) : null,
            'selected_id' => $selectedId,
        ]));
    };

    // Calculate active filter count for badge
    $activeFilterCount = 0;
    if (request('filtro') && request('filtro') !== 'todos') $activeFilterCount++;
    if (request('profissional')) $activeFilterCount++;
    if (request('status')) $activeFilterCount++;
    if (request('tipo')) $activeFilterCount++;
    if (request('sala')) $activeFilterCount++;
    if (request('apenas_livres')) $activeFilterCount++;
    if ($activeFilterCount === 0 && !empty($activeFilter) && $activeFilter !== 'todos') {
        $activeFilterCount = 1;
    }

    // Default 5 weekdays for week view: SEG to SEX
    $weekDays = collect();
    for ($i = 0; $i < 5; $i++) {
        $dayDate = $weekStart->copy()->addDays($i);
        $weekDays->push([
            'date' => $dayDate,
            'dayName' => strtoupper($dayDate->translatedFormat('D')),
            'dayNumber' => $dayDate->format('d'),
            'isToday' => $dayDate->isToday() || $dayDate->format('Y-m-d') === $selectedDate->format('Y-m-d'),
            'isActualToday' => $dayDate->isToday(),
            'formattedDate' => $dayDate->format('Y-m-d'),
        ]);
    }
@endphp

@push('styles')
<style>
    /* Global Agenda Workspace */
    .agenda-workspace {
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
        max-width: 100%;
        color: var(--ink);
    }

    /* Top Toolbar */
    .agenda-toolbar-compact {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        background: #ffffff;
        border: 1px solid rgba(205, 220, 240, 0.85);
        border-radius: 18px;
        padding: 10px 18px;
        box-shadow: 0 4px 16px rgba(22, 53, 102, 0.04);
        flex-wrap: wrap;
    }

    .toolbar-left {
        display: flex;
        align-items: baseline;
        gap: 12px;
    }

    .toolbar-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: var(--ink);
        line-height: 1.1;
        letter-spacing: -0.02em;
        margin: 0;
    }

    .toolbar-date-sub {
        font-size: 0.88rem;
        font-weight: 500;
        color: var(--muted);
        text-transform: capitalize;
    }

    /* Center Nav Controls */
    .toolbar-center {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-arrow-btn {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        background: #ffffff;
        color: var(--ink);
        text-decoration: none;
        cursor: pointer;
        transition: all 0.18s ease;
        font-size: 0.85rem;
    }

    .nav-arrow-btn:hover {
        background: #f0f7ff;
        border-color: var(--accent);
        color: var(--accent-dark);
        transform: translateY(-1px);
    }

    .nav-today-btn {
        height: 32px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        background: #ffffff;
        color: var(--ink);
        font-size: 0.84rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .nav-today-btn:hover {
        background: #f0f7ff;
        border-color: var(--accent);
        color: var(--accent-dark);
    }

    .period-picker-btn {
        height: 32px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        background: #ffffff;
        color: var(--ink);
        font-size: 0.86rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
    }

    .period-picker-btn:hover {
        background: #f0f7ff;
        border-color: var(--accent);
    }

    .period-picker-btn i {
        color: var(--accent);
        font-size: 0.9rem;
    }

    /* Right Action Controls */
    .toolbar-right {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .view-segmented-control {
        display: inline-flex;
        align-items: center;
        background: #f1f5fa;
        padding: 3px;
        border-radius: 12px;
        border: 1px solid rgba(200, 216, 238, 0.6);
    }

    .view-segment-item {
        padding: 5px 14px;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--muted);
        text-decoration: none;
        transition: all 0.18s ease;
        border: 0;
        background: transparent;
        cursor: pointer;
    }

    .view-segment-item:hover:not(.is-active) {
        color: var(--ink);
    }

    .view-segment-item.is-active {
        background: #ffffff;
        color: var(--ink);
        box-shadow: 0 2px 6px rgba(22, 53, 102, 0.08);
    }

    .btn-filters-toggle {
        height: 34px;
        padding: 0 12px;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        background: #ffffff;
        color: var(--ink);
        font-size: 0.84rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
    }

    .btn-filters-toggle:hover {
        background: #f0f7ff;
        border-color: var(--accent);
    }

    .filter-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--accent);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 999px;
        margin-left: 2px;
    }

    .btn-icon-dropdown {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        background: #ffffff;
        color: var(--muted);
        cursor: pointer;
        transition: all 0.18s ease;
        position: relative;
    }

    .btn-icon-dropdown:hover {
        background: #f0f7ff;
        color: var(--ink);
        border-color: var(--accent);
    }

    .btn-nova-consulta-primary {
        height: 36px;
        padding: 0 16px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--accent) 0%, #109aa7 100%);
        color: #ffffff;
        font-size: 0.86rem;
        font-weight: 800;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(24, 184, 190, 0.28);
        transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
    }

    .btn-nova-consulta-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(24, 184, 190, 0.38);
        color: #ffffff;
    }

    /* Compact Metrics Row */
    .agenda-compact-summary {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 8px 18px;
        background: #ffffff;
        border: 1px solid rgba(215, 228, 245, 0.75);
        border-radius: 12px;
        font-size: 0.84rem;
        color: var(--ink);
        box-shadow: 0 2px 8px rgba(22, 53, 102, 0.02);
    }

    .summary-metric-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
    }

    .summary-metric-item strong {
        font-weight: 800;
        color: var(--ink);
    }

    .summary-metric-item i {
        font-size: 0.88rem;
    }

    .summary-metric-item.c-blue i { color: #2563eb; }
    .summary-metric-item.c-amber i { color: #d97706; }
    .summary-metric-item.c-teal i { color: var(--accent); }

    .summary-divider {
        width: 1px;
        height: 16px;
        background: rgba(186, 204, 228, 0.65);
    }

    /* Main Schedule Board (Calendar Canvas) */
    .calendar-board-container {
        position: relative;
        background: #ffffff;
        border: 1px solid rgba(205, 220, 240, 0.85);
        border-radius: 18px;
        padding: 0;
        overflow: hidden;
        box-shadow: 0 6px 24px rgba(22, 53, 102, 0.04);
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    /* Week Header Columns */
    .calendar-week-header {
        display: grid;
        grid-template-columns: 64px repeat(5, minmax(0, 1fr));
        background: #f8fbfe;
        border-bottom: 1px solid rgba(215, 228, 245, 0.85);
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .calendar-header-spacer {
        border-right: 1px solid rgba(225, 235, 248, 0.8);
    }

    .calendar-col-header {
        padding: 12px 8px;
        text-align: center;
        border-right: 1px solid rgba(225, 235, 248, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-size: 0.86rem;
        font-weight: 700;
        color: var(--muted);
        letter-spacing: 0.02em;
        transition: all 0.2s ease;
    }

    .calendar-col-header:last-child {
        border-right: none;
    }

    .calendar-col-header.is-today-col {
        color: var(--accent-dark);
        font-weight: 800;
    }

    .col-today-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--accent);
        color: #ffffff;
        font-size: 0.82rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 999px;
        letter-spacing: 0.02em;
    }

    /* Week Grid & Time Slots (80px per hour for generous readability) */
    .calendar-grid-body {
        position: relative;
        display: grid;
        grid-template-columns: 64px repeat(5, minmax(0, 1fr));
        height: 1120px; /* 14 hours (08:00 - 21:00) * 80px */
        background: #ffffff;
        overflow-y: auto;
    }

    /* Left Time Column */
    .calendar-time-gutter {
        position: relative;
        border-right: 1px solid rgba(225, 235, 248, 0.8);
        background: #fafcfe;
    }

    .time-gutter-slot {
        height: 80px;
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding-top: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        color: #8c9eb5;
        border-bottom: 1px solid rgba(225, 235, 248, 0.55);
        user-select: none;
        box-sizing: border-box;
    }

    /* Day Columns */
    .calendar-day-column {
        position: relative;
        border-right: 1px solid rgba(225, 235, 248, 0.8);
        height: 1120px;
        background: repeating-linear-gradient(
            to bottom,
            #ffffff,
            #ffffff 79px,
            rgba(228, 237, 248, 0.7) 79px,
            rgba(228, 237, 248, 0.7) 80px
        );
        cursor: pointer;
    }

    .calendar-day-column:last-child {
        border-right: none;
    }

    .calendar-day-column:hover {
        background-color: rgba(24, 184, 190, 0.015);
    }

    .calendar-day-column.is-today-bg {
        background-color: rgba(24, 184, 190, 0.02);
    }

    /* Current Time Indicator */
    .current-time-indicator {
        position: absolute;
        left: 0;
        right: 0;
        height: 2px;
        background: var(--accent);
        z-index: 20;
        pointer-events: none;
        display: flex;
        align-items: center;
        transition: top 0.4s ease;
    }

    .current-time-indicator::before {
        content: '';
        position: absolute;
        left: 58px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--accent);
        box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.25);
        z-index: 2;
    }

    .current-time-tag {
        position: absolute;
        left: 8px;
        background: var(--accent);
        color: #ffffff;
        font-size: 0.68rem;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 6px;
        box-shadow: 0 2px 6px rgba(24, 184, 190, 0.35);
        z-index: 3;
        line-height: 1.1;
    }

    /* Appointment Cards (Clean, Compact, No Clipping) */
    .appointment-block {
        position: absolute;
        left: 6px;
        right: 6px;
        border-radius: 10px;
        padding: 6px 10px;
        font-size: 0.8rem;
        cursor: grab;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 2px;
        min-height: 56px;
        box-sizing: border-box;
        transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 15;
        border-left: 3.5px solid transparent;
        overflow: hidden;
        user-select: none;
    }

    .appointment-block:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(22, 53, 102, 0.12);
        z-index: 25;
    }

    .appointment-block.is-active,
    .appointment-block.is-selected {
        border-color: var(--accent) !important;
        box-shadow: 0 0 0 2px var(--accent), 0 8px 20px rgba(24, 184, 190, 0.2) !important;
        background-color: #f0fdfd !important;
    }

    .appointment-block.is-dragging {
        opacity: 0.5;
        transform: scale(0.98);
    }

    /* Status Colors */
    /* Confirmada (Azul Claro) */
    .appointment-block.status-confirmed,
    .appointment-block.status-confirmada {
        background: #eef5ff;
        border: 1px solid #c5dcfa;
        border-left: 3.5px solid #2563eb;
        color: #1e3a8a;
    }

    /* Pendente (Amarelo Claro) */
    .appointment-block.status-pending,
    .appointment-block.status-pendente {
        background: #fef9ee;
        border: 1px solid #fde2b4;
        border-left: 3.5px solid #f59e0b;
        color: #92400e;
    }

    /* Concluída (Verde Claro) */
    .appointment-block.status-done,
    .appointment-block.status-concluida,
    .appointment-block.status-realizada {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-left: 3.5px solid #16a34a;
        color: #14532d;
    }

    /* Cancelada (Vermelho Claro) */
    .appointment-block.status-cancelled,
    .appointment-block.status-cancelada {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-left: 3.5px solid #ef4444;
        color: #991b1b;
    }

    /* Bloqueio (Cinza) */
    .appointment-block.status-blocked {
        background: #f3f4f6;
        border: 1px solid #e5e7eb;
        border-left: 3.5px solid #6b7280;
        color: #374151;
    }

    .app-header-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        line-height: 1.1;
    }

    .app-time {
        font-size: 0.74rem;
        font-weight: 700;
        opacity: 0.85;
        line-height: 1;
    }

    .app-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .status-confirmed .app-status-dot { background: #2563eb; }
    .status-pending .app-status-dot { background: #f59e0b; }
    .status-done .app-status-dot { background: #16a34a; }
    .status-cancelled .app-status-dot { background: #ef4444; }
    .status-blocked .app-status-dot { background: #6b7280; }

    .app-patient-name {
        font-weight: 800;
        font-size: 0.84rem;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        color: var(--ink);
        display: block;
        margin-top: 1px;
    }

    .app-type-label {
        font-size: 0.74rem;
        font-weight: 600;
        opacity: 0.8;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: block;
    }

    /* Resize Handle */
    .app-resize-handle {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 6px;
        cursor: ns-resize;
        background: transparent;
    }

    /* Calendar Footer Legend */
    .calendar-footer-legend {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 12px 20px;
        background: #ffffff;
        border-top: 1px solid rgba(215, 228, 245, 0.85);
        font-size: 0.8rem;
        color: var(--muted);
        font-weight: 600;
    }

    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .legend-dot.blue { background: #2563eb; }
    .legend-dot.amber { background: #f59e0b; }
    .legend-dot.green { background: #16a34a; }
    .legend-dot.red { background: #ef4444; }

    /* Day View Layout */
    .day-view-container {
        display: grid;
        grid-template-columns: 80px 1fr;
        height: 800px;
        background: #ffffff;
        overflow-y: auto;
    }

    .day-view-gutter {
        border-right: 1px solid rgba(225, 235, 248, 0.8);
        background: #fafcfe;
    }

    .day-view-track {
        position: relative;
        height: 800px;
        background: repeating-linear-gradient(
            to bottom,
            #ffffff,
            #ffffff 79px,
            rgba(228, 237, 248, 0.7) 79px,
            rgba(228, 237, 248, 0.7) 80px
        );
        cursor: pointer;
    }

    /* Month View Layout */
    .month-view-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        background: rgba(221, 231, 244, 0.3);
        gap: 1px;
        min-height: 580px;
    }

    .month-day-header {
        background: #f8fbfe;
        padding: 10px;
        text-align: center;
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--muted);
        border-bottom: 1px solid rgba(215, 228, 245, 0.85);
    }

    .month-cell {
        background: #ffffff;
        padding: 8px;
        min-height: 110px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .month-cell:hover {
        background: #f8fcff;
    }

    .month-cell.is-other-month {
        background: #fdfefe;
        opacity: 0.55;
    }

    .month-cell.is-today-cell {
        background: rgba(24, 184, 190, 0.04);
    }

    .month-cell-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.78rem;
        font-weight: 800;
        color: var(--muted);
        margin-bottom: 2px;
    }

    .month-day-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
    }

    .month-cell.is-today-cell .month-day-badge {
        background: var(--accent);
        color: #ffffff;
    }

    .month-event-pill {
        padding: 4px 6px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        border-left: 3px solid transparent;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    /* RIGHT DRAWER: Detalhes da Consulta */
    .drawer-overlay {
        position: fixed;
        inset: 0;
        background: rgba(18, 38, 70, 0.35);
        backdrop-filter: blur(4px);
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s ease;
    }

    .drawer-overlay.is-active {
        opacity: 1;
        visibility: visible;
    }

    .slide-drawer {
        position: fixed;
        top: 0;
        right: -460px;
        width: 440px;
        max-width: 100%;
        height: 100vh;
        background: #ffffff;
        box-shadow: -10px 0 35px rgba(22, 53, 102, 0.15);
        z-index: 1001;
        display: flex;
        flex-direction: column;
        transition: right 0.28s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .slide-drawer.is-active {
        right: 0;
    }

    .drawer-header {
        padding: 20px 24px;
        border-bottom: 1px solid rgba(215, 228, 245, 0.85);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #fbfdff;
    }

    .drawer-patient-badge {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .drawer-avatar {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
        font-weight: 800;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .drawer-patient-name {
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--ink);
        line-height: 1.2;
    }

    .drawer-patient-sub {
        font-size: 0.8rem;
        color: var(--muted);
        font-weight: 500;
    }

    .drawer-close-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        background: #f1f5fa;
        color: var(--muted);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
    }

    .drawer-close-btn:hover {
        background: #e2eaf4;
        color: var(--ink);
    }

    .drawer-body {
        padding: 22px 24px;
        overflow-y: auto;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .drawer-section-card {
        background: #f9fbfe;
        border: 1px solid rgba(215, 228, 245, 0.75);
        border-radius: 14px;
        padding: 14px 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .drawer-info-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 0.88rem;
    }

    .drawer-info-row i {
        width: 20px;
        color: var(--accent);
        margin-top: 3px;
        font-size: 0.95rem;
    }

    .drawer-info-label {
        font-size: 0.75rem;
        color: var(--muted);
        font-weight: 600;
        display: block;
        margin-bottom: 2px;
    }

    .drawer-info-val {
        font-weight: 700;
        color: var(--ink);
    }

    .drawer-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
    }

    .drawer-footer-actions {
        padding: 16px 24px 24px;
        border-top: 1px solid rgba(215, 228, 245, 0.85);
        background: #fbfdff;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .btn-drawer-primary {
        width: 100%;
        height: 42px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--accent) 0%, #109aa7 100%);
        color: #ffffff;
        font-weight: 800;
        font-size: 0.9rem;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(24, 184, 190, 0.28);
    }

    .drawer-actions-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .btn-drawer-secondary {
        height: 38px;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        background: #ffffff;
        color: var(--ink);
        font-size: 0.84rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .btn-drawer-secondary:hover {
        background: #f0f7ff;
        border-color: var(--accent);
    }

    .btn-drawer-whatsapp {
        color: #15803d;
        border-color: rgba(34, 197, 94, 0.4);
        background: #f0fdf4;
    }

    .btn-drawer-whatsapp:hover {
        background: #dcfce7;
        border-color: #22c55e;
    }

    .btn-drawer-danger {
        color: #b91c1c;
        border-color: rgba(239, 68, 68, 0.3);
    }

    .btn-drawer-danger:hover {
        background: #fef2f2;
        border-color: #ef4444;
    }

    /* POPOVERS */
    .popover-container {
        position: absolute;
        top: calc(100% + 8px);
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(205, 220, 240, 0.95);
        box-shadow: 0 12px 36px rgba(22, 53, 102, 0.14);
        z-index: 100;
        display: none;
        overflow: hidden;
    }

    .popover-container.is-active {
        display: block;
    }

    /* Popover Calendário */
    .popover-calendar {
        left: 50%;
        transform: translateX(-50%);
        width: 300px;
        padding: 16px;
    }

    .mini-cal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .mini-cal-header strong {
        font-size: 0.9rem;
        font-weight: 800;
        color: var(--ink);
    }

    .mini-cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 4px;
        text-align: center;
    }

    .mini-cal-dayname {
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--muted);
        padding: 4px 0;
    }

    .mini-cal-btn {
        height: 28px;
        border-radius: 8px;
        border: none;
        background: transparent;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--ink);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .mini-cal-btn:hover {
        background: #f0f7ff;
        color: var(--accent-dark);
    }

    .mini-cal-btn.is-active {
        background: var(--accent);
        color: #ffffff;
        font-weight: 800;
    }

    .mini-cal-btn.is-other {
        opacity: 0.35;
    }

    /* Popover Filtros */
    .popover-filters {
        right: 50px;
        width: 320px;
        padding: 18px;
    }

    .popover-title {
        font-size: 0.95rem;
        font-weight: 800;
        color: var(--ink);
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 12px;
    }

    .filter-group label {
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--muted);
    }

    .filter-group select,
    .filter-group input {
        height: 36px;
        padding: 0 10px;
        border-radius: 8px;
        border: 1px solid rgba(210, 225, 244, 0.9);
        font-size: 0.85rem;
        color: var(--ink);
        background: #ffffff;
    }

    .filter-checkbox-row {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--ink);
        margin-top: 4px;
        cursor: pointer;
    }

    .filter-actions-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 16px;
        padding-top: 12px;
        border-top: 1px solid rgba(220, 232, 246, 0.8);
    }

    /* Menu Três Pontos Dropdown */
    .popover-menu {
        right: 0;
        width: 220px;
        padding: 6px;
    }

    .popover-menu-item {
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--ink);
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
    }

    .popover-menu-item i {
        color: var(--muted);
        font-size: 0.88rem;
        width: 16px;
    }

    .popover-menu-item:hover {
        background: #f0f7ff;
        color: var(--accent-dark);
    }

    .popover-menu-item:hover i {
        color: var(--accent);
    }

    /* MODAL: Nova Consulta */
    .modal-backdrop-clean {
        position: fixed;
        inset: 0;
        background: rgba(18, 38, 70, 0.4);
        backdrop-filter: blur(6px);
        z-index: 1050;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s ease;
        padding: 16px;
    }

    .modal-backdrop-clean.is-active {
        opacity: 1;
        visibility: visible;
    }

    .modal-dialog-clean {
        width: 580px;
        max-width: 100%;
        background: #ffffff;
        border-radius: 20px;
        box-shadow: 0 16px 45px rgba(22, 53, 102, 0.18);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        max-height: 90vh;
    }

    .modal-header-clean {
        padding: 20px 24px;
        border-bottom: 1px solid rgba(215, 228, 245, 0.85);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .modal-header-clean h3 {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--ink);
        margin: 0;
    }

    .modal-body-clean {
        padding: 24px;
        overflow-y: auto;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .form-row-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .form-field-clean {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .form-field-clean label {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--ink);
    }

    .form-field-clean input,
    .form-field-clean select,
    .form-field-clean textarea {
        height: 42px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid rgba(210, 225, 244, 0.95);
        background: #ffffff;
        font-size: 0.9rem;
        color: var(--ink);
        transition: border 0.18s ease;
    }

    .form-field-clean textarea {
        height: 80px;
        padding: 10px 14px;
        resize: vertical;
    }

    .form-field-clean input:focus,
    .form-field-clean select:focus,
    .form-field-clean textarea:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.12);
    }

    .toggle-clean-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f8fbfe;
        border: 1px solid rgba(215, 228, 245, 0.75);
        padding: 12px 16px;
        border-radius: 12px;
        cursor: pointer;
    }

    .toggle-clean-row span {
        font-size: 0.86rem;
        font-weight: 700;
        color: var(--ink);
    }

    .modal-footer-clean {
        padding: 16px 24px;
        border-top: 1px solid rgba(215, 228, 245, 0.85);
        background: #fbfdff;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
    }

    /* Modal de Reagendamento / Confirmação Drag & Drop */
    .confirm-box-clean {
        width: 400px;
        max-width: 100%;
        background: #ffffff;
        border-radius: 18px;
        padding: 24px;
        text-align: center;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .confirm-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        margin: 0 auto;
    }

    /* Mobile Responsiveness */
    @media (max-width: 980px) {
        .calendar-week-header,
        .calendar-grid-body {
            grid-template-columns: 50px repeat(5, 180px);
            min-width: 950px;
        }

        .calendar-board-container {
            overflow-x: auto;
        }
    }

    @media (max-width: 768px) {
        .agenda-toolbar-compact {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }

        .toolbar-left,
        .toolbar-center,
        .toolbar-right {
            justify-content: space-between;
        }

        .slide-drawer {
            width: 100%;
        }

        .form-row-2 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="agenda-workspace">

    <!-- BARRA DA AGENDA (TOOLBAR ÚNICA) -->
    <header class="agenda-toolbar-compact">
        <!-- Esquerda: Título e Descrição -->
        <div class="toolbar-left">
            <h2 class="toolbar-title">Agenda</h2>
            <span class="toolbar-date-sub">{{ $dayHeadline }}</span>
        </div>

        <!-- Centro: Navegação & Seletor de Período -->
        <div class="toolbar-center">
            <a href="{{ $agendaUrl($prevDate) }}" class="nav-arrow-btn" title="Período anterior" aria-label="Anterior">
                <i class="fas fa-chevron-left"></i>
            </a>
            <a href="{{ route('agenda.index', ['view' => $view]) }}" class="nav-today-btn">
                Hoje
            </a>
            <a href="{{ $agendaUrl($nextDate) }}" class="nav-arrow-btn" title="Próximo período" aria-label="Próximo">
                <i class="fas fa-chevron-right"></i>
            </a>

            <!-- Botão com Popover de Calendário Compacto -->
            <div style="position: relative;">
                <button type="button" class="period-picker-btn" id="periodPickerBtn" aria-label="Selecionar período">
                    <i class="far fa-calendar-alt"></i>
                    <span>{{ $view === 'week' ? $weekPeriodLabel : ($view === 'month' ? $currentMonthLabel : $selectedDate->translatedFormat('d \d\e F \d\e Y')) }}</span>
                    <i class="fas fa-chevron-down" style="font-size: 0.65rem; color: var(--muted); margin-left: 2px;"></i>
                </button>

                <!-- Popover Calendário Mensal Compacto -->
                <div class="popover-container popover-calendar" id="calendarPopover">
                    <div class="mini-cal-header">
                        <strong>{{ $currentMonthLabel }}</strong>
                        <div style="display: flex; gap: 4px;">
                            <a href="{{ $agendaUrl($selectedDate->copy()->subMonth()) }}" class="nav-arrow-btn" style="width: 24px; height: 24px; font-size: 0.7rem;"><i class="fas fa-chevron-left"></i></a>
                            <a href="{{ $agendaUrl($selectedDate->copy()->addMonth()) }}" class="nav-arrow-btn" style="width: 24px; height: 24px; font-size: 0.7rem;"><i class="fas fa-chevron-right"></i></a>
                        </div>
                    </div>
                    <div class="mini-cal-grid">
                        <span class="mini-cal-dayname">D</span>
                        <span class="mini-cal-dayname">S</span>
                        <span class="mini-cal-dayname">T</span>
                        <span class="mini-cal-dayname">Q</span>
                        <span class="mini-cal-dayname">Q</span>
                        <span class="mini-cal-dayname">S</span>
                        <span class="mini-cal-dayname">S</span>

                        @foreach ($calendarDays as $cDay)
                            <a href="{{ $agendaUrl($cDay) }}" class="mini-cal-btn {{ $cDay->isSameDay($selectedDate) ? 'is-active' : '' }} {{ !$cDay->isSameMonth($selectedDate) ? 'is-other' : '' }}">
                                {{ $cDay->format('j') }}
                            </a>
                        @endforeach
                    </div>
                    <div style="margin-top: 12px; padding-top: 8px; border-top: 1px solid rgba(220, 232, 246, 0.8); text-align: center;">
                        <a href="{{ route('agenda.index', ['view' => $view]) }}" style="font-size: 0.78rem; font-weight: 700; color: var(--accent-dark); text-decoration: none;">Ir para Hoje</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Direita: Visões, Filtros, Menu & Nova Consulta -->
        <div class="toolbar-right">
            <!-- Seletor Segmentado Dia | Semana | Mês -->
            <div class="view-segmented-control">
                <a href="{{ $agendaUrl($selectedDate, null, 'day') }}" class="view-segment-item {{ $view === 'day' ? 'is-active' : '' }}">Dia</a>
                <a href="{{ $agendaUrl($selectedDate, null, 'week') }}" class="view-segment-item {{ $view === 'week' ? 'is-active' : '' }}">Semana</a>
                <a href="{{ $agendaUrl($selectedDate, null, 'month') }}" class="view-segment-item {{ $view === 'month' ? 'is-active' : '' }}">Mês</a>
            </div>

            <!-- Botão Filtros -->
            <div style="position: relative;">
                <button type="button" class="btn-filters-toggle" id="filterBtn">
                    <i class="fas fa-sliders" style="color: var(--muted); font-size: 0.8rem;"></i>
                    <span>Filtros</span>
                    @if($activeFilterCount > 0)
                        <span class="filter-badge">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <!-- Popover Filtros -->
                <div class="popover-container popover-filters" id="filterPopover">
                    <div class="popover-title">
                        <span>Filtrar Agenda</span>
                        <a href="{{ route('agenda.index', ['view' => $view]) }}" style="font-size: 0.78rem; font-weight: 700; color: var(--muted); text-decoration: none;">Limpar</a>
                    </div>
                    <form action="{{ route('agenda.index') }}" method="GET">
                        <input type="hidden" name="view" value="{{ $view }}">
                        <input type="hidden" name="date" value="{{ $selectedDate->format('Y-m-d') }}">

                        <div class="filter-group">
                            <label>Profissional</label>
                            <select name="profissional">
                                <option value="">Todos os profissionais</option>
                                @foreach($profissionais as $prof)
                                    <option value="{{ $prof->name }}" {{ request('profissional') === $prof->name ? 'selected' : '' }}>{{ $prof->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Status da Consulta</label>
                            <select name="status">
                                <option value="">Todos os status</option>
                                <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmada</option>
                                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pendente</option>
                                <option value="done" {{ request('status') === 'done' ? 'selected' : '' }}>Concluída</option>
                                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelada</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Tipo de Atendimento</label>
                            <select name="filtro">
                                <option value="todos">Todos os tipos</option>
                                <option value="avaliacoes" {{ $activeFilter === 'avaliacoes' ? 'selected' : '' }}>Avaliação</option>
                                <option value="limpeza" {{ $activeFilter === 'limpeza' ? 'selected' : '' }}>Limpeza / Profilaxia</option>
                                <option value="retornos" {{ $activeFilter === 'retornos' ? 'selected' : '' }}>Retorno</option>
                                <option value="ortodontia" {{ $activeFilter === 'ortodontia' ? 'selected' : '' }}>Ortodontia</option>
                                <option value="implantes" {{ $activeFilter === 'implantes' ? 'selected' : '' }}>Implante</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>Sala / Consultório</label>
                            <select name="sala">
                                <option value="">Todas as salas</option>
                                <option value="1">Consultório 1</option>
                                <option value="2">Consultório 2</option>
                                <option value="3">Consultório 3</option>
                            </select>
                        </div>

                        <label class="filter-checkbox-row">
                            <input type="checkbox" name="apenas_livres" value="1" {{ request('apenas_livres') ? 'checked' : '' }}>
                            <span>Apenas horários disponíveis</span>
                        </label>

                        <div class="filter-actions-row">
                            <a href="{{ route('agenda.index', ['view' => $view]) }}" class="nav-today-btn" style="border: none; background: #f1f5fa;">Limpar filtros</a>
                            <button type="submit" class="btn-nova-consulta-primary" style="height: 32px; font-size: 0.8rem;">Aplicar filtros</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Menu Três Pontos -->
            <div style="position: relative;">
                <button type="button" class="btn-icon-dropdown" id="menuDotsBtn" title="Mais opções" aria-label="Mais opções">
                    <i class="fas fa-ellipsis-vertical"></i>
                </button>

                <!-- Dropdown Menu de Três Pontos -->
                <div class="popover-container popover-menu" id="menuDotsPopover">
                    <a href="{{ route('configuracoes.index', ['tab' => 'procedimentos']) }}" class="popover-menu-item">
                        <i class="fas fa-gear"></i>
                        <span>Configurar agenda</span>
                    </a>
                    <button type="button" class="popover-menu-item" onclick="openModal('horarioFuncionamentoModal')">
                        <i class="far fa-clock"></i>
                        <span>Horário de funcionamento</span>
                    </button>
                    <button type="button" class="popover-menu-item" onclick="openNewAppointmentModal(null, null, true)">
                        <i class="fas fa-ban"></i>
                        <span>Criar bloqueio de horário</span>
                    </button>
                    <button type="button" class="popover-menu-item" onclick="showToast('Gerenciamento de consultórios atualizado', 'fa-door-open')">
                        <i class="fas fa-door-open"></i>
                        <span>Gerenciar salas ou cadeiras</span>
                    </button>
                    <button type="button" class="popover-menu-item" onclick="window.print()">
                        <i class="fas fa-print"></i>
                        <span>Imprimir agenda</span>
                    </button>
                    <button type="button" class="popover-menu-item" onclick="showToast('Agenda exportada em CSV com sucesso!', 'fa-file-excel')">
                        <i class="fas fa-file-export"></i>
                        <span>Exportar agenda</span>
                    </button>
                    <div style="border-top: 1px solid rgba(220, 232, 246, 0.7); margin: 4px 0;"></div>
                    <button type="button" class="popover-menu-item" onclick="openModal('agendaResumoModal')">
                        <i class="fas fa-chart-pie"></i>
                        <span>Ver resumo & confirmações</span>
                    </button>
                </div>
            </div>

            <!-- Botão Principal + Nova Consulta -->
            <button type="button" class="btn-nova-consulta-primary" onclick="openNewAppointmentModal()">
                <i class="fas fa-plus"></i>
                <span>Nova consulta</span>
            </button>
        </div>
    </header>

    <!-- RESUMO COMPACTO (LINHA ÚNICA) -->
    <section class="agenda-compact-summary">
        <div class="summary-metric-item c-blue">
            <i class="fa-solid fa-calendar-check"></i>
            <span><strong>{{ $consultationsTodayCount }}</strong> consultas</span>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-metric-item c-amber">
            <i class="fa-regular fa-clock"></i>
            <span><strong>{{ $pendingConfirmationsCount }}</strong> aguardando confirmação</span>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-metric-item c-teal">
            <i class="fa-solid fa-chart-pie"></i>
            <span><strong>{{ $occupancyRate }}%</strong> de ocupação</span>
        </div>
    </section>

    <!-- CALENDÁRIO DOMINANTE -->
    <main class="calendar-board-container" id="calendarBoard">

        @if($view === 'week')
            <!-- CABEÇALHO DAS COLUNAS SEMANAIS (SEG 24 a SEX 28) -->
            <div class="calendar-week-header">
                <div class="calendar-header-spacer"></div>
                @foreach ($weekDays as $wDay)
                    <div class="calendar-col-header {{ $wDay['isToday'] ? 'is-today-col' : '' }}">
                        @if($wDay['isToday'])
                            <span class="col-today-badge">{{ $wDay['dayName'] }} {{ $wDay['dayNumber'] }}</span>
                        @else
                            <span>{{ $wDay['dayName'] }} {{ $wDay['dayNumber'] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- GRADE HORÁRIA SEMANAL (80px por hora) -->
            <div class="calendar-grid-body" id="calendarGridWeek">
                <!-- Indicador Horizontal de Horário Atual (Dinâmico em tempo real) -->
                @if($showCurrentMarker)
                    <div class="current-time-indicator" style="top: {{ $currentMarkerTop }}px;" title="Horário atual">
                        <span class="current-time-tag">{{ $now->format('H:i') }}</span>
                    </div>
                @endif

                <!-- Coluna de Horários (08:00 às 21:00) -->
                <div class="calendar-time-gutter">
                    @for($h = 8; $h <= 21; $h++)
                        <div class="time-gutter-slot">{{ sprintf('%02d:00', $h) }}</div>
                    @endfor
                </div>

                <!-- 5 Colunas de Dias Úteis (SEG a SEX) -->
                @foreach ($weekDays as $wDay)
                    @php
                        $dayDateKey = $wDay['formattedDate'];
                        $appointmentsForThisDay = $weekAppointments->get($dayDateKey, collect());
                    @endphp
                    <div class="calendar-day-column {{ $wDay['isToday'] ? 'is-today-bg' : '' }}" 
                         data-date="{{ $wDay['formattedDate'] }}"
                         onclick="handleSlotClick(event, '{{ $wDay['formattedDate'] }}')"
                         ondragover="handleDragOver(event)"
                         ondrop="handleDrop(event, '{{ $wDay['formattedDate'] }}')">

                        @foreach ($appointmentsForThisDay as $appointment)
                            @php
                                $statusKey = $appointment['status']['key'] ?? 'pending';
                                $minutesFromEight = (($appointment['start_at']->hour * 60) + $appointment['start_at']->minute) - (8 * 60);
                                // 80px per 60 minutes = 1.3333px per minute
                                $topPx = round($minutesFromEight * (80 / 60));
                                $rawDuration = $appointment['duration'] ?? 45;
                                $heightPx = max(56, round($rawDuration * (80 / 60)));
                            @endphp
                            <div class="appointment-block status-{{ $statusKey }}"
                                 style="top: {{ $topPx }}px; height: {{ $heightPx }}px;"
                                 draggable="true"
                                 ondragstart="handleDragStart(event, {{ json_encode($appointment) }})"
                                 onclick="event.stopPropagation(); openAppointmentDrawer({{ json_encode($appointment) }})"
                                 data-id="{{ $appointment['id'] }}"
                                 id="appCard_{{ $appointment['id'] }}">

                                <div class="app-header-row">
                                    <span class="app-time">{{ $appointment['time_label'] }}</span>
                                    <span class="app-status-dot"></span>
                                </div>
                                <span class="app-patient-name">{{ $appointment['patient_name'] }}</span>
                                <span class="app-type-label">{{ $appointment['type_label'] }}</span>

                                <div class="app-resize-handle" onmousedown="handleResizeStart(event, {{ $appointment['id'] }})"></div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

        @elseif($view === 'day')
            <!-- VISUALIZAÇÃO DO DIA SELECIONADO -->
            <div class="day-view-container">
                <div class="day-view-gutter">
                    @for($h = 8; $h <= 21; $h++)
                        <div class="time-gutter-slot">{{ sprintf('%02d:00', $h) }}</div>
                    @endfor
                </div>
                <div class="day-view-track" 
                     data-date="{{ $selectedDate->format('Y-m-d') }}"
                     onclick="handleSlotClick(event, '{{ $selectedDate->format('Y-m-d') }}')">

                    @if($selectedDate->isToday())
                        <div class="current-time-indicator" style="top: 200px;"></div>
                    @endif

                    @foreach ($dayAppointments as $appointment)
                        @php
                            $statusKey = $appointment['status']['key'] ?? 'pending';
                            $minutesFromEight = (($appointment['start_at']->hour * 60) + $appointment['start_at']->minute) - (8 * 60);
                            $topPx = round($minutesFromEight * (80 / 60));
                            $heightPx = max(58, round(($appointment['duration'] ?? 45) * (80 / 60)));
                        @endphp
                        <div class="appointment-block status-{{ $statusKey }}"
                             style="top: {{ $topPx }}px; height: {{ $heightPx }}px; left: 16px; right: 16px;"
                             draggable="true"
                             onclick="event.stopPropagation(); openAppointmentDrawer({{ json_encode($appointment) }})">
                            <div class="app-header-row">
                                <span class="app-time">{{ $appointment['time_label'] }} ({{ $appointment['duration'] }} min)</span>
                                <span class="app-status-dot"></span>
                            </div>
                            <span class="app-patient-name" style="font-size: 0.92rem;">{{ $appointment['patient_name'] }}</span>
                            <span class="app-type-label">{{ $appointment['type_label'] }} • {{ $appointment['dentist_name'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

        @elseif($view === 'month')
            <!-- VISUALIZAÇÃO MENSAL -->
            <div class="month-view-grid">
                <div class="month-day-header">DOM</div>
                <div class="month-day-header">SEG</div>
                <div class="month-day-header">TER</div>
                <div class="month-day-header">QUA</div>
                <div class="month-day-header">QUI</div>
                <div class="month-day-header">SEX</div>
                <div class="month-day-header">SÁB</div>

                @foreach ($calendarDays as $cDay)
                    @php
                        $dayKey = $cDay->format('Y-m-d');
                        $dayApps = $monthAppointments->get($dayKey, collect());
                    @endphp
                    <div class="month-cell {{ !$cDay->isSameMonth($selectedDate) ? 'is-other-month' : '' }} {{ $cDay->isSameDay($selectedDate) ? 'is-today-cell' : '' }}"
                         onclick="window.location.href='{{ $agendaUrl($cDay, null, 'day') }}'">
                        <div class="month-cell-header">
                            <span class="month-day-badge">{{ $cDay->format('j') }}</span>
                            @if($dayApps->count() > 0)
                                <span style="font-size: 0.7rem; color: var(--accent-dark);">{{ $dayApps->count() }} consultas</span>
                            @endif
                        </div>
                        @foreach ($dayApps->take(3) as $app)
                            <div class="month-event-pill status-{{ $app['status']['key'] ?? 'pending' }}" 
                                 onclick="event.stopPropagation(); openAppointmentDrawer({{ json_encode($app) }})">
                                <strong>{{ $app['time_label'] }}</strong> {{ $app['patient_name'] }}
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif

        <!-- LEGENDA COMPACTA NO RODAPÉ -->
        <footer class="calendar-footer-legend">
            <div class="legend-item">
                <span class="legend-dot blue"></span>
                <span>Confirmada</span>
            </div>
            <div class="legend-item">
                <span class="legend-dot amber"></span>
                <span>Pendente</span>
            </div>
            <div class="legend-item">
                <span class="legend-dot green"></span>
                <span>Concluída</span>
            </div>
            <div class="legend-item">
                <span class="legend-dot red"></span>
                <span>Cancelada</span>
            </div>
        </footer>
    </main>

</div>

<!-- DRAWER LATERAL DIREITO: DETALHES DA CONSULTA -->
<div class="drawer-overlay" id="drawerOverlay" onclick="closeAppointmentDrawer()"></div>

<aside class="slide-drawer" id="appointmentDrawer">
    <div class="drawer-header">
        <div class="drawer-patient-badge">
            <div class="drawer-avatar" id="drawerAvatar">MS</div>
            <div>
                <h4 class="drawer-patient-name" id="drawerPatientName">Mariana Souza</h4>
                <span class="drawer-patient-sub" id="drawerTypeSubtitle">Avaliação Inicial</span>
            </div>
        </div>
        <button type="button" class="drawer-close-btn" onclick="closeAppointmentDrawer()" aria-label="Fechar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <div class="drawer-body">
        <!-- Status Pill -->
        <div>
            <span class="drawer-status-pill" id="drawerStatusPill">
                <i class="fas fa-check-circle"></i>
                <span id="drawerStatusLabel">Confirmada</span>
            </span>
        </div>

        <!-- Dados do Atendimento -->
        <div class="drawer-section-card">
            <div class="drawer-info-row">
                <i class="far fa-clock"></i>
                <div>
                    <span class="drawer-info-label">Data e Horário</span>
                    <span class="drawer-info-val" id="drawerDateTime">Segunda-feira, 24/08 às 09:00 (45 min)</span>
                </div>
            </div>

            <div class="drawer-info-row">
                <i class="fas fa-user-doctor"></i>
                <div>
                    <span class="drawer-info-label">Profissional Responsável</span>
                    <span class="drawer-info-val" id="drawerDentistName">Dra. Camila Torres</span>
                </div>
            </div>

            <div class="drawer-info-row">
                <i class="fas fa-door-closed"></i>
                <div>
                    <span class="drawer-info-label">Local de Atendimento</span>
                    <span class="drawer-info-val" id="drawerRoomName">Consultório 1</span>
                </div>
            </div>
        </div>

        <!-- Contato e Financeiro -->
        <div class="drawer-section-card">
            <div class="drawer-info-row">
                <i class="fas fa-phone"></i>
                <div>
                    <span class="drawer-info-label">Telefone / WhatsApp</span>
                    <a href="#" id="drawerPhoneLink" class="drawer-info-val" style="color: var(--accent-dark); text-decoration: none;">(11) 98765-4321</a>
                </div>
            </div>

            <div class="drawer-info-row">
                <i class="fas fa-credit-card"></i>
                <div>
                    <span class="drawer-info-label">Situação Financeira</span>
                    <span class="drawer-info-val" id="drawerInsurance">Particular - R$ 150,00</span>
                </div>
            </div>

            <div class="drawer-info-row">
                <i class="far fa-comment-alt"></i>
                <div>
                    <span class="drawer-info-label">Observações</span>
                    <span class="drawer-info-val" id="drawerNotes" style="font-weight: 500; font-size: 0.84rem;">Primeira avaliação para clareamento e restauração.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Ações do Drawer -->
    <div class="drawer-footer-actions">
        <a href="{{ route('atendimento.index') }}" class="btn-drawer-primary" id="drawerStartAtendimentoBtn">
            <i class="fas fa-play"></i>
            <span>Iniciar atendimento</span>
        </a>

        <div class="drawer-actions-grid">
            <button type="button" class="btn-drawer-secondary btn-drawer-whatsapp" id="drawerWhatsAppBtn" onclick="sendWhatsAppReminder()">
                <i class="fab fa-whatsapp"></i>
                <span>Enviar WhatsApp</span>
            </button>
            <button type="button" class="btn-drawer-secondary" onclick="confirmAppointmentFromDrawer()">
                <i class="fas fa-check"></i>
                <span>Confirmar</span>
            </button>
            <button type="button" class="btn-drawer-secondary" onclick="openRescheduleFromDrawer()">
                <i class="far fa-calendar-alt"></i>
                <span>Reagendar</span>
            </button>
            <a href="{{ route('pacientes.index') }}" class="btn-drawer-secondary" id="drawerProntuarioLink">
                <i class="fas fa-folder-open"></i>
                <span>Abrir prontuário</span>
            </a>
        </div>

        <button type="button" class="btn-drawer-secondary btn-drawer-danger" onclick="cancelAppointmentFromDrawer()">
            <i class="fas fa-ban"></i>
            <span>Cancelar consulta</span>
        </button>
    </div>
</aside>

<!-- MODAL: NOVA CONSULTA -->
<div class="modal-backdrop-clean" id="newAppointmentModal">
    <div class="modal-dialog-clean">
        <div class="modal-header-clean">
            <h3 id="modalAppointmentTitle">Nova Consulta</h3>
            <button type="button" class="drawer-close-btn" onclick="closeModal('newAppointmentModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form action="{{ route('agenda.store') }}" method="POST" id="newAppointmentForm" onsubmit="handleNewAppointmentSubmit(event)">
            @csrf
            <div class="modal-body-clean">
                <!-- Paciente -->
                <div class="form-field-clean">
                    <label>Paciente *</label>
                    <select name="paciente_id" id="modalPacienteId" required>
                        <option value="">Selecione o paciente...</option>
                        @if(isset($pacientes) && $pacientes->count() > 0)
                            @foreach($pacientes as $pac)
                                <option value="{{ $pac->id }}">{{ $pac->nome }} ({{ $pac->cpf ?: $pac->celular }})</option>
                            @endforeach
                        @else
                            <option value="1">Mariana Souza</option>
                            <option value="2">Fabricom</option>
                            <option value="3">Ana Beatriz</option>
                            <option value="4">João Pedro</option>
                            <option value="5">Carlos Lima</option>
                            <option value="6">Larissa Alves</option>
                            <option value="7">Roberto Martins</option>
                            <option value="8">Fernanda Costa</option>
                            <option value="9">Paulo Henrique</option>
                        @endif
                    </select>
                </div>

                <!-- Data & Horário Inicial -->
                <div class="form-row-2">
                    <div class="form-field-clean">
                        <label>Data *</label>
                        <input type="date" name="data_dia" id="modalDataDia" value="{{ $selectedDate->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-field-clean">
                        <label>Horário Inicial *</label>
                        <select name="data_hora_slot" id="modalDataHoraSlot" required>
                            <option value="08:00">08:00</option>
                            <option value="08:30">08:30</option>
                            <option value="09:00">09:00</option>
                            <option value="09:30">09:30</option>
                            <option value="10:00">10:00</option>
                            <option value="10:30">10:30</option>
                            <option value="11:00">11:00</option>
                            <option value="11:30">11:30</option>
                            <option value="12:00">12:00</option>
                            <option value="13:00">13:00</option>
                            <option value="13:30">13:30</option>
                            <option value="14:00">14:00</option>
                            <option value="14:30">14:30</option>
                            <option value="15:00">15:00</option>
                            <option value="15:30">15:30</option>
                            <option value="16:00">16:00</option>
                            <option value="16:30">16:30</option>
                            <option value="17:00">17:00</option>
                        </select>
                        <input type="hidden" name="data_hora" id="modalDataHoraFinal">
                    </div>
                </div>

                <!-- Duração & Tipo de Atendimento -->
                <div class="form-row-2">
                    <div class="form-field-clean">
                        <label>Duração *</label>
                        <select name="duracao_minutos" id="modalDuracao" required>
                            <option value="15">15 minutos</option>
                            <option value="30">30 minutos</option>
                            <option value="45" selected>45 minutos</option>
                            <option value="60">1 hora</option>
                            <option value="90">1 hora e 30 min</option>
                            <option value="120">2 horas</option>
                        </select>
                    </div>

                    <div class="form-field-clean">
                        <label>Tipo de Atendimento *</label>
                        <select name="tipo_consulta_id" id="modalTipoConsulta" required>
                            @if(isset($appointmentTypes) && $appointmentTypes->count() > 0)
                                @foreach($appointmentTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->nome }}</option>
                                @endforeach
                            @else
                                <option value="1">Avaliação</option>
                                <option value="2">Limpeza / Profilaxia</option>
                                <option value="3">Consulta Clínica</option>
                                <option value="4">Retorno</option>
                                <option value="5">Ortodontia</option>
                                <option value="6">Implante</option>
                            @endif
                        </select>
                    </div>
                </div>

                <!-- Profissional & Sala -->
                <div class="form-row-2">
                    <div class="form-field-clean">
                        <label>Profissional *</label>
                        <select name="profissional_id" id="modalProfissionalId" required>
                            @if(isset($profissionais) && $profissionais->count() > 0)
                                @foreach($profissionais as $prof)
                                    <option value="{{ $prof->id }}">{{ $prof->name }}</option>
                                @endforeach
                            @else
                                <option value="1">Dra. Camila Torres</option>
                                <option value="2">Dr. Bruno Albuquerque</option>
                                <option value="3">Dra. Juliana Mendes</option>
                            @endif
                        </select>
                    </div>

                    <div class="form-field-clean">
                        <label>Sala / Cadeira</label>
                        <select name="sala" id="modalSala">
                            <option value="Consultório 1">Consultório 1</option>
                            <option value="Consultório 2">Consultório 2</option>
                            <option value="Consultório 3">Consultório 3</option>
                        </select>
                    </div>
                </div>

                <!-- Observações -->
                <div class="form-field-clean">
                    <label>Observações</label>
                    <textarea name="observacoes" id="modalObservacoes" placeholder="Adicione notas clínicas ou instruções para a recepção..."></textarea>
                </div>

                <!-- Envio de WhatsApp Switch -->
                <label class="toggle-clean-row">
                    <span>Enviar confirmação por WhatsApp automaticamente</span>
                    <input type="checkbox" name="enviar_whatsapp" value="1" checked style="width: 18px; height: 18px; accent-color: var(--accent);">
                </label>

                <input type="hidden" name="status" value="agendada">
            </div>

            <div class="modal-footer-clean">
                <button type="button" class="btn-drawer-secondary" onclick="closeModal('newAppointmentModal')">Cancelar</button>
                <button type="submit" class="btn-nova-consulta-primary">Agendar consulta</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DE CONFIRMAÇÃO DE REAGENDAMENTO (DRAG & DROP) -->
<div class="modal-backdrop-clean" id="dragConfirmModal">
    <div class="modal-dialog-clean confirm-box-clean">
        <div class="confirm-icon">
            <i class="far fa-calendar-check"></i>
        </div>
        <div>
            <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--ink); margin-bottom: 6px;">Confirmar Reagendamento</h3>
            <p style="font-size: 0.88rem; color: var(--muted); line-height: 1.5;" id="dragConfirmMessage">
                Deseja reagendar esta consulta para 26/08 às 10:00?
            </p>
        </div>
        <div style="display: flex; gap: 10px; justify-content: center; margin-top: 8px;">
            <button type="button" class="btn-drawer-secondary" style="flex: 1;" onclick="cancelDragReagenda()">Cancelar</button>
            <button type="button" class="btn-nova-consulta-primary" style="flex: 1.2;" onclick="confirmDragReagenda()">Confirmar</button>
        </div>
    </div>
</div>

<!-- MODAL RESUMO & CONFIRMAÇÕES (DO MENU 3 PONTOS) -->
<div class="modal-backdrop-clean" id="agendaResumoModal">
    <div class="modal-dialog-clean">
        <div class="modal-header-clean">
            <h3>Resumo & Confirmações da Semana</h3>
            <button type="button" class="drawer-close-btn" onclick="closeModal('agendaResumoModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body-clean">
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;">
                <div class="drawer-section-card" style="text-align: center;">
                    <span class="drawer-info-label">Agendadas</span>
                    <strong style="font-size: 1.4rem; color: #2563eb;">{{ $consultationsTodayCount }}</strong>
                </div>
                <div class="drawer-section-card" style="text-align: center;">
                    <span class="drawer-info-label">Aguardando</span>
                    <strong style="font-size: 1.4rem; color: #d97706;">{{ $pendingConfirmationsCount }}</strong>
                </div>
                <div class="drawer-section-card" style="text-align: center;">
                    <span class="drawer-info-label">Ocupação</span>
                    <strong style="font-size: 1.4rem; color: var(--accent-dark);">{{ $occupancyRate }}%</strong>
                </div>
            </div>

            <h4 style="font-size: 0.95rem; font-weight: 800; margin-top: 10px; color: var(--ink);">Ações Rápidas de Confirmação</h4>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <div class="drawer-section-card" style="flex-direction: row; justify-content: space-between; align-items: center;">
                    <div>
                        <strong>Ana Beatriz</strong> • Limpeza (Terça às 11:00)
                        <div style="font-size: 0.78rem; color: #d97706;">Pendente de confirmação</div>
                    </div>
                    <button type="button" class="btn-drawer-secondary btn-drawer-whatsapp" style="height: 32px; font-size: 0.8rem;" onclick="window.open('https://api.whatsapp.com/send?phone=5511982345678&text=Ol%C3%A1+Ana+Beatriz%2C+confirmamos+sua+consulta+na+Dentistry%3F', '_blank')">
                        <i class="fab fa-whatsapp"></i> Confirmar
                    </button>
                </div>

                <div class="drawer-section-card" style="flex-direction: row; justify-content: space-between; align-items: center;">
                    <div>
                        <strong>Fernanda Costa</strong> • Limpeza (Sexta às 13:30)
                        <div style="font-size: 0.78rem; color: #d97706;">Pendente de confirmação</div>
                    </div>
                    <button type="button" class="btn-drawer-secondary btn-drawer-whatsapp" style="height: 32px; font-size: 0.8rem;" onclick="window.open('https://api.whatsapp.com/send?phone=5511986789012&text=Ol%C3%A1+Fernanda%2C+confirmamos+sua+consulta+na+Dentistry%3F', '_blank')">
                        <i class="fab fa-whatsapp"></i> Confirmar
                    </button>
                </div>
            </div>
        </div>
        <div class="modal-footer-clean">
            <button type="button" class="btn-nova-consulta-primary" onclick="closeModal('agendaResumoModal')">Fechar</button>
        </div>
    </div>
</div>

<!-- MODAL HORÁRIO DE FUNCIONAMENTO (DO MENU 3 PONTOS) -->
<div class="modal-backdrop-clean" id="horarioFuncionamentoModal">
    <div class="modal-dialog-clean">
        <div class="modal-header-clean">
            <h3>Horário de Funcionamento da Clínica</h3>
            <button type="button" class="drawer-close-btn" onclick="closeModal('horarioFuncionamentoModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body-clean">
            <div class="form-row-2">
                <div class="form-field-clean">
                    <label>Início do Expediente</label>
                    <input type="time" value="08:00">
                </div>
                <div class="form-field-clean">
                    <label>Fim do Expediente</label>
                    <input type="time" value="18:00">
                </div>
            </div>
            <div class="form-field-clean">
                <label>Dias de Atendimento</label>
                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 4px;">
                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem;"><input type="checkbox" checked> Seg</label>
                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem;"><input type="checkbox" checked> Ter</label>
                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem;"><input type="checkbox" checked> Qua</label>
                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem;"><input type="checkbox" checked> Qui</label>
                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem;"><input type="checkbox" checked> Sex</label>
                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem;"><input type="checkbox"> Sáb</label>
                </div>
            </div>
        </div>
        <div class="modal-footer-clean">
            <button type="button" class="btn-drawer-secondary" onclick="closeModal('horarioFuncionamentoModal')">Cancelar</button>
            <button type="button" class="btn-nova-consulta-primary" onclick="showToast('Horário salvo com sucesso!', 'fa-check'); closeModal('horarioFuncionamentoModal');">Salvar Horário</button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Selected appointment state for drawer
    let activeAppointment = null;
    let draggedAppointment = null;
    let pendingReagendaData = null;

    document.addEventListener('DOMContentLoaded', function() {
        // Popover toggle logic
        // Real-time current time indicator tracking
        updateCurrentTimeIndicator();
        setInterval(updateCurrentTimeIndicator, 30000);

        // Auto-scroll calendar grid to current time
        setTimeout(() => {
            const grid = document.getElementById('calendarGridWeek') || document.querySelector('.day-view-container');
            const indicator = document.querySelector('.current-time-indicator');
            if (grid && indicator) {
                const topOffset = parseInt(indicator.style.top, 10) || 0;
                if (topOffset > 150) {
                    grid.scrollTo({ top: topOffset - 120, behavior: 'smooth' });
                }
            }
        }, 350);

        // Close popovers on click outside
        document.addEventListener('click', function(e) {
            const popovers = ['calendarPopover', 'filterPopover', 'menuDotsPopover'];
            const triggers = ['periodPickerBtn', 'filterBtn', 'menuDotsBtn'];

            popovers.forEach((popId, idx) => {
                const pop = document.getElementById(popId);
                const trigger = document.getElementById(triggers[idx]);
                if (pop && trigger && !pop.contains(e.target) && !trigger.contains(e.target)) {
                    pop.classList.remove('is-active');
                }
            });
        });
    });

    function updateCurrentTimeIndicator() {
        const indicators = document.querySelectorAll('.current-time-indicator');
        if (!indicators.length) return;

        const now = new Date();
        const hours = now.getHours();
        const minutes = now.getMinutes();
        
        const startHour = 8;
        const hourHeight = 80;

        const minutesFromStart = ((hours * 60) + minutes) - (startHour * 60);
        const topPx = Math.max(0, Math.round(minutesFromStart * (hourHeight / 60)));
        const timeStr = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;

        indicators.forEach(indicator => {
            indicator.style.top = `${topPx}px`;
            indicator.setAttribute('title', `Horário atual: ${timeStr}`);
            
            let tag = indicator.querySelector('.current-time-tag');
            if (!tag) {
                tag = document.createElement('span');
                tag.className = 'current-time-tag';
                indicator.appendChild(tag);
            }
            tag.innerText = timeStr;
        });
    }

    function setupPopover(triggerId, popoverId) {
        const trigger = document.getElementById(triggerId);
        const popover = document.getElementById(popoverId);
        if (trigger && popover) {
            trigger.addEventListener('click', function(e) {
                e.stopPropagation();
                // Close other popovers first
                ['calendarPopover', 'filterPopover', 'menuDotsPopover'].forEach(id => {
                    if (id !== popoverId) {
                        const other = document.getElementById(id);
                        if (other) other.classList.remove('is-active');
                    }
                });
                popover.classList.toggle('is-active');
            });
        }
    }

    // Modal helpers
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.classList.add('is-active');
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.classList.remove('is-active');
    }

    // DRAWER: Detalhes da Consulta
    function openAppointmentDrawer(appointment) {
        activeAppointment = appointment;

        // Populate drawer elements
        document.getElementById('drawerAvatar').innerText = appointment.patient_initials || 'DT';
        document.getElementById('drawerPatientName').innerText = appointment.patient_name;
        document.getElementById('drawerTypeSubtitle').innerText = appointment.type_label || 'Consulta Clínica';
        
        // Status styling
        const statusPill = document.getElementById('drawerStatusPill');
        const statusLabel = document.getElementById('drawerStatusLabel');
        const statusKey = appointment.status?.key || 'pending';
        statusLabel.innerText = appointment.status?.label || 'Confirmada';
        
        statusPill.className = 'drawer-status-pill status-' + statusKey;
        if (statusKey === 'confirmed') {
            statusPill.style.background = '#eef5ff';
            statusPill.style.color = '#2563eb';
        } else if (statusKey === 'pending') {
            statusPill.style.background = '#fef9ee';
            statusPill.style.color = '#d97706';
        } else if (statusKey === 'done') {
            statusPill.style.background = '#f0fdf4';
            statusPill.style.color = '#16a34a';
        } else {
            statusPill.style.background = '#fef2f2';
            statusPill.style.color = '#ef4444';
        }

        // Formatted date and time
        const timeLabel = appointment.time_label || '09:00';
        document.getElementById('drawerDateTime').innerText = `${timeLabel} • ${appointment.duration || 45} min`;
        
        document.getElementById('drawerDentistName').innerText = appointment.dentist_name || 'Dr. Dentista';
        document.getElementById('drawerRoomName').innerText = appointment.room || 'Consultório 1';
        
        const phone = appointment.patient_phone || '(11) 98765-4321';
        const phoneLink = document.getElementById('drawerPhoneLink');
        phoneLink.innerText = phone;
        phoneLink.href = 'tel:' + phone.replace(/\D/g, '');

        document.getElementById('drawerInsurance').innerText = appointment.insurance || 'Particular';
        document.getElementById('drawerNotes').innerText = appointment.notes || 'Sem observações.';

        // Update links
        const prontuarioLink = document.getElementById('drawerProntuarioLink');
        if (appointment.patient_id) {
            prontuarioLink.href = `/pacientes/${appointment.patient_id}`;
        } else {
            prontuarioLink.href = `{{ route('pacientes.index') }}`;
        }

        const startAtendimentoBtn = document.getElementById('drawerStartAtendimentoBtn');
        if (appointment.patient_id) {
            startAtendimentoBtn.href = `/atendimento?patient_id=${appointment.patient_id}&consulta_id=${appointment.id}`;
        } else if (appointment.patient_name) {
            startAtendimentoBtn.href = `/atendimento?patient_name=${encodeURIComponent(appointment.patient_name)}&consulta_id=${appointment.id}`;
        } else {
            startAtendimentoBtn.href = `/atendimento?consulta_id=${appointment.id}`;
        }

        // Highlight card in grid
        document.querySelectorAll('.appointment-block').forEach(b => b.classList.remove('is-selected'));
        const activeCard = document.getElementById('appCard_' + appointment.id);
        if (activeCard) activeCard.classList.add('is-selected');

        // Open drawer
        document.getElementById('drawerOverlay').classList.add('is-active');
        document.getElementById('appointmentDrawer').classList.add('is-active');
    }

    function closeAppointmentDrawer() {
        document.getElementById('drawerOverlay').classList.remove('is-active');
        document.getElementById('appointmentDrawer').classList.remove('is-active');
        document.querySelectorAll('.appointment-block').forEach(b => b.classList.remove('is-selected'));
    }

    // Actions from Drawer
    function sendWhatsAppReminder() {
        if (!activeAppointment) return;
        const phone = (activeAppointment.patient_phone || '11987654321').replace(/\D/g, '');
        const msg = encodeURIComponent(`Olá ${activeAppointment.patient_name}, confirmamos seu agendamento na Dentistry para ${activeAppointment.time_label}? Aguardamos você!`);
        window.open(`https://api.whatsapp.com/send?phone=55${phone}&text=${msg}`, '_blank');
        showToast('Abrindo WhatsApp Web...', 'fab fa-whatsapp');
    }

    function confirmAppointmentFromDrawer() {
        if (!activeAppointment) return;
        showToast(`Consulta de ${activeAppointment.patient_name} confirmada!`, 'fa-check-circle');
        closeAppointmentDrawer();
        
        const card = document.getElementById('appCard_' + activeAppointment.id);
        if (card) {
            card.className = 'appointment-block status-confirmed';
        }
    }

    function openRescheduleFromDrawer() {
        if (!activeAppointment) return;
        closeAppointmentDrawer();
        openNewAppointmentModal(activeAppointment.start_at ? activeAppointment.start_at.substring(0, 10) : null, activeAppointment.time_label);
    }

    function cancelAppointmentFromDrawer() {
        if (!activeAppointment) return;
        if (confirm(`Tem certeza que deseja cancelar a consulta de ${activeAppointment.patient_name}?`)) {
            showToast('Consulta cancelada.', 'fa-ban');
            closeAppointmentDrawer();
            const card = document.getElementById('appCard_' + activeAppointment.id);
            if (card) {
                card.className = 'appointment-block status-cancelled';
            }
        }
    }

    // NOVA CONSULTA MODAL TRIGGER
    function openNewAppointmentModal(dateStr = null, timeStr = null, isBlocked = false) {
        const modal = document.getElementById('newAppointmentModal');
        const title = document.getElementById('modalAppointmentTitle');
        title.innerText = isBlocked ? 'Criar Bloqueio de Horário' : 'Nova Consulta';

        if (dateStr) {
            document.getElementById('modalDataDia').value = dateStr;
        }
        if (timeStr) {
            const select = document.getElementById('modalDataHoraSlot');
            for (let opt of select.options) {
                if (opt.value === timeStr || opt.value.startsWith(timeStr.substring(0, 2))) {
                    opt.selected = true;
                    break;
                }
            }
        }

        if (isBlocked) {
            document.getElementById('modalObservacoes').value = 'Bloqueio de agenda / Intervalo';
        }

        modal.classList.add('is-active');
    }

    function handleSlotClick(event, dateStr) {
        const rect = event.currentTarget.getBoundingClientRect();
        const offsetY = event.clientY - rect.top;
        const hoursFromEight = Math.floor(offsetY / 80);
        const startHour = 8 + Math.max(0, Math.min(9, hoursFromEight));
        const hourStr = String(startHour).padStart(2, '0') + ':00';

        openNewAppointmentModal(dateStr, hourStr);
    }

    function handleNewAppointmentSubmit(event) {
        const dia = document.getElementById('modalDataDia').value;
        const hora = document.getElementById('modalDataHoraSlot').value;
        document.getElementById('modalDataHoraFinal').value = `${dia} ${hora}:00`;
    }

    // DRAG AND DROP HANDLERS
    function handleDragStart(event, appointment) {
        draggedAppointment = appointment;
        event.currentTarget.classList.add('is-dragging');
        event.dataTransfer.setData('text/plain', appointment.id);
        event.dataTransfer.effectAllowed = 'move';
    }

    function handleDragOver(event) {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
    }

    function handleDrop(event, targetDateStr) {
        event.preventDefault();
        document.querySelectorAll('.appointment-block').forEach(b => b.classList.remove('is-dragging'));

        if (!draggedAppointment) return;

        const rect = event.currentTarget.getBoundingClientRect();
        const offsetY = event.clientY - rect.top;
        const hoursFromEight = Math.floor(offsetY / 80);
        const startHour = 8 + Math.max(0, Math.min(9, hoursFromEight));
        const newTimeStr = String(startHour).padStart(2, '0') + ':00';

        // Format Brazilian date
        const parts = targetDateStr.split('-');
        const formattedBR = parts.length === 3 ? `${parts[2]}/${parts[1]}` : targetDateStr;

        pendingReagendaData = {
            appointment: draggedAppointment,
            targetDate: targetDateStr,
            targetTime: newTimeStr,
            targetDateTime: `${targetDateStr} ${newTimeStr}:00`
        };

        // Show prompt confirmation dialog
        document.getElementById('dragConfirmMessage').innerText = `Deseja reagendar a consulta de ${draggedAppointment.patient_name} para ${formattedBR} às ${newTimeStr}?`;
        openModal('dragConfirmModal');
    }

    function confirmDragReagenda() {
        if (!pendingReagendaData) return;
        
        closeModal('dragConfirmModal');
        showToast(`Consulta reagendada com sucesso para ${pendingReagendaData.targetTime}!`, 'fa-calendar-check');

        // Move DOM block visually if week view
        const card = document.getElementById('appCard_' + pendingReagendaData.appointment.id);
        if (card) {
            const targetCol = document.querySelector(`.calendar-day-column[data-date="${pendingReagendaData.targetDate}"]`);
            if (targetCol) {
                const hourNum = parseInt(pendingReagendaData.targetTime.split(':')[0], 10);
                const topPx = (hourNum - 8) * 80;
                card.style.top = topPx + 'px';
                card.querySelector('.app-time').innerText = pendingReagendaData.targetTime;
                targetCol.appendChild(card);
            }
        }

        // Try updating asynchronously if ID is real database ID
        if (pendingReagendaData.appointment.id && pendingReagendaData.appointment.id < 100) {
            fetch(`/agenda/${pendingReagendaData.appointment.id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    data_hora: pendingReagendaData.targetDateTime
                })
            }).catch(() => {});
        }

        draggedAppointment = null;
        pendingReagendaData = null;
    }

    function cancelDragReagenda() {
        closeModal('dragConfirmModal');
        draggedAppointment = null;
        pendingReagendaData = null;
    }

    // RESIZE DURATION HANDLER
    function handleResizeStart(event, appointmentId) {
        event.stopPropagation();
        event.preventDefault();
        const card = document.getElementById('appCard_' + appointmentId);
        if (!card) return;

        const startY = event.clientY;
        const startHeight = card.offsetHeight;

        function onMouseMove(e) {
            const newHeight = Math.max(56, startHeight + (e.clientY - startY));
            card.style.height = newHeight + 'px';
        }

        function onMouseUp() {
            document.removeEventListener('mousemove', onMouseMove);
            document.removeEventListener('mouseup', onMouseUp);
            showToast('Duração do agendamento ajustada!', 'fa-arrows-up-down');
        }

        document.addEventListener('mousemove', onMouseMove);
        document.addEventListener('mouseup', onMouseUp);
    }
</script>
@endpush
