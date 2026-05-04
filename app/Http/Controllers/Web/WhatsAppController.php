<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Consulta;
use App\Services\EvolutionApiService;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WhatsAppController extends Controller
{
    protected EvolutionApiService $whatsapp;

    public function __construct(EvolutionApiService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    public function sendOrientations(Request $request, Consulta $consulta)
    {
        $tenant = Auth::user()->tenant;
        $paciente = $consulta->paciente;
        $registro = $consulta->atendimentoRegistro;

        if (!$paciente->telefone) {
            return response()->json(['success' => false, 'message' => 'Paciente sem telefone cadastrado.']);
        }

        $service = $this->whatsapp->forTenant($tenant);
        if (!$service->isConfigured()) {
            return response()->json(['success' => false, 'message' => 'WhatsApp não configurado para esta clínica.']);
        }

        $orientacoes = $registro->orientacoes_paciente ?? 'Nenhuma orientação específica registrada.';
        
        $message = "🦷 *Orientações Pós-Atendimento*\n\n";
        $message .= "Olá {$paciente->nome}!\n\n";
        $message .= "Aqui estão as orientações do seu atendimento hoje:\n";
        $message .= "_{$orientacoes}_\n\n";
        
        if ($registro->retorno_recomendado) {
            $message .= "📅 *Retorno recomendado:* {$registro->retorno_recomendado}\n";
        }

        $message .= "\nQualquer dúvida, estamos à disposição! 😊";

        $result = $service->sendTextMessage($paciente->telefone, $message);

        if ($result['success'] ?? false) {
            AuditLog::registrar('envio_whatsapp', 'WhatsAppMessage', $consulta->id, [
                'paciente_id' => $paciente->id,
                'detalhes' => "Orientações enviadas via WhatsApp para consulta #{$consulta->id}"
            ]);
        }

        return response()->json($result);
    }

    public function sendSummary(Request $request, Consulta $consulta)
    {
        $tenant = Auth::user()->tenant;
        $paciente = $consulta->paciente;
        $registro = $consulta->atendimentoRegistro;

        if (!$paciente->telefone) {
            return response()->json(['success' => false, 'message' => 'Paciente sem telefone cadastrado.']);
        }

        $service = $this->whatsapp->forTenant($tenant);
        
        $message = "📄 *Resumo do Atendimento*\n\n";
        $message .= "Olá {$paciente->nome}!\n\n";
        $message .= "Resumo da sua consulta em {$consulta->data->format('d/m/Y')}:\n";
        $message .= "*Queixa:* {$registro->queixa_principal}\n";
        $message .= "*Conduta:* {$registro->conduta_realizada}\n\n";
        $message .= "Obrigado pela confiança! 🦷";

        $result = $service->sendTextMessage($paciente->telefone, $message);

        if ($result['success'] ?? false) {
            AuditLog::registrar('envio_whatsapp', 'WhatsAppMessage', $consulta->id, [
                'paciente_id' => $paciente->id,
                'detalhes' => "Resumo enviado via WhatsApp para consulta #{$consulta->id}"
            ]);
        }

        return response()->json($result);
    }

    public function sendNps(Request $request, Consulta $consulta)
    {
        $tenant = Auth::user()->tenant;
        $paciente = $consulta->paciente;

        if (!$paciente->telefone) {
            return response()->json(['success' => false, 'message' => 'Paciente sem telefone.']);
        }

        $service = $this->whatsapp->forTenant($tenant);
        
        $message = "⭐ *Sua opinião é muito importante!*\n\n";
        $message .= "Olá {$paciente->nome}!\n\n";
        $message .= "Obrigado por escolher a " . ($tenant->nome ?? 'nossa clínica') . " para o seu atendimento hoje.\n\n";
        $message .= "Como você avalia sua experiência conosco de 0 a 10?\n";
        $message .= "Clique no link para responder rapidinho:\n";
        $message .= "https://pesquisa.hiwry.com/nps/" . base64_encode($consulta->id) . "\n\n";
        $message .= "Sua resposta nos ajuda a melhorar cada vez mais! 🙏";

        $result = $service->sendTextMessage($paciente->telefone, $message);

        if ($result['success'] ?? false) {
            AuditLog::registrar('envio_whatsapp', 'WhatsAppMessage', $consulta->id, [
                'paciente_id' => $paciente->id,
                'detalhes' => "NPS solicitado via WhatsApp para consulta #{$consulta->id}"
            ]);
        }

        return response()->json($result);
    }
}
