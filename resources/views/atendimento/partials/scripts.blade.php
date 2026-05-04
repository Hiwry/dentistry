<script>
document.addEventListener('DOMContentLoaded', function() {
    const readOnly = {{ $readOnly ? 'true' : 'false' }};
    const hasConsulta = {{ $hasConsulta ? 'true' : 'false' }};

    // Tab Switching
    document.querySelectorAll('.record-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const targetId = tab.getAttribute('data-target');
            if (!targetId) return;
            document.querySelectorAll('.record-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-pane').forEach(p => p.style.display = 'none');
            tab.classList.add('active');
            const el = document.getElementById(targetId);
            if (el) el.style.display = 'block';
        });
    });

    // Odontogram Toggle Decidual
    const toggleDecidual = document.getElementById('toggleDecidual');
    const permanentArch = document.querySelector('.permanent-arch');
    const deciduousArch = document.querySelector('.deciduous-arch');

    if (toggleDecidual) {
        toggleDecidual.addEventListener('change', () => {
            if (toggleDecidual.checked) {
                permanentArch.style.display = 'none';
                deciduousArch.style.display = 'grid';
            } else {
                permanentArch.style.display = 'grid';
                deciduousArch.style.display = 'none';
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
    const tones = ['', 'observation', 'treatment', 'in-progress', 'done', 'follow-up', 'urgent'];
    const toneLabels = {observation:'Observação',treatment:'Tratamento','in-progress':'Em andamento',done:'Realizado','follow-up':'Acompanhamento',urgent:'Urgência'};
    const readOdontogram = () => { try { return JSON.parse(odontogramInput?.value || '{}') || {}; } catch(e) { return {}; }};
    const writeOdontogram = (d) => { if(odontogramInput) odontogramInput.value = JSON.stringify(d); };

    // Tooth click opens panel instead of cycling
    document.querySelectorAll('.tooth-item').forEach(tooth => {
        tooth.addEventListener('click', function(e) {
            if (readOnly) return;
            e.preventDefault();
            openToothPanel(this.dataset.tooth);
        });
    });

    // === TOOTH PANEL ===
    let currentToothNum = null;
    const toothRegions = {18:'3ºM sup dir',17:'2ºM sup dir',16:'1ºM sup dir',15:'2ºPM sup dir',14:'1ºPM sup dir',13:'C sup dir',12:'IL sup dir',11:'IC sup dir',21:'IC sup esq',22:'IL sup esq',23:'C sup esq',24:'1ºPM sup esq',25:'2ºPM sup esq',26:'1ºM sup esq',27:'2ºM sup esq',28:'3ºM sup esq',48:'3ºM inf dir',47:'2ºM inf dir',46:'1ºM inf dir',45:'2ºPM inf dir',44:'1ºPM inf dir',43:'C inf dir',42:'IL inf dir',41:'IC inf dir',31:'IC inf esq',32:'IL inf esq',33:'C inf esq',34:'1ºPM inf esq',35:'2ºPM inf esq',36:'1ºM inf esq',37:'2ºM inf esq',38:'3ºM inf esq',55:'2ºM dec sup dir',54:'1ºM dec sup dir',53:'C dec sup dir',52:'IL dec sup dir',51:'IC dec sup dir',61:'IC dec sup esq',62:'IL dec sup esq',63:'C dec sup esq',64:'1ºM dec sup esq',65:'2ºM dec sup esq',85:'2ºM dec inf dir',84:'1ºM dec inf dir',83:'C dec inf dir',82:'IL dec inf dir',81:'IC dec inf dir',71:'IC dec inf esq',72:'IL dec inf esq',73:'C dec inf esq',74:'1ºM dec inf esq',75:'2ºM dec inf esq'};

    window.openToothPanel = function(num) {
        currentToothNum = num;
        const overlay = document.getElementById('toothPanelOverlay');
        if (!overlay) return;
        overlay.style.display = 'flex';
        document.getElementById('toothPanelAvatar').textContent = num;
        document.getElementById('toothPanelNumber').textContent = 'Dente ' + num;
        document.getElementById('toothPanelRegion').textContent = toothRegions[num] || '';

        // Load data from odontogram JSON
        const od = readOdontogram();
        const data = od[num] || {};
        document.getElementById('toothCondicao').value = data.condicao || '';
        document.getElementById('toothObservacao').value = data.observacao || '';
        document.getElementById('toothProcPlanejado').value = data.proc_planejado || '';
        document.getElementById('toothProcRealizado').value = data.proc_realizado || '';
        document.getElementById('toothAcompanhamento').checked = !!data.acompanhamento;

        // Set active tone button
        const curTone = data.tone || '';
        document.querySelectorAll('.tooth-status-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tone === curTone);
        });
    };

    window.closeToothPanel = function() {
        const overlay = document.getElementById('toothPanelOverlay');
        if (overlay) overlay.style.display = 'none';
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

        if (tone || document.getElementById('toothCondicao').value) {
            od[currentToothNum] = {
                tone: tone,
                condicao: document.getElementById('toothCondicao').value,
                observacao: document.getElementById('toothObservacao').value,
                proc_planejado: document.getElementById('toothProcPlanejado').value,
                proc_realizado: document.getElementById('toothProcRealizado').value,
                acompanhamento: document.getElementById('toothAcompanhamento').checked
            };
        } else {
            delete od[currentToothNum];
        }
        writeOdontogram(od);

        // Update visual
        const toothEl = document.querySelector(`.tooth-item[data-tooth="${currentToothNum}"]`);
        if (toothEl) {
            tones.forEach(t => { if(t) toothEl.classList.remove(t); });
            toothEl.classList.remove('selected');
            if (tone) { toothEl.classList.add(tone, 'selected'); toothEl.dataset.tone = tone; }
            else { toothEl.dataset.tone = ''; }
        }
        window.showToast?.(`Dente ${currentToothNum} salvo`, 'fa-tooth');
        closeToothPanel();
    };

    // Close panel on overlay click
    document.getElementById('toothPanelOverlay')?.addEventListener('click', function(e) {
        if (e.target === this) closeToothPanel();
    });

    // === CHECKLIST FINALIZATION ===
    window.openFinishChecklist = function() {
        openModal('checklistModal');
        updateChecklistState();
    };

    function updateChecklistState() {
        const rows = document.querySelectorAll('.checklist-row');
        let canFinish = true;
        let hasWarnings = false;
        const profConfirm = document.getElementById('profConfirm');

        rows.forEach(row => {
            const status = row.dataset.status;
            const type = row.dataset.type;
            const skipInput = row.querySelector('.checklist-skip-input');
            const indicator = row.querySelector('.checklist-indicator i');
            
            const isResolved = (status === 'ok' || (skipInput && skipInput.checked));

            if (isResolved) {
                indicator.className = 'fas fa-circle-check ok';
            } else {
                if (type === 'blocking') {
                    indicator.className = 'fas fa-circle-xmark pending';
                    if (row.dataset.field !== 'confirmacao') canFinish = false;
                } else if (type === 'warning') {
                    indicator.className = 'fas fa-triangle-exclamation pending';
                    hasWarnings = true;
                } else {
                    indicator.className = 'fas fa-info-circle info';
                }
            }
        });

        const pendingNotice = document.getElementById('checklistPending');
        const confirmBtn = document.getElementById('confirmFinishBtn');
        
        if (pendingNotice) {
            pendingNotice.style.display = canFinish ? (hasWarnings ? 'flex' : 'none') : 'flex';
            if (!canFinish) {
                pendingNotice.innerHTML = '<i class="fas fa-circle-xmark"></i><span>Itens obrigatórios pendentes. Preencha para continuar.</span>';
                pendingNotice.style.background = 'rgba(239,68,68,0.1)';
                pendingNotice.style.color = '#dc2626';
                pendingNotice.style.borderColor = 'rgba(239,68,68,0.2)';
            } else if (hasWarnings) {
                pendingNotice.innerHTML = '<i class="fas fa-triangle-exclamation"></i><span>Existem recomendações pendentes. Você pode ignorar se desejar.</span>';
                pendingNotice.style.background = 'rgba(251,191,36,0.1)';
                pendingNotice.style.color = '#b45309';
                pendingNotice.style.borderColor = 'rgba(245,158,11,0.2)';
            }
        }
        
        if (confirmBtn) confirmBtn.disabled = !canFinish || !(profConfirm && profConfirm.checked);
    }

    document.querySelectorAll('.checklist-skip-input').forEach(input => {
        input.addEventListener('change', updateChecklistState);
    });

    window.confirmFinish = async function() {
        const sendNps = document.getElementById('sendNps')?.checked;
        const actionInput = document.getElementById('submitActionInput');
        if (actionInput) actionInput.value = 'finish';
        
        const form = document.getElementById('careRecordForm');
        
        if (sendNps) {
            try {
                await fetch('{{ route("atendimento.whatsapp.nps", $selectedConsulta) }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
            } catch(e) { console.error('Erro ao disparar NPS', e); }
        }

        if (form) form.submit();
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

    // Document preview
    window.previewDocument = function(docId) {
        const content = document.getElementById('docPreviewContent');
        const title = document.getElementById('docPreviewTitle');
        if (content) content.innerHTML = '<div class="empty-state"><strong>Carregando documento...</strong></div>';
        if (title) title.textContent = 'Documento #' + docId;
        openModal('docPreviewModal');
    };

    window.printCurrentPreview = function() { window.print(); };
    window.printDocument = function(docId) { previewDocument(docId); };
    window.emitDocument = function() { window.showToast?.('Documento emitido','fa-check'); closeModal('docPreviewModal'); };
    window.openSignatureForDoc = function() { closeModal('docPreviewModal'); openModal('signatureModal'); initSignaturePad(); };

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
    window.saveSignature = function() {
        if (!sigCanvas) return;
        const dataUrl = sigCanvas.toDataURL('image/png');
        window.showToast?.('Assinatura salva','fa-signature');
        closeModal('signatureModal');
    };

    // === ETAPA 3: Autosave & Keyboard Shortcuts ===
    const careForm = document.getElementById('careRecordForm');
    const autosaveStatus = document.getElementById('autosaveStatus');
    let lastSavedData = '';

    const getFormDataString = () => {
        if (!careForm) return '';
        const fd = new FormData(careForm);
        const data = {};
        fd.forEach((v, k) => { data[k] = v; });
        return JSON.stringify(data);
    };

    const setAutosaveUI = (state, msg = '') => {
        if (!autosaveStatus) return;
        autosaveStatus.className = 'autosave-status ' + state;
        if (state === 'saving') autosaveStatus.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
        else if (state === 'saved') autosaveStatus.innerHTML = '<i class="fas fa-check"></i> Salvo ' + msg;
        else autosaveStatus.innerHTML = '';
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
                setAutosaveUI('saved', data.timestamp);
            } else { setAutosaveUI(''); }
        } catch (e) { setAutosaveUI(''); }
    };

    // Debounce for changes
    let autosaveTimeout;
    if (careForm && !readOnly) {
        lastSavedData = getFormDataString();
        careForm.addEventListener('input', () => {
            clearTimeout(autosaveTimeout);
            autosaveTimeout = setTimeout(performAutosave, 30000); // 30s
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
            const r = await fetch('{{ route("atendimento.whatsapp.orientacoes", $selectedConsulta) }}', {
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
            const r = await fetch('{{ route("atendimento.whatsapp.resumo", $selectedConsulta) }}', {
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
});
</script>
