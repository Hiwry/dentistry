{{-- Live Indicators Bar --}}
<section class="indicators-bar">
    <div class="indicator-item">
        <i class="fas fa-user"></i>
        <span>Paciente: <strong>{{ $patient['name'] }}</strong></span>
    </div>
    <div class="indicator-divider"></div>
    <div class="indicator-item">
        <i class="fas fa-stethoscope"></i>
        <span>Procedimentos: <strong>{{ $procedimentosRealizados->count() }} realizados</strong></span>
    </div>
    <div class="indicator-divider"></div>
    <div class="indicator-item">
        <i class="fas fa-file-invoice-dollar"></i>
        <span>Financeiro: <strong class="{{ $financialSummary['pending_raw'] > 0 ? 'text-warning' : 'text-success' }}">{{ $financialSummary['pending'] }} pendente</strong></span>
    </div>
    <div class="indicator-divider"></div>
    <div class="indicator-item">
        <i class="fas fa-clock"></i>
        <span>Início: <strong>{{ $patient['horario_inicio'] ?: $patient['horario_agendado'] }}</strong></span>
    </div>
</section>

<style>
.indicators-bar {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 10px 20px;
    background: rgba(255, 255, 255, 0.6);
    border-radius: 16px;
    border: 1px solid rgba(202, 217, 237, 0.5);
    margin-bottom: 18px;
    backdrop-filter: blur(8px);
}
.indicator-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .82rem;
    color: var(--muted);
}
.indicator-item i {
    color: var(--accent-dark);
    font-size: .9rem;
}
.indicator-item strong {
    color: var(--ink);
}
.indicator-divider {
    width: 1px;
    height: 16px;
    background: rgba(202, 217, 237, 0.8);
}
.text-warning { color: #f59e0b !important; }
.text-success { color: #10b981 !important; }
</style>
