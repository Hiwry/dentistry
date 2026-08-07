@extends('layouts.app')

@section('page-title', 'Agenda')

@php
    $user = Auth::user();
    $tenantId = $user?->tenant_id;

    $agendaUrl = function (\Illuminate\Support\Carbon $date, ?string $filter = null, ?string $viewType = null, $selectedId = null) use ($activeFilter, $view) {
        return route('agenda.index', array_filter([
            'date' => $date->format('Y-m-d'),
            'filtro' => $filter && $filter !== 'todos' ? $filter : ($filter === null ? ($activeFilter !== 'todos' ? $activeFilter : null) : null),
            'view' => ($viewType ?? $view) !== 'day' ? ($viewType ?? $view) : null,
            'selected_id' => $selectedId,
        ]));
    };

    $initials = function (?string $name) {
        return collect(preg_split('/\s+/', trim($name ?: 'Dentistry')))
            ->filter()
            ->take(2)
            ->map(function ($part) {
                return strtoupper(mb_substr($part, 0, 1));
            })
            ->implode('');
    };

    $summary = [
        [
            'label' => 'Retornos',
            'value' => $dayAppointments->filter(fn ($appointment) => $appointment['kind'] === 'return')->count(),
            'icon' => 'fa-rotate-left',
        ],
        [
            'label' => 'Primeiras consultas',
            'value' => $dayAppointments->filter(fn ($appointment) => $appointment['kind'] === 'first')->count(),
            'icon' => 'fa-user-plus',
        ],
        [
            'label' => 'Procedimentos',
            'value' => $dayAppointments->filter(fn ($appointment) => $appointment['kind'] === 'procedure')->count(),
            'icon' => 'fa-tooth',
        ],
        [
            'label' => 'Encaixes',
            'value' => $dayAppointments->filter(fn ($appointment) => $appointment['is_walkin'])->count(),
            'icon' => 'fa-bolt',
        ],
    ];

    $selectedAppointment = $selectedAppointment ?? $visibleAppointments
        ->firstWhere('status.key', 'live')
        ?? $visibleAppointments->firstWhere('status.key', 'pending')
        ?? $visibleAppointments->firstWhere('status.key', 'confirmed')
        ?? $visibleAppointments->first()
        ?? $dayAppointments->first();

@endphp

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .timeline-track {
        cursor: pointer;
    }
    .week-column, .month-day-cell {
        cursor: pointer;
    }
    .week-column:hover {
        background: rgba(22, 53, 102, 0.02);
    }
    .agenda-page {
        display: grid;
        gap: 20px;
    }

    .agenda-card,
    .metric-card,
    .schedule-card,
    .side-card {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(202, 217, 237, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
    }

    .agenda-toolbar {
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
        line-height: 1.55;
        flex-wrap: wrap;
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

    .preview-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border-radius: 999px;
        background: rgba(255, 237, 213, 0.82);
        color: #c26519;
        font-size: 0.78rem;
        font-weight: 800;
    }

    .toolbar-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .ghost-button,
    .primary-button,
    .secondary-button {
        min-height: 46px;
        padding: 0 18px;
        border-radius: 16px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        text-decoration: none;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, background 0.18s ease;
    }

    .ghost-button,
    .secondary-button {
        background: rgba(255, 255, 255, 0.86);
        color: var(--ink);
        font-weight: 700;
    }

    .primary-button {
        background: linear-gradient(135deg, var(--accent) 0%, #1fb4c8 100%);
        color: #fff;
        border-color: transparent;
        font-weight: 800;
        box-shadow: 0 16px 30px rgba(24, 184, 190, 0.22);
    }

    .ghost-button:hover,
    .primary-button:hover,
    .secondary-button:hover {
        transform: translateY(-1px);
    }

    .agenda-metrics {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
    }

    .metric-card {
        padding: 18px 22px;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .metric-icon {
        width: 58px;
        height: 58px;
        border-radius: 22px;
        display: grid;
        place-items: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .metric-icon.teal {
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
    }

    .metric-icon.orange {
        background: rgba(245, 158, 11, 0.12);
        color: #f28b24;
    }

    .metric-icon.blue {
        background: rgba(41, 118, 255, 0.12);
        color: #2f6fe4;
    }

    .metric-icon.violet {
        background: rgba(140, 94, 255, 0.12);
        color: #8757ee;
    }

    .metric-body {
        min-width: 0;
    }

    .metric-label {
        display: block;
        color: var(--muted);
        font-size: 0.86rem;
        margin-bottom: 4px;
    }

    .metric-value {
        font-size: 1.95rem;
        font-weight: 800;
        letter-spacing: -0.04em;
        color: var(--ink);
        line-height: 1.08;
    }

    .metric-trend,
    .metric-subtitle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
        font-size: 0.84rem;
        font-weight: 700;
    }

    .metric-trend.positive {
        color: var(--success);
    }

    .metric-trend.negative {
        color: #df5b45;
    }

    .metric-trend.neutral,
    .metric-subtitle {
        color: var(--muted);
    }

    .agenda-layout {
        display: grid;
        grid-template-columns: 240px minmax(0, 1fr) 280px;
        gap: 14px;
        align-items: start;
    }

    .agenda-sidebar,
    .agenda-main,
    .agenda-aside {
        display: grid;
        gap: 14px;
        min-width: 0;
    }

    .agenda-layout.is-month-view {
        grid-template-columns: 240px minmax(0, 1fr);
    }

    .agenda-layout.is-month-view .agenda-aside {
        grid-column: 1 / -1;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    @media (max-width: 1400px) {
        .agenda-layout {
            grid-template-columns: 220px minmax(0, 1fr) 250px;
            gap: 12px;
        }

        .agenda-layout.is-month-view .agenda-aside {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .side-card {
        padding: 14px;
    }

    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .card-title {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 1rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        color: var(--ink);
    }

    .card-title i {
        color: var(--accent-dark);
    }

    .card-nav {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .nav-square {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        text-decoration: none;
        color: var(--muted);
        background: rgba(246, 250, 255, 0.92);
        border: 1px solid rgba(217, 228, 241, 0.94);
    }

    .calendar-month {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }

    .calendar-month strong {
        font-size: 0.96rem;
        letter-spacing: -0.02em;
    }

    .calendar-weekdays,
    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 8px;
    }

    .calendar-weekdays {
        margin-bottom: 10px;
        color: #8aa0bc;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .calendar-weekdays span {
        text-align: center;
    }

    .calendar-day {
        position: relative;
        width: 40px;
        height: 40px;
        margin: 0 auto;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: var(--ink);
        font-size: 0.9rem;
        font-weight: 600;
        border: 1px solid transparent;
        transition: all 0.18s ease;
    }

    .calendar-day:hover {
        background: rgba(239, 247, 255, 0.92);
        border-color: rgba(210, 224, 241, 0.92);
        transform: translateY(-1px);
    }

    .calendar-day.other-month {
        color: #adc0d8;
    }

    .calendar-day.is-today {
        border-color: rgba(24, 184, 190, 0.4);
        color: var(--accent-dark);
        font-weight: 800;
        background: rgba(24, 184, 190, 0.05);
    }

    .calendar-day.is-selected {
        background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: #fff !important;
        font-weight: 800;
        box-shadow: 0 8px 20px rgba(24, 184, 190, 0.3);
    }

    .calendar-dot {
        position: absolute;
        bottom: 5px;
        width: 4px;
        height: 4px;
        border-radius: 999px;
        background: currentColor;
        opacity: 0.6;
    }

    .calendar-day.is-selected .calendar-dot {
        background: #fff;
        opacity: 0.9;
    }

    .filter-grid {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .filter-chip {
        min-height: 38px;
        padding: 0 14px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: var(--muted);
        background: rgba(245, 248, 253, 0.94);
        border: 1px solid rgba(222, 232, 244, 0.94);
        font-size: 0.84rem;
        font-weight: 700;
    }

    .filter-chip.active {
        background: linear-gradient(135deg, rgba(24, 184, 190, 0.96), rgba(19, 165, 186, 0.9));
        border-color: transparent;
        color: #fff;
        box-shadow: 0 12px 24px rgba(24, 184, 190, 0.18);
    }

    .chip-count {
        min-width: 22px;
        height: 22px;
        padding: 0 6px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.7);
        font-size: 0.75rem;
        font-weight: 800;
    }

    .filter-chip.active .chip-count {
        background: rgba(255, 255, 255, 0.2);
    }

    .dentist-list {
        display: grid;
        gap: 12px;
    }

    .dentist-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 18px;
        background: rgba(248, 251, 255, 0.94);
        border: 1px solid rgba(222, 232, 244, 0.9);
    }

    .mini-avatar {
        width: 42px;
        height: 42px;
        border-radius: 15px;
        display: grid;
        place-items: center;
        color: #fff;
        font-size: 0.84rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .mini-avatar.teal,
    .patient-avatar.teal,
    .dentist-dot.teal {
        background: linear-gradient(135deg, #18b8be 0%, #22d3b3 100%);
    }

    .mini-avatar.blue,
    .patient-avatar.blue,
    .dentist-dot.blue {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    }

    .mini-avatar.violet,
    .patient-avatar.violet,
    .dentist-dot.violet {
        background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
    }

    .mini-avatar.orange,
    .patient-avatar.orange,
    .dentist-dot.orange {
        background: linear-gradient(135deg, #fb923c 0%, #f97316 100%);
    }

    .dentist-info {
        min-width: 0;
        flex: 1;
    }

    .dentist-name {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--ink);
    }

    .dentist-meta {
        color: var(--muted);
        font-size: 0.8rem;
        margin-top: 4px;
    }

    .dentist-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .schedule-card {
        padding: 18px 18px 14px;
    }

    .schedule-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    .schedule-title-wrap {
        display: grid;
        gap: 6px;
    }

    .schedule-title {
        font-size: 1.18rem;
        font-weight: 800;
        letter-spacing: -0.04em;
    }

    .schedule-subtitle {
        color: var(--muted);
        font-size: 0.88rem;
    }

    .schedule-controls {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .date-switcher {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 8px;
        border-radius: 18px;
        background: rgba(247, 251, 255, 0.94);
        border: 1px solid rgba(217, 228, 241, 0.94);
    }

    .date-switcher strong {
        font-size: 0.92rem;
        min-width: 220px;
        text-align: center;
    }

    .view-tabs {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px;
        border-radius: 14px;
        background: rgba(22, 53, 102, 0.04);
        border: 1px solid rgba(22, 53, 102, 0.08);
    }

    .view-tab {
        min-width: 80px;
        min-height: 34px;
        padding: 0 16px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: var(--muted);
        font-size: 0.86rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .view-tab.active {
        background: #fff;
        color: var(--accent-dark);
        box-shadow: 0 2px 8px rgba(22, 53, 102, 0.12);
    }

    .view-tab:hover:not(.active) {
        background: rgba(22, 53, 102, 0.06);
        color: var(--ink);
    }

    .timeline-shell {
        display: grid;
        grid-template-columns: 68px minmax(0, 1fr);
        gap: 14px;
    }

    .timeline-hours {
        position: relative;
        height: var(--timeline-height);
    }

    .timeline-hour {
        position: absolute;
        left: 0;
        right: 0;
        height: calc(var(--hour-row-height));
        color: var(--muted);
        font-size: 0.84rem;
        display: flex;
        align-items: flex-start;
        justify-content: flex-start;
        transform: translateY(-0.55rem);
    }

    .timeline-track {
        position: relative;
        height: var(--timeline-height);
        border-radius: 24px;
        background: linear-gradient(180deg, rgba(250, 253, 255, 0.96), rgba(245, 250, 255, 0.9));
        border: 1px solid rgba(221, 231, 244, 0.92);
        overflow: hidden;
    }

    .timeline-track::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            linear-gradient(180deg, rgba(255, 255, 255, 0.28), rgba(255, 255, 255, 0)),
            repeating-linear-gradient(
                to bottom,
                transparent 0,
                transparent calc(var(--hour-row-height) - 1px),
                rgba(219, 230, 243, 0.9) calc(var(--hour-row-height) - 1px),
                rgba(219, 230, 243, 0.9) var(--hour-row-height)
            );
        pointer-events: none;
    }

    .timeline-now {
        position: absolute;
        left: 0;
        right: 0;
        height: 2px;
        background: rgba(239, 68, 68, 0.76);
        z-index: 3;
    }

    .timeline-now span {
        position: absolute;
        left: 10px;
        top: -12px;
        min-width: 42px;
        height: 24px;
        padding: 0 8px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ef4444;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 800;
    }

    .timeline-now::after {
        content: '';
        position: absolute;
        right: 0;
        top: 50%;
        width: 8px;
        height: 8px;
        border-radius: 999px;
        transform: translate(50%, -50%);
        background: #ef4444;
    }

    .appointment-card {
        position: absolute;
        left: 12px;
        right: 12px;
        min-height: 52px;
        padding: 10px 12px;
        border-radius: 16px;
        border: 1px solid transparent;
        display: grid !important;
        grid-template-columns: 48px minmax(0, 1fr) minmax(0, max-content) auto;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 14px rgba(80, 112, 150, 0.08);
        color: inherit;
        text-decoration: none;
        overflow: hidden;
    }

    .appointment-card.tone-teal {
        background: rgba(24, 184, 190, 0.08);
        border-color: rgba(24, 184, 190, 0.18);
    }

    .appointment-card.tone-blue {
        background: rgba(74, 144, 226, 0.08);
        border-color: rgba(74, 144, 226, 0.18);
    }

    .appointment-card.tone-sky {
        background: rgba(56, 189, 248, 0.08);
        border-color: rgba(56, 189, 248, 0.18);
    }

    .appointment-card.tone-indigo {
        background: rgba(99, 102, 241, 0.08);
        border-color: rgba(99, 102, 241, 0.18);
    }

    .appointment-card.tone-violet,
    .appointment-card.tone-purple {
        background: rgba(139, 92, 246, 0.08);
        border-color: rgba(139, 92, 246, 0.18);
    }

    .appointment-card.tone-mint {
        background: rgba(16, 185, 129, 0.08);
        border-color: rgba(16, 185, 129, 0.18);
    }

    .appointment-card.tone-orange {
        background: rgba(249, 115, 22, 0.08);
        border-color: rgba(249, 115, 22, 0.18);
    }

    .appointment-card::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        border-radius: 18px 0 0 18px;
        background: currentColor;
        opacity: 0.55;
    }

    .appointment-card.tone-teal {
        color: var(--accent-dark);
    }

    .appointment-card.tone-blue {
        color: #2b6ed7;
    }

    .appointment-card.tone-sky {
        color: #0f97bf;
    }

    .appointment-card.tone-indigo {
        color: #5662dd;
    }

    .appointment-card.tone-violet,
    .appointment-card.tone-purple {
        color: #8253e6;
    }

    .appointment-card.tone-mint {
        color: #109b6b;
    }

    .appointment-card.tone-orange {
        color: #d46d1e;
    }
    
    .appointment-card.is-overlapping {
        padding: 6px 8px;
        grid-template-columns: 40px minmax(0, 1fr) auto;
        gap: 6px;
        font-size: 0.82rem;
    }

    .appointment-card.is-overlapping .appointment-meta,
    .appointment-card.is-overlapping .appointment-actions .status-pill span {
        display: none;
    }

    .appointment-card.is-overlapping .appointment-actions {
        gap: 4px;
    }

    .appointment-card.is-overlapping .appointment-time {
        font-size: 0.8rem;
        min-width: 36px;
    }

    .appointment-time {
        font-size: 0.88rem;
        font-weight: 800;
        min-width: 42px;
        flex-shrink: 0;
    }

    .appointment-main {
        flex: 1;
        min-width: 0;
        display: grid;
        gap: 2px;
        overflow: hidden;
    }

    .appointment-patient {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        overflow: hidden;
    }

    .appointment-icon {
        width: 26px;
        height: 26px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: rgba(255, 255, 255, 0.7);
        font-size: 0.84rem;
        flex-shrink: 0;
    }

    .appointment-patient strong {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-width: 0;
    }

    .appointment-type {
        color: rgba(22, 53, 102, 0.72);
        font-size: 0.8rem;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-width: 0;
    }

    .appointment-meta {
        color: var(--muted);
        font-size: 0.8rem;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
        min-width: 0;
    }

    .appointment-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        min-width: 0;
        flex-shrink: 0;
    }

    .confirm-inline-button {
        min-height: 32px;
        padding: 0 12px;
        border-radius: 999px;
        border: 1px solid rgba(25, 138, 72, 0.18);
        background: rgba(34, 197, 94, 0.12);
        color: #198a48;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.76rem;
        font-weight: 800;
        cursor: pointer;
        white-space: nowrap;
    }

    .confirm-inline-button:hover {
        background: rgba(34, 197, 94, 0.18);
        border-color: rgba(25, 138, 72, 0.34);
    }

    .status-pill {
        min-height: 32px;
        padding: 0 12px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.76rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .status-pill.confirmed,
    .status-pill.done {
        background: rgba(34, 197, 94, 0.12);
        color: #198a48;
    }

    .status-pill.pending {
        background: rgba(251, 146, 60, 0.12);
        color: #d97706;
    }

    .status-pill.live {
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
    }

    .status-pill.cancelled {
        background: rgba(239, 68, 68, 0.12);
        color: #d94d45;
    }

    .appointment-menu {
        width: 30px;
        height: 30px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: var(--muted);
        background: rgba(255, 255, 255, 0.68);
    }

    .timeline-empty {
        position: absolute;
        inset: 24px;
        display: grid;
        place-items: center;
        text-align: center;
        color: var(--muted);
    }

    .timeline-empty strong {
        display: block;
        color: var(--ink);
        margin-bottom: 8px;
        font-size: 1rem;
    }

    .confirmation-list {
        display: grid;
        gap: 14px;
    }

    .confirmation-row {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
    }

    .confirmation-icon {
        width: 36px;
        height: 36px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: rgba(24, 184, 190, 0.1);
        color: var(--accent-dark);
    }

    .confirmation-time {
        color: var(--ink);
        font-size: 0.88rem;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .confirmation-name {
        font-size: 0.92rem;
        font-weight: 700;
        color: var(--ink);
    }

    .confirmation-phone {
        color: var(--muted);
        font-size: 0.8rem;
        margin-top: 4px;
    }

    .confirmation-badge {
        min-height: 32px;
        padding: 0 12px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.74rem;
        font-weight: 800;
        text-align: center;
    }

    .confirmation-badge.pending {
        background: rgba(255, 237, 213, 0.92);
        color: #c26519;
    }

    .confirmation-badge.confirmed,
    .confirmation-badge.live {
        background: rgba(219, 234, 254, 0.92);
        color: #2563eb;
    }

    .confirmation-badge.done {
        background: rgba(220, 252, 231, 0.92);
        color: #198a48;
    }

    .inline-link {
        color: var(--accent-dark);
        font-size: 0.84rem;
        font-weight: 800;
        text-decoration: none;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .summary-item {
        padding: 16px 14px;
        border-radius: 18px;
        border: 1px solid rgba(221, 231, 244, 0.92);
        background: rgba(248, 251, 255, 0.94);
        text-align: center;
    }

    .summary-item i {
        color: var(--accent-dark);
        font-size: 1.2rem;
        margin-bottom: 8px;
    }

    .summary-item strong {
        display: block;
        font-size: 1.4rem;
        font-weight: 800;
        color: var(--ink);
        letter-spacing: -0.04em;
    }

    .summary-item span {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .detail-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .patient-hero {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .patient-avatar {
        width: 52px;
        height: 52px;
        border-radius: 20px;
        display: grid;
        place-items: center;
        color: #fff;
        font-size: 0.94rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .patient-meta {
        min-width: 0;
    }

    .patient-meta strong {
        display: block;
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .patient-meta span {
        color: var(--muted);
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
    }

    .detail-grid {
        display: grid;
        gap: 12px;
        margin-bottom: 18px;
    }

    .detail-row {
        display: grid;
        grid-template-columns: 18px minmax(0, 1fr);
        gap: 10px;
        color: var(--ink);
        font-size: 0.86rem;
        line-height: 1.55;
    }

    .detail-row i {
        color: var(--accent-dark);
        margin-top: 2px;
    }

    .detail-row span {
        display: block;
        color: var(--muted);
        font-size: 0.76rem;
        margin-bottom: 2px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .detail-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .empty-card {
        padding: 12px 0 4px;
        color: var(--muted);
        font-size: 0.88rem;
        line-height: 1.6;
    }

    .empty-card strong {
        display: block;
        color: var(--ink);
        margin-bottom: 6px;
    }

    @media (max-width: 1400px) {
        .agenda-metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .agenda-layout {
            grid-template-columns: 220px minmax(0, 1fr);
        }

        .agenda-aside {
            grid-column: 1 / -1;
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 1120px) {
        .agenda-layout {
            grid-template-columns: 1fr;
        }

        .agenda-sidebar,
        .agenda-aside {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .timeline-shell {
            grid-template-columns: 56px minmax(0, 1fr);
        }
    }

    @media (max-width: 860px) {
        .agenda-metrics,
        .agenda-sidebar,
        .agenda-aside,
        .summary-grid,
        .detail-actions {
            grid-template-columns: 1fr;
        }

        .agenda-toolbar,
        .schedule-header,
        .date-switcher,
        .appointment-card {
            align-items: flex-start;
        }

        .appointment-card {
            grid-template-columns: 1fr;
        }

        .appointment-meta {
            display: none;
        }

        .date-switcher strong {
            min-width: 0;
        }
    }

    @media (max-width: 620px) {
        .toolbar-actions,
        .schedule-controls {
            width: 100%;
        }

        .ghost-button,
        .primary-button,
        .secondary-button,
        .date-switcher,
        .view-tabs {
            width: 100%;
        }

        .date-switcher {
            justify-content: space-between;
        }

        .timeline-shell {
            grid-template-columns: 1fr;
        }

        .timeline-hours {
            display: none;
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
    }

    .modal-body {
        padding: 32px;
        overflow-y: auto;
        flex: 1;
    }

    .modal-footer {
        padding: 20px 32px 28px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        background: #f8fbff;
        border-top: 1px solid rgba(210, 223, 240, 0.5);
        flex-shrink: 0;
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
            grid-template-columns: 1fr !important;
        }

        .form-group.full {
            grid-column: span 1;
        }
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .form-group {
        display: grid;
        gap: 8px;
    }

    .form-group.full {
        grid-column: 1 / -1;
    }

    .form-group label {
        font-size: 0.88rem;
        font-weight: 700;
        color: var(--ink);
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        min-height: 48px;
        padding: 0 16px;
        border-radius: 14px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        background: #ffffff;
        color: var(--ink);
        font-size: 0.94rem;
    }

    .form-group textarea {
        padding: 14px 16px;
        resize: vertical;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 4px rgba(24, 184, 190, 0.1);
    }
    /* Week and Month Views */
    .week-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 12px;
        min-height: 500px;
    }

    .week-column {
        display: flex;
        flex-direction: column;
        gap: 12px;
        background: rgba(247, 251, 255, 0.4);
        border-radius: 18px;
        padding: 12px;
        border: 1px solid rgba(221, 231, 244, 0.5);
    }

    .week-day-header {
        text-align: center;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(221, 231, 244, 0.8);
        margin-bottom: 4px;
    }

    .week-day-header strong {
        display: block;
        font-size: 0.94rem;
        color: var(--ink);
    }

    .week-day-header span {
        font-size: 0.78rem;
        color: var(--muted);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.04em;
    }

    .week-appointment {
        padding: 10px;
        border-radius: 14px;
        font-size: 0.8rem;
        border: 1px solid transparent;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .week-appointment strong {
        display: block;
        color: var(--ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .week-appointment span {
        color: rgba(22, 53, 102, 0.6);
        font-size: 0.74rem;
        font-weight: 600;
    }

    .month-view-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        border: 1px solid rgba(221, 231, 244, 0.8);
        border-radius: 20px;
        overflow: hidden;
        background: rgba(221, 231, 244, 0.2);
        gap: 1px;
    }

    .month-day-cell {
        min-height: 140px;
        background: #fff;
        padding: 8px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        transition: background 0.2s ease;
    }

    .month-day-cell:hover {
        background: #f8fbff;
    }

    .month-day-cell.other-month {
        background: #fcfdfe;
        opacity: 0.6;
    }

    .month-day-number {
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--muted);
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }

    .month-day-cell.is-today {
        background: rgba(24, 184, 190, 0.02);
    }

    .month-day-cell.is-today .month-day-number {
        color: var(--accent-dark);
        font-weight: 900;
    }

    .month-appointment {
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        border: 1px solid transparent;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        display: flex !important;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .month-appointment i {
        font-size: 0.65rem;
        opacity: 0.8;
    }

    /* Tones for Month/Week View */
    .month-appointment.tone-teal, .week-appointment.tone-teal { background: #f0fdfa; color: #0d9488; border-color: #ccfbf1; border-left: 3px solid #14b8a6; }
    .month-appointment.tone-blue, .week-appointment.tone-blue { background: #eff6ff; color: #2563eb; border-color: #dbeafe; border-left: 3px solid #3b82f6; }
    .month-appointment.tone-sky, .week-appointment.tone-sky { background: #f0f9ff; color: #0284c7; border-color: #e0f2fe; border-left: 3px solid #0ea5e9; }
    .month-appointment.tone-indigo, .week-appointment.tone-indigo { background: #eef2ff; color: #4f46e5; border-color: #e0e7ff; border-left: 3px solid #6366f1; }
    .month-appointment.tone-violet, .week-appointment.tone-violet { background: #f5f3ff; color: #7c3aed; border-color: #ede9fe; border-left: 3px solid #8b5cf6; }
    .month-appointment.tone-purple, .week-appointment.tone-purple { background: #faf5ff; color: #9333ea; border-color: #f3e8ff; border-left: 3px solid #a855f7; }
    .month-appointment.tone-mint, .week-appointment.tone-mint { background: #f0fdf4; color: #16a34a; border-color: #dcfce7; border-left: 3px solid #22c55e; }
    .month-appointment.tone-orange, .week-appointment.tone-orange { background: #fff7ed; color: #ea580c; border-color: #ffedd5; border-left: 3px solid #f97316; }

    .month-appointment:hover {
        transform: translateX(2px);
        filter: brightness(0.98);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    }

    .more-indicator {
        font-size: 0.68rem;
        color: var(--muted);
        text-align: center;
        margin-top: 4px;
        font-weight: 700;
        background: rgba(0, 0, 0, 0.03);
        padding: 2px;
        border-radius: 4px;
    }
    /* Searchable Dropdown */
    .searchable-select {
        position: relative;
    }

    .search-input-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }

    .search-input-wrapper i {
        position: absolute;
        left: 12px;
        color: var(--muted);
        font-size: 0.9rem;
    }

    .search-input-wrapper input {
        padding-left: 36px !important;
    }

    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #fff;
        border: 1px solid rgba(22, 53, 102, 0.1);
        border-radius: 12px;
        margin-top: 4px;
        max-height: 200px;
        overflow-y: auto;
        z-index: 100;
        box-shadow: 0 10px 25px rgba(22, 53, 102, 0.1);
        display: none;
    }

    .search-results.is-active {
        display: block !important;
    }

    .search-item {
        padding: 10px 14px;
        cursor: pointer;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        border-bottom: 1px solid rgba(22, 53, 102, 0.03);
    }

    .search-item:last-child {
        border-bottom: none;
    }

    .search-item:hover {
        background: rgba(22, 53, 102, 0.04);
        color: var(--accent-dark);
    }

    .search-item strong {
        color: var(--ink);
    }

    .search-item span {
        font-size: 0.75rem;
        color: var(--muted);
    }

    .no-results {
        padding: 14px;
        text-align: center;
        color: var(--muted);
        font-size: 0.85rem;
    }
    .status-pill.rescheduled { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }

    .appointment-card { cursor: pointer; transition: all 0.2s ease; }
    .appointment-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(22, 53, 102, 0.08); }
    .appointment-card.is-active { border: 2px solid var(--accent); box-shadow: 0 0 0 4px rgba(24, 184, 190, 0.1); }
    
    .week-appointment { cursor: pointer; transition: all 0.2s ease; border: 1px solid transparent; }
    .week-appointment:hover { border-color: rgba(22, 53, 102, 0.1); }
    .week-appointment.is-active { border-color: var(--accent); background: rgba(24, 184, 190, 0.05); }

    .month-appointment { cursor: pointer; transition: all 0.2s ease; border: 1px solid transparent; }
    .month-appointment:hover { background: rgba(22, 53, 102, 0.04); }
    .month-appointment.is-active { border-color: var(--accent); background: rgba(24, 184, 190, 0.1); }

    /* Card/link presentation */
    .appointment-card { display: grid !important; text-decoration: none; color: inherit; }
    .week-appointment { display: block !important; text-decoration: none; color: inherit; }
    .month-appointment { display: block !important; text-decoration: none; color: inherit; }

    /* Dropdown Menu */
    .appointment-menu-container { position: relative; z-index: 10; }
    .appointment-menu-trigger { 
        background: none; border: none; padding: 4px 8px; color: var(--muted); cursor: pointer; 
        transition: all 0.2s; border-radius: 6px;
    }
    .appointment-menu-trigger:hover { background: rgba(22, 53, 102, 0.05); color: var(--accent-dark); }
    
    .appointment-dropdown {
        position: absolute; top: 100%; right: 0; background: #fff; border-radius: 12px;
        box-shadow: 0 10px 25px rgba(22, 53, 102, 0.15); border: 1px solid rgba(22, 53, 102, 0.08);
        min-width: 140px; display: none; z-index: 100; overflow: hidden; margin-top: 4px;
    }
    .appointment-dropdown.is-active { display: block; }
    .appointment-dropdown button, .appointment-dropdown a {
        width: 100%; padding: 10px 14px; border: none; background: none; text-align: left;
        font-size: 0.85rem; color: var(--ink); cursor: pointer; display: block; text-decoration: none;
        transition: all 0.2s;
    }
    .appointment-dropdown button:hover, .appointment-dropdown a:hover { background: rgba(22, 53, 102, 0.04); color: var(--accent-dark); }
</style>
@endpush

@section('content')
<div class="agenda-page">
    <section class="agenda-card agenda-toolbar">
        <div class="toolbar-note">
            <i class="fas fa-wand-magic-sparkles"></i>
            <span>Gerencie horários, confirmações e encaixes da clínica em um só lugar.</span>
            @if ($previewMode)
                <span class="preview-pill">
                    <i class="fas fa-eye"></i>
                    Sem consultas cadastradas: exibindo agenda modelo
                </span>
            @endif
        </div>

        <div class="toolbar-actions">
            <button type="button" class="secondary-button" onclick="openModal('agendaResumoModal')">
                <i class="fas fa-chart-pie"></i>
                <span>Resumo & Confirmações</span>
            </button>
            <a href="{{ route('configuracoes.index', ['tab' => 'procedimentos']) }}" class="ghost-button">
                <i class="fas fa-gear"></i>
                <span>Configurar agenda</span>
            </a>
            <button type="button" class="primary-button" id="openNewAppointmentModal">
                <i class="fas fa-plus"></i>
                <span>Nova consulta</span>
            </button>
        </div>
    </section>

    <section class="agenda-metrics">
        <article class="metric-card">
            <div class="metric-icon teal">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="metric-body">
                <span class="metric-label">Consultas no dia</span>
                <div class="metric-value">{{ $consultationsTodayCount }}</div>
                <div class="metric-trend {{ $consultationsTrend['class'] }}">
                    <i class="fas {{ $consultationsTrend['icon'] }}"></i>
                    <span>{{ $consultationsTrend['label'] }}</span>
                </div>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon orange">
                <i class="far fa-bell"></i>
            </div>
            <div class="metric-body">
                <span class="metric-label">Confirmações pendentes</span>
                <div class="metric-value">{{ $pendingConfirmationsCount }}</div>
                <div class="metric-subtitle">
                    <i class="fas fa-comment-dots"></i>
                    <span>{{ $pendingConfirmationsCount > 0 ? $pendingConfirmationsCount . ' precisam de contato' : 'Tudo confirmado por enquanto' }}</span>
                </div>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon blue">
                <i class="fas fa-percent"></i>
            </div>
            <div class="metric-body">
                <span class="metric-label">Taxa de ocupação</span>
                <div class="metric-value">{{ $occupancyRate }}%</div>
                <div class="metric-trend {{ $occupancyTrend['class'] }}">
                    <i class="fas {{ $occupancyTrend['icon'] }}"></i>
                    <span>{{ $occupancyTrend['label'] }}</span>
                </div>
            </div>
        </article>

        <article class="metric-card">
            <div class="metric-icon violet">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="metric-body">
                <span class="metric-label">Faltas no mês</span>
                <div class="metric-value">{{ $missedMonthCount }}</div>
                <div class="metric-trend {{ $missedTrend['class'] }}">
                    <i class="fas {{ $missedTrend['icon'] }}"></i>
                    <span>{{ $missedTrend['label'] }}</span>
                </div>
            </div>
        </article>
    </section>

    <section class="agenda-layout {{ $view === 'month' ? 'is-month-view' : '' }}">
        <aside class="agenda-sidebar">
            <article class="side-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-calendar-days"></i>
                        <span>Calendário</span>
                    </div>

                    <div class="card-nav">
                        <a href="{{ $agendaUrl($selectedDate->copy()->subMonth()->startOfMonth(), $activeFilter) }}" class="nav-square ajax-link" aria-label="Mês anterior">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <a href="{{ $agendaUrl($selectedDate->copy()->addMonth()->startOfMonth(), $activeFilter) }}" class="nav-square ajax-link" aria-label="Próximo mês">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>

                <div class="calendar-month">
                    <strong>{{ $currentMonthLabel }}</strong>
                    <a href="{{ $agendaUrl(today(), $activeFilter) }}" class="inline-link ajax-link">Hoje</a>
                </div>

                <div class="calendar-weekdays">
                    <span>D</span>
                    <span>S</span>
                    <span>T</span>
                    <span>Q</span>
                    <span>Q</span>
                    <span>S</span>
                    <span>S</span>
                </div>

                <div class="calendar-grid">
                    @foreach ($calendarDays as $day)
                        @php
                            $events = $calendarEventCounts[$day->format('Y-m-d')] ?? 0;
                            $dayClasses = collect([
                                'calendar-day',
                                !$day->isSameMonth($monthStart) ? 'other-month' : null,
                                $day->isToday() ? 'is-today' : null,
                                $day->isSameDay($selectedDate) ? 'is-selected' : null,
                            ])->filter()->implode(' ');
                        @endphp
                        <a href="{{ $agendaUrl($day, $activeFilter, 'day') }}" class="{{ $dayClasses }} ajax-link">
                            <span>{{ $day->day }}</span>
                            @if ($events > 0)
                                <span class="calendar-dot"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="side-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-filter"></i>
                        <span>Filtros rápidos</span>
                    </div>
                </div>

                <div class="filter-grid">
                    @foreach ($filters as $key => $filter)
                        <a href="{{ $agendaUrl($selectedDate, $key) }}" class="filter-chip ajax-link {{ $activeFilter === $key ? 'active' : '' }}">
                            <span>{{ $filter['label'] }}</span>
                            <span class="chip-count">{{ $filterCounts[$key] }}</span>
                        </a>
                    @endforeach
                </div>
            </article>

            <article class="side-card">
                <div class="card-header">
                    <div class="card-title">
                        <i class="fas fa-user-doctor"></i>
                        <span>Dentistas</span>
                    </div>
                </div>

                <div class="dentist-list">
                    @forelse ($dentistRoster as $dentist)
                        <div class="dentist-row">
                            <div class="mini-avatar {{ $dentist['accent'] }}">{{ $initials($dentist['name']) }}</div>
                            <div class="dentist-info">
                                <div class="dentist-name">{{ $dentist['name'] }}</div>
                                <div class="dentist-meta">{{ $dentist['label'] }}</div>
                            </div>
                            <span class="dentist-dot {{ $dentist['accent'] }}"></span>
                        </div>
                    @empty
                        <div class="empty-card">
                            <strong>Nenhum profissional disponível</strong>
                            Cadastre dentistas para acompanhar a distribuição da agenda.
                        </div>
                    @endforelse
                </div>
            </article>
        </aside>

        <main class="agenda-main">
            <article class="schedule-card">
                @include('agenda.partials.schedule')
            </article>
        </main>

    </section>
</div>

<!-- Modal Resumo & Confirmações -->
<div class="modal-overlay" id="agendaResumoModal">
    <div class="modal-card" style="max-width: 580px; width: 92%;">
        <div class="modal-head">
            <h3><i class="fas fa-chart-pie" style="color:var(--accent-dark); margin-right:8px;"></i>Resumo & Confirmações da Agenda</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" style="padding: 16px;">
            <aside class="agenda-aside" style="display:grid; gap:16px;">
                <article class="side-card">
                    <div class="card-header">
                        <div class="card-title">
                            <i class="fas fa-phone-volume"></i>
                            <span>Próximas confirmações</span>
                        </div>
                        <a href="#" class="inline-link">Ver todas</a>
                    </div>

                    <div class="confirmation-list">
                        @forelse ($upcomingAppointments->take(4) as $appointment)
                            <div class="confirmation-row">
                                <div class="confirmation-icon">
                                    <i class="{{ $appointment['reminder']['icon'] }}"></i>
                                </div>

                                <div>
                                    <div class="confirmation-time">{{ $appointment['start_at']->format('H:i') }}</div>
                                    <div class="confirmation-name">{{ $appointment['patient_name'] }}</div>
                                    <div class="confirmation-phone">{{ $appointment['patient_phone'] }}</div>
                                </div>

                                <div class="confirmation-badge {{ $appointment['status']['key'] }}">
                                    {{ $appointment['status']['key'] === 'pending' ? $appointment['reminder']['description'] : $appointment['status']['label'] }}
                                </div>
                            </div>
                        @empty
                            <div class="empty-card">
                                <strong>Nada pendente nos próximos dias</strong>
                                Quando houver confirmações para enviar, elas aparecerão aqui.
                            </div>
                        @endforelse
                    </div>
                </article>

                <article class="side-card">
                    <div class="card-header">
                        <div class="card-title">
                            <i class="fas fa-chart-pie"></i>
                            <span>Resumo do dia</span>
                        </div>
                    </div>

                    <div class="summary-grid">
                        @foreach ($summary as $item)
                            <div class="summary-item">
                                <i class="fas {{ $item['icon'] }}"></i>
                                <strong>{{ $item['value'] }}</strong>
                                <span>{{ $item['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="side-card">
                    <div class="detail-card-header">
                        <div class="card-title">
                            <i class="fas fa-file-waveform"></i>
                            <span>Detalhes do compromisso</span>
                        </div>

                        @if ($selectedAppointment)
                            <span class="status-pill {{ $selectedAppointment['status']['key'] }}">
                                <i class="fas {{ $selectedAppointment['status']['icon'] }}"></i>
                                <span>{{ $selectedAppointment['status']['label'] }}</span>
                            </span>
                        @endif
                    </div>

                    @if ($selectedAppointment)
                        <div class="patient-hero">
                            <div class="patient-avatar {{ $selectedAppointment['dentist_accent'] }}">{{ $selectedAppointment['patient_initials'] }}</div>
                            <div class="patient-meta">
                                <strong>{{ $selectedAppointment['patient_name'] }}</strong>
                                <span>
                                    <i class="fas fa-phone"></i>
                                    {{ $selectedAppointment['patient_phone'] }}
                                </span>
                            </div>
                        </div>

                        <div class="detail-grid">
                            <div class="detail-row">
                                <i class="fas {{ $selectedAppointment['type_icon'] }}"></i>
                                <div>
                                    <span>Tratamento</span>
                                    {{ $selectedAppointment['type_label'] }}
                                </div>
                            </div>
                            <div class="detail-row">
                                <i class="fas fa-user-doctor"></i>
                                <div>
                                    <span>Dentista responsável</span>
                                    {{ $selectedAppointment['dentist_name'] }}
                                </div>
                            </div>
                            <div class="detail-row">
                                <i class="{{ $selectedAppointment['reminder']['icon'] }}"></i>
                                <div>
                                    <span>Canal de confirmação</span>
                                    {{ $selectedAppointment['reminder']['label'] }}
                                </div>
                            </div>
                            <div class="detail-row">
                                <i class="fas fa-id-card"></i>
                                <div>
                                    <span>Cobrança</span>
                                    {{ $selectedAppointment['insurance'] }}
                                </div>
                            </div>
                            <div class="detail-row">
                                <i class="fas fa-notes-medical"></i>
                                <div>
                                    <span>Observações</span>
                                    {{ $selectedAppointment['notes'] }}
                                </div>
                            </div>
                        </div>

                        <div class="detail-actions" style="display: flex; gap: 12px; margin-top: 10px;">
                            <a href="{{ route('pacientes.index', ['search' => $selectedAppointment['patient_name']]) }}" class="primary-button" style="text-decoration: none; flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-folder-open"></i>
                                <span>Abrir prontuário</span>
                            </a>
                            <a href="https://wa.me/55{{ $selectedAppointment['patient_phone_raw'] }}?text={{ urlencode('Olá ' . $selectedAppointment['patient_name'] . ', confirmamos sua consulta na Clínica Dentistry para ' . $selectedAppointment['start_at']->translatedFormat('d/m \à\s H:i') . '.') }}" target="_blank" class="secondary-button" style="text-decoration: none; flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-paper-plane"></i>
                                <span>Enviar lembrete</span>
                            </a>
                        </div>

                        <div class="detail-actions-secondary" style="display: flex; gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px dashed rgba(202, 217, 237, 0.6);">
                            @if($selectedAppointment['status']['key'] === 'pending')
                                <form action="{{ route('agenda.update', $selectedAppointment['id']) }}" method="POST" style="flex: 1;">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="confirmada">
                                    <button type="submit" class="ghost-button" style="width: 100%; border-color: #10b981; color: #10b981; padding: 10px;">
                                        <i class="fas fa-check-circle"></i>
                                        Confirmar
                                    </button>
                                </form>
                            @endif
                            
                            <button type="button" class="ghost-button" style="flex: 1; padding: 10px;" onclick="openRescheduleModal({{ $selectedAppointment['id'] }}, '{{ $selectedAppointment['start_at']->format('Y-m-d\TH:i') }}')">
                                <i class="fas fa-calendar-day"></i>
                                Remarcar
                            </button>
                        </div>
                    @else
                        <div class="empty-card">
                            <strong>Nenhum compromisso selecionado</strong>
                            Selecione um dia com consultas para ver os detalhes do paciente e do atendimento.
                        </div>
                    @endif
                </article>
            </aside>
        </div>
    </div>
</div>

<!-- Modal Novo Agendamento -->
<div class="modal-overlay" id="newAppointmentModal">
    <div class="modal-card">
        <div class="modal-head">
            <h3>Novo Agendamento</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form action="{{ route('agenda.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Paciente</label>
                        <div class="searchable-select" id="patientSearch">
                            <div class="search-input-wrapper">
                                <i class="fas fa-search"></i>
                                <input type="text" placeholder="Buscar paciente..." autocomplete="off" id="patientSearchInput">
                            </div>
                            <input type="hidden" name="paciente_id" id="patientSelectedId" required>
                            <div class="search-results" id="patientSearchResults"></div>
                        </div>
                    </div>
                    
                    <div class="form-group full">
                        <label>Profissional</label>
                        <select name="profissional_id" required>
                            <option value="">Selecione um profissional</option>
                            @foreach($profissionais as $profissional)
                                <option value="{{ $profissional->id }}">{{ $profissional->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group full">
                        <label>Tipo de consulta/exame</label>
                        <select name="tipo_consulta_id" id="appointmentTypeSelect" required>
                            <option value="">Selecione o tipo de atendimento</option>
                            @forelse($appointmentTypes->groupBy('categoria') as $category => $types)
                                <optgroup label="{{ $appointmentTypeCategories[$category] ?? ucfirst($category) }}">
                                    @foreach($types as $type)
                                        <option value="{{ $type->id }}" data-duration="{{ $type->duracao_padrao_minutos }}">
                                            {{ $type->nome }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @empty
                                <option value="" disabled>Nenhum tipo ativo cadastrado</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Data e Hora</label>
                        <input type="datetime-local" name="data_hora" id="newAppointmentDateTime" required value="{{ $selectedDate->format('Y-m-d') }}T09:00">
                    </div>

                    <div class="form-group">
                        <label>Duração (minutos)</label>
                        <input type="number" name="duracao_minutos" id="appointmentDuration" value="30" min="15" required>
                    </div>

                    <div class="form-group">
                        <label>Cobrança / Convênio</label>
                        <input type="text" name="convenio" id="appointmentBillingInput" placeholder="Ex: Plano Preventivo, Particular, Unimed..." value="Particular / avulso">
                    </div>

                    <div class="form-group">
                        <label>Status Inicial</label>
                        <select name="status" required>
                            <option value="agendada">Agendada</option>
                            <option value="confirmada">Confirmada</option>
                        </select>
                    </div>

                    <div class="form-group full">
                        <label>Observações</label>
                        <textarea name="observacoes" rows="3" placeholder="Observações internas, preparo necessário, encaixe, restrições do paciente..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ghost-button close-modal">Cancelar</button>
                <button type="submit" class="primary-button">Confirmar Agendamento</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Remarcar -->
<div class="modal-overlay" id="rescheduleModal">
    <div class="modal-card" style="max-width: 400px;">
        <div class="modal-head">
            <h3>Remarcar Consulta</h3>
            <button type="button" class="btn-close-modal close-modal"><i class="fas fa-times"></i></button>
        </div>
        <form id="rescheduleForm" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-group full">
                    <label>Nova Data e Hora</label>
                    <input type="datetime-local" name="data_hora" id="rescheduleDateTime" required>
                </div>
                <input type="hidden" name="status" value="remarcada">
                <div style="margin-top: 15px; font-size: 0.85rem; color: var(--muted); background: rgba(247, 251, 255, 0.8); padding: 12px; border-radius: 12px;">
                    <i class="fas fa-info-circle"></i>
                    Ao remarcar, o status será alterado para <strong>Remarcada</strong> automaticamente.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ghost-button close-modal">Cancelar</button>
                <button type="submit" class="primary-button">Confirmar Mudança</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const openModal = (id) => {
            document.getElementById(id)?.classList.add('is-active');
        };
        const closeModal = (id) => {
            document.getElementById(id)?.classList.remove('is-active');
        };

        // Inicializar Flatpickr nos inputs de data
        const newAppointmentPicker = flatpickr('#newAppointmentDateTime', {
            enableTime: true,
            dateFormat: "Y-m-d\\TH:i",
            altInput: true,
            altFormat: "d/m/Y H:i",
            locale: "pt",
            time_24hr: true
        });

        const reschedulePicker = flatpickr('#rescheduleDateTime', {
            enableTime: true,
            dateFormat: "Y-m-d\\TH:i",
            altInput: true,
            altFormat: "d/m/Y H:i",
            locale: "pt",
            time_24hr: true
        });

        document.getElementById('openNewAppointmentModal')?.addEventListener('click', () => openModal('newAppointmentModal'));

        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('is-active'));
            });
        });

        const appointmentTypeSelect = document.getElementById('appointmentTypeSelect');
        const appointmentDuration = document.getElementById('appointmentDuration');
        appointmentTypeSelect?.addEventListener('change', () => {
            const selected = appointmentTypeSelect.options[appointmentTypeSelect.selectedIndex];
            const duration = selected?.dataset.duration;
            if (duration && appointmentDuration) {
                appointmentDuration.value = duration;
            }
        });

        // Patient Search Logic
        const pSearch = document.getElementById('patientSearch');
        const pInput = document.getElementById('patientSearchInput');
        const pHidden = document.getElementById('patientSelectedId');
        const pResults = document.getElementById('patientSearchResults');
        const billingInput = document.getElementById('appointmentBillingInput');
        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
        
        let searchTimeout;

        pInput.addEventListener('focus', () => {
            if (pInput.value.trim().length > 0) pResults.classList.add('is-active');
        });

        pInput.addEventListener('input', () => {
            const query = pInput.value.trim();
            
            clearTimeout(searchTimeout);
            
            if (query.length < 2) {
                pResults.innerHTML = '';
                pResults.classList.remove('is-active');
                return;
            }

            searchTimeout = setTimeout(async () => {
                pResults.classList.add('is-active');

                try {
                    const response = await fetch(`{{ route('pacientes.search') }}?q=${encodeURIComponent(query)}`);
                    const data = await response.json();

                    if (data.length === 0) {
                        pResults.innerHTML = '<div class="no-results">Nenhum paciente encontrado</div>';
                    } else {
                        pResults.innerHTML = data.map(p => `
                            <div class="search-item" data-id="${Number(p.id)}" data-name="${escapeHtml(p.nome)}" data-phone="${escapeHtml(p.celular)}" data-billing="${escapeHtml(p.cobranca_label)}">
                                <strong>${escapeHtml(p.nome)}</strong>
                                <span>${escapeHtml(p.celular || 'Sem telefone')} · ${escapeHtml(p.cobranca_label)}</span>
                            </div>
                        `).join('');

                        // Re-bind click events
                        pResults.querySelectorAll('.search-item').forEach(item => {
                            item.addEventListener('click', () => {
                                pInput.value = item.dataset.name;
                                pHidden.value = item.dataset.id;
                                if (billingInput) billingInput.value = item.dataset.billing || 'Particular / avulso';
                                pResults.classList.remove('is-active');
                            });
                        });
                    }
                } catch (error) {
                    console.error('Error fetching patients:', error);
                    pResults.innerHTML = '<div class="no-results">Erro ao buscar pacientes</div>';
                }
            }, 300);
        });

        // Close search results when clicking outside
        document.addEventListener('click', (e) => {
            if (!pSearch.contains(e.target)) {
                pResults.classList.remove('is-active');
            }
        });

        // Reschedule Modal
        window.openRescheduleModal = (id, currentDateTime) => {
            const form = document.getElementById('rescheduleForm');
            form.action = `{{ url('/agenda') }}/${id}`;
            if (reschedulePicker) {
                reschedulePicker.setDate(currentDateTime);
            }
            openModal('rescheduleModal');
        };

        // Click to schedule handlers
        const timelineTrack = document.querySelector('.timeline-track');
        if (timelineTrack) {
            timelineTrack.addEventListener('click', function(e) {
                if (e.target.closest('.appointment-card') || e.target.closest('.timeline-now')) {
                    return;
                }

                const rect = timelineTrack.getBoundingClientRect();
                const clickY = e.clientY - rect.top;
                const minuteHeight = {{ $minuteHeight }};
                const calendarStartHour = {{ $calendarStartHour }};

                const totalMinutesFromStart = Math.round(clickY / minuteHeight);
                const roundedMinutes = Math.round(totalMinutesFromStart / 15) * 15;

                const totalMinutes = roundedMinutes + (calendarStartHour * 60);
                const hour = Math.floor(totalMinutes / 60);
                const minute = totalMinutes % 60;

                if (hour >= calendarStartHour && hour < {{ $calendarEndHour }}) {
                    const formattedHour = String(hour).padStart(2, '0');
                    const formattedMinute = String(minute).padStart(2, '0');
                    const selectedDateStr = '{{ $selectedDate->format("Y-m-d") }}';

                    if (newAppointmentPicker) {
                        newAppointmentPicker.setDate(`${selectedDateStr}T${formattedHour}:${formattedMinute}`);
                    }
                    openModal('newAppointmentModal');
                }
            });
        }

        // Click week column to schedule
        document.querySelectorAll('.week-column').forEach(column => {
            column.addEventListener('click', function(e) {
                if (e.target.closest('.week-appointment') || e.target.closest('.week-day-header')) {
                    return;
                }
                const dateStr = this.dataset.date;
                if (dateStr) {
                    if (newAppointmentPicker) {
                        newAppointmentPicker.setDate(`${dateStr}T09:00`);
                    }
                    openModal('newAppointmentModal');
                }
            });
        });

        // Click month day cell to schedule
        document.querySelectorAll('.month-day-cell').forEach(cell => {
            cell.addEventListener('click', function(e) {
                if (e.target.closest('.month-appointment') || e.target.closest('.more-indicator') || e.target.closest('.month-day-number')) {
                    return;
                }
                const dateStr = this.dataset.date;
                if (dateStr) {
                    if (newAppointmentPicker) {
                        newAppointmentPicker.setDate(`${dateStr}T09:00`);
                    }
                    openModal('newAppointmentModal');
                }
            });
        });

        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) overlay.classList.remove('is-active');
            });
        });

        // AJAX Navigation
        const agendaLayout = document.querySelector('.agenda-layout');
        const scheduleCard = document.querySelector('.schedule-card');
        
        const loadAgenda = async (url) => {
            agendaLayout.style.opacity = '0.6';
            agendaLayout.style.pointerEvents = 'none';
            
            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                });
                
                if (response.ok) {
                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    const newMetrics = doc.querySelector('.agenda-metrics');
                    const newSidebar = doc.querySelector('.agenda-sidebar');
                    const newSchedule = doc.querySelector('.schedule-card');
                    const newAside = doc.querySelector('.agenda-aside');
                    
                    if (newSidebar && newSchedule && newAside) {
                        if (newMetrics) {
                            document.querySelector('.agenda-metrics').innerHTML = newMetrics.innerHTML;
                        }
                        document.querySelector('.agenda-sidebar').innerHTML = newSidebar.innerHTML;
                        document.querySelector('.schedule-card').innerHTML = newSchedule.innerHTML;
                        document.querySelector('.agenda-aside').innerHTML = newAside.innerHTML;
                        
                        // Update URL
                        history.pushState(null, '', url);
                    } else {
                        // Fallback if structure is different
                        window.location.href = url;
                    }
                } else {
                    window.location.href = url;
                }
            } catch (error) {
                console.error('Error loading agenda:', error);
                window.location.href = url;
            } finally {
                agendaLayout.style.opacity = '1';
                agendaLayout.style.pointerEvents = 'all';
            }
        };

        const updateSideActiveStates = (url) => {
            const urlObj = new URL(url, window.location.origin);
            const date = urlObj.searchParams.get('date');
            const filtro = urlObj.searchParams.get('filtro') || 'todos';
            
            // Update calendar active day
            if (date) {
                document.querySelectorAll('.calendar-day').forEach(day => {
                    const dayUrl = new URL(day.href);
                    if (dayUrl.searchParams.get('date') === date) {
                        day.classList.add('is-selected');
                    } else {
                        day.classList.remove('is-selected');
                    }
                });
            }
            
            // Update filter chips
            document.querySelectorAll('.filter-chip').forEach(chip => {
                const chipUrl = new URL(chip.href);
                if ((chipUrl.searchParams.get('filtro') || 'todos') === filtro) {
                    chip.classList.add('active');
                } else {
                    chip.classList.remove('active');
                }
            });
        };

        // Close dropdowns when clicking outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.appointment-dropdown.is-active').forEach(d => d.classList.remove('is-active'));
        });

        document.addEventListener('click', (e) => {
            const ajaxLink = e.target.closest('.ajax-link');
            if (ajaxLink) {
                e.preventDefault();
                loadAgenda(ajaxLink.href);
                return;
            }

            const appointmentCard = e.target.closest('.appointment-card[data-url]');
            if (appointmentCard && !e.target.closest('button, a, form, input, select, textarea, .appointment-actions')) {
                loadAgenda(appointmentCard.dataset.url);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (!['Enter', ' '].includes(e.key)) return;

            const appointmentCard = e.target.closest('.appointment-card[data-url]');
            if (!appointmentCard) return;

            e.preventDefault();
            loadAgenda(appointmentCard.dataset.url);
        });

        window.addEventListener('popstate', () => {
            loadAgenda(window.location.href);
        });
    });
</script>
@endpush
@endsection
