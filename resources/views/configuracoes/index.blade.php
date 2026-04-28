@extends('layouts.app')

@section('page-title', 'Configurações')

@php
    $user = Auth::user();
    $tenant = $user->tenant;
    $clinicName = $tenant->nome ?? 'Clínica Sorriso';
    $clinicEmail = $tenant->email ?? '';
    $clinicPhone = $tenant->telefone ?? '';
    $tenantId = $user?->tenant_id;
    $isAdmin = $user?->isAdmin();

    \App\Models\ConsultaTipo::ensureDefaultsForTenant($tenantId);
    \App\Models\Plano::ensureDefaultsForTenant($tenantId);

    $consultaTipos = \App\Models\ConsultaTipo::where('tenant_id', $tenantId)
        ->orderBy('categoria')
        ->orderBy('nome')
        ->get();
    $tipoCategorias = \App\Models\ConsultaTipo::CATEGORIAS;
    $planos = \App\Models\Plano::where('tenant_id', $tenantId)
        ->orderByDesc('ativo')
        ->orderBy('nome')
        ->get();
    $planoRecorrencias = \App\Models\Plano::RECORRENCIAS;
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/configuracoes.css') }}">
@endpush

@section('content')
<div class="cfg-page">
    <div>
        <p class="cfg-subtitle">Gerencie as preferências e configurações do sistema</p>
    </div>

    @if(session('success'))
        <div class="cfg-flash success">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="cfg-flash error">
            <i class="fas fa-triangle-exclamation"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <div class="cfg-layout">
        {{-- Sidebar Navigation --}}
        <div class="cfg-sidebar">
            <button class="cfg-nav-item active" data-tab="geral"><i class="fas fa-gear"></i> Geral</button>
            <button class="cfg-nav-item" data-tab="perfil"><i class="fas fa-building"></i> Perfil da Clínica</button>
            <button class="cfg-nav-item" data-tab="usuarios"><i class="fas fa-users"></i> Usuários</button>
            <button class="cfg-nav-item" data-tab="permissoes"><i class="fas fa-shield-halved"></i> Permissões</button>
            <button class="cfg-nav-item" data-tab="especialidades"><i class="fas fa-tooth"></i> Especialidades</button>
            <button class="cfg-nav-item" data-tab="procedimentos"><i class="fas fa-clipboard-list"></i> Consultas e Exames</button>
            <button class="cfg-nav-item" data-tab="planos"><i class="fas fa-id-card"></i> Planos</button>
            <button class="cfg-nav-item" data-tab="convenios"><i class="fas fa-handshake"></i> Convênios</button>
            <button class="cfg-nav-item" data-tab="pagamento"><i class="fas fa-credit-card"></i> Formas de Pagamento</button>
            <button class="cfg-nav-item" data-tab="comunicacao"><i class="fas fa-comment-dots"></i> Comunicação</button>
            <button class="cfg-nav-item" data-tab="templates"><i class="fas fa-file-lines"></i> Templates</button>
            <button class="cfg-nav-item" data-tab="integracoes"><i class="fas fa-puzzle-piece"></i> Integrações</button>
            <button class="cfg-nav-item" data-tab="seguranca"><i class="fas fa-lock"></i> Segurança</button>
            <button class="cfg-nav-item" data-tab="logs"><i class="fas fa-list-check"></i> Logs do Sistema</button>
            <button class="cfg-nav-item" data-tab="backup"><i class="fas fa-database"></i> Backup</button>

            <div class="cfg-plan-card">
                <div class="cfg-plan-icon"><i class="fas fa-star"></i></div>
                <div class="cfg-plan-info">
                    <strong>Seu plano Premium</strong>
                    <span>Vence em {{ now()->addMonths(3)->format('d/m/Y') }}</span><br>
                    <a href="#">Ver planos</a>
                </div>
            </div>
        </div>

        {{-- Content Area --}}
        <div>
            {{-- TAB: Geral --}}
            <div class="cfg-tab-panel active" id="tab-geral">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Configurações Gerais</h3>
                        <p class="cfg-desc">Personalize as configurações básicas do sistema</p>

                        <div class="cfg-form-grid">
                            <div class="cfg-field"><label>Nome da Clínica</label><input type="text" value="{{ $clinicName }}"></div>
                            <div class="cfg-field"><label>CRO da Clínica</label><input type="text" value="CRO/SP 123456"></div>
                            <div class="cfg-field"><label>E-mail principal</label><input type="email" value="{{ $clinicEmail }}"></div>
                            <div class="cfg-field"><label>Telefone principal</label><input type="tel" value="{{ $clinicPhone }}"></div>
                        </div>

                        <div class="cfg-form-grid three" style="margin-top:18px">
                            <div class="cfg-field"><label>Endereço</label><input type="text" value="Rua das Flores, 123 - Jardim Paulista"></div>
                            <div class="cfg-field"><label>CEP</label><input type="text" value="01409-000"></div>
                            <div class="cfg-field"><label>Cidade/Estado</label><input type="text" value="São Paulo - SP"></div>
                        </div>

                        <div style="margin-top:24px">
                            <label style="font-size:.84rem;font-weight:700;display:block;margin-bottom:8px">Logo da Clínica</label>
                            <div class="cfg-logo-area">
                                <div class="cfg-logo-preview"><i class="fas fa-tooth"></i></div>
                                <div>
                                    <button class="cfg-logo-btn"><i class="fas fa-upload"></i> Alterar logo</button>
                                    <div class="cfg-logo-hint">PNG ou JPG. Máx. 2MB</div>
                                </div>
                            </div>
                        </div>

                        <div class="cfg-form-grid">
                            <div class="cfg-field"><label>Moeda padrão</label><select><option>Real (R$)</option><option>Dólar (US$)</option></select></div>
                            <div class="cfg-field"><label>Fuso horário</label><select><option>(GMT-03:00) Brasília</option><option>(GMT-04:00) Manaus</option><option>(GMT-05:00) Acre</option></select></div>
                        </div>
                    </div>

                    <div class="cfg-section">
                        <h3>Preferências do Sistema</h3>
                        <p class="cfg-desc">Configure preferências de uso do sistema</p>
                        <div class="cfg-toggle-grid">
                            <div class="cfg-toggle-item"><span>Confirmação de agendamento por WhatsApp</span><label class="cfg-switch"><input type="checkbox" checked><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Notificações por e-mail</span><label class="cfg-switch"><input type="checkbox" checked><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Lembretes automáticos de consultas</span><label class="cfg-switch"><input type="checkbox" checked><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Notificações no navegador</span><label class="cfg-switch"><input type="checkbox" checked><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Permitir reagendamento online</span><label class="cfg-switch"><input type="checkbox"><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Mostrar dicas do sistema</span><label class="cfg-switch"><input type="checkbox" checked><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Exibir aniversário dos pacientes</span><label class="cfg-switch"><input type="checkbox" checked><span class="slider"></span></label></div>
                            <div class="cfg-toggle-item"><span>Tema escuro</span><label class="cfg-switch"><input type="checkbox"><span class="slider"></span></label></div>
                        </div>
                    </div>
                </div>
                <div class="cfg-footer">
                    <button class="cfg-btn cancel">Cancelar</button>
                    <button class="cfg-btn save">Salvar alterações</button>
                </div>
            </div>

            {{-- TAB: Perfil da Clínica --}}
            <div class="cfg-tab-panel" id="tab-perfil">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Perfil da Clínica</h3>
                        <p class="cfg-desc">Informações detalhadas sobre a clínica</p>
                        <div class="cfg-form-grid">
                            <div class="cfg-field"><label>CNPJ</label><input type="text" value="{{ $tenant->cnpj ?? '' }}" placeholder="00.000.000/0001-00"></div>
                            <div class="cfg-field"><label>Inscrição Estadual</label><input type="text" placeholder="Inscrição Estadual"></div>
                            <div class="cfg-field"><label>Responsável Técnico</label><input type="text" value="{{ $user->name }}"></div>
                            <div class="cfg-field"><label>CRO do Responsável</label><input type="text" placeholder="CRO/UF 000000"></div>
                            <div class="cfg-field full"><label>Descrição da Clínica</label><input type="text" placeholder="Breve descrição da clínica para pacientes"></div>
                        </div>
                    </div>
                </div>
                <div class="cfg-footer"><button class="cfg-btn cancel">Cancelar</button><button class="cfg-btn save">Salvar alterações</button></div>
            </div>

            {{-- TAB: Usuários --}}
            <div class="cfg-tab-panel" id="tab-usuarios">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Gerenciar Usuários</h3>
                        <p class="cfg-desc">Adicione e gerencie os usuários do sistema</p>
                        <button class="cfg-logo-btn" style="margin-bottom:20px"><i class="fas fa-plus"></i> Adicionar usuário</button>
                        <table class="rel-table" style="width:100%">
                            <thead><tr><th>Nome</th><th>E-mail</th><th>Função</th><th>Status</th><th>Ações</th></tr></thead>
                            <tbody>
                                @foreach(\App\Models\User::where('tenant_id',$user->tenant_id)->get() as $u)
                                <tr>
                                    <td><strong>{{ $u->name }}</strong></td>
                                    <td>{{ $u->email }}</td>
                                    <td>{{ ucfirst($u->role) }}</td>
                                    <td><span class="rel-status green">Ativo</span></td>
                                    <td><button style="background:none;border:none;color:var(--muted);cursor:pointer"><i class="fas fa-ellipsis-vertical"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB: Especialidades --}}
            <div class="cfg-tab-panel" id="tab-especialidades">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Especialidades</h3>
                        <p class="cfg-desc">Gerencie as especialidades oferecidas pela clínica</p>
                        <button class="cfg-logo-btn" style="margin-bottom:20px"><i class="fas fa-plus"></i> Nova especialidade</button>
                        @foreach(['Clínica Geral','Ortodontia','Implantodontia','Endodontia','Periodontia','Odontopediatria','Prótese Dentária','Cirurgia'] as $esp)
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid rgba(221,231,242,.5)">
                            <div style="display:flex;align-items:center;gap:12px"><i class="fas fa-tooth" style="color:var(--accent)"></i><strong style="font-size:.92rem">{{ $esp }}</strong></div>
                            <div style="display:flex;gap:8px"><button style="background:none;border:none;color:var(--muted);cursor:pointer"><i class="fas fa-pen"></i></button><button style="background:none;border:none;color:var(--danger);cursor:pointer"><i class="fas fa-trash"></i></button></div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- TAB: Procedimentos / Tipos de consulta --}}
            <div class="cfg-tab-panel" id="tab-procedimentos">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Tipos de Consultas e Exames</h3>
                        <p class="cfg-desc">Defina as opções que aparecem no select de nova consulta da agenda.</p>

                        @if($isAdmin)
                            <form action="{{ route('consulta-tipos.store') }}" method="POST" class="cfg-type-form">
                                @csrf
                                <div class="cfg-field">
                                    <label>Nome</label>
                                    <input type="text" name="nome" placeholder="Ex: Avaliação ortodôntica" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Categoria</label>
                                    <select name="categoria" required>
                                        @foreach($tipoCategorias as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="cfg-field">
                                    <label>Duração padrão</label>
                                    <input type="number" name="duracao_padrao_minutos" value="30" min="15" max="240" required>
                                </div>
                                <input type="hidden" name="ativo" value="1">
                                <button type="submit" class="cfg-logo-btn cfg-type-submit">
                                    <i class="fas fa-plus"></i>
                                    Adicionar
                                </button>
                            </form>
                        @else
                            <div class="cfg-info-box">
                                Apenas administradores podem alterar os tipos disponíveis na agenda.
                            </div>
                        @endif

                        <div class="cfg-type-list">
                            @forelse($consultaTipos as $tipo)
                                <div class="cfg-type-row">
                                    <form action="{{ route('consulta-tipos.update', $tipo) }}" method="POST" class="cfg-type-edit">
                                        @csrf
                                        @method('PUT')
                                        <div class="cfg-field">
                                            <label>Nome</label>
                                            <input type="text" name="nome" value="{{ $tipo->nome }}" required @disabled(!$isAdmin)>
                                        </div>
                                        <div class="cfg-field">
                                            <label>Categoria</label>
                                            <select name="categoria" required @disabled(!$isAdmin)>
                                                @foreach($tipoCategorias as $key => $label)
                                                    <option value="{{ $key }}" @selected($tipo->categoria === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="cfg-field">
                                            <label>Duração</label>
                                            <input type="number" name="duracao_padrao_minutos" value="{{ $tipo->duracao_padrao_minutos }}" min="15" max="240" required @disabled(!$isAdmin)>
                                        </div>
                                        <label class="cfg-type-active">
                                            <input type="hidden" name="ativo" value="0">
                                            <input type="checkbox" name="ativo" value="1" @checked($tipo->ativo) @disabled(!$isAdmin)>
                                            <span>Ativo</span>
                                        </label>
                                        @if($isAdmin)
                                            <button type="submit" class="cfg-icon-btn" title="Salvar">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif
                                    </form>

                                    @if($isAdmin)
                                        <form action="{{ route('consulta-tipos.destroy', $tipo) }}" method="POST" class="cfg-type-delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cfg-icon-btn danger" title="Remover">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="cfg-info-box">
                                    Nenhum tipo cadastrado. Adicione consultas, procedimentos ou exames para liberar o select da agenda.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Planos de pacientes --}}
            <div class="cfg-tab-panel" id="tab-planos">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Planos de pacientes</h3>
                        <p class="cfg-desc">Cadastre as opções de plano e descreva exatamente o que cada uma inclui.</p>

                        @if($isAdmin)
                            <form action="{{ route('planos.store') }}" method="POST" class="cfg-plan-form">
                                @csrf
                                <div class="cfg-field">
                                    <label>Nome do plano</label>
                                    <input type="text" name="nome" placeholder="Ex: Preventivo" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Valor</label>
                                    <input type="number" name="valor" value="0.00" step="0.01" min="0" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Recorrência</label>
                                    <select name="recorrencia" required>
                                        @foreach($planoRecorrencias as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="cfg-field full">
                                    <label>Descrição</label>
                                    <textarea name="descricao" rows="2" placeholder="Resumo comercial ou operacional do plano"></textarea>
                                </div>
                                <div class="cfg-field full">
                                    <label>O que inclui</label>
                                    <textarea name="itens_inclusos" rows="5" placeholder="Digite um item por linha. Ex: 1 limpeza por semestre"></textarea>
                                </div>
                                <input type="hidden" name="ativo" value="1">
                                <button type="submit" class="cfg-logo-btn cfg-plan-submit">
                                    <i class="fas fa-plus"></i>
                                    Adicionar plano
                                </button>
                            </form>
                        @else
                            <div class="cfg-info-box">
                                Apenas administradores podem alterar os planos de pacientes.
                            </div>
                        @endif

                        <div class="cfg-plan-list">
                            @forelse($planos as $plano)
                                <div class="cfg-plan-row">
                                    <form action="{{ route('planos.update', $plano) }}" method="POST" class="cfg-plan-edit">
                                        @csrf
                                        @method('PUT')
                                        <div class="cfg-field">
                                            <label>Nome</label>
                                            <input type="text" name="nome" value="{{ $plano->nome }}" required @disabled(!$isAdmin)>
                                        </div>
                                        <div class="cfg-field">
                                            <label>Valor</label>
                                            <input type="number" name="valor" value="{{ $plano->valor }}" step="0.01" min="0" required @disabled(!$isAdmin)>
                                        </div>
                                        <div class="cfg-field">
                                            <label>Recorrência</label>
                                            <select name="recorrencia" required @disabled(!$isAdmin)>
                                                @foreach($planoRecorrencias as $key => $label)
                                                    <option value="{{ $key }}" @selected($plano->recorrencia === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="cfg-field full">
                                            <label>Descrição</label>
                                            <textarea name="descricao" rows="2" @disabled(!$isAdmin)>{{ $plano->descricao }}</textarea>
                                        </div>
                                        <div class="cfg-field full">
                                            <label>O que inclui</label>
                                            <textarea name="itens_inclusos" rows="5" @disabled(!$isAdmin)>{{ collect($plano->itens_inclusos ?? [])->implode("\n") }}</textarea>
                                        </div>
                                        <label class="cfg-type-active">
                                            <input type="hidden" name="ativo" value="0">
                                            <input type="checkbox" name="ativo" value="1" @checked($plano->ativo) @disabled(!$isAdmin)>
                                            <span>Ativo</span>
                                        </label>
                                        @if($isAdmin)
                                            <button type="submit" class="cfg-icon-btn" title="Salvar">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif
                                    </form>

                                    @if($isAdmin)
                                        <form action="{{ route('planos.destroy', $plano) }}" method="POST" class="cfg-type-delete" onsubmit="return confirm('Remover este plano? Pacientes vinculados deixarão de exibir essa opção se o plano for removido.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cfg-icon-btn danger" title="Remover">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="cfg-info-box">
                                    Nenhum plano cadastrado. Crie opções para vincular pacientes a planos recorrentes.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Integrações (Evolution API) --}}
            <div class="cfg-tab-panel" id="tab-integracoes">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Integrações com WhatsApp</h3>
                        <p class="cfg-desc">Configure a Evolution API para enviar e receber mensagens automaticamente via WhatsApp.</p>
                        
                        <form action="{{ route('evolution-api.update') }}" method="POST" class="cfg-evolution-form">
                            @csrf
                            <div class="cfg-form-grid">
                                <div class="cfg-field full">
                                    <label>URL Base da Evolution API</label>
                                    <input type="url" name="evolution_api_url" id="evolution_api_url" value="{{ $tenant->evolution_api_url ?? '' }}" placeholder="Ex: https://api.sua-clinica.com" required>
                                </div>
                                <div class="cfg-field full">
                                    <label>Global API Key</label>
                                    <input type="password" name="evolution_api_key" id="evolution_api_key" value="{{ $tenant->evolution_api_key ?? '' }}" placeholder="Sua Global API Key da Evolution" required>
                                </div>
                                <div class="cfg-field full">
                                    <label>Nome da Instância</label>
                                    <input type="text" name="evolution_instance" id="evolution_instance" value="{{ $tenant->evolution_instance ?? '' }}" placeholder="Ex: clinica_principal">
                                </div>
                            </div>
                            
                            <div id="test-connection-result" style="margin-top: 15px; padding: 10px; border-radius: 6px; display: none; font-size: 0.9rem;"></div>
                            
                            <div style="margin-top: 20px; display: flex; gap: 10px;">
                                <button type="button" id="btn-test-connection" class="cfg-btn cancel" style="background: var(--muted); color: white;">
                                    <i class="fas fa-plug"></i> Testar Conexão
                                </button>
                                <button type="submit" class="cfg-btn save">
                                    <i class="fas fa-save"></i> Salvar Configurações
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Generic placeholder tabs --}}
            @foreach(['permissoes'=>'Permissões','convenios'=>'Convênios','pagamento'=>'Formas de Pagamento','comunicacao'=>'Comunicação','templates'=>'Templates','seguranca'=>'Segurança','logs'=>'Logs do Sistema','backup'=>'Backup'] as $tabId=>$tabName)
            <div class="cfg-tab-panel" id="tab-{{ $tabId }}">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>{{ $tabName }}</h3>
                        <p class="cfg-desc">Configure as opções de {{ strtolower($tabName) }} do sistema</p>
                        <div style="text-align:center;padding:40px 0;color:var(--muted)">
                            <i class="fas fa-gear" style="font-size:3rem;opacity:.3;margin-bottom:14px;display:block"></i>
                            <p>Conteúdo de {{ $tabName }} em desenvolvimento.</p>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
    const navItems = document.querySelectorAll('.cfg-nav-item');
    const panels = document.querySelectorAll('.cfg-tab-panel');
    const activateTab = (tab) => {
        const targetPanel = document.getElementById('tab-' + tab);
        const targetNav = document.querySelector(`.cfg-nav-item[data-tab="${tab}"]`);
        if (!targetPanel || !targetNav) return;

        navItems.forEach(n => n.classList.remove('active'));
        panels.forEach(p => p.classList.remove('active'));
        targetNav.classList.add('active');
        targetPanel.classList.add('active');
    };

    navItems.forEach(item => {
        item.addEventListener('click', function(){
            activateTab(this.getAttribute('data-tab'));
        });
    });

    const requestedTab = new URLSearchParams(window.location.search).get('tab');
    if (requestedTab) activateTab(requestedTab);
    
    // Evolution API Connection Test
    const btnTest = document.getElementById('btn-test-connection');
    if(btnTest) {
        btnTest.addEventListener('click', async function() {
            const url = document.getElementById('evolution_api_url').value;
            const apiKey = document.getElementById('evolution_api_key').value;
            const resultBox = document.getElementById('test-connection-result');
            
            if (!url || !apiKey) {
                resultBox.style.display = 'block';
                resultBox.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                resultBox.style.color = 'var(--danger)';
                resultBox.innerHTML = '<i class="fas fa-exclamation-circle"></i> Preencha a URL e a API Key antes de testar.';
                return;
            }
            
            const originalText = btnTest.innerHTML;
            btnTest.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testando...';
            btnTest.disabled = true;
            
            try {
                const response = await fetch('{{ route('evolution-api.test') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        evolution_api_url: url,
                        evolution_api_key: apiKey
                    })
                });
                
                const data = await response.json();
                
                resultBox.style.display = 'block';
                if (data.success) {
                    resultBox.style.backgroundColor = 'rgba(16, 185, 129, 0.1)';
                    resultBox.style.color = 'var(--accent)';
                    resultBox.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message + ' (Versão: ' + (data.version || 'N/A') + ')';
                } else {
                    resultBox.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                    resultBox.style.color = 'var(--danger)';
                    resultBox.innerHTML = '<i class="fas fa-times-circle"></i> ' + data.message;
                }
            } catch (error) {
                resultBox.style.display = 'block';
                resultBox.style.backgroundColor = 'rgba(239, 68, 68, 0.1)';
                resultBox.style.color = 'var(--danger)';
                resultBox.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Erro de rede ao testar conexão.';
            } finally {
                btnTest.innerHTML = originalText;
                btnTest.disabled = false;
            }
        });
    }
});
</script>
@endpush
