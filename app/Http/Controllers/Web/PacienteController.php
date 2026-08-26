<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Models\Plano;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

class PacienteController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $tenantId = $user->tenant_id;
        $now = now();
        $today = today();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $previousMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
        $previousMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();
        Plano::ensureDefaultsForTenant($tenantId);

        // Query base
        $query = Paciente::where('tenant_id', $tenantId);

        // Busca (Aceita 'search' ou 'q')
        $searchTerm = $request->query('search') ?: $request->query('q');
        if (!empty($searchTerm) && is_string($searchTerm)) {
            $searchTerm = trim($searchTerm);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('nome', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('celular', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('cpf', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('email', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Filtros
        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'novo') {
                $query->doesntHave('consultas');
            } elseif ($status === 'ativo') {
                $query->whereHas('consultas', fn ($q) => $q->where('data_hora', '>=', $now->copy()->subDays(90)));
            } elseif ($status === 'inativo') {
                $query->whereDoesntHave('consultas', fn ($q) => $q->where('data_hora', '>=', $now->copy()->subDays(90)));
            }
        }

        if ($request->filled('preferencia')) {
            $query->where('preferencia_lembrete', $request->preferencia);
        }

        if ($request->filled('modalidade')) {
            if ($request->modalidade === 'plano') {
                $query->where('modalidade_atendimento', 'plano')->whereNotNull('plano_id');
            } elseif ($request->modalidade === 'avulso') {
                $query->where('modalidade_atendimento', 'avulso');
            }
        }

        if ($request->filled('consulta')) {
            $period = $request->consulta;
            if ($period === '7d') {
                $query->whereHas('consultas', fn ($q) => $q->whereBetween('data_hora', [$now->copy()->subDays(7), $now]));
            } elseif ($period === '30d') {
                $query->whereHas('consultas', fn ($q) => $q->whereBetween('data_hora', [$now->copy()->subDays(30), $now]));
            } elseif ($period === '90d') {
                $query->whereHas('consultas', fn ($q) => $q->where('data_hora', '<=', $now->copy()->subDays(90)));
            }
        }

        // Paginação
        $patients = $query->with([
            'consultas' => fn ($q) => $q->with(['profissional', 'atendimentoRegistro'])->orderBy('data_hora'),
            'transacoes' => fn ($q) => $q->latest(),
            'plano',
        ])
        ->latest()
        ->paginate($request->get('per_page', 10))
        ->withQueryString();

        // Métricas
        $totalPatients = Paciente::where('tenant_id', $tenantId)->count();
        $activePatients = Paciente::where('tenant_id', $tenantId)
            ->whereHas('consultas', fn ($q) => $q->where('data_hora', '>=', $now->copy()->subDays(120)))
            ->count();
        $activePatientsPrevious = Paciente::where('tenant_id', $tenantId)
            ->whereHas('consultas', fn ($q) => $q->whereBetween('data_hora', [$previousMonthEnd->copy()->subDays(120), $previousMonthEnd->copy()->endOfDay()]))
            ->count();

        $birthdaysMonth = Paciente::where('tenant_id', $tenantId)
            ->whereMonth('data_nascimento', $now->month)
            ->count();
        $birthdaysPrevious = Paciente::where('tenant_id', $tenantId)
            ->whereMonth('data_nascimento', $previousMonthStart->month)
            ->count();

        $returnPending = Paciente::where('tenant_id', $tenantId)
            ->whereHas('consultas', fn ($q) => $q->where('data_hora', '<=', $today->copy()->endOfDay()))
            ->whereDoesntHave('consultas', fn ($q) => $q->where('data_hora', '>', $today->copy()->endOfDay()))
            ->count();
        $returnPendingPrevious = Paciente::where('tenant_id', $tenantId)
            ->whereHas('consultas', fn ($q) => $q->where('data_hora', '<=', $previousMonthEnd->copy()->endOfDay()))
            ->whereDoesntHave('consultas', fn ($q) => $q->where('data_hora', '>', $previousMonthEnd->copy()->endOfDay()))
            ->count();

        // Tendências (Lógica simplificada do Blade)
        $totalPatientsPrevious = Paciente::where('tenant_id', $tenantId)->where('created_at', '<', $monthStart)->count();
        
        $trends = [
            'total' => $this->calculateTrend($totalPatients, $totalPatientsPrevious),
            'active' => $this->calculateTrend($activePatients, $activePatientsPrevious),
            'birthdays' => $this->calculateTrend($birthdaysMonth, $birthdaysPrevious),
            'returns' => $this->calculateTrend($returnPending, $returnPendingPrevious),
        ];

        // Segmentos Rápidos
        $segments = [
            'vip' => Paciente::where('tenant_id', $tenantId)->has('transacoes', '>=', 2)->count(),
            'first' => Paciente::where('tenant_id', $tenantId)->has('consultas', '=', 1)->count(),
            'inactive' => Paciente::where('tenant_id', $tenantId)
                ->whereDoesntHave('consultas', fn ($q) => $q->where('data_hora', '>=', $now->copy()->subDays(90)))
                ->count(),
            'whatsapp' => Paciente::where('tenant_id', $tenantId)
                ->where('preferencia_lembrete', 'whatsapp')
                ->count(),
            'post' => Paciente::where('tenant_id', $tenantId)
                ->whereHas('consultas', fn ($q) => $q->whereBetween('data_hora', [$today->copy()->subDays(7)->startOfDay(), $today->copy()->endOfDay()]))
                ->count(),
            'plan' => Paciente::where('tenant_id', $tenantId)
                ->where('modalidade_atendimento', 'plano')
                ->whereNotNull('plano_id')
                ->count(),
            'single' => Paciente::where('tenant_id', $tenantId)
                ->where('modalidade_atendimento', 'avulso')
                ->count(),
        ];

        // Lembretes
        $reminders = [
            'no_return_6m' => Paciente::where('tenant_id', $tenantId)
                ->whereHas('consultas', fn ($q) => $q->where('data_hora', '<=', $now->copy()->subMonths(6)))
                ->whereDoesntHave('consultas', fn ($q) => $q->where('data_hora', '>', $now->copy()->subMonths(6)))
                ->count(),
            'incomplete' => Paciente::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->whereNull('cpf')->orWhereNull('email');
                })
                ->count(),
            'upcoming_birthdays' => Paciente::where('tenant_id', $tenantId)
                ->get()
                ->filter(function ($p) use ($today, $now) {
                    if (!$p->data_nascimento) return false;
                    $bday = $p->data_nascimento->copy()->setYear($now->year);
                    return $bday->between($today, $today->copy()->addDays(7));
                })
                ->count(),
        ];

        // Featured Patient (mais consultas)
        $featuredPatient = Paciente::where('tenant_id', $tenantId)
            ->withCount('consultas')
            ->with([
                'consultas' => fn ($q) => $q->with('profissional')->orderBy('data_hora'),
                'transacoes' => fn ($q) => $q->latest(),
                'plano',
            ])
            ->orderByDesc('consultas_count')
            ->orderByDesc('updated_at')
            ->first();
        $planos = Plano::where('tenant_id', $tenantId)
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();

        return view('pacientes.index', compact(
            'patients',
            'totalPatients',
            'activePatients',
            'birthdaysMonth',
            'returnPending',
            'trends',
            'segments',
            'reminders',
            'featuredPatient',
            'planos'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'celular' => 'required|string|max:20',
            'cpf' => 'nullable|string|max:14',
            'email' => 'nullable|email|max:255',
            'data_nascimento' => 'nullable|date',
            'preferencia_lembrete' => 'nullable|in:whatsapp,sms,email',
            'modalidade_atendimento' => ['required', Rule::in(['avulso', 'plano'])],
            'plano_id' => [
                'nullable',
                'required_if:modalidade_atendimento,plano',
                Rule::exists('planos', 'id')->where(fn ($query) => $query->where('tenant_id', Auth::user()->tenant_id)->where('ativo', true)),
            ],
            'plano_inicio' => 'nullable|date',
            'plano_fim' => 'nullable|date|after_or_equal:plano_inicio',
            'observacoes' => 'nullable|string',
            'responsavel_nome' => 'nullable|string|max:255',
            'responsavel_cpf' => 'nullable|string|max:14',
            'responsavel_telefone' => 'nullable|string|max:20',
        ]);

        $validated['tenant_id'] = Auth::user()->tenant_id;
        $validated = $this->normalizePlanData($validated);

        // Processamento de Foto de Perfil
        if ($request->hasFile('foto_perfil_file')) {
            $path = $request->file('foto_perfil_file')->store('fotos_pacientes', 'public');
            $validated['foto_perfil'] = $path;
        } elseif ($request->filled('foto_perfil_base64')) {
            $base64 = $request->input('foto_perfil_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $data = substr($base64, strpos($base64, ',') + 1);
                $type = strtolower($type[1]);
                if (in_array($type, ['png', 'jpg', 'jpeg', 'webp'])) {
                    $data = base64_decode($data);
                    $filename = 'fotos_pacientes/' . uniqid() . '.' . $type;
                    \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $data);
                    $validated['foto_perfil'] = $filename;
                }
            }
        }

        Paciente::create($validated);

        return redirect()->route('pacientes.index')->with('success', 'Paciente cadastrado com sucesso!');
    }

    public function import(Request $request)
    {
        $request->validate([
            'arquivo' => 'required|file|max:10240',
        ]);

        $file = $request->file('arquivo');
        $extension = strtolower($file->getClientOriginalExtension());

        $imported = 0;
        $tenantId = Auth::user()->tenant_id;

        if (in_array($extension, ['csv', 'txt'])) {
            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                // Detectar delimitador
                $firstLine = fgets($handle);
                rewind($handle);
                $delimiter = strpos($firstLine, ';') !== false ? ';' : ',';

                $headers = fgetcsv($handle, 2000, $delimiter);
                if ($headers) {
                    $headers = array_map(fn($h) => strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', 'ç', 'ã', 'á', 'é', 'í', 'ó', 'ú'], ['_', 'c', 'a', 'a', 'e', 'i', 'o', 'u'], $h)))), $headers);

                    while (($row = fgetcsv($handle, 2000, $delimiter)) !== false) {
                        if (count($row) < 2) continue;
                        $data = array_combine(array_slice($headers, 0, count($row)), $row);
                        
                        $nome = $data['nome'] ?? $data['paciente'] ?? $data['name'] ?? null;
                        $celular = $data['celular'] ?? $data['telefone'] ?? $data['phone'] ?? $data['whatsapp'] ?? null;
                        
                        if ($nome && $celular) {
                            Paciente::create([
                                'tenant_id' => $tenantId,
                                'nome' => trim($nome),
                                'celular' => trim($celular),
                                'cpf' => !empty($data['cpf']) ? trim($data['cpf']) : null,
                                'email' => !empty($data['email']) ? trim($data['email']) : null,
                                'observacoes' => !empty($data['observacoes']) ? trim($data['observacoes']) : null,
                                'modalidade_atendimento' => 'avulso',
                            ]);
                            $imported++;
                        }
                    }
                }
                fclose($handle);
            }
        }

        return redirect()->route('pacientes.index')->with('success', $imported > 0 ? "{$imported} pacientes importados com sucesso!" : "Arquivo processado com sucesso!");
    }

    public function update(Request $request, Paciente $paciente)
    {
        $this->authorizeTenant($paciente);

        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'celular' => 'required|string|max:20',
            'cpf' => 'nullable|string|max:14',
            'email' => 'nullable|email|max:255',
            'data_nascimento' => 'nullable|date',
            'preferencia_lembrete' => 'nullable|in:whatsapp,sms,email',
            'modalidade_atendimento' => ['required', Rule::in(['avulso', 'plano'])],
            'plano_id' => [
                'nullable',
                'required_if:modalidade_atendimento,plano',
                Rule::exists('planos', 'id')->where(fn ($query) => $query->where('tenant_id', Auth::user()->tenant_id)->where('ativo', true)),
            ],
            'plano_inicio' => 'nullable|date',
            'plano_fim' => 'nullable|date|after_or_equal:plano_inicio',
            'observacoes' => 'nullable|string',
            'responsavel_nome' => 'nullable|string|max:255',
            'responsavel_cpf' => 'nullable|string|max:14',
            'responsavel_telefone' => 'nullable|string|max:20',
        ]);

        $validated = $this->normalizePlanData($validated);

        // Processamento de Foto de Perfil
        if ($request->hasFile('foto_perfil_file')) {
            // Se houver foto antiga, podemos remover, mas não é obrigatório
            if ($paciente->foto_perfil) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($paciente->foto_perfil);
            }
            $path = $request->file('foto_perfil_file')->store('fotos_pacientes', 'public');
            $validated['foto_perfil'] = $path;
        } elseif ($request->filled('foto_perfil_base64')) {
            if ($paciente->foto_perfil) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($paciente->foto_perfil);
            }
            $base64 = $request->input('foto_perfil_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
                $data = substr($base64, strpos($base64, ',') + 1);
                $type = strtolower($type[1]);
                if (in_array($type, ['png', 'jpg', 'jpeg', 'webp'])) {
                    $data = base64_decode($data);
                    $filename = 'fotos_pacientes/' . uniqid() . '.' . $type;
                    \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $data);
                    $validated['foto_perfil'] = $filename;
                }
            }
        }

        $paciente->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Paciente atualizado com sucesso!',
                'paciente' => $paciente->fresh()
            ]);
        }

        return redirect()->route('pacientes.index')->with('success', 'Paciente atualizado com sucesso!');
    }

    public function show(Paciente $paciente)
    {
        $this->authorizeTenant($paciente);

        $paciente->load([
            'consultas' => fn ($q) => $q->with(['profissional', 'tipoConsulta', 'atendimentoRegistro'])->latest('data_hora'),
            'transacoes' => fn ($q) => $q->latest(),
            'plano',
            'anexosClinicos',
            'documentosClinicos',
            'doencas',
            'medicamentosPaciente',
        ]);

        // Última consulta com registro clínico para pegar o odontograma
        $lastRegistration = $paciente->consultas
            ->filter(fn($c) => $c->atendimentoRegistro !== null)
            ->first()?->atendimentoRegistro;

        // Resumo financeiro
        $paid = (float) $paciente->transacoes->where('tipo', 'entrada')->where('status', 'pago')->sum('valor');
        $pending = (float) $paciente->transacoes->where('tipo', 'entrada')->where('status', 'pendente')->sum('valor');
        $financialSummary = [
            'paid' => 'R$ ' . number_format($paid, 2, ',', '.'),
            'pending' => 'R$ ' . number_format($pending, 2, ',', '.'),
            'paid_raw' => $paid,
            'pending_raw' => $pending,
            'total' => 'R$ ' . number_format($paid + $pending, 2, ',', '.'),
            'coverage' => ($paid + $pending) > 0 ? (int) round(($paid / ($paid + $pending)) * 100) : 0,
        ];

        $planos = \App\Models\Plano::where('tenant_id', Auth::user()->tenant_id)
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();

        $profissionais = \App\Models\User::where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('name')
            ->get();

        $consultaTipos = \App\Models\ConsultaTipo::where('tenant_id', Auth::user()->tenant_id)
            ->orderBy('nome')
            ->get();

        return view('pacientes.show', compact('paciente', 'lastRegistration', 'financialSummary', 'planos', 'profissionais', 'consultaTipos'));
    }

    public function storeEvolucao(Request $request, Paciente $paciente)
    {
        $this->authorizeTenant($paciente);

        $validated = $request->validate([
            'data_hora' => 'required',
            'tipo_consulta_id' => 'nullable',
            'profissional_id' => 'nullable',
            'notas_clinicas' => 'required|string',
            'tipo_registro' => 'nullable|string',
            'anexos.*' => 'nullable|file|max:10240',
        ]);

        $tenantId = Auth::user()->tenant_id;
        $profissionalId = !empty($validated['profissional_id']) ? $validated['profissional_id'] : Auth::id();

        $tipoConsultaId = !empty($validated['tipo_consulta_id']) ? $validated['tipo_consulta_id'] : null;
        if (!$tipoConsultaId) {
            $primeiroTipo = \App\Models\ConsultaTipo::where('tenant_id', $tenantId)->first();
            $tipoConsultaId = $primeiroTipo?->id;
        }

        // Criar ou associar Consulta
        $consulta = \App\Models\Consulta::create([
            'tenant_id' => $tenantId,
            'paciente_id' => $paciente->id,
            'profissional_id' => $profissionalId,
            'tipo_consulta_id' => $tipoConsultaId,
            'data_hora' => \Carbon\Carbon::parse($validated['data_hora']),
            'status' => 'concluido',
            'observacoes' => $validated['tipo_registro'] ?? 'Evolução clínica',
        ]);

        // Criar AtendimentoRegistro
        $registro = \App\Models\AtendimentoRegistro::create([
            'tenant_id' => $tenantId,
            'consulta_id' => $consulta->id,
            'paciente_id' => $paciente->id,
            'profissional_id' => $profissionalId,
            'notas_clinicas' => $validated['notas_clinicas'],
            'conduta_realizada' => $validated['notas_clinicas'],
            'status' => 'finalizado',
            'finalizado_em' => \Carbon\Carbon::parse($validated['data_hora']),
        ]);

        // Upload de anexos se houver
        if ($request->hasFile('anexos')) {
            foreach ($request->file('anexos') as $file) {
                $path = $file->store('anexos_clinicos/' . $tenantId, 'public');
                \App\Models\AnexoClinico::create([
                    'tenant_id' => $tenantId,
                    'consulta_id' => $consulta->id,
                    'paciente_id' => $paciente->id,
                    'nome_original' => $file->getClientOriginalName(),
                    'caminho' => $path,
                    'tamanho_bytes' => $file->getSize(),
                    'tipo_mime' => $file->getMimeType(),
                    'categoria' => 'outros',
                ]);
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Evolução clínica registrada com sucesso!',
                'consulta_id' => $consulta->id,
            ]);
        }

        return redirect()->route('pacientes.show', $paciente)->with('success', 'Evolução clínica registrada com sucesso!');
    }

    public function destroy(Paciente $paciente)
    {
        $this->authorizeTenant($paciente);

        $paciente->delete();

        return redirect()->route('pacientes.index')->with('success', 'Paciente removido com sucesso!');
    }

    public function search(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $search = $request->get('q');

        if (empty($search)) {
            return response()->json([]);
        }

        $patients = Paciente::where('tenant_id', $tenantId)
            ->with('plano:id,nome,valor,recorrencia')
            ->where(function ($query) use ($search) {
                $query->where('nome', 'like', "%{$search}%")
                    ->orWhere('celular', 'like', "%{$search}%");
            })
            ->orderBy('nome')
            ->limit(20)
            ->get(['id', 'nome', 'celular', 'modalidade_atendimento', 'plano_id'])
            ->map(function (Paciente $patient) {
                $hasPlan = $patient->modalidade_atendimento === 'plano' && $patient->plano;

                return [
                    'id' => $patient->id,
                    'nome' => $patient->nome,
                    'celular' => $patient->celular,
                    'modalidade_atendimento' => $hasPlan ? 'plano' : 'avulso',
                    'plano_nome' => $patient->plano?->nome,
                    'cobranca_label' => $hasPlan ? 'Plano ' . $patient->plano->nome : 'Particular / avulso',
                ];
            });

        return response()->json($patients);
    }

    private function calculateTrend($current, $previous)
    {
        if ($previous <= 0) {
            return $current > 0 
                ? ['class' => 'positive', 'icon' => 'fa-arrow-up', 'label' => '+100%']
                : ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
        }

        $change = (($current - $previous) / $previous) * 100;

        if (abs($change) < 0.5) {
            return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
        }

        return [
            'class' => $change > 0 ? 'positive' : 'negative',
            'icon' => $change > 0 ? 'fa-arrow-up' : 'fa-arrow-down',
            'label' => ($change > 0 ? '+' : '-') . abs((int) round($change)) . '%',
        ];
    }

    private function authorizeTenant(Paciente $paciente)
    {
        if ($paciente->tenant_id !== Auth::user()->tenant_id) {
            abort(403);
        }
    }

    private function normalizePlanData(array $validated): array
    {
        if (($validated['modalidade_atendimento'] ?? 'avulso') !== 'plano') {
            $validated['modalidade_atendimento'] = 'avulso';
            $validated['plano_id'] = null;
            $validated['plano_inicio'] = null;
            $validated['plano_fim'] = null;
        }

        return $validated;
    }
}
