<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PreencherAnamneseRequest;
use App\Http\Requests\Api\StoreAnamneseRequest;
use App\Http\Requests\Api\UpdateAnamneseRequest;
use App\Models\Anamnese;
use App\Models\Paciente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnamneseController extends Controller
{
    use RespondsWithApiResponse;

    public function store(StoreAnamneseRequest $request): JsonResponse
    {
        $anamnese = Anamnese::create([
            'tenant_id' => $request->user()->tenant_id,
            'token_publico' => Anamnese::gerarTokenPublico(),
            ...$request->validated(),
        ]);

        return $this->success([
            'anamnese' => $anamnese,
            'link_publico' => url('/anamnese/' . $anamnese->token_publico),
        ], 'Anamnese criada com sucesso.', 201);
    }

    public function show(Request $request, int $paciente_id): JsonResponse
    {
        $paciente = Paciente::doTenant($request->user()->tenant_id)->find($paciente_id);

        if (!$paciente) {
            return $this->failure('Paciente não encontrado.', 404);
        }

        $anamnese = Anamnese::doTenant($request->user()->tenant_id)
            ->where('paciente_id', $paciente->id)
            ->latest()
            ->first();

        return $this->success([
            'paciente' => $paciente,
            'anamnese' => $anamnese,
        ], 'Anamnese encontrada.');
    }

    public function update(UpdateAnamneseRequest $request, int $id): JsonResponse
    {
        $anamnese = Anamnese::doTenant($request->user()->tenant_id)->find($id);

        if (!$anamnese) {
            return $this->failure('Anamnese não encontrada.', 404);
        }

        $anamnese->update($request->validated());

        return $this->success([
            'anamnese' => $anamnese,
        ], 'Anamnese atualizada com sucesso.');
    }

    public function preencher(PreencherAnamneseRequest $request, string $token): JsonResponse
    {
        $anamnese = Anamnese::where('token_publico', $token)->first();

        if (!$anamnese) {
            return $this->failure('Link de anamnese inválido.', 404);
        }

        $anamnese->update([
            ...$request->validated(),
            'preenchida_em' => now(),
        ]);

        return $this->success([
            'anamnese' => $anamnese,
        ], 'Anamnese preenchida com sucesso.');
    }
}
