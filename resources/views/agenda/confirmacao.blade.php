<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmação de Agendamento - Dentistry</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --accent: #18b8be;
            --accent-dark: #109aa7;
            --accent-soft: rgba(24, 184, 190, 0.08);
            --ink: #163566;
            --muted: #7187a5;
            --line: rgba(186, 204, 228, 0.4);
            --surface: rgba(255, 255, 255, 0.88);
            --surface-strong: #ffffff;
            --success: #10b981;
            --success-dark: #059669;
            --danger: #ef4444;
            --danger-dark: #dc2626;
            --shadow-card: 0 24px 54px rgba(87, 120, 162, 0.16);
            --shadow-button: 0 12px 24px rgba(24, 184, 190, 0.2);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            background: 
                radial-gradient(circle at top right, rgba(255, 255, 255, 0.9), transparent 30%),
                radial-gradient(circle at 10% 10%, rgba(189, 227, 255, 0.35), transparent 35%),
                linear-gradient(180deg, #f5fbff 0%, #eef7ff 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .confirmation-container {
            width: 100%;
            max-width: 500px;
            perspective: 1000px;
        }

        .confirmation-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 28px;
            box-shadow: var(--shadow-card);
            backdrop-filter: blur(16px);
            padding: 40px 32px;
            text-align: center;
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            transform-style: preserve-3d;
        }

        .brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--ink);
            font-weight: 800;
            font-size: 1.2rem;
            letter-spacing: -0.03em;
            margin-bottom: 32px;
        }

        .brand-logo i {
            color: var(--accent);
            font-size: 1.4rem;
        }

        .state-icon {
            width: 80px;
            height: 80px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            margin: 0 auto 24px;
            font-size: 2.2rem;
            animation: pulse-icon 2s infinite;
        }

        .state-icon.pending {
            background: var(--accent-soft);
            color: var(--accent);
        }

        .state-icon.confirmed {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            animation: scale-up 0.5s ease forwards;
        }

        .state-icon.cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            animation: scale-up 0.5s ease forwards;
        }

        h1 {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 12px;
            line-height: 1.25;
        }

        .subtitle {
            font-size: 0.95rem;
            color: var(--muted);
            line-height: 1.6;
            margin-bottom: 32px;
            padding: 0 10px;
        }

        .details-box {
            background: var(--surface-strong);
            border: 1px solid var(--line);
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 36px;
            text-align: left;
            box-shadow: 0 10px 20px rgba(87, 120, 162, 0.03);
        }

        .details-row {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px dashed var(--line);
        }

        .details-row:last-child {
            border-bottom: 0;
            padding-bottom: 4px;
        }

        .details-row:first-child {
            padding-top: 4px;
        }

        .details-row i {
            color: var(--muted);
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        .details-content {
            display: grid;
            gap: 3px;
        }

        .details-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
        }

        .details-value {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--ink);
        }

        .actions-form {
            display: grid;
            gap: 12px;
        }

        .btn {
            width: 100%;
            min-height: 52px;
            border-radius: 16px;
            border: 1px solid transparent;
            font-size: 0.96rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-confirm {
            background: linear-gradient(135deg, var(--accent) 0%, #1fb4c8 100%);
            color: #ffffff;
            box-shadow: var(--shadow-button);
        }

        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 32px rgba(24, 184, 190, 0.3);
        }

        .btn-cancel {
            background: transparent;
            border-color: var(--line);
            color: var(--muted);
        }

        .btn-cancel:hover {
            background: rgba(239, 68, 68, 0.05);
            border-color: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .success-box, .cancelled-box {
            display: none;
        }

        /* Helpers para animações */
        @keyframes pulse-icon {
            0% { box-shadow: 0 0 0 0 rgba(24, 184, 190, 0.2); }
            70% { box-shadow: 0 0 0 15px rgba(24, 184, 190, 0); }
            100% { box-shadow: 0 0 0 0 rgba(24, 184, 190, 0); }
        }

        @keyframes scale-up {
            0% { transform: scale(0.8); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        .fade-in {
            animation: scale-up 0.4s ease forwards;
        }

        .footer-note {
            margin-top: 32px;
            font-size: 0.8rem;
            color: var(--muted);
            line-height: 1.5;
        }

        .footer-note a {
            color: var(--accent-dark);
            text-decoration: none;
            font-weight: 700;
        }

        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-card">
            <!-- Logo -->
            <a href="#" class="brand-logo" aria-label="Logo Clínica">
                <i class="fas fa-tooth"></i>
                <span>{{ $consulta->tenant->nome ?? 'Dentistry' }}</span>
            </a>

            <!-- Bloco PENDENTE -->
            <div id="pendingBlock" style="display: {{ in_array($consulta->status, ['agendada', 'agendado', 'remarcada', 'pendente'], true) ? 'block' : 'none' }}">
                <div class="state-icon pending" aria-hidden="true">
                    <i class="far fa-calendar-check"></i>
                </div>
                <h1>Confirme sua Consulta</h1>
                <p class="subtitle">Olá, <strong>{{ $consulta->paciente->nome }}</strong>! Por favor, confirme seu comparecimento para o horário agendado abaixo.</p>

                <!-- Detalhes -->
                <div class="details-box">
                    <div class="details-row">
                        <i class="far fa-user-md" aria-hidden="true"></i>
                        <div class="details-content">
                            <span class="details-label">Profissional</span>
                            <span class="details-value">{{ $consulta->profissional->name ?? $consulta->dentista->name ?? 'Dentista' }}</span>
                        </div>
                    </div>
                    <div class="details-row">
                        <i class="far fa-calendar-alt" aria-hidden="true"></i>
                        <div class="details-content">
                            <span class="details-label">Data</span>
                            <span class="details-value">{{ $consulta->data_hora->translatedFormat('d \d\e F \d\e Y') }}</span>
                        </div>
                    </div>
                    <div class="details-row">
                        <i class="far fa-clock" aria-hidden="true"></i>
                        <div class="details-content">
                            <span class="details-label">Horário</span>
                            <span class="details-value">{{ $consulta->data_hora->format('H:i') }}</span>
                        </div>
                    </div>
                    @if($consulta->tipoConsulta)
                    <div class="details-row">
                        <i class="fas fa-notes-medical" aria-hidden="true"></i>
                        <div class="details-content">
                            <span class="details-label">Tratamento</span>
                            <span class="details-value">{{ $consulta->tipoConsulta->nome }}</span>
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Formulário de ações -->
                <div class="actions-form">
                    <button type="button" class="btn btn-confirm" id="btnConfirm" onclick="submitAction('confirmar')">
                        <span>Confirmar Presença</span>
                        <div class="spinner" id="spinnerConfirm"></div>
                    </button>
                    <button type="button" class="btn btn-cancel" id="btnCancel" onclick="submitAction('cancelar')">
                        <span>Não poderei comparecer</span>
                        <div class="spinner" id="spinnerCancel"></div>
                    </button>
                </div>
            </div>

            <!-- Bloco CONFIRMADO -->
            <div id="confirmedBlock" class="fade-in" style="display: {{ in_array($consulta->status, ['confirmada', 'confirmado'], true) ? 'block' : 'none' }}">
                <div class="state-icon confirmed" aria-hidden="true">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Presença Confirmada!</h1>
                <p class="subtitle">Obrigado por confirmar sua presença, <strong>{{ $consulta->paciente->nome }}</strong>! Seu horário está garantido em nossa agenda.</p>
                
                <div class="details-box">
                    <div style="text-align: center; font-weight: 700; color: var(--success); font-size: 1.05rem; margin-bottom: 12px;">
                        Esperamos por você!
                    </div>
                    <div style="font-size: 0.9rem; color: var(--muted); text-align: center;">
                        📅 {{ $consulta->data_hora->translatedFormat('d/m/Y \à\s H:i') }}
                    </div>
                </div>
            </div>

            <!-- Bloco CANCELADO -->
            <div id="cancelledBlock" class="fade-in" style="display: {{ in_array($consulta->status, ['cancelada', 'cancelado'], true) ? 'block' : 'none' }}">
                <div class="state-icon cancelled" aria-hidden="true">
                    <i class="fas fa-times-circle"></i>
                </div>
                <h1>Consulta Cancelada</h1>
                <p class="subtitle">O agendamento de <strong>{{ $consulta->paciente->nome }}</strong> foi desmarcado no nosso sistema.</p>
                
                <div class="details-box" style="text-align: center; border-color: rgba(239, 68, 68, 0.2);">
                    <div style="font-size: 0.9rem; color: var(--muted);">
                        Caso queira agendar uma nova consulta, entre em contato direto com a nossa equipe.
                    </div>
                </div>
            </div>

            <p class="footer-note">
                Dúvidas? Entre em contato pelo telefone/WhatsApp da clínica.<br>
                Clínica mantida por <a href="#">Dentistry System</a>.
            </p>
        </div>
    </div>

    <script>
        async function submitAction(action) {
            const btnConfirm = document.getElementById('btnConfirm');
            const btnCancel = document.getElementById('btnCancel');
            const spinnerConfirm = document.getElementById('spinnerConfirm');
            const spinnerCancel = document.getElementById('spinnerCancel');

            // Habilita loading
            if (action === 'confirmar') {
                spinnerConfirm.style.display = 'block';
                btnConfirm.querySelector('span').style.opacity = '0.5';
            } else {
                spinnerCancel.style.display = 'block';
                btnCancel.querySelector('span').style.opacity = '0.5';
            }

            btnConfirm.disabled = true;
            btnCancel.disabled = true;

            try {
                const response = await fetch(window.location.pathname, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ acao: action })
                });

                const data = await response.json();

                if (data.success) {
                    // Esconde o bloco de ação
                    document.getElementById('pendingBlock').style.display = 'none';

                    if (action === 'confirmar') {
                        document.getElementById('confirmedBlock').style.display = 'block';
                    } else {
                        document.getElementById('cancelledBlock').style.display = 'block';
                    }
                } else {
                    alert(data.message || 'Ocorreu um erro ao processar sua solicitação.');
                    resetButtons();
                }
            } catch (error) {
                console.error(error);
                alert('Erro de conexão. Por favor, tente novamente mais tarde.');
                resetButtons();
            }
        }

        function resetButtons() {
            const btnConfirm = document.getElementById('btnConfirm');
            const btnCancel = document.getElementById('btnCancel');
            
            btnConfirm.disabled = false;
            btnCancel.disabled = false;
            
            btnConfirm.querySelector('span').style.opacity = '1';
            btnCancel.querySelector('span').style.opacity = '1';
            
            document.getElementById('spinnerConfirm').style.display = 'none';
            document.getElementById('spinnerCancel').style.display = 'none';
        }
    </script>
</body>
</html>
