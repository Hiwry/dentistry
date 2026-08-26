<script>
document.addEventListener('DOMContentLoaded', function() {
    const readOnly = {{ $readOnly ? 'true' : 'false' }};
    const hasConsulta = {{ $hasConsulta ? 'true' : 'false' }};
    const pacienteId = {{ $selectedConsulta?->paciente_id ?? 'null' }};
    let currentPreviewDocId = null;
    let currentPaymentProcId = null;

    // Dropdown Toggles
    window.toggleAttendanceMenu = function(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('attendanceMenuDropdown');
        if (menu) menu.classList.toggle('active');
    };

    window.toggleStepsMoreMenu = function(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('stepsMoreDropdown');
        if (menu) menu.classList.toggle('active');
    };

    // Close dropdowns on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#attendanceMenuDropdown') && !e.target.closest('#attendanceMenuBtn')) {
            document.getElementById('attendanceMenuDropdown')?.classList.remove('active');
        }
        if (!e.target.closest('#stepsMoreDropdown') && !e.target.closest('#stepsMoreBtn')) {
            document.getElementById('stepsMoreDropdown')?.classList.remove('active');
        }
    });

    // Tab Switching
    document.querySelectorAll('.record-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const targetId = tab.getAttribute('data-target');
            if (!targetId) return;

            document.querySelectorAll('.record-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.style.display = 'none');

            tab.classList.add('active');

            // Close more dropdown if open
            document.getElementById('stepsMoreDropdown')?.classList.remove('active');

            // Highlight parent more button if tab is inside more dropdown
            const isInsideMore = tab.classList.contains('step-more-item');
            const moreBtn = document.getElementById('stepsMoreBtn');
            if (moreBtn) {
                if (isInsideMore) {
                    moreBtn.style.borderColor = 'var(--accent)';
                    moreBtn.style.color = 'var(--accent-dark)';
                    moreBtn.style.background = 'rgba(24, 184, 190, 0.08)';
                } else {
                    moreBtn.style.borderColor = '#e2e8f0';
                    moreBtn.style.color = '#475569';
                    moreBtn.style.background = '#f8fafc';
                }
            }

            const el = document.getElementById(targetId);
            if (el) el.style.display = 'block';
        });
    });

    // Odontogram Toggle Decidual
    const toggleDecidual = document.getElementById('toggleDecidual');
    const permanentArch = document.querySelector('.permanent-arch');
    const deciduousArch = document.querySelector('.deciduous-arch');

    if (toggleDecidual) {
        @if($selectedConsulta?->paciente->tipo_prontuario === 'infantil')
            toggleDecidual.checked = true;
            if (permanentArch) permanentArch.style.display = 'none';
            if (deciduousArch) deciduousArch.style.display = 'flex';
        @endif

        toggleDecidual.addEventListener('change', () => {
            if (toggleDecidual.checked) {
                if (permanentArch) permanentArch.style.display = 'none';
                if (deciduousArch) deciduousArch.style.display = 'flex';
            } else {
                if (permanentArch) permanentArch.style.display = 'flex';
                if (deciduousArch) deciduousArch.style.display = 'none';
            }
        });
    }

    // === LIVE TIMER ===
    const timerEl = document.getElementById('liveTimer');
    if (timerEl) {
        const startIso = timerEl.dataset.start;
        if (startIso) {
            const startTime = new Date(startIso).getTime();
            const valEl = document.getElementById('timerValue');
            const updateTimer = () => {
                const now = Date.now();
                const diffMs = now - startTime;
                const diffSec = Math.floor(diffMs / 1000);
                const h = Math.floor(diffSec / 3600);
                const m = Math.floor((diffSec % 3600) / 60);
                const s = diffSec % 60;
                
                let display = '';
                if (h > 0) display += h + 'h ';
                display += m + 'm';
                if (h === 0 && m < 60) display += ' ' + s + 's';
                
                if (valEl) valEl.textContent = display;
            };
            updateTimer();
            setInterval(updateTimer, 1000);
        }
    }

    // === ODONTOGRAM ===
    const odontogramInput = document.getElementById('odontogramInput');
    const tones = ['', 'observation', 'treatment', 'in-progress', 'done', 'follow-up', 'urgent', 'extracted'];
    const toneLabels = {observation:'Observação',treatment:'Tratamento','in-progress':'Em andamento',done:'Realizado','follow-up':'Acompanhamento',urgent:'Urgência',extracted:'Extraído / Ausente'};
    const toneColors = {
        observation: '#14b8a6',
        treatment: '#3b82f6',
        'in-progress': '#8b5cf6',
        done: '#10b981',
        'follow-up': '#f59e0b',
        urgent: '#ef4444',
        extracted: '#ef4444'
    };
    const readOdontogram = () => { try { return JSON.parse(odontogramInput?.value || '{}') || {}; } catch(e) { return {}; }};
    const writeOdontogram = (d) => { if(odontogramInput) odontogramInput.value = JSON.stringify(d); };

    // === FACE HELPERS ===
    function getQuadrante(num) {
        const d = parseInt(String(num).charAt(0));
        if (d === 5) return 1;
        if (d === 6) return 2;
        if (d === 7) return 3;
        if (d === 8) return 4;
        return d;
    }

    // Renderiza marcadores de face, 5 superfícies, pino e dots estilo Imagem 2
    function renderToothMarkers(num, condicoes, face, tone) {
        const itemEl = document.querySelector(`.tooth-item[data-dente="${num}"]`);
        if (!itemEl) return;

        const quadrante = getQuadrante(parseInt(num));
        const upperArch = [1, 2, 5, 6].includes(quadrante);
        const mesialOnRight = [1, 4, 5, 8].includes(quadrante);

        // Reset faces SVG
        let faceFilled = false;
        const facesSvg = itemEl.querySelector('.tooth-faces-svg');
        if (facesSvg) {
            facesSvg.querySelectorAll('.tooth-face-polygon').forEach(poly => {
                poly.setAttribute('fill', 'transparent');
            });
        }

        // Reset status dots abaixo do número
        const dotsContainer = itemEl.querySelector('.tooth-status-dots');
        if (dotsContainer) dotsContainer.innerHTML = '';

        // Reset pino/top status
        const topPinSlot = itemEl.querySelector('.tooth-top-pin');
        if (topPinSlot) topPinSlot.innerHTML = '';

        // Reset extraído / ausente overlay
        itemEl.classList.remove('is-extracted');
        itemEl.classList.remove('is-ausente');
        const hasAusenteOrExtracao = condicoes && Array.isArray(condicoes) && condicoes.some(c => {
            const code = (c.codigo || c.code || c.nome || c.label || '').toString().toLowerCase();
            return code.includes('ausente') || code.includes('extracao') || code.includes('extraido') || code.includes('extraído');
        });
        if (tone === 'extracted' || hasAusenteOrExtracao) {
            itemEl.classList.add('is-extracted');
        }

        const activeColors = new Set();
        if (tone && toneColors[tone]) {
            activeColors.add(toneColors[tone]);
        }

        const mapFaceToSvgClass = (f) => {
            if (!f) return null;
            const fLower = String(f).toLowerCase().trim();
            if (fLower === 'oclusal' || fLower === 'incisal') return 'face-center';
            if (fLower === 'vestibular') return 'face-top';
            if (fLower === 'lingual' || fLower === 'palatina') return 'face-bottom';
            if (fLower === 'cervical') return 'face-top';
            if (fLower === 'mesial') return mesialOnRight ? 'face-right' : 'face-left';
            if (fLower === 'distal') return mesialOnRight ? 'face-left' : 'face-right';
            if (fLower === 'pino') return 'pin';
            return null; // Geral ou sem face específica
        };

        let hasPin = false;
        let pinColor = '#10b981';

        if (condicoes && Array.isArray(condicoes)) {
            condicoes.forEach(c => {
                const cCor = c.cor || '#64748b';
                activeColors.add(cCor);
                const cFace = c.face || (face !== 'geral' ? face : null);
                const targetFace = mapFaceToSvgClass(cFace);

                if (targetFace === 'pin') {
                    hasPin = true;
                    pinColor = cCor;
                } else if (targetFace && facesSvg) {
                    const poly = facesSvg.querySelector(`.${targetFace}`);
                    if (poly) {
                        poly.setAttribute('fill', cCor);
                        faceFilled = true;
                    }
                }
            });
        }

        // Se uma face específica (ex: oclusal, mesial, distal, etc) foi selecionada individualmente
        if (face && face !== 'geral' && face !== 'pino' && facesSvg) {
            const targetFace = mapFaceToSvgClass(face);
            if (targetFace && tone && toneColors[tone] && tone !== 'extracted') {
                const poly = facesSvg.querySelector(`.${targetFace}`);
                if (poly) {
                    poly.setAttribute('fill', toneColors[tone]);
                    faceFilled = true;
                }
            }
        }

        itemEl.classList.toggle('has-faces', faceFilled);

        // Renderiza pino ou ponto superior
        if (topPinSlot) {
            if (hasPin || face === 'pino') {
                topPinSlot.innerHTML = `
                    <div class="pin-line-wrapper">
                        <span class="pin-dot-head" style="background:${pinColor}"></span>
                        <span class="pin-vertical-stem" style="background:${pinColor}"></span>
                    </div>
                `;
            } else if (activeColors.size > 0 && !tone) {
                const firstColor = Array.from(activeColors)[0];
                topPinSlot.innerHTML = `<span class="top-status-dot" style="background:${firstColor}"></span>`;
            }
        }

        // Renderiza pontinhos de status abaixo do número
        if (dotsContainer && activeColors.size > 0) {
            activeColors.forEach(cor => {
                const dot = document.createElement('span');
                dot.className = 'status-dot-item';
                dot.style.backgroundColor = cor;
                dotsContainer.appendChild(dot);
            });
        }
    }

    function initOdontogramRender() {
        const od = readOdontogram();
        Object.keys(od).forEach(num => {
            const data = od[num] || {};
            renderToothMarkers(num, data.condicoes || [], data.face || null, data.tone || null);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOdontogramRender);
    } else {
        setTimeout(initOdontogramRender, 50);
    }

    // Tooth click: o clique está no .tooth-button, mas o data-tooth está nele também
    document.querySelectorAll('.tooth-button').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (readOnly) return;
            e.preventDefault();
            openToothPanel(this.dataset.tooth);
        });
    });
    // Compatibilidade: alguns ainda podem usar .tooth-item como button (decíduos antigos)
    document.querySelectorAll('button.tooth-item.dente-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (readOnly) return;
            e.preventDefault();
            openToothPanel(this.dataset.tooth);
        });
    });

    // === TOOTH PANEL ===
    let currentToothNum = null;
    const toothRegions = {18:'3ºM sup dir',17:'2ºM sup dir',16:'1ºM sup dir',15:'2ºPM sup dir',14:'1ºPM sup dir',13:'C sup dir',12:'IL sup dir',11:'IC sup dir',21:'IC sup esq',22:'IL sup esq',23:'C sup esq',24:'1ºPM sup esq',25:'2ºPM sup esq',26:'1ºM sup esq',27:'2ºM sup esq',28:'3ºM sup esq',48:'3ºM inf dir',47:'2ºM inf dir',46:'1ºM inf dir',45:'2ºPM inf dir',44:'1ºPM inf dir',43:'C inf dir',42:'IL inf dir',41:'IC inf dir',31:'IC inf esq',32:'IL inf esq',33:'C inf esq',34:'1ºPM inf esq',35:'2ºPM inf esq',36:'1ºM inf esq',37:'2ºM inf esq',38:'3ºM inf esq',55:'2ºM dec sup dir',54:'1ºM dec sup dir',53:'C dec sup dir',52:'IL dec sup dir',51:'IC dec sup dir',61:'IC dec sup esq',62:'IL dec sup esq',63:'C dec sup esq',64:'1ºM dec sup esq',65:'2ºM dec sup esq',85:'2ºM dec inf dir',84:'1ºM dec inf dir',83:'C dec inf dir',82:'IL dec inf dir',81:'IC dec inf dir',71:'IC dec inf esq',72:'IL dec inf esq',73:'C dec inf esq',74:'1ºM dec inf esq',75:'2ºM dec inf esq'};

    window.openToothPanel = async function(num) {
        currentToothNum = num;
        const overlay = document.getElementById('toothPanelOverlay');
        if (!overlay) return;
        overlay.style.display = 'flex';
        document.getElementById('toothPanelAvatar').textContent = num;
        document.getElementById('toothPanelNumber').textContent = 'Dente ' + num;
        document.getElementById('toothPanelRegion').textContent = toothRegions[num] || '';

        // Destaque visual do dente selecionado
        document.querySelectorAll('.tooth-button, button.tooth-item.dente-btn').forEach(item => {
            item.classList.remove('selected', 'selecionado');
        });
        const activeTooth = document.querySelector(`.tooth-button[data-tooth="${num}"], button.tooth-item.dente-btn[data-tooth="${num}"]`);
        if (activeTooth) {
            activeTooth.classList.add('selected', 'selecionado');
        }

        // Clean checklist and text areas
        document.querySelectorAll('.tooth-cond-checkbox').forEach(cb => cb.checked = false);
        document.getElementById('toothObservacao').value = '';
        document.getElementById('toothProcPlanejado').value = '';
        document.getElementById('toothProcRealizado').value = '';

        // Reset face selection to Geral
        const faceGeralRadio = document.getElementById('faceGeral');
        if (faceGeralRadio) faceGeralRadio.checked = true;

        document.getElementById('toothExamsList').innerHTML = '<span style="color:var(--muted);font-size:.8rem"><i class="fas fa-spinner fa-spin"></i> Carregando...</span>';
        document.getElementById('toothPlansList').innerHTML = '<span style="color:var(--muted);font-size:.8rem"><i class="fas fa-spinner fa-spin"></i> Carregando...</span>';
        document.getElementById('toothEvolucoesList').innerHTML = '<span style="color:var(--muted);font-size:.8rem"><i class="fas fa-spinner fa-spin"></i> Carregando...</span>';

        // Load data from local draft
        const od = readOdontogram();
        const localData = od[num] || {};

        // Restore saved face from local draft
        if (localData.face) {
            const faceRadio = document.querySelector(`input[name="tooth_face"][value="${localData.face}"]`);
            if (faceRadio) faceRadio.checked = true;
        }

        // Fetch details from backend via AJAX
        if (pacienteId) {
            try {
                const response = await fetch(`/atendimento/dente-detalhes/${pacienteId}/${num}`);
                const data = await response.json();
                if (data.success) {
                    // Render Exames do dente
                    const examsList = document.getElementById('toothExamsList');
                    if (data.exames && data.exames.length > 0) {
                        examsList.innerHTML = data.exames.map(ex => `
                            <div class="tooth-history-item">
                                <div class="tooth-history-item-header">
                                    <span>${ex.nome}</span>
                                    <span class="tooth-history-badge ${ex.status}">${ex.status}</span>
                                </div>
                                <div class="tooth-history-item-body">
                                    <div><strong>Solicitado:</strong> ${ex.data_solicitacao}</div>
                                    ${ex.resultado ? `<div><strong>Resultado:</strong> ${ex.resultado}</div>` : ''}
                                    ${ex.anexos && ex.anexos.length > 0 ? `
                                        <div style="margin-top:4px;display:flex;gap:4px;flex-wrap:wrap">
                                            ${ex.anexos.map(a => `<a href="${a.url}" target="_blank" style="font-size:0.75rem;color:var(--accent-dark);text-decoration:none"><i class="far fa-file"></i> ${a.file_name}</a>`).join(', ')}
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        `).join('');
                    } else {
                        examsList.innerHTML = '<span style="color:var(--muted);font-size:.8rem">Nenhum exame para este dente.</span>';
                    }

                    // Render Plano de Tratamento
                    const plansList = document.getElementById('toothPlansList');
                    if (data.plano && data.plano.length > 0) {
                        plansList.innerHTML = data.plano.map(p => `
                            <div class="tooth-history-item">
                                <div class="tooth-history-item-header">
                                    <span>${p.procedimento}</span>
                                    <span class="tooth-history-badge ${p.status === 'executado' ? 'realizado' : 'solicitado'}">${p.status}</span>
                                </div>
                                <div class="tooth-history-item-body">
                                    <div><strong>Valor:</strong> ${p.valor_estimado}</div>
                                    <div><strong>Prioridade:</strong> ${p.prioridade}</div>
                                </div>
                            </div>
                        `).join('');
                    } else {
                        plansList.innerHTML = '<span style="color:var(--muted);font-size:.8rem">Nenhum procedimento planejado.</span>';
                    }

                    // Render Histórico de Evoluções
                    const evolucoesList = document.getElementById('toothEvolucoesList');
                    if (data.evolucoes && data.evolucoes.length > 0) {
                        evolucoesList.innerHTML = data.evolucoes.map(ev => `
                            <div class="tooth-history-item">
                                <div class="tooth-history-item-header">
                                    <span>${ev.data}</span>
                                    <span style="font-size:0.7rem;color:var(--muted)">${ev.profissional}</span>
                                </div>
                                <div class="tooth-history-item-body">
                                    ${ev.condicao ? `<div><strong>Condição:</strong> ${ev.condicao}</div>` : ''}
                                    ${ev.observacao ? `<div><strong>Observação:</strong> ${ev.observacao}</div>` : ''}
                                    ${ev.proc_realizado ? `<div><strong>Realizado:</strong> ${ev.proc_realizado}</div>` : ''}
                                </div>
                            </div>
                        `).join('');
                    } else {
                        evolucoesList.innerHTML = '<span style="color:var(--muted);font-size:.8rem">Nenhum histórico para este dente.</span>';
                    }

                    // Check conditions
                    const activeConds = localData.condicoes_ids !== undefined
                        ? localData.condicoes_ids
                        : (data.condicoes_salvas.ids || []);
                    document.querySelectorAll('.tooth-cond-checkbox').forEach(cb => {
                        cb.checked = activeConds.includes(parseInt(cb.value));
                    });

                    // Set observations fallback
                    if (localData.observacao !== undefined) {
                        document.getElementById('toothObservacao').value = localData.observacao;
                    } else {
                        document.getElementById('toothObservacao').value = data.condicoes_salvas.observacoes || '';
                    }
                }
            } catch (err) {
                console.error("Erro ao carregar detalhes do dente:", err);
            }
        }

        // Apply remaining local data
        document.getElementById('toothProcPlanejado').value = localData.proc_planejado || '';
        document.getElementById('toothProcRealizado').value = localData.proc_realizado || '';
        document.getElementById('toothAcompanhamento').checked = !!localData.acompanhamento;

        // Set active tone button
        const curTone = localData.tone || '';
        document.querySelectorAll('.tooth-status-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tone === curTone);
        });
    };

    window.closeToothPanel = function() {
        const overlay = document.getElementById('toothPanelOverlay');
        if (overlay) overlay.style.display = 'none';
        
        // Remove destaque visual ao fechar
        document.querySelectorAll('.tooth-item').forEach(item => {
            item.classList.remove('selected', 'selecionado');
        });
        
        currentToothNum = null;
    };

    // Tone buttons in panel
    document.querySelectorAll('.tooth-status-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.tooth-status-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
        });
    });

    window.saveToothPanel = function() {
        if (!currentToothNum) return;
        const od = readOdontogram();
        const activeBtn = document.querySelector('.tooth-status-btn.active');
        const tone = activeBtn ? activeBtn.dataset.tone : '';

        // Gather selected face
        const faceRadio = document.querySelector('input[name="tooth_face"]:checked');
        const face = faceRadio ? faceRadio.value : ''; // '' = Geral/nenhuma

        // Gather conditions with their color and codigo for face markers
        const condChecks = document.querySelectorAll('.tooth-cond-checkbox:checked');
        const condicoesIds = [];
        const condicoesCodigos = [];
        const condicoesComFace = []; // new format
        condChecks.forEach(c => {
            const id = parseInt(c.value);
            const codigo = c.dataset.codigo || '';
            const cor = c.dataset.cor || '#64748b';
            condicoesIds.push(id);
            condicoesCodigos.push(codigo);
            condicoesComFace.push({ id, codigo, cor, face: face || null });
        });

        const observacao = document.getElementById('toothObservacao').value.trim();
        const procPlanejado = document.getElementById('toothProcPlanejado').value.trim();
        const procRealizado = document.getElementById('toothProcRealizado').value.trim();
        const acompanhamento = document.getElementById('toothAcompanhamento').checked;

        if (tone || condicoesIds.length > 0 || observacao || procPlanejado || procRealizado || acompanhamento) {
            od[currentToothNum] = {
                tone: tone,
                face: face || null,
                condicoes: condicoesComFace,         // new format with face
                condicoes_ids: condicoesIds,          // kept for backward compat
                condicoes_codigos: condicoesCodigos,  // kept for backward compat
                observacao: observacao,
                proc_planejado: procPlanejado,
                proc_realizado: procRealizado,
                acompanhamento: acompanhamento
            };
        } else {
            delete od[currentToothNum];
        }
        writeOdontogram(od);

        // Update CSS tone classes on the tooth button in real-time
        const toothEl = document.querySelector(`.tooth-button[data-tooth="${currentToothNum}"], button.tooth-item.dente-btn[data-tooth="${currentToothNum}"]`);
        if (toothEl) {
            tones.forEach(t => { if(t) toothEl.classList.remove(t); });
            toothEl.classList.remove('selected', 'selecionado');

            // Strip condition classes
            Array.from(toothEl.classList).forEach(c => {
                if (c.startsWith('cond-')) toothEl.classList.remove(c);
            });

            if (tone) {
                toothEl.classList.add(tone, 'selected', 'selecionado');
                toothEl.dataset.tone = tone;
            } else {
                toothEl.dataset.tone = '';
            }

            condicoesCodigos.forEach(code => {
                toothEl.classList.add('cond-' + code);
            });
        }

        // Update face markers in the dente-wrapper
        renderToothMarkers(currentToothNum, condicoesComFace, face || null, tone);

        window.showToast?.(`Dente ${currentToothNum} atualizado no prontuário`, 'fa-tooth');
        closeToothPanel();
    };

    window.quickRequestExam = function() {
        if (!currentToothNum) return;
        closeToothPanel();
        
        const examesTab = document.querySelector('.record-tab[data-target="tab-exames"]');
        if (examesTab) examesTab.click();
        
        const dropdown = document.getElementById('examToothDropdown');
        if (dropdown) dropdown.value = currentToothNum;
    };

    window.openEditExamModal = function(ex) {
        const modal = document.getElementById('editExamModal');
        if (!modal) return;
        
        const form = document.getElementById('editExamForm');
        form.action = `/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/exame/${ex.id}/update`;
        
        document.getElementById('editExamToothDropdown').value = ex.dente_numero || '';
        document.getElementById('editExamStatus').value = ex.status || 'solicitado';
        document.getElementById('editExamDataSolicitacao').value = ex.data_solicitacao || '';
        document.getElementById('editExamDataRealizacao').value = ex.data_realizacao || '';
        document.getElementById('editExamResultado').value = ex.resultado || '';
        
        openModal('editExamModal');
    };

    window.deleteExam = async function(id) {
        if (!confirm('Deseja realmente excluir este exame?')) return;
        try {
            const token = document.querySelector('input[name="_token"]').value;
            const response = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/exame/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });
            const res = await response.json();
            if (res.success) {
                const card = document.getElementById(`exam-card-${id}`);
                if (card) card.remove();
                
                const list = document.getElementById('examsListGrid');
                if (list && list.children.length === 0) {
                    list.innerHTML = `
                        <div class="empty-state" id="examsEmptyState">
                            <strong>Nenhum exame registrado</strong>
                            <span>Nenhum exame solicitado ou realizado para este paciente até o momento.</span>
                        </div>
                    `;
                }
                window.showToast?.('Exame excluído com sucesso', 'fa-trash');
            } else {
                alert('Erro ao excluir exame.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao excluir exame.');
        }
    };

    // Close panel on overlay click
    document.getElementById('toothPanelOverlay')?.addEventListener('click', function(e) {
        if (e.target === this) closeToothPanel();
    });

    // === CHECKLIST & FINALIZATION ===
    window.openFinishChecklist = function() {
        // Validação de campos clínicos obrigatórios
        const form = document.getElementById('careRecordForm');
        if (!form) return;

        const queixa = form.querySelector('[name="queixa_principal"]')?.value?.trim();
        const exame = form.querySelector('[name="exame_clinico"]')?.value?.trim();
        const conduta = form.querySelector('[name="conduta_realizada"]')?.value?.trim();
        const notas = form.querySelector('[name="notas_clinicas"]')?.value?.trim();

        const hasEvolucao = (queixa || exame || conduta || notas);

        // Se houver campos vazios, abre o modal de pendências
        const modal = document.getElementById('checklistModal');
        if (modal) {
            openModal('checklistModal');
        } else {
            confirmFinishAnyway();
        }
    };

    window.confirmFinishAnyway = async function() {
        const actionInput = document.getElementById('submitActionInput');
        if (actionInput) actionInput.value = 'finish';
        
        const form = document.getElementById('careRecordForm');
        if (form) form.submit();
    };

    window.confirmDeleteAttendance = async function() {
        if (!confirm('Deseja realmente excluir este atendimento? Essa ação não pode ser desfeita.')) return;
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;

        try {
            const response = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/registro`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const res = await response.json();
            if (res.success || response.ok) {
                window.showToast?.('Atendimento excluído com sucesso!', 'fa-trash');
                setTimeout(() => window.location.href = "{{ route('agenda.index') }}", 500);
            } else {
                alert(res.message || 'Erro ao excluir atendimento.');
            }
        } catch(e) {
            console.error(e);
            window.location.href = "{{ route('agenda.index') }}";
        }
    };

    // Quick Edit Patient
    window.saveQuickPatient = async function(e) {
        if (e) e.preventDefault();
        const pacId = pacienteId;
        if (!pacId) return;

        const nome = document.getElementById('edit_pac_nome')?.value;
        const celular = document.getElementById('edit_pac_celular')?.value;
        const cpf = document.getElementById('edit_pac_cpf')?.value;
        const email = document.getElementById('edit_pac_email')?.value;
        const nascimento = document.getElementById('edit_pac_nascimento')?.value;
        const observacoes = document.getElementById('edit_pac_observacoes')?.value;

        const btn = document.getElementById('savePatientBtn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;

        try {
            const response = await fetch(`/pacientes/${pacId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    nome: nome,
                    celular: celular,
                    cpf: cpf,
                    email: email,
                    data_nascimento: nascimento,
                    observacoes: observacoes,
                    modalidade_atendimento: '{{ $selectedConsulta?->paciente->modalidade_atendimento ?? "avulso" }}',
                    plano_id: '{{ $selectedConsulta?->paciente->plano_id ?? "" }}'
                })
            });

            const data = await response.json();
            if (data.success || response.ok) {
                // Update UI fields
                const dispNome = document.getElementById('displayPatientNome');
                const dispCpf = document.getElementById('displayPatientCpf');
                const dispTel = document.getElementById('displayPatientTelefone');
                const dispNasc = document.getElementById('displayPatientNascimento');
                const dispEmail = document.getElementById('displayPatientEmail');
                const dispObs = document.getElementById('displayPatientObs');

                if (dispNome) dispNome.textContent = nome;
                if (dispCpf) dispCpf.textContent = cpf || 'Não informado';
                if (dispTel) dispTel.textContent = celular || 'Não informado';
                if (dispNasc && nascimento) dispNasc.textContent = nascimento.split('-').reverse().join('/');
                if (dispEmail) dispEmail.textContent = email || 'Não informado';
                if (dispObs) dispObs.textContent = observacoes || 'Sem observações cadastradas.';

                closeModal('quickEditPatientModal');
                window.showToast?.('Dados do paciente atualizados!', 'fa-check');
            } else {
                alert(data.message || 'Erro ao atualizar dados do paciente.');
            }
        } catch(err) {
            console.error(err);
            alert('Erro de conexão ao salvar paciente.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Salvar alterações';
            }
        }
    };

    // === COLLAPSIBLE ANAMNESE SECTIONS ===
    document.querySelectorAll('.anamnese-section-header').forEach(h => {
        h.addEventListener('click', () => {
            const body = h.nextElementSibling;
            const isOpen = h.classList.contains('open');
            h.classList.toggle('open');
            if (body) body.style.display = isOpen ? 'none' : 'grid';
        });
    });

    // Plan checkboxes
    document.querySelectorAll('.plan-check input').forEach(input => {
        input.addEventListener('change', function() { this.closest('.plan-item')?.classList.toggle('done', this.checked); });
    });

    // Modal helpers
    window.openModal = (id) => document.getElementById(id)?.classList.add('active');
    window.closeModal = (id) => document.getElementById(id)?.classList.remove('active');
    document.querySelectorAll('.modal-overlay').forEach(m => {
        m.addEventListener('click', (e) => { if(e.target === m) m.classList.remove('active'); });
    });

    // Step actions
    document.querySelectorAll('.step-item[data-action]').forEach(el => {
        el.addEventListener('click', () => {
            const action = el.dataset.action;
            if (action === 'openDocModal') openModal('docModal');
            if (action === 'openOrcamentoModal') openModal('orcamentoModal');
            if (action === 'openTab') {
                const tab = el.dataset.tabTarget;
                if (tab) document.querySelector(`.record-tab[data-target="${tab}"]`)?.click();
            }
        });
    });

    // Plano tratamento form
    const planoForm = document.getElementById('planoTratamentoForm');
    if (planoForm) {
        planoForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            try {
                const r = await fetch(this.action, {method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
                const data = await r.json();
                if (data.success) { window.showToast?.('Item adicionado ao plano','fa-check'); setTimeout(() => location.reload(), 500); }
            } catch(err) { window.showToast?.('Erro ao salvar','fa-exclamation-triangle'); }
        });
    }

    // Documento form
    const docForm = document.getElementById('docForm');
    if (docForm) {
        docForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            try {
                const r = await fetch(this.action, {method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
                const data = await r.json();
                if (data.success) { window.showToast?.('Documento criado','fa-check'); closeModal('docModal'); setTimeout(() => location.reload(), 500); }
            } catch(err) { window.showToast?.('Erro ao criar documento','fa-exclamation-triangle'); }
        });
    }

    // Anexo upload
    const anexoForm = document.getElementById('anexoForm');
    if (anexoForm) {
        anexoForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            try {
                const r = await fetch(this.action, {method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
                const data = await r.json();
                if (data.success) { window.showToast?.('Anexo enviado','fa-check'); setTimeout(() => location.reload(), 500); }
            } catch(err) { window.showToast?.('Erro ao enviar anexo','fa-exclamation-triangle'); }
        });
    }

    // Anamnese form
    const anamForm = document.getElementById('anamneseForm');
    if (anamForm) {
        anamForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            try {
                const r = await fetch(this.action, {method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});
                const data = await r.json();
                if (data.success) { window.showToast?.('Anamnese salva','fa-check'); }
            } catch(err) { window.showToast?.('Erro ao salvar anamnese','fa-exclamation-triangle'); }
        });
    }

    // Fullscreen odontogram
    document.getElementById('fullscreenOdontoBtn')?.addEventListener('click', function() {
        const shell = document.querySelector('.odontogram-shell');
        if (shell && shell.requestFullscreen) shell.requestFullscreen();
    });

    // === ETAPA 2: Plano Filters ===
    window.filterPlano = function(status, btn) {
        document.querySelectorAll('.plano-filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.plano-row').forEach(row => {
            row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
        });
    };

    // Plano status update via AJAX
    window.updatePlanoStatus = async function(itemId, newStatus) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
        try {
            const r = await fetch(`{{ url('/atendimento') }}/${{{ $selectedConsulta?->id ?? 0 }}}/plano-item/${itemId}`, {
                method: 'PUT', headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest','Accept':'application/json','X-CSRF-TOKEN':csrfToken},
                body: JSON.stringify({status: newStatus})
            });
            const data = await r.json();
            if (data.success || r.ok) { window.showToast?.('Status atualizado','fa-check'); setTimeout(() => location.reload(), 400); }
            else { window.showToast?.('Erro ao atualizar','fa-exclamation-triangle'); }
        } catch(err) { window.showToast?.('Erro de conexão','fa-exclamation-triangle'); }
    };

    // === Document quick create with type pre-selection ===
    window.openDocModalWithType = function(tipo) {
        openModal('docModal');
        const sel = document.querySelector('#docModal select[name="tipo"]');
        if (sel) sel.value = tipo;
    };

    // Document preview and editor
    window.previewDocument = async function(docId) {
        currentPreviewDocId = docId;
        const viewDiv = document.getElementById('docPreviewView');
        const editDiv = document.getElementById('docPreviewEdit');
        const textarea = document.getElementById('docPreviewTextarea');
        const title = document.getElementById('docPreviewTitle');
        const saveBtn = document.getElementById('docBtnSave');
        const signBtn = document.getElementById('docBtnSign');
        const emitBtn = document.getElementById('docBtnEmit');
        const pdfLink = document.getElementById('docPreviewPdfLink');
        
        if (viewDiv) viewDiv.innerHTML = '<div class="empty-state"><strong>Carregando documento...</strong></div>';
        if (editDiv) editDiv.style.display = 'none';
        if (saveBtn) saveBtn.style.display = 'none';
        if (title) title.textContent = 'Carregando...';
        if (pdfLink) pdfLink.href = '#';
        
        openModal('docPreviewModal');
        
        try {
            const response = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${docId}`);
            const data = await response.json();
            if (data.success && data.documento) {
                const doc = data.documento;
                if (title) title.textContent = doc.titulo;
                if (pdfLink) pdfLink.href = `/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${docId}/pdf`;
                
                if (doc.status === 'rascunho' && !readOnly) {
                    if (viewDiv) viewDiv.style.display = 'none';
                    if (editDiv) editDiv.style.display = 'block';
                    if (textarea) textarea.value = doc.conteudo || '';
                    if (saveBtn) saveBtn.style.display = 'inline-block';
                    if (signBtn) signBtn.style.display = 'inline-block';
                    if (emitBtn) emitBtn.style.display = 'inline-block';
                } else {
                    if (editDiv) editDiv.style.display = 'none';
                    if (viewDiv) {
                        viewDiv.style.display = 'block';
                        viewDiv.textContent = doc.conteudo || '';
                    }
                    if (saveBtn) saveBtn.style.display = 'none';
                    if (signBtn) signBtn.style.display = 'none';
                    if (emitBtn) emitBtn.style.display = 'none';
                }
            } else {
                if (viewDiv) viewDiv.innerHTML = '<div class="empty-state"><strong>Erro ao carregar documento.</strong></div>';
            }
        } catch(e) {
            console.error(e);
            if (viewDiv) viewDiv.innerHTML = '<div class="empty-state"><strong>Erro de rede ao carregar.</strong></div>';
        }
    };

    window.saveDocumentChanges = async function() {
        if (!currentPreviewDocId) return;
        const textarea = document.getElementById('docPreviewTextarea');
        const conteudo = textarea ? textarea.value : '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const r = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${currentPreviewDocId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ conteudo: conteudo })
            });
            const res = await r.json();
            if (res.success) {
                window.showToast?.('Documento atualizado com sucesso','fa-check');
                closeModal('docPreviewModal');
                setTimeout(() => location.reload(), 400);
            } else {
                alert('Erro ao salvar alterações.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao salvar alterações.');
        }
    };

    window.printCurrentPreview = function() {
        if (currentPreviewDocId) {
            window.open(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${currentPreviewDocId}/pdf`, '_blank');
        }
    };
    
    window.printDocument = function(docId) {
        window.open(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${docId}/pdf`, '_blank');
    };
    
    window.emitDocument = async function() {
        if (!currentPreviewDocId) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const r = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${currentPreviewDocId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ status: 'emitido' })
            });
            const res = await r.json();
            if (res.success) {
                window.showToast?.('Documento emitido com sucesso','fa-paper-plane');
                closeModal('docPreviewModal');
                setTimeout(() => location.reload(), 400);
            } else {
                alert('Erro ao emitir documento.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao emitir.');
        }
    };

    window.openSignatureForDoc = function() {
        closeModal('docPreviewModal');
        openModal('signatureModal');
        initSignaturePad();
    };

    // === Lightbox ===
    window.openLightbox = function(src, title, isImage) {
        const overlay = document.getElementById('lightboxOverlay');
        const body = document.getElementById('lightboxBody');
        const titleEl = document.getElementById('lightboxTitle');
        if (!overlay) return;
        if (titleEl) titleEl.textContent = title;
        if (body) {
            if (isImage) { body.innerHTML = `<img src="${src}" alt="${title}">`; }
            else { body.innerHTML = `<div style="color:#fff;text-align:center;padding:40px"><i class="fas fa-file" style="font-size:3rem;margin-bottom:14px"></i><br>${title}</div>`; }
        }
        overlay.style.display = 'flex';
    };
    window.closeLightbox = function() {
        const overlay = document.getElementById('lightboxOverlay');
        if (overlay) overlay.style.display = 'none';
    };
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeLightbox(); });

    // Anexo category filter
    window.filterAnexos = function(cat, btn) {
        document.querySelectorAll('.anexo-cat-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll('.anexo-card-enhanced').forEach(card => {
            card.style.display = (cat === 'all' || card.dataset.categoria === cat) ? '' : 'none';
        });
    };

    // === Signature Pad ===
    let sigCanvas, sigCtx, sigDrawing = false;
    window.initSignaturePad = function() {
        sigCanvas = document.getElementById('signatureCanvas');
        if (!sigCanvas) return;
        sigCtx = sigCanvas.getContext('2d');
        sigCtx.strokeStyle = '#1a2744';
        sigCtx.lineWidth = 2;
        sigCtx.lineCap = 'round';
        const getPos = (e) => {
            const rect = sigCanvas.getBoundingClientRect();
            const t = e.touches ? e.touches[0] : e;
            return { x: (t.clientX - rect.left) * (sigCanvas.width / rect.width), y: (t.clientY - rect.top) * (sigCanvas.height / rect.height) };
        };
        const start = (e) => { sigDrawing = true; const p = getPos(e); sigCtx.beginPath(); sigCtx.moveTo(p.x, p.y); e.preventDefault(); };
        const move = (e) => { if (!sigDrawing) return; const p = getPos(e); sigCtx.lineTo(p.x, p.y); sigCtx.stroke(); e.preventDefault(); };
        const end = () => { sigDrawing = false; };
        sigCanvas.addEventListener('mousedown', start);
        sigCanvas.addEventListener('mousemove', move);
        sigCanvas.addEventListener('mouseup', end);
        sigCanvas.addEventListener('touchstart', start);
        sigCanvas.addEventListener('touchmove', move);
        sigCanvas.addEventListener('touchend', end);
    };
    window.clearSignature = function() { if (sigCtx && sigCanvas) sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height); };
    window.saveSignature = async function() {
        if (!sigCanvas || !currentPreviewDocId) return;
        const dataUrl = sigCanvas.toDataURL('image/png');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const r = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/documento/${currentPreviewDocId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    status: 'assinado',
                    assinatura_profissional: dataUrl
                })
            });
            const res = await r.json();
            if (res.success) {
                window.showToast?.('Documento assinado com sucesso','fa-signature');
                closeModal('signatureModal');
                setTimeout(() => location.reload(), 400);
            } else {
                alert('Erro ao assinar documento.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao assinar.');
        }
    };

    // === ETAPA 3: Autosave & Keyboard Shortcuts ===
    const careForm = document.getElementById('careRecordForm');
    const autosaveStatus = document.getElementById('autosaveStatus');
    const bottomIcon = document.getElementById('bottomAutosaveIcon');
    const bottomPrimary = document.getElementById('bottomAutosavePrimary');
    const bottomSecondary = document.getElementById('bottomAutosaveSecondary');
    let lastSavedData = '';
    let lastSavedTime = new Date();

    const getFormDataString = () => {
        if (!careForm) return '';
        const fd = new FormData(careForm);
        const data = {};
        fd.forEach((v, k) => { data[k] = v; });
        return JSON.stringify(data);
    };

    const setAutosaveUI = (state, msg = '') => {
        if (autosaveStatus) {
            autosaveStatus.className = 'autosave-status ' + state;
            if (state === 'saving') autosaveStatus.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
            else if (state === 'saved') autosaveStatus.innerHTML = '<i class="fas fa-check"></i> Salvo ' + msg;
            else autosaveStatus.innerHTML = '';
        }

        if (bottomIcon && bottomPrimary && bottomSecondary) {
            if (state === 'saving') {
                bottomIcon.className = 'autosave-check-icon saving';
                bottomIcon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                bottomPrimary.textContent = 'Salvando...';
                bottomSecondary.textContent = 'Gravando alterações clínicas';
            } else if (state === 'saved') {
                bottomIcon.className = 'autosave-check-icon';
                bottomIcon.innerHTML = '<i class="fas fa-check"></i>';
                bottomPrimary.textContent = 'Rascunho salvo agora';
                bottomSecondary.textContent = msg ? 'Às ' + msg : 'Há poucos segundos';
                lastSavedTime = new Date();
            } else if (state === 'error') {
                bottomIcon.className = 'autosave-check-icon error';
                bottomIcon.innerHTML = '<i class="fas fa-triangle-exclamation"></i>';
                bottomPrimary.textContent = 'Erro ao salvar';
                bottomSecondary.textContent = 'Clique em Salvar rascunho para tentar novamente';
            }
        }
    };

    const performAutosave = async () => {
        if (readOnly || !hasConsulta || !careForm) return;
        const currentData = getFormDataString();
        if (currentData === lastSavedData) return;

        setAutosaveUI('saving');
        try {
            const fd = new FormData(careForm);
            fd.append('submit_action', 'draft');
            const r = await fetch(careForm.action, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await r.json();
            if (data.success) {
                lastSavedData = currentData;
                setAutosaveUI('saved', data.timestamp || new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }));
            } else {
                setAutosaveUI('error');
            }
        } catch (e) {
            setAutosaveUI('error');
        }
    };

    // Debounce for changes (2.5s)
    let autosaveTimeout;
    if (careForm && !readOnly) {
        lastSavedData = getFormDataString();
        careForm.addEventListener('input', () => {
            clearTimeout(autosaveTimeout);
            if (bottomPrimary) {
                bottomPrimary.textContent = 'Alterações pendentes...';
                bottomSecondary.textContent = 'Salvando em instantes';
            }
            autosaveTimeout = setTimeout(performAutosave, 2500); // 2.5s
        });
    }

    // Keyboard Shortcuts
    document.addEventListener('keydown', (e) => {
        if (readOnly) return;
        
        // Ctrl + S: Save Draft
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            performAutosave();
        }

        // Ctrl + Enter: Finalize
        if (e.ctrlKey && e.key === 'Enter') {
            e.preventDefault();
            if (typeof openFinishChecklist === 'function') openFinishChecklist();
        }

        // Ctrl + F: Search (if implementation allows)
    });

    @if(session('success'))
        window.showToast?.("{{ session('success') }}", 'fa-check-circle');
    @endif
    // WhatsApp Actions
    window.sendWaOrientations = async () => {
        if (!confirm('Deseja enviar as orientações atuais via WhatsApp para o paciente?')) return;
        try {
            const r = await fetch('{{ route("atendimento.whatsapp.orientacoes", $selectedConsulta ?? 0) }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            });
            const d = await r.json();
            if (d.success) showToast('Orientações enviadas!', 'fa-whatsapp');
            else showToast(d.message || 'Erro ao enviar', 'fa-exclamation-triangle');
        } catch(e) { showToast('Erro de conexão', 'fa-wifi'); }
    };

    window.sendWaSummary = async () => {
        try {
            const r = await fetch('{{ route("atendimento.whatsapp.resumo", $selectedConsulta ?? 0) }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            });
            const d = await r.json();
            if (d.success) showToast('Resumo enviado!', 'fa-whatsapp');
            else showToast(d.message || 'Erro ao enviar', 'fa-exclamation-triangle');
        } catch(e) { showToast('Erro de conexão', 'fa-wifi'); }
    };

    window.viewPastPerio = async (id) => {
        try {
            const r = await fetch(`/atendimento/periodontograma/${id}`);
            const d = await r.json();
            if (d.dados) {
                const perioInput = document.getElementById('perioInput');
                if (perioInput) {
                    perioInput.value = JSON.stringify(d.dados);
                    // Trigger the existing loadPerio logic (which is in the partial's script)
                    // Wait, the loadPerio in the partial is private to the DOMContentLoaded.
                    // I'll make it global or just manually trigger it.
                    window.dispatchEvent(new CustomEvent('loadPerioData', { detail: d.dados }));
                }
                showToast('Exame carregado para visualização', 'fa-clock-rotate-left');
            }
        } catch(e) { showToast('Erro ao carregar histórico', 'fa-exclamation-triangle'); }
    };

    window.generateConsent = (planoItemId) => {
        // Find the procedure name from the UI or just open the modal
        // In a real app, this would fetch specific risks from the backend
        window.openDocModal('consentimento');
        showToast('Escolha um template de consentimento', 'fa-file-signature');
    };

    // === MILESTONE 6: PLAN & EVOLUTION INTERACTIONS ===

    window.onProcPlanoChange = function(selectEl) {
        const infoDiv = document.getElementById('procPlanoLinkInfo');
        const textSpan = document.getElementById('procPlanoLinkText');
        if (!selectEl || selectEl.value === '') {
            if (infoDiv) infoDiv.style.display = 'none';
            return;
        }
        const opt = selectEl.options[selectEl.selectedIndex];
        if (opt) {
            const proc = opt.dataset.proc || '';
            const dente = opt.dataset.dente || '';
            const valor = opt.dataset.valor || '0';
            const sessoes = opt.dataset.sessoes || '1';
            const realizadas = opt.dataset.realizadas || '0';
            
            document.getElementById('procProcedimento').value = proc;
            document.getElementById('procDenteRegiao').value = dente;
            document.getElementById('procValor').value = parseFloat(valor).toFixed(2);
            
            if (textSpan) {
                textSpan.textContent = `Vinculado ao plano: ${proc} (Sessão ${parseInt(realizadas) + 1}/${sessoes})`;
            }
            if (infoDiv) infoDiv.style.display = 'block';
        }
    };

    window.evolveFromPlano = function(planoItemId, procedimento, denteRegiao, valor, codigoTuss) {
        const selectEl = document.getElementById('procPlanoItemId');
        if (selectEl) {
            selectEl.value = planoItemId;
        }
        
        document.getElementById('procProcedimento').value = procedimento || '';
        document.getElementById('procDenteRegiao').value = denteRegiao || '';
        document.getElementById('procValor').value = parseFloat(valor || 0).toFixed(2);
        document.getElementById('procCodigoTuss').value = codigoTuss || '';
        
        const infoDiv = document.getElementById('procPlanoLinkInfo');
        const textSpan = document.getElementById('procPlanoLinkText');
        if (infoDiv && selectEl && selectEl.selectedIndex > 0) {
            const opt = selectEl.options[selectEl.selectedIndex];
            const sessoes = opt?.dataset.sessoes || '1';
            const realizadas = opt?.dataset.realizadas || '0';
            if (textSpan) {
                textSpan.textContent = `Vinculado ao plano: ${procedimento} (Sessão ${parseInt(realizadas) + 1}/${sessoes})`;
            }
            infoDiv.style.display = 'block';
        } else if (infoDiv) {
            infoDiv.style.display = 'none';
        }
        
        // Switch to appropriate tab or show modal
        openModal('procModal');
    };

    window.closeProcModal = function() {
        const form = document.getElementById('procForm');
        if (form) form.reset();
        const infoDiv = document.getElementById('procPlanoLinkInfo');
        if (infoDiv) infoDiv.style.display = 'none';
        closeModal('procModal');
    };

    window.deleteProcedimento = async function(consultaId, procedimentoId) {
        if (!confirm('Deseja realmente excluir este procedimento e atualizar o progresso do plano?')) return;
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const response = await fetch(`/atendimento/${consultaId}/procedimento/${procedimentoId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const res = await response.json();
            if (res.success || response.ok) {
                window.showToast?.('Procedimento excluído com sucesso', 'fa-trash');
                setTimeout(() => location.reload(), 400);
            } else {
                alert('Erro ao excluir procedimento.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao excluir procedimento.');
        }
    };

    window.editEvolucao = async function(registroId) {
        const modal = document.getElementById('evolucaoEditModal');
        if (!modal) return;
        
        document.getElementById('evolEditRegistroId').value = registroId;
        document.getElementById('evolEditNotas').value = '';
        document.getElementById('evolEditConduta').value = '';
        document.getElementById('evolEditOrientacoes').value = '';
        document.getElementById('evolEditIntercorrencias').value = '';
        
        document.getElementById('evolEditLockWarning').style.display = 'none';
        
        try {
            const response = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/evolucoes`);
            const data = await response.json();
            if (data.success && data.evolucoes) {
                const evol = data.evolucoes.find(e => e.id == registroId);
                if (evol) {
                    document.getElementById('evolEditNotas').value = evol.notas_clinicas || '';
                    document.getElementById('evolEditConduta').value = evol.conduta_realizada || '';
                    document.getElementById('evolEditOrientacoes').value = evol.orientacoes_paciente || '';
                    document.getElementById('evolEditIntercorrencias').value = evol.intercorrencias || '';
                    
                    const warningDiv = document.getElementById('evolEditLockWarning');
                    const warningText = document.getElementById('evolEditLockText');
                    
                    if (evol.is_locked) {
                        if (warningDiv && warningText) {
                            warningText.textContent = "Esta evolução está bloqueada para edição (mais de 24h).";
                            warningDiv.style.display = 'flex';
                            warningDiv.className = 'plano-alert error';
                        }
                    } else {
                        if (warningDiv && warningText) {
                            warningText.textContent = evol.lock_label;
                            warningDiv.style.display = 'flex';
                            warningDiv.className = 'plano-alert info';
                        }
                    }
                    
                    openModal('evolucaoEditModal');
                } else {
                    alert('Evolução não encontrada.');
                }
            } else {
                alert('Erro ao carregar evoluções.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao carregar evolução.');
        }
    };

    window.saveEvolucaoEdit = async function() {
        const registroId = document.getElementById('evolEditRegistroId').value;
        if (!registroId) return;
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        const payload = {
            notas_clinicas: document.getElementById('evolEditNotas').value,
            conduta_realizada: document.getElementById('evolEditConduta').value,
            orientacoes_paciente: document.getElementById('evolEditOrientacoes').value,
            intercorrencias: document.getElementById('evolEditIntercorrencias').value,
        };
        
        try {
            const response = await fetch(`/atendimento/evolucao/${registroId}`, {
                method: 'PUT',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });
            const res = await response.json();
            if (res.success) {
                window.showToast?.('Evolução atualizada com sucesso', 'fa-check');
                closeModal('evolucaoEditModal');
                setTimeout(() => location.reload(), 400);
            } else {
                alert(res.message || 'Erro ao salvar alterações.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao salvar evolução.');
        }
    };

    window.openPaymentModal = function(procId, valor) {
        currentPaymentProcId = procId;
        const display = document.getElementById('paymentValorDisplay');
        if (display) {
            display.textContent = 'R$ ' + parseFloat(valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        openModal('paymentModal');
    };

    window.confirmPayment = async function() {
        if (!currentPaymentProcId) return;
        
        const formaPagamento = document.getElementById('paymentFormaPagamento').value;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const response = await fetch(`/atendimento/${hasConsulta ? {{ $selectedConsulta?->id ?? '0' }} : 0}/procedimento/${currentPaymentProcId}/pagar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    forma_pagamento: formaPagamento
                })
            });
            const res = await response.json();
            if (res.success || response.ok) {
                window.showToast?.('Recebimento registrado com sucesso!', 'fa-dollar-sign');
                closeModal('paymentModal');
                setTimeout(() => location.reload(), 400);
            } else {
                alert('Erro ao registrar pagamento.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao registrar pagamento.');
        }
    };

    let currentLockFilter = 'all';
    
    window.filterEvolLock = function(lockStatus, btn) {
        document.querySelectorAll('.evolucao-lock-filter .plano-filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentLockFilter = lockStatus;
        filterEvolucoes();
    };
    
    window.filterEvolucoes = function() {
        const selectedProf = document.getElementById('evolFilterProfissional')?.value || 'all';
        const selectedPeriod = document.getElementById('evolFilterPeriodo')?.value || 'all';
        
        const now = new Date();
        
        document.querySelectorAll('.evolucao-card').forEach(card => {
            const cardProf = card.dataset.profissional || '';
            const cardDateIso = card.dataset.dateIso;
            const cardLock = card.dataset.lock || 'editable';
            
            const matchesProf = (selectedProf === 'all' || cardProf === selectedProf);
            const matchesLock = (currentLockFilter === 'all' || cardLock === currentLockFilter);
            
            let matchesPeriod = true;
            if (selectedPeriod !== 'all' && cardDateIso) {
                const cardDate = new Date(cardDateIso);
                const diffTime = Math.abs(now - cardDate);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                const maxDays = parseInt(selectedPeriod);
                matchesPeriod = (diffDays <= maxDays);
            }
            
            if (matchesProf && matchesLock && matchesPeriod) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
        
        const visibleCards = Array.from(document.querySelectorAll('.evolucao-card')).filter(c => c.style.display !== 'none');
        let emptyState = document.getElementById('evolucaoTimelineEmptyState');
        if (visibleCards.length === 0) {
            if (!emptyState) {
                const timeline = document.getElementById('evolucaoTimeline');
                emptyState = document.createElement('div');
                emptyState.id = 'evolucaoTimelineEmptyState';
                emptyState.className = 'empty-state';
                emptyState.style.marginTop = '12px';
                emptyState.innerHTML = `
                    <i class="fas fa-filter" style="font-size:2.5rem;color:var(--muted);margin-bottom:10px"></i>
                    <strong>Nenhuma evolução correspondente</strong>
                    <span>Nenhuma evolução atende aos filtros selecionados.</span>
                `;
                timeline?.appendChild(emptyState);
            } else {
                emptyState.style.display = 'block';
            }
        } else {
            if (emptyState) emptyState.style.display = 'none';
        }
    };

    // === ALERTAS CLÍNICOS E FARMÁCIA DO PACIENTE ===
    let diseaseAlertsCache = {};

    async function loadDiseaseAlerts() {
        const checkedBoxes = document.querySelectorAll('.doenca-checkbox:checked');
        const alertList = document.getElementById('dynamic-alerts-list');
        const alertContainer = document.getElementById('dynamic-clinical-alerts');
        
        if (!alertList || !alertContainer) return;
        
        if (checkedBoxes.length === 0) {
            alertList.innerHTML = '';
            alertContainer.style.display = 'none';
            return;
        }
        
        let alertsHtml = '';
        
        for (const cb of checkedBoxes) {
            const id = cb.value;
            let data = diseaseAlertsCache[id];
            if (!data) {
                try {
                    const r = await fetch(`/atendimento/doenca-detalhes/${id}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    data = await r.json();
                    diseaseAlertsCache[id] = data;
                } catch(e) {
                    console.error('Erro ao carregar detalhes da doença:', e);
                }
            }
            
            if (data) {
                let alertDetails = [];
                if (data.cuidados_odontologicos) {
                    alertDetails.push(`<strong>Cuidados recomendados:</strong> ${data.cuidados_odontologicos}`);
                }
                if (data.contraindicacoes) {
                    alertDetails.push(`<strong>Contraindicações:</strong> ${data.contraindicacoes}`);
                }
                
                if (alertDetails.length > 0) {
                    alertsHtml += `
                        <li style="margin-bottom:8px">
                            <span style="font-weight:700;color:#991b1b;display:block">${data.nome} (Grau de Alerta: <span style="text-transform:capitalize">${data.alerta_clinico_grau || 'médio'}</span>)</span>
                            <div style="margin-top:2px;padding-left:10px">${alertDetails.join('<br>')}</div>
                        </li>
                    `;
                }
            }
        }
        
        if (alertsHtml !== '') {
            alertList.innerHTML = alertsHtml;
            alertContainer.style.display = 'block';
        } else {
            alertList.innerHTML = '';
            alertContainer.style.display = 'none';
        }
    }

    function updatePharmacyDiseaseOptions() {
        const select = document.getElementById('add_med_doenca_id');
        if (!select) return;
        const currentVal = select.value;
        
        select.innerHTML = '<option value="">Selecione...</option>';
        
        document.querySelectorAll('.doenca-checkbox:checked').forEach(cb => {
            const id = cb.value;
            const label = cb.parentElement.textContent.trim();
            const option = document.createElement('option');
            option.value = id;
            option.textContent = label;
            if (id === currentVal) {
                option.selected = true;
            }
            select.appendChild(option);
        });
    }

    window.onConfigMedChange = function() {
        const select = document.getElementById('add_med_id');
        const inputNome = document.getElementById('add_med_nome');
        if (!select || !inputNome) return;
        
        const selectedOpt = select.options[select.selectedIndex];
        if (selectedOpt && selectedOpt.value !== '') {
            inputNome.value = selectedOpt.dataset.nome || '';
            inputNome.setAttribute('readonly', 'readonly');
        } else {
            inputNome.value = '';
            inputNome.removeAttribute('readonly');
        }
    };

    window.addPatientMedicine = async function(pacienteId) {
        const medId = document.getElementById('add_med_id').value;
        const nome = document.getElementById('add_med_nome').value;
        const dosagem = document.getElementById('add_med_dosagem').value;
        const frequencia = document.getElementById('add_med_frequencia').value;
        const indicacao = document.getElementById('add_med_indicacao').value;
        const doencaId = document.getElementById('add_med_doenca_id').value;
        const observacoes = document.getElementById('add_med_observacoes').value;
        
        if (!nome || !dosagem || !frequencia) {
            alert('Por favor, preencha os campos obrigatórios (Nome, Dosagem e Frequência).');
            return;
        }
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const response = await fetch('/atendimento/paciente-medicamento/adicionar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    paciente_id: pacienteId,
                    medicamento_id: medId || null,
                    nome_medicamento: nome,
                    dosagem: dosagem,
                    frequencia: frequencia,
                    indicacao: indicacao,
                    doenca_relacionada_id: doencaId || null,
                    observacoes: observacoes
                })
            });
            const res = await response.json();
            if (res.success) {
                window.showToast?.('Medicamento adicionado à farmácia do paciente!', 'fa-pills');
                
                const tableBody = document.querySelector('#patientMedicinesTable tbody');
                const noMedicinesRow = tableBody.querySelector('.no-medicines-row');
                if (noMedicinesRow) noMedicinesRow.remove();
                
                const tr = document.createElement('tr');
                tr.id = `med-row-${res.medicamento.id}`;
                tr.style.borderBottom = '1px solid #e2e8f0';
                tr.innerHTML = `
                    <td style="padding:8px"><strong>${res.medicamento.nome_medicamento}</strong></td>
                    <td style="padding:8px">${res.medicamento.dosagem}</td>
                    <td style="padding:8px">${res.medicamento.frequencia}</td>
                    <td style="padding:8px">${res.medicamento.indicacao}</td>
                    <td style="padding:8px"><span style="background:rgba(24,184,190,0.08);color:var(--accent-dark);padding:2px 8px;border-radius:99px;font-size:.76rem;font-weight:600">${res.medicamento.doenca_relacionada}</span></td>
                    <td style="padding:8px; text-align:center">
                        <button type="button" class="care-button is-danger is-small" style="padding:2px 8px;min-height:24px;font-size:.75rem" onclick="removePatientMedicine(${res.medicamento.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
                tableBody.appendChild(tr);
                
                document.getElementById('add_med_id').value = '';
                document.getElementById('add_med_nome').value = '';
                document.getElementById('add_med_nome').removeAttribute('readonly');
                document.getElementById('add_med_dosagem').value = '';
                document.getElementById('add_med_frequencia').value = '';
                document.getElementById('add_med_indicacao').value = '';
                document.getElementById('add_med_doenca_id').value = '';
                document.getElementById('add_med_observacoes').value = '';
            } else {
                alert('Erro ao adicionar medicamento.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao adicionar medicamento.');
        }
    };

    window.removePatientMedicine = async function(medId) {
        if (!confirm('Deseja remover este medicamento da farmácia do paciente?')) return;
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
            
        try {
            const response = await fetch(`/atendimento/paciente-medicamento/${medId}/remover`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const res = await response.json();
            if (res.success) {
                window.showToast?.('Medicamento removido com sucesso!', 'fa-trash');
                const row = document.getElementById(`med-row-${medId}`);
                if (row) row.remove();
                
                const tableBody = document.querySelector('#patientMedicinesTable tbody');
                if (tableBody.children.length === 0) {
                    tableBody.innerHTML = '<tr class="no-medicines-row"><td colspan="6" style="padding:12px; text-align:center; color:var(--muted)">Nenhum medicamento cadastrado para o paciente.</td></tr>';
                }
            } else {
                alert('Erro ao remover medicamento.');
            }
        } catch(e) {
            console.error(e);
            alert('Erro de rede ao remover medicamento.');
        }
    };

    // Attach listeners
    document.querySelectorAll('.doenca-checkbox').forEach(cb => {
        cb.addEventListener('change', () => {
            loadDiseaseAlerts();
            updatePharmacyDiseaseOptions();
        });
    });

    // Run initial loaders
    loadDiseaseAlerts();
    updatePharmacyDiseaseOptions();
});
</script>
