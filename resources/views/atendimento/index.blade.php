@extends('layouts.app')

@section('page-title', 'Atendimento')

@php
    $tabs = ['Evolução clínica', 'Odontograma', 'Plano e notas'];
    $hasConsulta = (bool) $selectedConsulta;
    $recordStatus = $registro?->status ?? 'rascunho';
    $odontogramForJson = old('odontograma_json') ? json_decode(old('odontograma_json'), true) : $odontogramMap;

    $upperTeethNumbers = [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28];
    $upperTeeth = collect($upperTeethNumbers)->map(function ($number) use ($odontogramForJson) {
        return ['number' => $number, 'tone' => $odontogramForJson[(string) $number]['tone'] ?? null];
    });

    $lowerTeethNumbers = [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38];
    $lowerTeeth = collect($lowerTeethNumbers)->map(function ($number) use ($odontogramForJson) {
        return ['number' => $number, 'tone' => $odontogramForJson[(string) $number]['tone'] ?? null];
    });

    $oldPlanText = old('plano_text');
    $oldPlanDone = old('plano_done');
    $planInputs = collect($oldPlanText ?? collect($planItems)->pluck('label')->all())
        ->map(function ($label, $index) use ($planItems, $oldPlanDone) {
            $fallback = $planItems[$index]['done'] ?? false;

            return [
                'label' => $label,
                'done' => is_array($oldPlanDone) ? array_key_exists($index, $oldPlanDone) : $fallback,
            ];
        })
        ->values();

    while ($planInputs->count() < 4) {
        $planInputs->push(['label' => '', 'done' => false]);
    }
@endphp

@push('styles')
<style>
    .care-page {
        display: grid;
        gap: 18px;
    }

    .care-toolbar,
    .care-stat,
    .care-card {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(202, 217, 237, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
    }

    .care-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 12px 14px 12px 18px;
    }

    .care-toolbar-note {
        display: flex;
        align-items: center;
        gap: 12px;
        color: var(--muted);
        font-size: 0.93rem;
        line-height: 1.55;
    }

    .care-toolbar-note i {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
        flex-shrink: 0;
    }

    .care-toolbar-actions,
    .patient-actions,
    .record-footer-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .care-button {
        min-height: 46px;
        padding: 0 18px;
        border-radius: 16px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-size: 0.92rem;
        font-weight: 800;
        text-decoration: none;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
    }

    .care-button:hover {
        transform: translateY(-1px);
    }

    .care-button:disabled {
        opacity: 0.55;
        cursor: not-allowed;
        transform: none;
    }

    .care-button.is-secondary {
        background: #ffffff;
        color: var(--ink);
    }

    .care-button.is-primary {
        background: linear-gradient(90deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: #ffffff;
        border-color: transparent;
        box-shadow: 0 18px 34px rgba(24, 184, 190, 0.22);
    }

    .care-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }

    .care-stat {
        min-height: 114px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .care-stat-icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .care-stat-icon.teal {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
    }

    .care-stat-icon.blue {
        color: #2563eb;
        background: rgba(59, 130, 246, 0.12);
    }

    .care-stat-icon.cyan {
        color: #0b7da5;
        background: rgba(32, 194, 214, 0.12);
    }

    .care-stat-icon.orange {
        color: #f97316;
        background: rgba(249, 115, 22, 0.12);
    }

    .care-stat-copy {
        min-width: 0;
    }

    .care-stat-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.84rem;
        margin-bottom: 6px;
    }

    .care-stat-copy strong {
        display: block;
        font-size: clamp(1.2rem, 2vw, 1.95rem);
        line-height: 1.08;
        letter-spacing: -0.05em;
        margin-bottom: 8px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .care-stat-meta {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--muted);
    }

    .care-stat-meta::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: #d0dbe8;
    }

    .care-stat-meta.live::before {
        background: #10b981;
    }

    .care-stat-meta.alert::before {
        background: #f97316;
    }

    .care-layout {
        display: grid;
        grid-template-columns: 274px minmax(0, 1fr) 342px;
        gap: 18px;
        align-items: start;
    }

    .care-left,
    .care-center,
    .care-right {
        display: grid;
        gap: 18px;
    }

    .care-card {
        overflow: hidden;
    }

    .card-pad {
        padding: 18px;
    }

    .card-title {
        font-size: 1.08rem;
        letter-spacing: -0.03em;
    }

    .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }

    .ghost-icon-button {
        width: 36px;
        height: 36px;
        border-radius: 12px;
        border: 1px solid rgba(214, 226, 241, 0.92);
        background: #ffffff;
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .patient-profile {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 14px;
    }

    .patient-avatar {
        width: 58px;
        height: 58px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
        color: #ffffff;
        font-size: 1rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .patient-name {
        font-size: 1.36rem;
        letter-spacing: -0.05em;
        margin-bottom: 6px;
    }

    .patient-meta {
        color: var(--muted);
        font-size: 0.84rem;
    }

    .patient-contact-list,
    .history-list,
    .alerts-list,
    .timeline-list,
    .steps-list,
    .record-legend,
    .financial-summary-grid {
        display: grid;
        gap: 10px;
    }

    .patient-contact {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--ink);
        font-size: 0.9rem;
    }

    .patient-contact i {
        width: 18px;
        color: var(--muted);
        text-align: center;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 28px;
        padding: 0 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .status-pill.live {
        color: var(--success);
        background: rgba(18, 161, 80, 0.12);
    }

    .patient-status-wrap {
        margin: 14px 0 16px;
    }

    .patient-actions,
    .record-footer-actions {
        flex-wrap: wrap;
    }

    .patient-actions .care-button,
    .record-footer-actions .care-button {
        flex: 1 1 0;
    }

    .history-item,
    .step-item,
    .signature-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 16px;
        background: rgba(247, 250, 255, 0.92);
        border: 1px solid rgba(224, 233, 244, 0.92);
    }

    .history-main,
    .step-main,
    .signature-main {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .history-main i,
    .step-main i,
    .signature-main i {
        width: 16px;
        color: var(--muted);
        text-align: center;
    }

    .history-copy,
    .step-copy,
    .signature-copy {
        min-width: 0;
    }

    .history-copy strong,
    .step-copy strong,
    .signature-copy strong {
        display: block;
        font-size: 0.9rem;
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .history-copy span,
    .step-copy span,
    .signature-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.78rem;
        margin-top: 4px;
    }

    .history-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 14px;
        color: var(--accent-dark);
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 800;
    }

    .alert-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 12px;
        border-radius: 14px;
        font-size: 0.86rem;
        font-weight: 700;
    }

    .alert-item.warning {
        color: #b45309;
        background: rgba(251, 191, 36, 0.12);
        border: 1px solid rgba(245, 158, 11, 0.24);
    }

    .alert-item.danger {
        color: #dc2626;
        background: rgba(254, 226, 226, 0.78);
        border: 1px solid rgba(248, 113, 113, 0.26);
    }

    .alert-item.info {
        color: #2563eb;
        background: rgba(219, 234, 254, 0.68);
        border: 1px solid rgba(96, 165, 250, 0.26);
    }

    .record-card-head {
        padding: 18px 18px 0;
    }

    .record-tabs {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 0 18px;
        border-bottom: 1px solid rgba(223, 233, 244, 0.92);
        overflow-x: auto;
    }

    .record-tab {
        position: relative;
        padding: 0 0 12px;
        color: var(--muted);
        font-size: 0.88rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .record-tab.active {
        color: var(--accent-dark);
    }

    .record-tab.active::after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        bottom: -1px;
        height: 3px;
        border-radius: 999px;
        background: var(--accent);
    }

    .record-body {
        padding: 18px;
        display: grid;
        gap: 18px;
    }

    .form-group {
        display: grid;
        gap: 8px;
    }

    .form-group label,
    .section-title,
    .assessment-field span {
        font-size: 0.82rem;
        font-weight: 800;
        color: var(--ink);
    }

    .care-textarea,
    .care-input,
    .plan-input,
    .notes-editor,
    .assessment-value {
        border-radius: 14px;
        border: 1px solid rgba(214, 226, 241, 0.94);
        background: #ffffff;
    }

    .care-textarea,
    .care-input,
    .plan-input {
        width: 100%;
        color: #425979;
        font: inherit;
        outline: none;
    }

    .care-textarea {
        min-height: 52px;
        padding: 14px 14px 13px;
        font-size: 0.9rem;
        line-height: 1.55;
        resize: vertical;
    }

    .care-input {
        min-height: 48px;
        padding: 0 14px;
        font-size: 0.9rem;
        font-weight: 700;
    }

    .appointment-picker {
        min-width: 280px;
    }

    .appointment-picker .care-input {
        background: rgba(255, 255, 255, 0.96);
    }

    .empty-state {
        padding: 34px 24px;
        border-radius: 20px;
        background: rgba(247, 250, 255, 0.92);
        border: 1px dashed rgba(188, 204, 226, 0.96);
        color: var(--muted);
        display: grid;
        gap: 10px;
        text-align: center;
    }

    .empty-state strong {
        color: var(--ink);
        font-size: 1rem;
    }

    .assessment-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .assessment-field {
        display: grid;
        gap: 8px;
    }

    .assessment-value {
        min-height: 48px;
        padding: 0 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        color: #425979;
        font-size: 0.9rem;
        font-weight: 700;
    }

    .odontogram-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 208px;
        gap: 18px;
        align-items: start;
    }

    .odontogram-shell {
        display: grid;
        gap: 0;
        background: #ffffff;
        padding: 20px 10px;
        border-radius: 20px;
    }

    .odontogram-row {
        display: grid;
        grid-template-columns: repeat(16, minmax(0, 1fr));
        gap: 0;
        align-items: end;
    }

    .odontogram-row.lower-arch {
        align-items: start;
    }

    .odontogram-midline {
        border-top: 1px dashed #cbd5e1;
        margin: 14px 0;
        width: 100%;
    }

    .tooth-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        position: relative;
        cursor: pointer;
        padding: 4px;
        transition: all 0.2s;
        border-radius: 8px;
    }

    .tooth-item:hover {
        background: rgba(59, 130, 246, 0.04);
        transform: translateY(-4px);
        border-color: rgba(59, 130, 246, 0.1);
    }

    .tooth-item.selected {
        background: rgba(59, 130, 246, 0.08);
        border-color: rgba(59, 130, 246, 0.4);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
    }

    .tooth-item:active {
        transform: scale(0.92);
    }

    .tooth-figure {
        width: auto;
        height: 80px;
        display: block;
        margin: 0 auto;
        transition: all 0.2s;
        /* Cor cinza como na imagem de referência */
        filter: brightness(0) saturate(100%) invert(50%) sepia(10%) saturate(300%) hue-rotate(180deg);
        opacity: 0.7;
    }

    .tooth-item.selected .tooth-figure {
        filter: brightness(0) saturate(100%) invert(35%) sepia(85%) saturate(2000%) hue-rotate(210deg);
        opacity: 1;
        transform: scale(1.08);
    }

    .tooth-item.observation .tooth-figure {
        filter: brightness(0) saturate(100%) invert(60%) sepia(60%) saturate(500%) hue-rotate(140deg);
        opacity: 0.9;
    }

    .tooth-item.treatment .tooth-figure {
        filter: brightness(0) saturate(100%) invert(35%) sepia(85%) saturate(2000%) hue-rotate(210deg);
        opacity: 0.9;
    }

    .tooth-item.follow-up .tooth-figure {
        filter: brightness(0) saturate(100%) invert(65%) sepia(90%) saturate(1000%) hue-rotate(10deg);
        opacity: 0.9;
    }

    .tooth-dot {
        position: absolute;
        top: 0;
        right: 4px;
        width: 8px;
        height: 8px;
        border-radius: 999px;
        display: none;
    }

    .lower-arch .tooth-dot {
        top: auto;
        bottom: 0;
    }

    .tooth-item.observation .tooth-dot,
    .tooth-item.treatment .tooth-dot,
    .tooth-item.follow-up .tooth-dot {
        display: block;
    }

    .tooth-item.observation .tooth-dot {
        background: #18b8be;
    }

    .tooth-item.treatment .tooth-dot {
        background: #3b82f6;
    }

    .tooth-item.follow-up .tooth-dot {
        background: #f59e0b;
    }

    .tooth-number {
        font-size: 0.68rem;
        color: #5f7696;
        font-weight: 700;
        line-height: 1;
    }

    .record-legend {
        grid-template-columns: repeat(3, auto);
        align-items: center;
        gap: 16px;
        color: var(--muted);
        font-size: 0.76rem;
        font-weight: 700;
        margin-top: 6px;
    }

    .record-legend span {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .record-legend span::before {
        content: '';
        width: 10px;
        height: 10px;
        border-radius: 999px;
    }

    .record-legend .legend-observation::before {
        background: #18b8be;
    }

    .record-legend .legend-treatment::before {
        background: #3b82f6;
    }

    .record-legend .legend-follow-up::before {
        background: #f59e0b;
    }

    .plan-card {
        padding: 12px;
        border-radius: 18px;
        border: 1px solid rgba(223, 233, 244, 0.92);
        background: rgba(249, 252, 255, 0.94);
    }

    .plan-card .section-title {
        margin-bottom: 10px;
    }

    .plan-list {
        display: grid;
        gap: 10px;
    }

    .plan-item {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--ink);
        font-size: 0.88rem;
    }

    .plan-input {
        min-height: 38px;
        padding: 0 10px;
        font-size: 0.86rem;
    }

    .plan-check input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .plan-check {
        position: relative;
        width: 18px;
        height: 18px;
        border-radius: 5px;
        border: 1px solid rgba(186, 201, 221, 0.94);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        color: transparent;
        background: #ffffff;
        flex-shrink: 0;
        cursor: pointer;
    }

    .plan-item.done .plan-check {
        background: var(--accent);
        border-color: var(--accent);
        color: #ffffff;
    }

    .notes-editor {
        overflow: hidden;
    }

    .notes-toolbar {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border-bottom: 1px solid rgba(223, 233, 244, 0.92);
        background: rgba(247, 250, 255, 0.9);
        flex-wrap: wrap;
    }

    .notes-tool {
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #5f7696;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .notes-tool:hover {
        background: #eef4fb;
    }

    .notes-text {
        min-height: 112px;
        padding: 14px;
        color: #425979;
        font-size: 0.9rem;
        line-height: 1.65;
    }

    .timeline-list {
        gap: 12px;
    }

    .timeline-item {
        display: grid;
        grid-template-columns: 40px 28px minmax(0, 1fr);
        gap: 12px;
        align-items: center;
    }

    .timeline-time {
        color: var(--muted);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .timeline-icon {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        font-size: 0.8rem;
        border: 1px solid rgba(218, 228, 240, 0.96);
        background: #ffffff;
        color: #90a4be;
        position: relative;
    }

    .timeline-icon::after {
        content: '';
        position: absolute;
        left: 50%;
        top: calc(100% + 6px);
        transform: translateX(-50%);
        width: 1px;
        height: 24px;
        background: rgba(221, 231, 242, 0.96);
    }

    .timeline-item:last-child .timeline-icon::after {
        display: none;
    }

    .timeline-item.done .timeline-icon {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
        border-color: rgba(24, 184, 190, 0.22);
    }

    .timeline-item.current .timeline-icon {
        color: #2563eb;
        background: rgba(59, 130, 246, 0.12);
        border-color: rgba(59, 130, 246, 0.24);
    }

    .timeline-content {
        padding: 10px 12px;
        border-radius: 14px;
        font-size: 0.88rem;
        font-weight: 700;
        color: #445a79;
    }

    .timeline-item.current .timeline-content {
        background: rgba(238, 244, 255, 0.96);
        color: var(--ink);
    }

    .financial-summary-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin-bottom: 14px;
    }

    .financial-summary-item {
        padding-right: 8px;
    }

    .financial-summary-item:not(:last-child) {
        border-right: 1px solid rgba(223, 233, 244, 0.92);
    }

    .financial-summary-item span {
        display: block;
        color: var(--muted);
        font-size: 0.75rem;
        margin-bottom: 8px;
    }

    .financial-summary-item strong {
        display: block;
        font-size: 1.02rem;
        letter-spacing: -0.04em;
    }

    .financial-coverage {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 14px;
        margin-top: 10px;
    }

    .financial-coverage-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.76rem;
        margin-bottom: 8px;
    }

    .financial-coverage-copy strong {
        display: block;
        font-size: 1.9rem;
        line-height: 1;
        letter-spacing: -0.05em;
    }

    .financial-gauge {
        --value: 68;
        width: 128px;
        aspect-ratio: 2 / 1;
        position: relative;
        overflow: hidden;
        flex-shrink: 0;
    }

    .financial-gauge::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 140px 140px 0 0;
        background:
            radial-gradient(circle at 50% 100%, transparent 0 52%, white 52.4%),
            conic-gradient(
                from 180deg at 50% 100%,
                var(--accent) 0deg calc(var(--value) * 1.8deg),
                #dbe5f0 calc(var(--value) * 1.8deg) 180deg,
                transparent 180deg 360deg
            );
    }

    .steps-list {
        gap: 12px;
    }

    .step-date {
        color: var(--muted);
        font-size: 0.78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .signature-item {
        padding: 14px;
    }

    .signature-main i {
        color: #8b5cf6;
    }

    @media (max-width: 1400px) {
        .care-layout {
            grid-template-columns: 254px minmax(0, 1fr) 320px;
        }
    }

    @media (max-width: 1240px) {
        .care-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .care-layout {
            grid-template-columns: 1fr;
        }

        .care-left,
        .care-right {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 900px) {
        .care-toolbar,
        .care-toolbar-actions,
        .patient-actions,
        .record-footer-actions,
        .care-left,
        .care-right,
        .financial-coverage {
            flex-direction: column;
            align-items: stretch;
        }

        .care-toolbar-actions .care-button,
        .patient-actions .care-button,
        .record-footer-actions .care-button {
            width: 100%;
        }

        .assessment-grid,
        .odontogram-layout,
        .financial-summary-grid {
            grid-template-columns: 1fr;
        }

        .financial-summary-item:not(:last-child) {
            border-right: 0;
            border-bottom: 1px solid rgba(223, 233, 244, 0.92);
            padding-bottom: 12px;
        }
    }

    @media (max-width: 760px) {
        .care-stats {
            grid-template-columns: 1fr;
        }

        .record-tabs {
            gap: 14px;
        }

        .odontogram-shell {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .odontogram-row {
            min-width: 560px;
        }

        .tooth-figure {
            width: 28px;
            height: 42px;
        }
    }
</style>
@endpush

@section('content')
<div class="care-page">
    <section class="care-toolbar">
        <div class="care-toolbar-note">
            <i class="fas fa-clipboard-list"></i>
            <span>{{ $hasConsulta ? 'Consulta selecionada: ' . $patient['appointment'] : 'Selecione uma consulta agendada para iniciar o atendimento.' }}</span>
        </div>

        <div class="care-toolbar-actions">
            <form action="{{ route('atendimento.index') }}" method="GET" class="appointment-picker">
                <select name="consulta_id" class="care-input" onchange="this.form.submit()">
                    @forelse ($appointmentQueue as $item)
                        <option value="{{ $item['id'] }}" @selected($item['active'])>
                            {{ $item['time'] }} - {{ $item['patient'] }} ({{ $item['state']['label'] }})
                        </option>
                    @empty
                        <option value="">Nenhuma consulta disponível</option>
                    @endforelse
                </select>
            </form>

            <button type="submit" form="careRecordForm" name="submit_action" value="draft" class="care-button is-secondary" @disabled(!$hasConsulta || $readOnly)>
                <i class="far fa-floppy-disk"></i>
                <span>Salvar rascunho</span>
            </button>
            <button type="submit" form="careRecordForm" name="submit_action" value="finish" class="care-button is-primary" @disabled(!$hasConsulta || $readOnly)>
                <i class="fas fa-check"></i>
                <span>Finalizar atendimento</span>
            </button>
        </div>
    </section>

    @if ($errors->any())
        <div class="empty-state" style="text-align: left;">
            <strong>Revise os campos do atendimento</strong>
            @foreach ($errors->all() as $error)
                <span>{{ $error }}</span>
            @endforeach
        </div>
    @endif

    <section class="care-stats">
        @foreach ($summaryCards as $card)
            <article class="care-stat">
                <div class="care-stat-icon {{ $card['tone'] }}">
                    <i class="fas {{ $card['icon'] }}"></i>
                </div>

                <div class="care-stat-copy">
                    <span>{{ $card['label'] }}</span>
                    <strong>{{ $card['value'] }}</strong>
                    <div class="care-stat-meta {{ $card['status'] ?? '' }}">{{ $card['meta'] }}</div>
                </div>
            </article>
        @endforeach
    </section>

    <section class="care-layout">
        <aside class="care-left">
            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Paciente</h2>
                </div>

                @if ($patient)
                    <div class="patient-profile">
                        <div class="patient-avatar">{{ $patient['initials'] }}</div>
                        <div>
                            <h3 class="patient-name">{{ $patient['name'] }}</h3>
                            <div class="patient-meta">{{ $patient['age'] }} • {{ $patient['cpf'] }}</div>
                        </div>
                    </div>

                    <div class="patient-contact-list">
                        <div class="patient-contact">
                            <i class="fas fa-phone"></i>
                            <span>{{ $patient['phone'] }}</span>
                        </div>
                        <div class="patient-contact">
                            <i class="far fa-envelope"></i>
                            <span>{{ $patient['email'] }}</span>
                        </div>
                        <div class="patient-contact">
                            <i class="fas fa-shield-heart"></i>
                            <span>Convênio: {{ $patient['insurance'] }}</span>
                        </div>
                    </div>

                    <div class="patient-status-wrap">
                        <span class="status-pill live">{{ $patient['status'] }}</span>
                    </div>

                    <div class="patient-actions">
                        <a href="{{ $patient['record_url'] }}" class="care-button is-primary">
                            <i class="far fa-folder-open"></i>
                            <span>Abrir prontuário</span>
                        </a>
                        @if ($patient['whatsapp_url'])
                            <a href="{{ $patient['whatsapp_url'] }}" target="_blank" class="care-button is-secondary">
                                <i class="fab fa-whatsapp"></i>
                                <span>Enviar mensagem</span>
                            </a>
                        @endif
                    </div>
                @else
                    <div class="empty-state">
                        <strong>Nenhum paciente selecionado</strong>
                        <span>Abra um atendimento a partir da agenda.</span>
                    </div>
                @endif
            </article>

            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Histórico recente</h2>
                </div>

                <div class="history-list">
                    @forelse ($historyItems as $item)
                        <div class="history-item" style="flex-direction: column; align-items: flex-start; gap: 8px;">
                            <div class="history-main">
                                <i class="far fa-calendar"></i>
                                <div class="history-copy">
                                    <strong>{{ $item['date'] }}</strong>
                                    <span>{{ $item['label'] }} • {{ $item['status'] }}</span>
                                </div>
                            </div>
                            @if(!empty($item['procedures']))
                                <div style="display: flex; flex-wrap: wrap; gap: 4px; padding-left: 26px;">
                                    @foreach($item['procedures'] as $proc)
                                        <span style="font-size: 0.65rem; background: #eef4fa; padding: 2px 8px; border-radius: 99px; color: #3b82f6; font-weight: 700;">{{ $proc }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="empty-state">
                            <strong>Sem histórico anterior</strong>
                            <span>Os atendimentos salvos aparecerão aqui.</span>
                        </div>
                    @endforelse
                </div>

                <a href="{{ $patient['record_url'] ?? route('pacientes.index') }}" class="history-link">
                    Ver todo histórico
                    <i class="fas fa-arrow-right"></i>
                </a>
            </article>

            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Alertas clínicos</h2>
                </div>

                <div class="alerts-list">
                    @forelse ($alerts as $alert)
                        <div class="alert-item {{ $alert['tone'] }}">
                            <i class="fas {{ $alert['icon'] }}"></i>
                            <span>{{ $alert['label'] }}</span>
                        </div>
                    @empty
                        <div class="empty-state">
                            <strong>Nenhum alerta clínico</strong>
                            <span>Não há observações cadastradas para este paciente.</span>
                        </div>
                    @endforelse
                </div>
            </article>
        </aside>

        <main class="care-center">
            @if ($hasConsulta)
            <form id="careRecordForm" action="{{ route('atendimento.registro.save', $selectedConsulta) }}" method="POST">
                @csrf
                <input
                    type="hidden"
                    name="odontograma_json"
                    id="odontogramInput"
                    value="{{ e(json_encode($odontogramForJson ?: (object) [])) }}"
                >

            <article class="care-card">
                <div class="record-card-head">
                    <div class="card-head" style="margin-bottom: 14px;">
                        <h2 class="card-title">Registro do atendimento</h2>
                        <button type="button" class="ghost-icon-button" aria-label="Mais opções">
                            <i class="fas fa-ellipsis"></i>
                        </button>
                    </div>
                </div>

                <div class="record-tabs">
                    <div class="record-tab active" data-target="tab-evolucao">Evolução clínica</div>
                    <div class="record-tab" data-target="tab-odontograma">Odontograma</div>
                    <div class="record-tab" data-target="tab-plano">Plano e notas</div>
                </div>

                <div class="record-body">
                    <!-- Tab: Evolução clínica -->
                    <div class="tab-pane active" id="tab-evolucao">
                        <div class="form-group">
                            <label>Queixa principal</label>
                            <textarea name="queixa_principal" class="care-textarea" rows="3" placeholder="Registre a queixa principal relatada pelo paciente." @readonly($readOnly)>{{ old('queixa_principal', $registro?->queixa_principal) }}</textarea>
                        </div>

                        <div class="form-group">
                            <div class="section-title">Avaliação clínica</div>
                            <div class="assessment-grid">
                                @foreach ($assessmentOptions as $fieldName => $field)
                                    <div class="assessment-field">
                                        <span>{{ $field['label'] }}</span>
                                        <select name="{{ $fieldName }}" class="care-input" @disabled($readOnly)>
                                            @foreach ($field['options'] as $value => $label)
                                                <option value="{{ $value }}" @selected(old($fieldName, $registro?->{$fieldName}) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Odontograma -->
                    <div class="tab-pane" id="tab-odontograma" style="display: none;">
                        <div class="form-group">
                            <div class="section-title" id="odontograma">Odontograma</div>

                            <div class="odontogram-shell">
                                {{-- Upper arch --}}
                                <div class="odontogram-row upper-arch">
                                    @foreach ($upperTeeth as $tooth)
                                        <div class="tooth-item {{ $tooth['tone'] }}" data-tooth="{{ $tooth['number'] }}" data-tone="{{ $tooth['tone'] }}">
                                            <span class="tooth-dot"></span>
                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $tooth['number']])
                                            <span class="tooth-number">{{ $tooth['number'] }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Midline --}}
                                <div class="odontogram-midline"></div>

                                {{-- Lower arch - numbers on top --}}
                                <div class="odontogram-row lower-arch">
                                    @foreach ($lowerTeeth as $tooth)
                                        <div class="tooth-item {{ $tooth['tone'] }}" data-tooth="{{ $tooth['number'] }}" data-tone="{{ $tooth['tone'] }}">
                                            <span class="tooth-number">{{ $tooth['number'] }}</span>
                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $tooth['number']])
                                            <span class="tooth-dot"></span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="record-legend">
                                    <span class="legend-observation">Observação</span>
                                    <span class="legend-treatment">Tratamento</span>
                                    <span class="legend-follow-up">Acompanhamento</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab: Plano e notas -->
                    <div class="tab-pane" id="tab-plano" style="display: none;">
                        <div class="plan-card" style="margin-bottom: 24px;">
                            <div class="section-title">Plano do dia</div>

                            <div class="plan-list">
                                @foreach ($planInputs as $index => $item)
                                    <div class="plan-item {{ $item['done'] ? 'done' : '' }}">
                                        <label class="plan-check">
                                            <input type="checkbox" name="plano_done[{{ $index }}]" value="1" @checked($item['done']) @disabled($readOnly)>
                                            <i class="fas fa-check"></i>
                                        </label>
                                        <input
                                            type="text"
                                            class="plan-input"
                                            name="plano_text[{{ $index }}]"
                                            value="{{ $item['label'] }}"
                                            placeholder="Adicionar ação do atendimento"
                                            @readonly($readOnly)
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="section-title">Notas clínicas</div>
                            <textarea name="notas_clinicas" class="care-textarea" rows="7" placeholder="Registre evolução, condutas, orientações e recomendações." @readonly($readOnly)>{{ old('notas_clinicas', $registro?->notas_clinicas) }}</textarea>
                        </div>
                    </div>

                    <div class="record-footer-actions">
                        <button type="submit" name="submit_action" value="draft" class="care-button is-secondary" @disabled($readOnly)>
                            <i class="far fa-floppy-disk"></i>
                            <span>Salvar rascunho</span>
                        </button>
                        <button type="submit" name="submit_action" value="finish" class="care-button is-primary" @disabled($readOnly)>
                            <i class="fas fa-check"></i>
                            <span>Finalizar atendimento</span>
                        </button>
                    </div>
                </div>
            </article>
            </form>
            @else
                <article class="care-card card-pad">
                    <div class="empty-state">
                        <strong>Nenhuma consulta disponível para atendimento</strong>
                        <span>Crie ou selecione um agendamento na agenda para registrar o atendimento clínico.</span>
                        <a href="{{ route('agenda.index') }}" class="care-button is-primary" style="justify-self: center; text-decoration: none;">
                            <i class="fas fa-calendar-days"></i>
                            <span>Ir para agenda</span>
                        </a>
                    </div>
                </article>
            @endif
        </main>

        <aside class="care-right">
            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Linha do tempo do atendimento</h2>
                </div>

                <div class="timeline-list">
                    @forelse ($timelineItems as $item)
                        <div class="timeline-item {{ $item['state'] }}">
                            <div class="timeline-time">{{ $item['time'] }}</div>
                            <div class="timeline-icon">
                                <i class="fas {{ $item['icon'] }}"></i>
                            </div>
                            <div class="timeline-content">{{ $item['label'] }}</div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <strong>Sem atendimento aberto</strong>
                            <span>A linha do tempo será montada ao selecionar uma consulta.</span>
                        </div>
                    @endforelse
                </div>
            </article>

            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Financeiro do paciente</h2>
                </div>

                @if ($financialSummary)
                    <div class="financial-summary-grid">
                        <div class="financial-summary-item">
                            <span>Recebido</span>
                            <strong>{{ $financialSummary['paid'] }}</strong>
                        </div>
                        <div class="financial-summary-item">
                            <span>Pendente</span>
                            <strong>{{ $financialSummary['pending'] }}</strong>
                        </div>
                        <div class="financial-summary-item">
                            <span>Transações</span>
                            <strong>{{ $financialSummary['transactions'] }}</strong>
                        </div>
                    </div>

                    <div class="financial-coverage">
                        <div class="financial-coverage-copy">
                            <span>Percentual pago</span>
                            <strong>{{ $financialSummary['coverage'] }}%</strong>
                        </div>

                        <div class="financial-gauge" style="--value: {{ $financialSummary['coverage'] }};"></div>
                    </div>
                @else
                    <div class="empty-state">
                        <strong>Nenhum paciente selecionado</strong>
                        <span>O resumo financeiro será calculado pelas transações cadastradas.</span>
                    </div>
                @endif
            </article>

            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Próximos passos</h2>
                </div>

                <div class="steps-list">
                    @forelse ($nextSteps as $step)
                        @php
                            $isSubmitStep = !empty($step['target']);
                            $stepUrl = $step['url'] ?? $step['anchor'] ?? null;
                        @endphp

                        @if ($isSubmitStep)
                            <button
                                type="submit"
                                form="{{ $step['target'] }}"
                                name="submit_action"
                                value="{{ !empty($step['finish']) ? 'finish' : 'draft' }}"
                                class="step-item"
                                style="width: 100%; border: 0; text-align: left; cursor: pointer;"
                            >
                        @elseif ($stepUrl)
                            <a href="{{ $stepUrl }}" class="step-item" style="text-decoration: none;">
                        @else
                            <div class="step-item">
                        @endif
                            <div class="step-main">
                                <i class="fas {{ $step['icon'] }}"></i>
                                <div class="step-copy">
                                    <strong>{{ $step['label'] }}</strong>
                                    @if (!empty($step['date'] ?? null))
                                        <span>{{ $step['date'] }}</span>
                                    @endif
                                </div>
                            </div>
                            <i class="fas fa-chevron-right" style="font-size: 0.78rem; color: var(--muted);"></i>
                        @if ($isSubmitStep)
                            </button>
                        @elseif ($stepUrl)
                            </a>
                        @else
                            </div>
                        @endif
                    @empty
                        <div class="empty-state">
                            <strong>Sem próximos passos</strong>
                            <span>Selecione uma consulta para ver ações disponíveis.</span>
                        </div>
                    @endforelse
                </div>
            </article>

            <article class="care-card card-pad">
                <div class="card-head">
                    <h2 class="card-title">Status do registro</h2>
                </div>

                <div class="signature-item">
                    <div class="signature-main">
                        <i class="fas {{ $recordStatus === 'finalizado' ? 'fa-circle-check' : 'fa-pen-to-square' }}"></i>
                        <div class="signature-copy">
                            <strong>{{ $recordStatus === 'finalizado' ? 'Atendimento finalizado' : 'Rascunho em aberto' }}</strong>
                            <span>
                                @if ($registro?->finalizado_em)
                                    Finalizado em {{ $registro->finalizado_em->format('d/m/Y H:i') }}
                                @elseif ($registro)
                                    Última atualização em {{ $registro->updated_at->format('d/m/Y H:i') }}
                                @else
                                    Nenhum registro salvo para esta consulta
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </article>
        </aside>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const teeth = document.querySelectorAll('.tooth-item');
        const readOnly = {{ $readOnly ? 'true' : 'false' }};
        const odontogramInput = document.getElementById('odontogramInput');
        const tones = ['', 'observation', 'treatment', 'follow-up'];
        const toneLabels = {
            observation: 'Observação',
            treatment: 'Tratamento',
            'follow-up': 'Acompanhamento'
        };

        const readOdontogram = () => {
            if (!odontogramInput?.value) {
                return {};
            }

            try {
                return JSON.parse(odontogramInput.value) || {};
            } catch (error) {
                return {};
            }
        };

        const writeOdontogram = (data) => {
            if (odontogramInput) {
                odontogramInput.value = JSON.stringify(data);
            }
        };

        teeth.forEach(tooth => {
            tooth.addEventListener('click', function() {
                if (readOnly) return;
                const toothNumber = this.dataset.tooth;
                const currentTone = this.dataset.tone || '';
                const nextTone = tones[(tones.indexOf(currentTone) + 1) % tones.length];
                const odontogram = readOdontogram();

                this.classList.remove('observation', 'treatment', 'follow-up', 'selected');

                if (nextTone) {
                    this.classList.add(nextTone, 'selected');
                    this.dataset.tone = nextTone;
                    odontogram[toothNumber] = { tone: nextTone };
                    window.showToast?.(`Dente ${toothNumber}: ${toneLabels[nextTone]}`, 'fa-tooth');
                } else {
                    this.dataset.tone = '';
                    delete odontogram[toothNumber];
                    window.showToast?.(`Dente ${toothNumber}: marcação removida`, 'fa-tooth');
                }

                writeOdontogram(odontogram);
            });
        });

        document.querySelectorAll('.plan-check input').forEach(input => {
            input.addEventListener('change', function() {
                this.closest('.plan-item')?.classList.toggle('done', this.checked);
            });
        });

        // Tab Switching Logic
        const tabs = document.querySelectorAll('.record-tab');
        const panes = document.querySelectorAll('.tab-pane');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const targetId = tab.getAttribute('data-target');
                if (!targetId) return;

                tabs.forEach(t => t.classList.remove('active'));
                panes.forEach(p => p.style.display = 'none');
                
                tab.classList.add('active');
                document.getElementById(targetId).style.display = 'block';
            });
        });

        @if(session('success'))
            window.showToast?.("{{ session('success') }}", 'fa-check-circle');
        @endif
    });
</script>
@endpush
