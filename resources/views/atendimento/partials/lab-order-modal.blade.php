{{-- Modal de Pedido de Laboratório --}}
<div class="modal-overlay" id="labModal">
    <div class="modal-box">
        <div class="card-head">
            <h3 class="card-title"><i class="fas fa-flask"></i> Novo Pedido de Laboratório</h3>
            <button type="button" class="ghost-icon-button" onclick="closeModal('labModal')"><i class="fas fa-times"></i></button>
        </div>
        
        <form id="labForm" action="{{ route('atendimento.laboratorio.store', $selectedConsulta) }}" method="POST">
            @csrf
            <input type="hidden" name="consulta_id" value="{{ $selectedConsulta?->id }}">
            <input type="hidden" name="paciente_id" value="{{ $selectedConsulta?->paciente_id }}">

            <div style="display:grid; gap:14px">
                <div class="form-group">
                    <label>Tipo de Trabalho</label>
                    <select name="tipo_trabalho" class="care-input" required>
                        <option value="">Selecione</option>
                        @foreach(['Coroa','Prótese Parcial','Prótese Total','Faceta','Onlay/Inlay','Provisório','Moldeira','Placa Oclusal'] as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Dente/Região</label>
                        <input type="text" name="dente_regiao" class="care-input" placeholder="Ex: 36">
                    </div>
                    <div class="form-group">
                        <label>Cor (Escala)</label>
                        <input type="text" name="cor" class="care-input" placeholder="Ex: A1, B2">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Material</label>
                        <input type="text" name="material" class="care-input" placeholder="Ex: Zircônia, Resina">
                    </div>
                    <div class="form-group">
                        <label>Laboratório</label>
                        <input type="text" name="laboratorio" class="care-input" placeholder="Nome do laboratório">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Data Prevista</label>
                        <input type="date" name="data_prevista" class="care-input">
                    </div>
                    <div class="form-group">
                        <label>Custo Estimado (R$)</label>
                        <input type="number" step="0.01" name="custo" class="care-input">
                    </div>
                </div>

                <div class="form-group">
                    <label>Observações/Instruções</label>
                    <textarea name="observacoes" class="care-textarea" rows="3" placeholder="Instruções específicas para o protético..."></textarea>
                </div>

                <div class="modal-footer" style="margin-top: 10px; display: flex; justify-content: flex-end; gap: 10px">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('labModal')">Cancelar</button>
                    <button type="submit" class="care-button is-primary">Criar Pedido</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('labForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    try {
        const r = await fetch(this.action, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
        const data = await r.json();
        if (data.success) {
            window.showToast?.(data.message, 'fa-flask');
            closeModal('labModal');
            setTimeout(() => location.reload(), 500);
        }
    } catch(err) { window.showToast?.('Erro ao criar pedido', 'fa-exclamation-triangle'); }
});
</script>
