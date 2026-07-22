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
                    <button type="button" class="tooth-status-btn" data-tone="extracted" title="Extraído / Ausente">
                        <span class="tooth-status-dot extracted" style="background:#ef4444;color:#fff;font-size:10px;display:inline-flex;align-items:center;justify-content:center;font-weight:900">✕</span> Extraído
                    </button>
                </div>
            </div>

            {{-- Condição --}}
            <div class="tooth-panel-section">
                <div class="section-title">Condições do dente</div>
                <div class="conditions-checklist">
                    @foreach($condicoesDisponiveis as $cond)
                        <label class="condition-checkbox-item">
                            <input type="checkbox" value="{{ $cond->id }}" data-codigo="{{ $cond->codigo }}" data-cor="{{ $cond->cor_legenda }}" class="tooth-cond-checkbox" @disabled($readOnly)>
                            <span class="condition-color-dot" style="background-color: {{ $cond->cor_legenda }}"></span>
                            {{ $cond->nome }}
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Face / Localização da condição --}}
            <div class="tooth-panel-section" id="faceSectionWrapper">
                <div class="section-title">
                    <i class="fas fa-map-marker-alt" style="color:var(--accent);margin-right:4px"></i>
                    Face / Localização da condição
                </div>
                <div class="face-options" id="faceOptions">
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="" id="faceGeral" @disabled($readOnly) checked>
                        <span class="face-radio-icon">🦷</span> Geral
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="oclusal" id="faceOclusal" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#3b82f6"></span> Oclusal
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="vestibular" id="faceVestibular" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#ef4444"></span> Vestibular
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="lingual" id="faceLingual" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#14b8a6"></span> Lingual
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="mesial" id="faceMesial" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#f59e0b"></span> Mesial
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="distal" id="faceDistal" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#10b981"></span> Distal
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="cervical" id="faceCervical" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#8b5cf6"></span> Cervical
                    </label>
                    <label class="face-radio-label">
                        <input type="radio" name="tooth_face" value="pino" id="facePino" @disabled($readOnly)>
                        <span class="face-radio-icon face-dot" style="background:#6366f1"></span> Pino / Canal
                    </label>
                </div>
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

            {{-- Exames do dente --}}
            <div class="tooth-panel-section" style="border-top:1px solid #f1f5f9;padding-top:14px">
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span class="section-title">🔬 Exames do Dente</span>
                    @if(!$readOnly)
                    <button type="button" class="quick-exam-btn" onclick="quickRequestExam()"><i class="fas fa-plus"></i> Solicitar</button>
                    @endif
                </div>
                <div class="tooth-history-list" id="toothExamsList">
                    <span style="color:var(--muted);font-size:.8rem">Nenhum exame para este dente.</span>
                </div>
            </div>

            {{-- Plano de tratamento --}}
            <div class="tooth-panel-section" style="border-top:1px solid #f1f5f9;padding-top:14px">
                <span class="section-title">📋 Plano de Tratamento</span>
                <div class="tooth-history-list" id="toothPlansList">
                    <span style="color:var(--muted);font-size:.8rem">Nenhum procedimento planejado.</span>
                </div>
            </div>

            {{-- Histórico de evoluções --}}
            <div class="tooth-panel-section" style="border-top:1px solid #f1f5f9;padding-top:14px">
                <span class="section-title">📜 Histórico de Evoluções</span>
                <div class="tooth-history-list" id="toothEvolucoesList">
                    <span style="color:var(--muted);font-size:.8rem">Nenhum histórico para este dente.</span>
                </div>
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
