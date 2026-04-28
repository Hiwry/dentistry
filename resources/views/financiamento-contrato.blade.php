<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financiamento gerado</title>
    <style>
        :root {
            --ink: #10233f;
            --muted: #64748b;
            --line: #dbe3ef;
            --surface: #ffffff;
            --canvas: #f6f8fb;
            --teal: #0faaa6;
            --blue: #2563eb;
            --success: #16a34a;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                linear-gradient(180deg, #eef7f8 0, #f6f8fb 340px),
                var(--canvas);
        }

        .page {
            width: min(760px, 100%);
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: 0 20px 50px rgba(37, 56, 88, 0.1);
            overflow: hidden;
        }

        .hero {
            display: grid;
            gap: 18px;
            padding: 34px;
            border-bottom: 1px solid var(--line);
        }

        .check {
            width: 54px;
            height: 54px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--success);
        }

        .check svg {
            width: 30px;
            height: 30px;
        }

        h1 {
            margin: 0;
            font-size: clamp(28px, 5vw, 42px);
            line-height: 1.08;
            letter-spacing: 0;
        }

        .lead {
            margin: 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.6;
        }

        .details {
            display: grid;
            gap: 0;
            padding: 0 34px 28px;
        }

        .line {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            border-bottom: 1px solid #edf2f7;
            padding: 16px 0;
            color: var(--muted);
        }

        .line strong {
            color: var(--ink);
            text-align: right;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            padding: 0 34px 34px;
        }

        .btn {
            min-height: 44px;
            border-radius: 8px;
            border: 1px solid var(--blue);
            background: var(--blue);
            color: #fff;
            padding: 10px 14px;
            text-decoration: none;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-secondary {
            color: var(--blue);
            background: #fff;
        }

        @media (max-width: 560px) {
            body { padding: 12px; }
            .hero,
            .details,
            .actions {
                padding-left: 20px;
                padding-right: 20px;
            }

            .line {
                flex-direction: column;
                gap: 4px;
            }

            .line strong {
                text-align: left;
            }

            .actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="hero">
            <div class="check" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                    <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div>
                <h1>Plano escolhido com sucesso.</h1>
                <p class="lead">
                    A solicitação de financiamento foi registrada. A clínica já pode acompanhar o contrato e orientar os próximos passos.
                </p>
            </div>
        </section>

        <section class="details">
            <div class="line">
                <span>Paciente</span>
                <strong>{{ $financiamento->paciente->nome ?? $financiamento->orcamento?->paciente?->nome ?? '-' }}</strong>
            </div>
            <div class="line">
                <span>Contrato</span>
                <strong>{{ $financiamento->contrato_id_parceiro }}</strong>
            </div>
            <div class="line">
                <span>Valor financiado</span>
                <strong>R$ {{ number_format((float) $financiamento->valor_financiado, 2, ',', '.') }}</strong>
            </div>
            <div class="line">
                <span>Plano</span>
                <strong>{{ $financiamento->parcelas }}x de R$ {{ number_format((float) $financiamento->valor_parcela, 2, ',', '.') }}</strong>
            </div>
            <div class="line">
                <span>Status</span>
                <strong>{{ str_replace('_', ' ', ucfirst($financiamento->status)) }}</strong>
            </div>
        </section>

        <div class="actions">
            @if($financiamento->orcamento?->token_aceite)
                <a class="btn btn-secondary" href="{{ route('orcamento.publico', $financiamento->orcamento->token_aceite) }}">Voltar ao orçamento</a>
            @endif
            <a class="btn" href="tel:{{ preg_replace('/\D/', '', $financiamento->tenant->telefone ?? '') }}">Falar com a clínica</a>
        </div>
    </main>
</body>
</html>
