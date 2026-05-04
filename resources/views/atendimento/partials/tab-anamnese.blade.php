{{-- Anamnese Tab - Collapsible Sections --}}
@if($hasConsulta)
<form id="anamneseForm" action="{{ route('atendimento.anamnese.save', $selectedConsulta) }}" method="POST">@csrf
    <div style="display:grid;gap:10px">
        <div class="section-title" style="display:flex;align-items:center;justify-content:space-between">
            <span>📋 Anamnese do Paciente</span>
            @if($anamnese?->preenchida_em)
            <span style="font-size:.75rem;color:var(--success);font-weight:700;display:flex;align-items:center;gap:6px"><i class="fas fa-circle-check"></i> Preenchida em {{ $anamnese->preenchida_em->format('d/m/Y H:i') }}{{ $anamnese->preenchidoPor ? ' por '.$anamnese->preenchidoPor->name : '' }}</span>
            @else
            <span style="font-size:.75rem;color:#d97706;font-weight:700;display:flex;align-items:center;gap:6px"><i class="fas fa-circle-exclamation"></i> Pendente</span>
            @endif
        </div>

        {{-- Seção 1: Queixa e história --}}
        <div class="anamnese-section">
            <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>🩺 Queixa e história clínica</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body">
                <div class="form-group"><label>Queixa principal</label><textarea name="queixa_principal" class="care-textarea" rows="2" placeholder="O que trouxe o paciente">{{ $anamnese?->queixa_principal }}</textarea></div>
                <div class="form-group"><label>História da doença atual</label><textarea name="historia_doenca_atual" class="care-textarea" rows="2" placeholder="Evolução do quadro atual">{{ $anamnese?->historia_doenca_atual }}</textarea></div>
                <div class="form-row">
                    <div class="form-group"><label>Histórico odontológico</label><textarea name="historico_odontologico" class="care-textarea" rows="2" placeholder="Tratamentos anteriores">{{ $anamnese?->historico_odontologico }}</textarea></div>
                    <div class="form-group"><label>Histórico médico</label><textarea name="historico_medico" class="care-textarea" rows="2" placeholder="Doenças, internações">{{ $anamnese?->historico_medico }}</textarea></div>
                </div>
            </div>
        </div>

        {{-- Seção 2: Alergias, medicamentos, cirurgias --}}
        <div class="anamnese-section">
            <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>💊 Alergias, medicamentos e cirurgias</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body">
                <div class="form-row">
                    <div class="form-group"><label>Alergias</label><textarea name="alergias" class="care-textarea" rows="1" placeholder="Medicamentos, materiais, látex">{{ $anamnese?->alergias }}</textarea></div>
                    <div class="form-group"><label>Medicamentos em uso</label><textarea name="medicamentos_uso" class="care-textarea" rows="1" placeholder="Lista de medicamentos atuais">{{ $anamnese?->medicamentos_uso }}</textarea></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Cirurgias anteriores</label><textarea name="cirurgias_anteriores" class="care-textarea" rows="1" placeholder="Cirurgias realizadas">{{ $anamnese?->cirurgias_anteriores }}</textarea></div>
                    <div class="form-group"><label>Pressão arterial</label><input name="pressao_arterial" class="care-input" value="{{ $anamnese?->pressao_arterial }}" placeholder="Ex: 120/80"></div>
                </div>
            </div>
        </div>

        {{-- Seção 3: Doenças sistêmicas --}}
        <div class="anamnese-section">
            <div class="anamnese-section-header" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>🫀 Doenças sistêmicas</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body" style="display:none">
                <div style="display:flex;flex-wrap:wrap;gap:12px">
                    @php $doencas = $anamnese?->doencas_sistemicas ?? []; @endphp
                    @foreach(['diabetes'=>'Diabetes','hipertensao'=>'Hipertensão','cardiopatia'=>'Cardiopatia','hepatite'=>'Hepatite','hiv'=>'HIV','asma'=>'Asma','epilepsia'=>'Epilepsia','renal'=>'Doença Renal','tireoide'=>'Tireoide','cancer'=>'Câncer','autoimune'=>'Doença Autoimune','coagulopatia'=>'Coagulopatia'] as $key=>$label)
                    <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                        <input type="checkbox" name="doencas_sistemicas[]" value="{{ $key }}" @checked(in_array($key,$doencas)) style="width:16px;height:16px;accent-color:var(--accent)"> {{ $label }}
                    </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Seção 4: Condições e hábitos --}}
        <div class="anamnese-section">
            <div class="anamnese-section-header" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>🤰 Condições e hábitos</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body" style="display:none">
                <div style="display:flex;flex-wrap:wrap;gap:16px">
                    @foreach([['gravidez','Gestante'],['fumante','Tabagismo'],['habito_alcool','Álcool'],['habito_bruxismo','Bruxismo'],['ansiedade_fobia','Ansiedade/Fobia'],['risco_sangramento','Risco sangramento'],['risco_infeccioso','Risco infeccioso'],['profilaxia_antibiotica','Profilaxia ATB']] as [$field,$label])
                    <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;font-weight:700;cursor:pointer">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked($anamnese?->{$field}) style="width:18px;height:18px;accent-color:var(--accent)"> {{ $label }}
                    </label>
                    @endforeach
                </div>
                <div class="form-group"><label>Higiene oral</label><select name="habito_higiene_oral" class="care-input"><option value="">Não informado</option>@foreach(['boa'=>'Boa','regular'=>'Regular','ruim'=>'Ruim'] as $v=>$l)<option value="{{ $v }}" @selected($anamnese?->habito_higiene_oral===$v)>{{ $l }}</option>@endforeach</select></div>
            </div>
        </div>

        {{-- Seção 5: Dor --}}
        <div class="anamnese-section">
            <div class="anamnese-section-header" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>😰 Dor</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body" style="display:none">
                <div class="form-row">
                    <div class="form-group"><label>Localização</label><input name="dor_localizacao" class="care-input" value="{{ $anamnese?->dor_localizacao }}" placeholder="Região da dor"></div>
                    <div class="form-group"><label>Intensidade</label><select name="dor_intensidade" class="care-input"><option value="">Sem dor</option>@foreach(['leve'=>'Leve','moderada'=>'Moderada','intensa'=>'Intensa','insuportavel'=>'Insuportável'] as $v=>$l)<option value="{{ $v }}" @selected($anamnese?->dor_intensidade===$v)>{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Duração</label><input name="dor_duracao" class="care-input" value="{{ $anamnese?->dor_duracao }}" placeholder="Ex: 3 dias, contínua"></div>
                    <div class="form-group"><label>Gatilhos</label><input name="dor_gatilhos" class="care-input" value="{{ $anamnese?->dor_gatilhos }}" placeholder="Frio, quente, mastigação"></div>
                </div>
            </div>
        </div>

        {{-- Observações --}}
        <div class="form-group"><label>Observações médicas</label><textarea name="observacoes_medicas" class="care-textarea" rows="2" placeholder="Observações adicionais">{{ $anamnese?->observacoes_medicas }}</textarea></div>

        {{-- Termo --}}
        <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;font-weight:700;cursor:pointer;padding:12px;border-radius:14px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.92)">
            <input type="checkbox" name="termo_veracidade" value="1" @checked($anamnese?->termo_veracidade) style="width:18px;height:18px;accent-color:var(--accent)">
            Confirmo a veracidade das informações prestadas
        </label>

        <button type="submit" class="care-button is-primary" style="justify-self:start"><i class="fas fa-save"></i><span>Salvar anamnese</span></button>
    </div>
</form>
@endif
