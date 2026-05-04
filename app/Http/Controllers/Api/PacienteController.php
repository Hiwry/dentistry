<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Models\Transacao;
use App\Services\EvolutionApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PacienteController extends Controller
{
    public function __construct(
        private EvolutionApiService $evolutionApi
    ) {}

    /**
     * Lista pacientes do tenant
     */
    public function index(Request $request): JsonResponse
    {
        $query = Paciente::where('tenant_id', $request->user()->tenant_id)->with('plano');

        // Busca por nome, celular ou CPF
        if ($request->has('busca')) {
            $busca = $request->busca;
            $query->where(function ($q) use ($busca) {
                $q->where('nome', 'like', "%{$busca}%")
                  ->orWhere('celular', 'like', "%{$busca}%")
                  ->orWhere('cpf', 'like', "%{$busca}%");
            });
        }

        $pacientes = $query->orderBy('nome')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $pacientes,
            'message' => 'Pacientes listados com sucesso.',
        ]);
    }

    /**
     * Busca paciente por número de telefone (para extensão WhatsApp)
     */
    public function buscarPorTelefone(Request $request): JsonResponse
    {
        $request->validate([
            'telefone' => 'required|string',
        ]);

        $tenantId = $request->user()->tenant_id;
        $paciente = $this->findPacienteByPhone($tenantId, $request->telefone);

        if (!$paciente) {
            return response()->json([
                'success' => false,
                'data' => [],
                'encontrado' => false,
                'message' => 'Paciente não encontrado',
            ]);
        }

        $pacientePayload = $this->buildPacientePayload($paciente, $tenantId);

        return response()->json([
            'success' => true,
            'data' => [
                'paciente' => $pacientePayload,
            ],
            'message' => 'Paciente encontrado.',
            'encontrado' => true,
            'paciente' => $pacientePayload,
        ]);
    }

    /**
     * Busca paciente pela conversa ativa do WhatsApp.
     *
     * Quando o WhatsApp Web só expõe o nome do contato, usa a Evolution API
     * para resolver o telefone antes de buscar no cadastro da clínica.
     */
    public function buscarPorWhatsApp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'telefone' => 'nullable|string|max:60',
            'nome' => 'nullable|string|max:120',
            'foto' => 'nullable|string|max:2048',
            'remote_jid' => 'nullable|string|max:160',
        ]);

        $tenantId = $request->user()->tenant_id;
        $contact = [
            'telefone' => $validated['telefone'] ?? null,
            'nome' => $validated['nome'] ?? null,
            'foto' => $validated['foto'] ?? null,
            'remote_jid' => $validated['remote_jid'] ?? null,
        ];
        $resolution = null;

        if (!$this->hasUsablePhone($contact['telefone']) && ($contact['nome'] || $contact['remote_jid'])) {
            $resolution = $this->evolutionApi
                ->forTenant($request->user()->tenant)
                ->resolveContact($contact);

            if (is_array($resolution['contact'] ?? null)) {
                $contact = array_merge($contact, array_filter($resolution['contact']));
            }
        }

        if (!$this->hasUsablePhone($contact['telefone'])) {
            return response()->json([
                'success' => false,
                'data' => [
                    'contato' => $contact,
                    'evolution' => $resolution,
                ],
                'encontrado' => false,
                'contato' => $contact,
                'evolution' => $resolution,
                'message' => $resolution['message'] ?? 'Não foi possível identificar o telefone da conversa.',
            ]);
        }

        $paciente = $this->findPacienteByPhone($tenantId, $contact['telefone']);

        if (!$paciente) {
            return response()->json([
                'success' => false,
                'data' => [
                    'contato' => $contact,
                    'evolution' => $resolution,
                ],
                'encontrado' => false,
                'contato' => $contact,
                'evolution' => $resolution,
                'message' => 'Paciente não encontrado',
            ]);
        }

        $pacientePayload = $this->buildPacientePayload($paciente, $tenantId);

        return response()->json([
            'success' => true,
            'data' => [
                'paciente' => $pacientePayload,
                'contato' => $contact,
                'evolution' => $resolution,
            ],
            'message' => 'Paciente encontrado.',
            'encontrado' => true,
            'paciente' => $pacientePayload,
            'contato' => $contact,
            'evolution' => $resolution,
        ]);
    }

    /**
     * Exibe um paciente específico
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $paciente = Paciente::where('tenant_id', $request->user()->tenant_id)
            ->with('plano')
            ->with(['consultas' => function ($query) {
                $query->orderBy('data_hora', 'desc')->limit(5);
            }])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'paciente' => $paciente,
            ],
            'message' => 'Paciente encontrado.',
            'paciente' => $paciente,
        ]);
    }

    /**
     * Cria um novo paciente (usado pela extensão Chrome)
     */
    public function store(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'celular' => 'required|string|max:20',
            'cpf' => 'nullable|string|max:14',
            'email' => 'nullable|email|max:255',
            'data_nascimento' => 'nullable|date',
            'foto_perfil' => 'nullable|string',
            'preferencia_lembrete' => 'nullable|in:whatsapp,sms,email',
            'modalidade_atendimento' => ['nullable', Rule::in(['avulso', 'plano'])],
            'plano_id' => [
                'nullable',
                'required_if:modalidade_atendimento,plano',
                Rule::exists('planos', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('ativo', true)),
            ],
            'plano_inicio' => 'nullable|date',
            'plano_fim' => 'nullable|date|after_or_equal:plano_inicio',
            'observacoes' => 'nullable|string',
        ]);

        // Verifica se já existe um paciente com este celular
        $telefone = preg_replace('/\D/', '', $validated['celular']);
        $existente = Paciente::where('tenant_id', $tenantId)
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') = ?", [$telefone])
            ->first();

        if ($existente) {
            return response()->json([
                'success' => false,
                'message' => 'Já existe um paciente cadastrado com este número de celular.',
                'data' => [
                    'paciente' => $existente,
                ],
                'paciente' => $existente,
            ], 422);
        }

        $paciente = Paciente::create([
            'tenant_id' => $tenantId,
            ...$this->normalizePlanData($validated, true),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Paciente cadastrado com sucesso!',
            'data' => [
                'paciente' => $paciente,
            ],
            'paciente' => $paciente,
        ], 201);
    }

    /**
     * Atualiza um paciente
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $paciente = Paciente::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);
        $tenantId = $request->user()->tenant_id;

        $validated = $request->validate([
            'nome' => 'sometimes|string|max:255',
            'celular' => 'sometimes|string|max:20',
            'cpf' => 'nullable|string|max:14',
            'email' => 'nullable|email|max:255',
            'data_nascimento' => 'nullable|date',
            'foto_perfil' => 'nullable|string',
            'preferencia_lembrete' => 'nullable|in:whatsapp,sms,email',
            'modalidade_atendimento' => ['nullable', Rule::in(['avulso', 'plano'])],
            'plano_id' => [
                'nullable',
                'required_if:modalidade_atendimento,plano',
                Rule::exists('planos', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('ativo', true)),
            ],
            'plano_inicio' => 'nullable|date',
            'plano_fim' => 'nullable|date|after_or_equal:plano_inicio',
            'observacoes' => 'nullable|string',
        ]);

        $paciente->update($this->normalizePlanData($validated));

        return response()->json([
            'success' => true,
            'message' => 'Paciente atualizado com sucesso!',
            'data' => [
                'paciente' => $paciente,
            ],
            'paciente' => $paciente,
        ]);
    }

    /**
     * Remove um paciente
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $paciente = Paciente::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($id);

        $paciente->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Paciente removido com sucesso!',
        ]);
    }

    private function findPacienteByPhone(int $tenantId, string $telefone): ?Paciente
    {
        $telefoneLimpo = preg_replace('/\D/', '', $telefone);

        return Paciente::where('tenant_id', $tenantId)
            ->where(function ($query) use ($telefoneLimpo) {
                $query->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') LIKE ?", ["%{$telefoneLimpo}"])
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '(', ''), ')', ''), '+', '') LIKE ?", ["%" . substr($telefoneLimpo, -11)]);
            })
            ->first();
    }

    private function hasUsablePhone(?string $telefone): bool
    {
        $telefoneLimpo = preg_replace('/\D/', '', (string) $telefone);

        return strlen($telefoneLimpo) >= 10;
    }

    private function buildPacientePayload(Paciente $paciente, int $tenantId): array
    {
        $paciente->loadMissing('plano');

        $ultimaConsulta = $paciente->consultas()
            ->orderBy('data_hora', 'desc')
            ->first();
        $inadimplentes = Transacao::where('tenant_id', $tenantId)
            ->where('paciente_id', $paciente->id)
            ->where('status', 'pendente')
            ->whereDate('vencimento', '<', today());
        $totalEmAberto = (float) (clone $inadimplentes)->sum('valor');
        $quantidadeEmAberto = (clone $inadimplentes)->count();

        return [
            'id' => $paciente->id,
            'nome' => $paciente->nome,
            'celular' => $paciente->celular,
            'cpf' => $paciente->cpf,
            'email' => $paciente->email,
            'foto_perfil' => $paciente->foto_perfil,
            'observacoes' => $paciente->observacoes,
            'modalidade_atendimento' => $paciente->modalidade_atendimento ?? 'avulso',
            'plano' => $paciente->plano ? [
                'id' => $paciente->plano->id,
                'nome' => $paciente->plano->nome,
                'valor' => (float) $paciente->plano->valor,
                'recorrencia' => $paciente->plano->recorrencia,
                'itens_inclusos' => $paciente->plano->itens_inclusos ?? [],
            ] : null,
            'ultima_consulta' => $ultimaConsulta ? [
                'data' => $ultimaConsulta->data_hora->format('d/m/Y H:i'),
                'status' => $ultimaConsulta->status,
            ] : null,
            'inadimplencia' => [
                'possui' => $totalEmAberto > 0,
                'total_em_aberto' => round($totalEmAberto, 2),
                'quantidade' => $quantidadeEmAberto,
            ],
        ];
    }

    private function normalizePlanData(array $validated, bool $defaultAvulso = false): array
    {
        if (!array_key_exists('modalidade_atendimento', $validated)) {
            if (!$defaultAvulso) {
                return $validated;
            }

            $validated['modalidade_atendimento'] = 'avulso';
        }

        if ($validated['modalidade_atendimento'] !== 'plano') {
            $validated['modalidade_atendimento'] = 'avulso';
            $validated['plano_id'] = null;
            $validated['plano_inicio'] = null;
            $validated['plano_fim'] = null;
        }

        return $validated;
    }
}
