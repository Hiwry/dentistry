<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Consulta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DisponibilidadeController extends Controller
{
    use RespondsWithApiResponse;

    public function slots(Request $request, int $dentista, string $data): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $dia = Carbon::parse($data)->startOfDay();
        $inicioExpediente = $dia->copy()->setTime(8, 0);
        $fimExpediente = $dia->copy()->setTime(18, 0);

        $ocupadas = Consulta::doTenant($tenantId)
            ->dodia($dia)
            ->whereNotIn('status', ['cancelado', 'cancelada'])
            ->where(function ($query) use ($dentista) {
                $query->where('dentista_id', $dentista)
                    ->orWhere('profissional_id', $dentista);
            })
            ->get(['data_hora', 'duracao_minutos'])
            ->map(function (Consulta $consulta) {
                $inicio = Carbon::parse($consulta->data_hora);

                return [
                    'inicio' => $inicio,
                    'fim' => $inicio->copy()->addMinutes((int) ($consulta->duracao_minutos ?: 60)),
                ];
            });

        $slots = [];
        for ($slot = $inicioExpediente->copy(); $slot->lt($fimExpediente); $slot->addMinutes(30)) {
            $slotFim = $slot->copy()->addMinutes(30);
            $estaLivre = !$ocupadas->contains(fn (array $ocupado) => $slot->lt($ocupado['fim']) && $slotFim->gt($ocupado['inicio']));

            if ($estaLivre) {
                $slots[] = $slot->format('H:i');
            }
        }

        return $this->success([
            'dentista_id' => $dentista,
            'data' => $dia->toDateString(),
            'slots' => $slots,
        ], 'Horários disponíveis listados com sucesso.');
    }
}
