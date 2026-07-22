{{-- Evolução Clínica Tab - Timeline of all patient clinical evolutions --}}
<div style="display:grid;gap:20px">
    {{-- Header with filters --}}
    <div class="plan-card">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
            <span>📋 Evolução Clínica do Paciente</span>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <select id="evolFilterProfissional" class="care-input" style="min-width:140px;min-height:36px;font-size:.82rem" onchange="filterEvolucoes()">
                    <option value="all">Todos profissionais</option>
                    @foreach($profissionais as $prof)
                    <option value="{{ $prof->name }}">{{ $prof->name }}</option>
                    @endforeach
                </select>
                <select id="evolFilterPeriodo" class="care-input" style="min-width:120px;min-height:36px;font-size:.82rem" onchange="filterEvolucoes()">
                    <option value="all">Todo período</option>
                    <option value="30">Últimos 30 dias</option>
                    <option value="90">Últimos 90 dias</option>
                    <option value="180">Últimos 6 meses</option>
                    <option value="365">Último ano</option>
                </select>
                <div class="evolucao-lock-filter" style="display:flex;gap:4px">
                    <button type="button" class="plano-filter-btn active" data-filter="all" onclick="filterEvolLock('all', this)">Todas</button>
                    <button type="button" class="plano-filter-btn" data-filter="editable" onclick="filterEvolLock('editable', this)"><i class="fas fa-pen" style="font-size:.7rem"></i> Editáveis</button>
                    <button type="button" class="plano-filter-btn" data-filter="locked" onclick="filterEvolLock('locked', this)"><i class="fas fa-lock" style="font-size:.7rem"></i> Bloqueadas</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Timeline --}}
    <div class="evolucao-timeline" id="evolucaoTimeline">
        @if($evolucoesPaciente->count() > 0)
        @foreach($evolucoesPaciente as $evol)
        @php
            $procsEvol = \App\Models\ProcedimentoRealizado::where('consulta_id', $evol->consulta_id)->with('planoItem')->get();
            $anexosEvol = \App\Models\AnexoClinico::where('consulta_id', $evol->consulta_id)->get();
            $profName = $evol->profissional?->name ?? $evol->consulta?->profissional?->name ?? 'Dentista';
            $tipoConsulta = $evol->consulta?->tipoConsulta?->nome ?? 'Consulta';
        @endphp
        <div class="evolucao-card {{ $evol->isLocked() ? 'locked' : 'editable' }}"
             data-registro-id="{{ $evol->id }}"
             data-profissional="{{ $profName }}"
             data-date-iso="{{ $evol->finalizado_em?->toIso8601String() }}"
             data-lock="{{ $evol->isLocked() ? 'locked' : 'editable' }}">
            {{-- Timeline dot --}}
            <div class="evolucao-dot {{ $evol->isLocked() ? 'locked' : 'editable' }}">
                <i class="fas {{ $evol->isLocked() ? 'fa-lock' : 'fa-pen' }}"></i>
            </div>

            {{-- Card Content --}}
            <div class="evolucao-card-inner">
                {{-- Header --}}
                <div class="evolucao-header">
                    <div class="evolucao-header-left">
                        <div class="evolucao-avatar">{{ collect(explode(' ', $profName))->filter()->take(2)->map(fn($p) => mb_strtoupper(mb_substr($p,0,1)))->implode('') }}</div>
                        <div>
                            <strong class="evolucao-prof-name">{{ $profName }}</strong>
                            <span class="evolucao-meta">{{ $tipoConsulta }} • {{ $evol->finalizado_em?->format('d/m/Y') }} às {{ $evol->finalizado_em?->format('H:i') }}</span>
                        </div>
                    </div>
                    <div class="evolucao-header-right">
                        <span class="evolucao-lock-badge {{ $evol->isLocked() ? 'is-locked' : 'is-editable' }}">
                            <i class="fas {{ $evol->isLocked() ? 'fa-lock' : 'fa-unlock' }}"></i>
                            {{ $evol->lockLabel() }}
                        </span>
                        @if(!$evol->isLocked())
                        <button type="button" class="plano-action-btn accept" onclick="editEvolucao({{ $evol->id }})" title="Editar evolução">
                            <i class="fas fa-pen"></i>
                        </button>
                        @endif
                    </div>
                </div>

                {{-- Body --}}
                <div class="evolucao-body">
                    @if($evol->queixa_principal)
                    <div class="evolucao-section">
                        <span class="evolucao-section-label"><i class="fas fa-comment-medical"></i> Queixa</span>
                        <p>{{ $evol->queixa_principal }}</p>
                    </div>
                    @endif

                    @if($evol->diagnostico)
                    <div class="evolucao-section">
                        <span class="evolucao-section-label"><i class="fas fa-stethoscope"></i> Diagnóstico</span>
                        <p>{{ $evol->diagnostico }}</p>
                    </div>
                    @endif

                    @if($evol->conduta_realizada)
                    <div class="evolucao-section">
                        <span class="evolucao-section-label"><i class="fas fa-hand-holding-medical"></i> Conduta</span>
                        <p>{{ $evol->conduta_realizada }}</p>
                    </div>
                    @endif

                    @if($evol->notas_clinicas)
                    <div class="evolucao-section">
                        <span class="evolucao-section-label"><i class="fas fa-notes-medical"></i> Notas Clínicas</span>
                        <p>{{ $evol->notas_clinicas }}</p>
                    </div>
                    @endif

                    @if($evol->orientacoes_paciente)
                    <div class="evolucao-section">
                        <span class="evolucao-section-label"><i class="fas fa-info-circle"></i> Orientações</span>
                        <p>{{ $evol->orientacoes_paciente }}</p>
                    </div>
                    @endif

                    @if($evol->dente_regiao || $evol->anestesico || $evol->materiais_utilizados)
                    <div class="evolucao-detail-chips">
                        @if($evol->dente_regiao)<span class="evolucao-chip"><i class="fas fa-tooth"></i> {{ $evol->dente_regiao }}</span>@endif
                        @if($evol->anestesico)<span class="evolucao-chip"><i class="fas fa-syringe"></i> {{ $evol->anestesico }}</span>@endif
                        @if($evol->materiais_utilizados)<span class="evolucao-chip"><i class="fas fa-box"></i> {{ Str::limit($evol->materiais_utilizados, 40) }}</span>@endif
                    </div>
                    @endif

                    @if($evol->intercorrencias)
                    <div class="evolucao-section evolucao-alert">
                        <span class="evolucao-section-label"><i class="fas fa-exclamation-triangle"></i> Intercorrências</span>
                        <p>{{ $evol->intercorrencias }}</p>
                    </div>
                    @endif
                </div>

                {{-- Procedures --}}
                @if($procsEvol->count() > 0)
                <div class="evolucao-procs">
                    <span class="evolucao-section-label" style="margin-bottom:6px"><i class="fas fa-check-circle"></i> Procedimentos ({{ $procsEvol->count() }})</span>
                    <div class="evolucao-procs-list">
                        @foreach($procsEvol as $pr)
                        <div class="evolucao-proc-item">
                            <div class="evolucao-proc-info">
                                <strong>{{ $pr->procedimento }}</strong>
                                <span>{{ $pr->dente_regiao ? 'Dente '.$pr->dente_regiao.' • ' : '' }}R$ {{ number_format($pr->valor, 2, ',', '.') }}</span>
                            </div>
                            @if($pr->plano_item_id)
                            <span class="plano-sync-badge" title="Vinculado ao Plano de Tratamento">
                                <i class="fas fa-link"></i> Plano
                            </span>
                            @endif
                            @if($pr->notas_evolucao)
                            <span style="font-size:.75rem;color:var(--muted);display:block;margin-top:4px">{{ Str::limit($pr->notas_evolucao, 60) }}</span>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Attachments --}}
                @if($anexosEvol->count() > 0)
                <div class="evolucao-attachments">
                    <span class="evolucao-section-label" style="margin-bottom:6px"><i class="fas fa-paperclip"></i> Anexos ({{ $anexosEvol->count() }})</span>
                    <div class="evolucao-attachments-grid">
                        @foreach($anexosEvol as $anx)
                        @php
                            $isImg = in_array(strtolower(pathinfo($anx->nome_original, PATHINFO_EXTENSION)), ['jpg','jpeg','png','webp','gif']);
                        @endphp
                        <div class="evolucao-attachment-item" onclick="openLightbox('{{ asset('storage/'.$anx->caminho) }}', '{{ $anx->nome_original }}', {{ $isImg ? 'true' : 'false' }})">
                            @if($isImg)
                            <img src="{{ asset('storage/'.$anx->caminho) }}" alt="{{ $anx->nome_original }}" loading="lazy">
                            @else
                            <div class="evolucao-attachment-icon"><i class="fas fa-file-pdf"></i></div>
                            @endif
                            <span>{{ Str::limit($anx->nome_original, 15) }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
        @endforeach
        @else
        <div class="empty-state" style="margin-top:12px">
            <i class="fas fa-clipboard-list" style="font-size:2.5rem;color:var(--muted);margin-bottom:10px"></i>
            <strong>Nenhuma evolução registrada</strong>
            <span>As evoluções aparecerão aqui após a finalização de atendimentos.</span>
        </div>
        @endif
    </div>
</div>

{{-- Evolução Edit Modal --}}
<div class="modal-overlay" id="evolucaoEditModal">
    <div class="modal-box" style="max-width:640px">
        <h3><i class="fas fa-pen-to-square" style="color:var(--accent)"></i> Editar Evolução Clínica</h3>
        <div id="evolEditLockWarning" class="plano-alert" style="margin-bottom:12px;display:none">
            <i class="fas fa-clock"></i> <span id="evolEditLockText"></span>
        </div>
        <form id="evolucaoEditForm" onsubmit="return false">
            <input type="hidden" id="evolEditRegistroId">
            <div style="display:grid;gap:12px">
                <div class="form-group"><label>Notas Clínicas</label><textarea id="evolEditNotas" class="care-textarea" rows="4" placeholder="Notas clínicas"></textarea></div>
                <div class="form-group"><label>Conduta Realizada</label><textarea id="evolEditConduta" class="care-textarea" rows="3" placeholder="Conduta realizada"></textarea></div>
                <div class="form-group"><label>Orientações ao Paciente</label><textarea id="evolEditOrientacoes" class="care-textarea" rows="2" placeholder="Orientações"></textarea></div>
                <div class="form-group"><label>Intercorrências</label><textarea id="evolEditIntercorrencias" class="care-textarea" rows="2" placeholder="Intercorrências"></textarea></div>
                <div class="evolucao-edit-audit-notice">
                    <i class="fas fa-shield-halved"></i>
                    Todas as alterações são registradas em auditoria para compliance regulatória.
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('evolucaoEditModal')">Cancelar</button>
                    <button type="button" class="care-button is-primary" onclick="saveEvolucaoEdit()"><i class="fas fa-save"></i> Salvar alterações</button>
                </div>
            </div>
        </form>
    </div>
</div>
