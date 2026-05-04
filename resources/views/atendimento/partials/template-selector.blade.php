{{-- Modal de Seleção de Templates Clínicos --}}
<div class="modal-overlay" id="templateModal">
    <div class="modal-box" style="max-width: 700px">
        <div class="card-head">
            <h3 class="card-title"><i class="fas fa-paste"></i> Meus Templates</h3>
            <button type="button" class="ghost-icon-button" onclick="closeModal('templateModal')"><i class="fas fa-times"></i></button>
        </div>
        
        <div style="display:grid; gap:16px">
            <div class="form-group">
                <label>Filtrar por tipo</label>
                <select id="templateTypeFilter" class="care-input" onchange="filterTemplatesByType(this.value)">
                    <option value="all">Todos os tipos</option>
                    @foreach(\App\Models\TemplateClinico::TIPOS as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>

            <div id="templatesList" style="display:grid; gap:10px; max-height: 400px; overflow-y: auto; padding-right: 4px">
                @foreach($templatesClinicos as $tipo => $templates)
                    @foreach($templates as $template)
                        <div class="template-item-row" data-tipo="{{ $tipo }}" onclick="applyTemplate('{{ e($template->conteudo) }}')">
                            <div class="template-info">
                                <span class="template-badge">{{ \App\Models\TemplateClinico::TIPOS[$tipo] ?? $tipo }}</span>
                                <strong>{{ $template->titulo }}</strong>
                                <p>{{ Str::limit($template->conteudo, 100) }}</p>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    @endforeach
                @endforeach

                @if($templatesClinicos->isEmpty())
                    <div class="empty-state">
                        <strong>Nenhum template cadastrado</strong>
                        <span>Cadastre templates nas configurações para agilizar seus atendimentos.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
.template-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px;
    border-radius: 14px;
    background: rgba(247, 250, 255, 0.92);
    border: 1px solid rgba(224, 233, 244, 0.92);
    cursor: pointer;
    transition: all .2s;
}
.template-item-row:hover {
    border-color: var(--accent);
    background: #fff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.template-info { min-width: 0; flex: 1; }
.template-info strong { display: block; font-size: .95rem; margin-bottom: 4px; color: var(--ink); }
.template-info p { margin: 0; font-size: .82rem; color: var(--muted); line-height: 1.4; }
.template-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: .65rem;
    font-weight: 800;
    text-transform: uppercase;
    background: rgba(59, 130, 246, 0.1);
    color: #2563eb;
    margin-bottom: 6px;
}
</style>

<script>
let currentTargetTextarea = null;

function openTemplateSelector(targetId) {
    currentTargetTextarea = document.querySelector(`textarea[name="${targetId}"]`);
    openModal('templateModal');
    
    // Auto-filter based on field if possible
    const filter = document.getElementById('templateTypeFilter');
    if (targetId === 'queixa_principal' || targetId === 'exame_clinico' || targetId === 'conduta_realizada' || targetId === 'notas_clinicas') {
        filter.value = 'evolucao';
    } else if (targetId.includes('anamnese')) {
        filter.value = 'anamnese';
    } else {
        filter.value = 'all';
    }
    filterTemplatesByType(filter.value);
}

function filterTemplatesByType(type) {
    document.querySelectorAll('.template-item-row').forEach(row => {
        row.style.display = (type === 'all' || row.dataset.tipo === type) ? 'flex' : 'none';
    });
}

function applyTemplate(content) {
    if (currentTargetTextarea) {
        const start = currentTargetTextarea.selectionStart;
        const end = currentTargetTextarea.selectionEnd;
        const text = currentTargetTextarea.value;
        const before = text.substring(0, start);
        const after = text.substring(end);
        
        currentTargetTextarea.value = before + content + after;
        currentTargetTextarea.focus();
        currentTargetTextarea.selectionStart = currentTargetTextarea.selectionEnd = start + content.length;
        
        // Trigger input event for autosave
        currentTargetTextarea.dispatchEvent(new Event('input'));
    }
    closeModal('templateModal');
}
</script>
