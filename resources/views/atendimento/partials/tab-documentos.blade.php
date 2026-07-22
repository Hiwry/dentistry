{{-- Documentos Tab - Enhanced with templates, preview, and status actions --}}
<div style="display:grid;gap:16px">
    <div class="section-title" style="display:flex;justify-content:space-between;align-items:center">
        <span>📄 Documentos clínicos</span>
        @if(!$readOnly)
        <div style="display:flex;gap:8px">
            <div class="doc-quick-actions">
                @foreach(['receita'=>['fa-prescription','Receita'],'atestado'=>['fa-file-medical','Atestado'],'declaracao'=>['fa-file-lines','Declaração'],'exame'=>['fa-microscope','Exame'],'consentimento'=>['fa-file-signature','Consentimento']] as $tipo=>[$icon,$label])
                <button type="button" class="doc-quick-btn" onclick="openDocModalWithType('{{ $tipo }}')" title="{{ $label }}"><i class="fas {{ $icon }}"></i></button>
                @endforeach
            </div>
            <button type="button" class="care-button is-small is-primary" onclick="openModal('docModal')"><i class="fas fa-plus"></i> Novo</button>
        </div>
        @endif
    </div>

    {{-- Documentos desta consulta --}}
    @if($documentosClinicos->count() > 0)
    <div class="section-title" style="font-size:.78rem;margin-bottom:-8px">Desta consulta</div>
    <div style="display:grid;gap:10px">
        @foreach($documentosClinicos as $doc)
        <div class="doc-item doc-item-enhanced">
            <div class="doc-item-info">
                <div class="doc-icon-wrap {{ $doc->status }}">
                    <i class="fas {{ match($doc->tipo) { 'receita'=>'fa-prescription','atestado'=>'fa-file-medical','declaracao'=>'fa-file-lines','exame'=>'fa-microscope','encaminhamento'=>'fa-share','consentimento'=>'fa-file-signature','relatorio'=>'fa-file-waveform','recusa'=>'fa-ban','imagem'=>'fa-camera','contrato'=>'fa-file-contract', default=>'fa-file' } }}"></i>
                </div>
                <div class="doc-item-text">
                    <strong>{{ $doc->titulo }}</strong>
                    <span>{{ \App\Models\DocumentoClinico::TIPOS[$doc->tipo] ?? $doc->tipo }} • {{ $doc->created_at->format('d/m/Y H:i') }}{{ $doc->profissional ? ' • '.$doc->profissional->name : '' }}</span>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:6px">
                <span class="status-badge {{ $doc->status }}">{{ ucfirst($doc->status) }}</span>
                @if($doc->assinado_em)<span class="doc-signed-badge" title="Assinado em {{ $doc->assinado_em->format('d/m/Y H:i') }}"><i class="fas fa-signature"></i></span>@endif
                <button type="button" class="ghost-icon-button" onclick="previewDocument({{ $doc->id }})" title="Visualizar"><i class="fas fa-eye"></i></button>
                <a href="{{ route('atendimento.documento.pdf', ['consulta' => $selectedConsulta->id, 'documento' => $doc->id]) }}" target="_blank" class="ghost-icon-button" title="Imprimir PDF"><i class="fas fa-file-pdf" style="color:#ef4444"></i></a>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Histórico de documentos do paciente --}}
    @if($todosDocumentos->count() > 0 && $documentosClinicos->count() === 0)
    <div class="section-title" style="font-size:.78rem;margin-bottom:-8px">Histórico do paciente</div>
    <div style="display:grid;gap:10px">
        @foreach($todosDocumentos as $doc)
        <div class="doc-item">
            <div class="doc-item-info">
                <i class="fas {{ match($doc->tipo) { 'receita'=>'fa-prescription','atestado'=>'fa-file-medical','declaracao'=>'fa-file-lines','exame'=>'fa-microscope','encaminhamento'=>'fa-share','consentimento'=>'fa-file-signature','relatorio'=>'fa-file-waveform', default=>'fa-file' } }}"></i>
                <div class="doc-item-text">
                    <strong>{{ $doc->titulo }}</strong>
                    <span>{{ \App\Models\DocumentoClinico::TIPOS[$doc->tipo] ?? $doc->tipo }} • {{ $doc->created_at->format('d/m/Y H:i') }}</span>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:6px">
                <span class="status-badge {{ $doc->status }}">{{ ucfirst($doc->status) }}</span>
                <a href="{{ route('atendimento.documento.pdf', ['consulta' => $doc->consulta_id ?? $selectedConsulta->id, 'documento' => $doc->id]) }}" target="_blank" class="ghost-icon-button" title="Imprimir PDF"><i class="fas fa-file-pdf" style="color:#ef4444"></i></a>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    @if($documentosClinicos->count() === 0 && $todosDocumentos->count() === 0)
    <div class="empty-state"><strong>Nenhum documento</strong><span>Gere receitas, atestados e outros documentos clínicos usando os botões rápidos acima.</span></div>
    @endif
</div>

{{-- Document Preview Modal --}}
<div class="modal-overlay" id="docPreviewModal">
    <div class="modal-box" style="max-width:700px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h3 id="docPreviewTitle">Documento</h3>
            <div style="display:flex;gap:8px">
                <a id="docPreviewPdfLink" href="#" target="_blank" class="care-button is-small is-secondary"><i class="fas fa-print"></i> Imprimir/PDF</a>
                <button type="button" class="ghost-icon-button" onclick="closeModal('docPreviewModal')"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <div class="doc-preview-content" id="docPreviewContent">
            <div id="docPreviewView" style="white-space: pre-wrap; font-family: monospace; font-size: 0.95rem; padding: 15px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; min-height: 220px; color: #1e293b;"></div>
            <div id="docPreviewEdit" style="display:none">
                <textarea id="docPreviewTextarea" class="care-textarea" rows="12" style="font-family: monospace; font-size: 0.95rem; width:100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1;"></textarea>
            </div>
        </div>
        <div id="docPreviewFooter" style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;padding-top:14px;border-top:1px solid rgba(223,233,244,0.92)">
            <button type="button" id="docBtnSave" class="care-button is-small is-secondary" onclick="saveDocumentChanges()" style="display:none"><i class="fas fa-save"></i> Salvar Alterações</button>
            @if(!$readOnly)
            <button type="button" id="docBtnSign" class="care-button is-small is-secondary" onclick="openSignatureForDoc()"><i class="fas fa-signature"></i> Assinar</button>
            <button type="button" id="docBtnEmit" class="care-button is-small is-primary" onclick="emitDocument()"><i class="fas fa-paper-plane"></i> Emitir</button>
            @endif
        </div>
    </div>
</div>
