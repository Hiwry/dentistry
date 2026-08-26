{{-- Modal de Validação de Finalização / Informações Pendentes --}}
<div class="modal-overlay" id="checklistModal">
    <div class="modal-box" style="max-width:520px;border-radius:20px;padding:24px;">
        <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:16px;">
            <div style="width:42px;height:42px;border-radius:12px;background:#fef3c7;color:#b45309;display:grid;place-items:center;font-size:1.2rem;flex-shrink:0;">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div>
                <h3 style="font-size:1.15rem;font-weight:800;color:#0f172a;margin:0 0 4px 0;letter-spacing:-0.02em;">Existem informações pendentes</h3>
                <p style="color:#64748b;font-size:0.86rem;margin:0;line-height:1.45;">Algumas etapas do atendimento ainda não foram preenchidas.</p>
            </div>
        </div>

        <div class="checklist-items" id="checklistItems" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:12px 14px;display:grid;gap:8px;margin-bottom:18px;">
            {{-- Identificação Mínima --}}
            @php 
                $hasMinId = !empty($patient['name']) && !empty($patient['cpf']) && $patient['cpf'] !== 'CPF não informado';
            @endphp
            <div class="checklist-row" data-field="identificacao" data-type="blocking" data-status="{{ $hasMinId ? 'ok' : 'pending' }}" style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid #edf2f7;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas {{ $hasMinId ? 'fa-circle-check' : 'fa-circle-xmark' }}" style="color:{{ $hasMinId ? '#10b981' : '#ef4444' }};font-size:0.95rem;"></i>
                    <div>
                        <strong style="font-size:0.86rem;color:#0f172a;display:block;">Identificação do paciente</strong>
                        <span style="font-size:0.75rem;color:#64748b;">{{ $hasMinId ? 'Dados básicos conferidos' : 'Nome ou CPF incompleto' }}</span>
                    </div>
                </div>
                <span class="status-tag {{ $hasMinId ? 'finished' : 'scheduled' }}" style="font-size:0.7rem;">
                    {{ $hasMinId ? 'OK' : 'Pendente' }}
                </span>
            </div>

            {{-- Anamnese --}}
            @php $hasAnamnese = (bool)$anamnese?->preenchida_em; @endphp
            <div class="checklist-row" data-field="anamnese" data-type="warning" data-status="{{ $hasAnamnese ? 'ok' : 'pending' }}" style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid #edf2f7;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas {{ $hasAnamnese ? 'fa-circle-check' : 'fa-triangle-exclamation' }}" style="color:{{ $hasAnamnese ? '#10b981' : '#f59e0b' }};font-size:0.95rem;"></i>
                    <div>
                        <strong style="font-size:0.86rem;color:#0f172a;display:block;">Anamnese clínica</strong>
                        <span style="font-size:0.75rem;color:#64748b;">{{ $hasAnamnese ? 'Anamnese atualizada' : 'Sem anamnese preenchida recente' }}</span>
                    </div>
                </div>
                <span class="status-tag {{ $hasAnamnese ? 'finished' : 'scheduled' }}" style="font-size:0.7rem;">
                    {{ $hasAnamnese ? 'OK' : 'Pendente' }}
                </span>
            </div>

            {{-- Evolução clínica --}}
            @php $hasEvolucao = !empty($registro?->queixa_principal) || !empty($registro?->exame_clinico) || !empty($registro?->conduta_realizada) || !empty($registro?->notas_clinicas); @endphp
            <div class="checklist-row" data-field="evolucao" data-type="blocking" data-status="{{ $hasEvolucao ? 'ok' : 'pending' }}" style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid #edf2f7;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas {{ $hasEvolucao ? 'fa-circle-check' : 'fa-circle-xmark' }}" style="color:{{ $hasEvolucao ? '#10b981' : '#ef4444' }};font-size:0.95rem;"></i>
                    <div>
                        <strong style="font-size:0.86rem;color:#0f172a;display:block;">Evolução e conduta clínica</strong>
                        <span style="font-size:0.75rem;color:#64748b;">{{ $hasEvolucao ? 'Notas e conduta preenchidas' : 'Campos clínicos não informados' }}</span>
                    </div>
                </div>
                <span class="status-tag {{ $hasEvolucao ? 'finished' : 'scheduled' }}" style="font-size:0.7rem;">
                    {{ $hasEvolucao ? 'OK' : 'Pendente' }}
                </span>
            </div>

            {{-- Odontograma / Plano --}}
            @php $hasPlano = !empty($registro?->plano_dia) || !empty($registro?->odontograma); @endphp
            <div class="checklist-row" data-field="plano" data-type="info" data-status="{{ $hasPlano ? 'ok' : 'pending' }}" style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <i class="fas {{ $hasPlano ? 'fa-circle-check' : 'fa-circle-info' }}" style="color:{{ $hasPlano ? '#10b981' : '#94a3b8' }};font-size:0.95rem;"></i>
                    <div>
                        <strong style="font-size:0.86rem;color:#0f172a;display:block;">Plano de tratamento / Odontograma</strong>
                        <span style="font-size:0.75rem;color:#64748b;">{{ $hasPlano ? 'Procedimentos registrados' : 'Nenhum procedimento específico marcado' }}</span>
                    </div>
                </div>
                <span class="status-tag {{ $hasPlano ? 'finished' : 'scheduled' }}" style="font-size:0.7rem;">
                    {{ $hasPlano ? 'OK' : 'Opcional' }}
                </span>
            </div>
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
            <button type="button" class="care-btn-secondary" onclick="closeModal('checklistModal')">
                <i class="fas fa-pencil"></i>
                <span>Continuar preenchendo</span>
            </button>
            <button type="button" class="care-btn-primary" id="confirmFinishAnywayBtn" onclick="confirmFinishAnyway()">
                <i class="fas fa-check"></i>
                <span>Finalizar mesmo assim</span>
            </button>
        </div>
    </div>
</div>

