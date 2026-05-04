{{-- Tooth Detail Panel (Drawer) --}}
<div class="tooth-panel-overlay" id="toothPanelOverlay" style="display:none">
    <div class="tooth-panel" id="toothPanel">
        <div class="tooth-panel-header">
            <div class="tooth-panel-title">
                <div class="tooth-panel-avatar" id="toothPanelAvatar">--</div>
                <div>
                    <h3 id="toothPanelNumber">Dente --</h3>
                    <span class="tooth-panel-region" id="toothPanelRegion">--</span>
                </div>
            </div>
            <button type="button" class="ghost-icon-button" onclick="closeToothPanel()">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="tooth-panel-body">
            {{-- Status visual --}}
            <div class="tooth-panel-section">
                <div class="section-title">Status do dente</div>
                <div class="tooth-status-options">
                    <button type="button" class="tooth-status-btn" data-tone="" title="Sem marcação">
                        <span class="tooth-status-dot neutral"></span> Nenhum
                    </button>
                    <button type="button" class="tooth-status-btn" data-tone="observation" title="Observação">
                        <span class="tooth-status-dot obs"></span> Observação
                    </button>
                    <button type="button" class="tooth-status-btn" data-tone="treatment" title="Tratamento planejado">
                        <span class="tooth-status-dot treat"></span> Tratamento
                    </button>
                    <button type="button" class="tooth-status-btn" data-tone="in-progress" title="Em andamento">
                        <span class="tooth-status-dot progress"></span> Em andamento
                    </button>
                    <button type="button" class="tooth-status-btn" data-tone="done" title="Realizado">
                        <span class="tooth-status-dot completed"></span> Realizado
                    </button>
                    <button type="button" class="tooth-status-btn" data-tone="follow-up" title="Acompanhamento">
                        <span class="tooth-status-dot followup"></span> Acompanhamento
                    </button>
                    <button type="button" class="tooth-status-btn" data-tone="urgent" title="Urgência">
                        <span class="tooth-status-dot urgency"></span> Urgência
                    </button>
                </div>
            </div>

            {{-- Condição --}}
            <div class="tooth-panel-section">
                <div class="section-title">Condição</div>
                <input type="text" class="care-input tooth-panel-input" id="toothCondicao" placeholder="Ex: Cárie oclusal, fratura, ausente" @readonly($readOnly)>
            </div>

            {{-- Observação --}}
            <div class="tooth-panel-section">
                <div class="section-title">Observação clínica</div>
                <textarea class="care-textarea tooth-panel-input" id="toothObservacao" rows="2" placeholder="Detalhes do achado clínico" @readonly($readOnly)></textarea>
            </div>

            {{-- Procedimento planejado --}}
            <div class="tooth-panel-section">
                <div class="section-title">Procedimento planejado</div>
                <input type="text" class="care-input tooth-panel-input" id="toothProcPlanejado" placeholder="Ex: Restauração direta, exodontia" @readonly($readOnly)>
            </div>

            {{-- Procedimento realizado --}}
            <div class="tooth-panel-section">
                <div class="section-title">Procedimento realizado</div>
                <input type="text" class="care-input tooth-panel-input" id="toothProcRealizado" placeholder="Registre o que foi feito" @readonly($readOnly)>
            </div>

            {{-- Acompanhamento --}}
            <div class="tooth-panel-section">
                <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;font-weight:700;cursor:pointer">
                    <input type="checkbox" id="toothAcompanhamento" style="width:18px;height:18px;accent-color:var(--accent)" @disabled($readOnly)>
                    Necessita acompanhamento
                </label>
            </div>
        </div>

        @if(!$readOnly)
        <div class="tooth-panel-footer">
            <button type="button" class="care-button is-secondary is-small" onclick="closeToothPanel()">Cancelar</button>
            <button type="button" class="care-button is-primary is-small" onclick="saveToothPanel()">
                <i class="fas fa-save"></i> Salvar dente
            </button>
        </div>
        @endif
    </div>
</div>
