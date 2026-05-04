{{-- Modal de Comparação de Fotos Antes & Depois --}}
<div class="modal-overlay" id="comparisonModal">
    <div class="modal-box" style="max-width: 90%; width: 1200px">
        <div class="card-head">
            <h3 class="card-title"><i class="fas fa-images"></i> Comparativo Antes & Depois</h3>
            <button type="button" class="ghost-icon-button" onclick="closeModal('comparisonModal')"><i class="fas fa-times"></i></button>
        </div>
        
        <div class="comparison-container">
            <div class="comparison-sidebar">
                <h4 style="font-size:.75rem; text-transform:uppercase; color:var(--muted); margin-bottom:10px">Selecione as fotos</h4>
                <div class="comparison-gallery">
                    @foreach($allAnexos as $anexo)
                        @if(in_array($anexo->categoria, ['foto_intraoral','foto_extraoral','antes_depois','radiografia']))
                        <div class="gallery-item" onclick="selectForComparison('{{ asset('storage/'.$anexo->caminho) }}', this)">
                            <img src="{{ asset('storage/'.$anexo->caminho) }}" alt="">
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="comparison-viewer">
                <div class="viewer-slot" id="slotA">
                    <div class="slot-label">FOTO 1 (ANTERIOR)</div>
                    <div class="slot-placeholder"><i class="fas fa-image"></i><span>Selecione na galeria</span></div>
                </div>
                <div class="viewer-slot" id="slotB">
                    <div class="slot-label">FOTO 2 (POSTERIOR)</div>
                    <div class="slot-placeholder"><i class="fas fa-image"></i><span>Selecione na galeria</span></div>
                </div>
            </div>
        </div>

        <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: space-between; align-items:center">
            <p style="font-size:.75rem; color:var(--muted)">Clique em uma foto da esquerda para preencher o slot vazio.</p>
            <div style="display:flex; gap:10px">
                <button type="button" class="care-button is-secondary" onclick="resetComparison()">Limpar</button>
                <button type="button" class="care-button is-secondary" onclick="closeModal('comparisonModal')">Fechar</button>
            </div>
        </div>
    </div>
</div>

<style>
.comparison-container { display: flex; gap: 20px; height: 60vh; }
.comparison-sidebar { width: 250px; overflow-y: auto; padding-right: 10px; border-right: 1px solid #e2e8f0; }
.comparison-gallery { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }
.gallery-item { border: 2px solid transparent; border-radius: 8px; overflow: hidden; cursor: pointer; aspect-ratio: 1; transition: all .2s; }
.gallery-item:hover { border-color: var(--accent); }
.gallery-item.selected { border-color: var(--accent); opacity: 0.6; pointer-events: none; }
.gallery-item img { width: 100%; height: 100%; object-fit: cover; }

.comparison-viewer { flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f1f5f9; border-radius: 12px; padding: 10px; }
.viewer-slot { position: relative; background: #fff; border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center; border: 1px dashed #cbd5e1; }
.slot-label { position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,0.6); color: #fff; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 800; z-index: 5; }
.slot-placeholder { display: flex; flex-direction: column; align-items: center; gap: 10px; color: #94a3b8; }
.slot-placeholder i { font-size: 2rem; }
.viewer-slot img { width: 100%; height: 100%; object-fit: contain; }
</style>

<script>
let currentSlot = 'A';

function selectForComparison(url, el) {
    const slot = document.getElementById('slot' + currentSlot);
    slot.innerHTML = `
        <div class="slot-label">FOTO ${currentSlot === 'A' ? '1 (ANTERIOR)' : '2 (POSTERIOR)'}</div>
        <img src="${url}" onclick="clearSlot('${currentSlot}')">
    `;
    slot.style.borderStyle = 'solid';
    
    el.classList.add('selected');
    el.dataset.targetSlot = currentSlot;

    currentSlot = currentSlot === 'A' ? 'B' : 'A';
}

function clearSlot(slotId) {
    const slot = document.getElementById('slot' + slotId);
    slot.innerHTML = `
        <div class="slot-label">FOTO ${slotId === 'A' ? '1 (ANTERIOR)' : '2 (POSTERIOR)'}</div>
        <div class="slot-placeholder"><i class="fas fa-image"></i><span>Selecione na galeria</span></div>
    `;
    slot.style.borderStyle = 'dashed';
    
    const selected = document.querySelector(`.gallery-item.selected[data-target-slot="${slotId}"]`);
    if (selected) {
        selected.classList.remove('selected');
        delete selected.dataset.targetSlot;
    }
    
    currentSlot = slotId;
}

function resetComparison() {
    clearSlot('A');
    clearSlot('B');
    currentSlot = 'A';
}
</script>
