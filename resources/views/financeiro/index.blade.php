@extends('layouts.app')

@section('page-title', 'Financeiro')

@php
    $user = Auth::user();
    $tenantId = $user?->tenant_id;
    $now = now();
    $today = today();
    $monthStart = $now->copy()->startOfMonth();
    $monthEnd = $now->copy()->endOfMonth();
    $previousMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
    $previousMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();
    $daysInMonth = $monthStart->daysInMonth;
    $monthLabel = ucfirst($monthStart->copy()->locale('pt_BR')->translatedFormat('F'));

    $formatMoney = fn ($value, $decimals = 0) => 'R$ ' . number_format((float) $value, $decimals, ',', '.');
    $formatPercent = fn ($value, $decimals = 1) => number_format((float) $value, $decimals, ',', '.') . '%';
    $formatAxisMoney = function ($value) {
        if ((float) $value === 0.0) {
            return 'R$ 0';
        }

        if ($value >= 1000) {
            return 'R$ ' . number_format($value / 1000, 0, ',', '.') . 'k';
        }

        return 'R$ ' . number_format((float) $value, 0, ',', '.');
    };
    $initials = function (?string $name) {
        return collect(preg_split('/\s+/', trim($name ?: 'Paciente')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('');
    };
    $growthTrend = function ($current, $previous, $suffix = 'vs mês anterior') {
        if ($previous <= 0) {
            if ($current <= 0) {
                return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
            }

            return ['class' => 'positive', 'icon' => 'fa-arrow-up', 'label' => trim('+100% ' . $suffix)];
        }

        $change = (($current - $previous) / $previous) * 100;

        if (abs($change) < 0.5) {
            return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
        }

        return [
            'class' => $change > 0 ? 'positive' : 'negative',
            'icon' => $change > 0 ? 'fa-arrow-up' : 'fa-arrow-down',
            'label' => trim(($change > 0 ? '+' : '-') . abs((int) round($change)) . '% ' . $suffix),
        ];
    };
    $ppTrend = function ($current, $previous, $suffix = 'vs mês anterior') {
        $diff = (float) $current - (float) $previous;

        if (abs($diff) < 0.1) {
            return ['class' => 'neutral', 'icon' => 'fa-minus', 'label' => 'Sem variação'];
        }

        return [
            'class' => $diff < 0 ? 'positive' : 'negative',
            'icon' => $diff < 0 ? 'fa-arrow-down' : 'fa-arrow-up',
            'label' => ($diff > 0 ? '+' : '-') . number_format(abs($diff), 1, ',', '.') . 'pp ' . $suffix,
        ];
    };
    $effectiveDate = fn ($transaction) => $transaction->data_vencimento ?? $transaction->data_pagamento ?? $transaction->created_at;
    $isBetween = fn ($date, $start, $end) => $date && $date->between($start, $end);

    $paymentMethodLabels = [
        'credito' => 'Cartão',
        'debito' => 'Cartão',
        'pix' => 'Pix',
        'dinheiro' => 'Dinheiro',
        'boleto' => 'Boleto',
        'cheque' => 'Cheque',
        null => 'Não informado',
    ];
    $paymentMethodColors = [
        'Cartão' => '#18b8be',
        'Pix' => '#8fd8c3',
        'Boleto' => '#8b5cf6',
        'Dinheiro' => '#f59e0b',
        'Cheque' => '#fb7185',
        'Não informado' => '#94a3b8',
    ];
    $statusMap = [
        'pago' => ['label' => 'Pago', 'class' => 'paid'],
        'pendente' => ['label' => 'Pendente', 'class' => 'pending'],
        'atrasado' => ['label' => 'Atrasado', 'class' => 'overdue'],
        'vence_hoje' => ['label' => 'Vence hoje', 'class' => 'due-today'],
        'parcelado' => ['label' => 'Parcelado', 'class' => 'installment'],
        'aprovado' => ['label' => 'Aprovado', 'class' => 'approved'],
        'enviado' => ['label' => 'Enviado', 'class' => 'sent'],
        'negociacao' => ['label' => 'Em negociação', 'class' => 'negotiation'],
    ];

    $transactions = $tenantId
        ? \App\Models\Transacao::with('paciente')
            ->where('tenant_id', $tenantId)
            ->latest('created_at')
            ->get()
        : collect();

    $hasRealData = $transactions->isNotEmpty();
    $toolbarText = 'Acompanhe faturamento, recebimentos, cobranças e saúde financeira da clínica.';

    $summaryCards = collect();
    $incomeSeries = collect();
    $expenseSeries = collect();
    $cashBalanceLabel = $formatMoney(0);
    $paymentMethods = collect();
    $breakdownTitle = 'Repasse por convênio';
    $breakdownItems = collect();
    $quickStats = collect();
    $receivableRows = collect();
    $receivablesFooter = 'Itens por página: 10';
    $budgetTitle = 'Orçamentos recentes';
    $budgetHeaders = ['Paciente', 'Procedimento', 'Proposta', 'Enviado em', 'Status'];
    $budgetRows = collect();
    $upcomingReceipts = collect();
    $alerts = collect();
    $goalProgress = 0;
    $goalTargetLabel = $formatMoney(0);
    $goalCaption = 'Defina uma meta mensal para acompanhar o ritmo de fechamento.';
    $chartLegend = [
        ['label' => 'Entradas', 'class' => 'is-income'],
        ['label' => 'Saídas', 'class' => 'is-expense'],
    ];

    if ($hasRealData) {
        $entries = $transactions->where('tipo', 'entrada')->values();
        $exits = $transactions->where('tipo', 'saida')->values();

        $monthEntries = $entries->filter(fn ($transaction) => $isBetween($effectiveDate($transaction), $monthStart, $monthEnd));
        $previousMonthEntries = $entries->filter(fn ($transaction) => $isBetween($effectiveDate($transaction), $previousMonthStart, $previousMonthEnd));
        $monthPaidEntries = $entries->filter(fn ($transaction) => $transaction->status === 'pago' && $isBetween($transaction->data_pagamento ?? $effectiveDate($transaction), $monthStart, $monthEnd));
        $previousMonthPaidEntries = $entries->filter(fn ($transaction) => $transaction->status === 'pago' && $isBetween($transaction->data_pagamento ?? $effectiveDate($transaction), $previousMonthStart, $previousMonthEnd));
        $monthExits = $exits->filter(fn ($transaction) => $isBetween($transaction->data_pagamento ?? $effectiveDate($transaction), $monthStart, $monthEnd));

        $openEntries = $entries->filter(fn ($transaction) => in_array($transaction->status, ['pendente', 'atrasado'], true));
        $overdueEntries = $openEntries->filter(function ($transaction) use ($today) {
            $dueDate = $transaction->data_vencimento ?? $transaction->created_at;

            return $transaction->status === 'atrasado' || ($dueDate && $dueDate->lt($today));
        });

        $previousOpenEntries = $entries->filter(function ($transaction) use ($previousMonthEnd) {
            if ($transaction->status === 'pago') {
                return false;
            }

            $dueDate = $transaction->data_vencimento ?? $transaction->created_at;

            return $dueDate && $dueDate->lte($previousMonthEnd);
        });
        $previousOverdueEntries = $previousOpenEntries->filter(function ($transaction) use ($previousMonthEnd) {
            $dueDate = $transaction->data_vencimento ?? $transaction->created_at;

            return $transaction->status === 'atrasado' || ($dueDate && $dueDate->lt($previousMonthEnd->copy()->startOfDay()));
        });

        $monthBilling = (float) $monthEntries->sum('valor');
        $previousMonthBilling = (float) $previousMonthEntries->sum('valor');
        $monthReceived = (float) $monthPaidEntries->sum('valor');
        $previousMonthReceived = (float) $previousMonthPaidEntries->sum('valor');
        $amountToReceive = (float) $openEntries->sum('valor');
        $cashBalance = (float) $entries->where('status', 'pago')->sum('valor') - (float) $exits->where('status', 'pago')->sum('valor');
        $currentOpenTotal = (float) $openEntries->sum('valor');
        $previousOpenTotal = (float) $previousOpenEntries->sum('valor');
        $delinquencyRate = $currentOpenTotal > 0 ? ((float) $overdueEntries->sum('valor') / $currentOpenTotal) * 100 : 0;
        $previousDelinquencyRate = $previousOpenTotal > 0 ? ((float) $previousOverdueEntries->sum('valor') / $previousOpenTotal) * 100 : 0;

        $billingTrend = $growthTrend($monthBilling, $previousMonthBilling);
        $receivedTrend = $growthTrend($monthReceived, $previousMonthReceived);
        $delinquencyTrend = $ppTrend($delinquencyRate, $previousDelinquencyRate);

        $summaryCards = collect([
            [
                'tone' => 'violet',
                'icon' => 'fa-dollar-sign',
                'label' => 'Faturamento do mês',
                'value' => $formatMoney($monthBilling),
                'meta' => $billingTrend['label'],
                'meta_class' => $billingTrend['class'],
                'meta_icon' => $billingTrend['icon'],
            ],
            [
                'tone' => 'teal',
                'icon' => 'fa-wallet',
                'label' => 'Recebido no mês',
                'value' => $formatMoney($monthReceived),
                'meta' => $receivedTrend['label'],
                'meta_class' => $receivedTrend['class'],
                'meta_icon' => $receivedTrend['icon'],
            ],
            [
                'tone' => 'orange',
                'icon' => 'fa-file-invoice-dollar',
                'label' => 'A receber',
                'value' => $formatMoney($amountToReceive),
                'meta' => $openEntries->count() . ' cobrança' . ($openEntries->count() === 1 ? '' : 's') . ' em aberto',
                'meta_class' => $openEntries->count() > 0 ? 'neutral' : 'positive',
                'meta_icon' => $openEntries->count() > 0 ? 'fa-clock' : 'fa-circle-check',
            ],
            [
                'tone' => 'rose',
                'icon' => 'fa-triangle-exclamation',
                'label' => 'Inadimplência',
                'value' => $formatPercent($delinquencyRate),
                'meta' => $delinquencyTrend['label'],
                'meta_class' => $delinquencyTrend['class'],
                'meta_icon' => $delinquencyTrend['icon'],
            ],
        ]);

        $incomeSeries = collect(range(1, $daysInMonth))->map(function ($day) use ($monthEntries, $effectiveDate) {
            return (float) $monthEntries
                ->filter(fn ($transaction) => $effectiveDate($transaction)?->day === $day)
                ->sum('valor');
        });
        $expenseSeries = collect(range(1, $daysInMonth))->map(function ($day) use ($monthExits, $effectiveDate) {
            return (float) $monthExits
                ->filter(fn ($transaction) => ($transaction->data_pagamento ?? $effectiveDate($transaction))?->day === $day)
                ->sum('valor');
        });
        $cashBalanceLabel = $formatMoney($cashBalance);

        $paymentSource = $monthPaidEntries->isNotEmpty() ? $monthPaidEntries : ($monthEntries->isNotEmpty() ? $monthEntries : $entries);
        $paymentMethods = $paymentSource
            ->groupBy(fn ($transaction) => $paymentMethodLabels[$transaction->forma_pagamento] ?? 'Não informado')
            ->map(function ($group, $label) use ($paymentMethodColors) {
                return [
                    'label' => $label,
                    'value' => (float) $group->sum('valor'),
                    'color' => $paymentMethodColors[$label] ?? '#94a3b8',
                ];
            })
            ->sortByDesc('value')
            ->take(4)
            ->values();

        $quickStats = collect([
            [
                'label' => 'Ticket médio',
                'value' => $formatMoney($monthPaidEntries->count() > 0 ? $monthReceived / $monthPaidEntries->count() : 0),
                'icon' => 'fa-dollar-sign',
                'tone' => 'green',
            ],
            [
                'label' => 'Recebimentos pagos',
                'value' => (string) $monthPaidEntries->count(),
                'icon' => 'fa-tooth',
                'tone' => 'violet',
            ],
            [
                'label' => 'Cobranças pendentes',
                'value' => (string) $openEntries->count(),
                'icon' => 'fa-calendar',
                'tone' => 'orange',
            ],
            [
                'label' => 'Saídas no mês',
                'value' => (string) $monthExits->count(),
                'icon' => 'fa-arrow-rotate-left',
                'tone' => 'blue',
            ],
        ]);

        $breakdownTitle = 'Receita por paciente';
        $rawBreakdown = $monthEntries
            ->groupBy(fn ($transaction) => $transaction->paciente?->nome ?? 'Lançamento avulso')
            ->map(fn ($group, $label) => ['label' => $label, 'amount' => (float) $group->sum('valor')])
            ->sortByDesc('amount')
            ->take(4)
            ->values();
        $breakdownMax = max((float) ($rawBreakdown->max('amount') ?? 0), 1);
        $breakdownTones = ['teal', 'mint', 'orange', 'violet'];
        $breakdownItems = $rawBreakdown->values()->map(function ($item, $index) use ($breakdownMax, $breakdownTones) {
            $item['progress'] = max(22, (int) round(($item['amount'] / $breakdownMax) * 100));
            $item['tone'] = $breakdownTones[$index % count($breakdownTones)];

            return $item;
        });

        $receivableRows = $entries
            ->sortBy(function ($transaction) use ($today) {
                $dueDate = $transaction->data_vencimento ?? $transaction->created_at;
                $statusWeight = match (true) {
                    $transaction->status === 'pago' => 3,
                    $transaction->status === 'atrasado' || ($dueDate && $dueDate->lt($today)) => 0,
                    $dueDate && $dueDate->isToday() => 1,
                    default => 2,
                };

                return sprintf('%d-%s', $statusWeight, optional($dueDate)->format('Ymd'));
            })
            ->take(6)
            ->values()
            ->map(function ($transaction) use ($today, $formatMoney, $initials, $statusMap) {
                $dueDate = $transaction->data_vencimento ?? $transaction->created_at;
                $status = match (true) {
                    $transaction->status === 'pago' => $statusMap['pago'],
                    $transaction->status === 'atrasado' || ($dueDate && $dueDate->lt($today)) => $statusMap['atrasado'],
                    $dueDate && $dueDate->isToday() => $statusMap['vence_hoje'],
                    default => $statusMap['pendente'],
                };

                return [
                    'name' => $transaction->paciente?->nome ?? 'Lançamento avulso',
                    'initials' => $initials($transaction->paciente?->nome ?? 'Lançamento avulso'),
                    'description' => \Illuminate\Support\Str::limit($transaction->descricao ?: 'Receita clínica', 28),
                    'due' => optional($dueDate)->format('d/m/Y') ?: '—',
                    'amount' => $formatMoney($transaction->valor, 2),
                    'status' => $status,
                ];
            });

        $budgetTitle = 'Movimentações recentes';
        $budgetHeaders = ['Paciente', 'Descrição', 'Valor', 'Lançado em', 'Status'];
        $budgetRows = $transactions
            ->take(3)
            ->values()
            ->map(function ($transaction) use ($formatMoney, $statusMap) {
                $movementStatus = match (true) {
                    $transaction->status === 'pago' => $statusMap['aprovado'],
                    $transaction->status === 'atrasado' => $statusMap['negociacao'],
                    default => $statusMap['enviado'],
                };

                return [
                    'name' => $transaction->paciente?->nome ?? 'Lançamento avulso',
                    'description' => \Illuminate\Support\Str::limit($transaction->descricao ?: ucfirst($transaction->tipo), 28),
                    'value' => $formatMoney($transaction->valor, 2),
                    'date' => $transaction->created_at?->format('d/m/Y') ?: '—',
                    'status' => $movementStatus,
                ];
            });

        $upcomingReceipts = $openEntries
            ->filter(fn ($transaction) => ($transaction->data_vencimento ?? $transaction->created_at)?->gte($today))
            ->sortBy(fn ($transaction) => $transaction->data_vencimento ?? $transaction->created_at)
            ->take(4)
            ->values()
            ->map(function ($transaction) use ($formatMoney) {
                $dueDate = $transaction->data_vencimento ?? $transaction->created_at;

                return [
                    'day' => $dueDate?->format('d') ?? '—',
                    'month' => ucfirst($dueDate?->locale('pt_BR')->translatedFormat('M') ?? ''),
                    'name' => $transaction->paciente?->nome ?? 'Lançamento avulso',
                    'description' => \Illuminate\Support\Str::limit($transaction->descricao ?: 'Cobrança em aberto', 24),
                    'amount' => $formatMoney($transaction->valor),
                ];
            });

        if ($upcomingReceipts->isEmpty()) {
            $upcomingReceipts = $openEntries
                ->take(4)
                ->values()
                ->map(function ($transaction) use ($formatMoney) {
                    $dueDate = $transaction->data_vencimento ?? $transaction->created_at;

                    return [
                        'day' => $dueDate?->format('d') ?? '—',
                        'month' => ucfirst($dueDate?->locale('pt_BR')->translatedFormat('M') ?? ''),
                        'name' => $transaction->paciente?->nome ?? 'Lançamento avulso',
                        'description' => \Illuminate\Support\Str::limit($transaction->descricao ?: 'Cobrança em aberto', 24),
                        'amount' => $formatMoney($transaction->valor),
                    ];
                });
        }

        $alerts = collect();
        if ($overdueEntries->count() > 0) {
            $alerts->push([
                'tone' => 'danger',
                'icon' => 'fa-triangle-exclamation',
                'label' => $overdueEntries->count() . ' cobrança' . ($overdueEntries->count() === 1 ? '' : 's') . ' vencida' . ($overdueEntries->count() === 1 ? '' : 's'),
            ]);
        }
        if ($openEntries->count() > 0) {
            $alerts->push([
                'tone' => 'warning',
                'icon' => 'fa-clock',
                'label' => $openEntries->count() . ' lançamento' . ($openEntries->count() === 1 ? '' : 's') . ' aguardando baixa',
            ]);
        }
        $highValuePending = $openEntries->filter(fn ($transaction) => (float) $transaction->valor >= 5000)->count();
        if ($highValuePending > 0) {
            $alerts->push([
                'tone' => 'info',
                'icon' => 'fa-circle-info',
                'label' => $highValuePending . ' cobrança' . ($highValuePending === 1 ? '' : 's') . ' acima de R$ 5.000 pendente' . ($highValuePending === 1 ? '' : 's'),
            ]);
        }
        if ($alerts->isEmpty()) {
            $alerts->push([
                'tone' => 'success',
                'icon' => 'fa-circle-check',
                'label' => 'Sem alertas críticos no caixa neste momento',
            ]);
        }

        $targetBase = collect([
            $monthBilling,
            $previousMonthBilling,
            (float) $entries
                ->filter(fn ($transaction) => $isBetween($effectiveDate($transaction), $monthStart->copy()->subMonths(2)->startOfMonth(), $previousMonthEnd))
                ->sum('valor'),
        ])->filter(fn ($value) => $value > 0);
        $monthlyTarget = $targetBase->isNotEmpty()
            ? ceil(($targetBase->avg() * 1.15) / 100) * 100
            : 20000;
        $goalProgress = $monthlyTarget > 0 ? (int) min(100, round(($monthReceived / $monthlyTarget) * 100)) : 0;
        $goalTargetLabel = $formatMoney($monthlyTarget);
        $goalCaption = $goalProgress >= 100
            ? 'Meta mensal atingida. Continue acompanhando o caixa e a margem.'
            : 'Faltam ' . $formatMoney(max(0, $monthlyTarget - $monthReceived)) . ' para atingir a meta mensal.';
    } else {
        $summaryCards = collect([
            [
                'tone' => 'violet',
                'icon' => 'fa-dollar-sign',
                'label' => 'Faturamento do mês',
                'value' => $formatMoney(0),
                'meta' => 'Sem dados no período',
                'meta_class' => 'neutral',
                'meta_icon' => 'fa-minus',
            ],
            [
                'tone' => 'teal',
                'icon' => 'fa-wallet',
                'label' => 'Recebido no mês',
                'value' => $formatMoney(0),
                'meta' => 'Sem dados no período',
                'meta_class' => 'neutral',
                'meta_icon' => 'fa-minus',
            ],
            [
                'tone' => 'orange',
                'icon' => 'fa-file-invoice-dollar',
                'label' => 'A receber',
                'value' => $formatMoney(0),
                'meta' => '0 cobranças em aberto',
                'meta_class' => 'neutral',
                'meta_icon' => 'fa-circle-check',
            ],
            [
                'tone' => 'rose',
                'icon' => 'fa-triangle-exclamation',
                'label' => 'Inadimplência',
                'value' => '0,0%',
                'meta' => 'Sem variação',
                'meta_class' => 'neutral',
                'meta_icon' => 'fa-minus',
            ],
        ]);

        $incomeSeries = collect(array_fill(0, $daysInMonth, 0));
        $expenseSeries = collect(array_fill(0, $daysInMonth, 0));
        $cashBalanceLabel = $formatMoney(0);

        $paymentMethods = collect();
        $quickStats = collect();
        $breakdownItems = collect();
        $receivableRows = collect();
        $budgetRows = collect();
        $upcomingReceipts = collect();
        $alerts = collect([
            ['tone' => 'success', 'icon' => 'fa-circle-check', 'label' => 'Tudo em dia com o caixa'],
        ]);

        $goalProgress = 0;
        $goalTargetLabel = $formatMoney(0);
        $goalCaption = 'Defina uma meta para acompanhar seu progresso.';
    }

    if ($paymentMethods->isEmpty()) {
        $paymentMethods = collect([
            ['label' => 'Não informado', 'value' => 100, 'color' => '#94a3b8'],
        ]);
    }

    $paymentTotal = max((float) $paymentMethods->sum('value'), 1);
    $paymentCursor = 0;
    $paymentDonutStops = $paymentMethods->map(function ($item) use (&$paymentCursor, $paymentTotal) {
        $start = ($paymentCursor / $paymentTotal) * 100;
        $paymentCursor += $item['value'];
        $end = ($paymentCursor / $paymentTotal) * 100;

        return "{$item['color']} {$start}% {$end}%";
    })->implode(', ');
    $paymentMethods = $paymentMethods->map(function ($item) use ($paymentTotal) {
        $item['percent'] = $paymentTotal > 0 ? ($item['value'] / $paymentTotal) * 100 : 0;
        $item['percent_label'] = number_format($item['percent'], 0, ',', '.') . '%';

        return $item;
    });

    $chartWidth = 700;
    $chartHeight = 258;
    $chartLeft = 54;
    $chartRight = 16;
    $chartTop = 20;
    $chartBottom = 42;
    $seriesPeak = max((float) ($incomeSeries->max() ?? 0), (float) ($expenseSeries->max() ?? 0), 1);
    $axisStep = max(5000, (int) (ceil(($seriesPeak / 3) / 5000) * 5000));
    $axisMax = $axisStep * 3;
    $yTickValues = collect([3, 2, 1, 0])->map(fn ($multiplier) => $axisStep * $multiplier);

    $buildChartPoints = function ($values) use ($chartWidth, $chartHeight, $chartLeft, $chartRight, $chartTop, $chartBottom, $axisMax) {
        $points = collect($values)->values();
        $count = max($points->count(), 1);
        $usableWidth = $chartWidth - $chartLeft - $chartRight;
        $usableHeight = $chartHeight - $chartTop - $chartBottom;

        return $points->map(function ($value, $index) use ($count, $chartLeft, $usableWidth, $chartTop, $usableHeight, $axisMax) {
            $x = $count === 1 ? $chartLeft : $chartLeft + (($usableWidth * $index) / ($count - 1));
            $y = $chartTop + ($usableHeight * (1 - (((float) $value) / max($axisMax, 1))));

            return [
                'x' => round($x, 2),
                'y' => round($y, 2),
                'value' => (float) $value,
            ];
        });
    };
    $incomePoints = $buildChartPoints($incomeSeries);
    $expensePoints = $buildChartPoints($expenseSeries);
    $incomePolyline = $incomePoints->map(fn ($point) => $point['x'] . ',' . $point['y'])->implode(' ');
    $expensePolyline = $expensePoints->map(fn ($point) => $point['x'] . ',' . $point['y'])->implode(' ');
    $incomeArea = $incomePoints->isNotEmpty()
        ? 'M ' . $chartLeft . ' ' . ($chartHeight - $chartBottom) . ' L ' . $incomePoints->map(fn ($point) => $point['x'] . ' ' . $point['y'])->implode(' L ') . ' L ' . $incomePoints->last()['x'] . ' ' . ($chartHeight - $chartBottom) . ' Z'
        : '';
    $expenseArea = $expensePoints->isNotEmpty()
        ? 'M ' . $chartLeft . ' ' . ($chartHeight - $chartBottom) . ' L ' . $expensePoints->map(fn ($point) => $point['x'] . ' ' . $point['y'])->implode(' L ') . ' L ' . $expensePoints->last()['x'] . ' ' . ($chartHeight - $chartBottom) . ' Z'
        : '';
    $chartTickIndexes = collect([
        0,
        (int) floor(($daysInMonth - 1) * 0.25),
        (int) floor(($daysInMonth - 1) * 0.5),
        (int) floor(($daysInMonth - 1) * 0.75),
        $daysInMonth - 1,
    ])->unique()->values();
    $chartTicks = $chartTickIndexes->map(function ($index) use ($incomePoints, $monthStart) {
        $day = $index + 1;

        return [
            'x' => $incomePoints[$index]['x'] ?? 0,
            'label' => str_pad((string) $day, 2, '0', STR_PAD_LEFT) . ' ' . ucfirst($monthStart->copy()->setDay($day)->locale('pt_BR')->translatedFormat('M')),
        ];
    });
@endphp

@push('styles')
<style>
    .finance-page {
        display: grid;
        gap: 20px;
    }

    .finance-toolbar,
    .finance-stat-card,
    .finance-card {
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.88);
        border: 1px solid rgba(202, 217, 237, 0.92);
        box-shadow: var(--shadow-card);
        backdrop-filter: blur(12px);
    }

    .finance-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 12px 14px 12px 18px;
    }

    .finance-toolbar-note {
        display: flex;
        align-items: center;
        gap: 12px;
        color: var(--muted);
        font-size: 0.93rem;
        line-height: 1.55;
    }

    .finance-toolbar-note i {
        width: 34px;
        height: 34px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
        flex-shrink: 0;
    }

    .finance-preview-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 26px;
        padding: 0 10px;
        border-radius: 999px;
        background: rgba(24, 184, 190, 0.12);
        color: var(--accent-dark);
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }

    .finance-toolbar-actions,
    .finance-card-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .finance-button {
        min-height: 46px;
        padding: 0 18px;
        border-radius: 16px;
        border: 1px solid rgba(210, 223, 240, 0.94);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        font-size: 0.92rem;
        font-weight: 800;
        text-decoration: none;
        cursor: pointer;
        transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
    }

    .finance-button:hover,
    .finance-icon-button:hover {
        transform: translateY(-1px);
    }

    .finance-button.is-secondary {
        background: #ffffff;
        color: var(--ink);
    }

    .finance-button.is-primary {
        background: linear-gradient(90deg, var(--accent) 0%, var(--accent-dark) 100%);
        color: #ffffff;
        border-color: transparent;
        box-shadow: 0 18px 34px rgba(24, 184, 190, 0.22);
    }

    .finance-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 22px;
    }

    .finance-stat-card {
        min-height: 126px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .finance-stat-icon {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        display: grid;
        place-items: center;
        font-size: 1.3rem;
        flex-shrink: 0;
    }

    .finance-stat-icon.violet {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.12);
    }

    .finance-stat-icon.teal {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.1);
    }

    .finance-stat-icon.orange {
        color: #f97316;
        background: rgba(249, 115, 22, 0.12);
    }

    .finance-stat-icon.rose {
        color: #ef4444;
        background: rgba(239, 68, 68, 0.11);
    }

    .finance-stat-copy {
        min-width: 0;
    }

    .finance-stat-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.84rem;
        margin-bottom: 6px;
    }

    .finance-stat-copy strong {
        display: block;
        font-size: clamp(1.4rem, 2vw, 2rem);
        line-height: 1.05;
        letter-spacing: -0.05em;
        margin-bottom: 10px;
    }

    .finance-trend {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .finance-trend.positive {
        color: var(--success);
    }

    .finance-trend.negative {
        color: var(--danger);
    }

    .finance-trend.neutral {
        color: var(--muted);
    }

    .finance-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.86fr) 368px;
        gap: 24px;
        align-items: start;
    }

    .finance-main,
    .finance-aside {
        display: grid;
        gap: 18px;
    }

    .finance-main-top {
        display: grid;
        grid-template-columns: minmax(0, 1.62fr) minmax(290px, 0.94fr);
        gap: 18px;
        align-items: start;
    }

    .finance-main-side {
        display: grid;
        gap: 18px;
    }

    .finance-card {
        overflow: hidden;
    }

    .finance-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 20px 22px 16px;
    }

    .finance-card-head h2,
    .finance-card-head h3 {
        font-size: 1.08rem;
        letter-spacing: -0.03em;
    }

    .finance-card-head p {
        color: var(--muted);
        font-size: 0.84rem;
        margin-top: 6px;
        line-height: 1.55;
    }

    .finance-chip,
    .finance-icon-button {
        min-height: 38px;
        border-radius: 14px;
        border: 1px solid rgba(214, 226, 241, 0.94);
        background: #ffffff;
        color: var(--muted);
    }

    .finance-chip {
        padding: 0 14px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 0.82rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .finance-icon-button {
        width: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .cashflow-summary {
        display: flex;
        align-items: flex-end;
        gap: 18px;
        padding: 0 22px 12px;
    }

    .cashflow-summary small {
        display: block;
        color: var(--muted);
        font-size: 0.8rem;
        margin-bottom: 7px;
    }

    .cashflow-summary strong {
        display: block;
        font-size: 1.85rem;
        line-height: 1;
        letter-spacing: -0.05em;
        color: var(--accent-dark);
    }

    .cashflow-chart-wrap {
        padding: 0 14px 18px;
    }

    .cashflow-chart {
        position: relative;
        width: 100%;
        min-height: 272px;
        border-radius: 24px;
        background:
            linear-gradient(180deg, rgba(24, 184, 190, 0.04), rgba(24, 184, 190, 0.01)),
            #fbfdff;
        border: 1px solid rgba(226, 236, 246, 0.96);
        overflow: hidden;
    }

    .cashflow-chart svg {
        width: 100%;
        height: 100%;
        display: block;
    }

    .cashflow-legend {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 22px;
        padding: 0 22px 20px;
        color: var(--muted);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .cashflow-legend span {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .cashflow-legend span::before {
        content: '';
        width: 18px;
        height: 3px;
        border-radius: 999px;
        background: #d9e7f3;
    }

    .cashflow-legend .is-income::before {
        background: var(--accent);
    }

    .cashflow-legend .is-expense::before {
        background: #77c9df;
        background-image: repeating-linear-gradient(90deg, #77c9df 0 4px, transparent 4px 7px);
    }

    .payment-card-body,
    .breakdown-list,
    .quick-grid,
    .upcoming-list,
    .alerts-list {
        padding: 0 22px 22px;
    }

    .payment-card-body {
        display: grid;
        grid-template-columns: 132px minmax(0, 1fr);
        gap: 18px;
        align-items: center;
    }

    .payment-donut {
        width: 132px;
        height: 132px;
        border-radius: 999px;
        background: conic-gradient({{ $paymentDonutStops }});
        position: relative;
        box-shadow: inset 0 0 0 1px rgba(226, 236, 246, 0.9);
    }

    .payment-donut::after {
        content: '';
        position: absolute;
        inset: 20px;
        border-radius: 999px;
        background: #ffffff;
        box-shadow: inset 0 0 0 1px rgba(226, 236, 246, 0.9);
    }

    .payment-legend {
        display: grid;
        gap: 14px;
    }

    .payment-legend-item,
    .breakdown-item,
    .quick-item,
    .upcoming-item,
    .alert-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .payment-legend-main,
    .breakdown-main,
    .quick-main,
    .upcoming-main,
    .alert-main {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .payment-dot,
    .breakdown-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex-shrink: 0;
    }

    .payment-legend-label,
    .breakdown-label,
    .upcoming-copy strong,
    .table-patient-name {
        font-size: 0.9rem;
        font-weight: 700;
        color: var(--ink);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .payment-legend-value,
    .breakdown-value,
    .quick-value {
        font-size: 0.86rem;
        font-weight: 800;
        color: var(--ink);
        white-space: nowrap;
    }

    .breakdown-list {
        display: grid;
        gap: 16px;
    }

    .breakdown-track {
        flex: 1;
        min-width: 0;
        height: 8px;
        border-radius: 999px;
        background: #e8eff6;
        overflow: hidden;
    }

    .breakdown-fill {
        height: 100%;
        border-radius: 999px;
    }

    .breakdown-fill.teal,
    .breakdown-dot.teal {
        background: #18b8be;
    }

    .breakdown-fill.mint,
    .breakdown-dot.mint {
        background: #7ccdb7;
    }

    .breakdown-fill.orange,
    .breakdown-dot.orange {
        background: #f59e0b;
    }

    .breakdown-fill.violet,
    .breakdown-dot.violet {
        background: #8b5cf6;
    }

    .quick-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .quick-item {
        padding: 14px 14px 13px;
        border-radius: 18px;
        border: 1px solid rgba(223, 233, 244, 0.92);
        background: rgba(248, 251, 255, 0.92);
        align-items: flex-start;
    }

    .quick-icon {
        width: 38px;
        height: 38px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        font-size: 0.96rem;
        flex-shrink: 0;
    }

    .quick-icon.green {
        color: var(--success);
        background: rgba(18, 161, 80, 0.12);
    }

    .quick-icon.violet {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.12);
    }

    .quick-icon.orange {
        color: #f59e0b;
        background: rgba(245, 158, 11, 0.12);
    }

    .quick-icon.blue {
        color: #3b82f6;
        background: rgba(59, 130, 246, 0.12);
    }

    .quick-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.78rem;
        margin-bottom: 6px;
    }

    .finance-table-wrap {
        overflow-x: auto;
    }

    .finance-table {
        width: 100%;
        min-width: 760px;
        border-collapse: collapse;
    }

    .finance-table thead th {
        padding: 0 22px 14px;
        color: var(--muted);
        font-size: 0.78rem;
        font-weight: 700;
        text-align: left;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .finance-table td {
        padding: 14px 22px;
        border-top: 1px solid rgba(223, 233, 244, 0.92);
        font-size: 0.9rem;
        color: var(--ink);
        vertical-align: middle;
        white-space: nowrap;
    }

    .table-patient {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .table-patient-avatar {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    .table-patient-meta,
    .upcoming-copy span {
        display: block;
        color: var(--muted);
        font-size: 0.8rem;
        margin-top: 4px;
    }

    .table-amount {
        font-weight: 800;
        color: var(--ink);
    }

    .table-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 30px;
        padding: 0 12px;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 800;
    }

    .table-status.paid,
    .table-status.approved {
        color: var(--success);
        background: rgba(18, 161, 80, 0.12);
    }

    .table-status.pending,
    .table-status.sent {
        color: #f59e0b;
        background: rgba(245, 158, 11, 0.12);
    }

    .table-status.due-today {
        color: #2563eb;
        background: rgba(59, 130, 246, 0.12);
    }

    .table-status.overdue,
    .table-status.negotiation {
        color: var(--danger);
        background: rgba(239, 68, 68, 0.12);
    }

    .table-status.installment {
        color: #8b5cf6;
        background: rgba(139, 92, 246, 0.12);
    }

    .table-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--muted);
    }

    .table-actions button {
        border: 0;
        background: transparent;
        color: inherit;
        cursor: pointer;
    }

    .finance-card-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 22px 18px;
        border-top: 1px solid rgba(223, 233, 244, 0.92);
        color: var(--muted);
        font-size: 0.82rem;
    }

    .finance-pagination {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .finance-pagination span,
    .finance-pagination button {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        border: 1px solid rgba(214, 226, 241, 0.92);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        color: var(--muted);
        font-size: 0.8rem;
        font-weight: 800;
    }

    .finance-pagination .active {
        color: var(--accent-dark);
        background: rgba(24, 184, 190, 0.12);
        border-color: rgba(24, 184, 190, 0.22);
    }

    .card-link {
        color: var(--accent-dark);
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 800;
    }

    .card-link:hover {
        text-decoration: underline;
    }

    .upcoming-list,
    .alerts-list {
        display: grid;
        gap: 12px;
    }

    .upcoming-item {
        padding: 13px 0;
        border-top: 1px solid rgba(223, 233, 244, 0.92);
    }

    .upcoming-item:first-child {
        border-top: 0;
        padding-top: 0;
    }

    .upcoming-date {
        width: 44px;
        height: 48px;
        border-radius: 14px;
        border: 1px solid rgba(223, 233, 244, 0.92);
        background: rgba(248, 251, 255, 0.92);
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .upcoming-date strong {
        font-size: 1rem;
        line-height: 1;
    }

    .upcoming-date span {
        margin: 0;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .upcoming-amount {
        font-size: 0.95rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .alert-item {
        padding: 13px 0;
        border-top: 1px solid rgba(223, 233, 244, 0.92);
    }

    .alert-item:first-child {
        border-top: 0;
        padding-top: 0;
    }

    .alert-icon {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        display: grid;
        place-items: center;
        font-size: 0.84rem;
        flex-shrink: 0;
    }

    .alert-icon.danger {
        color: var(--danger);
        background: rgba(239, 68, 68, 0.12);
    }

    .alert-icon.warning {
        color: #f59e0b;
        background: rgba(245, 158, 11, 0.12);
    }

    .alert-icon.info {
        color: #2563eb;
        background: rgba(59, 130, 246, 0.12);
    }

    .alert-icon.success {
        color: var(--success);
        background: rgba(18, 161, 80, 0.12);
    }

    .goal-body {
        padding: 0 22px 22px;
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .goal-gauge {
        --goal-progress: {{ $goalProgress }};
        width: 124px;
        height: 124px;
        border-radius: 999px;
        background:
            radial-gradient(circle at center, #ffffff 0 52px, transparent 52px),
            conic-gradient(var(--accent) 0 calc(var(--goal-progress) * 1%), #dde7f1 calc(var(--goal-progress) * 1%) 100%);
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .goal-gauge strong {
        font-size: 1.85rem;
        line-height: 1;
        letter-spacing: -0.05em;
    }

    .goal-copy {
        display: grid;
        gap: 10px;
    }

    .goal-copy strong {
        font-size: 1rem;
    }

    .goal-copy p {
        color: var(--muted);
        font-size: 0.9rem;
        line-height: 1.65;
    }

    .finance-empty {
        padding: 28px 22px 32px;
        text-align: center;
        color: var(--muted);
    }

    .finance-empty i {
        font-size: 1.9rem;
        margin-bottom: 12px;
        opacity: 0.45;
    }

    @media (max-width: 1480px) {
        .finance-layout {
            grid-template-columns: 1fr;
        }

        .finance-aside {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 1200px) {
        .finance-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .finance-main-top {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 920px) {
        .finance-toolbar,
        .finance-toolbar-actions,
        .finance-card-head,
        .goal-body {
            flex-direction: column;
            align-items: stretch;
        }

        .finance-toolbar-actions .finance-button,
        .finance-card-actions .finance-chip {
            width: 100%;
        }

        .payment-card-body,
        .finance-aside,
        .quick-grid {
            grid-template-columns: 1fr;
        }

        .payment-donut {
            margin-inline: auto;
        }
    }

    @media (max-width: 760px) {
        .finance-stats {
            grid-template-columns: 1fr;
        }

        .finance-toolbar,
        .finance-card-head {
            padding-left: 16px;
            padding-right: 16px;
        }

        .payment-card-body,
        .breakdown-list,
        .quick-grid,
        .upcoming-list,
        .alerts-list,
        .goal-body {
            padding-left: 16px;
            padding-right: 16px;
        }

        .cashflow-summary,
        .cashflow-chart-wrap,
        .cashflow-legend,
        .finance-card-foot {
            padding-left: 16px;
            padding-right: 16px;
        }
    }
</style>
@endpush

@section('content')
<div class="finance-page">
    <section class="finance-toolbar">
        <div class="finance-toolbar-note">
            <i class="fas fa-circle-info"></i>
            <span>{{ $toolbarText }}</span>
        </div>

        <div class="finance-toolbar-actions">
            <a href="{{ route('relatorios.index') }}" class="finance-button is-secondary">
                <i class="fas fa-file-arrow-down"></i>
                <span>Exportar relatório</span>
            </a>
            <button type="button" class="finance-button is-primary">
                <i class="fas fa-plus"></i>
                <span>Nova cobrança</span>
            </button>
        </div>
    </section>

    <section class="finance-stats">
        @foreach ($summaryCards as $card)
            <article class="finance-stat-card">
                <div class="finance-stat-icon {{ $card['tone'] }}">
                    <i class="fas {{ $card['icon'] }}"></i>
                </div>

                <div class="finance-stat-copy">
                    <span>{{ $card['label'] }}</span>
                    <strong>{{ $card['value'] }}</strong>
                    <div class="finance-trend {{ $card['meta_class'] }}">
                        <i class="fas {{ $card['meta_icon'] }}"></i>
                        <span>{{ $card['meta'] }}</span>
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    <section class="finance-layout">
        <div class="finance-main">
            <div class="finance-main-top">
                <article class="finance-card">
                    <div class="finance-card-head">
                        <div>
                            <h2>Fluxo de caixa</h2>
                            <p>Saldo atual <strong style="color: var(--accent-dark); margin-left: 8px;">{{ $cashBalanceLabel }}</strong></p>
                        </div>

                        <div class="finance-card-actions">
                            <div class="finance-chip">
                                <span>Este mês</span>
                                <i class="fas fa-chevron-down" style="font-size: 0.72rem;"></i>
                            </div>
                        </div>
                    </div>

                    <div class="cashflow-summary">
                        <div>
                            <small>{{ $monthLabel }}</small>
                            <strong>{{ $cashBalanceLabel }}</strong>
                        </div>
                    </div>

                    <div class="cashflow-chart-wrap">
                        <div class="cashflow-chart">
                            <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" preserveAspectRatio="none" fill="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="cashflowIncomeArea" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#18b8be" stop-opacity="0.28"/>
                                        <stop offset="100%" stop-color="#18b8be" stop-opacity="0"/>
                                    </linearGradient>
                                    <linearGradient id="cashflowExpenseArea" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#7ccce0" stop-opacity="0.18"/>
                                        <stop offset="100%" stop-color="#7ccce0" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>

                                @foreach ($yTickValues as $index => $tickValue)
                                    @php
                                        $y = $chartTop + ((($chartHeight - $chartTop - $chartBottom) * $index) / max(($yTickValues->count() - 1), 1));
                                    @endphp
                                    <line x1="{{ $chartLeft }}" y1="{{ $y }}" x2="{{ $chartWidth - $chartRight }}" y2="{{ $y }}" stroke="rgba(209, 223, 239, 0.72)" stroke-dasharray="3 6"/>
                                    <text x="0" y="{{ $y + 4 }}" fill="#8ba0bc" font-size="11" font-weight="700">{{ $formatAxisMoney($tickValue) }}</text>
                                @endforeach

                                @if ($incomeArea)
                                    <path d="{{ $expenseArea }}" fill="url(#cashflowExpenseArea)"/>
                                    <path d="{{ $incomeArea }}" fill="url(#cashflowIncomeArea)"/>
                                @endif

                                <polyline points="{{ $expensePolyline }}" stroke="#7ccce0" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="2 8"/>
                                <polyline points="{{ $incomePolyline }}" stroke="#18b8be" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>

                                @if ($expensePoints->isNotEmpty())
                                    <circle cx="{{ $expensePoints->last()['x'] }}" cy="{{ $expensePoints->last()['y'] }}" r="4.5" fill="#7ccce0" stroke="#ffffff" stroke-width="2"/>
                                @endif
                                @if ($incomePoints->isNotEmpty())
                                    <circle cx="{{ $incomePoints->last()['x'] }}" cy="{{ $incomePoints->last()['y'] }}" r="5.5" fill="#18b8be" stroke="#ffffff" stroke-width="3"/>
                                @endif

                                @foreach ($chartTicks as $tick)
                                    <text x="{{ $tick['x'] }}" y="{{ $chartHeight - 8 }}" fill="#8ba0bc" font-size="11" font-weight="700" text-anchor="middle">{{ $tick['label'] }}</text>
                                @endforeach
                            </svg>
                        </div>
                    </div>

                    <div class="cashflow-legend">
                        @foreach ($chartLegend as $legend)
                            <span class="{{ $legend['class'] }}">{{ $legend['label'] }}</span>
                        @endforeach
                    </div>
                </article>

                <div class="finance-main-side">
                    <article class="finance-card">
                        <div class="finance-card-head">
                            <div>
                                <h3>Formas de pagamento</h3>
                                <p>Distribuição da receita registrada no período.</p>
                            </div>
                        </div>

                        <div class="payment-card-body">
                            <div class="payment-donut"></div>

                            <div class="payment-legend">
                                @foreach ($paymentMethods as $method)
                                    <div class="payment-legend-item">
                                        <div class="payment-legend-main">
                                            <span class="payment-dot" style="background: {{ $method['color'] }};"></span>
                                            <span class="payment-legend-label">{{ $method['label'] }}</span>
                                        </div>
                                        <span class="payment-legend-value">{{ $method['percent_label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </article>

                    <article class="finance-card">
                        <div class="finance-card-head">
                            <div>
                                <h3>{{ $breakdownTitle }}</h3>
                                <p>{{ $hasRealData ? 'Maiores faixas de receita apuradas no mês.' : 'Resumo das principais linhas de repasse do período.' }}</p>
                            </div>
                        </div>

                        @if ($breakdownItems->isNotEmpty())
                            <div class="breakdown-list">
                                @foreach ($breakdownItems as $item)
                                    <div class="breakdown-item">
                                        <div class="breakdown-main" style="flex: 1; min-width: 0;">
                                            <span class="breakdown-label" style="width: 112px;">{{ $item['label'] }}</span>
                                            <div class="breakdown-track">
                                                <div class="breakdown-fill {{ $item['tone'] }}" style="width: {{ $item['progress'] }}%;"></div>
                                            </div>
                                        </div>
                                        <span class="breakdown-value">{{ $formatMoney($item['amount']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="finance-empty">
                                <i class="fas fa-chart-simple"></i>
                                <div>Nenhuma receita agrupada para exibir neste período.</div>
                            </div>
                        @endif
                    </article>
                </div>
            </div>

            <article class="finance-card">
                <div class="finance-card-head">
                    <div>
                        <h2>Contas a receber</h2>
                        <p>Acompanhe vencimentos, status e valores abertos por paciente.</p>
                    </div>
                </div>

                @if ($receivableRows->isNotEmpty())
                    <div class="finance-table-wrap">
                        <table class="finance-table">
                            <thead>
                                <tr>
                                    <th>Paciente</th>
                                    <th>Descrição</th>
                                    <th>Vencimento</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($receivableRows as $row)
                                    <tr>
                                        <td>
                                            <div class="table-patient">
                                                <div class="table-patient-avatar">{{ $row['initials'] }}</div>
                                                <div style="min-width: 0;">
                                                    <div class="table-patient-name">{{ $row['name'] }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $row['description'] }}</td>
                                        <td>{{ $row['due'] }}</td>
                                        <td class="table-amount">{{ $row['amount'] }}</td>
                                        <td>
                                            <span class="table-status {{ $row['status']['class'] }}">{{ $row['status']['label'] }}</span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <button type="button" aria-label="Visualizar"><i class="far fa-eye"></i></button>
                                                <button type="button" aria-label="Editar"><i class="far fa-pen-to-square"></i></button>
                                                <button type="button" aria-label="Mais ações"><i class="fas fa-ellipsis-vertical"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="finance-card-foot">
                        <span>{{ $receivablesFooter }}</span>
                        <div class="finance-pagination">
                            <button type="button" aria-label="Página anterior"><i class="fas fa-chevron-left"></i></button>
                            <span class="active">1</span>
                            <span>2</span>
                            <span>3</span>
                            <span>4</span>
                            <button type="button" aria-label="Próxima página"><i class="fas fa-chevron-right"></i></button>
                        </div>
                    </div>
                @else
                    <div class="finance-empty">
                        <i class="fas fa-file-invoice"></i>
                        <div>Nenhuma cobrança cadastrada ainda.</div>
                    </div>
                @endif
            </article>

            <article class="finance-card">
                <div class="finance-card-head">
                    <div>
                        <h2>{{ $budgetTitle }}</h2>
                        <p>{{ $hasRealData ? 'Últimos lançamentos financeiros registrados na clínica.' : 'Propostas comerciais que estão movimentando o fechamento do mês.' }}</p>
                    </div>
                    <a href="{{ route('relatorios.index') }}" class="card-link">Ver todos</a>
                </div>

                @if ($budgetRows->isNotEmpty())
                    <div class="finance-table-wrap">
                        <table class="finance-table">
                            <thead>
                                <tr>
                                    @foreach ($budgetHeaders as $header)
                                        <th>{{ $header }}</th>
                                    @endforeach
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($budgetRows as $row)
                                    <tr>
                                        <td>{{ $row['name'] }}</td>
                                        <td>{{ $row['description'] }}</td>
                                        <td class="table-amount">{{ $row['value'] }}</td>
                                        <td>{{ $row['date'] }}</td>
                                        <td>
                                            <span class="table-status {{ $row['status']['class'] }}">{{ $row['status']['label'] }}</span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <button type="button" aria-label="Visualizar"><i class="far fa-eye"></i></button>
                                                <button type="button" aria-label="Mais ações"><i class="fas fa-ellipsis-vertical"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="finance-empty">
                        <i class="fas fa-file-signature"></i>
                        <div>Nenhum lançamento recente para exibir.</div>
                    </div>
                @endif
            </article>
        </div>

        <aside class="finance-aside">
            <article class="finance-card">
                <div class="finance-card-head">
                    <div>
                        <h3>Resumo rápido</h3>
                        <p>Indicadores de leitura imediata para o time.</p>
                    </div>
                </div>

                <div class="quick-grid">
                    @foreach ($quickStats as $item)
                        <div class="quick-item">
                            <div class="quick-main">
                                <div class="quick-icon {{ $item['tone'] }}">
                                    <i class="fas {{ $item['icon'] }}"></i>
                                </div>
                                <div class="quick-copy">
                                    <span>{{ $item['label'] }}</span>
                                    <div class="quick-value">{{ $item['value'] }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="finance-card">
                <div class="finance-card-head">
                    <div>
                        <h3>Próximos recebimentos</h3>
                        <p>Entradas previstas para os próximos dias.</p>
                    </div>
                    <a href="{{ route('relatorios.index') }}" class="card-link">Ver todos</a>
                </div>

                @if ($upcomingReceipts->isNotEmpty())
                    <div class="upcoming-list">
                        @foreach ($upcomingReceipts as $item)
                            <div class="upcoming-item">
                                <div class="upcoming-main">
                                    <div class="upcoming-date">
                                        <strong>{{ $item['day'] }}</strong>
                                        <span>{{ $item['month'] }}</span>
                                    </div>
                                    <div class="upcoming-copy" style="min-width: 0;">
                                        <strong>{{ $item['name'] }}</strong>
                                        <span>{{ $item['description'] }}</span>
                                    </div>
                                </div>
                                <div class="upcoming-amount">{{ $item['amount'] }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="finance-empty">
                        <i class="far fa-calendar-check"></i>
                        <div>Nenhum recebimento previsto nos próximos dias.</div>
                    </div>
                @endif
            </article>

            <article class="finance-card">
                <div class="finance-card-head">
                    <div>
                        <h3>Alertas financeiros</h3>
                        <p>Itens que pedem ação ou conferência do time.</p>
                    </div>
                </div>

                <div class="alerts-list">
                    @foreach ($alerts as $alert)
                        <div class="alert-item">
                            <div class="alert-main">
                                <div class="alert-icon {{ $alert['tone'] }}">
                                    <i class="fas {{ $alert['icon'] }}"></i>
                                </div>
                                <span>{{ $alert['label'] }}</span>
                            </div>
                            <i class="fas fa-chevron-right" style="font-size: 0.8rem; color: var(--muted);"></i>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="finance-card">
                <div class="finance-card-head">
                    <div>
                        <h3>Meta do mês</h3>
                        <p>Ritmo atual frente ao objetivo financeiro definido.</p>
                    </div>
                </div>

                <div class="goal-body">
                    <div class="goal-gauge">
                        <strong>{{ $goalProgress }}%</strong>
                    </div>

                    <div class="goal-copy">
                        <strong>Meta: {{ $goalTargetLabel }}</strong>
                        <p>{{ $goalCaption }}</p>
                    </div>
                </div>
            </article>
        </aside>
    </section>
</div>
@endsection
