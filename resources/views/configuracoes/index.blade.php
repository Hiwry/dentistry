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

    $doencas = \App\Models\ConfiguracaoDoenca::where('tenant_id', $tenantId)->orderBy('nome')->get();
    $medicamentos = \App\Models\ConfiguracaoMedicamento::with('doencasRelacionadas')->where('tenant_id', $tenantId)->orderBy('nome')->get();
    $procedimentos = \App\Models\ConfiguracaoProcedimento::where('tenant_id', $tenantId)->orderBy('nome')->get();
    $exames = \App\Models\ConfiguracaoExame::where('tenant_id', $tenantId)->orderBy('nome')->get();
    $templates = \App\Models\TemplateClinico::where('tenant_id', $tenantId)->orderBy('tipo')->orderBy('titulo')->get();
    $tiposDocumento = \App\Models\TemplateClinico::TIPOS;
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/configuracoes.css') }}">
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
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
            <button class="cfg-nav-item" data-tab="procedimentos"><i class="fas fa-calendar-check"></i> Consultas e Procedimentos</button>
            <button class="cfg-nav-item" data-tab="exames"><i class="fas fa-x-ray"></i> Tipos de Exames</button>
            <button class="cfg-nav-item" data-tab="doencas"><i class="fas fa-triangle-exclamation"></i> Doenças e Alertas</button>
            <button class="cfg-nav-item" data-tab="medicamentos"><i class="fas fa-pills"></i> Medicamentos</button>
            <button class="cfg-nav-item" data-tab="planos"><i class="fas fa-id-card"></i> Planos</button>
            <button class="cfg-nav-item" data-tab="pagamento"><i class="fas fa-credit-card"></i> Formas de Pagamento</button>
            <button class="cfg-nav-item" data-tab="comunicacao"><i class="fas fa-comment-dots"></i> Comunicação</button>
            <button class="cfg-nav-item" data-tab="templates"><i class="fas fa-file-lines"></i> Templates Clínicos</button>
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
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
                            <div>
                                <h3>Gerenciar Usuários e Doutores</h3>
                                <p class="cfg-desc" style="margin-bottom:0">Cadastre e gerencie os dentistas, recepcionistas e administradores do sistema</p>
                            </div>
                            @if($isAdmin)
                                <button type="button" class="cfg-logo-btn" onclick="openNewUserModal()"><i class="fas fa-user-plus"></i> Adicionar Usuário</button>
                            @endif
                        </div>

                        {{-- Usuários Table --}}

                        <div class="cfg-table-container">
                            <table class="rel-table" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>E-mail</th>
                                        <th>Função</th>
                                        <th>Status</th>
                                        @if($isAdmin)
                                            <th style="text-align:right">Ações</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(\App\Models\User::where('tenant_id',$user->tenant_id)->get() as $u)
                                    <tr>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:10px;">
                                                <div style="width:34px; height:34px; border-radius:50%; background:linear-gradient(135deg, var(--accent), var(--accent-dark)); color:white; display:grid; place-items:center; font-weight:700; font-size:0.85rem;">
                                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                                </div>
                                                <strong>{{ $u->name }}</strong>
                                            </div>
                                        </td>
                                        <td>{{ $u->email }}</td>
                                        <td>
                                            @if($u->isDentista())
                                                <span style="background:rgba(24,184,190,0.12); color:var(--accent-dark); padding:4px 10px; border-radius:20px; font-weight:600; font-size:0.8rem;">
                                                    <i class="fas fa-user-md"></i> Dentista
                                                </span>
                                            @elseif($u->isAdmin())
                                                <span style="background:rgba(99,102,241,0.12); color:#4f46e5; padding:4px 10px; border-radius:20px; font-weight:600; font-size:0.8rem;">
                                                    <i class="fas fa-shield-alt"></i> Admin
                                                </span>
                                            @else
                                                <span style="background:rgba(107,114,128,0.12); color:#4b5563; padding:4px 10px; border-radius:20px; font-weight:600; font-size:0.8rem;">
                                                    <i class="fas fa-user"></i> Recepcionista
                                                </span>
                                            @endif
                                        </td>
                                        <td><span class="rel-status green">Ativo</span></td>
                                        @if($isAdmin)
                                            <td style="text-align:right">
                                                <div style="display:inline-flex; gap:6px;">
                                                    <button type="button" class="cfg-icon-btn" title="Editar Usuário" onclick="openEditUserModal({{ json_encode(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role]) }})">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    @if($u->id !== $user->id)
                                                        <form action="{{ route('configuracoes.usuarios.destroy', $u) }}" method="POST" style="display:inline;" onsubmit="return confirm('Tem certeza que deseja remover este usuário?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="cfg-icon-btn danger" title="Remover Usuário">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            @if($isAdmin)
                {{-- Container para edição de usuário --}}
                <div id="user-edit-modal" style="display:none; position:fixed; inset:0; width:100vw; height:100vh; background:rgba(15,23,42,0.5); backdrop-filter:blur(4px); z-index:99999; align-items:center; justify-content:center; padding:16px;">
                    <div style="background:white; border-radius:20px; width:100%; max-width:520px; padding:24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto; position:relative; margin:auto;">
                        <h4 style="font-size:1.1rem; font-weight:700; color:var(--ink); margin-bottom:16px; display:flex; align-items:center; justify-content:space-between;">
                            <span><i class="fas fa-user-edit" style="color:var(--accent)"></i> Editar Usuário</span>
                            <button type="button" onclick="closeEditUserModal()" style="background:none; border:none; color:var(--muted); font-size:1.2rem; cursor:pointer;"><i class="fas fa-times"></i></button>
                        </h4>
                        <form id="edit-user-form" action="" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="cfg-form-grid" style="grid-template-columns: 1fr; gap:14px;">
                                <div class="cfg-field">
                                    <label>Nome Completo</label>
                                    <input type="text" id="edit_user_name" name="name" required>
                                </div>
                                <div class="cfg-field">
                                    <label>E-mail (Login)</label>
                                    <input type="email" id="edit_user_email" name="email" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Função / Perfil</label>
                                    <select id="edit_user_role" name="role" required>
                                        <option value="dentista">Dentista / Doutor</option>
                                        <option value="recepcionista">Recepcionista</option>
                                        <option value="admin">Administrador</option>
                                    </select>
                                </div>
                                <div class="cfg-field">
                                    <label>Nova Senha (deixe em branco se não quiser alterar)</label>
                                    <input type="password" name="password" placeholder="Mínimo 6 caracteres">
                                </div>
                            </div>
                            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                                <button type="button" class="cfg-btn cancel" onclick="closeEditUserModal()">Cancelar</button>
                                <button type="submit" class="cfg-btn save"><i class="fas fa-save"></i> Salvar Alterações</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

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

            {{-- TAB: Consultas e Procedimentos --}}
            <div class="cfg-tab-panel" id="tab-procedimentos">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Tipos de Consultas e Procedimentos</h3>
                        <p class="cfg-desc">Defina as opções, tempos e valores das consultas e procedimentos que aparecem na agenda e nos orçamentos.</p>

                        @if($isAdmin)
                            <form action="{{ route('consulta-tipos.store') }}" method="POST" class="cfg-type-form" style="grid-template-columns: 1.2fr 1fr 110px 130px auto;">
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
                                    <label>Duração (min)</label>
                                    <input type="number" name="duracao_padrao_minutos" value="30" min="15" max="240" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Valor (R$)</label>
                                    <input type="number" name="valor" value="0.00" step="0.01" min="0" required style="font-weight:700; color:#059669;">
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
                                    <form action="{{ route('consulta-tipos.update', $tipo) }}" method="POST" class="cfg-type-edit" style="grid-template-columns: 1.2fr 1fr 100px 120px auto auto;">
                                        @csrf
                                        @method('PUT')
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Nome</label>
                                            <input type="text" name="nome" value="{{ $tipo->nome }}" required @disabled(!$isAdmin) style="font-weight:600;">
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Categoria</label>
                                            <select name="categoria" required @disabled(!$isAdmin)>
                                                @foreach($tipoCategorias as $key => $label)
                                                    <option value="{{ $key }}" @selected($tipo->categoria === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Duração</label>
                                            <input type="number" name="duracao_padrao_minutos" value="{{ $tipo->duracao_padrao_minutos }}" min="15" max="240" required @disabled(!$isAdmin)>
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Valor (R$)</label>
                                            <input type="number" name="valor" value="{{ number_format($tipo->valor, 2, '.', '') }}" step="0.01" min="0" required @disabled(!$isAdmin) style="font-weight:700; color:#059669;">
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
                                    Nenhum tipo cadastrado. Adicione consultas ou procedimentos para liberar o select da agenda.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Tabela de Precificação de Procedimentos Clínicos (TUSS) --}}
                    <div class="cfg-section" style="margin-top: 40px; border-top: 1px solid rgba(221,231,242,.7); padding-top: 30px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px; margin-bottom:20px;">
                            <div>
                                <h3 style="display:flex; align-items:center; gap:10px; font-size:1.25rem;">
                                    <span style="width:36px; height:36px; border-radius:10px; background:linear-gradient(135deg, rgba(24,184,190,0.15), rgba(99,102,241,0.15)); display:inline-grid; place-items:center; color:var(--accent-dark);">
                                        <i class="fas fa-tag"></i>
                                    </span>
                                    Precificação de Procedimentos (TUSS)
                                </h3>
                                <p class="cfg-desc" style="margin-bottom:0; margin-top:4px;">
                                    Gerencie a tabela de preços padrão e os códigos TUSS dos procedimentos realizados na clínica.
                                </p>
                            </div>
                            <div style="display:flex; gap:12px; align-items:center;">
                                <div class="cfg-proc-stats" style="display:flex; gap:12px;">
                                    <div style="background:rgba(248,251,255,.9); border:1px solid rgba(210,223,240,.8); padding:8px 14px; border-radius:12px; font-size:0.82rem;">
                                        <span style="color:var(--muted); font-weight:600;">Total de itens:</span>
                                        <strong style="color:var(--ink); font-size:0.95rem; margin-left:4px;">{{ $procedimentos->count() }}</strong>
                                    </div>
                                    @if($procedimentos->count() > 0)
                                    <div style="background:rgba(248,251,255,.9); border:1px solid rgba(210,223,240,.8); padding:8px 14px; border-radius:12px; font-size:0.82rem;">
                                        <span style="color:var(--muted); font-weight:600;">Preço médio:</span>
                                        <strong style="color:#059669; font-size:0.95rem; margin-left:4px;">R$ {{ number_format($procedimentos->avg('valor_sugerido'), 2, ',', '.') }}</strong>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Form de novo procedimento --}}
                        @if($isAdmin)
                            <div style="background:linear-gradient(135deg, rgba(248,251,255,.95), rgba(240,246,255,.8)); border:1px solid rgba(210,223,240,.9); border-radius:20px; padding:20px; margin-bottom:24px; box-shadow:0 4px 14px rgba(0,0,0,0.02);">
                                <h4 style="font-size:0.92rem; font-weight:700; color:var(--ink); margin-bottom:14px; display:flex; align-items:center; gap:8px;">
                                    <i class="fas fa-plus-circle" style="color:var(--accent);"></i> Cadastrar Novo Procedimento Tabela
                                </h4>
                                <form action="{{ route('configuracoes.procedimentos.store') }}" method="POST" class="cfg-type-form" style="margin-bottom:0; background:transparent; border:none; padding:0;">
                                    @csrf
                                    <div class="cfg-field">
                                        <label>Nome do Procedimento</label>
                                        <input type="text" name="nome" placeholder="Ex: Restauração Resina Fotopolimerizável" required style="box-shadow:0 2px 6px rgba(0,0,0,0.02);">
                                    </div>
                                    <div class="cfg-field">
                                        <label>Código TUSS</label>
                                        <input type="text" name="codigo_tuss" placeholder="Ex: 81000052" style="box-shadow:0 2px 6px rgba(0,0,0,0.02);">
                                    </div>
                                    <div class="cfg-field">
                                        <label>Valor Sugerido (R$)</label>
                                        <input type="number" name="valor_sugerido" value="0.00" step="0.01" min="0" required style="box-shadow:0 2px 6px rgba(0,0,0,0.02); font-weight:600;">
                                    </div>
                                    <button type="submit" class="cfg-logo-btn cfg-type-submit" style="background:var(--accent); color:#fff; border:none; font-weight:700; box-shadow:0 4px 12px rgba(24,184,190,0.25);">
                                        <i class="fas fa-plus"></i> Adicionar
                                    </button>
                                </form>
                            </div>
                        @endif

                        {{-- Barra de filtro/busca local rápida --}}
                        <div style="margin-bottom:16px; display:flex; gap:12px; align-items:center;">
                            <div style="position:relative; flex:1;">
                                <i class="fas fa-search" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:0.88rem;"></i>
                                <input type="text" id="cfg-proc-search" placeholder="Buscar por nome do procedimento ou código TUSS..." style="width:100%; height:42px; padding-left:38px; padding-right:16px; border-radius:12px; border:1px solid rgba(210,223,240,.9); font-size:0.88rem; outline:none; transition:all 0.2s;" onkeyup="filterProcedimentosTuss(this.value)">
                            </div>
                        </div>

                        <div class="cfg-type-list" id="cfg-proc-list">
                            @forelse($procedimentos as $proc)
                                <div class="cfg-type-row cfg-proc-item" data-search="{{ strtolower($proc->nome . ' ' . $proc->codigo_tuss) }}">
                                    <form action="{{ route('configuracoes.procedimentos.update', $proc) }}" method="POST" class="cfg-type-edit" style="grid-template-columns: 1.4fr 1fr 130px auto;">
                                        @csrf
                                        @method('PUT')
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Nome do Procedimento</label>
                                            <input type="text" name="nome" value="{{ $proc->nome }}" required @disabled(!$isAdmin) style="font-weight:600;">
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Código TUSS</label>
                                            <div style="position:relative;">
                                                <input type="text" name="codigo_tuss" value="{{ $proc->codigo_tuss }}" placeholder="N/A" @disabled(!$isAdmin) style="font-family:monospace; letter-spacing:0.05em;">
                                            </div>
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Valor Tabela (R$)</label>
                                            <input type="number" name="valor_sugerido" value="{{ number_format($proc->valor_sugerido, 2, '.', '') }}" step="0.01" min="0" required @disabled(!$isAdmin) style="font-weight:700; color:#059669;">
                                        </div>
                                        @if($isAdmin)
                                            <button type="submit" class="cfg-icon-btn" title="Salvar Alteração" style="background:rgba(24,184,190,0.08); color:var(--accent-dark); border-color:rgba(24,184,190,0.3);">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        @endif
                                    </form>
                                    @if($isAdmin)
                                        <form action="{{ route('configuracoes.procedimentos.destroy', $proc) }}" method="POST" class="cfg-type-delete" onsubmit="return confirm('Remover este procedimento da precificação?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cfg-icon-btn danger" title="Remover">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="cfg-info-box" style="text-align:center; padding:32px 18px;">
                                    <i class="fas fa-coins" style="font-size:2.2rem; opacity:0.3; margin-bottom:10px; display:block;"></i>
                                    <strong>Nenhum procedimento cadastrado na tabela de preços.</strong>
                                    <p style="font-size:0.84rem; margin-top:4px; color:var(--muted);">Adicione procedimentos para agilizar a criação de orçamentos e planos de tratamento.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Tipos de Exames --}}
            <div class="cfg-tab-panel" id="tab-exames">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Tipos e Valores de Exames</h3>
                        <p class="cfg-desc">Configure os tipos de exames disponíveis para solicitação (Radiografias, Tomografia, etc.) e seus respectivos valores.</p>

                        @if($isAdmin)
                            <form action="{{ route('configuracoes.exames.store') }}" method="POST" class="cfg-type-form" style="grid-template-columns: 1.4fr 1.4fr 130px auto;">
                                @csrf
                                <div class="cfg-field">
                                    <label>Nome do Exame</label>
                                    <input type="text" name="nome" placeholder="Ex: Radiografia Panorâmica" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Descrição / Instruções</label>
                                    <input type="text" name="descricao" placeholder="Ex: Exame de imagem da arcada dentária completa">
                                </div>
                                <div class="cfg-field">
                                    <label>Valor (R$)</label>
                                    <input type="number" name="valor" value="0.00" step="0.01" min="0" required style="font-weight:700; color:#059669;">
                                </div>
                                <button type="submit" class="cfg-logo-btn cfg-type-submit">
                                    <i class="fas fa-plus"></i> Adicionar
                                </button>
                            </form>
                        @endif

                        <div class="cfg-type-list">
                            @forelse($exames as $ex)
                                <div class="cfg-type-row">
                                    <form action="{{ route('configuracoes.exames.update', $ex) }}" method="POST" class="cfg-type-edit" style="grid-template-columns: 1.4fr 1.4fr 130px auto;">
                                        @csrf
                                        @method('PUT')
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Nome do Exame</label>
                                            <input type="text" name="nome" value="{{ $ex->nome }}" required @disabled(!$isAdmin) style="font-weight:600;">
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Descrição</label>
                                            <input type="text" name="descricao" value="{{ $ex->descricao }}" @disabled(!$isAdmin)>
                                        </div>
                                        <div class="cfg-field">
                                            <label style="font-size:0.78rem; color:var(--muted);">Valor (R$)</label>
                                            <input type="number" name="valor" value="{{ number_format($ex->valor, 2, '.', '') }}" step="0.01" min="0" required @disabled(!$isAdmin) style="font-weight:700; color:#059669;">
                                        </div>
                                        @if($isAdmin)
                                            <button type="submit" class="cfg-icon-btn" title="Salvar">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        @endif
                                    </form>
                                    @if($isAdmin)
                                        <form action="{{ route('configuracoes.exames.destroy', $ex) }}" method="POST" class="cfg-type-delete" onsubmit="return confirm('Remover este tipo de exame?')">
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
                                    Nenhum tipo de exame cadastrado.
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

            {{-- TAB: Doenças e Alertas --}}
            <div class="cfg-tab-panel" id="tab-doencas">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Doenças e Alertas Clínicos</h3>
                        <p class="cfg-desc">Mapeamento de doenças, cuidados odontológicos específicos, contraindicações e definição de alertas visuais para o prontuário.</p>

                        @if($isAdmin)
                            <form action="{{ route('configuracoes.doencas.store') }}" method="POST" class="cfg-type-form" style="display: flex; flex-direction: column; gap: 16px; align-items: stretch; border: 1px solid rgba(210,223,240,.86); border-radius: 18px; padding: 20px; background: rgba(248,251,255,.84); margin-bottom: 24px;">
                                @csrf
                                <div class="cfg-form-grid" style="grid-template-columns: 1.5fr 1fr; gap: 14px;">
                                    <div class="cfg-field">
                                        <label>Nome da Doença</label>
                                        <input type="text" name="nome" placeholder="Ex: Hipertensão Arterial" required>
                                    </div>
                                    <div class="cfg-field">
                                        <label>Grau do Alerta Clínico</label>
                                        <select name="alerta_clinico_grau" required>
                                            <option value="baixo">Baixo (Informativo)</option>
                                            <option value="medio">Médio (Atenção)</option>
                                            <option value="alto">Alto (Alerta)</option>
                                            <option value="critico">Crítico (Risco de Óbito)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="cfg-field">
                                    <label>Descrição</label>
                                    <textarea name="descricao" rows="2" placeholder="Breve descrição da patologia..."></textarea>
                                </div>
                                <div class="cfg-field">
                                    <label>Cuidados Odontológicos Recomendados</label>
                                    <textarea name="cuidados_odontologicos" rows="3" placeholder="Ex: Aferir pressão antes do procedimento. Evitar vasoconstritores."></textarea>
                                </div>
                                <div class="cfg-field">
                                    <label>Contraindicações Clínicas</label>
                                    <textarea name="contraindicacoes" rows="2" placeholder="Procedimentos ou substâncias contraindicadas..."></textarea>
                                </div>
                                <button type="submit" class="cfg-logo-btn" style="height: 46px; justify-content: center; align-self: flex-end; margin-top: 10px;">
                                    <i class="fas fa-plus"></i> Cadastrar Doença
                                </button>
                            </form>
                        @endif

                        <div class="disease-list" style="display: grid; gap: 20px;">
                            @forelse($doencas as $doenca)
                                @php
                                    $alertaColor = match($doenca->alerta_clinico_grau) {
                                        'critico' => '#ef4444',
                                        'alto' => '#f97316',
                                        'medio' => '#eab308',
                                        default => '#10b981',
                                    };
                                @endphp
                                <div class="disease-card" id="disease-card-{{ $doenca->id }}" style="border: 1px solid rgba(221,231,242,.8); border-radius: 18px; padding: 20px; background: #fff; box-shadow: 0 4px 12px rgba(87,120,162,0.03);">
                                    {{-- Modo Visualização --}}
                                    <div class="disease-view-mode" id="disease-view-{{ $doenca->id }}">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                            <div>
                                                <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--ink); margin: 0; display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                                    {{ $doenca->nome }}
                                                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; padding: 3px 10px; border-radius: 99px; background: {{ $alertaColor }}20; color: {{ $alertaColor }}; border: 1px solid {{ $alertaColor }}30;">
                                                        Alerta {{ ucfirst($doenca->alerta_clinico_grau) }}
                                                    </span>
                                                </h4>
                                            </div>
                                            @if($isAdmin)
                                                <div style="display: flex; gap: 8px;">
                                                    <button type="button" class="cfg-logo-btn" onclick="toggleDiseaseEdit('{{ $doenca->id }}')" style="padding: 6px 12px; font-size: 0.8rem;" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form action="{{ route('configuracoes.doencas.destroy', $doenca) }}" method="POST" onsubmit="return confirm('Tem certeza que deseja remover esta doença?')" style="display:inline;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="cfg-logo-btn" style="padding: 6px 12px; font-size: 0.8rem; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);" title="Excluir">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                        <div style="font-size: 0.88rem; color: var(--ink); display: grid; gap: 8px;">
                                            @if($doenca->descricao)
                                                <p><strong>Descrição:</strong> {{ $doenca->descricao }}</p>
                                            @endif
                                            @if($doenca->cuidados_odontologicos)
                                                <p style="background: rgba(24, 184, 190, 0.04); padding: 10px; border-left: 3px solid var(--accent); border-radius: 4px; margin: 0;">
                                                    <strong>Cuidados Recomendados:</strong> {{ $doenca->cuidados_odontologicos }}
                                                </p>
                                            @endif
                                            @if($doenca->contraindicacoes)
                                                <p style="background: rgba(239, 68, 68, 0.04); padding: 10px; border-left: 3px solid var(--danger); border-radius: 4px; margin: 0;">
                                                    <strong>Contraindicações:</strong> {{ $doenca->contraindicacoes }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Modo Edição --}}
                                    @if($isAdmin)
                                        <div class="disease-edit-mode" id="disease-edit-{{ $doenca->id }}" style="display: none;">
                                            <form action="{{ route('configuracoes.doencas.update', $doenca) }}" method="POST" style="display: grid; gap: 14px;">
                                                @csrf
                                                @method('PUT')
                                                <div class="cfg-form-grid" style="grid-template-columns: 1.5fr 1fr; gap: 14px;">
                                                    <div class="cfg-field">
                                                        <label>Nome da Doença</label>
                                                        <input type="text" name="nome" value="{{ $doenca->nome }}" required>
                                                    </div>
                                                    <div class="cfg-field">
                                                        <label>Grau do Alerta</label>
                                                        <select name="alerta_clinico_grau" required>
                                                            <option value="baixo" @selected($doenca->alerta_clinico_grau === 'baixo')>Baixo (Informativo)</option>
                                                            <option value="medio" @selected($doenca->alerta_clinico_grau === 'medio')>Médio (Atenção)</option>
                                                            <option value="alto" @selected($doenca->alerta_clinico_grau === 'alto')>Alto (Alerta)</option>
                                                            <option value="critico" @selected($doenca->alerta_clinico_grau === 'critico')>Crítico (Risco de Óbito)</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="cfg-field">
                                                    <label>Descrição</label>
                                                    <textarea name="descricao" rows="2">{{ $doenca->descricao }}</textarea>
                                                </div>
                                                <div class="cfg-field">
                                                    <label>Cuidados Odontológicos Recomendados</label>
                                                    <textarea name="cuidados_odontologicos" rows="3">{{ $doenca->cuidados_odontologicos }}</textarea>
                                                </div>
                                                <div class="cfg-field">
                                                    <label>Contraindicações Clínicas</label>
                                                    <textarea name="contraindicacoes" rows="2">{{ $doenca->contraindicacoes }}</textarea>
                                                </div>
                                                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px;">
                                                    <button type="button" class="cfg-btn cancel" onclick="toggleDiseaseEdit('{{ $doenca->id }}')" style="padding: 8px 18px;">Cancelar</button>
                                                    <button type="submit" class="cfg-btn save" style="padding: 8px 18px;">Salvar Alterações</button>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="cfg-info-box">
                                    Nenhuma doença cadastrada.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Medicamentos --}}
            <div class="cfg-tab-panel" id="tab-medicamentos">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Cadastro de Medicamentos</h3>
                        <p class="cfg-desc">Cadastre medicamentos no sistema e faça o mapeamento e relacionamento de doença x medicamento para alertas em receitas.</p>

                        @if($isAdmin)
                            <form action="{{ route('configuracoes.medicamentos.store') }}" method="POST" class="cfg-type-form" style="display: flex; flex-direction: column; gap: 16px; border: 1px solid rgba(210,223,240,.86); border-radius: 18px; padding: 20px; background: rgba(248,251,255,.84); margin-bottom: 24px;">
                                @csrf
                                <div class="cfg-form-grid" style="grid-template-columns: 1fr 1fr; gap: 14px;">
                                    <div class="cfg-field">
                                        <label>Nome do Medicamento</label>
                                        <input type="text" name="nome" placeholder="Ex: Losartana Potássica" required>
                                    </div>
                                    <div class="cfg-field">
                                        <label>Princípio Ativo</label>
                                        <input type="text" name="principio_ativo" placeholder="Ex: Losartana">
                                    </div>
                                </div>

                                <div class="cfg-field">
                                    <label style="font-weight: 700; margin-bottom: 6px;">Associar a Doenças / Condições Relacionadas</label>
                                    <p class="cfg-desc" style="margin-bottom: 10px; font-size: 0.8rem;">Ao prescrever este medicamento, o sistema emitirá alertas relacionados a essas patologias.</p>
                                    <div style="max-height: 180px; overflow-y: auto; border: 1px solid rgba(210,223,240,.96); padding: 12px; border-radius: 12px; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; background: #fff;">
                                        @forelse($doencas as $doenca)
                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.88rem; cursor: pointer; color: var(--ink);">
                                                <input type="checkbox" name="doencas[]" value="{{ $doenca->id }}" style="accent-color: var(--accent);">
                                                <span>{{ $doenca->nome }}</span>
                                            </label>
                                        @empty
                                            <div style="color: var(--muted); font-size: 0.84rem; grid-column: 1/-1; text-align: center; padding: 10px 0;">
                                                Nenhuma doença disponível. Cadastre doenças na aba "Doenças e Alertas" primeiro.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                <button type="submit" class="cfg-logo-btn" style="height: 46px; justify-content: center; align-self: flex-end; margin-top: 10px;">
                                    <i class="fas fa-plus"></i> Cadastrar Medicamento
                                </button>
                            </form>
                        @endif

                        <div class="medicamento-list" style="display: grid; gap: 16px;">
                            @forelse($medicamentos as $med)
                                <div class="medicamento-card" id="medicamento-card-{{ $med->id }}" style="border: 1px solid rgba(221,231,242,.8); border-radius: 18px; padding: 18px; background: #fff; box-shadow: 0 4px 12px rgba(87,120,162,0.02);">
                                    {{-- Modo Visualização --}}
                                    <div class="medicamento-view-mode" id="medicamento-view-{{ $med->id }}">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                            <div>
                                                <h4 style="font-size: 1rem; font-weight: 700; color: var(--ink); margin: 0;">
                                                    {{ $med->nome }}
                                                    @if($med->principio_ativo)
                                                        <small style="font-weight: 500; color: var(--muted); margin-left: 6px;">({{ $med->principio_ativo }})</small>
                                                    @endif
                                                </h4>
                                                @if($med->doencasRelacionadas->isNotEmpty())
                                                    <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px;">
                                                        @foreach($med->doencasRelacionadas as $doencaRel)
                                                            <span style="font-size: 0.76rem; font-weight: 600; padding: 2px 8px; border-radius: 99px; background: rgba(24, 184, 190, 0.08); color: var(--accent-dark); border: 1px solid rgba(24, 184, 190, 0.15); display: inline-flex; align-items: center; gap: 4px;">
                                                                <i class="fas fa-disease" style="font-size:0.7rem;"></i>{{ $doencaRel->nome }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <small style="display:block; margin-top:8px; color: var(--muted); font-style: italic;">Nenhuma doença relacionada.</small>
                                                @endif
                                            </div>
                                            @if($isAdmin)
                                                <div style="display: flex; gap: 6px;">
                                                    <button type="button" class="cfg-logo-btn" onclick="toggleMedicamentoEdit('{{ $med->id }}')" style="padding: 6px 12px; font-size: 0.8rem;">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form action="{{ route('configuracoes.medicamentos.destroy', $med) }}" method="POST" onsubmit="return confirm('Deseja excluir este medicamento?')" style="display:inline;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="cfg-logo-btn" style="padding: 6px 12px; font-size: 0.8rem; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Modo Edição --}}
                                    @if($isAdmin)
                                        <div class="medicamento-edit-mode" id="medicamento-edit-{{ $med->id }}" style="display: none;">
                                            <form action="{{ route('configuracoes.medicamentos.update', $med) }}" method="POST" style="display: grid; gap: 14px;">
                                                @csrf
                                                @method('PUT')
                                                <div class="cfg-form-grid" style="grid-template-columns: 1fr 1fr; gap: 14px;">
                                                    <div class="cfg-field">
                                                        <label>Nome do Medicamento</label>
                                                        <input type="text" name="nome" value="{{ $med->nome }}" required>
                                                    </div>
                                                    <div class="cfg-field">
                                                        <label>Princípio Ativo</label>
                                                        <input type="text" name="principio_ativo" value="{{ $med->principio_ativo }}">
                                                    </div>
                                                </div>

                                                <div class="cfg-field">
                                                    <label style="font-weight: 700;">Associar a Doenças / Condições Relacionadas</label>
                                                    <div style="max-height: 150px; overflow-y: auto; border: 1px solid rgba(210,223,240,.96); padding: 12px; border-radius: 12px; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; background: #fff;">
                                                        @php
                                                            $linkedIds = $med->doencasRelacionadas->pluck('id')->all();
                                                        @endphp
                                                        @foreach($doencas as $doenca)
                                                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.88rem; cursor: pointer; color: var(--ink);">
                                                                <input type="checkbox" name="doencas[]" value="{{ $doenca->id }}" @checked(in_array($doenca->id, $linkedIds)) style="accent-color: var(--accent);">
                                                                <span>{{ $doenca->nome }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px;">
                                                    <button type="button" class="cfg-btn cancel" onclick="toggleMedicamentoEdit('{{ $med->id }}')" style="padding: 8px 18px;">Cancelar</button>
                                                    <button type="submit" class="cfg-btn save" style="padding: 8px 18px;">Salvar Alterações</button>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="cfg-info-box">
                                    Nenhum medicamento cadastrado.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB: Templates Clínicos --}}
            <div class="cfg-tab-panel" id="tab-templates">
                <div class="cfg-content">
                    <div class="cfg-section">
                        <h3>Modelos de Documentos Clínicos</h3>
                        <p class="cfg-desc">Crie e edite templates estruturados para receitas, evoluções clínicas, anamneses, atestados ou orientações pós-procedimento.</p>

                        <form action="{{ route('configuracoes.templates.store') }}" method="POST" id="newTemplateForm" style="display: flex; flex-direction: column; gap: 16px; border: 1px solid rgba(210,223,240,.86); border-radius: 18px; padding: 20px; background: rgba(248,251,255,.84); margin-bottom: 24px;">
                            @csrf
                            <div class="cfg-form-grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 14px;">
                                <div class="cfg-field">
                                    <label>Título do Modelo</label>
                                    <input type="text" name="titulo" placeholder="Ex: Receita Simples Amoxicilina" required>
                                </div>
                                <div class="cfg-field">
                                    <label>Tipo de Documento</label>
                                    <select name="tipo" required>
                                        <option value="">Selecione...</option>
                                        @foreach($tiposDocumento as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="cfg-field">
                                    <label>Especialidade Relacionada (Opcional)</label>
                                    <input type="text" name="especialidade" placeholder="Ex: Cirurgia, Odontopediatria">
                                </div>
                            </div>

                            <div class="cfg-field">
                                <label style="font-weight: 700; margin-bottom: 6px;">Conteúdo do Modelo</label>
                                <div id="quill-editor-new" style="height: 250px; background: #fff; border-radius: 12px; border: 1px solid rgba(210,223,240,.96); overflow-y: auto;"></div>
                                <input type="hidden" name="conteudo" id="quill-content-new">
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                                <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 0.88rem; cursor: pointer; color: var(--ink);">
                                    <input type="checkbox" name="ativo" value="1" checked style="accent-color: var(--accent);">
                                    <span>Modelo Ativo para Uso Clínico</span>
                                </label>
                                <button type="submit" class="cfg-logo-btn" style="height: 46px; padding: 0 24px; background: var(--accent); color: white; border-color: var(--accent-dark);">
                                    <i class="fas fa-plus"></i> Salvar Modelo
                                </button>
                            </div>
                        </form>

                        <div class="template-list" style="display: grid; gap: 20px;">
                            @forelse($templates as $tmpl)
                                <div class="template-card" id="template-card-{{ $tmpl->id }}" style="border: 1px solid rgba(221,231,242,.8); border-radius: 18px; padding: 20px; background: #fff; box-shadow: 0 4px 12px rgba(87,120,162,0.02);">
                                    {{-- Modo Visualização --}}
                                    <div class="template-view-mode" id="template-view-{{ $tmpl->id }}">
                                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                            <div>
                                                <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--ink); margin: 0; display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                                    {{ $tmpl->titulo }}
                                                    <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; padding: 3px 10px; border-radius: 99px; background: rgba(24,184,190,0.1); color: var(--accent-dark); border: 1px solid rgba(24,184,190,0.15);">
                                                        {{ $tiposDocumento[$tmpl->tipo] ?? $tmpl->tipo }}
                                                    </span>
                                                    @if($tmpl->especialidade)
                                                        <span style="font-size: 0.72rem; font-weight: 600; padding: 3px 10px; border-radius: 99px; background: rgba(87,120,162,0.06); color: var(--muted); border: 1px solid rgba(87,120,162,0.12)">
                                                            {{ $tmpl->especialidade }}
                                                        </span>
                                                    @endif
                                                </h4>
                                                <small style="color: var(--muted); display: block; margin-top: 4px;">Usado {{ $tmpl->uso_count }} vezes • Criado por: {{ $tmpl->profissional?->name ?? 'Sistema' }}</small>
                                            </div>
                                            <div style="display: flex; gap: 8px;">
                                                <button type="button" class="cfg-logo-btn" onclick="toggleTemplateEdit('{{ $tmpl->id }}')" style="padding: 6px 12px; font-size: 0.8rem;" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form action="{{ route('configuracoes.templates.destroy', $tmpl) }}" method="POST" onsubmit="return confirm('Deseja remover este modelo?')" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="cfg-logo-btn" style="padding: 6px 12px; font-size: 0.8rem; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);" title="Excluir">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <div style="font-size: 0.88rem; color: var(--ink); border: 1px solid rgba(186,204,228,0.3); border-radius: 12px; padding: 14px; background: rgba(245,249,255,0.4); max-height: 150px; overflow-y: auto;">
                                            {!! $tmpl->conteudo !!}
                                        </div>
                                    </div>

                                    {{-- Modo Edição --}}
                                    <div class="template-edit-mode" id="template-edit-{{ $tmpl->id }}" style="display: none;">
                                        <form action="{{ route('configuracoes.templates.update', $tmpl) }}" method="POST" id="editTemplateForm-{{ $tmpl->id }}" style="display: grid; gap: 14px;">
                                            @csrf
                                            @method('PUT')
                                            <div class="cfg-form-grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 14px;">
                                                <div class="cfg-field">
                                                    <label>Título do Modelo</label>
                                                    <input type="text" name="titulo" value="{{ $tmpl->titulo }}" required>
                                                </div>
                                                <div class="cfg-field">
                                                    <label>Tipo de Documento</label>
                                                    <select name="tipo" required>
                                                        @foreach($tiposDocumento as $key => $label)
                                                            <option value="{{ $key }}" @selected($tmpl->tipo === $key)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="cfg-field">
                                                    <label>Especialidade</label>
                                                    <input type="text" name="especialidade" value="{{ $tmpl->especialidade }}">
                                                </div>
                                            </div>

                                            <div class="cfg-field">
                                                <label style="font-weight: 700; margin-bottom: 6px;">Conteúdo do Modelo</label>
                                                <div id="quill-editor-edit-{{ $tmpl->id }}" style="height: 250px; background: #fff; border-radius: 12px; border: 1px solid rgba(210,223,240,.96); overflow-y: auto;">
                                                    {!! $tmpl->conteudo !!}
                                                </div>
                                                <input type="hidden" name="conteudo" id="quill-content-edit-{{ $tmpl->id }}" value="{{ $tmpl->conteudo }}">
                                            </div>

                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                                                <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 0.88rem; cursor: pointer; color: var(--ink);">
                                                    <input type="checkbox" name="ativo" value="1" @checked($tmpl->ativo) style="accent-color: var(--accent);">
                                                    <span>Modelo Ativo para Uso Clínico</span>
                                                </label>
                                                <div style="display: flex; gap: 10px;">
                                                    <button type="button" class="cfg-btn cancel" onclick="toggleTemplateEdit('{{ $tmpl->id }}')">Cancelar</button>
                                                    <button type="submit" class="cfg-btn save">Salvar Alterações</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="cfg-info-box">
                                    Nenhum modelo cadastrado.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Generic placeholder tabs --}}
            @foreach(['permissoes'=>'Permissões','pagamento'=>'Formas de Pagamento','comunicacao'=>'Comunicação','seguranca'=>'Segurança','logs'=>'Logs do Sistema','backup'=>'Backup'] as $tabId=>$tabName)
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

@if($isAdmin)
    {{-- Modal para criar novo usuário --}}
    <div id="user-create-form-container" style="display:none; position:fixed; inset:0; width:100vw; height:100vh; background:rgba(15,23,42,0.5); backdrop-filter:blur(4px); z-index:99999; align-items:center; justify-content:center; padding:16px;">
        <div style="background:white; border-radius:20px; width:100%; max-width:520px; padding:24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.25); max-height:90vh; overflow-y:auto; position:relative; margin:auto;">
            <h4 style="font-size:1.1rem; font-weight:700; color:var(--ink); margin-bottom:16px; display:flex; align-items:center; justify-content:space-between;">
                <span><i class="fas fa-user-plus" style="color:var(--accent)"></i> Novo Usuário / Doutor</span>
                <button type="button" onclick="closeNewUserModal()" style="background:none; border:none; color:var(--muted); font-size:1.2rem; cursor:pointer; padding:4px;"><i class="fas fa-times"></i></button>
            </h4>
            <form action="{{ route('configuracoes.usuarios.store') }}" method="POST">
                @csrf
                <div class="cfg-form-grid" style="grid-template-columns: 1fr; gap:14px;">
                    <div class="cfg-field">
                        <label>Nome Completo</label>
                        <input type="text" name="name" placeholder="Ex: Dr. Roberto Alves" required>
                    </div>
                    <div class="cfg-field">
                        <label>E-mail (Login)</label>
                        <input type="email" name="email" placeholder="doutor@clinica.com" required>
                    </div>
                    <div class="cfg-field">
                        <label>Função / Perfil</label>
                        <select name="role" required>
                            <option value="dentista">Dentista / Doutor</option>
                            <option value="recepcionista">Recepcionista</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                    <div class="cfg-field">
                        <label>Senha Inicial</label>
                        <input type="password" name="password" placeholder="Mínimo 6 caracteres" required>
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="cfg-btn cancel" onclick="closeNewUserModal()">Cancelar</button>
                    <button type="submit" class="cfg-btn save"><i class="fas fa-check"></i> Cadastrar Usuário</button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script>
function toggleDiseaseEdit(id) {
    const view = document.getElementById('disease-view-' + id);
    const edit = document.getElementById('disease-edit-' + id);
    if (view && edit) {
        if (view.style.display === 'none') {
            view.style.display = 'block';
            edit.style.display = 'none';
        } else {
            view.style.display = 'none';
            edit.style.display = 'block';
        }
    }
}

function toggleMedicamentoEdit(id) {
    const view = document.getElementById('medicamento-view-' + id);
    const edit = document.getElementById('medicamento-edit-' + id);
    if (view && edit) {
        if (view.style.display === 'none') {
            view.style.display = 'block';
            edit.style.display = 'none';
        } else {
            view.style.display = 'none';
            edit.style.display = 'block';
        }
    }
}

const quillInstances = {};

function toggleTemplateEdit(id) {
    const view = document.getElementById('template-view-' + id);
    const edit = document.getElementById('template-edit-' + id);
    if (view && edit) {
        if (view.style.display === 'none') {
            view.style.display = 'block';
            edit.style.display = 'none';
        } else {
            view.style.display = 'none';
            edit.style.display = 'block';
            
            const editorId = 'quill-editor-edit-' + id;
            const inputId = 'quill-content-edit-' + id;
            const formId = 'editTemplateForm-' + id;
            if (!quillInstances[editorId]) {
                const qEdit = new Quill('#' + editorId, {
                    theme: 'snow',
                    modules: {
                        toolbar: [
                            ['bold', 'italic', 'underline'],
                            [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                            ['clean']
                        ]
                    }
                });
                quillInstances[editorId] = qEdit;
                
                const form = document.getElementById(formId);
                if (form) {
                    form.addEventListener('submit', function() {
                        document.getElementById(inputId).value = qEdit.root.innerHTML;
                    });
                }
            }
        }
    }
}
function filterProcedimentosTuss(query) {
    const term = (query || '').toLowerCase().trim();
    const items = document.querySelectorAll('.cfg-proc-item');
    items.forEach(item => {
        const searchText = item.getAttribute('data-search') || '';
        if (!term || searchText.includes(term)) {
            item.style.display = 'grid';
        } else {
            item.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', function(){
    // Inicialização do Quill do Novo Template
    const newEditorEl = document.getElementById('quill-editor-new');
    if (newEditorEl) {
        const quillNew = new Quill('#quill-editor-new', {
            theme: 'snow',
            placeholder: 'Escreva o modelo do documento aqui...',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['clean']
                ]
            }
        });
        
        const newForm = document.getElementById('newTemplateForm');
        if (newForm) {
            newForm.addEventListener('submit', function() {
                document.getElementById('quill-content-new').value = quillNew.root.innerHTML;
            });
        }
    }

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

function openNewUserModal() {
    const modal = document.getElementById('user-create-form-container');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeNewUserModal() {
    const modal = document.getElementById('user-create-form-container');
    if (modal) {
        modal.style.display = 'none';
    }
}

function openEditUserModal(user) {
    const modal = document.getElementById('user-edit-modal');
    const form = document.getElementById('edit-user-form');
    if (modal && form) {
        form.action = '/configuracoes/usuarios/' + user.id;
        document.getElementById('edit_user_name').value = user.name;
        document.getElementById('edit_user_email').value = user.email;
        document.getElementById('edit_user_role').value = user.role;
        modal.style.display = 'flex';
    }
}

function closeEditUserModal() {
    const modal = document.getElementById('user-edit-modal');
    if (modal) modal.style.display = 'none';
}
</script>
@endpush
