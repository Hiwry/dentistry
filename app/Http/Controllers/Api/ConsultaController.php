<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreConsultaRequest;
use App\Http\Requests\Api\UpdateConsultaRequest;
use App\Models\Consulta;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ConsultaController extends Controller
{
    use RespondsWithApiResponse;

    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        $query = Consulta::doTenant($tenantId)
            ->with(['paciente', 'dentista', 'profissional', 'tipoConsulta'])
            ->orderBy('data_hora');

        if ($request->filled('dentista_id')) {
            $dentistaId = (int) $request->query('dentista_id');
            $query->where(function ($q) use ($dentistaId) {
                $q->where('dentista_id', $dentistaId)
                    ->orWhere('profissional_id', $dentistaId);
            });
        }

        if ($request->filled('data')) {
            $query->dodia($request->query('data'));
        }

        return $this->success([
            'consultas' => $query->paginate(50),
        ], 'Consultas listadas com sucesso.');
    }

    public function store(StoreConsultaRequest $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $validated = $request->validated();
        $inicio = Carbon::parse($validated['data_hora']);
        $duracao = (int) ($validated['duracao_minutos'] ?? 60);

        if ($this->temConflito($tenantId, (int) $validated['dentista_id'], $validated['cadeira'] ?? null, $inicio, $duracao)) {
            return $this->failure('Já existe consulta no mesmo horário para este dentista ou cadeira.', 422);
        }

        $consulta = Consulta::create([
            'tenant_id' => $tenantId,
            'profissional_id' => $validated['dentista_id'],
            'duracao_minutos' => $duracao,
            'status' => 'agendado',
            'origem' => 'sistema',
            ...$validated,
        ]);

        $consulta->load(['paciente', 'dentista', 'profissional']);

        return $this->success([
            'consulta' => $consulta,
        ], 'Consulta agendada com sucesso.', 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $consulta = Consulta::doTenant($request->user()->tenant_id)
            ->with(['paciente', 'dentista', 'profissional', 'tipoConsulta'])
            ->find($id);

        if (!$consulta) {
            return $this->failure('Consulta não encontrada.', 404);
        }

        return $this->success([
            'consulta' => $consulta,
        ], 'Consulta encontrada.');
    }

    public function update(UpdateConsultaRequest $request, int $id): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $consulta = Consulta::doTenant($tenantId)->find($id);

        if (!$consulta) {
            return $this->failure('Consulta não encontrada.', 404);
        }

        $validated = $request->validated();
        $dentistaId = (int) ($validated['dentista_id'] ?? $consulta->dentista_id ?? $consulta->profissional_id);
        $inicio = Carbon::parse($validated['data_hora'] ?? $consulta->data_hora);
        $duracao = (int) ($validated['duracao_minutos'] ?? $consulta->duracao_minutos ?? 60);
        $cadeira = array_key_exists('cadeira', $validated) ? $validated['cadeira'] : $consulta->cadeira;

        if (($request->hasAny(['dentista_id', 'data_hora', 'duracao_minutos', 'cadeira'])) &&
            $this->temConflito($tenantId, $dentistaId, $cadeira, $inicio, $duracao, $consulta->id)) {
            return $this->failure('Já existe consulta no mesmo horário para este dentista ou cadeira.', 422);
        }

        if (isset($validated['dentista_id'])) {
            $validated['profissional_id'] = $validated['dentista_id'];
        }

        $consulta->update($validated);
        $consulta->load(['paciente', 'dentista', 'profissional']);

        return $this->success([
            'consulta' => $consulta,
        ], 'Consulta atualizada com sucesso.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $consulta = Consulta::doTenant($request->user()->tenant_id)->find($id);

        if (!$consulta) {
            return $this->failure('Consulta não encontrada.', 404);
        }

        $consulta->delete();

        return $this->success([], 'Consulta removida com sucesso.');
    }

    public function dentistas(Request $request): JsonResponse
    {
        $dentistas = User::where('tenant_id', $request->user()->tenant_id)
            ->whereIn('role', ['dentista', 'admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return $this->success([
            'dentistas' => $dentistas,
        ], 'Dentistas listados com sucesso.');
    }

    private function temConflito(int $tenantId, int $dentistaId, ?string $cadeira, Carbon $inicio, int $duracao, ?int $ignorarId = null): bool
    {
        $fim = $inicio->copy()->addMinutes($duracao);

        $consultas = Consulta::doTenant($tenantId)
            ->dodia($inicio)
            ->whereNotIn('status', ['cancelado', 'cancelada'])
            ->when($ignorarId, fn ($query) => $query->where('id', '!=', $ignorarId))
            ->where(function ($query) use ($dentistaId, $cadeira) {
                $query->where('dentista_id', $dentistaId)
                    ->orWhere('profissional_id', $dentistaId);

                if ($cadeira) {
                    $query->orWhere('cadeira', $cadeira);
                }
            })
            ->get(['id', 'data_hora', 'duracao_minutos']);

        return $consultas->contains(function (Consulta $consulta) use ($inicio, $fim) {
            $consultaInicio = Carbon::parse($consulta->data_hora);
            $consultaFim = $consultaInicio->copy()->addMinutes((int) ($consulta->duracao_minutos ?: 60));

            return $consultaInicio->lt($fim) && $consultaFim->gt($inicio);
        });
    }
}
