{{-- tab-exames.blade.php --}}
<div class="exams-tab-container">
    {{-- Left: List of patient exams --}}
    <div>
        <div class="card-head">
            <h2 class="card-title">🔬 Histórico de Exames do Paciente</h2>
        </div>
        <div class="exams-list-grid" id="examsListGrid">
            @forelse($exames as $ex)
                <div class="exam-card-item" data-id="{{ $ex->id }}" id="exam-card-{{ $ex->id }}">
                    <div class="exam-card-header">
                        <div>
                            <span class="exam-card-title">{{ $ex->tipoExame?->nome }}</span>
                            @if($ex->dente_numero)
                                <span class="exam-card-tooth">Dente {{ $ex->dente_numero }}</span>
                            @else
                                <span class="exam-card-tooth bg-secondary" style="background:#e2e8f0;color:#475569">Geral</span>
                            @endif
                        </div>
                        <span class="status-pill {{ $ex->status === 'realizado' ? 'live' : ($ex->status === 'cancelado' ? 'rescheduled' : 'confirmed') }}" style="background: {{ $ex->status === 'realizado' ? 'rgba(16,185,129,0.12)' : ($ex->status === 'cancelado' ? 'rgba(239,68,68,0.12)' : 'rgba(59,130,246,0.12)') }}; color: {{ $ex->status === 'realizado' ? '#10b981' : ($ex->status === 'cancelado' ? '#ef4444' : '#2563eb') }}">
                            {{ ucfirst($ex->status) }}
                        </span>
                    </div>

                    <div class="exam-card-dates">
                        <span><strong>Solicitado em:</strong> {{ $ex->data_solicitacao?->format('d/m/Y') }}</span>
                        @if($ex->data_realizacao)
                            <span style="margin-left: 12px"><strong>Realizado em:</strong> {{ $ex->data_realizacao?->format('d/m/Y') }}</span>
                        @endif
                    </div>

                    @if($ex->resultado)
                        <div class="exam-card-results">
                            <strong>Resultado / Observações:</strong>
                            <p style="margin: 4px 0 0; font-size: 0.82rem">{{ $ex->resultado }}</p>
                        </div>
                    @endif

                    @if($ex->anexos->count() > 0)
                        <div class="exam-card-attachments">
                            @foreach($ex->anexos as $anexo)
                                <a href="{{ asset('storage/' . $anexo->file_path) }}" target="_blank" class="exam-attachment-link" title="Clique para abrir ou baixar">
                                    @if(in_array(strtolower(pathinfo($anexo->file_name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif']))
                                        <i class="far fa-file-image"></i>
                                    @elseif(strtolower(pathinfo($anexo->file_name, PATHINFO_EXTENSION)) === 'pdf')
                                        <i class="far fa-file-pdf"></i>
                                    @else
                                        <i class="far fa-file-lines"></i>
                                    @endif
                                    <span>{{ $anexo->file_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if(!$readOnly)
                        <div class="exam-card-actions">
                            <button type="button" class="care-button is-secondary is-small" onclick="openEditExamModal({{ json_encode([
                                'id' => $ex->id,
                                'exame_tipo_id' => $ex->exame_tipo_id,
                                'dente_numero' => $ex->dente_numero,
                                'data_solicitacao' => $ex->data_solicitacao?->toDateString(),
                                'data_realizacao' => $ex->data_realizacao?->toDateString(),
                                'resultado' => $ex->resultado,
                                'status' => $ex->status,
                            ]) }})">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            <button type="button" class="care-button is-danger is-small" onclick="deleteExam({{ $ex->id }})">
                                <i class="fas fa-trash"></i> Excluir
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="empty-state" id="examsEmptyState">
                    <strong>Nenhum exame registrado</strong>
                    <span>Nenhum exame solicitado ou realizado para este paciente até o momento.</span>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right: Request / upload exam form --}}
    @if(!$readOnly)
    <div class="care-card card-pad">
        <h3 style="margin-bottom:14px">🔬 Registrar / Solicitar Exame</h3>
        <form id="newExamForm" action="{{ route('atendimento.exame.store', $selectedConsulta) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="display:grid;gap:12px">
                <div class="form-group">
                    <label>Tipo de Exame *</label>
                    <select name="exame_tipo_id" class="care-input" required>
                        <option value="">Selecione o exame</option>
                        @foreach($configuracoesExames as $ce)
                            <option value="{{ $ce->id }}">{{ $ce->nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px;">
                    <div class="form-group">
                        <label>Dente (opcional)</label>
                        <select name="dente_numero" id="examToothDropdown" class="care-input">
                            <option value="">Nenhum / Geral</option>
                            <optgroup label="Dentes Permanentes">
                                @foreach([18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28,48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38] as $num)
                                    <option value="{{ $num }}">{{ $num }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Dentes Decíduos">
                                @foreach([55,54,53,52,51,61,62,63,64,65,85,84,83,82,81,71,72,73,74,75] as $num)
                                    <option value="{{ $num }}">{{ $num }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" class="care-input" required>
                            <option value="solicitado" selected>Solicitado</option>
                            <option value="realizado">Realizado</option>
                            <option value="cancelado">Cancelado</option>
                        </select>
                    </div>
                </div>

                <div class="form-row" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px;">
                    <div class="form-group">
                        <label style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Data de Solicitação *</label>
                        <input type="date" name="data_solicitacao" class="care-input" value="{{ date('Y-m-d') }}" required style="width:100%; box-sizing:border-box;">
                    </div>
                    <div class="form-group">
                        <label style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Data de Realização</label>
                        <input type="date" name="data_realizacao" class="care-input" style="width:100%; box-sizing:border-box;">
                    </div>
                </div>

                <div class="form-group">
                    <label>Laudo / Resultado</label>
                    <textarea name="resultado" class="care-textarea" rows="3" placeholder="Observações do exame ou resumo do resultado"></textarea>
                </div>

                <div class="form-group">
                    <label>Arquivos do Exame (imagens/PDF, max 15MB)</label>
                    <input type="file" name="arquivos[]" class="care-input" style="padding:10px; width:100%; max-width:100%; box-sizing:border-box; overflow:hidden;" accept="image/*,.pdf" multiple>
                </div>

                <button type="submit" class="care-button is-primary" style="margin-top:8px">
                    <i class="fas fa-plus"></i> Registrar Exame
                </button>
            </div>
        </form>
    </div>
    @else
    <div class="care-card card-pad empty-state">
        <strong>Atendimento Finalizado</strong>
        <span>Não é possível solicitar exames em atendimentos concluídos.</span>
    </div>
    @endif
</div>

{{-- Edit Exam Modal --}}
@if(!$readOnly)
<div class="modal-overlay" id="editExamModal">
    <div class="modal-box">
        <h3>Editar / Atualizar Exame</h3>
        <form id="editExamForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="display:grid;gap:12px">
                <div class="form-row">
                    <div class="form-group">
                        <label>Dente (opcional)</label>
                        <select name="dente_numero" id="editExamToothDropdown" class="care-input">
                            <option value="">Nenhum / Geral</option>
                            <optgroup label="Dentes Permanentes">
                                @foreach([18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28,48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38] as $num)
                                    <option value="{{ $num }}">{{ $num }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Dentes Decíduos">
                                @foreach([55,54,53,52,51,61,62,63,64,65,85,84,83,82,81,71,72,73,74,75] as $num)
                                    <option value="{{ $num }}">{{ $num }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" id="editExamStatus" class="care-input" required>
                            <option value="solicitado">Solicitado</option>
                            <option value="realizado">Realizado</option>
                            <option value="cancelado">Cancelado</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Data de Solicitação *</label>
                        <input type="date" name="data_solicitacao" id="editExamDataSolicitacao" class="care-input" required>
                    </div>
                    <div class="form-group">
                        <label>Data de Realização</label>
                        <input type="date" name="data_realizacao" id="editExamDataRealizacao" class="care-input">
                    </div>
                </div>

                <div class="form-group">
                    <label>Laudo / Resultado</label>
                    <textarea name="resultado" id="editExamResultado" class="care-textarea" rows="3" placeholder="Resultado do exame"></textarea>
                </div>

                <div class="form-group">
                    <label>Adicionar Arquivos (max 15MB)</label>
                    <input type="file" name="arquivos[]" class="care-input" style="padding:10px" accept="image/*,.pdf" multiple>
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('editExamModal')">Cancelar</button>
                    <button type="submit" class="care-button is-primary"><i class="fas fa-save"></i> Salvar Alterações</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
