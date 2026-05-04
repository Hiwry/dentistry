{{-- Signature Pad Modal --}}
<div class="modal-overlay" id="signatureModal">
    <div class="modal-box" style="max-width:500px">
        <h3><i class="fas fa-signature" style="color:var(--accent-dark)"></i> Assinatura</h3>
        <p style="color:var(--muted);font-size:.84rem;margin-bottom:14px">Assine no campo abaixo usando o mouse ou toque na tela.</p>

        <div class="signature-pad-wrap">
            <canvas id="signatureCanvas" width="440" height="200"></canvas>
        </div>

        <div style="display:flex;gap:8px;margin:12px 0">
            <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                <input type="radio" name="sig_role" value="paciente" checked> Paciente
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                <input type="radio" name="sig_role" value="profissional"> Profissional
            </label>
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end">
            <button type="button" class="care-button is-small is-secondary" onclick="clearSignature()"><i class="fas fa-eraser"></i> Limpar</button>
            <button type="button" class="care-button is-small is-secondary" onclick="closeModal('signatureModal')">Cancelar</button>
            <button type="button" class="care-button is-small is-primary" onclick="saveSignature()"><i class="fas fa-check"></i> Salvar</button>
        </div>
    </div>
</div>
