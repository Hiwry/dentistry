<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AnexoClinico;
use App\Models\AtendimentoRegistro;
use App\Models\Consulta;
use App\Models\DocumentoClinico;
use App\Models\PlanoTratamentoItem;
use App\Models\ProcedimentoRealizado;
use App\Models\EstoqueProduto;
use App\Models\EstoqueMovimentacao;
use App\Models\Periodontograma;
use App\Models\TemplateClinico;
use App\Models\AuditLog;
use App\Models\OdontogramaSnapshot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AtendimentoController extends Controller
{
    private const TEETH = [
        'permanent' => [
            'upper' => [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28],
            'lower' => [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38],
        ],
        'deciduous' => [
            'upper' => [55, 54, 53, 52, 51, 61, 62, 63, 64, 65],
            'lower' => [85, 84, 83, 82, 81, 71, 72, 73, 74, 75],
        ],
    ];

    private function getAllTeeth(): array
    {
        return array_merge(
            self::TEETH['permanent']['upper'],
            self::TEETH['permanent']['lower'],
            self::TEETH['deciduous']['upper'],
            self::TEETH['deciduous']['lower']
        );
    }

    public function index(Request $request)
    {
        $data = $this->prepareViewData($request);
        return view('atendimento.index', $data);
    }

    public function print(Request $request, Consulta $consulta)
    {
        // Forçar a consulta específica no request para que resolveSelectedConsulta pegue ela
        $request->merge(['consulta_id' => $consulta->id]);
        $data = $this->prepareViewData($request);
        
        // Audit event: Impressão
        AuditLog::registrar('impressao', 'atendimento', $consulta->id, [
            'paciente_id' => $consulta->paciente_id,
            'detalhes' => 'Prontuário/Atendimento impresso pelo profissional.'
        ]);

        return view('atendimento.print', $data);
    }

    private function prepareViewData(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $selectedConsulta = $this->resolveSelectedConsulta($request, $tenantId);
        $registro = $selectedConsulta?->atendimentoRegistro;
        $patient = $selectedConsulta?->paciente;

        $viewData = [
            'selectedConsulta' => $selectedConsulta,
            'registro' => $registro,
            'appointmentQueue' => $this->buildAppointmentQueue($tenantId, $selectedConsulta),
            'patient' => $selectedConsulta ? $this->buildPatientCard($selectedConsulta) : null,
            'summaryCards' => $this->buildSummaryCards($selectedConsulta, $registro),
            'historyItems' => $selectedConsulta ? $this->buildHistoryItems($selectedConsulta) : collect(),
            'alerts' => $selectedConsulta ? $this->buildAlerts($selectedConsulta) : collect(),
            'hasCriticalAlert' => false,
            'timelineItems' => $selectedConsulta ? $this->buildTimelineItems($selectedConsulta, $registro) : collect(),
            'nextSteps' => $selectedConsulta ? $this->buildNextSteps($selectedConsulta, $registro) : collect(),
            'financialSummary' => $patient ? $this->buildFinancialSummary($patient, $selectedConsulta) : null,
            'assessmentOptions' => $this->assessmentOptions(),
            'planItems' => $this->normalizePlan($registro?->plano_dia),
            'odontogramMap' => $this->normalizeOdontogram($registro?->odontograma),
            'readOnly' => $registro?->status === 'finalizado',
            'anamnese' => $patient?->anamnese,
            'planoTratamento' => $patient ? PlanoTratamentoItem::where('tenant_id', $tenantId)->where('paciente_id', $patient->id)->orderByDesc('created_at')->get() : collect(),
            'procedimentosRealizados' => $selectedConsulta ? ProcedimentoRealizado::where('tenant_id', $tenantId)->where('consulta_id', $selectedConsulta->id)->get() : collect(),
            'documentosClinicos' => $selectedConsulta ? DocumentoClinico::where('tenant_id', $tenantId)->where('consulta_id', $selectedConsulta->id)->orderByDesc('created_at')->get() : collect(),
            'todosDocumentos' => $patient ? DocumentoClinico::where('tenant_id', $tenantId)->where('paciente_id', $patient->id)->orderByDesc('created_at')->limit(10)->get() : collect(),
            'anexosClinicos' => $selectedConsulta ? AnexoClinico::where('tenant_id', $tenantId)->where('consulta_id', $selectedConsulta->id)->get() : collect(),
            'allAnexos' => $patient ? AnexoClinico::where('tenant_id', $tenantId)->where('paciente_id', $patient->id)->orderByDesc('created_at')->limit(20)->get() : collect(),
            'orcamentos' => $patient ? $patient->orcamentos()->latest()->limit(5)->get() : collect(),
            'documentoTipos' => DocumentoClinico::TIPOS,
            'anexoCategorias' => AnexoClinico::CATEGORIAS,
            'templatesClinicos' => TemplateClinico::doTenant($tenantId)->ativos()->get()->groupBy('tipo'),
            'periodontograma' => $selectedConsulta ? Periodontograma::where('consulta_id', $selectedConsulta->id)->first() : null,
            'historicoPeriodontograma' => $patient ? Periodontograma::where('paciente_id', $patient->id)->latest()->limit(5)->get() : collect(),
            'produtosEstoque' => EstoqueProduto::doTenant($tenantId)->where('ativo', true)->orderBy('nome')->get(),
        ];

        $alerts = $viewData['alerts'];
        $viewData['hasCriticalAlert'] = $alerts->contains(fn($a) => $a['tone'] === 'danger');

        return $viewData;
    }

    public function save(Request $request, Consulta $consulta)
    {
        $tenantId = Auth::user()->tenant_id;
        abort_unless($consulta->tenant_id === $tenantId, 404);

        $validated = $request->validate([
            'queixa_principal' => 'nullable|string|max:5000',
            'exame_clinico' => 'nullable|string|max:5000',
            'diagnostico' => 'nullable|string|max:5000',
            'conduta_realizada' => 'nullable|string|max:5000',
            'dente_regiao' => 'nullable|string|max:255',
            'materiais_utilizados' => 'nullable|string|max:2000',
            'anestesico' => 'nullable|string|max:255',
            'intercorrencias' => 'nullable|string|max:5000',
            'orientacoes_paciente' => 'nullable|string|max:5000',
            'retorno_recomendado' => 'nullable|string|max:50',
            'dor' => 'nullable|in:nao_informada,leve,moderada,intensa',
            'urgencia' => 'nullable|in:baixa,media,alta',
            'risco' => 'nullable|in:baixo,moderado,alto',
            'plano_text' => 'nullable|array',
            'plano_text.*' => 'nullable|string|max:255',
            'plano_done' => 'nullable|array',
            'odontograma_json' => 'nullable|string',
            'notas_clinicas' => 'nullable|string|max:10000',
            'campos_especialidade' => 'nullable|array',
            'rascunho_privado' => 'nullable|string|max:10000',
            'periodontograma_json' => 'nullable|string',
            'perio_obs' => 'nullable|string|max:2000',
            'materiais_json' => 'nullable|string',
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
            'exame_clinico' => $validated['exame_clinico'] ?? null,
            'diagnostico' => $validated['diagnostico'] ?? null,
            'conduta_realizada' => $validated['conduta_realizada'] ?? null,
            'dente_regiao' => $validated['dente_regiao'] ?? null,
            'materiais_utilizados' => $validated['materiais_utilizados'] ?? null,
            'anestesico' => $validated['anestesico'] ?? null,
            'intercorrencias' => $validated['intercorrencias'] ?? null,
            'orientacoes_paciente' => $validated['orientacoes_paciente'] ?? null,
            'retorno_recomendado' => $validated['retorno_recomendado'] ?? null,
            'dor' => $validated['dor'] ?? null,
            'urgencia' => $validated['urgencia'] ?? null,
            'risco' => $validated['risco'] ?? null,
            'plano_dia' => $this->parsePlan($request),
            'odontograma' => $this->parseOdontogram($request->input('odontograma_json')),
            'notas_clinicas' => $validated['notas_clinicas'] ?? null,
            'campos_especialidade' => $validated['campos_especialidade'] ?? ($registro?->campos_especialidade),
            'rascunho_privado' => $validated['rascunho_privado'] ?? ($registro?->rascunho_privado),
            'status' => $isFinish ? 'finalizado' : ($registro?->status === 'finalizado' ? 'finalizado' : 'rascunho'),
            'finalizado_em' => $isFinish ? now() : $registro?->finalizado_em,
        ];

        if (!$registro) {
            $payload['horario_inicio_real'] = now();
        }

        AtendimentoRegistro::updateOrCreate(['consulta_id' => $consulta->id], $payload);

        // Save Periodontograma
        if ($request->filled('periodontograma_json')) {
            Periodontograma::updateOrCreate(
                ['consulta_id' => $consulta->id],
                [
                    'tenant_id' => $tenantId,
                    'paciente_id' => $consulta->paciente_id,
                    'profissional_id' => $consulta->profissional_id,
                    'dados' => json_decode($request->input('periodontograma_json'), true),
                    'observacoes' => $request->input('perio_obs')
                ]
            );
        }

        // Save Inventory Consumption
        if ($request->filled('materiais_json')) {
            $materiais = json_decode($request->input('materiais_json'), true);
            foreach ($materiais as $item) {
                $produto = EstoqueProduto::find($item['id']);
                if ($produto && $produto->tenant_id === $tenantId) {
                    $saldoAnterior = $produto->estoque_atual;
                    $quantidade = (float)$item['qty'];
                    $novoSaldo = $saldoAnterior - $quantidade;

                    // Only create movement if it hasn't been created for this consulta already (simplified)
                    $exists = EstoqueMovimentacao::where('consulta_id', $consulta->id)->where('produto_id', $produto->id)->exists();
                    if (!$exists) {
                        EstoqueMovimentacao::create([
                            'tenant_id' => $tenantId,
                            'produto_id' => $produto->id,
                            'user_id' => Auth::id(),
                            'consulta_id' => $consulta->id,
                            'tipo' => 'saida',
                            'quantidade' => $quantidade,
                            'motivo' => 'Consumo em atendimento clínico',
                            'custo_unitario' => $produto->preco_custo_medio,
                            'saldo_anterior' => $saldoAnterior,
                            'saldo_novo' => $novoSaldo,
                        ]);
                        $produto->update(['estoque_atual' => $novoSaldo]);
                    }
                }
            }
        }

        if ($isFinish) {
            // 1. Snapshot do Odontograma (antes de mudar status para garantir integridade)
            if (!empty($payload['odontograma'])) {
                $snapshotExists = OdontogramaSnapshot::where('consulta_id', $consulta->id)->exists();
                if (!$snapshotExists) {
                    OdontogramaSnapshot::create([
                        'tenant_id' => $tenantId,
                        'paciente_id' => $consulta->paciente_id,
                        'consulta_id' => $consulta->id,
                        'odontograma_json' => $payload['odontograma']
                    ]);

                    // Audit event: Snapshot
                    AuditLog::registrar('criacao', 'OdontogramaSnapshot', null, [
                        'paciente_id' => $consulta->paciente_id,
                        'detalhes' => 'Snapshot do odontograma criado na finalização.'
                    ]);
                }
            }

            // 2. Atualizar status da Consulta
            if ($consulta->status !== 'realizada') {
                $consulta->update(['status' => 'realizada']);
            }

            // 3. Registrar Timeline/Auditoria de Finalização
            AuditLog::registrar('finalizacao', 'AtendimentoRegistro', $registro?->id ?: AtendimentoRegistro::where('consulta_id', $consulta->id)->first()?->id, [
                'paciente_id' => $consulta->paciente_id,
                'detalhes' => 'Atendimento finalizado e prontuário assinado digitalmente.'
            ]);
            
        } else {
            // Audit event: Edição (Rascunho)
            AuditLog::registrar('edicao', 'AtendimentoRegistro', $registro?->id, [
                'paciente_id' => $consulta->paciente_id,
                'detalhes' => 'Rascunho do atendimento atualizado.'
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $isFinish ? 'Atendimento finalizado.' : 'Rascunho salvo automaticamente.',
                'timestamp' => now()->format('H:i:s')
            ]);
        }

        return redirect()
            ->route('atendimento.index', ['consulta_id' => $consulta->id])
            ->with('success', $isFinish ? 'Atendimento finalizado com sucesso.' : 'Rascunho do atendimento salvo.');
    }

    private function resolveSelectedConsulta(Request $request, int $tenantId): ?Consulta
    {
        $query = Consulta::query()->where('tenant_id', $tenantId)
            ->with(['paciente.anamnese', 'profissional', 'tipoConsulta', 'atendimentoRegistro']);

        $requestedId = $request->query('consulta_id') ?: $request->query('consulta');
        if ($requestedId) return (clone $query)->findOrFail($requestedId);

        $todayConsultas = (clone $query)->whereDate('data_hora', today())->whereNotIn('status', ['cancelada'])->orderBy('data_hora')->get();
        $live = $todayConsultas->first(fn(Consulta $c) => $this->consultaState($c, $c->atendimentoRegistro)['key'] === 'live');
        if ($live) return $live;

        $upcoming = $todayConsultas->first(fn(Consulta $c) => $c->status !== 'realizada' && $c->data_hora->gte(now()->copy()->subMinutes(30)));
        if ($upcoming) return $upcoming;

        return (clone $query)->whereNotIn('status', ['cancelada'])->where('data_hora', '>=', now()->copy()->startOfDay())->orderBy('data_hora')->first();
    }

    private function buildAppointmentQueue(int $tenantId, ?Consulta $selectedConsulta)
    {
        $query = Consulta::query()->where('tenant_id', $tenantId)->whereNotIn('status', ['cancelada'])
            ->with(['paciente', 'profissional', 'tipoConsulta', 'atendimentoRegistro'])->orderBy('data_hora');

        $queue = (clone $query)->whereDate('data_hora', today())->limit(12)->get();
        if ($queue->isEmpty()) $queue = (clone $query)->where('data_hora', '>=', now()->copy()->startOfDay())->limit(12)->get();
        if ($selectedConsulta && !$queue->contains('id', $selectedConsulta->id)) $queue->prepend($selectedConsulta);

        return $queue->map(fn(Consulta $c) => [
            'id' => $c->id, 'patient' => $c->paciente?->nome ?? 'Sem nome',
            'time' => $c->data_hora->format('d/m H:i'), 'type' => $c->tipoConsulta?->nome ?? 'Consulta',
            'state' => $this->consultaState($c, $c->atendimentoRegistro),
            'active' => $selectedConsulta?->id === $c->id,
            'url' => route('atendimento.index', ['consulta_id' => $c->id]),
        ]);
    }

    private function buildPatientCard(Consulta $consulta): array
    {
        $p = $consulta->paciente;
        $state = $this->consultaState($consulta, $consulta->atendimentoRegistro);
        $phoneRaw = preg_replace('/\D/', '', (string)$p?->celular);
        $registro = $consulta->atendimentoRegistro;

        // Elapsed time computation
        $elapsedMin = 0;
        if ($registro?->horario_inicio_real && $state['key'] !== 'finished') {
            $elapsedMin = max(1, (int)$registro->horario_inicio_real->diffInMinutes(now()));
        } elseif ($registro?->horario_inicio_real && $registro?->finalizado_em) {
            $elapsedMin = max(1, (int)$registro->horario_inicio_real->diffInMinutes($registro->finalizado_em));
        }

        return [
            'name' => $p?->nome ?? 'Sem nome', 'initials' => $this->initials($p?->nome),
            'age' => $p?->data_nascimento ? $p->data_nascimento->age . ' anos' : 'Idade não informada',
            'cpf' => $p?->cpf ? 'CPF ' . $p->cpf : 'CPF não informado',
            'phone' => $p?->celular ?: 'Telefone não informado', 'phone_raw' => $phoneRaw,
            'email' => $p?->email ?: 'E-mail não informado',
            'insurance' => $consulta->convenio ?: 'Particular',
            'status' => $state['label'], 'status_key' => $state['key'],
            'profissional' => $consulta->profissional?->name ?? 'Sem profissional',
            'tipo_atendimento' => $consulta->tipoConsulta?->nome ?? 'Consulta',
            'horario_agendado' => $consulta->data_hora->format('H:i'),
            'horario_inicio' => $registro?->horario_inicio_real?->format('H:i'),
            'elapsed_min' => $elapsedMin,
            'is_live' => $state['key'] === 'live',
            'start_iso' => $registro?->horario_inicio_real?->toIso8601String(),
            'appointment' => $consulta->data_hora->translatedFormat('d/m/Y \à\s H:i'),
            'unidade' => auth()->user()->tenant->nome ?? 'Clínica Principal',
            'record_url' => route('pacientes.index', ['search' => $p?->nome]),
            'whatsapp_url' => $phoneRaw ? 'https://wa.me/55' . $phoneRaw . '?text=' . urlencode('Olá ' . ($p?->nome ?? '') . ', seguem as orientações do seu atendimento.') : null,
        ];
    }

    private function buildSummaryCards(?Consulta $consulta, ?AtendimentoRegistro $registro): array
    {
        if (!$consulta) {
            return [
                ['tone'=>'teal','icon'=>'fa-user-doctor','label'=>'Paciente em atendimento','value'=>'Nenhum selecionado','meta'=>'Selecione uma consulta'],
                ['tone'=>'blue','icon'=>'fa-clock','label'=>'Tempo de consulta','value'=>'--','meta'=>'Sem consulta ativa'],
                ['tone'=>'cyan','icon'=>'fa-tooth','label'=>'Tipo de atendimento','value'=>'--','meta'=>'Sem agendamento'],
                ['tone'=>'orange','icon'=>'fa-clipboard-check','label'=>'Registros clínicos','value'=>'0','meta'=>'Nenhum paciente aberto'],
            ];
        }

        $state = $this->consultaState($consulta, $registro);
        $startAt = $consulta->data_hora;
        $endAt = $startAt->copy()->addMinutes((int)$consulta->duracao_minutos);
        $elapsed = now()->between($startAt, $endAt) ? max(1, (int)$startAt->diffInMinutes(now())) : (int)$consulta->duracao_minutos;
        $recordsCount = AtendimentoRegistro::where('tenant_id', $consulta->tenant_id)->where('paciente_id', $consulta->paciente_id)->count();

        return [
            ['tone'=>'teal','icon'=>'fa-user-doctor','label'=>'Paciente em atendimento','value'=>$consulta->paciente?->nome ?? 'Sem nome','meta'=>$consulta->data_hora->format('H:i').' - '.($consulta->profissional?->name ?? 'Sem profissional')],
            ['tone'=>'blue','icon'=>'fa-clock','label'=>'Tempo de consulta','value'=>$state['key']==='finished'?'Finalizada':$elapsed.' min','meta'=>$state['label'],'status'=>$state['key']==='live'?'live':null],
            ['tone'=>'cyan','icon'=>'fa-tooth','label'=>'Tipo de atendimento','value'=>$consulta->tipoConsulta?->nome ?? 'Consulta','meta'=>($consulta->convenio ?: 'Particular').' - '.(int)$consulta->duracao_minutos.' min'],
            ['tone'=>'orange','icon'=>'fa-clipboard-check','label'=>'Registros clínicos','value'=>(string)$recordsCount,'meta'=>$registro ? 'Atualizado '.$registro->updated_at->format('d/m H:i') : 'Sem registro','status'=>$registro?'alert':null],
        ];
    }

    private function buildHistoryItems(Consulta $consulta)
    {
        return Consulta::query()->where('tenant_id', $consulta->tenant_id)->where('paciente_id', $consulta->paciente_id)
            ->where('id', '!=', $consulta->id)->with(['tipoConsulta','atendimentoRegistro'])->latest('data_hora')->limit(5)->get()
            ->map(fn(Consulta $item) => [
                'date' => $item->data_hora->format('d/m/Y'), 'label' => $item->tipoConsulta?->nome ?? 'Consulta',
                'status' => $this->consultaState($item, $item->atendimentoRegistro)['label'],
                'procedures' => collect($item->atendimentoRegistro?->plano_dia ?? [])->filter(fn($p) => $p['done'] ?? false)->pluck('label')->all(),
            ]);
    }

    private function buildAlerts(Consulta $consulta)
    {
        $patient = $consulta->paciente;
        $anamnese = $patient?->anamnese;
        $alerts = collect();

        if ($anamnese?->alergias) $alerts->push(['tone'=>'danger','icon'=>'fa-allergies','label'=>'Alergias: '.$anamnese->alergias]);
        if ($anamnese?->gravidez) $alerts->push(['tone'=>'danger','icon'=>'fa-person-pregnant','label'=>'Paciente gestante']);
        if ($anamnese?->risco_sangramento) $alerts->push(['tone'=>'danger','icon'=>'fa-droplet','label'=>'Risco de sangramento']);
        if ($anamnese?->risco_infeccioso) $alerts->push(['tone'=>'danger','icon'=>'fa-biohazard','label'=>'Risco infeccioso']);
        if ($anamnese?->profilaxia_antibiotica) $alerts->push(['tone'=>'warning','icon'=>'fa-pills','label'=>'Necessita profilaxia antibiótica']);
        if ($anamnese?->ansiedade_fobia) $alerts->push(['tone'=>'warning','icon'=>'fa-face-frown-open','label'=>'Ansiedade/fobia odontológica']);
        if ($anamnese?->medicamentos_uso) $alerts->push(['tone'=>'info','icon'=>'fa-prescription','label'=>'Medicamentos: '.$anamnese->medicamentos_uso]);
        if ($anamnese?->doencas_sistemicas && count($anamnese->doencas_sistemicas) > 0) $alerts->push(['tone'=>'info','icon'=>'fa-heart-pulse','label'=>'Doenças: '.implode(', ', $anamnese->doencas_sistemicas)]);
        if ($patient?->observacoes) $alerts->push(['tone'=>'info','icon'=>'fa-file-medical','label'=>$patient->observacoes]);
        if (!$patient?->cpf || !$patient?->email) $alerts->push(['tone'=>'warning','icon'=>'fa-triangle-exclamation','label'=>'Cadastro incompleto']);

        return $alerts;
    }

    private function buildTimelineItems(Consulta $consulta, ?AtendimentoRegistro $registro)
    {
        $tenantId = $consulta->tenant_id;
        $items = collect([['time'=>$consulta->created_at?->format('H:i') ?? $consulta->data_hora->format('H:i'),'icon'=>'fa-calendar-check','label'=>'Agendamento criado','state'=>'done']]);

        if (in_array($consulta->status, ['confirmada','realizada'], true)) {
            $items->push(['time'=>$consulta->updated_at?->format('H:i') ?? $consulta->data_hora->format('H:i'),'icon'=>'fa-circle-check','label'=>'Consulta confirmada','state'=>'done']);
        }

        if ($registro?->horario_inicio_real) {
            $items->push(['time'=>$registro->horario_inicio_real->format('H:i'),'icon'=>'fa-play','label'=>'Atendimento iniciado','state'=>'done']);
        }

        // Anamnese
        $anamnese = $consulta->paciente?->anamnese;
        if ($anamnese?->preenchida_em) {
            $items->push(['time'=>$anamnese->preenchida_em->format('H:i'),'icon'=>'fa-clipboard-list','label'=>'Anamnese preenchida','state'=>'done']);
        }

        // Clinical record
        if ($registro) {
            $items->push(['time'=>$registro->updated_at->format('H:i'),'icon'=>'fa-file-medical','label'=>$registro->status === 'finalizado' ? 'Registro finalizado' : 'Evolução salva','state'=>$registro->status === 'finalizado' ? 'done' : 'current']);
        } else {
            $items->push(['time'=>$consulta->data_hora->format('H:i'),'icon'=>'fa-pen-to-square','label'=>'Aguardando registro','state'=>'current']);
        }

        // Documents
        $docCount = DocumentoClinico::where('tenant_id', $tenantId)->where('consulta_id', $consulta->id)->count();
        if ($docCount > 0) {
            $lastDoc = DocumentoClinico::where('tenant_id', $tenantId)->where('consulta_id', $consulta->id)->latest()->first();
            $items->push(['time'=>$lastDoc->created_at->format('H:i'),'icon'=>'fa-file-lines','label'=>$docCount.' documento(s) emitido(s)','state'=>'done']);
        }

        // Attachments
        $anexoCount = AnexoClinico::where('tenant_id', $tenantId)->where('consulta_id', $consulta->id)->count();
        if ($anexoCount > 0) {
            $lastAnexo = AnexoClinico::where('tenant_id', $tenantId)->where('consulta_id', $consulta->id)->latest()->first();
            $items->push(['time'=>$lastAnexo->created_at->format('H:i'),'icon'=>'fa-paperclip','label'=>$anexoCount.' anexo(s) inserido(s)','state'=>'done']);
        }

        // Odontogram Snapshot
        $snapshot = OdontogramaSnapshot::where('consulta_id', $consulta->id)->first();
        if ($snapshot) {
            $items->push(['time'=>$snapshot->created_at->format('H:i'),'icon'=>'fa-camera','label'=>'Odontograma snapshot criado','state'=>'done']);
        }

        // WhatsApp / NPS Audit Events (Fast query using entidade_id)
        $audits = AuditLog::where('tenant_id', $tenantId)
            ->where('entidade', 'WhatsAppMessage')
            ->where('entidade_id', $consulta->id)
            ->latest()
            ->limit(10)
            ->get();

        foreach ($audits as $audit) {
            $icon = str_contains($audit->detalhes, 'NPS') ? 'fa-star' : 'fa-whatsapp';
            $items->push(['time'=>$audit->created_at->format('H:i'),'icon'=>$icon,'label'=>$audit->detalhes,'state'=>'done']);
        }

        // Finalized
        if ($registro?->finalizado_em) {
            $items->push(['time'=>$registro->finalizado_em->format('H:i'),'icon'=>'fa-check-double','label'=>'Atendimento encerrado','state'=>'done']);
        }

        return $items;
    }

    private function buildNextSteps(Consulta $consulta, ?AtendimentoRegistro $registro)
    {
        if ($registro?->status === 'finalizado') {
            return collect([
                ['icon'=>'fa-whatsapp','label'=>'Enviar orientações (WhatsApp)','action'=>'sendWaOrientations'],
                ['icon'=>'fa-calendar-plus','label'=>'Agendar retorno','url'=>route('agenda.index', ['date'=>now()->addDays(15)->toDateString()])],
                ['icon'=>'fa-file-prescription','label'=>'Emitir receita','action'=>'openDocModal','doctype'=>'receita'],
                ['icon'=>'fa-folder-open','label'=>'Ver prontuário','url'=>route('pacientes.index', ['search'=>$consulta->paciente?->nome])],
            ]);
        }
        return collect([
            ['icon'=>'fa-whatsapp','label'=>'Enviar orientações (WhatsApp)','action'=>'sendWaOrientations'],
            ['icon'=>'fa-pen-to-square','label'=>'Salvar evolução clínica','target'=>'careRecordForm'],
            ['icon'=>'fa-tooth','label'=>'Revisar odontograma','anchor'=>'#tab-odontograma','tabTarget'=>'tab-odontograma'],
            ['icon'=>'fa-file-medical','label'=>'Gerar orçamento','action'=>'openOrcamentoModal'],
            ['icon'=>'fa-file-prescription','label'=>'Emitir receita','action'=>'openDocModal','doctype'=>'receita'],
            ['icon'=>'fa-calendar-plus','label'=>'Agendar retorno','url'=>route('agenda.index', ['date'=>now()->addDays(15)->toDateString()])],
            ['icon'=>'fa-check','label'=>'Finalizar atendimento','target'=>'careRecordForm','finish'=>true],
        ]);
    }

    private function buildFinancialSummary($patient, ?Consulta $consulta = null): array
    {
        $stats = $patient->transacoes()
            ->where('tipo', 'entrada')
            ->selectRaw("
                SUM(CASE WHEN status = 'pago' THEN valor ELSE 0 END) as paid,
                SUM(CASE WHEN status = 'pendente' THEN valor ELSE 0 END) as pending,
                COUNT(*) as count
            ")
            ->first();

        $paid = (float)($stats->paid ?? 0);
        $pending = (float)($stats->pending ?? 0);
        $txCount = (int)($stats->count ?? 0);
        $total = $paid + $pending;
        $coverage = $total > 0 ? (int)round(($paid / $total) * 100) : 0;

        $orcamentos = $patient->orcamentos()->latest()->limit(3)->get();
        
        $valorPrevisto = PlanoTratamentoItem::where('paciente_id', $patient->id)->sum('valor_estimado');
        $valorExecutado = ProcedimentoRealizado::where('paciente_id', $patient->id)->sum('valor');
        $naoCobraods = ProcedimentoRealizado::where('paciente_id', $patient->id)->where('status_financeiro', 'pendente')->count();

        $orcamentoStats = $patient->orcamentos()
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'aprovado' THEN 1 ELSE 0 END) as aprovados
            ")
            ->first();

        $orcamentosCount = (int)($orcamentoStats->total ?? 0);
        $orcamentosAprovados = (int)($orcamentoStats->aprovados ?? 0);
        $conversao = $orcamentosCount > 0 ? (int)round(($orcamentosAprovados / $orcamentosCount) * 100) : 0;
        
        $procedimentosCount = ProcedimentoRealizado::where('paciente_id', $patient->id)->count();
        $ticketMedio = $procedimentosCount > 0 ? ($valorExecutado / $procedimentosCount) : 0;

        return [
            'paid'=>$this->money($paid), 'pending'=>$this->money($pending), 'pending_raw'=>$pending, 'transactions'=>$txCount, 'coverage'=>$coverage,
            'valor_previsto'=>$this->money((float)$valorPrevisto), 'valor_executado'=>$this->money((float)$valorExecutado),
            'nao_cobrados'=>$naoCobraods, 'orcamentos'=>$orcamentos,
            'conversao' => $conversao,
            'ticket_medio' => $this->money($ticketMedio)
        ];
    }

    private function consultaState(Consulta $consulta, ?AtendimentoRegistro $registro = null): array
    {
        if ($registro?->status === 'finalizado' || $consulta->status === 'realizada') return ['key'=>'finished','label'=>'Finalizado'];
        if ($consulta->status === 'cancelada') return ['key'=>'cancelled','label'=>'Cancelada'];
        if ($consulta->status === 'remarcada') return ['key'=>'rescheduled','label'=>'Remarcada'];
        $s = $consulta->data_hora; $e = $s->copy()->addMinutes((int)$consulta->duracao_minutos);
        if ($s->lte(now()) && $e->gte(now())) return ['key'=>'live','label'=>'Em atendimento'];
        if ($consulta->status === 'confirmada') return ['key'=>'confirmed','label'=>'Confirmada'];
        return ['key'=>'scheduled','label'=>'Agendada'];
    }

    private function assessmentOptions(): array
    {
        return [
            'dor'=>['label'=>'Dor','options'=>['nao_informada'=>'Não informada','leve'=>'Leve','moderada'=>'Moderada','intensa'=>'Intensa']],
            'urgencia'=>['label'=>'Urgência','options'=>['baixa'=>'Baixa','media'=>'Média','alta'=>'Alta']],
            'risco'=>['label'=>'Risco','options'=>['baixo'=>'Baixo','moderado'=>'Moderado','alto'=>'Alto']],
        ];
    }

    private function parsePlan(Request $r): ?array
    {
        $texts = $r->input('plano_text', []); $done = $r->input('plano_done', []); $items = [];
        foreach ($texts as $i => $t) { $t = trim((string)$t); if ($t === '') continue; $items[] = ['label'=>$t,'done'=>array_key_exists($i, $done)]; }
        return $items ?: null;
    }

    private function normalizePlan(?array $items): array
    {
        $n = collect($items ?? [])->filter(fn($i) => is_array($i) && !empty($i['label']))->map(fn($i) => ['label'=>(string)$i['label'],'done'=>(bool)($i['done']??false)])->values()->all();
        return $n ?: [['label'=>'','done'=>false]];
    }

    private function parseOdontogram(?string $payload): ?array
    {
        if (!$payload) return null;
        $d = json_decode($payload, true);
        if (!is_array($d)) throw ValidationException::withMessages(['odontograma_json'=>'Odontograma inválido.']);
        $allowed = ['observation','treatment','in-progress','done','follow-up','urgent'];
        $items = [];
        $validTeeth = $this->getAllTeeth();
        foreach ($d as $tooth => $data) {
            $tooth = (int)$tooth;
            if (!in_array($tooth, $validTeeth, true)) continue;
            $tone = is_array($data) ? ($data['tone'] ?? null) : $data;
            if (!in_array($tone, $allowed, true) && empty($data['condicao'])) continue;
            $entry = ['tone' => in_array($tone, $allowed, true) ? $tone : null];
            if (is_array($data)) {
                foreach (['condicao','observacao','proc_planejado','proc_realizado'] as $f) {
                    if (!empty($data[$f])) $entry[$f] = (string)$data[$f];
                }
                if (!empty($data['acompanhamento'])) $entry['acompanhamento'] = true;
            }
            $items[(string)$tooth] = $entry;
        }
        return $items ?: null;
    }

    private function normalizeOdontogram(?array $items): array
    {
        $allowed = ['observation','treatment','in-progress','done','follow-up','urgent'];
        $n = [];
        $validTeeth = $this->getAllTeeth();
        foreach ($items ?? [] as $tooth => $data) {
            if (!in_array((int)$tooth, $validTeeth, true)) continue;
            $tone = is_array($data) ? ($data['tone'] ?? null) : $data;
            $entry = ['tone' => in_array($tone, $allowed, true) ? $tone : null];
            if (is_array($data)) {
                foreach (['condicao','observacao','proc_planejado','proc_realizado'] as $f) {
                    if (!empty($data[$f])) $entry[$f] = (string)$data[$f];
                }
                if (!empty($data['acompanhamento'])) $entry['acompanhamento'] = true;
            }
            if ($entry['tone'] || count($entry) > 1) $n[(string)$tooth] = $entry;
        }
        return $n;
    }

    private function initials(?string $name): string
    {
        return collect(explode(' ',(string)$name))->filter()->take(2)->map(fn($p)=>mb_strtoupper(mb_substr($p,0,1)))->implode('') ?: 'PA';
    }

    private function money(float $value): string { return 'R$ '.number_format($value, 2, ',', '.'); }
}
