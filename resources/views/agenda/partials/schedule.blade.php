@php
    $buildUrl = function ($date, $filtro = null, $viewType = null, $selectedId = null) use ($activeFilter, $view) {
        return route('agenda.index', array_filter([
            'date' => $date->format('Y-m-d'),
            'filtro' => $filtro && $filtro !== 'todos' ? $filtro : ($filtro === null ? ($activeFilter !== 'todos' ? $activeFilter : null) : null),
            'view' => ($viewType ?? $view) !== 'day' ? ($viewType ?? $view) : null,
            'selected_id' => $selectedId,
        ]));
    };
@endphp

<div class="schedule-header">
    <div class="schedule-title-wrap">
        <h2 class="schedule-title">Agenda do dia</h2>
        <p class="schedule-subtitle">{{ $dayHeadline }}</p>
    </div>

    <div class="schedule-controls">
        <div class="date-switcher">
            <a href="{{ $buildUrl($prevDate) }}" class="nav-square ajax-link" aria-label="Anterior">
                <i class="fas fa-chevron-left"></i>
            </a>
            <strong>{{ $view === 'day' ? $dayHeadline : ($view === 'week' ? "Semana de " . $weekStart->format('d/m') : $currentMonthLabel) }}</strong>
            <a href="{{ $buildUrl($nextDate) }}" class="nav-square ajax-link" aria-label="Próximo">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>

        <div class="view-tabs" aria-label="Visualização atual">
            <a href="{{ $buildUrl($selectedDate, null, 'day') }}" class="view-tab ajax-link {{ $view === 'day' ? 'active' : '' }}">Dia</a>
            <a href="{{ $buildUrl($selectedDate, null, 'week') }}" class="view-tab ajax-link {{ $view === 'week' ? 'active' : '' }}">Semana</a>
            <a href="{{ $buildUrl($selectedDate, null, 'month') }}" class="view-tab ajax-link {{ $view === 'month' ? 'active' : '' }}">Mês</a>
        </div>
    </div>
</div>

@if($view === 'day')
<div
    class="timeline-shell"
    style="--timeline-height: {{ $timelineHeight }}px; --hour-row-height: {{ round(($timelineHeight / max($timelineHours->count(), 1)), 1) }}px;"
>
    <div class="timeline-hours" aria-hidden="true">
        @foreach ($timelineHours as $hour)
            <div class="timeline-hour" style="top: {{ round(($hour - $calendarStartHour) * ($timelineHeight / max($timelineHours->count(), 1)), 1) }}px;">
                {{ str_pad((string) $hour, 2, '0', STR_PAD_LEFT) }}:00
            </div>
        @endforeach
    </div>

    <div class="timeline-track">
        @if ($showCurrentMarker)
            <div class="timeline-now" style="top: {{ $currentMarkerTop }}px;">
                <span>{{ $now->format('H:i') }}</span>
            </div>
        @endif

        @forelse ($visibleAppointments as $appointment)
            <div
               class="appointment-card tone-{{ $appointment['tone'] }} {{ ($selectedAppointment['id'] ?? 0) == $appointment['id'] ? 'is-active' : '' }} {{ (isset($appointment['total_cols']) && $appointment['total_cols'] > 1) ? 'is-overlapping' : '' }}"
               style="
                    top: {{ $appointment['top'] }}px;
                    @if(isset($appointment['total_cols']) && $appointment['total_cols'] > 1)
                        width: calc((100% - 32px) / {{ $appointment['total_cols'] }});
                        left: calc(16px + ({{ $appointment['col_index'] }} * (100% - 32px) / {{ $appointment['total_cols'] }}));
                        z-index: {{ 10 + $appointment['col_index'] }};
                    @endif
               "
               role="button"
               tabindex="0"
               data-url="{{ $buildUrl($selectedDate, null, null, $appointment['id']) }}">
                <div class="appointment-time">{{ $appointment['time_label'] }}</div>

                <div class="appointment-main">
                    <div class="appointment-patient">
                        <span class="appointment-icon">
                            <i class="fas {{ $appointment['type_icon'] }}"></i>
                        </span>
                        <strong>{{ $appointment['patient_name'] }}</strong>
                    </div>
                    <div class="appointment-type">{{ $appointment['type_label'] }}</div>
                </div>

                <div class="appointment-meta">{{ $appointment['dentist_name'] }}</div>

                <div class="appointment-actions">
                    @if($appointment['status']['key'] === 'pending')
                        <form action="{{ route('agenda.update', $appointment['id']) }}" method="POST" style="margin:0;" class="appointment-confirm-form">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="status" value="confirmada">
                            <button type="submit" class="confirm-inline-button" title="Confirmar consulta">
                                <i class="fas fa-check"></i>
                                <span>Confirmar</span>
                            </button>
                        </form>
                    @else
                        <span class="status-pill {{ $appointment['status']['key'] }}">
                            <i class="fas {{ $appointment['status']['icon'] }}"></i>
                            <span>{{ $appointment['status']['label'] }}</span>
                        </span>
                    @endif
                    <div class="appointment-menu-container">
                        <button type="button" class="appointment-menu-trigger" onclick="event.preventDefault(); event.stopPropagation(); document.querySelectorAll('.appointment-dropdown.is-active').forEach(d => d !== this.nextElementSibling && d.classList.remove('is-active')); this.nextElementSibling.classList.toggle('is-active');">
                            <i class="fas fa-ellipsis-vertical"></i>
                        </button>
                        <div class="appointment-dropdown" onclick="event.stopPropagation();">
                            @if($appointment['status']['key'] === 'pending')
                                <form action="{{ route('agenda.update', $appointment['id']) }}" method="POST" style="margin:0;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="confirmada">
                                    <button type="submit" style="width:100%; text-align:left; color:#10b981;"><i class="fas fa-check-circle" style="margin-right:8px;"></i>Confirmar</button>
                                </form>
                            @endif
                            <button type="button" onclick="openRescheduleModal({{ $appointment['id'] }}, '{{ $appointment['start_at']->format('Y-m-d\TH:i') }}'); this.parentElement.classList.remove('is-active');">
                                <i class="fas fa-calendar-day" style="margin-right:8px;"></i>Remarcar
                            </button>
                            <a href="{{ !empty($appointment['patient_id']) ? route('pacientes.show', $appointment['patient_id']) : route('pacientes.index', ['search' => $appointment['patient_name']]) }}" style="color:var(--accent-dark);">
                                <i class="fas fa-folder-open" style="margin-right:8px;"></i>Prontuário
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="timeline-empty">
                <div>
                    <strong>Nenhum compromisso para este filtro</strong>
                    Ajuste os filtros rápidos ou avance para outro dia para visualizar a agenda.
                </div>
            </div>
        @endforelse
    </div>
</div>
@elseif($view === 'week')
<div class="week-grid">
    @for($i = 0; $i < 7; $i++)
        @php
            $day = $weekStart->copy()->addDays($i);
            $dayApps = $weekAppointments->get($day->format('Y-m-d')) ?? collect();
        @endphp
        <div class="week-column" data-date="{{ $day->format('Y-m-d') }}">
            <div class="week-day-header">
                <span>{{ $day->translatedFormat('D') }}</span>
                <strong>{{ $day->day }}</strong>
            </div>
            @forelse($dayApps as $app)
                <a href="{{ $buildUrl($day, null, null, $app['id']) }}" 
                   class="week-appointment tone-{{ $app['tone'] }} ajax-link {{ ($selectedAppointment['id'] ?? 0) == $app['id'] ? 'is-active' : '' }}"
                   style="text-decoration: none;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <span>{{ $app['time_label'] }}</span>
                        <i class="fas {{ $app['status']['icon'] }}" style="font-size: 0.7rem; opacity: 0.7;" title="{{ $app['status']['label'] }}"></i>
                    </div>
                    <strong>{{ $app['patient_name'] }}</strong>
                    <span>{{ $app['type_label'] }}</span>
                </a>
            @empty
                <div style="text-align: center; padding: 20px 0; opacity: 0.3;">
                    <i class="fas fa-calendar-minus"></i>
                </div>
            @endforelse
        </div>
    @endfor
</div>
@elseif($view === 'month')
<div class="month-view-grid">
    @foreach($calendarDays as $day)
        @php
            $dayApps = $monthAppointments->get($day->format('Y-m-d')) ?? collect();
            $isOtherMonth = !$day->isSameMonth($monthStart);
        @endphp
        <div class="month-day-cell {{ $isOtherMonth ? 'other-month' : '' }} {{ $day->isToday() ? 'is-today' : '' }}" data-date="{{ $day->format('Y-m-d') }}">
            <div class="month-day-number">{{ $day->day }}</div>
            @foreach($dayApps->take(3) as $app)
                <a href="{{ $buildUrl($day, null, null, $app['id']) }}" 
                   class="month-appointment tone-{{ $app['tone'] }} ajax-link {{ ($selectedAppointment['id'] ?? 0) == $app['id'] ? 'is-active' : '' }}" 
                   title="{{ $app['status']['label'] }}"
                   style="text-decoration: none; display: block;">
                    <i class="fas {{ $app['status']['icon'] }}" style="font-size: 0.6rem; margin-right: 2px;"></i>
                    {{ $app['time_label'] }} {{ $app['patient_name'] }}
                </a>
            @endforeach
            @if($dayApps->count() > 3)
                <div class="more-indicator">+{{ $dayApps->count() - 3 }} mais</div>
            @endif
        </div>
    @endforeach
</div>
@endif
