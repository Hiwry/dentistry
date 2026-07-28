{{-- Modals --}}

{{-- Plano de Tratamento Modal --}}
<div class="modal-overlay" id="planoModal">
    <div class="modal-box">
        <h3>Adicionar item ao plano de tratamento</h3>
        <form id="planoTratamentoForm" action="{{ route('atendimento.plano.store', $selectedConsulta) }}" method="POST">@csrf
            <div style="display:grid;gap:12px">
                <div class="form-group"><label>Procedimento *</label><input name="procedimento" class="care-input" placeholder="Nome do procedimento" required></div>
                <div class="form-group"><label>Diagnóstico</label><input name="diagnostico" class="care-input" placeholder="Diagnóstico associado"></div>
                <div class="form-row">
                    <div class="form-group"><label>Dente/Região</label><input name="dente_regiao" class="care-input" placeholder="Ex: 36"></div>
                    <div class="form-group"><label>Prioridade</label><select name="prioridade" class="care-input"><option value="baixa">Baixa</option><option value="media" selected>Média</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Sessões</label><input name="sessoes" type="number" class="care-input" value="1" min="1"></div>
                    <div class="form-group"><label>Valor estimado (R$)</label><input name="valor_estimado" type="number" class="care-input" step="0.01" min="0" value="0"></div>
                </div>
                <div class="form-group"><label>Alternativas</label><textarea name="alternativas" class="care-textarea" rows="2" placeholder="Alternativas terapêuticas"></textarea></div>
                <div class="form-group"><label>Riscos e benefícios</label><textarea name="riscos_beneficios" class="care-textarea" rows="2" placeholder="Riscos e benefícios do procedimento"></textarea></div>
                <div class="form-group"><label>Observações</label><textarea name="observacoes" class="care-textarea" rows="2" placeholder="Observações clínicas"></textarea></div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('planoModal')">Cancelar</button>
                    <button type="submit" class="care-button is-primary"><i class="fas fa-plus"></i> Adicionar</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Documento Modal --}}
<div class="modal-overlay" id="docModal">
    <div class="modal-box">
        <h3>Novo documento clínico</h3>
        <form id="docForm" action="{{ route('atendimento.documento.store', $selectedConsulta) }}" method="POST">@csrf
            <div style="display:grid;gap:12px">
                <div class="form-group"><label>Tipo de documento *</label><select name="tipo" class="care-input" required>@foreach($documentoTipos as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div class="form-group"><label>Título (opcional)</label><input name="titulo" class="care-input" placeholder="Título personalizado"></div>
                <div class="form-group"><label>Conteúdo (deixe em branco para usar template)</label><textarea name="conteudo" class="care-textarea" rows="8" placeholder="Conteúdo do documento (será preenchido automaticamente)"></textarea></div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('docModal')">Cancelar</button>
                    <button type="submit" class="care-button is-primary"><i class="fas fa-file-plus"></i> Criar documento</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Anexo Modal --}}
<div class="modal-overlay" id="anexoModal">
    <div class="modal-box">
        <h3>Enviar anexo clínico</h3>
        <form id="anexoForm" action="{{ route('atendimento.anexo.store', $selectedConsulta) }}" method="POST" enctype="multipart/form-data">@csrf
            <div style="display:grid;gap:12px">
                <div class="form-group"><label>Arquivo *</label><input type="file" name="arquivo" class="care-input" style="padding:10px" accept="image/*,.pdf" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Categoria</label><select name="categoria" class="care-input">@foreach($anexoCategorias as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div class="form-group"><label>Dente</label><input name="dente" class="care-input" placeholder="Ex: 36"></div>
                </div>
                <div class="form-group"><label>Observações</label><textarea name="observacoes" class="care-textarea" rows="2" placeholder="Detalhes do anexo"></textarea></div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('anexoModal')">Cancelar</button>
                    <button type="submit" class="care-button is-primary"><i class="fas fa-upload"></i> Enviar</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Orçamento Modal --}}
<div class="modal-overlay" id="orcamentoModal">
    <div class="modal-box">
        <h3>Gerar orçamento do plano de tratamento</h3>
        <form action="{{ route('atendimento.orcamento.gerar', $selectedConsulta) }}" method="POST">@csrf
            <div style="display:grid;gap:12px">
                <div class="form-group"><label>Selecione os itens do plano</label>
                    @foreach($planoTratamento as $pi)
                    <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;font-weight:700;padding:8px 0;cursor:pointer">
                        <input type="checkbox" name="item_ids[]" value="{{ $pi->id }}" checked style="width:18px;height:18px;accent-color:var(--accent)">
                        {{ $pi->procedimento }} — R$ {{ number_format($pi->valor_estimado,2,',','.') }} ({{ $pi->sessoes }}x)
                    </label>
                    @endforeach
                    @if($planoTratamento->count() === 0)<span style="color:var(--muted);font-size:.86rem">Nenhum item no plano. Adicione itens primeiro.</span>@endif
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Desconto (R$)</label><input name="desconto" type="number" class="care-input" step="0.01" min="0" value="0"></div>
                    <div class="form-group"><label>Parcelas</label><input name="parcelamento" type="number" class="care-input" min="1" max="24" value="1"></div>
                </div>
                <div class="form-group"><label>Forma de pagamento</label><select name="forma_pagamento" class="care-input"><option value="">Selecione</option><option value="dinheiro">Dinheiro</option><option value="pix">PIX</option><option value="cartao_credito">Cartão de crédito</option><option value="cartao_debito">Cartão de débito</option><option value="boleto">Boleto</option><option value="convenio">Convênio</option></select></div>
                <div class="form-group"><label>Observações</label><textarea name="observacoes" class="care-textarea" rows="2" placeholder="Observações do orçamento"></textarea></div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('orcamentoModal')">Cancelar</button>
                    <button type="submit" class="care-button is-primary" @disabled($planoTratamento->count()===0)><i class="fas fa-file-invoice-dollar"></i> Gerar orçamento</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Procedimento Modal - Enhanced with plan linking and autocomplete --}}
<div class="modal-overlay" id="procModal">
    <div class="modal-box">
        <h3><i class="fas fa-check-circle" style="color:#10b981"></i> Registrar procedimento realizado</h3>
        <div id="procPlanoLinkInfo" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:12px;background:rgba(99,102,241,0.06);border:1px solid rgba(99,102,241,0.15);font-size:.82rem;color:#6366f1">
            <i class="fas fa-link"></i> <span id="procPlanoLinkText">Vinculado ao plano de tratamento</span>
        </div>
        <form id="procForm" action="{{ route('atendimento.procedimento.store', $selectedConsulta) }}" method="POST">@csrf
            <div style="display:grid;gap:12px">
                <div class="form-group">
                    <label>Procedimento *</label>
                    <input name="procedimento" id="procProcedimento" class="care-input" placeholder="Procedimento executado" required list="procAutoList">
                    <datalist id="procAutoList">
                        @foreach($configuracoesProcedimentos ?? collect() as $cp)
                        <option value="{{ $cp->nome }}" data-tuss="{{ $cp->codigo_tuss }}" data-valor="{{ $cp->valor_sugerido }}">
                        @endforeach
                    </datalist>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Dente/Região</label><input name="dente_regiao" id="procDenteRegiao" class="care-input" placeholder="Ex: 36"></div>
                    <div class="form-group"><label>Código TUSS</label><input name="codigo_tuss" id="procCodigoTuss" class="care-input" placeholder="Se aplicável"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Quantidade</label><input name="quantidade" type="number" class="care-input" value="1" min="1"></div>
                    <div class="form-group"><label>Valor (R$)</label><input name="valor" id="procValor" type="number" class="care-input" step="0.01" min="0" value="0"></div>
                </div>
                <div class="form-group">
                    <label>Vincular ao Plano de Tratamento</label>
                    <select name="plano_item_id" id="procPlanoItemId" class="care-input" onchange="onProcPlanoChange(this)">
                        <option value="">Nenhum (procedimento avulso)</option>
                        @foreach($planoTratamento->whereIn('status', ['aceito','em_andamento']) ?? collect() as $pi)
                        <option value="{{ $pi->id }}" data-proc="{{ $pi->procedimento }}" data-dente="{{ $pi->dente_regiao }}" data-valor="{{ $pi->valor_estimado }}" data-sessoes="{{ $pi->sessoes }}" data-realizadas="{{ $pi->sessoes_realizadas }}">
                            {{ $pi->procedimento }} ({{ $pi->dente_regiao ?: 'Geral' }}) — {{ $pi->sessoes_realizadas }}/{{ $pi->sessoes }} sessões
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group"><label>Materiais</label><textarea name="materiais" class="care-textarea" rows="2" placeholder="Materiais utilizados"></textarea></div>
                <div class="form-group"><label>Notas de evolução</label><textarea name="notas_evolucao" class="care-textarea" rows="2" placeholder="Anotações clínicas sobre o procedimento"></textarea></div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="button" class="care-button is-secondary" onclick="closeProcModal()">Cancelar</button>
                    <button type="submit" class="care-button is-primary"><i class="fas fa-check"></i> Registrar</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal-overlay" id="paymentModal">
    <div class="modal-box" style="max-width:400px">
        <h3><i class="fas fa-dollar-sign" style="color:#10b981"></i> Registrar Recebimento</h3>
        <form id="paymentForm" onsubmit="return false">
            <input type="hidden" id="paymentProcId">
            <div style="display:grid;gap:12px;margin-top:10px">
                <div>
                    <strong>Valor a receber:</strong>
                    <span id="paymentValorDisplay" style="font-size:1.2rem;color:#10b981;font-weight:bold;margin-left:5px">R$ 0,00</span>
                </div>
                <div class="form-group">
                    <label>Forma de Pagamento *</label>
                    <select id="paymentFormaPagamento" class="care-input" required>
                        <option value="pix" selected>PIX</option>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="cartao_credito">Cartão de Crédito</option>
                        <option value="cartao_debito">Cartão de Débito</option>
                        <option value="boleto">Boleto</option>
                        <option value="convenio">Convênio</option>
                    </select>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:10px">
                    <button type="button" class="care-button is-secondary" onclick="closeModal('paymentModal')">Cancelar</button>
                    <button type="button" class="care-button is-primary" onclick="confirmPayment()"><i class="fas fa-check"></i> Confirmar Pagamento</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal de Resumo, Linha do Tempo e Financeiro --}}
<div class="modal-overlay" id="sideInfoModal">
    <div class="modal-box" style="max-width: 600px; width: 92%;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
            <h3 style="margin:0; font-size:1.15rem; color:var(--ink); display:flex; align-items:center; gap:10px;">
                <i class="fas fa-chart-pie" style="color:var(--accent-dark)"></i>
                Resumo, Linha do Tempo & Financeiro
            </h3>
            <button type="button" class="ghost-icon-button" onclick="closeModal('sideInfoModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="display:grid; gap:16px;">
            @include('atendimento.partials.sidebar-right')
        </div>
    </div>
</div>

