@php
    $quadrantes = [
        'Q1' => [
            'titulo' => '1º Quadrante',
            'nome' => 'Superior Direito',
            'dentes' => ['18', '17', '16', '15', '14', '13', '12', '11'],
        ],
        'Q2' => [
            'titulo' => '2º Quadrante',
            'nome' => 'Superior Esquerdo',
            'dentes' => ['21', '22', '23', '24', '25', '26', '27', '28'],
        ],
        'Q4' => [
            'titulo' => '4º Quadrante',
            'nome' => 'Inferior Direito',
            'dentes' => ['48', '47', '46', '45', '44', '43', '42', '41'],
        ],
        'Q3' => [
            'titulo' => '3º Quadrante',
            'nome' => 'Inferior Esquerdo',
            'dentes' => ['31', '32', '33', '34', '35', '36', '37', '38'],
        ],
    ];
    $odontogramData = $prontuario->dentes ?? [];
    $conditionToTone = [
        'carie' => 'treatment',
        'restauracao' => 'treatment',
        'extracao' => 'follow-up',
        'implante' => 'follow-up',
    ];
    $normalizeCondition = static function (?string $condition): string {
        $condition = mb_strtolower((string) $condition);

        return strtr($condition, [
            'á' => 'a',
            'à' => 'a',
            'ã' => 'a',
            'â' => 'a',
            'é' => 'e',
            'ê' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ô' => 'o',
            'õ' => 'o',
            'ú' => 'u',
            'ç' => 'c',
        ]);
    };
    $toothTone = static function (string $number) use ($odontogramData, $conditionToTone, $normalizeCondition): ?string {
        $data = $odontogramData[$number] ?? [];

        if (!empty($data['tone'])) {
            return $data['tone'];
        }

        $condition = $normalizeCondition($data['condicao'] ?? null);

        return $conditionToTone[$condition] ?? null;
    };
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Odontograma - {{ $prontuario->paciente->nome }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #111827;
            background: #f3f4f6;
        }
        .page {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 320px;
            min-height: 100vh;
        }
        .main {
            padding: 24px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px;
        }
        h1 {
            margin: 0;
            font-size: 24px;
            letter-spacing: 0;
        }
        .patient {
            color: #4b5563;
            margin-top: 4px;
            font-size: 14px;
        }
        .toolbar {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            border: 1px solid #d1d5db;
            background: #fff;
            color: #111827;
            border-radius: 6px;
            padding: 9px 12px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-primary {
            border-color: #2563eb;
            background: #2563eb;
            color: #fff;
        }
        .odontogram-wrap {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            overflow: auto;
        }
        .odontogram-board {
            min-width: 860px;
            padding: 8px 0 4px;
        }
        .odontogram-quadrantes {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .arcada {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .quadrante {
            border: 1px solid #d8e2f0;
            border-radius: 14px;
            padding: 14px;
            background: #ffffff;
        }
        .quadrante-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 6px;
        }
        .quadrante-titulo {
            font-weight: 700;
            color: #1f3f68;
            font-size: 14px;
        }
        .quadrante-nome {
            font-size: 12px;
            color: #71839b;
        }
        .lista-dentes {
            display: flex;
            justify-content: center;
            align-items: end;
            gap: 8px;
            flex-wrap: nowrap;
        }
        .dente-btn {
            border: none;
            background: transparent;
            cursor: pointer;
            padding: 4px;
            border-radius: 10px;
            transition: 0.2s;
            text-align: center;
        }
        .dente-btn:hover {
            background: #eef8fa;
        }
        .tooth-item {
            width: 44px;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            padding: 4px 2px;
            border-radius: 10px;
            border: 2px solid transparent;
            transition: all 0.2s ease;
            box-sizing: border-box;
            background: transparent;
        }
        .tooth-item:hover {
            background: #f8fafc;
        }
        .tooth-item.selected, .tooth-item.selecionado {
            border: 2px dashed #f59e0b !important;
            background: rgba(245, 158, 11, 0.05) !important;
            border-radius: 10px;
        }
        .tooth-top-pin {
            height: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            width: 100%;
        }
        .top-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }
        .pin-line-wrapper {
            position: absolute;
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }
        .upper-arch .pin-line-wrapper { top: 0; }
        .lower-arch .pin-line-wrapper { bottom: 0; }
        .pin-dot-head { width: 8px; height: 8px; border-radius: 50%; background: #10b981; }
        .pin-vertical-stem { width: 2px; height: 18px; background: #10b981; }
        .tooth-button { background: transparent; border: none; padding: 0; cursor: pointer; position: relative; }
        .tooth-image-wrap { position: relative; width: 42px; height: 68px; display: flex; align-items: center; justify-content: center; }
        .tooth-figure { max-width: 38px; max-height: 64px; width: auto; height: auto; display: block; position: relative; z-index: 1; opacity: 0.85; }
        .tooth-figure path, .tooth-figure .fil0 { fill: #64748b !important; stroke: none !important; }
        .tooth-faces-svg { position: absolute; z-index: 6; width: 20px; height: 20px; pointer-events: none; opacity: 1; filter: drop-shadow(0 1px 2px rgba(0,0,0,0.12)); }
        .upper-arch .tooth-faces-svg { bottom: 2px; left: 50%; transform: translateX(-50%); }
        .lower-arch .tooth-faces-svg { top: 2px; left: 50%; transform: translateX(-50%); }
        .tooth-face-polygon { stroke: transparent; stroke-width: 1px; fill: transparent; transition: fill 0.15s ease, stroke 0.15s ease; }
        .tooth-face-polygon[data-filled="true"] { stroke: rgba(0, 0, 0, 0.25); }
        .tooth-extraction-x { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 7; pointer-events: none; display: none; }
        .tooth-item.is-extracted .tooth-extraction-x,
        .tooth-button.extracted .tooth-extraction-x,
        .tooth-item.cond-extracao .tooth-extraction-x,
        .tooth-item.cond-ausente .tooth-extraction-x { display: block; }
        .tooth-number { color: #1e293b; font-size: 12px; font-weight: 800; line-height: 1; margin-top: 4px; }
        .tooth-status-dots { display: flex; gap: 3px; align-items: center; justify-content: center; min-height: 8px; margin-top: 3px; }
        .status-dot-item { width: 5px; height: 5px; border-radius: 50%; display: inline-block; }
        .record-legend {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 10px;
        }
        .legend-items { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .legend-item-dot { display: flex; align-items: center; gap: 6px; font-size: 0.8rem; font-weight: 700; color: #475569; }
        .legend-item-dot::before { content: ''; width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .legend-item-dot.obs::before { background: #14b8a6; }
        .legend-item-dot.treat::before { background: #3b82f6; }
        .legend-item-dot.progress::before { background: #8b5cf6; }
        .legend-item-dot.done::before { background: #10b981; }
        .legend-item-dot.followup::before { background: #f59e0b; }
        .legend-item-dot.urgent::before { background: #ef4444; }
        .legend-extracted-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; background: #fef2f2; border: 1px solid #fca5a5; color: #dc2626; font-size: 0.78rem; font-weight: 700; cursor: pointer; }
            justify-content: start;
            align-items: center;
            gap: 56px;
            color: #64748b;
            font-size: 13px;
            font-weight: 700;
            margin-top: 18px;
        }
        .record-legend span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .record-legend span::before {
            content: '';
            width: 10px;
            height: 10px;
            border-radius: 999px;
        }
        .side {
            border-left: 1px solid #e5e7eb;
            background: #fff;
            padding: 18px;
            overflow-y: auto;
        }
        .panel {
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 16px;
            margin-bottom: 16px;
        }
        .panel h2 {
            font-size: 16px;
            margin: 0 0 12px;
        }
        .suggestion {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 10px;
        }
        .badge {
            display: inline-block;
            border-radius: 999px;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            padding: 2px 8px;
            margin-bottom: 6px;
        }
        .urg-alta { background: #dc2626; }
        .urg-media { background: #f97316; }
        .urg-baixa { background: #16a34a; }
        .tooltip {
            position: fixed;
            display: none;
            width: 260px;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.16);
            padding: 12px;
            z-index: 30;
        }
        .tooltip h3 {
            margin: 0 0 10px;
            font-size: 15px;
        }
        .field {
            margin-bottom: 10px;
        }
        .field label {
            display: block;
            font-size: 12px;
            color: #4b5563;
            margin-bottom: 4px;
        }
        select, input {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 8px;
        }
        .budget-item {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            font-size: 13px;
            border-bottom: 1px solid #f3f4f6;
            padding: 8px 0;
        }
        @media (max-width: 980px) {
            .page { grid-template-columns: 1fr; }
            .side { border-left: 0; border-top: 1px solid #e5e7eb; }
        }
    </style>
</head>
<body>
    <div class="page">
        <main class="main">
            <div class="header">
                <div>
                    <h1>Odontograma</h1>
                    <div class="patient">{{ $prontuario->paciente->nome }} · Prontuário #{{ $prontuario->id }}</div>
                </div>
                <div class="toolbar">
                    <button class="btn" type="button" id="resetSelection">Limpar seleção</button>
                    <button class="btn btn-primary" type="button" id="saveOdontogram">Salvar</button>
                </div>
            </div>
            <div class="odontogram-wrap">
                <div class="odontogram-board" id="odontogram" role="img" aria-label="Odontograma FDI">
                    <div class="odontogram-quadrantes">
                        <!-- Arcada Superior -->
                        <div class="arcada">
                            <!-- Q1 - Superior Direito -->
                            <div class="quadrante">
                                <div class="quadrante-header">
                                    <span class="quadrante-titulo">{{ $quadrantes['Q1']['titulo'] }}</span>
                                    <span class="quadrante-nome">{{ $quadrantes['Q1']['nome'] }}</span>
                                </div>
                                <div class="lista-dentes">
                                    @foreach ($quadrantes['Q1']['dentes'] as $number)
                                        @php $tone = $toothTone($number); @endphp
                                        <button class="tooth-item dente-btn {{ $tone }}" type="button" data-tooth="{{ $number }}" data-dente="{{ $number }}" data-tone="{{ $tone }}" aria-label="Dente {{ $number }}">
                                            <span class="tooth-dot"></span>
                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $number])
                                            <span class="tooth-number dente-numero">{{ $number }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Q2 - Superior Esquerdo -->
                            <div class="quadrante">
                                <div class="quadrante-header">
                                    <span class="quadrante-titulo">{{ $quadrantes['Q2']['titulo'] }}</span>
                                    <span class="quadrante-nome">{{ $quadrantes['Q2']['nome'] }}</span>
                                </div>
                                <div class="lista-dentes">
                                    @foreach ($quadrantes['Q2']['dentes'] as $number)
                                        @php $tone = $toothTone($number); @endphp
                                        <button class="tooth-item dente-btn {{ $tone }}" type="button" data-tooth="{{ $number }}" data-dente="{{ $number }}" data-tone="{{ $tone }}" aria-label="Dente {{ $number }}">
                                            <span class="tooth-dot"></span>
                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $number])
                                            <span class="tooth-number dente-numero">{{ $number }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Arcada Inferior -->
                        <div class="arcada">
                            <!-- Q4 - Inferior Direito -->
                            <div class="quadrante">
                                <div class="quadrante-header">
                                    <span class="quadrante-titulo">{{ $quadrantes['Q4']['titulo'] }}</span>
                                    <span class="quadrante-nome">{{ $quadrantes['Q4']['nome'] }}</span>
                                </div>
                                <div class="lista-dentes">
                                    @foreach ($quadrantes['Q4']['dentes'] as $number)
                                        @php $tone = $toothTone($number); @endphp
                                        <button class="tooth-item dente-btn {{ $tone }}" type="button" data-tooth="{{ $number }}" data-dente="{{ $number }}" data-tone="{{ $tone }}" aria-label="Dente {{ $number }}">
                                            <span class="tooth-number dente-numero">{{ $number }}</span>
                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $number])
                                            <span class="tooth-dot"></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Q3 - Inferior Esquerdo -->
                            <div class="quadrante">
                                <div class="quadrante-header">
                                    <span class="quadrante-titulo">{{ $quadrantes['Q3']['titulo'] }}</span>
                                    <span class="quadrante-nome">{{ $quadrantes['Q3']['nome'] }}</span>
                                </div>
                                <div class="lista-dentes">
                                    @foreach ($quadrantes['Q3']['dentes'] as $number)
                                        @php $tone = $toothTone($number); @endphp
                                        <button class="tooth-item dente-btn {{ $tone }}" type="button" data-tooth="{{ $number }}" data-dente="{{ $number }}" data-tone="{{ $tone }}" aria-label="Dente {{ $number }}">
                                            <span class="tooth-number dente-numero">{{ $number }}</span>
                                            @include('atendimento.partials.tooth-svg', ['toothNumber' => $number])
                                            <span class="tooth-dot"></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="record-legend">
                        <span class="legend-observation">Observação</span>
                        <span class="legend-treatment">Tratamento</span>
                        <span class="legend-follow-up">Acompanhamento</span>
                    </div>
                </div>
            </div>
        </main>
        <aside class="side">
            <section class="panel">
                <h2>Sugestões clínicas</h2>
                <div id="suggestions">Carregando...</div>
            </section>
            <section class="panel">
                <h2>Orçamento</h2>
                <div id="budgetItems"></div>
                <button class="btn btn-primary" type="button" id="createBudget">Criar orçamento</button>
                <div id="budgetStatus" class="patient"></div>
            </section>
        </aside>
    </div>

    <div class="tooltip" id="toothTooltip">
        <h3 id="tooltipTitle">Dente</h3>
        <div class="field">
            <label>Face</label>
            <select id="faceSelect">
                <option value="vestibular">Vestibular</option>
                <option value="lingual">Lingual</option>
                <option value="mesial">Mesial</option>
                <option value="distal">Distal</option>
                <option value="oclusal">Oclusal</option>
            </select>
        </div>
        <div class="field">
            <label>Condição</label>
            <select id="conditionSelect">
                <option value="higido">Hígido</option>
                <option value="carie">Cárie</option>
                <option value="restauracao">Restauração</option>
                <option value="extracao">Extração</option>
                <option value="implante">Implante</option>
            </select>
        </div>
        <button class="btn btn-primary" type="button" id="applyCondition">Aplicar</button>
    </div>

    <script>
        const prontuarioId = @json($prontuario->id);
        const pacienteId = @json($prontuario->paciente_id);
        const dentistaId = @json(auth()->id());
        const initialTeeth = @json($prontuario->dentes ?? []);
        const apiBase = @json(url('/api'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const toothElements = document.querySelectorAll('.tooth-item');
        const colors = {
            higido: '#f9fafb',
            carie: '#e74c3c',
            restauracao: '#3498db',
            extracao: '#111827',
            implante: '#8b5cf6'
        };
        const conditionTones = {
            carie: 'treatment',
            restauracao: 'treatment',
            extracao: 'follow-up',
            implante: 'follow-up'
        };
        const state = JSON.parse(JSON.stringify(initialTeeth || {}));
        const budgetItems = [];
        let selected = { tooth: null, face: null };

        function normalizeCondition(condition) {
            return String(condition || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase();
        }

        function toneForData(data) {
            if (data?.tone) {
                return data.tone;
            }

            return conditionTones[normalizeCondition(data?.condicao)] || '';
        }

        function syncOdontogram() {
            toothElements.forEach(tooth => {
                const number = tooth.dataset.tooth;
                const data = state[number] || {};
                const tone = toneForData(data);

                tooth.classList.remove('observation', 'treatment', 'follow-up', 'selected', 'selecionado');
                tooth.dataset.tone = tone;

                if (tone) {
                    tooth.classList.add(tone);
                }
            });
        }

        toothElements.forEach(tooth => {
            tooth.addEventListener('click', event => {
                const data = state[tooth.dataset.tooth] || {};
                selected = {
                    tooth: tooth.dataset.tooth,
                    face: Array.isArray(data.faces) && data.faces.length ? data.faces[0] : 'oclusal'
                };
                toothElements.forEach(item => item.classList.remove('selected', 'selecionado'));
                tooth.classList.add('selected', 'selecionado');
                openTooltip(event.clientX, event.clientY);
            });
        });

        function openTooltip(x, y) {
            document.getElementById('tooltipTitle').textContent = `Dente ${selected.tooth}`;
            document.getElementById('faceSelect').value = selected.face;
            document.getElementById('conditionSelect').value = state[selected.tooth]?.condicao || 'higido';
            const tooltip = document.getElementById('toothTooltip');
            tooltip.style.left = `${Math.min(x + 10, window.innerWidth - 280)}px`;
            tooltip.style.top = `${Math.min(y + 10, window.innerHeight - 250)}px`;
            tooltip.style.display = 'block';
        }

        document.getElementById('applyCondition').addEventListener('click', () => {
            const tooth = selected.tooth;
            const face = document.getElementById('faceSelect').value;
            const condition = document.getElementById('conditionSelect').value;
            const current = state[tooth] || { faces: [] };

            if (!tooth) {
                return;
            }

            if (condition === 'higido') {
                delete state[tooth];
            } else {
                const faces = new Set(current.faces || []);
                faces.add(face);
                state[tooth] = {
                    faces: Array.from(faces),
                    condicao: condition,
                    tone: conditionTones[condition] || 'observation',
                    cor: colors[condition]
                };
            }

            document.getElementById('toothTooltip').style.display = 'none';
            syncOdontogram();
        });

        document.getElementById('resetSelection').addEventListener('click', () => {
            Object.keys(state).forEach(key => delete state[key]);
            syncOdontogram();
        });

        document.getElementById('saveOdontogram').addEventListener('click', async () => {
            await fetch(`${apiBase}/prontuarios/${prontuarioId}`, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ dentes: state })
            });
        });

        async function loadSuggestions() {
            const container = document.getElementById('suggestions');
            try {
                const response = await fetch(`${apiBase}/prontuarios/paciente/${pacienteId}/sugestoes-ia`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });
                const data = await response.json();
                const suggestions = data.data?.sugestoes || [];
                container.innerHTML = suggestions.length ? '' : '<div class="patient">Sem sugestões disponíveis.</div>';
                suggestions.forEach(suggestion => {
                    const urgency = (suggestion.urgencia || 'baixa').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
                    const el = document.createElement('div');
                    el.className = 'suggestion';
                    el.innerHTML = `
                        <span class="badge urg-${urgency}">${suggestion.urgencia || 'baixa'}</span>
                        <strong>${suggestion.tratamento || 'Tratamento'}</strong>
                        <p class="patient">${suggestion.justificativa || ''}</p>
                        <button class="btn" type="button">Adicionar ao orçamento</button>
                    `;
                    el.querySelector('button').addEventListener('click', () => addBudgetItem(suggestion.tratamento || 'Tratamento sugerido'));
                    container.appendChild(el);
                });
            } catch (error) {
                container.innerHTML = '<div class="patient">Sugestões indisponíveis.</div>';
            }
        }

        function addBudgetItem(descricao) {
            budgetItems.push({ descricao, quantidade: 1, valor_unitario: 0, valor_total: 0 });
            renderBudget();
        }

        function renderBudget() {
            const container = document.getElementById('budgetItems');
            container.innerHTML = budgetItems.map(item => `
                <div class="budget-item">
                    <span>${item.descricao}</span>
                    <span>R$ ${Number(item.valor_total).toFixed(2)}</span>
                </div>
            `).join('');
        }

        document.getElementById('createBudget').addEventListener('click', async () => {
            if (!budgetItems.length) return;
            const validade = new Date();
            validade.setDate(validade.getDate() + 30);
            const response = await fetch(`${apiBase}/orcamentos`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    paciente_id: pacienteId,
                    dentista_id: dentistaId,
                    itens: budgetItems,
                    validade: validade.toISOString().slice(0, 10)
                })
            });
            const data = await response.json();
            document.getElementById('budgetStatus').textContent = data.success ? 'Orçamento criado.' : (data.message || 'Erro ao criar orçamento.');
        });

        document.addEventListener('click', event => {
            if (!event.target.closest('#toothTooltip') && !event.target.closest('.tooth-item')) {
                document.getElementById('toothTooltip').style.display = 'none';
                toothElements.forEach(item => item.classList.remove('selected'));
            }
        });

        syncOdontogram();
        loadSuggestions();
    </script>
</body>
</html>
