<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditProntuarioAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Somente logar acessos bem-sucedidos a rotas específicas de prontuário/atendimento
        if ($response->getStatusCode() === 200 && $request->isMethod('GET')) {
            $routeName = $request->route()?->getName();
            
            if (in_array($routeName, ['atendimento.index', 'pacientes.show'])) {
                $entidadeId = null;
                $pacienteId = null;

                if ($routeName === 'atendimento.index') {
                    $entidadeId = $request->query('consulta_id') ?: $request->query('consulta');
                } elseif ($routeName === 'pacientes.show') {
                    $pacienteId = $request->route('paciente')?->id;
                    $entidadeId = $pacienteId;
                }

                AuditLog::registrar('acesso', $routeName === 'atendimento.index' ? 'atendimento' : 'paciente', $entidadeId, [
                    'paciente_id' => $pacienteId,
                    'detalhes' => "Visualização do prontuário eletrônico via {$routeName}. " . 
                                 ($routeName === 'atendimento.index' ? "Consulta ID: {$entidadeId}" : "Paciente ID: {$entidadeId}")
                ]);
            }
        }

        return $response;
    }
}
