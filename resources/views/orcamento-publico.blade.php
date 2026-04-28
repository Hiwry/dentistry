<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plano de tratamento #{{ $orcamento->id }}</title>
    <style>
        :root {
            --ink: #10233f;
            --muted: #61708a;
            --line: #dbe3ef;
            --soft-line: #edf2f7;
            --surface: #ffffff;
            --canvas: #f6f8fb;
            --teal: #0faaa6;
            --teal-dark: #0b827f;
            --blue: #2563eb;
            --amber: #f59e0b;
            --success: #16a34a;
            --danger: #dc2626;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--ink);
            background:
                linear-gradient(180deg, #eef7f8 0, #f6f8fb 310px),
                var(--canvas);
        }

        button, input {
            font: inherit;
        }

        .page {
            width: min(1120px, calc(100% - 32px));
            margin: 0 auto;
            padding: 28px 0 36px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            background: #e4fbfa;
            border: 1px solid #bdeceb;
            color: var(--teal-dark);
            flex-shrink: 0;
        }

        .brand-mark svg {
            width: 23px;
            height: 23px;
        }

        .brand-title {
            display: grid;
            gap: 2px;
            min-width: 0;
        }

        .brand-title strong {
            font-size: 15px;
        }

        .brand-title span,
        .status-pill {
            color: var(--muted);
            font-size: 13px;
        }

        .status-pill {
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 7px 10px;
            background: rgba(255, 255, 255, 0.7);
            white-space: nowrap;
        }

        .proposal {
            display: grid;
            grid-template-columns: minmax(0, 1.16fr) 360px;
            gap: 20px;
            align-items: stretch;
            margin-bottom: 20px;
        }

        .hero,
        .summary-panel,
        .section,
        .choice-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: 0 14px 36px rgba(37, 56, 88, 0.08);
        }

        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 230px;
            gap: 20px;
            padding: 28px;
            overflow: hidden;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
            color: var(--teal-dark);
            background: #e6fbf8;
            border: 1px solid #bdece8;
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0;
        }

        h1 {
            margin: 16px 0 10px;
            font-size: clamp(30px, 5vw, 52px);
            line-height: 1.02;
            letter-spacing: 0;
        }

        .lead {
            margin: 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.65;
            max-width: 660px;
        }

        .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 22px;
        }

        .meta-chip {
            border: 1px solid var(--soft-line);
            border-radius: 999px;
            padding: 8px 11px;
            color: #34445f;
            background: #f9fbfd;
            font-size: 13px;
            font-weight: 700;
        }

        .tooth-visual {
            align-self: center;
            display: grid;
            justify-items: center;
            gap: 14px;
            padding: 18px;
            border: 1px solid var(--soft-line);
            border-radius: 8px;
            background: #f9fcfd;
        }

        .tooth-visual-row {
            display: flex;
            align-items: end;
            gap: 10px;
        }

        .tooth-visual img {
            height: 82px;
            width: auto;
            opacity: 0.72;
            filter: brightness(0) saturate(100%) invert(49%) sepia(9%) saturate(682%) hue-rotate(179deg);
        }

        .tooth-visual span {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            text-align: center;
        }

        .summary-panel {
            padding: 22px;
            display: grid;
            align-content: space-between;
            gap: 18px;
        }

        .summary-label {
            color: var(--muted);
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0;
        }

        .summary-total {
            margin-top: 6px;
            font-size: 42px;
            line-height: 1;
            font-weight: 850;
            color: var(--ink);
        }

        .summary-list {
            display: grid;
            gap: 10px;
        }

        .summary-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            color: var(--muted);
            font-size: 14px;
            border-top: 1px solid var(--soft-line);
            padding-top: 10px;
        }

        .summary-line strong {
            color: var(--ink);
            text-align: right;
        }

        .summary-actions {
            display: grid;
            gap: 10px;
        }

        .btn {
            border: 1px solid var(--blue);
            background: var(--blue);
            color: #fff;
            border-radius: 8px;
            min-height: 44px;
            padding: 10px 14px;
            cursor: pointer;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: transform 0.16s, box-shadow 0.16s, background 0.16s;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px rgba(37, 99, 235, 0.22);
        }

        .btn:disabled {
            cursor: not-allowed;
            opacity: 0.62;
            transform: none;
            box-shadow: none;
        }

        .btn-secondary {
            background: #fff;
            color: var(--blue);
        }

        .btn-teal {
            border-color: var(--teal);
            background: var(--teal);
        }

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 380px;
            gap: 20px;
            align-items: start;
        }

        .section {
            padding: 22px;
            margin-bottom: 20px;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: start;
            gap: 16px;
            margin-bottom: 16px;
        }

        h2 {
            margin: 0;
            font-size: 20px;
            letter-spacing: 0;
        }

        .section-note {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.5;
        }

        .treatment-list {
            display: grid;
            gap: 10px;
        }

        .treatment-item {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 76px 112px;
            gap: 12px;
            align-items: center;
            border: 1px solid var(--soft-line);
            border-radius: 8px;
            padding: 13px 14px;
            background: #fcfdff;
        }

        .treatment-title {
            font-weight: 800;
        }

        .treatment-sub {
            color: var(--muted);
            font-size: 13px;
            margin-top: 3px;
        }

        .price {
            text-align: right;
            font-weight: 850;
        }

        .qty {
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
            text-align: center;
        }

        .payment-box {
            display: grid;
            gap: 14px;
        }

        .cpf-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 10px;
        }

        .input {
            width: 100%;
            min-height: 44px;
            border: 1px solid #cfd8e6;
            border-radius: 8px;
            padding: 0 13px;
            color: var(--ink);
            background: #fff;
            outline: none;
        }

        .input:focus {
            border-color: var(--teal);
            box-shadow: 0 0 0 3px rgba(15, 170, 166, 0.12);
        }

        .status {
            min-height: 20px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.45;
        }

        .status.error {
            color: var(--danger);
            font-weight: 700;
        }

        .status.success {
            color: var(--success);
            font-weight: 800;
        }

        .options {
            display: grid;
            gap: 10px;
        }

        .choice-card {
            box-shadow: none;
            padding: 16px;
            display: grid;
            gap: 14px;
            background: #fff;
        }

        .choice-card.best {
            border-color: rgba(15, 170, 166, 0.55);
            background: #f5fffd;
        }

        .choice-top {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: start;
        }

        .choice-title {
            display: grid;
            gap: 2px;
        }

        .choice-title strong {
            font-size: 18px;
        }

        .choice-title span,
        .choice-meta {
            color: var(--muted);
            font-size: 13px;
        }

        .choice-price {
            text-align: right;
        }

        .choice-price strong {
            display: block;
            font-size: 22px;
        }

        .choice-price span {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        .badge {
            display: inline-flex;
            width: fit-content;
            border-radius: 999px;
            background: #fff7ed;
            color: #b45309;
            border: 1px solid #fed7aa;
            padding: 5px 8px;
            font-size: 12px;
            font-weight: 850;
        }

        .cash-box {
            display: grid;
            gap: 13px;
        }

        .cash-total {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
            border: 1px solid var(--soft-line);
            border-radius: 8px;
            background: #fcfdff;
            padding: 14px;
        }

        .cash-total span {
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
        }

        .cash-total strong {
            font-size: 22px;
        }

        .security-list {
            display: grid;
            gap: 10px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.45;
        }

        .security-item {
            display: flex;
            gap: 9px;
            align-items: flex-start;
        }

        .security-item svg {
            width: 17px;
            height: 17px;
            color: var(--teal);
            flex-shrink: 0;
            margin-top: 1px;
        }

        @media (max-width: 940px) {
            .proposal,
            .hero,
            .content-grid {
                grid-template-columns: 1fr;
            }

            .tooth-visual {
                justify-items: start;
            }
        }

        @media (max-width: 640px) {
            .page {
                width: min(100% - 20px, 1120px);
                padding-top: 16px;
            }

            .topbar,
            .section-head,
            .choice-top,
            .cash-total {
                flex-direction: column;
                align-items: stretch;
            }

            .hero,
            .summary-panel,
            .section {
                padding: 18px;
            }

            .cpf-row,
            .treatment-item {
                grid-template-columns: 1fr;
            }

            .qty,
            .price,
            .choice-price {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <main class="page">
        <header class="topbar">
            <div class="brand">
                <div class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 3c2.4-2 6.5-.7 7.2 2.3.7 3.2-1.4 5.7-2 8.8-.5 2.5-.7 5.9-2.6 5.9-1.4 0-1.5-2.8-2.6-2.8S10.8 20 9.4 20c-1.9 0-2.1-3.4-2.6-5.9-.6-3.1-2.7-5.6-2-8.8C5.5 2.3 9.6 1 12 3Z" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="brand-title">
                    <strong>{{ $orcamento->tenant->nome ?? 'Clínica odontológica' }}</strong>
                    <span>Proposta digital segura</span>
                </div>
            </div>
            <div class="status-pill">Válido até {{ $orcamento->validade->format('d/m/Y') }}</div>
        </header>

        <section class="proposal">
            <div class="hero">
                <div>
                    <div class="eyebrow">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Plano de tratamento
                    </div>
                    <h1>{{ $orcamento->paciente->nome }}, seu orçamento está pronto.</h1>
                    <p class="lead">
                        Revise o tratamento indicado, escolha a forma de pagamento e confirme quando estiver confortável para seguir.
                    </p>
                    <div class="hero-meta">
                        <span class="meta-chip">Orçamento #{{ $orcamento->id }}</span>
                        @if($orcamento->dentista)
                            <span class="meta-chip">{{ $orcamento->dentista->name }}</span>
                        @endif
                        <span class="meta-chip">{{ count($orcamento->itens ?? []) }} item(ns)</span>
                    </div>
                </div>
                <div class="tooth-visual" aria-hidden="true">
                    <div class="tooth-visual-row">
                        <img src="{{ asset('img/dentes/11.svg') }}" alt="">
                        <img src="{{ asset('img/dentes/21.svg') }}" alt="">
                        <img src="{{ asset('img/dentes/36.svg') }}" alt="">
                    </div>
                    <span>Cuidado planejado com clareza antes do aceite</span>
                </div>
            </div>

            <aside class="summary-panel">
                <div>
                    <div class="summary-label">Total do tratamento</div>
                    <div class="summary-total">R$ {{ number_format((float) $orcamento->valor_final, 2, ',', '.') }}</div>
                </div>
                <div class="summary-list">
                    <div class="summary-line">
                        <span>Subtotal</span>
                        <strong>R$ {{ number_format((float) $orcamento->valor_total, 2, ',', '.') }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Desconto aplicado</span>
                        <strong>R$ {{ number_format((float) $orcamento->desconto, 2, ',', '.') }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Status</span>
                        <strong>{{ ucfirst($orcamento->status) }}</strong>
                    </div>
                </div>
                <div class="summary-actions">
                    <button class="btn btn-teal" type="button" id="goPayment">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 5v14M5 12h14" stroke-linecap="round"/>
                        </svg>
                        Ver formas de pagamento
                    </button>
                    <button class="btn btn-secondary" type="button" id="acceptCashTop">
                        Aceitar à vista
                    </button>
                </div>
            </aside>
        </section>

        <section class="content-grid">
            <div>
                <section class="section">
                    <div class="section-head">
                        <div>
                            <h2>Tratamento recomendado</h2>
                            <p class="section-note">Itens enviados pela clínica para o seu plano atual.</p>
                        </div>
                    </div>
                    <div class="treatment-list">
                        @foreach($orcamento->itens as $item)
                            <div class="treatment-item">
                                <div>
                                    <div class="treatment-title">{{ $item['descricao'] ?? '-' }}</div>
                                    <div class="treatment-sub">Unitário: R$ {{ number_format((float) ($item['valor_unitario'] ?? 0), 2, ',', '.') }}</div>
                                </div>
                                <div class="qty">{{ $item['quantidade'] ?? 1 }} un.</div>
                                <div class="price">R$ {{ number_format((float) ($item['valor_total'] ?? 0), 2, ',', '.') }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>

                @if($orcamento->observacoes)
                    <section class="section">
                        <div class="section-head">
                            <div>
                                <h2>Observações da clínica</h2>
                                <p class="section-note">{{ $orcamento->observacoes }}</p>
                            </div>
                        </div>
                    </section>
                @endif
            </div>

            <aside id="payment" class="payment-box">
                <section class="section">
                    <div class="section-head">
                        <div>
                            <h2>Parcelar o tratamento</h2>
                            <p class="section-note">Informe o CPF para consultar opções disponíveis.</p>
                        </div>
                    </div>
                    <div class="cpf-row">
                        <input id="cpf" class="input" type="text" inputmode="numeric" autocomplete="off" placeholder="CPF">
                        <button class="btn" type="button" id="simulate">
                            Simular
                        </button>
                    </div>
                    <div id="simulationStatus" class="status" aria-live="polite"></div>
                    <div id="options" class="options"></div>
                </section>

                <section class="section">
                    <div class="section-head">
                        <div>
                            <h2>Pagar à vista</h2>
                            <p class="section-note">Confirme o orçamento para gerar as parcelas no financeiro da clínica.</p>
                        </div>
                    </div>
                    <div class="cash-box">
                        <div class="cash-total">
                            <span>Total à vista</span>
                            <strong>R$ {{ number_format((float) $orcamento->valor_final, 2, ',', '.') }}</strong>
                        </div>
                        <button class="btn btn-secondary" type="button" id="acceptCash">Aceitar orçamento</button>
                        <div id="acceptStatus" class="status" aria-live="polite"></div>
                    </div>
                </section>

                <section class="section">
                    <div class="security-list">
                        <div class="security-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Os dados são usados apenas para simular a opção de pagamento escolhida.</span>
                        </div>
                        <div class="security-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" stroke-linejoin="round"/>
                            </svg>
                            <span>Você só confirma o tratamento depois de revisar valores e condições.</span>
                        </div>
                    </div>
                </section>
            </aside>
        </section>
    </main>

    <script>
        const endpoints = {
            simulate: @json(route('orcamento.financiamento.simular', $orcamento->token_aceite)),
            contract: @json(route('orcamento.financiamento.contratar', $orcamento->token_aceite)),
            accept: @json(route('orcamento.aceitar', $orcamento->token_aceite)),
        };

        const money = new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });

        const cpfInput = document.getElementById('cpf');
        const simulateButton = document.getElementById('simulate');
        const optionsContainer = document.getElementById('options');
        const simulationStatus = document.getElementById('simulationStatus');
        const acceptStatus = document.getElementById('acceptStatus');
        const acceptCash = document.getElementById('acceptCash');
        const acceptCashTop = document.getElementById('acceptCashTop');

        async function fetchJson(url, options = {}) {
            const response = await fetch(url, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    ...(options.headers || {}),
                },
            });
            const contentType = response.headers.get('content-type') || '';
            const data = contentType.includes('application/json')
                ? await response.json()
                : { success: false, message: 'O servidor retornou uma resposta inesperada.' };

            if (!response.ok) {
                throw new Error(data.message || 'Não foi possível concluir a solicitação.');
            }

            return data;
        }

        function setStatus(element, message, type = '') {
            element.textContent = message || '';
            element.className = `status ${type}`.trim();
        }

        function cleanCpf(value) {
            return String(value || '').replace(/\D/g, '');
        }

        cpfInput.addEventListener('input', () => {
            const digits = cleanCpf(cpfInput.value).slice(0, 11);
            cpfInput.value = digits
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        });

        document.getElementById('goPayment').addEventListener('click', () => {
            document.getElementById('payment').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        simulateButton.addEventListener('click', async () => {
            const cpf = cleanCpf(cpfInput.value);
            optionsContainer.innerHTML = '';

            if (cpf.length !== 11) {
                setStatus(simulationStatus, 'Informe um CPF com 11 dígitos para simular.', 'error');
                cpfInput.focus();
                return;
            }

            simulateButton.disabled = true;
            setStatus(simulationStatus, 'Consultando opções de parcelamento...');

            try {
                const url = new URL(endpoints.simulate);
                url.searchParams.set('cpf', cpf);
                const data = await fetchJson(url.toString());
                const options = data.data?.opcoes || [];
                renderOptions(options, cpf);
                setStatus(simulationStatus, options.length ? 'Escolha uma das opções abaixo.' : (data.message || 'Sem opções disponíveis.'), options.length ? 'success' : '');
            } catch (error) {
                setStatus(simulationStatus, error.message, 'error');
            } finally {
                simulateButton.disabled = false;
            }
        });

        function renderOptions(options, cpf) {
            optionsContainer.innerHTML = options.map((option, index) => {
                const total = Number(option.valor_total || (Number(option.valor_parcela || 0) * Number(option.parcelas || 1)));
                const best = index === 0 ? ' best' : '';
                const badge = index === 0 ? '<span class="badge">Menor prazo</span>' : '';

                return `
                    <article class="choice-card${best}">
                        <div class="choice-top">
                            <div class="choice-title">
                                ${badge}
                                <strong>${option.parcelas}x</strong>
                                <span>Total estimado: ${money.format(total)}</span>
                            </div>
                            <div class="choice-price">
                                <strong>${money.format(Number(option.valor_parcela || 0))}</strong>
                                <span>por parcela</span>
                            </div>
                        </div>
                        <div class="choice-meta">Juros de ${Number(option.taxa_juros || 0).toFixed(2)}% ao mês.</div>
                        <button class="btn btn-teal" type="button" data-index="${index}">
                            Escolher plano
                        </button>
                    </article>
                `;
            }).join('');

            optionsContainer.querySelectorAll('[data-index]').forEach(button => {
                button.addEventListener('click', () => contratar(options[Number(button.dataset.index)], cpf, button));
            });
        }

        async function contratar(opcao, cpf, button) {
            button.disabled = true;
            setStatus(simulationStatus, 'Gerando contrato do financiamento...');

            try {
                const data = await fetchJson(endpoints.contract, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ cpf, opcao_escolhida: opcao })
                });

                setStatus(simulationStatus, data.message || 'Contrato criado.', 'success');

                if (data.data?.link_assinatura) {
                    window.location.href = data.data.link_assinatura;
                }
            } catch (error) {
                setStatus(simulationStatus, error.message, 'error');
                button.disabled = false;
            }
        }

        async function aceitarAvista() {
            acceptCash.disabled = true;
            acceptCashTop.disabled = true;
            setStatus(acceptStatus, 'Processando aceite...');

            try {
                const data = await fetchJson(endpoints.accept, { method: 'POST' });
                setStatus(acceptStatus, data.message || 'Orçamento aceito com sucesso.', 'success');
            } catch (error) {
                setStatus(acceptStatus, error.message, 'error');
                acceptCash.disabled = false;
                acceptCashTop.disabled = false;
            }
        }

        acceptCash.addEventListener('click', aceitarAvista);
        acceptCashTop.addEventListener('click', aceitarAvista);
    </script>
</body>
</html>
