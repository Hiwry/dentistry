@extends('layouts.app')

@section('page-title', 'Campanhas')
@section('topbar-search-placeholder', 'Buscar campanha ou mensagem...')

@php
    $formatNumber = fn ($value) => number_format($value, 0, ',', '.');
    $formatPercent = fn ($value, $decimals = 0) => number_format($value, $decimals, ',', '.') . '%';
    $formatDate = fn ($date) => \Illuminate\Support\Carbon::parse($date)->format('d/m/Y');
    
    $statusMeta = [
        'active' => ['label' => 'Ativa', 'class' => 'is-success'],
        'inactive' => ['label' => 'Inativa', 'class' => 'is-muted'],
    ];

    $gatilhos = [
        'procedimento_realizado' => 'Procedimento realizado',
        'consulta_agendada' => 'Consulta agendada',
        'aniversario' => 'Aniversário',
        'paciente_inativo' => 'Paciente inativo',
        'D-1' => '1 dia antes da consulta',
    ];
@endphp

@push('styles')
<style>
    :root {
        --glass-bg: rgba(255, 255, 255, 0.7);
        --glass-border: rgba(255, 255, 255, 0.4);
        --accent-gradient: linear-gradient(135deg, #18b8be 0%, #109a57 100%);
    }

    .campaigns-container {
        display: grid;
        gap: 24px;
        padding-bottom: 40px;
    }

    /* Header & Actions */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .header-info h1 {
        font-size: 1.8rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        margin-bottom: 4px;
    }

    .header-info p {
        color: var(--muted);
    }

    .header-actions {
        display: flex;
        gap: 12px;
    }

    .btn-premium {
        padding: 12px 24px;
        border-radius: 14px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: all 0.2s ease;
        cursor: pointer;
        border: none;
    }

    .btn-premium.primary {
        background: var(--accent-gradient);
        color: white;
        box-shadow: 0 4px 15px rgba(24, 184, 190, 0.3);
    }

    .btn-premium.secondary {
        background: white;
        color: var(--ink);
        border: 1px solid rgba(0,0,0,0.05);
        box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    }

    .btn-premium:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    }

    /* Metrics Grid */
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
    }

    .metric-card {
        background: var(--glass-bg);
        backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        border-radius: 24px;
        padding: 24px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.03);
    }

    .metric-icon {
        width: 60px;
        height: 60px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        font-size: 1.5rem;
    }

    .metric-icon.blue { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
    .metric-icon.green { background: rgba(16, 154, 87, 0.1); color: #109a57; }
    .metric-icon.purple { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
    .metric-icon.orange { background: rgba(249, 115, 22, 0.1); color: #f97316; }

    .metric-data span {
        display: block;
        font-size: 0.9rem;
        color: var(--muted);
        font-weight: 600;
    }

    .metric-data strong {
        font-size: 1.8rem;
        font-weight: 800;
        letter-spacing: -0.04em;
    }

    /* Main Content Layout */
    .main-layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 24px;
    }

    @media (max-width: 1100px) {
        .main-layout { grid-template-columns: 1fr; }
    }

    .card-panel {
        background: white;
        border-radius: 28px;
        border: 1px solid rgba(0,0,0,0.05);
        padding: 24px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.02);
    }

    .panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }

    .panel-header h2 {
        font-size: 1.2rem;
        font-weight: 700;
    }

    /* Table Styles */
    .premium-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .premium-table th {
        text-align: left;
        padding: 12px 16px;
        color: var(--muted);
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .premium-table tr td {
        background: #f8fafc;
        padding: 16px;
        font-size: 0.94rem;
    }

    .premium-table tr td:first-child { border-radius: 16px 0 0 16px; }
    .premium-table tr td:last-child { border-radius: 0 16px 16px 0; }

    .status-pill {
        padding: 4px 12px;
        border-radius: 99px;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
    }

    .status-pill.is-success { background: rgba(16, 154, 87, 0.1); color: #109a57; }
    .status-pill.is-muted { background: rgba(0,0,0,0.05); color: #64748b; }

    /* Action Buttons */
    .btn-action {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        border: 1px solid rgba(0,0,0,0.05);
        background: white;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        margin-right: 4px;
    }

    .btn-action:hover {
        background: #f1f5f9;
        color: var(--accent-dark);
        border-color: rgba(24, 184, 190, 0.2);
        transform: translateY(-1px);
    }

    .btn-action i {
        font-size: 0.9rem;
    }

    /* Activity Feed */
    .activity-feed {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .activity-item {
        display: flex;
        gap: 12px;
        padding: 12px;
        border-radius: 16px;
        transition: background 0.2s ease;
    }

    .activity-item:hover { background: #f8fafc; }

    .activity-avatar {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: #e2e8f0;
        display: grid;
        place-items: center;
        font-weight: 700;
        color: #64748b;
        flex-shrink: 0;
    }

    .activity-content { flex: 1; min-width: 0; }
    .activity-content strong { display: block; font-size: 0.9rem; }
    .activity-content p { font-size: 0.8rem; color: var(--muted); margin: 2px 0; }
    .activity-time { font-size: 0.75rem; color: #94a3b8; }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-state i {
        font-size: 4rem;
        color: #e2e8f0;
        margin-bottom: 20px;
    }

    .empty-state h3 { font-size: 1.4rem; margin-bottom: 8px; }
    .empty-state p { color: var(--muted); margin-bottom: 24px; }

</style>
@endpush

@section('content')
<div class="campaigns-container">
    
    <header class="page-header">
        <div class="header-info">
            <h1>Central de Campanhas</h1>
            <p>Gerencie automações e acompanhe o engajamento dos seus pacientes.</p>
        </div>
        <div class="header-actions">
            <button class="btn-premium secondary">
                <i class="far fa-copy"></i> Templates
            </button>
            <button class="btn-premium primary">
                <i class="fas fa-plus"></i> Nova Campanha
            </button>
        </div>
    </header>

    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-icon green">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="metric-data">
                <span>Campanhas Ativas</span>
                <strong>{{ $campanhasAtivas }}</strong>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon blue">
                <i class="far fa-paper-plane"></i>
            </div>
            <div class="metric-data">
                <span>Mensagens Enviadas</span>
                <strong>{{ $formatNumber($mensagensEnviadas) }}</strong>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon purple">
                <i class="far fa-envelope-open"></i>
            </div>
            <div class="metric-data">
                <span>Taxa de Abertura</span>
                <strong>{{ $formatPercent($taxaAbertura) }}</strong>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-icon orange">
                <i class="fas fa-bullseye"></i>
            </div>
            <div class="metric-data">
                <span>Conversões</span>
                <strong>{{ $formatNumber($conversoes) }}</strong>
            </div>
        </div>
    </div>

    <main class="main-layout">
        <section class="card-panel">
            <div class="panel-header">
                <h2>Suas Campanhas e Automações</h2>
                <div class="header-tools">
                    <!-- Filtros simples se necessário -->
                </div>
            </div>

            @if($campanhas->count() > 0)
                <div class="table-responsive">
                    <table class="premium-table">
                        <thead>
                            <tr>
                                <th>Nome da Campanha</th>
                                <th>Gatilho</th>
                                <th>Enviados</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($campanhas as $campanha)
                                <tr>
                                    <td>
                                        <strong>{{ $campanha->nome }}</strong>
                                        <div style="font-size: 0.8rem; color: #94a3b8">Criada em {{ $formatDate($campanha->created_at) }}</div>
                                    </td>
                                    <td>{{ $gatilhos[$campanha->gatilho] ?? $campanha->gatilho }}</td>
                                    <td>{{ $campanha->logs_count }} envios</td>
                                    <td>
                                        <span class="status-pill {{ $campanha->ativo ? 'is-success' : 'is-muted' }}">
                                            {{ $campanha->ativo ? 'Ativa' : 'Inativa' }}
                                        </span>
                                    </td>
                                    <td style="white-space: nowrap">
                                        <button class="btn-action" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button class="btn-action" title="Ver logs"><i class="fas fa-chart-line"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-magic"></i>
                    <h3>Nenhuma campanha encontrada</h3>
                    <p>Comece criando sua primeira automação para engajar seus pacientes.</p>
                    <button class="btn-premium primary" style="margin: 0 auto;">Criar minha primeira campanha</button>
                </div>
            @endif
        </section>

        <aside class="card-panel">
            <div class="panel-header">
                <h2>Atividade Recente</h2>
            </div>
            
            <div class="activity-feed">
                @forelse($recentesLogs as $log)
                    <div class="activity-item">
                        <div class="activity-avatar">
                            {{ substr($log->paciente->nome ?? '?', 0, 1) }}
                        </div>
                        <div class="activity-content">
                            <strong>{{ $log->paciente->nome ?? 'Paciente Desconhecido' }}</strong>
                            <p>{{ $log->automacao->nome ?? 'Mensagem Direta' }}</p>
                            <div class="activity-time">
                                <i class="far fa-clock"></i> {{ $log->enviado_em->locale('pt_BR')->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state" style="padding: 20px 0;">
                        <p>Nenhuma atividade recente.</p>
                    </div>
                @endforelse
            </div>

            @if($recentesLogs->count() > 0)
                <button class="btn-premium secondary" style="width: 100%; margin-top: 20px; justify-content: center;">
                    Ver todos os logs
                </button>
            @endif
        </aside>
    </main>

</div>
@endsection
