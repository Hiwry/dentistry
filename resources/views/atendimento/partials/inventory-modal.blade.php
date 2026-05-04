{{-- Modal de Consumo de Estoque --}}
<div class="modal-overlay" id="stockModal">
    <div class="modal-box" style="max-width: 500px">
        <div class="card-head">
            <h3 class="card-title"><i class="fas fa-boxes-stacked"></i> Baixa de Materiais</h3>
            <button type="button" class="ghost-icon-button" onclick="closeModal('stockModal')"><i class="fas fa-times"></i></button>
        </div>
        
        <div style="display:grid; gap:16px">
            <div class="form-group">
                <label>Adicionar material consumido</label>
                <div style="display:flex; gap:8px">
                    <select id="productSelect" class="care-input" style="flex:1">
                        <option value="">Selecione o produto</option>
                        @foreach($produtosEstoque as $p)
                            <option value="{{ $p->id }}" data-unit="{{ $p->unidade_medida }}">{{ $p->nome }} (Saldo: {{ $p->estoque_atual }})</option>
                        @endforeach
                    </select>
                    <input type="number" id="productQty" class="care-input" style="width:80px" value="1" min="0.1" step="0.1">
                    <button type="button" class="care-button is-primary" style="min-height:48px" onclick="addStockItem()"><i class="fas fa-plus"></i></button>
                </div>
            </div>

            <div id="stockList" style="display:grid; gap:8px">
                {{-- JS will populate this --}}
            </div>
            
            <div id="noStockItems" class="empty-state" style="padding: 20px">
                <span>Nenhum material registrado para este atendimento.</span>
            </div>
        </div>

        <input type="hidden" name="materiais_json" id="materiaisInput" value="[]">

        <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end">
            <button type="button" class="care-button is-secondary" onclick="closeModal('stockModal')">Fechar</button>
        </div>
    </div>
</div>

<script>
let consumedItems = [];

function addStockItem() {
    const sel = document.getElementById('productSelect');
    const qty = parseFloat(document.getElementById('productQty').value);
    
    if (!sel.value || qty <= 0) return;
    
    const id = sel.value;
    const name = sel.options[sel.selectedIndex].text.split(' (')[0];
    const unit = sel.options[sel.selectedIndex].dataset.unit;

    consumedItems.push({ id, name, qty, unit });
    renderStockList();
    sel.value = '';
}

function removeStockItem(index) {
    consumedItems.splice(index, 1);
    renderStockList();
}

function renderStockList() {
    const list = document.getElementById('stockList');
    const empty = document.getElementById('noStockItems');
    const input = document.getElementById('materiaisInput');
    
    list.innerHTML = '';
    if (consumedItems.length === 0) {
        empty.style.display = 'grid';
    } else {
        empty.style.display = 'none';
        consumedItems.forEach((item, idx) => {
            list.innerHTML += `
                <div class="doc-item">
                    <div class="doc-item-info">
                        <i class="fas fa-box" style="color:var(--accent-dark)"></i>
                        <div class="doc-item-text">
                            <strong>${item.name}</strong>
                            <span>${item.qty} ${item.unit}</span>
                        </div>
                    </div>
                    <button type="button" class="ghost-icon-button" onclick="removeStockItem(${idx})" style="color:#ef4444"><i class="fas fa-trash"></i></button>
                </div>
            `;
        });
    }
    input.value = JSON.stringify(consumedItems);
    // Trigger input for autosave
    input.dispatchEvent(new Event('input'));
}
</script>
