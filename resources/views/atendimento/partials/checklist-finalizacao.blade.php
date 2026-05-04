{{-- Checklist de Finalização --}}
<div class="modal-overlay" id="checklistModal">
    <div class="modal-box" style="max-width:540px">
        <h3 style="display:flex;align-items:center;gap:10px">
            <i class="fas fa-clipboard-check" style="color:var(--accent-dark)"></i> Checklist de Finalização
        </h3>
        <p style="color:var(--muted);font-size:.86rem;margin-bottom:18px">Revise os itens antes de finalizar o atendimento. Itens obrigatórios devem ser preenchidos ou marcados como "não necessário".</p>

        <div class="checklist-items" id="checklistItems">
            {{-- SEÇÃO: BLOQUEANTE --}}
            <div class="checklist-section-title">Obrigatório (Bloqueante)</div>
            
            {{-- Identificação Mínima --}}
            @php 
                $hasMinId = !empty($patient['name']) && !empty($patient['cpf']) && $patient['cpf'] !== 'CPF não informado';
            @endphp
            <div class="checklist-row" data-field="identificacao" data-type="blocking" data-status="{{ $hasMinId ? 'ok' : 'pending' }}">
                <div class="checklist-indicator"><i class="fas {{ $hasMinId ? 'fa-circle-check ok' : 'fa-circle-xmark pending' }}"></i></div>
                <div class="checklist-label">
                    <strong>Identificação do paciente</strong>
                    <span>{{ $hasMinId ? 'Dados básicos conferidos' : 'Nome ou CPF ausente/incompleto' }}</span>
                </div>
            </div>

            {{-- Evolução clínica --}}
            @php $hasEvolucao = $registro?->queixa_principal || $registro?->exame_clinico || $registro?->conduta_realizada; @endphp
            <div class="checklist-row" data-field="evolucao" data-type="blocking" data-status="{{ $hasEvolucao ? 'ok' : 'pending' }}">
                <div class="checklist-indicator"><i class="fas {{ $hasEvolucao ? 'fa-circle-check ok' : 'fa-circle-xmark pending' }}"></i></div>
                <div class="checklist-label">
                    <strong>Evolução clínica preenchida</strong>
                    <span>{{ $hasEvolucao ? 'Campos clínicos preenchidos' : 'Evolução vazia (obrigatório)' }}</span>
                </div>
            </div>

            {{-- Confirmação profissional --}}
            <div class="checklist-row" data-field="confirmacao" data-type="blocking" data-status="pending">
                <div class="checklist-indicator"><i class="fas fa-circle-exclamation pending"></i></div>
                <div class="checklist-label">
                    <strong>Assinatura digital profissional</strong>
                    <span>Confirmo a veracidade das informações</span>
                </div>
                <label class="checklist-skip">
                    <input type="checkbox" name="ck_profissional_confirm" class="checklist-skip-input checklist-confirm-input" id="profConfirm">
                    <span>Assinar</span>
                </label>
            </div>

            {{-- SEÇÃO: AVISO FORTE --}}
            <div class="checklist-section-title warning">Avisos e Alertas (Recomendado)</div>

            {{-- Anamnese --}}
            <div class="checklist-row" data-field="anamnese" data-type="warning" data-status="{{ $anamnese?->preenchida_em ? 'ok' : 'pending' }}">
                <div class="checklist-indicator"><i class="fas {{ $anamnese?->preenchida_em ? 'fa-circle-check ok' : 'fa-triangle-exclamation pending' }}"></i></div>
                <div class="checklist-label">
                    <strong>Anamnese atualizada</strong>
                    <span>{{ $anamnese?->preenchida_em ? 'Preenchida' : 'Paciente sem anamnese recente' }}</span>
                </div>
                <label class="checklist-skip">
                    <input type="checkbox" name="ck_anamnese_skip" class="checklist-skip-input" {{ $anamnese?->preenchida_em ? 'disabled' : '' }}>
                    <span>Ignorar</span>
                </label>
            </div>

            {{-- Alertas clínicos --}}
            <div class="checklist-row" data-field="alertas" data-type="warning" data-status="pending">
                <div class="checklist-indicator"><i class="fas fa-triangle-exclamation pending"></i></div>
                <div class="checklist-label">
                    <strong>Alertas clínicos revisados</strong>
                    <span>Confirme a revisão de alergias/riscos</span>
                </div>
                <label class="checklist-skip">
                    <input type="checkbox" name="ck_alertas_ok" class="checklist-skip-input">
                    <span>Revisado</span>
                </label>
            </div>

            {{-- Retorno --}}
            @php $hasRetorno = !empty($registro?->retorno_recomendado); @endphp
            <div class="checklist-row" data-field="retorno" data-type="warning" data-status="{{ $hasRetorno ? 'ok' : 'pending' }}">
                <div class="checklist-indicator"><i class="fas {{ $hasRetorno ? 'fa-circle-check ok' : 'fa-triangle-exclamation pending' }}"></i></div>
                <div class="checklist-label">
                    <strong>Agendamento de retorno</strong>
                    <span>{{ $hasRetorno ? 'Definido: ' . $registro->retorno_recomendado : 'Nenhum retorno previsto' }}</span>
                </div>
                <label class="checklist-skip">
                    <input type="checkbox" name="ck_retorno_skip" class="checklist-skip-input" {{ $hasRetorno ? 'disabled' : '' }}>
                    <span>N/A</span>
                </label>
            </div>

            {{-- SEÇÃO: INFORMATIVO --}}
            <div class="checklist-section-title info">Informativo</div>

            {{-- Pesquisa de Satisfação --}}
            <div class="checklist-row" data-type="info" style="background:rgba(24,184,190,0.03)">
                <div class="checklist-indicator"><i class="fas fa-star" style="color:var(--accent)"></i></div>
                <div class="checklist-label">
                    <strong>Pesquisa NPS</strong>
                    <span>Enviar link via WhatsApp após finalizar</span>
                </div>
                <label class="checklist-skip">
                    <input type="checkbox" name="send_nps" id="sendNps" checked>
                    <span>Enviar</span>
                </label>
            </div>
        </div>

        {{-- Pendências --}}
        <div class="checklist-pending-notice" id="checklistPending" style="display:none">
            <i class="fas fa-triangle-exclamation"></i>
            <span>Existem itens pendentes. Marque como "N/A" ou preencha antes de finalizar.</span>
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:18px">
            <button type="button" class="care-button is-secondary" onclick="closeModal('checklistModal')">
                <i class="far fa-floppy-disk"></i><span>Salvar rascunho</span>
            </button>
            <button type="button" class="care-button is-primary" id="confirmFinishBtn" onclick="confirmFinish()" disabled>
                <i class="fas fa-check-double"></i><span>Confirmar finalização</span>
            </button>
        </div>
    </div>
</div>
