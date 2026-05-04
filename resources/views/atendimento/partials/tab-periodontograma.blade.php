{{-- Periodontograma Tab --}}
<div class="perio-card">
    <div class="card-head" style="margin-bottom: 20px">
        <h2 class="card-title">🔬 Periodontograma de Sondagem</h2>
        <div style="display:flex; gap:10px">
            @if(!$readOnly)
                <button type="button" class="care-button is-small is-secondary" onclick="resetPerio()"><i class="fas fa-rotate-left"></i> Limpar</button>
            @endif
        </div>
    </div>

    <div class="perio-grid-container">
        {{-- Superior --}}
        <div class="perio-arch-label">Arcada Superior</div>
        <div class="perio-teeth-row">
            @foreach([18,17,16,15,14,13,12,11,21,22,23,24,25,26,27,28] as $num)
                <div class="perio-tooth" data-tooth="{{ $num }}">
                    <div class="perio-tooth-header">
                        @include('atendimento.partials.tooth-svg', ['toothNumber' => $num])
                        <div class="perio-tooth-num">{{ $num }}</div>
                    </div>
                    <div class="perio-inputs">
                        <input type="number" class="perio-in" data-pt="1" placeholder="V" title="Vestibular Distal" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="2" placeholder="V" title="Vestibular Central" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="3" placeholder="V" title="Vestibular Mesial" @readonly($readOnly)>
                        <div class="perio-row-sep"></div>
                        <input type="number" class="perio-in" data-pt="4" placeholder="L" title="Lingual Distal" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="5" placeholder="L" title="Lingual Central" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="6" placeholder="L" title="Lingual Mesial" @readonly($readOnly)>
                    </div>
                    <div class="perio-indicators">
                        <button type="button" class="perio-ind-btn bleed" onclick="togglePerioInd(this, 'bleed')" title="Sangramento"><i class="fas fa-droplet"></i></button>
                        <button type="button" class="perio-ind-btn plaque" onclick="togglePerioInd(this, 'plaque')" title="Placa"><i class="fas fa-circle"></i></button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="perio-divider"></div>

        {{-- Inferior --}}
        <div class="perio-teeth-row">
            @foreach([48,47,46,45,44,43,42,41,31,32,33,34,35,36,37,38] as $num)
                <div class="perio-tooth" data-tooth="{{ $num }}">
                    <div class="perio-indicators" style="margin-bottom: 6px">
                        <button type="button" class="perio-ind-btn bleed" onclick="togglePerioInd(this, 'bleed')" title="Sangramento"><i class="fas fa-droplet"></i></button>
                        <button type="button" class="perio-ind-btn plaque" onclick="togglePerioInd(this, 'plaque')" title="Placa"><i class="fas fa-circle"></i></button>
                    </div>
                    <div class="perio-inputs">
                        <input type="number" class="perio-in" data-pt="1" placeholder="V" title="Vestibular Distal" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="2" placeholder="V" title="Vestibular Central" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="3" placeholder="V" title="Vestibular Mesial" @readonly($readOnly)>
                        <div class="perio-row-sep"></div>
                        <input type="number" class="perio-in" data-pt="4" placeholder="L" title="Lingual Distal" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="5" placeholder="L" title="Lingual Central" @readonly($readOnly)>
                        <input type="number" class="perio-in" data-pt="6" placeholder="L" title="Lingual Mesial" @readonly($readOnly)>
                    </div>
                    <div class="perio-tooth-footer">
                        <div class="perio-tooth-num">{{ $num }}</div>
                        @include('atendimento.partials.tooth-svg', ['toothNumber' => $num])
                    </div>
                </div>
            @endforeach
        </div>
        <div class="perio-arch-label">Arcada Inferior</div>
    </div>

    @if($historicoPeriodontograma->count() > 1)
    <div class="section-title" style="margin-top: 30px"><i class="fas fa-clock-rotate-left"></i> Histórico de Exames</div>
    <div class="history-grid" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap:10px">
        @foreach($historicoPeriodontograma as $h)
            @if($h->id !== ($periodontograma->id ?? null))
            <div class="care-card card-pad" style="border: 1px solid #e2e8f0; background: #f8fafc">
                <div style="font-weight:800; font-size:.75rem">{{ $h->created_at->format('d/m/Y H:i') }}</div>
                <div style="font-size:.7rem; color:var(--muted)">Prof: {{ $h->profissional->name }}</div>
                <button type="button" class="care-button is-small is-secondary" style="margin-top:10px; width:100%" onclick="viewPastPerio({{ $h->id }})">Visualizar</button>
            </div>
            @endif
        @endforeach
    </div>
    @endif

    <div class="form-group" style="margin-top: 24px">
        <label>Observações do Periodontograma</label>
        <textarea id="perioObs" class="care-textarea" rows="2" placeholder="Notas sobre mobilidade, furca, etc." @readonly($readOnly)>{{ $periodontograma?->observacoes }}</textarea>
    </div>

    <input type="hidden" name="periodontograma_json" id="perioInput" value="{{ e(json_encode($periodontograma?->dados ?? [])) }}">
</div>

<style>
.perio-card { padding: 10px; }
.perio-grid-container { display: grid; gap: 10px; overflow-x: auto; padding-bottom: 10px; max-width: 100%; min-width: 0; }
.perio-arch-label { font-size: .75rem; font-weight: 800; color: var(--muted); text-transform: uppercase; text-align: center; }
.perio-teeth-row { display: flex; gap: 4px; justify-content: center; min-width: 1000px; }
.perio-tooth { display: flex; flex-direction: column; align-items: center; background: #fff; border: 1px solid rgba(202, 217, 237, 0.6); border-radius: 12px; padding: 10px; width: 72px; gap: 8px; transition: all .2s; }
.perio-tooth:hover { border-color: var(--accent); background: #fafcff; box-shadow: 0 4px 12px rgba(24, 184, 190, 0.08); }
.perio-tooth-header, .perio-tooth-footer { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.perio-tooth .tooth-figure { height: 32px; width: auto; opacity: 0.6; filter: grayscale(1); transition: all .2s; }
.perio-tooth:hover .tooth-figure { opacity: 1; filter: none; transform: scale(1.1); }
.perio-tooth-num { font-size: .85rem; font-weight: 800; color: var(--accent-dark); line-height: 1; }
.perio-inputs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 3px; }
.perio-in { width: 20px; height: 30px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: .82rem; text-align: center; padding: 0; outline: none; transition: all .2s; background: #fff; font-weight: 800; color: var(--ink); -moz-appearance: textfield; }
.perio-in::-webkit-outer-spin-button, .perio-in::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
.perio-in:focus { border-color: var(--accent); background: #fff; box-shadow: 0 0 0 3px rgba(24, 184, 190, 0.15); z-index: 1; }
.perio-in::placeholder { color: #cbd5e1; font-weight: 400; font-size: .65rem; }
.perio-row-sep { grid-column: 1 / -1; height: 1px; background: #e2e8f0; margin: 2px 0; }
.perio-divider { height: 1px; background: rgba(202, 217, 237, 0.6); margin: 10px 0; }
.perio-indicators { display: flex; gap: 4px; }
.perio-ind-btn { width: 22px; height: 22px; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff; color: #94a3b8; cursor: pointer; font-size: .65rem; display: grid; place-items: center; transition: all .2s; }
.perio-ind-btn:hover { border-color: #cbd5e1; color: #64748b; }
.perio-ind-btn.active.bleed { color: #fff; background: #ef4444; border-color: #ef4444; box-shadow: 0 2px 4px rgba(239, 68, 68, 0.2); }
.perio-ind-btn.active.plaque { color: #fff; background: #64748b; border-color: #64748b; box-shadow: 0 2px 4px rgba(100, 116, 139, 0.2); }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const perioInput = document.getElementById('perioInput');
    const loadPerio = () => {
        try {
            const data = JSON.parse(perioInput.value || '{}');
            Object.keys(data).forEach(toothNum => {
                const toothEl = document.querySelector(`.perio-tooth[data-tooth="${toothNum}"]`);
                if (toothEl) {
                    const toothData = data[toothNum];
                    // Fill inputs
                    if (toothData.vals) {
                        toothData.vals.forEach((v, i) => {
                            const input = toothEl.querySelector(`.perio-in[data-pt="${i+1}"]`);
                            if (input) input.value = v;
                        });
                    }
                    // Indicators
                    if (toothData.bleed) toothEl.querySelector('.perio-ind-btn.bleed').classList.add('active');
                    if (toothData.plaque) toothEl.querySelector('.perio-ind-btn.plaque').classList.add('active');
                }
            });
        } catch(e) {}
    };

    if (perioInput) loadPerio();

    window.addEventListener('loadPerioData', (e) => {
        perioInput.value = JSON.stringify(e.detail);
        loadPerio();
    });

    // Listen for changes
    document.querySelectorAll('.perio-in, .perio-ind-btn').forEach(el => {
        el.addEventListener('change', updatePerioJSON);
        if (el.tagName === 'INPUT') el.addEventListener('input', updatePerioJSON);
    });
});

function togglePerioInd(btn, type) {
    if ({{ $readOnly ? 'true' : 'false' }}) return;
    btn.classList.toggle('active');
    updatePerioJSON();
}

function updatePerioJSON() {
    const data = {};
    document.querySelectorAll('.perio-tooth').forEach(tooth => {
        const num = tooth.dataset.tooth;
        const inputs = Array.from(tooth.querySelectorAll('.perio-in')).map(i => i.value);
        const bleed = tooth.querySelector('.perio-ind-btn.bleed').classList.contains('active');
        const plaque = tooth.querySelector('.perio-ind-btn.plaque').classList.contains('active');
        
        if (inputs.some(v => v !== '') || bleed || plaque) {
            data[num] = {
                vals: inputs,
                bleed: bleed,
                plaque: plaque
            };
        }
    });
    const perioInput = document.getElementById('perioInput');
    if (perioInput) perioInput.value = JSON.stringify(data);
}

function resetPerio() {
    if (!confirm('Deseja limpar todos os dados do periodontograma?')) return;
    document.querySelectorAll('.perio-in').forEach(i => i.value = '');
    document.querySelectorAll('.perio-ind-btn').forEach(b => b.classList.remove('active'));
    updatePerioJSON();
}
</script>
