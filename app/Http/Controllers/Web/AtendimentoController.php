<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AtendimentoRegistro;
use App\Models\Consulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AtendimentoController extends Controller
{
    private const TEETH = [
        18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28,
        48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38,
    ];

    public function index(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $selectedConsulta = $this->resolveSelectedConsulta($request, $tenantId);

        $appointmentQueue = $this->buildAppointmentQueue($tenantId, $selectedConsulta);
        $registro = $selectedConsulta?->atendimentoRegistro;
        $patient = $selectedConsulta?->paciente;

        $viewData = [
            'selectedConsulta' => $selectedConsulta,
            'registro' => $registro,
            'appointmentQueue' => $appointmentQueue,
            'patient' => $selectedConsulta ? $this->buildPatientCard($selectedConsulta) : null,
            'summaryCards' => $this->buildSummaryCards($selectedConsulta, $registro),
            'historyItems' => $selectedConsulta ? $this->buildHistoryItems($selectedConsulta) : collect(),
            'alerts' => $selectedConsulta ? $this->buildAlerts($selectedConsulta) : collect(),
            'timelineItems' => $selectedConsulta ? $this->buildTimelineItems($selectedConsulta, $registro) : collect(),
            'nextSteps' => $selectedConsulta ? $this->buildNextSteps($selectedConsulta, $registro) : collect(),
            'financialSummary' => $patient ? $this->buildFinancialSummary($patient) : null,
            'assessmentOptions' => $this->assessmentOptions(),
            'planItems' => $this->normalizePlan($registro?->plano_dia),
            'odontogramMap' => $this->normalizeOdontogram($registro?->odontograma),
            'readOnly' => $registro?->status === 'finalizado',
        ];

        return view('atendimento.index', $viewData);
    }

    public function save(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $validated = $request->validate([
            'queixa_principal' => 'nullable|string|max:5000',
            'dor' => 'nullable|in:nao_informada,leve,moderada,intensa',
            'urgencia' => 'nullable|in:baixa,media,alta',
            'risco' => 'nullable|in:baixo,moderado,alto',
            'plano_text' => 'nullable|array',
            'plano_text.*' => 'nullable|string|max:255',
            'plano_done' => 'nullable|array',
            'odontograma_json' => 'nullable|string',
            'notas_clinicas' => 'nullable|string|max:10000',
            'submit_action' => 'required|in:draft,finish',
        ]);

        $registro = $consulta->atendimentoRegistro;
        $isFinish = $validated['submit_action'] === 'finish';

        $payload = [
            'tenant_id' => $tenantId,
            'consulta_id' => $consulta->id,
            'paciente_id' => $consulta->paciente_id,
            'profissional_id' => $consulta->profissional_id,
            'queixa_principal' => $validated['queixa_principal'] ?? null,
            'dor' => $validated['dor'] ?? null,
            'urgencia' => $validated['urgencia'] ?? null,
            'risco' => $validated['risco'] ?? null,
            'plano_dia' => $this->parsePlan($request),
            'odontograma' => $this->parseOdontogram($request->input('odontograma_json')),
            'notas_clinicas' => $validated['notas_clinicas'] ?? null,
            'status' => $isFinish ? 'finalizado' : ($registro?->status === 'finalizado' ? 'finalizado' : 'rascunho'),
            'finalizado_em' => $isFinish ? now() : $registro?->finalizado_em,
        ];

        AtendimentoRegistro::updateOrCreate(
            ['consulta_id' => $consulta->id],
            $payload
        );

        if ($isFinish && $consulta->status !== 'realizada') {
            $consulta->update(['status' => 'realizada']);
        }

        $message = $isFinish
            ? 'Atendimento finalizado com sucesso.'
            : 'Rascunho do atendimento salvo.';

        return redirect()
            ->route('atendimento.index', ['consulta_id' => $consulta->id])
            ->with('success', $message);
    }

    private function resolveSelectedConsulta(Request $request, int $tenantId): ?Consulta
    {
        $query = Consulta::query()
            ->where('tenant_id', $tenantId)
            ->with(['paciente.transacoes', 'profissional', 'tipoConsulta', 'atendimentoRegistro']);

        $requestedId = $request->query('consulta_id') ?: $request->query('consulta');

        if ($requestedId) {
            return (clone $query)->findOrFail($requestedId);
        }

        $todayConsultas = (clone $query)
            ->whereDate('data_hora', today())
            ->whereNotIn('status', ['cancelada'])
            ->orderBy('data_hora')
            ->get();

        $live = $todayConsultas->first(fn (Consulta $consulta) => $this->consultaState($consulta, $consulta->atendimentoRegistro)['key'] === 'live');

        if ($live) {
            return $live;
        }

        $upcomingToday = $todayConsultas->first(fn (Consulta $consulta) => $consulta->status !== 'realizada' && $consulta->data_hora->gte(now()->copy()->subMinutes(30)));

        if ($upcomingToday) {
            return $upcomingToday;
        }

        return (clone $query)
            ->whereNotIn('status', ['cancelada'])
            ->where('data_hora', '>=', now()->copy()->startOfDay())
            ->orderBy('data_hora')
            ->first();
    }

    private function buildAppointmentQueue(int $tenantId, ?Consulta $selectedConsulta)
    {
        $query = Consulta::query()
            ->where('tenant_id', $tenantId)
            ->whereNotIn('status', ['cancelada'])
            ->with(['paciente', 'profissional', 'tipoConsulta', 'atendimentoRegistro'])
            ->orderBy('data_hora');

        $queue = (clone $query)
            ->whereDate('data_hora', today())
            ->limit(12)
            ->get();

        if ($queue->isEmpty()) {
            $queue = (clone $query)
                ->where('data_hora', '>=', now()->copy()->startOfDay())
                ->limit(12)
                ->get();
        }

        if ($selectedConsulta && !$queue->contains('id', $selectedConsulta->id)) {
            $queue->prepend($selectedConsulta);
        }

        return $queue->map(function (Consulta $consulta) use ($selectedConsulta) {
            return [
                'id' => $consulta->id,
                'patient' => $consulta->paciente?->nome ?? 'Paciente sem nome',
                'time' => $consulta->data_hora->format('d/m H:i'),
                'type' => $consulta->tipoConsulta?->nome ?? 'Consulta',
                'state' => $this->consultaState($consulta, $consulta->atendimentoRegistro),
                'active' => $selectedConsulta?->id === $consulta->id,
                'url' => route('atendimento.index', ['consulta_id' => $consulta->id]),
            ];
        });
    }

    private function buildPatientCard(Consulta $consulta): array
    {
        $patient = $consulta->paciente;
        $state = $this->consultaState($consulta, $consulta->atendimentoRegistro);
        $phoneRaw = preg_replace('/\D/', '', (string) $patient?->celular);

        return [
            'name' => $patient?->nome ?? 'Paciente sem nome',
            'initials' => $this->initials($patient?->nome),
            'age' => $patient?->data_nascimento ? $patient->data_nascimento->age . ' anos' : 'Idade não informada',
            'cpf' => $patient?->cpf ? 'CPF ' . $patient->cpf : 'CPF não informado',
            'phone' => $patient?->celular ?: 'Telefone não informado',
            'phone_raw' => $phoneRaw,
            'email' => $patient?->email ?: 'E-mail não informado',
            'insurance' => $consulta->convenio ?: 'Particular',
            'status' => $state['label'],
            'status_key' => $state['key'],
            'appointment' => $consulta->data_hora->translatedFormat('d/m/Y \à\s H:i'),
            'record_url' => route('pacientes.index', ['search' => $patient?->nome]),
            'whatsapp_url' => $phoneRaw
                ? 'https://wa.me/55' . $phoneRaw . '?text=' . urlencode('Olá ' . ($patient?->nome ?? '') . ', seguem as orientações do seu atendimento.')
                : null,
        ];
    }

    private function buildSummaryCards(?Consulta $consulta, ?AtendimentoRegistro $registro): array
    {
        if (!$consulta) {
            return [
                ['tone' => 'teal', 'icon' => 'fa-user-doctor', 'label' => 'Paciente em atendimento', 'value' => 'Nenhum selecionado', 'meta' => 'Selecione uma consulta'],
                ['tone' => 'blue', 'icon' => 'fa-clock', 'label' => 'Tempo de consulta', 'value' => '--', 'meta' => 'Sem consulta ativa'],
                ['tone' => 'cyan', 'icon' => 'fa-tooth', 'label' => 'Tipo de atendimento', 'value' => '--', 'meta' => 'Sem agendamento'],
                ['tone' => 'orange', 'icon' => 'fa-clipboard-check', 'label' => 'Registros clínicos', 'value' => '0', 'meta' => 'Nenhum paciente aberto'],
            ];
        }

        $state = $this->consultaState($consulta, $registro);
        $startAt = $consulta->data_hora;
        $endAt = $startAt->copy()->addMinutes((int) $consulta->duracao_minutos);
        $elapsed = now()->between($startAt, $endAt)
            ? max(1, (int) $startAt->diffInMinutes(now()))
            : (int) $consulta->duracao_minutos;

        $recordsCount = AtendimentoRegistro::where('tenant_id', $consulta->tenant_id)
            ->where('paciente_id', $consulta->paciente_id)
            ->count();

        return [
            [
                'tone' => 'teal',
                'icon' => 'fa-user-doctor',
                'label' => 'Paciente em atendimento',
                'value' => $consulta->paciente?->nome ?? 'Paciente sem nome',
                'meta' => $consulta->data_hora->format('H:i') . ' - ' . ($consulta->profissional?->name ?? 'Sem profissional'),
            ],
            [
                'tone' => 'blue',
                'icon' => 'fa-clock',
                'label' => 'Tempo de consulta',
                'value' => $state['key'] === 'finished' ? 'Finalizada' : $elapsed . ' min',
                'meta' => $state['label'],
                'status' => $state['key'] === 'live' ? 'live' : null,
            ],
            [
                'tone' => 'cyan',
                'icon' => 'fa-tooth',
                'label' => 'Tipo de atendimento',
                'value' => $consulta->tipoConsulta?->nome ?? 'Consulta',
                'meta' => ($consulta->convenio ?: 'Particular') . ' - ' . (int) $consulta->duracao_minutos . ' min',
            ],
            [
                'tone' => 'orange',
                'icon' => 'fa-clipboard-check',
                'label' => 'Registros clínicos',
                'value' => (string) $recordsCount,
                'meta' => $registro ? 'Registro atualizado em ' . $registro->updated_at->format('d/m H:i') : 'Sem registro salvo',
                'status' => $registro ? 'alert' : null,
            ],
        ];
    }

    private function buildHistoryItems(Consulta $consulta)
    {
        return Consulta::query()
            ->where('tenant_id', $consulta->tenant_id)
            ->where('paciente_id', $consulta->paciente_id)
            ->where('id', '!=', $consulta->id)
            ->with(['tipoConsulta', 'atendimentoRegistro'])
            ->latest('data_hora')
            ->limit(5)
            ->get()
            ->map(fn (Consulta $item) => [
                'date' => $item->data_hora->format('d/m/Y'),
                'label' => $item->tipoConsulta?->nome ?? 'Consulta',
                'status' => $this->consultaState($item, $item->atendimentoRegistro)['label'],
                'procedures' => collect($item->atendimentoRegistro?->plano_dia ?? [])
                    ->filter(fn($p) => $p['done'] ?? false)
                    ->pluck('label')
                    ->all(),
            ]);
    }

    private function buildAlerts(Consulta $consulta)
    {
        $patient = $consulta->paciente;
        $alerts = collect();

        if ($patient?->observacoes) {
            $alerts->push([
                'tone' => 'info',
                'icon' => 'fa-file-medical',
                'label' => $patient->observacoes,
            ]);
        }

        if (!$patient?->cpf || !$patient?->email) {
            $alerts->push([
                'tone' => 'warning',
                'icon' => 'fa-triangle-exclamation',
                'label' => 'Cadastro incompleto do paciente',
            ]);
        }

        if ($consulta->status === 'remarcada') {
            $alerts->push([
                'tone' => 'warning',
                'icon' => 'fa-clock-rotate-left',
                'label' => 'Consulta remarcada',
            ]);
        }

        return $alerts;
    }

    private function buildTimelineItems(Consulta $consulta, ?AtendimentoRegistro $registro)
    {
        $items = collect([
            [
                'time' => $consulta->created_at?->format('H:i') ?? $consulta->data_hora->format('H:i'),
                'icon' => 'fa-calendar-check',
                'label' => 'Agendamento criado',
                'state' => 'done',
            ],
        ]);

        if (in_array($consulta->status, ['confirmada', 'realizada'], true)) {
            $items->push([
                'time' => $consulta->updated_at?->format('H:i') ?? $consulta->data_hora->format('H:i'),
                'icon' => 'fa-circle-check',
                'label' => 'Consulta confirmada',
                'state' => 'done',
            ]);
        }

        if ($registro) {
            $items->push([
                'time' => $registro->updated_at->format('H:i'),
                'icon' => 'fa-file-medical',
                'label' => $registro->status === 'finalizado' ? 'Registro clínico finalizado' : 'Rascunho clínico salvo',
                'state' => $registro->status === 'finalizado' ? 'done' : 'current',
            ]);
        } else {
            $items->push([
                'time' => $consulta->data_hora->format('H:i'),
                'icon' => 'fa-pen-to-square',
                'label' => 'Registro clínico pronto para preenchimento',
                'state' => 'current',
            ]);
        }

        if ($registro?->finalizado_em) {
            $items->push([
                'time' => $registro->finalizado_em->format('H:i'),
                'icon' => 'fa-check',
                'label' => 'Atendimento encerrado',
                'state' => 'done',
            ]);
        }

        return $items;
    }

    private function buildNextSteps(Consulta $consulta, ?AtendimentoRegistro $registro)
    {
        if ($registro?->status === 'finalizado') {
            return collect([
                ['icon' => 'fa-calendar-plus', 'label' => 'Agendar retorno', 'url' => route('agenda.index', ['date' => now()->addDays(15)->toDateString()])],
                ['icon' => 'fa-folder-open', 'label' => 'Ver prontuário do paciente', 'url' => route('pacientes.index', ['search' => $consulta->paciente?->nome])],
            ]);
        }

        return collect([
            ['icon' => 'fa-pen-to-square', 'label' => 'Salvar evolução clínica', 'target' => 'careRecordForm'],
            ['icon' => 'fa-tooth', 'label' => 'Revisar odontograma', 'anchor' => '#odontograma'],
            ['icon' => 'fa-check', 'label' => 'Finalizar atendimento', 'target' => 'careRecordForm', 'finish' => true],
        ]);
    }

    private function buildFinancialSummary($patient): array
    {
        $paid = (float) $patient->transacoes()
            ->where('tipo', 'entrada')
            ->where('status', 'pago')
            ->sum('valor');

        $pending = (float) $patient->transacoes()
            ->where('tipo', 'entrada')
            ->where('status', 'pendente')
            ->sum('valor');

        $transactionCount = $patient->transacoes()
            ->where('tipo', 'entrada')
            ->count();

        $total = $paid + $pending;
        $coverage = $total > 0 ? (int) round(($paid / $total) * 100) : 0;

        return [
            'paid' => $this->money($paid),
            'pending' => $this->money($pending),
            'transactions' => $transactionCount,
            'coverage' => $coverage,
        ];
    }

    private function consultaState(Consulta $consulta, ?AtendimentoRegistro $registro = null): array
    {
        if ($registro?->status === 'finalizado' || $consulta->status === 'realizada') {
            return ['key' => 'finished', 'label' => 'Finalizado'];
        }

        if ($consulta->status === 'cancelada') {
            return ['key' => 'cancelled', 'label' => 'Cancelada'];
        }

        if ($consulta->status === 'remarcada') {
            return ['key' => 'rescheduled', 'label' => 'Remarcada'];
        }

        $startAt = $consulta->data_hora;
        $endAt = $startAt->copy()->addMinutes((int) $consulta->duracao_minutos);

        if ($startAt->lte(now()) && $endAt->gte(now())) {
            return ['key' => 'live', 'label' => 'Em atendimento'];
        }

        if ($consulta->status === 'confirmada') {
            return ['key' => 'confirmed', 'label' => 'Confirmada'];
        }

        return ['key' => 'scheduled', 'label' => 'Agendada'];
    }

    private function assessmentOptions(): array
    {
        return [
            'dor' => [
                'label' => 'Dor',
                'options' => [
                    'nao_informada' => 'Não informada',
                    'leve' => 'Leve',
                    'moderada' => 'Moderada',
                    'intensa' => 'Intensa',
                ],
            ],
            'urgencia' => [
                'label' => 'Urgência',
                'options' => [
                    'baixa' => 'Baixa',
                    'media' => 'Média',
                    'alta' => 'Alta',
                ],
            ],
            'risco' => [
                'label' => 'Risco',
                'options' => [
                    'baixo' => 'Baixo',
                    'moderado' => 'Moderado',
                    'alto' => 'Alto',
                ],
            ],
        ];
    }

    private function parsePlan(Request $request): ?array
    {
        $texts = $request->input('plano_text', []);
        $done = $request->input('plano_done', []);
        $items = [];

        foreach ($texts as $index => $text) {
            $text = trim((string) $text);

            if ($text === '') {
                continue;
            }

            $items[] = [
                'label' => $text,
                'done' => array_key_exists($index, $done),
            ];
        }

        return $items ?: null;
    }

    private function normalizePlan(?array $items): array
    {
        $normalized = collect($items ?? [])
            ->filter(fn ($item) => is_array($item) && !empty($item['label']))
            ->map(fn ($item) => [
                'label' => (string) $item['label'],
                'done' => (bool) ($item['done'] ?? false),
            ])
            ->values()
            ->all();

        return $normalized ?: [
            ['label' => '', 'done' => false],
        ];
    }

    private function parseOdontogram(?string $payload): ?array
    {
        if (!$payload) {
            return null;
        }

        $decoded = json_decode($payload, true);

        if (!is_array($decoded)) {
            throw ValidationException::withMessages([
                'odontograma_json' => 'Odontograma inválido.',
            ]);
        }

        $allowedTones = ['observation', 'treatment', 'follow-up'];
        $items = [];

        foreach ($decoded as $tooth => $data) {
            $tooth = (int) $tooth;
            $tone = is_array($data) ? ($data['tone'] ?? null) : $data;

            if (!in_array($tooth, self::TEETH, true) || !in_array($tone, $allowedTones, true)) {
                continue;
            }

            $items[(string) $tooth] = ['tone' => $tone];
        }

        return $items ?: null;
    }

    private function normalizeOdontogram(?array $items): array
    {
        $normalized = [];

        foreach ($items ?? [] as $tooth => $data) {
            $tone = is_array($data) ? ($data['tone'] ?? null) : $data;

            if (in_array((int) $tooth, self::TEETH, true) && in_array($tone, ['observation', 'treatment', 'follow-up'], true)) {
                $normalized[(string) $tooth] = ['tone' => $tone];
            }
        }

        return $normalized;
    }

    private function initials(?string $name): string
    {
        $initials = collect(explode(' ', (string) $name))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials ?: 'PA';
    }

    private function money(float $value): string
    {
        return 'R$ ' . number_format($value, 2, ',', '.');
    }
}
