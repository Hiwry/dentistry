<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmação de Agendamento</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f6f9fc;
            margin: 0;
            padding: 0;
            color: #1a202c;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .card {
            background-color: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 32px;
            border: 1px solid #e2e8f0;
        }
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .logo {
            font-size: 24px;
            font-weight: 800;
            color: #18b8be;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .greeting {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 16px;
            color: #163566;
        }
        .text {
            font-size: 15px;
            line-height: 1.6;
            color: #4a5568;
            margin-bottom: 24px;
        }
        .details-box {
            background-color: #f7fafc;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #edf2f7;
            margin-bottom: 28px;
        }
        .details-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
        }
        .details-row:last-child {
            margin-bottom: 0;
        }
        .details-label {
            color: #718096;
            font-weight: 600;
        }
        .details-value {
            color: #1a202c;
            font-weight: 700;
            text-align: right;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 24px;
        }
        .btn {
            display: block;
            text-align: center;
            padding: 14px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 15px;
            text-decoration: none;
            transition: background-color 0.2s;
        }
        .btn-confirm {
            background-color: #10b981;
            color: #ffffff;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.15);
        }
        .btn-confirm:hover {
            background-color: #059669;
        }
        .btn-cancel {
            background-color: #f3f4f6;
            color: #ef4444;
            border: 1px solid #e5e7eb;
        }
        .btn-cancel:hover {
            background-color: #e5e7eb;
        }
        .footer {
            text-align: center;
            font-size: 12px;
            color: #a0aec0;
            margin-top: 24px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <a href="#" class="logo">
                    🦷 {{ $consulta->tenant->nome ?? 'Dentistry' }}
                </a>
            </div>
            
            <div class="greeting">Olá, {{ $consulta->paciente->nome }}!</div>
            
            <div class="text">
                Sua consulta foi agendada na nossa clínica. Por favor, confirme seu agendamento utilizando as opções abaixo para garantir seu horário.
            </div>
            
            <div class="details-box">
                <div class="details-row">
                    <span class="details-label">Dentista</span>
                    <span class="details-value">{{ $consulta->profissional->name ?? $consulta->dentista->name ?? 'Profissional' }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Data</span>
                    <span class="details-value">{{ $consulta->data_hora->translatedFormat('d \d\e F \d\e Y') }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Horário</span>
                    <span class="details-value">{{ $consulta->data_hora->format('H:i') }}</span>
                </div>
                @if($consulta->tipoConsulta)
                <div class="details-row">
                    <span class="details-label">Atendimento</span>
                    <span class="details-value">{{ $consulta->tipoConsulta->nome }}</span>
                </div>
                @endif
            </div>
            
            <div class="actions">
                <a href="{{ route('agenda.confirmacao', ['token' => $consulta->token_confirmacao, 'acao' => 'confirmar']) }}" class="btn btn-confirm">
                    Confirmar Presença
                </a>
                <a href="{{ route('agenda.confirmacao', ['token' => $consulta->token_confirmacao, 'acao' => 'cancelar']) }}" class="btn btn-cancel">
                    Não Poderei Comparecer
                </a>
            </div>
            
            <div class="text" style="font-size: 13px; text-align: center; margin-bottom: 0;">
                Se precisar reagendar ou tiver alguma dúvida, por favor responda a esta mensagem ou entre em contato direto conosco.
            </div>
        </div>
        
        <div class="footer">
            &copy; {{ date('Y') }} {{ $consulta->tenant->nome ?? 'Dentistry' }}. Todos os direitos reservados.
        </div>
    </div>
</body>
</html>
