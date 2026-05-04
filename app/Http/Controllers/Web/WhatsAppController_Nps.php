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

        return response()->json($result);
    }
