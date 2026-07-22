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

        <div id="dynamic-clinical-alerts" style="display:none;margin-bottom:14px;padding:16px;border-radius:18px;background:rgba(239, 68, 68, 0.06);border:1px solid rgba(239, 68, 68, 0.15)">
            <h4 style="margin:0 0 8px 0;font-size:.88rem;color:#b91c1c;font-weight:800;display:flex;align-items:center;gap:8px">
                <i class="fas fa-triangle-exclamation"></i> ALERTA CLÍNICO: Cuidados e Contraindicações
            </h4>
            <ul id="dynamic-alerts-list" style="margin:0;padding-left:20px;font-size:.82rem;color:#7f1d1d;line-height:1.6">
            </ul>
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
            <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>🫀 Doenças sistêmicas</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(220px, 1fr));gap:12px">
                    @php $selectedDoencasIds = $selectedConsulta?->paciente->doencas->pluck('id')->toArray() ?? []; @endphp
                    @forelse($configuracoesDoencas as $doenca)
                    <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                        <input type="checkbox" name="doencas_sistemicas[]" value="{{ $doenca->id }}" @checked(in_array($doenca->id,$selectedDoencasIds)) class="doenca-checkbox" data-id="{{ $doenca->id }}" style="width:16px;height:16px;accent-color:var(--accent)"> {{ $doenca->nome }}
                    </label>
                    @empty
                    <div style="color:var(--muted);font-size:.84rem;grid-column:1/-1">Nenhuma doença cadastrada nas configurações.</div>
                    @endforelse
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

        {{-- Seção de Perfil Clínico Especializado (Condicional por Prontuário) --}}
        @php
            $tipoProntuario = $selectedConsulta?->paciente->tipo_prontuario ?? 'adulto';
        @endphp

        @if($tipoProntuario === 'infantil')
            {{-- Seção: Perfil Infantil --}}
            <div class="anamnese-section">
                <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                    <span>👦 Perfil Infantil (0 a 12 anos)</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="anamnese-section-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Hábitos Infantis</label>
                            <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px">
                                <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                                    <input type="checkbox" name="habito_chupeta" value="1" @checked($anamnese?->habito_chupeta) style="width:16px;height:16px;accent-color:var(--accent)"> Uso de chupeta
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                                    <input type="checkbox" name="habito_mamadeira" value="1" @checked($anamnese?->habito_mamadeira) style="width:16px;height:16px;accent-color:var(--accent)"> Uso de mamadeira
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                                    <input type="checkbox" name="habito_succao_digital" value="1" @checked($anamnese?->habito_succao_digital) style="width:16px;height:16px;accent-color:var(--accent)"> Sucção digital (dedo)
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Tipo de Dentição</label>
                            <select name="tipo_denticao" class="care-input">
                                <option value="">Selecione...</option>
                                @foreach(['decidua'=>'Dentição Decídua (Leite)','mista'=>'Dentição Mista','permanente'=>'Dentição Permanente'] as $k=>$v)
                                    <option value="{{ $k }}" @selected($anamnese?->tipo_denticao===$k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Histórico Pediátrico</label>
                            <textarea name="historico_pediatrico" class="care-textarea" rows="2" placeholder="Histórico de desenvolvimento, partos, amamentação, etc.">{{ $anamnese?->historico_pediatrico }}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Prevenção e Orientações</label>
                            <textarea name="prevencao" class="care-textarea" rows="2" placeholder="Aplicação de flúor, selantes, orientações de escovação.">{{ $anamnese?->prevencao }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($tipoProntuario === 'idoso')
            {{-- Seção: Perfil Idoso --}}
            <div class="anamnese-section">
                <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                    <span>👴 Perfil Idoso (Geriatria)</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="anamnese-section-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Uso de Prótese</label>
                            <input name="uso_protese" class="care-input" value="{{ $anamnese?->uso_protese }}" placeholder="Ex: Superior total, inferior parcial móvel">
                        </div>
                        <div class="form-group">
                            <label>Xerostomia (Boca Seca)</label>
                            <div style="margin-top:8px">
                                <label style="display:inline-flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                                    <input type="checkbox" name="xerostomia" value="1" @checked($anamnese?->xerostomia) style="width:16px;height:16px;accent-color:var(--accent)"> Apresenta xerostomia (boca seca)
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Mobilidade Dentária</label>
                            <div style="margin-top:8px;display:flex;align-items:center;gap:20px">
                                <label style="display:inline-flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;cursor:pointer">
                                    <input type="checkbox" name="mobilidade_dentaria" value="1" @checked($anamnese?->mobilidade_dentaria) style="width:16px;height:16px;accent-color:var(--accent)"> Apresenta mobilidade dentária
                                </label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Grau de Mobilidade (se houver)</label>
                            <select name="grau_mobilidade" class="care-input">
                                <option value="">Selecione...</option>
                                @foreach(['grau_i'=>'Grau I','grau_ii'=>'Grau II','grau_iii'=>'Grau III'] as $k=>$v)
                                    <option value="{{ $k }}" @selected($anamnese?->grau_mobilidade===$k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Doenças Crônicas / Acompanhamento</label>
                            <textarea name="doencas_cronicas" class="care-textarea" rows="2" placeholder="Acompanhamento de hipertensão, diabetes, osteoporose, etc.">{{ $anamnese?->doencas_cronicas }}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Risco Periodontal</label>
                            <select name="risco_periodontal" class="care-input">
                                <option value="">Selecione...</option>
                                @foreach(['baixo'=>'Baixo','moderado'=>'Moderado','alto'=>'Alto'] as $k=>$v)
                                    <option value="{{ $k }}" @selected($anamnese?->risco_periodontal===$k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($tipoProntuario === 'ortodontico')
            {{-- Seção: Perfil Ortodôntico --}}
            <div class="anamnese-section">
                <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                    <span>🦷 Perfil Ortodôntico (Controle de Aparelho)</span><i class="fas fa-chevron-down"></i>
                </div>
                <div class="anamnese-section-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tipo de Aparelho</label>
                            <input name="tipo_aparelho" class="care-input" value="{{ $anamnese?->tipo_aparelho }}" placeholder="Ex: Fixo Metálico, Autoligável, Estético">
                        </div>
                        <div class="form-group">
                            <label>Data de Instalação</label>
                            <input type="date" name="data_instalacao_aparelho" class="care-input" value="{{ $anamnese?->data_instalacao_aparelho?->toDateString() }}">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Manutenções / Fios Utilizados</label>
                            <textarea name="manutencoes_aparelho" class="care-textarea" rows="2" placeholder="Registro das manutenções, diâmetro dos arcos.">{{ $anamnese?->manutencoes_aparelho }}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Uso de Elásticos</label>
                            <textarea name="elasticos_aparelho" class="care-textarea" rows="2" placeholder="Indicação e frequência do uso de elásticos.">{{ $anamnese?->elasticos_aparelho }}</textarea>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Registro de Quebras / Intercorrências</label>
                            <textarea name="quebras_aparelho" class="care-textarea" rows="2" placeholder="Braquetes descolados, fios soltos, etc.">{{ $anamnese?->quebras_aparelho }}</textarea>
                        </div>
                        <div class="form-group">
                            <label>Evolução Ortodôntica</label>
                            <textarea name="evolucao_ortodontica" class="care-textarea" rows="2" placeholder="Acompanhamento do alinhamento, nivelamento, intercuspidação.">{{ $anamnese?->evolucao_ortodontica }}</textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Previsão de Término</label>
                        <input type="date" name="previsao_termino_aparelho" class="care-input" value="{{ $anamnese?->previsao_termino_aparelho?->toDateString() }}" style="max-width:300px">
                    </div>
                </div>
            </div>
        @endif

        {{-- Seção: Farmácia / Medicamentos do Paciente --}}
        <div class="anamnese-section">
            <div class="anamnese-section-header open" onclick="this.classList.toggle('open');this.nextElementSibling.style.display=this.classList.contains('open')?'grid':'none'">
                <span>💊 Farmácia / Medicamentos do Paciente</span><i class="fas fa-chevron-down"></i>
            </div>
            <div class="anamnese-section-body">
                <div class="patient-pharmacy-manager" style="border: 1px solid rgba(223, 233, 244, 0.8); border-radius: 18px; padding: 18px; background: #fff;">
                    <p style="font-size:.82rem;color:var(--muted);margin-bottom:14px">Cadastre aqui os medicamentos de uso contínuo ou temporário que o paciente está utilizando e vincule-os às suas doenças.</p>
                    
                    {{-- Lista de medicamentos --}}
                    <table class="care-table" id="patientMedicinesTable" style="width:100%; font-size:.84rem; margin-bottom:18px">
                        <thead>
                            <tr style="border-bottom:2px solid #e2e8f0; text-align:left; font-weight:700">
                                <th style="padding:8px">Medicamento</th>
                                <th style="padding:8px">Dosagem</th>
                                <th style="padding:8px">Frequência</th>
                                <th style="padding:8px">Indicação</th>
                                <th style="padding:8px">Doença Relacionada</th>
                                <th style="padding:8px; text-align:center">Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($medicamentosPaciente as $medPac)
                                <tr id="med-row-{{ $medPac->id }}" style="border-bottom:1px solid #e2e8f0">
                                    <td style="padding:8px"><strong>{{ $medPac->nome_medicamento }}</strong></td>
                                    <td style="padding:8px">{{ $medPac->dosagem }}</td>
                                    <td style="padding:8px">{{ $medPac->frequencia }}</td>
                                    <td style="padding:8px">{{ $medPac->indicacao ?: '—' }}</td>
                                    <td style="padding:8px"><span style="background:rgba(24,184,190,0.08);color:var(--accent-dark);padding:2px 8px;border-radius:99px;font-size:.76rem;font-weight:600">{{ $medPac->doencaRelacionada?->nome ?: '—' }}</span></td>
                                    <td style="padding:8px; text-align:center">
                                        <button type="button" class="care-button is-danger is-small" style="padding:2px 8px;min-height:24px;font-size:.75rem" onclick="removePatientMedicine({{ $medPac->id }})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr class="no-medicines-row"><td colspan="6" style="padding:12px; text-align:center; color:var(--muted)">Nenhum medicamento cadastrado para o paciente.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{-- Form de adição rápida --}}
                    <div style="border-top:1px dashed #cbd5e1; padding-top:16px">
                        <h4 style="font-size:.88rem; font-weight:700; color:var(--ink); margin-bottom:12px">Adicionar Medicamento ao Paciente</h4>
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px">
                            <div class="form-group">
                                <label style="font-size:.78rem">Medicamento Cadastrado</label>
                                <select id="add_med_id" class="care-input" style="height:38px; font-size:.82rem" onchange="onConfigMedChange()">
                                    <option value="">Digitar Manualmente...</option>
                                    @foreach($configuracoesMedicamentos as $cm)
                                        <option value="{{ $cm->id }}" data-nome="{{ $cm->nome }}">{{ $cm->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label style="font-size:.78rem">Nome do Medicamento *</label>
                                <input type="text" id="add_med_nome" class="care-input" style="height:38px; font-size:.82rem" placeholder="Ex: Paracetamol 500mg">
                            </div>
                            <div class="form-group">
                                <label style="font-size:.78rem">Dosagem *</label>
                                <input type="text" id="add_med_dosagem" class="care-input" style="height:38px; font-size:.82rem" placeholder="Ex: 1 comprimido">
                            </div>
                            <div class="form-group">
                                <label style="font-size:.78rem">Frequência *</label>
                                <input type="text" id="add_med_frequencia" class="care-input" style="height:38px; font-size:.82rem" placeholder="Ex: De 8h em 8h">
                            </div>
                            <div class="form-group">
                                <label style="font-size:.78rem">Indicação (Opcional)</label>
                                <input type="text" id="add_med_indicacao" class="care-input" style="height:38px; font-size:.82rem" placeholder="Ex: Dor de cabeça">
                            </div>
                            <div class="form-group">
                                <label style="font-size:.78rem">Doença Relacionada</label>
                                <select id="add_med_doenca_id" class="care-input" style="height:38px; font-size:.82rem">
                                    <option value="">Selecione...</option>
                                    @foreach($selectedConsulta?->paciente->doencas as $cd)
                                        <option value="{{ $cd->id }}">{{ $cd->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group" style="grid-column: 1 / -1">
                                <label style="font-size:.78rem">Observações (Opcional)</label>
                                <input type="text" id="add_med_observacoes" class="care-input" style="height:38px; font-size:.82rem" placeholder="Qualquer anotação sobre o uso deste medicamento">
                            </div>
                            <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end">
                                <button type="button" class="care-button is-primary" style="height:38px; padding:0 16px; font-size:.82rem" onclick="addPatientMedicine({{ $selectedConsulta->paciente_id }})">
                                    <i class="fas fa-plus"></i> Adicionar
                                </button>
                            </div>
                        </div>
                    </div>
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
