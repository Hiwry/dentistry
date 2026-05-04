{{-- Anexos Tab - Enhanced with lightbox, categories and preview --}}
<div style="display:grid;gap:16px">
    <div class="section-title" style="display:flex;justify-content:space-between;align-items:center">
        <span>📎 Anexos clínicos</span>
        <div style="display:flex; gap:8px">
            <button type="button" class="care-button is-small is-secondary" onclick="openModal('comparisonModal')"><i class="fas fa-images"></i> Comparar Fotos</button>
            @if(!$readOnly)<button type="button" class="care-button is-small is-primary" onclick="openModal('anexoModal')"><i class="fas fa-upload"></i> Enviar anexo</button>@endif
        </div>
    </div>

    @php
        // Prioritize anexos from the current consulta for display, fallback to all patient anexos
        $allAnexos = ($anexosClinicos && $anexosClinicos->count() > 0) ? $anexosClinicos : $allAnexos;
        $categorias = $allAnexos->groupBy('categoria');
    @endphp

    @if($allAnexos->count() > 0)
    {{-- Category tabs --}}
    <div class="anexo-category-tabs">
        <button type="button" class="anexo-cat-btn active" onclick="filterAnexos('all',this)">Todos ({{ $allAnexos->count() }})</button>
        @foreach($categorias as $cat => $items)
        <button type="button" class="anexo-cat-btn" onclick="filterAnexos('{{ $cat }}',this)">{{ \App\Models\AnexoClinico::CATEGORIAS[$cat] ?? $cat }} ({{ $items->count() }})</button>
        @endforeach
    </div>

    <div class="anexo-grid" id="anexoGrid">
        @foreach($allAnexos as $anexo)
        @php
            $isImage = in_array($anexo->categoria, ['foto_intraoral','foto_extraoral','antes_depois','radiografia']);
            $iconClass = match($anexo->categoria) {
                'foto_intraoral','foto_extraoral','antes_depois' => 'fa-camera',
                'radiografia' => 'fa-x-ray',
                'tomografia' => 'fa-brain',
                'laudo' => 'fa-file-lines',
                default => 'fa-file'
            };
        @endphp
        <div class="anexo-card-enhanced" data-categoria="{{ $anexo->categoria }}" onclick="openLightbox('{{ asset('storage/'.$anexo->caminho) }}', '{{ addslashes($anexo->nome_original) }}', {{ json_encode($isImage) }})">
            <div class="anexo-card-preview">
                @if($isImage)
                <img src="{{ asset('storage/'.$anexo->caminho) }}" alt="{{ $anexo->nome_original }}" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
                <div class="anexo-card-icon-fallback" style="display:none"><i class="fas {{ $iconClass }}"></i></div>
                @else
                <div class="anexo-card-icon-fallback"><i class="fas {{ $iconClass }}"></i></div>
                @endif
                <div class="anexo-card-zoom"><i class="fas fa-search-plus"></i></div>
            </div>
            <div class="anexo-card-info">
                <strong>{{ Str::limit($anexo->nome_original, 20) }}</strong>
                <span>{{ \App\Models\AnexoClinico::CATEGORIAS[$anexo->categoria] ?? $anexo->categoria }}</span>
                @if($anexo->dente)<span class="anexo-tooth-badge">Dente {{ $anexo->dente }}</span>@endif
            </div>
            @if($anexo->observacoes)<div class="anexo-card-obs" title="{{ $anexo->observacoes }}"><i class="fas fa-comment"></i></div>@endif
        </div>
        @endforeach
    </div>
    @else
    <div class="empty-state"><strong>Nenhum anexo</strong><span>Envie fotos intraorais, radiografias e documentos.</span></div>
    @endif
</div>

{{-- Lightbox --}}
<div class="lightbox-overlay" id="lightboxOverlay" style="display:none" onclick="if(event.target===this)closeLightbox()">
    <div class="lightbox-content">
        <button type="button" class="lightbox-close" onclick="closeLightbox()"><i class="fas fa-times"></i></button>
        <div class="lightbox-title" id="lightboxTitle"></div>
        <div class="lightbox-body" id="lightboxBody"></div>
    </div>
</div>
