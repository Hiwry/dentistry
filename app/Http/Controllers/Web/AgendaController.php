<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Models\ConsultaTipo;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $tenantId = $user?->tenant_id;
        $now = now()->locale('pt_BR');
        
        $calendarStartHour = 8;
        $calendarEndHour = 19;
        $dayCapacitySlots = 9;
        $minuteHeight = 2.4;
        ConsultaTipo::ensureDefaultsForTenant($tenantId);

        $view = $request->query('view', 'day');
        if (!in_array($view, ['day', 'week', 'month'])) {
            $view = 'day';
        }

        try {
            $selectedDate = $request->date
                ? Carbon::parse($request->date)->startOfDay()->locale('pt_BR')
                : today()->locale('pt_BR');
        } catch (\Throwable $exception) {
            $selectedDate = today()->locale('pt_BR');
        }

        $previousDay = $selectedDate->copy()->subDay();
        $monthStart = $selectedDate->copy()->startOfMonth();
        $monthEnd = $selectedDate->copy()->endOfMonth();
        $selectedId = $request->get('selected_id');
        
        // Ranges for views
        $weekStart = $selectedDate->copy()->startOfWeek(Carbon::SUNDAY);
        $weekEnd = $selectedDate->copy()->endOfWeek(Carbon::SATURDAY);
        
        $rangeStart = match($view) {
            'week' => $weekStart,
            'month' => $monthStart,
            default => $selectedDate->copy()->startOfDay(),
        };

        $rangeEnd = match($view) {
            'week' => $weekEnd->copy()->endOfDay(),
            'month' => $monthEnd->copy()->endOfDay(),
            default => $selectedDate->copy()->endOfDay(),
        };

        $consultasBase = Consulta::query()
            ->where('tenant_id', $tenantId)
            ->with(['paciente.plano', 'profissional', 'tipoConsulta']);

        $rangeAppointments = (clone $consultasBase)
            ->whereBetween('data_hora', [$rangeStart, $rangeEnd])
            ->orderBy('data_hora')
            ->get()
            ->values()
            ->map(fn($c, $i) => $this->buildAgendaItem($c, $i, $calendarStartHour, $minuteHeight));

        $dayAppointments = $rangeAppointments->filter(fn($a) => $a['start_at']->isSameDay($selectedDate))->values();
        
        $weekAppointments = $view === 'week' 
            ? $rangeAppointments->groupBy(fn($a) => $a['start_at']->format('Y-m-d'))
            : collect();

        $monthGridAppointments = collect();
        if ($view === 'month') {
            $monthGridAppointments = $rangeAppointments->groupBy(fn($a) => $a['start_at']->format('Y-m-d'));
        }

        $upcomingAppointments = (clone $consultasBase)
            ->whereBetween('data_hora', [$now->copy()->startOfDay(), $now->copy()->addDays(7)->endOfDay()])
            ->orderBy('data_hora')
            ->get()
            ->values()
            ->map(fn($c, $i) => $this->buildAgendaItem($c, $i, $calendarStartHour, $minuteHeight))
            ->filter(fn($app) => in_array($app['status']['key'], ['pending', 'confirmed', 'live'], true))
            ->values();

        $previewMode = !$rangeAppointments->count() && !Consulta::where('tenant_id', $tenantId)->exists();
        
        $previousDayCount = Consulta::where('tenant_id', $tenantId)->whereDate('data_hora', $previousDay)->count();
        $pendingConfirmationsCount = Consulta::where('tenant_id', $tenantId)
            ->whereBetween('data_hora', [$now->copy(), $now->copy()->addDays(7)->endOfDay()])
            ->whereIn('status', ['agendada', 'agendado'])
            ->count();
            
        $missedMonthCount = Consulta::where('tenant_id', $tenantId)
            ->whereBetween('data_hora', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->whereIn('status', ['cancelada', 'cancelado', 'falta'])
            ->count();
            
        $previousMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
        $previousMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();
        $missedPreviousMonthCount = Consulta::where('tenant_id', $tenantId)
            ->whereBetween('data_hora', [$previousMonthStart, $previousMonthEnd])
            ->whereIn('status', ['cancelada', 'cancelado', 'falta'])
            ->count();
            
        $previousWeekAppointments = Consulta::where('tenant_id', $tenantId)
            ->whereBetween('data_hora', [$selectedDate->copy()->subWeek()->startOfDay(), $selectedDate->copy()->subDay()->endOfDay()])
            ->whereNotIn('status', ['cancelada', 'cancelado'])
            ->count();
        $previousOccupancy = min(100, (int) round(($previousWeekAppointments / max($dayCapacitySlots * 5, 1)) * 100));

        $consultationsTodayCount = $dayAppointments->count();
        $consultationsTrend = $this->calculateTrend($consultationsTodayCount, $previousDayCount, 'vs ontem');
        $occupancyRate = min(100, (int) round(($consultationsTodayCount / max($dayCapacitySlots, 1)) * 100));
        $occupancyTrend = $this->calculateTrend($occupancyRate, $previousOccupancy, 'vs semana anterior');
        $missedTrend = $this->calculateTrend($missedMonthCount, $missedPreviousMonthCount, 'vs mês anterior');

        $activeFilter = $request->query('filtro', 'todos');
        $filters = [
            'todos' => ['label' => 'Todos', 'match' => fn($a) => true],
            'confirmadas' => ['label' => 'Confirmadas', 'match' => fn($a) => in_array($a['status']['key'], ['confirmed', 'live', 'done'], true)],
            'pendentes' => ['label' => 'Pendentes', 'match' => fn($a) => $a['status']['key'] === 'pending'],
            'retornos' => ['label' => 'Retornos', 'match' => fn($a) => $a['kind'] === 'return'],
            'avaliacoes' => ['label' => 'Avaliações', 'match' => fn($a) => $a['type_key'] === 'avaliacao'],
            'implantes' => ['label' => 'Implantes', 'match' => fn($a) => $a['type_key'] === 'implante'],
            'ortodontia' => ['label' => 'Ortodontia', 'match' => fn($a) => in_array($a['type_key'], ['ortodontia', 'ajuste'], true)],
        ];

        if (!array_key_exists($activeFilter, $filters)) {
            $activeFilter = 'todos';
        }

        $filterCounts = collect($filters)->map(fn($f) => $rangeAppointments->filter($f['match'])->count());
        $visibleAppointmentsRaw = ($view === 'day' ? $dayAppointments : $rangeAppointments)
            ->filter($filters[$activeFilter]['match'])
            ->values();

        $visibleAppointments = $view === 'day' 
            ? $this->processOverlaps($visibleAppointmentsRaw)
            : $visibleAppointmentsRaw;

        $dentistModels = User::where('tenant_id', $tenantId)->where('role', 'dentista')->orderBy('name')->get();
        $dentistRoster = $dentistModels->map(function($d) use ($dayAppointments) {
            $count = $dayAppointments->where('dentist_name', $d->name)->count();
            return [
                'name' => $d->name,
                'count' => $count,
                'accent' => $this->resolveAccent($d->name),
                'label' => $count > 0 ? "$count consultas no dia" : "Sem consultas neste dia",
            ];
        });

        $dayHeadline = $selectedDate->isToday()
            ? 'Hoje, ' . ucfirst($selectedDate->translatedFormat('d \d\e F \d\e Y'))
            : ucfirst($selectedDate->translatedFormat('l, d \d\e F \d\e Y'));
        
        $currentMonthLabel = ucfirst($monthStart->translatedFormat('F Y'));

        $prevDate = match($view) {
            'week' => $selectedDate->copy()->subWeek(),
            'month' => $selectedDate->copy()->subMonth(),
            default => $selectedDate->copy()->subDay(),
        };
        $nextDate = match($view) {
            'week' => $selectedDate->copy()->addWeek(),
            'month' => $selectedDate->copy()->addMonth(),
            default => $selectedDate->copy()->addDay(),
        };

        $timelineHours = collect(range($calendarStartHour, $calendarEndHour - 1));
        $timelineHeight = round((($calendarEndHour - $calendarStartHour) * 60) * $minuteHeight, 1);
        $showCurrentMarker = $selectedDate->isToday() && $now->between(
            $selectedDate->copy()->setTime($calendarStartHour, 0),
            $selectedDate->copy()->setTime($calendarEndHour, 0)
        );
        $currentMarkerTop = $showCurrentMarker
            ? round((((($now->hour * 60) + $now->minute) - ($calendarStartHour * 60)) * $minuteHeight), 1)
            : 0;

        $calendarGridStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
        $calendarGridEnd = $monthEnd->copy()->endOfWeek(Carbon::SATURDAY);
        $calendarDays = collect();

        for ($cursor = $calendarGridStart->copy(); $cursor->lte($calendarGridEnd); $cursor->addDay()) {
            $calendarDays->push($cursor->copy());
        }

        $calendarEventCounts = Consulta::where('tenant_id', $tenantId)
            ->whereBetween('data_hora', [$monthStart->copy()->startOfDay(), $monthEnd->copy()->endOfDay()])
            ->selectRaw('DATE(data_hora) as date, count(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        // Month grid appointments (only needed if in month view)
        $monthGridAppointments = collect();
        if ($view === 'month') {
            $monthGridAppointments = $rangeAppointments->groupBy(fn($a) => $a['start_at']->format('Y-m-d'));
        }

        $viewData = [
            'view' => $view,
            'selectedDate' => $selectedDate,
            'dayHeadline' => $dayHeadline,
            'currentMonthLabel' => $currentMonthLabel,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'timelineHours' => $timelineHours,
            'timelineHeight' => $timelineHeight,
            'showCurrentMarker' => $showCurrentMarker,
            'currentMarkerTop' => $currentMarkerTop,
            'calendarDays' => $calendarDays,
            'calendarEventCounts' => $calendarEventCounts,
            'dayAppointments' => $dayAppointments,
            'weekAppointments' => $weekAppointments,
            'monthAppointments' => $monthGridAppointments,
            'visibleAppointments' => $visibleAppointments,
            'upcomingAppointments' => $upcomingAppointments,
            'consultationsTodayCount' => $consultationsTodayCount,
            'consultationsTrend' => $consultationsTrend,
            'occupancyRate' => $occupancyRate,
            'occupancyTrend' => $occupancyTrend,
            'missedMonthCount' => $missedMonthCount,
            'missedTrend' => $missedTrend,
            'pendingConfirmationsCount' => $pendingConfirmationsCount,
            'activeFilter' => $activeFilter,
            'filters' => $filters,
            'filterCounts' => $filterCounts,
            'dentistRoster' => $dentistRoster,
            'previewMode' => $previewMode,
            'calendarStartHour' => $calendarStartHour,
            'calendarEndHour' => $calendarEndHour,
            'minuteHeight' => $minuteHeight,
            'now' => $now,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'monthStart' => $monthStart,
            'monthEnd' => $monthEnd,
            'profissionais' => User::where('tenant_id', $tenantId)->whereIn('role', ['dentista', 'admin'])->orderBy('name')->get(),
            'appointmentTypes' => ConsultaTipo::where('tenant_id', $tenantId)
                ->where('ativo', true)
                ->orderBy('categoria')
                ->orderBy('nome')
                ->get(),
            'appointmentTypeCategories' => ConsultaTipo::CATEGORIAS,
            'selectedAppointment' => $selectedId 
                ? $rangeAppointments->firstWhere('id', (int) $selectedId) 
                : ($visibleAppointments->firstWhere('status.key', 'live')
                    ?? $visibleAppointments->firstWhere('status.key', 'pending')
                    ?? $visibleAppointments->firstWhere('status.key', 'confirmed')
                    ?? $visibleAppointments->first()
                    ?? $dayAppointments->first()),
        ];

        return view('agenda.index', $viewData);
    }

    public function store(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;

        $validated = $request->validate([
            'paciente_id' => 'required|exists:pacientes,id',
            'profissional_id' => 'required|exists:users,id',
            'tipo_consulta_id' => [
                'required',
                Rule::exists('consulta_tipos', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('ativo', true)),
            ],
            'data_hora' => 'required|date',
            'duracao_minutos' => 'required|integer|min:15',
            'convenio' => 'nullable|string|max:100',
            'observacoes' => 'nullable|string',
            'status' => 'required|in:agendada,agendado,confirmada,confirmado,realizada,realizado,cancelada,cancelado,falta,remarcada',
        ]);

        $validated['tenant_id'] = $tenantId;

        Consulta::create($validated);

        return redirect()->back()->with('success', 'Agendamento realizado com sucesso!');
    }

    public function update(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $validated = $request->validate([
            'status' => 'sometimes|in:agendada,agendado,confirmada,confirmado,realizada,realizado,cancelada,cancelado,falta,remarcada',
            'data_hora' => 'sometimes|date',
            'duracao_minutos' => 'sometimes|integer|min:15',
            'tipo_consulta_id' => [
                'sometimes',
                Rule::exists('consulta_tipos', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('ativo', true)),
            ],
            'convenio' => 'nullable|string|max:100',
            'observacoes' => 'nullable|string',
        ]);

        $consulta->update($validated);

        return redirect()->back()->with('success', 'Agendamento atualizado com sucesso!');
    }

    public function destroy(Consulta $consulta)
    {
        abort_unless($consulta->tenant_id === Auth::user()->tenant_id, 404);

        $consulta->delete();

        return redirect()->back()->with('success', 'Agendamento removido com sucesso!');
    }

    // Helper methods derived from the original view logic
    private function buildAgendaItem($consulta, $index, $calendarStartHour, $minuteHeight)
    {
        $startAt = $consulta->data_hora->copy();
        $duration = max((int) $consulta->duracao_minutos, 30);
        $endAt = $startAt->copy()->addMinutes($duration);
        $type = $this->resolveType(
            $consulta->tipoConsulta?->nome ?? $consulta->observacoes,
            $consulta->tipoConsulta?->categoria,
            $consulta->tipoConsulta?->chave
        );
        $status = $this->resolveStatus($consulta->status, $startAt, $endAt);
        $minutesFromStart = max(0, (($startAt->hour * 60) + $startAt->minute) - ($calendarStartHour * 60));

        return [
            'id' => $consulta->id,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'duration' => $duration,
            'time_label' => $startAt->format('H:i'),
            'patient_id' => $consulta->paciente_id,
            'patient_name' => $consulta->paciente?->nome ?? 'Paciente sem nome',
            'patient_initials' => $this->getInitials($consulta->paciente?->nome),
            'patient_phone' => $consulta->paciente?->celular,
            'patient_phone_raw' => preg_replace('/[^0-9]/', '', $consulta->paciente?->celular),
            'dentist_name' => $consulta->profissional?->name ?? 'Equipe Dentistry',
            'dentist_initials' => $this->getInitials($consulta->profissional?->name),
            'dentist_accent' => $this->resolveAccent($consulta->profissional?->name),
            'type_id' => $consulta->tipo_consulta_id,
            'type_key' => $type['key'],
            'type_label' => $type['label'],
            'type_icon' => $type['icon'],
            'tone' => $type['tone'],
            'status' => $status,
            'notes' => $consulta->observacoes ?: 'Sem observações.',
            'insurance' => $consulta->paciente?->modalidade_atendimento === 'plano' && $consulta->paciente?->plano
                ? 'Plano ' . $consulta->paciente->plano->nome
                : ($consulta->convenio ?: 'Particular / avulso'),
            'kind' => $this->inferKind($type['key']),
            'is_walkin' => Str::contains(Str::lower($consulta->observacoes), 'encaixe'),
            'top' => round($minutesFromStart * $minuteHeight, 1),
            'reminder' => $this->resolveReminder($status['key'], $startAt),
        ];
    }

    private function resolveType($label, ?string $category = null, ?string $keyHint = null)
    {
        $typeLibrary = [
            'avaliacao' => ['label' => 'Avaliação', 'icon' => 'fa-stethoscope', 'tone' => 'teal'],
            'limpeza' => ['label' => 'Limpeza', 'icon' => 'fa-tooth', 'tone' => 'blue'],
            'clareamento' => ['label' => 'Clareamento', 'icon' => 'fa-sun', 'tone' => 'sky'],
            'retorno' => ['label' => 'Retorno', 'icon' => 'fa-rotate-left', 'tone' => 'indigo'],
            'ortodontia' => ['label' => 'Ortodontia', 'icon' => 'fa-wave-square', 'tone' => 'violet'],
            'implante' => ['label' => 'Implante', 'icon' => 'fa-screwdriver-wrench', 'tone' => 'mint'],
            'ajuste' => ['label' => 'Ajuste aparelho', 'icon' => 'fa-sliders', 'tone' => 'purple'],
            'canal' => ['label' => 'Tratamento de canal', 'icon' => 'fa-notes-medical', 'tone' => 'orange'],
            'exame' => ['label' => 'Exame', 'icon' => 'fa-vial-circle-check', 'tone' => 'blue'],
            'procedimento' => ['label' => 'Procedimento', 'icon' => 'fa-tooth', 'tone' => 'mint'],
            'consulta' => ['label' => 'Consulta clínica', 'icon' => 'fa-clipboard-list', 'tone' => 'teal'],
        ];

        $keywords = [
            'avaliacao' => ['avaliacao', 'avaliação', 'inicial'],
            'limpeza' => ['limpeza', 'profilaxia'],
            'clareamento' => ['clareamento'],
            'retorno' => ['retorno', 'revisao', 'revisão'],
            'ortodontia' => ['ortodontia', 'aparelho'],
            'implante' => ['implante'],
            'ajuste' => ['ajuste'],
            'canal' => ['canal', 'endodontia'],
            'exame' => ['exame', 'raio', 'radiografia', 'panoramico', 'panorâmico', 'periapical', 'escaneamento'],
        ];

        $rawLabel = trim((string) $label);
        $searchText = Str::lower(trim(($keyHint ?: '') . ' ' . $rawLabel));

        foreach ($keywords as $key => $keys) {
            foreach ($keys as $k) {
                if (Str::contains($searchText, $k)) {
                    return [
                        'key' => $key,
                        'label' => $rawLabel ?: $typeLibrary[$key]['label'],
                    ] + $typeLibrary[$key];
                }
            }
        }

        if ($category === 'exame') {
            return ['key' => 'exame', 'label' => $rawLabel ?: 'Exame'] + $typeLibrary['exame'];
        }

        if ($category === 'procedimento') {
            return ['key' => 'procedimento', 'label' => $rawLabel ?: 'Procedimento'] + $typeLibrary['procedimento'];
        }

        return ['key' => 'consulta', 'label' => $rawLabel ?: $typeLibrary['consulta']['label']] + $typeLibrary['consulta'];
    }

    private function resolveStatus($status, $startAt, $endAt)
    {
        $now = now();
        $status = strtolower($status);

        if (in_array($status, ['cancelada', 'cancelado', 'falta'], true)) return ['key' => 'cancelled', 'label' => $status === 'falta' ? 'Falta' : 'Cancelada', 'icon' => 'fa-xmark'];
        if (in_array($status, ['realizada', 'realizado'], true)) return ['key' => 'done', 'label' => 'Finalizada', 'icon' => 'fa-check'];
        if (in_array($status, ['confirmada', 'confirmado'], true)) return ['key' => 'confirmed', 'label' => 'Confirmada', 'icon' => 'fa-check'];
        if ($status === 'remarcada') return ['key' => 'rescheduled', 'label' => 'Remarcada', 'icon' => 'fa-clock-rotate-left'];
        
        if ($startAt->lte($now) && $endAt->gte($now)) {
            return ['key' => 'live', 'label' => 'Em andamento', 'icon' => 'fa-wave-square'];
        }

        return ['key' => 'pending', 'label' => 'Pendente', 'icon' => 'fa-clock'];
    }

    private function inferKind($typeKey)
    {
        return match ($typeKey) {
            'retorno' => 'return',
            'avaliacao' => 'first',
            default => 'procedure',
        };
    }

    private function getInitials($name)
    {
        return collect(explode(' ', $name))
            ->filter()
            ->take(2)
            ->map(fn($part) => strtoupper(substr($part, 0, 1)))
            ->implode('');
    }

    private function resolveAccent($seed)
    {
        $palette = ['teal', 'blue', 'violet', 'orange'];
        $hash = md5($seed ?: 'Dentistry');
        $index = hexdec(substr($hash, 0, 2)) % count($palette);
        return $palette[$index];
    }

    private function calculateTrend($current, $previous, $suffix = '')
    {
        if ($previous <= 0) {
            return $current > 0 
                ? ['class' => 'positive', 'icon' => 'fa-arrow-up', 'label' => "+100% $suffix"]
                : ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
        }

        $change = (($current - $previous) / $previous) * 100;
        if (abs($change) < 0.5) return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];

        return [
            'class' => $change > 0 ? 'positive' : 'negative',
            'icon' => $change > 0 ? 'fa-arrow-up' : 'fa-arrow-down',
            'label' => ($change > 0 ? '+' : '-') . abs((int) round($change)) . "% $suffix",
        ];
    }

    private function resolveReminder($statusKey, $startAt)
    {
        if ($statusKey !== 'pending') {
            return [
                'icon' => 'fas fa-check', 
                'description' => 'Confirmado',
                'label' => 'Manual'
            ];
        }

        $isTomorrow = $startAt->isTomorrow();
        return [
            'icon' => $isTomorrow ? 'fab fa-whatsapp' : 'fas fa-phone-volume',
            'description' => $isTomorrow ? 'Enviar WhatsApp' : 'Ligar para confirmar',
            'label' => $isTomorrow ? 'WhatsApp' : 'Telefone',
        ];
    }

    private function processOverlaps($appointments)
    {
        if ($appointments->isEmpty()) return $appointments;

        $sorted = $appointments->sortBy('start_at')->values();
        $clusters = [];
        
        foreach ($sorted as $app) {
            $placed = false;
            foreach ($clusters as &$cluster) {
                $clusterEnd = collect($cluster)->max(fn($item) => $item['end_at']);
                if ($app['start_at']->lt($clusterEnd)) {
                    $cluster[] = $app;
                    $placed = true;
                    break;
                }
            }
            if (!$placed) {
                $clusters[] = [$app];
            }
        }

        $results = collect();
        foreach ($clusters as $cluster) {
            $columns = [];
            foreach ($cluster as $item) {
                $colIndex = 0;
                $placed = false;
                while (!$placed) {
                    $canPlace = true;
                    if (isset($columns[$colIndex])) {
                        foreach ($columns[$colIndex] as $colItem) {
                            if ($item['start_at']->lt($colItem['end_at']) && $item['end_at']->gt($colItem['start_at'])) {
                                $canPlace = false;
                                break;
                            }
                        }
                    }
                    
                    if ($canPlace) {
                        $columns[$colIndex][] = $item;
                        $placed = true;
                    } else {
                        $colIndex++;
                    }
                }
            }

            $totalCols = count($columns);
            foreach ($columns as $idx => $colItems) {
                foreach ($colItems as $item) {
                    $item['col_index'] = $idx;
                    $item['total_cols'] = $totalCols;
                    $results->push($item);
                }
            }
        }

        return $results->sortBy('start_at')->values();
    }
}
