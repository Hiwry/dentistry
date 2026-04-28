<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAutomacaoRequest;
use App\Http\Requests\Api\UpdateAutomacaoRequest;
use App\Models\Automacao;
use App\Models\LogAutomacao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutomacaoController extends Controller
{
    use RespondsWithApiResponse;

    public function index(Request $request): JsonResponse
    {
        $automacoes = Automacao::doTenant($request->user()->tenant_id)
            ->orderBy('gatilho')
            ->orderBy('nome')
            ->get();

        return $this->success([
            'automacoes' => $automacoes,
        ], 'Automações listadas com sucesso.');
    }

    public function store(StoreAutomacaoRequest $request): JsonResponse
    {
        $automacao = Automacao::create([
            'tenant_id' => $request->user()->tenant_id,
            'delay_horas' => 0,
            'ativo' => true,
            ...$request->validated(),
        ]);

        return $this->success([
            'automacao' => $automacao,
        ], 'Automação criada com sucesso.', 201);
    }

    public function update(UpdateAutomacaoRequest $request, int $id): JsonResponse
    {
        $automacao = Automacao::doTenant($request->user()->tenant_id)->find($id);

        if (!$automacao) {
            return $this->failure('Automação não encontrada.', 404);
        }

        $automacao->update($request->validated());

        return $this->success([
            'automacao' => $automacao,
        ], 'Automação atualizada com sucesso.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $automacao = Automacao::doTenant($request->user()->tenant_id)->find($id);

        if (!$automacao) {
            return $this->failure('Automação não encontrada.', 404);
        }

        $automacao->delete();

        return $this->success([], 'Automação removida com sucesso.');
    }

    public function logs(Request $request): JsonResponse
    {
        $logs = LogAutomacao::doTenant($request->user()->tenant_id)
            ->with(['automacao', 'paciente'])
            ->latest('enviado_em')
            ->paginate(50);

        return $this->success([
            'logs' => $logs,
        ], 'Histórico de automações listado com sucesso.');
    }
}
