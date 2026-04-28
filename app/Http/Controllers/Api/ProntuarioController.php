<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProntuarioRequest;
use App\Http\Requests\Api\UpdateProntuarioRequest;
use App\Http\Requests\Api\UploadImagemProntuarioRequest;
use App\Models\ImagemProntuario;
use App\Models\Paciente;
use App\Models\Prontuario;
use App\Services\IAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProntuarioController extends Controller
{
    use RespondsWithApiResponse;

    public function index(Request $request, int $paciente_id): JsonResponse
    {
        $paciente = Paciente::doTenant($request->user()->tenant_id)->find($paciente_id);

        if (!$paciente) {
            return $this->failure('Paciente não encontrado.', 404);
        }

        $prontuarios = Prontuario::doTenant($request->user()->tenant_id)
            ->where('paciente_id', $paciente->id)
            ->with(['consulta', 'imagens'])
            ->latest()
            ->get();

        return $this->success([
            'paciente' => $paciente,
            'prontuarios' => $prontuarios,
        ], 'Prontuários listados com sucesso.');
    }

    public function store(StoreProntuarioRequest $request): JsonResponse
    {
        $prontuario = Prontuario::create([
            'tenant_id' => $request->user()->tenant_id,
            'dentes' => [],
            ...$request->validated(),
        ]);

        $prontuario->load(['paciente', 'consulta']);

        return $this->success([
            'prontuario' => $prontuario,
        ], 'Prontuário criado com sucesso.', 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $prontuario = Prontuario::doTenant($request->user()->tenant_id)
            ->with(['paciente.anamnese', 'consulta', 'imagens'])
            ->find($id);

        if (!$prontuario) {
            return $this->failure('Prontuário não encontrado.', 404);
        }

        return $this->success([
            'prontuario' => $prontuario,
        ], 'Prontuário encontrado.');
    }

    public function update(UpdateProntuarioRequest $request, int $id): JsonResponse
    {
        $prontuario = Prontuario::doTenant($request->user()->tenant_id)->find($id);

        if (!$prontuario) {
            return $this->failure('Prontuário não encontrado.', 404);
        }

        $validated = $request->validated();

        if (array_key_exists('dentes', $validated)) {
            $validated['dentes'] = array_replace_recursive($prontuario->dentes ?? [], $validated['dentes'] ?? []);
        }

        $prontuario->update($validated);
        $prontuario->load(['paciente.anamnese', 'consulta', 'imagens']);

        return $this->success([
            'prontuario' => $prontuario,
        ], 'Prontuário atualizado com sucesso.');
    }

    public function uploadImagem(UploadImagemProntuarioRequest $request, int $id): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $prontuario = Prontuario::doTenant($tenantId)->find($id);

        if (!$prontuario) {
            return $this->failure('Prontuário não encontrado.', 404);
        }

        $arquivo = $request->file('imagem');
        $caminho = $arquivo->store("prontuarios/{$tenantId}", 'public');

        $imagem = ImagemProntuario::create([
            'tenant_id' => $tenantId,
            'prontuario_id' => $prontuario->id,
            'paciente_id' => $prontuario->paciente_id,
            'nome_original' => $arquivo->getClientOriginalName(),
            'caminho' => $caminho,
            'tipo' => $request->validated('tipo'),
        ]);

        return $this->success([
            'imagem' => $imagem,
            'url' => asset('storage/' . $caminho),
        ], 'Imagem enviada com sucesso.', 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $prontuario = Prontuario::doTenant($request->user()->tenant_id)->find($id);

        if (!$prontuario) {
            return $this->failure('Prontuário não encontrado.', 404);
        }

        $prontuario->delete();

        return $this->success([], 'Prontuário removido com sucesso.');
    }

    public function sugestoesIa(Request $request, IAService $iaService, int $paciente_id): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $paciente = Paciente::doTenant($tenantId)->find($paciente_id);

        if (!$paciente) {
            return $this->failure('Paciente não encontrado.', 404);
        }

        try {
            $sugestoes = Cache::remember(
                "ia:sugestoes:tenant:{$tenantId}:paciente:{$paciente->id}",
                now()->addDay(),
                fn () => $iaService->analisarPaciente($paciente)
            );
        } catch (\Throwable $exception) {
            return $this->failure('Não foi possível gerar sugestões clínicas neste momento.', 502, [
                'erro' => $exception->getMessage(),
            ]);
        }

        return $this->success([
            'sugestoes' => $sugestoes,
        ], 'Sugestões clínicas listadas com sucesso.');
    }
}
