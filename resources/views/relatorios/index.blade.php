@extends('layouts.app')

@section('page-title', 'Relatórios')

@php
    $user = Auth::user();
    $tenantId = $user->tenant_id;
    $now = now();
    $monthStart = $now->copy()->startOfMonth();
    $monthEnd = $now->copy()->endOfMonth();
    $prevMonthStart = $monthStart->copy()->subMonth();
    $prevMonthEnd = $prevMonthStart->copy()->endOfMonth();
    $fmt = fn($v) => 'R$ '.number_format((float)$v, 2, ',', '.');

    $revenue = \App\Models\Transacao::where('tenant_id',$tenantId)->where('tipo','entrada')->whereBetween('created_at',[$monthStart,$monthEnd])->sum('valor');
    $revenuePrev = \App\Models\Transacao::where('tenant_id',$tenantId)->where('tipo','entrada')->whereBetween('created_at',[$prevMonthStart,$prevMonthEnd])->sum('valor');
    $revPct = $revenuePrev > 0 ? round(($revenue - $revenuePrev)/$revenuePrev*100) : 0;

    $consultas = \App\Models\Consulta::where('tenant_id',$tenantId)->whereBetween('data_hora',[$monthStart,$monthEnd])->count();
    $consultasPrev = \App\Models\Consulta::where('tenant_id',$tenantId)->whereBetween('data_hora',[$prevMonthStart,$prevMonthEnd])->count();
    $consPct = $consultasPrev > 0 ? round(($consultas - $consultasPrev)/$consultasPrev*100) : 0;

    $dailyCap = 16;
    $daysInMonth = $monthStart->daysInMonth;
    $totalSlots = $dailyCap * $daysInMonth;
    $occupancy = $totalSlots > 0 ? round(($consultas / $totalSlots)*100) : 0;
    $occPrev = $consultasPrev > 0 ? round(($consultasPrev / ($dailyCap * $prevMonthStart->daysInMonth))*100) : 0;
    $occDiff = $occupancy - $occPrev;

    $paidCount = \App\Models\Transacao::where('tenant_id',$tenantId)->where('tipo','entrada')->whereBetween('created_at',[$monthStart,$monthEnd])->count();
    $ticketAvg = $paidCount > 0 ? $revenue / $paidCount : 0;
    $procCount = \App\Models\Consulta::where('tenant_id',$tenantId)->whereBetween('data_hora',[$monthStart,$monthEnd])->where('status','realizada')->count();
    $newPatients = \App\Models\Paciente::where('tenant_id',$tenantId)->whereBetween('created_at',[$monthStart,$monthEnd])->count();

    // Daily revenue for chart
    $dailyRev = collect(range(1,$daysInMonth))->map(function($d) use ($tenantId,$monthStart){
        return (float)\App\Models\Transacao::where('tenant_id',$tenantId)->where('tipo','entrada')
            ->whereDay('created_at',$d)->whereMonth('created_at',$monthStart->month)->whereYear('created_at',$monthStart->year)->sum('valor');
    })->toArray();

    // Daily consultations for chart
    $dailyCons = collect(range(1,$daysInMonth))->map(function($d) use ($tenantId,$monthStart){
        return (int)\App\Models\Consulta::where('tenant_id',$tenantId)
            ->whereDay('data_hora',$d)->whereMonth('data_hora',$monthStart->month)->whereYear('data_hora',$monthStart->year)->count();
    })->toArray();

    $chartLabels = collect(range(1,$daysInMonth))->map(fn($d)=> str_pad($d,2,'0',STR_PAD_LEFT).' '.substr($monthStart->locale('pt_BR')->translatedFormat('M'),0,3))->toArray();

    $metaMensal = 320;
    $metaPct = min(100, round(($consultas/$metaMensal)*100));
    $metaFaltam = max(0, $metaMensal - $consultas);

    // Status distribution for chart
    $statusCounts = \App\Models\Consulta::where('tenant_id',$tenantId)
        ->whereBetween('data_hora',[$monthStart,$monthEnd])
        ->select('status', \DB::raw('count(*) as total'))
        ->groupBy('status')
        ->pluck('total', 'status')
        ->toArray();
    
    $statusLabels = array_map(fn($s) => ucfirst($s), array_keys($statusCounts));
    $statusData = array_values($statusCounts);
    
    if (empty($statusData)) {
        $statusLabels = ['Sem dados'];
        $statusData = [1];
    }

    $dentistPerf = \App\Models\User::where('tenant_id', $tenantId)
        ->whereIn('role', ['dentista', 'admin'])
        ->get()
        ->map(function($u) use ($tenantId, $monthStart, $monthEnd, $consultas) {
            $count = \App\Models\Consulta::where('tenant_id', $tenantId)
                ->where('dentista_id', $u->id)
                ->whereBetween('data_hora', [$monthStart, $monthEnd])
                ->count();
            return [
                'name' => $u->name,
                'pct' => $consultas > 0 ? round(($count / $consultas) * 100) : 0
            ];
        })
        ->sortByDesc('pct')
        ->take(5)
        ->values()
        ->toArray();
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('css/relatorios.css') }}">
@endpush

@section('content')
<div class="rel-page">
    {{-- Banner --}}
    <div class="rel-banner">
        <p><i class="fas fa-info-circle"></i> Acompanhe desempenho clínico, financeiro e operacional da clínica em tempo real.</p>
        <div class="rel-banner-actions">
            <button class="rel-btn"><i class="far fa-calendar"></i> Agendar envio</button>
            <button class="rel-btn primary"><i class="fas fa-download"></i> Exportar relatório</button>
        </div>
    </div>

    {{-- Metrics --}}
    <div class="rel-metrics">
        <div class="rel-metric">
            <div class="rel-metric-icon teal"><i class="fas fa-dollar-sign"></i></div>
            <div>
                <div class="rel-metric-label">Receita do período</div>
                <div class="rel-metric-value">{{ $fmt($revenue) }}</div>
                <div class="rel-metric-trend {{ $revPct >= 0 ? 'up' : 'down' }}">
                    <i class="fas fa-arrow-{{ $revPct >= 0 ? 'up' : 'down' }}"></i> {{ abs($revPct) }}% vs mês anterior
                </div>
            </div>
        </div>
        <div class="rel-metric">
            <div class="rel-metric-icon blue"><i class="fas fa-clipboard-list"></i></div>
            <div>
                <div class="rel-metric-label">Consultas realizadas</div>
                <div class="rel-metric-value">{{ $consultas }}</div>
                <div class="rel-metric-trend {{ $consPct >= 0 ? 'up' : 'down' }}">
                    <i class="fas fa-arrow-{{ $consPct >= 0 ? 'up' : 'down' }}"></i> {{ abs($consPct) }}% vs mês anterior
                </div>
            </div>
        </div>
        <div class="rel-metric">
            <div class="rel-metric-icon green"><i class="fas fa-chart-pie"></i></div>
            <div>
                <div class="rel-metric-label">Taxa de ocupação</div>
                <div class="rel-metric-value">{{ $occupancy }}%</div>
                <div class="rel-metric-trend {{ $occDiff >= 0 ? 'up' : 'down' }}">
                    <i class="fas fa-arrow-{{ $occDiff >= 0 ? 'up' : 'down' }}"></i> {{ abs($occDiff) }}pp vs período anterior
                </div>
            </div>
        </div>
    </div>

    {{-- Charts + Sidebar --}}
    <div class="rel-main-grid" style="display:grid;grid-template-columns:1fr 340px;gap:24px">
        <div style="display:grid;gap:24px">
            {{-- Charts Row --}}
            <div class="rel-row">
                <div class="rel-card">
                    <div class="rel-card-head">
                        <h3>Visão geral</h3>
                        <select class="rel-select" id="chartPeriod">
                            <option>Este mês</option>
                            <option>Últimos 30 dias</option>
                            <option>Último trimestre</option>
                        </select>
                    </div>
                    <div class="rel-card-body">
                        <div class="rel-chart-wrap"><canvas id="revenueChart"></canvas></div>
                    </div>
                </div>
                <div class="rel-card">
                    <div class="rel-card-head">
                        <h3>Distribuição por status</h3>
                    </div>
                    <div class="rel-card-body">
                        <div class="rel-chart-wrap"><canvas id="specChart"></canvas></div>
                    </div>
                </div>
            </div>

            {{-- Table --}}
            <div class="rel-card wide">
                <div class="rel-card-head">
                    <h3>Relatórios detalhados</h3>
                </div>
                <div class="rel-filters">
                    <div class="rel-filter-input"><i class="fas fa-search"></i><input placeholder="Buscar relatório..."></div>
                    <button class="rel-filter-btn"><i class="fas fa-layer-group"></i> Categoria <i class="fas fa-chevron-down" style="font-size:.65rem"></i></button>
                    <button class="rel-filter-btn"><i class="far fa-calendar"></i> Período</button>
                    <button class="rel-filter-btn"><i class="fas fa-user-doctor"></i> Dentista</button>
                    <button class="rel-filter-btn"><i class="fas fa-plus"></i> Segmento</button>
                </div>
                <div class="rel-table-wrap">
                    <table class="rel-table">
                        <thead><tr><th>Relatório</th><th>Categoria</th><th>Período</th><th>Responsável</th><th>Atualizado em</th><th>Status</th><th>Ações</th></tr></thead>
                        <tbody>
                            @if($revenue > 0 || $consultas > 0)
                            <tr><td><strong>Desempenho financeiro mensal</strong></td><td>Financeiro</td><td>{{ $monthStart->translatedFormat('F Y') }}</td><td>{{ $user->name }}</td><td>{{ now()->format('d/m/Y') }}</td><td><span class="rel-status green">Atualizado</span></td><td><div class="rel-table-actions"><button title="Download"><i class="fas fa-download"></i></button><button title="Imprimir"><i class="fas fa-print"></i></button></div></td></tr>
                            <tr><td><strong>Produção por dentista</strong></td><td>Operacional</td><td>{{ $monthStart->translatedFormat('F Y') }}</td><td>{{ $user->name }}</td><td>{{ now()->format('d/m/Y') }}</td><td><span class="rel-status green">Atualizado</span></td><td><div class="rel-table-actions"><button title="Download"><i class="fas fa-download"></i></button><button title="Imprimir"><i class="fas fa-print"></i></button></div></td></tr>
                            @else
                            <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">Nenhum relatório gerado para o período selecionado.</td></tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="rel-pagination">
                    <div style="display:flex;align-items:center;gap:8px;font-size:.84rem;color:var(--muted)">Itens por página: <select class="rel-select" style="padding:4px 10px"><option>10</option></select></div>
                    <div class="rel-pagination-pages">
                        <button><i class="fas fa-chevron-left" style="font-size:.7rem"></i></button>
                        <button class="active">1</button><button>2</button><button>3</button>
                        <button><i class="fas fa-chevron-right" style="font-size:.7rem"></i></button>
                    </div>
                    <div style="font-size:.84rem;color:var(--muted)">Ir para página: <select class="rel-select" style="padding:4px 10px"><option>1</option></select></div>
                </div>
            </div>

            {{-- Saved reports --}}
            <div class="rel-card wide">
                <div class="rel-card-head"><h3>Relatórios salvos</h3></div>
                <div class="rel-saved">
                    <div class="rel-saved-item"><div class="rel-saved-icon teal"><i class="fas fa-file-invoice-dollar"></i></div><div class="rel-saved-info"><strong>Faturamento mensal</strong><span class="ready">Disponível</span></div></div>
                    <div class="rel-saved-item"><div class="rel-saved-icon blue"><i class="fas fa-users"></i></div><div class="rel-saved-info"><strong>Base de pacientes</strong><span class="ready">Disponível</span></div></div>
                </div>
            </div>
        </div>

        {{-- Right Sidebar --}}
        <div class="rel-sidebar">
            <div class="rel-summary">
                <h4>Resumo rápido</h4>
                <div class="rel-summary-grid">
                    <div class="rel-summary-item"><span>Ticket médio</span><strong>{{ $fmt($ticketAvg) }}</strong></div>
                    <div class="rel-summary-item"><span>Procedimentos concluídos</span><strong>{{ $procCount }}</strong></div>
                    <div class="rel-summary-item"><span>Novos pacientes</span><strong>{{ $newPatients }}</strong></div>
                    <div class="rel-summary-item"><span>Retorno médio</span><strong>21 dias</strong></div>
                </div>
            </div>

            <div class="rel-summary">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                    <h4 style="margin:0">Indicadores por dentista</h4>
                    <a href="#" class="link-all">Ver todos</a>
                </div>
                <div class="rel-dentist-list">
                    @forelse($dentistPerf as $dp)
                    <div class="rel-dentist">
                        <span style="font-size:.88rem;font-weight:600;min-width:130px">{{ Str::words($dp['name'],2,'') }}</span>
                        <div class="rel-dentist-bar-wrap"><div class="rel-dentist-bar" style="width:{{ $dp['pct'] }}%;background:{{ ['var(--accent)','#3b82f6','#7c3aed','#f59e0b'][$loop->index % 4] }}"></div></div>
                        <span class="rel-dentist-pct">{{ $dp['pct'] }}%</span>
                    </div>
                    @empty
                    <p style="color:var(--muted);font-size:.86rem">Nenhum dentista cadastrado.</p>
                    @endforelse
                </div>
            </div>

            <div class="rel-summary">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                    <h4 style="margin:0">Próximos envios</h4>
                    <a href="#" class="link-all">Ver todos</a>
                </div>
                <div class="rel-envios">
                    <div class="rel-envio"><div class="rel-envio-date">27<br>{{ strtoupper(substr($monthStart->locale('pt_BR')->translatedFormat('M'),0,3)) }}</div><div class="rel-envio-info"><strong>Relatório financeiro</strong><span>E-mail</span></div><div class="rel-envio-icon"><i class="fas fa-envelope"></i></div></div>
                    <div class="rel-envio"><div class="rel-envio-date">28<br>{{ strtoupper(substr($monthStart->locale('pt_BR')->translatedFormat('M'),0,3)) }}</div><div class="rel-envio-info"><strong>Resumo semanal</strong><span>WhatsApp</span></div><div class="rel-envio-icon"><i class="fab fa-whatsapp"></i></div></div>
                    <div class="rel-envio"><div class="rel-envio-date">30<br>{{ strtoupper(substr($monthStart->locale('pt_BR')->translatedFormat('M'),0,3)) }}</div><div class="rel-envio-info"><strong>Produção por dentista</strong><span>E-mail</span></div><div class="rel-envio-icon"><i class="fas fa-envelope"></i></div></div>
                </div>
            </div>

            <div class="rel-summary">
                <h4>Alertas dos relatórios</h4>
                <div class="rel-alerts">
                    <div class="rel-alert"><i class="fas fa-triangle-exclamation"></i><span>1 relatório com queda na taxa de ocupação</span><i class="fas fa-chevron-right"></i></div>
                    <div class="rel-alert"><i class="fas fa-triangle-exclamation"></i><span>2 indicadores aguardando atualização</span><i class="fas fa-chevron-right"></i></div>
                    <div class="rel-alert"><i class="fas fa-triangle-exclamation"></i><span>Meta de consultas abaixo do esperado na semana 4</span><i class="fas fa-chevron-right"></i></div>
                </div>
            </div>

            <div class="rel-meta">
                <h4>Meta do mês</h4>
                <div class="rel-meta-ring">
                    <canvas id="metaChart" width="90" height="90"></canvas>
                    <div class="rel-meta-info">
                        <strong>Meta: {{ $metaMensal }} consultas</strong>
                        <p>Faltam {{ $metaFaltam }} consultas para atingir a meta mensal.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const labels = @json($chartLabels);
    const revData = @json($dailyRev);
    const consData = @json($dailyCons);
    const metaPct = {{ $metaPct }};

    // Revenue + Consultations combo chart
    new Chart(document.getElementById('revenueChart'),{
        type:'line',
        data:{
            labels: labels,
            datasets:[
                {label:'Receita',data:revData,borderColor:'#18b8be',backgroundColor:'rgba(24,184,190,.08)',fill:true,tension:.4,borderWidth:2.5,pointRadius:0,pointHoverRadius:5,yAxisID:'y'},
                {label:'Consultas',data:consData,borderColor:'#7c3aed',backgroundColor:'transparent',borderDash:[6,4],tension:.4,borderWidth:2,pointRadius:0,pointHoverRadius:5,yAxisID:'y1'}
            ]
        },
        options:{
            responsive:true,maintainAspectRatio:false,
            interaction:{mode:'index',intersect:false},
            plugins:{legend:{position:'bottom',labels:{usePointStyle:true,padding:18,font:{size:12,weight:600}}}},
            scales:{
                x:{grid:{display:false},ticks:{maxTicksLimit:6,font:{size:11},color:'#7187a5'}},
                y:{position:'left',grid:{color:'rgba(214,227,242,.5)'},ticks:{callback:v=>'R$ '+(v/1000).toFixed(0)+'k',font:{size:11},color:'#7187a5'}},
                y1:{position:'right',grid:{display:false},ticks:{font:{size:11},color:'#7187a5'}}
            }
        }
    });

    // Status distribution
    new Chart(document.getElementById('specChart'),{
        type:'doughnut',
        data:{
            labels: @json($statusLabels),
            datasets:[{data: @json($statusData), backgroundColor:['#18b8be','#3b82f6','#7c3aed','#f59e0b','#ef4444'],borderWidth:0,borderRadius:4}]
        },
        options:{
            responsive:true,maintainAspectRatio:false,cutout:'62%',
            plugins:{legend:{position:'right',labels:{usePointStyle:true,padding:14,font:{size:12,weight:600}}}}
        }
    });

    // Meta ring
    new Chart(document.getElementById('metaChart'),{
        type:'doughnut',
        data:{
            labels:['Atingido','Restante'],
            datasets:[{data:[metaPct,100-metaPct],backgroundColor:['#18b8be','rgba(221,231,242,.4)'],borderWidth:0}]
        },
        options:{
            responsive:false,cutout:'72%',
            plugins:{
                legend:{display:false},
                tooltip:{enabled:false}
            }
        },
        plugins:[{
            id:'centerText',
            afterDraw(chart){
                const{ctx,width,height}=chart;
                ctx.save();ctx.font='bold 18px Plus Jakarta Sans';ctx.fillStyle='#163566';ctx.textAlign='center';ctx.textBaseline='middle';
                ctx.fillText(metaPct+'%',width/2,height/2);ctx.restore();
            }
        }]
    });
});
</script>
@endpush
