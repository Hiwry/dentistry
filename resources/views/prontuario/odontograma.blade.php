@php
    $upperTeethNumbers = ['18','17','16','15','14','13','12','11','21','22','23','24','25','26','27','28'];
    $lowerTeethNumbers = ['48','47','46','45','44','43','42','41','31','32','33','34','35','36','37','38'];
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
            display: grid;
            gap: 0;
            padding: 8px 0 4px;
        }
        .odontogram-row {
            display: grid;
            grid-template-columns: repeat(16, minmax(0, 1fr));
            gap: 0;
            align-items: end;
        }
        .odontogram-row.lower-arch {
            align-items: start;
        }
        .odontogram-midline {
            border-top: 1px dashed #cbd5e1;
            margin: 14px 0;
            width: 100%;
        }
        .tooth-item {
            appearance: none;
            border: 0;
            background: transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 7px;
            position: relative;
            cursor: pointer;
            padding: 4px 3px;
            border-radius: 8px;
            transition: background 0.2s, transform 0.2s;
        }
        .tooth-item:hover {
            background: rgba(37, 99, 235, 0.06);
            transform: translateY(-3px);
        }
        .tooth-item.selected {
            background: rgba(37, 99, 235, 0.1);
        }
        .tooth-figure {
            width: auto;
            height: 82px;
            display: block;
            margin: 0 auto;
            opacity: 0.7;
            filter: brightness(0) saturate(100%) invert(51%) sepia(9%) saturate(384%) hue-rotate(179deg);
            transition: filter 0.2s, opacity 0.2s, transform 0.2s;
        }
        .tooth-item:hover .tooth-figure,
        .tooth-item.selected .tooth-figure {
            opacity: 1;
            transform: scale(1.05);
        }
        .tooth-item.observation .tooth-figure {
            filter: brightness(0) saturate(100%) invert(56%) sepia(70%) saturate(464%) hue-rotate(137deg);
            opacity: 0.9;
        }
        .tooth-item.treatment .tooth-figure {
            filter: brightness(0) saturate(100%) invert(44%) sepia(85%) saturate(1637%) hue-rotate(205deg);
            opacity: 0.9;
        }
        .tooth-item.follow-up .tooth-figure {
            filter: brightness(0) saturate(100%) invert(62%) sepia(76%) saturate(1203%) hue-rotate(2deg);
            opacity: 0.9;
        }
        .tooth-number {
            color: #5f7696;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
        }
        .tooth-dot {
            position: absolute;
            top: 0;
            right: 8px;
            width: 9px;
            height: 9px;
            border-radius: 999px;
            display: none;
        }
        .lower-arch .tooth-dot {
            top: auto;
            bottom: 0;
        }
        .tooth-item.observation .tooth-dot,
        .tooth-item.treatment .tooth-dot,
        .tooth-item.follow-up .tooth-dot {
            display: block;
        }
        .tooth-item.observation .tooth-dot,
        .legend-observation::before {
            background: #18b8be;
        }
        .tooth-item.treatment .tooth-dot,
        .legend-treatment::before {
            background: #3b82f6;
        }
        .tooth-item.follow-up .tooth-dot,
        .legend-follow-up::before {
            background: #f59e0b;
        }
        .record-legend {
            display: grid;
            grid-template-columns: repeat(3, auto);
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
                    <div class="odontogram-row upper-arch">
                        @foreach ($upperTeethNumbers as $number)
                            @php $tone = $toothTone($number); @endphp
                            <button class="tooth-item {{ $tone }}" type="button" data-tooth="{{ $number }}" data-tone="{{ $tone }}" aria-label="Dente {{ $number }}">
                                <span class="tooth-dot"></span>
                                @include('atendimento.partials.tooth-svg', ['toothNumber' => $number])
                                <span class="tooth-number">{{ $number }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="odontogram-midline"></div>

                    <div class="odontogram-row lower-arch">
                        @foreach ($lowerTeethNumbers as $number)
                            @php $tone = $toothTone($number); @endphp
                            <button class="tooth-item {{ $tone }}" type="button" data-tooth="{{ $number }}" data-tone="{{ $tone }}" aria-label="Dente {{ $number }}">
                                <span class="tooth-number">{{ $number }}</span>
                                @include('atendimento.partials.tooth-svg', ['toothNumber' => $number])
                                <span class="tooth-dot"></span>
                            </button>
                        @endforeach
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

                tooth.classList.remove('observation', 'treatment', 'follow-up', 'selected');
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
                toothElements.forEach(item => item.classList.remove('selected'));
                tooth.classList.add('selected');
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
