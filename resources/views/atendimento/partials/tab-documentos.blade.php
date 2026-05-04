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
                <button type="button" class="ghost-icon-button" onclick="printDocument({{ $doc->id }})" title="Imprimir"><i class="fas fa-print"></i></button>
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
            <span class="status-badge {{ $doc->status }}">{{ ucfirst($doc->status) }}</span>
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
                <button type="button" class="care-button is-small is-secondary" onclick="printCurrentPreview()"><i class="fas fa-print"></i> Imprimir</button>
                <button type="button" class="ghost-icon-button" onclick="closeModal('docPreviewModal')"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <div class="doc-preview-content" id="docPreviewContent">
            <div class="empty-state"><strong>Carregando...</strong></div>
        </div>
        @if(!$readOnly)
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;padding-top:14px;border-top:1px solid rgba(223,233,244,0.92)">
            <button type="button" class="care-button is-small is-secondary" onclick="openSignatureForDoc()"><i class="fas fa-signature"></i> Assinar</button>
            <button type="button" class="care-button is-small is-primary" onclick="emitDocument()"><i class="fas fa-paper-plane"></i> Emitir</button>
        </div>
        @endif
    </div>
</div>
