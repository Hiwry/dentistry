<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', 'Painel') - Dentistry CRM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @php
        $authUser = Auth::user();
        $clinicName = optional($authUser?->tenant)->nome ?? 'Clínica Sorriso';
        $roleLabel = match ($authUser?->role) {
            'admin' => 'Administrador',
            'dentista' => 'Dentista',
            'recepcionista' => 'Recepção',
            default => 'Equipe',
        };
        $userInitials = collect(preg_split('/\s+/', trim($authUser?->name ?? 'Dentistry')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('');
    @endphp
    <style>
        :root {
            --sidebar-width: 242px;
            --accent: #18b8be;
            --accent-dark: #109aa7;
            --accent-soft: rgba(24, 184, 190, 0.12);
            --ink: #163566;
            --muted: #7187a5;
            --line: rgba(186, 204, 228, 0.52);
            --surface: rgba(255, 255, 255, 0.84);
            --surface-strong: #ffffff;
            --page: #eef7ff;
            --shadow-soft: 0 18px 42px rgba(87, 120, 162, 0.12);
            --shadow-card: 0 22px 48px rgba(87, 120, 162, 0.12);
            --success: #12a150;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            color-scheme: light;
        }

        body {
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at top right, rgba(255, 255, 255, 0.86), transparent 26%),
                radial-gradient(circle at 12% 8%, rgba(189, 227, 255, 0.4), transparent 28%),
                linear-gradient(180deg, #f5fbff 0%, #edf7ff 100%);
        }

        body::before {
            content: '';
            position: fixed;
            inset: auto -120px -140px auto;
            width: 340px;
            height: 340px;
            border-radius: 999px;
            background: rgba(143, 212, 240, 0.16);
            filter: blur(18px);
            pointer-events: none;
        }

        a,
        button,
        input {
            font: inherit;
        }

        .app-shell {
            min-height: 100vh;
            display: flex;
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: var(--sidebar-width);
            padding: 32px 22px 26px;
            display: flex;
            flex-direction: column;
            gap: 22px;
            background: rgba(255, 255, 255, 0.84);
            border-right: 1px solid var(--line);
            backdrop-filter: blur(18px);
            z-index: 30;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 4px 10px;
            text-decoration: none;
            color: var(--ink);
        }

        .tooth-brand {
            width: 38px;
            height: 38px;
            color: var(--accent);
            flex-shrink: 0;
        }

        .tooth-brand svg {
            width: 100%;
            height: 100%;
        }

        .brand-label {
            font-size: 1.03rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .nav-menu {
            display: grid;
            gap: 8px;
            padding-top: 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 18px;
            text-decoration: none;
            color: var(--muted);
            font-weight: 600;
            transition: transform 0.18s ease, background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
        }

        .nav-link:hover {
            color: var(--ink);
            background: rgba(255, 255, 255, 0.76);
            box-shadow: inset 0 0 0 1px rgba(217, 229, 242, 0.9);
        }

        .nav-link.active {
            color: var(--accent-dark);
            background: linear-gradient(90deg, rgba(24, 184, 190, 0.14), rgba(24, 184, 190, 0.06));
            box-shadow: inset 0 0 0 1px rgba(24, 184, 190, 0.12);
        }

        .nav-link i {
            width: 22px;
            text-align: center;
            font-size: 1.04rem;
        }

        .sidebar-spacer {
            flex: 1;
        }

        .promo-card {
            position: relative;
            overflow: hidden;
            padding: 18px 16px 16px;
            border-radius: 24px;
            background:
                linear-gradient(180deg, rgba(224, 244, 250, 0.92), rgba(217, 239, 255, 0.74)),
                linear-gradient(135deg, #f7fcff, #dff5ff);
            border: 1px solid rgba(190, 221, 240, 0.86);
            box-shadow: var(--shadow-soft);
        }

        .promo-card::after {
            content: '';
            position: absolute;
            inset: auto -30px -34px auto;
            width: 118px;
            height: 118px;
            background: radial-gradient(circle at center, rgba(24, 184, 190, 0.12), transparent 68%);
            border-radius: 999px;
        }

        .promo-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            color: var(--accent-dark);
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .promo-title {
            font-size: 0.98rem;
            font-weight: 700;
            line-height: 1.5;
            margin-bottom: 16px;
        }

        .promo-text {
            color: var(--muted);
            font-size: 0.88rem;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .promo-button,
        .logout-button {
            width: 100%;
            border: 0;
            border-radius: 16px;
            padding: 12px 14px;
            cursor: pointer;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .promo-button {
            background: var(--surface-strong);
            color: var(--accent-dark);
            font-weight: 700;
            box-shadow: inset 0 0 0 1px rgba(24, 184, 190, 0.2);
        }

        .promo-button:hover,
        .logout-button:hover {
            transform: translateY(-1px);
        }

        .support-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 18px;
            text-decoration: none;
            color: var(--ink);
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(214, 226, 241, 0.86);
            box-shadow: var(--shadow-soft);
        }

        .support-card span {
            display: block;
            color: var(--muted);
            font-size: 0.84rem;
            margin-top: 4px;
        }

        .support-icon {
            width: 38px;
            height: 38px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: rgba(24, 184, 190, 0.1);
            color: var(--accent-dark);
            flex-shrink: 0;
        }

        .logout-form {
            margin-top: auto;
            padding-top: 12px;
        }

        .logout-button {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            background: rgba(255, 255, 255, 0.7);
            color: #64748b;
            font-weight: 600;
            font-size: 0.92rem;
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 14px;
            padding: 12px 16px;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .logout-button:hover {
            background: #ffffff;
            color: #e11d48;
            border-color: rgba(225, 29, 72, 0.2);
            box-shadow: 0 4px 12px rgba(225, 29, 72, 0.06);
            transform: translateY(-1px);
        }

        .logout-button i {
            font-size: 0.95rem;
        }

        .main-panel {
            flex: 1;
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            padding: 32px 42px 0;
            background: linear-gradient(180deg, rgba(239, 247, 255, 0.96), rgba(239, 247, 255, 0.7) 72%, rgba(239, 247, 255, 0));
            backdrop-filter: blur(10px);
        }

        .topbar-inner {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 18px;
            padding: 18px 22px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.78);
            border: 1px solid rgba(202, 217, 237, 0.9);
            box-shadow: var(--shadow-soft);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .page-title {
            font-size: 1.02rem;
            font-weight: 800;
            letter-spacing: -0.04em;
        }

        .clinic-chip {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 48px;
            padding: 0 14px;
            border-radius: 16px;
            border: 1px solid rgba(205, 219, 238, 0.96);
            background: var(--surface-strong);
            color: var(--ink);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.6);
        }

        .clinic-chip i:first-child {
            color: var(--accent);
        }

        .clinic-name {
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.95rem;
            font-weight: 700;
        }

        .search-panel {
            position: relative;
            width: 100%;
            max-width: 520px;
            margin-inline: auto;
        }

        .search-panel i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #7e91ae;
        }

        .search-panel input {
            width: 100%;
            height: 52px;
            padding: 0 110px 0 58px;
            border-radius: 16px;
            border: 1px solid rgba(210, 223, 240, 0.96);
            background: #ffffff;
            color: var(--ink);
            font-size: 0.96rem;
            transition: all 0.2s ease;
        }

        .search-panel input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(24, 184, 190, 0.08);
            outline: none;
        }

        .search-panel .global-search-btn {
            position: absolute;
            right: 8px;
            top: 8px;
            bottom: 8px;
            padding: 0 20px;
            background: var(--accent);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            z-index: 10;
        }

        .search-panel .global-search-btn:hover {
            background: var(--accent-dark);
            transform: translateY(-1px);
        }

        .search-panel input:focus {
            outline: none;
            border-color: rgba(24, 184, 190, 0.6);
            box-shadow: 0 0 0 5px rgba(24, 184, 190, 0.08);
        }

        .search-shortcut {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            color: #8aa0bc;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .icon-button {
            position: relative;
            width: 46px;
            height: 46px;
            border-radius: 14px;
            border: 1px solid rgba(214, 226, 241, 0.9);
            background: rgba(255, 255, 255, 0.88);
            color: var(--ink);
            cursor: pointer;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.7);
        }

        .icon-badge {
            position: absolute;
            top: -2px;
            right: -1px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: var(--accent);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 800;
            border: 2px solid #ffffff;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 6px 6px 10px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(208, 223, 240, 0.96);
            text-decoration: none;
            color: var(--ink);
        }

        .profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--accent) 0%, #1f6eea 100%);
            color: white;
            font-size: 0.92rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .profile-text {
            min-width: 0;
        }

        .profile-name,
        .profile-role {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .profile-name {
            font-size: 0.93rem;
            font-weight: 700;
        }

        .profile-role {
            font-size: 0.8rem;
            color: var(--muted);
        }

        .content-wrapper {
            flex: 1;
            padding: 32px 42px 42px;
        }

        /* Dropdowns */
        .dropdown-wrapper {
            position: relative;
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: 280px;
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid rgba(210, 223, 240, 0.9);
            box-shadow: 0 24px 54px rgba(87, 120, 162, 0.18);
            padding: 12px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.25s cubic-bezier(0.23, 1, 0.32, 1);
            z-index: 100;
        }

        .dropdown-menu.is-active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu.is-left {
            right: auto;
            left: 0;
        }

        .dropdown-header {
            padding: 14px 16px 10px;
            border-bottom: 1px solid rgba(210, 223, 240, 0.5);
            margin-bottom: 8px;
        }

        .dropdown-header h4 {
            font-size: 0.88rem;
            font-weight: 800;
            color: var(--ink);
        }

        .dropdown-header p {
            font-size: 0.78rem;
            color: var(--muted);
            margin-top: 4px;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            text-decoration: none;
            color: var(--muted);
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
            border: 0;
            background: transparent;
            width: 100%;
            text-align: left;
            cursor: pointer;
        }

        .dropdown-item:hover {
            background: #f6faff;
            color: var(--accent-dark);
        }

        .dropdown-item i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        .dropdown-item.is-danger {
            color: var(--danger);
        }

        .dropdown-item.is-danger:hover {
            background: rgba(239, 68, 68, 0.06);
        }

        .notification-item {
            display: flex;
            gap: 12px;
            padding: 12px;
            border-radius: 14px;
            transition: background 0.2s ease;
        }

        .notification-item:hover {
            background: #f8fafc;
        }

        .notification-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .notification-content {
            min-width: 0;
        }

        .notification-title {
            font-size: 0.86rem;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .notification-time {
            font-size: 0.76rem;
            color: var(--muted);
        }

        .clinic-switcher-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border-radius: 14px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .clinic-switcher-item:hover {
            background: #f6faff;
        }

        .clinic-switcher-item.is-active {
            background: rgba(24, 184, 190, 0.08);
            border: 1px solid rgba(24, 184, 190, 0.2);
        }

        /* Mobile Navigation Overlay & Toggle */
        .mobile-menu-toggle {
            display: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            border: 1px solid rgba(214, 226, 241, 0.9);
            background: #ffffff;
            color: var(--ink);
            font-size: 1.2rem;
            cursor: pointer;
            place-items: center;
            flex-shrink: 0;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            z-index: 29;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-backdrop.is-active {
            display: block;
            opacity: 1;
        }

        @media (max-width: 1220px) {
            .topbar-inner {
                grid-template-columns: 1fr;
                justify-items: stretch;
            }

            .search-panel {
                max-width: none;
            }

            .topbar-left,
            .topbar-right {
                justify-content: space-between;
            }
        }

        @media (max-width: 1024px) {
            .mobile-menu-toggle {
                display: grid;
            }

            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: -280px;
                width: 270px;
                z-index: 1000;
                transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                overflow-y: auto;
                box-shadow: 0 0 30px rgba(0,0,0,0.15);
            }

            .sidebar.is-open {
                transform: translateX(280px);
            }

            .nav-menu {
                grid-template-columns: 1fr;
            }

            .main-panel {
                margin-left: 0;
                width: 100%;
            }

            .topbar {
                padding: 16px 20px 0;
            }

            .content-wrapper {
                padding: 20px;
            }
        }

        @media (max-width: 760px) {
            .topbar,
            .content-wrapper {
                padding-left: 14px;
                padding-right: 14px;
            }

            .topbar-inner {
                padding: 12px 14px;
            }

            .topbar-left,
            .topbar-right {
                gap: 10px;
                flex-wrap: wrap;
            }

            .profile-text {
                display: none;
            }

            /* Responsive tables wrapper */
            .rel-table, .cfg-table {
                display: block;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        @media (max-width: 620px) {
            .topbar {
                padding-top: 12px;
            }

            .clinic-chip,
            .search-shortcut {
                display: none;
            }
        }
        /* Toasts */
        .toast-container {
            position: fixed;
            bottom: 32px;
            right: 32px;
            z-index: 9999;
            display: grid;
            gap: 12px;
        }

        .toast {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 20px;
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid rgba(210, 223, 240, 0.9);
            box-shadow: 0 12px 32px rgba(87, 120, 162, 0.14);
            color: var(--ink);
            font-size: 0.9rem;
            font-weight: 700;
            transform: translateX(120%);
            transition: transform 0.4s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .toast.is-active {
            transform: translateX(0);
        }

        .toast i {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: rgba(24, 184, 190, 0.1);
            color: var(--accent);
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="app-shell">
        <aside class="sidebar" id="appSidebar">
            <a href="{{ route('dashboard') }}" class="brand">
                <span class="tooth-brand" aria-hidden="true">
                    <svg viewBox="0 0 64 64" fill="none">
                        <path d="M20.4 9.3c-7.2 0-12.2 5.7-12.2 13.4 0 13.7 6.1 30.1 13.4 30.1 4.2 0 4.6-15 10.4-15 5.8 0 6.2 15 10.4 15 7.3 0 13.4-16.4 13.4-30.1 0-7.7-5-13.4-12.2-13.4-4 0-7.3 1.4-10.1 4.1-2.8-2.7-6.1-4.1-10.1-4.1Z" stroke="currentColor" stroke-width="3.4" stroke-linejoin="round"/>
                        <path d="M25.5 14.3c2.2 0 4.3.6 6.5 2.1 2.3-1.5 4.3-2.1 6.5-2.1" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="brand-label">Dentistry</span>
            </a>

            <nav class="nav-menu">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="fas fa-border-all"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('pacientes.index') }}" class="nav-link {{ request()->routeIs('pacientes.*') ? 'active' : '' }}">
                    <i class="fas fa-user-group"></i>
                    <span>Pacientes</span>
                </a>
                <a href="{{ route('agenda.index') }}" class="nav-link {{ request()->routeIs('agenda.*') ? 'active' : '' }}">
                    <i class="fas fa-calendar-days"></i>
                    <span>Agenda</span>
                </a>
                <a href="{{ route('atendimento.index') }}" class="nav-link {{ request()->routeIs('atendimento.*') ? 'active' : '' }}">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Atendimento</span>
                </a>
                <a href="{{ route('financeiro.index') }}" class="nav-link {{ request()->routeIs('financeiro.*') ? 'active' : '' }}">
                    <i class="fas fa-circle-dollar-to-slot"></i>
                    <span>Financeiro</span>
                </a>
                <a href="{{ route('campanhas.index') }}" class="nav-link {{ request()->routeIs('campanhas.*') ? 'active' : '' }}">
                    <i class="fas fa-bullhorn"></i>
                    <span>Campanhas</span>
                </a>
                <a href="{{ route('relatorios.index') }}" class="nav-link {{ request()->routeIs('relatorios.*') ? 'active' : '' }}">
                    <i class="fas fa-chart-simple"></i>
                    <span>Relatórios</span>
                </a>
                <a href="{{ route('configuracoes.index') }}" class="nav-link {{ request()->routeIs('configuracoes.*') ? 'active' : '' }}">
                    <i class="fas fa-gear"></i>
                    <span>Configurações</span>
                </a>
            </nav>

            <div class="sidebar-spacer"></div>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-button">
                    <i class="fas fa-arrow-right-from-bracket"></i>
                    <span>Sair do sistema</span>
                </button>
            </form>
        </aside>

        <main class="main-panel">
            <header class="topbar">
                <div class="topbar-inner">
                    <div class="topbar-left">
                        @hasSection('topbar-left')
                            @yield('topbar-left')
                        @else
                            <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Abrir menu">
                                <i class="fas fa-bars"></i>
                            </button>
                            <h1 class="page-title">@yield('page-title', 'Painel')</h1>

                            <div class="dropdown-wrapper">
                                <div class="clinic-chip" id="clinicSwitcherTrigger">
                                    <i class="fas fa-briefcase-medical"></i>
                                    <span class="clinic-name">{{ $clinicName }}</span>
                                    <i class="fas fa-chevron-down" style="font-size: 0.72rem; color: var(--muted);"></i>
                                </div>
                                <div class="dropdown-menu is-left" id="clinicSwitcherMenu">
                                    <div class="dropdown-header">
                                        <h4>Minhas Clínicas</h4>
                                        <p>Selecione a unidade de atendimento</p>
                                    </div>
                                    <div class="clinic-switcher-item is-active">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <i class="fas fa-hospital" style="color: var(--accent);"></i>
                                            <span style="font-weight: 700; font-size: 0.9rem;">{{ $clinicName }}</span>
                                        </div>
                                        <i class="fas fa-check-circle" style="color: var(--accent);"></i>
                                    </div>
                                    <div class="clinic-switcher-item">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <i class="fas fa-hospital" style="color: var(--muted);"></i>
                                            <span style="font-weight: 600; font-size: 0.9rem;">Unidade Sul</span>
                                        </div>
                                    </div>
                                    <div class="clinic-switcher-item">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <i class="fas fa-hospital" style="color: var(--muted);"></i>
                                            <span style="font-weight: 600; font-size: 0.9rem;">Unidade Norte</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('pacientes.index') }}" method="GET" class="search-panel">
                        <i class="fas fa-magnifying-glass" style="position: absolute; left: 22px; top: 50%; transform: translateY(-50%); color: #7e91ae; pointer-events: none; z-index: 2;"></i>
                        <input type="text" name="search" id="globalSearchInput" value="{{ request('search') }}" placeholder="@yield('topbar-search-placeholder', 'Buscar pacientes, agendamentos, prontuários...')">
                        <button type="submit" class="global-search-btn">Buscar</button>
                    </form>

                    <div class="topbar-right">
                        <div class="dropdown-wrapper">
                            <button type="button" class="icon-button" id="notificationsTrigger" aria-label="Notificações">
                                <i class="far fa-bell"></i>
                            </button>
                            <div class="dropdown-menu" id="notificationsMenu" style="width: 320px;">
                                <div class="dropdown-header">
                                    <h4>Notificações</h4>
                                    <p>Suas atualizações recentes</p>
                                </div>
                                <div style="padding: 40px 20px; text-align: center; color: var(--muted);">
                                    <i class="far fa-bell-slash" style="font-size: 2rem; margin-bottom: 12px; opacity: 0.4;"></i>
                                    <p style="font-size: 0.88rem; font-weight: 600;">Nenhuma notificação nova</p>
                                    <p style="font-size: 0.78rem; margin-top: 4px;">Tudo limpo por aqui!</p>
                                </div>
                                <div style="padding: 10px; border-top: 1px solid rgba(210, 223, 240, 0.5); margin-top: 8px;">
                                    <a href="#" style="display: block; text-align: center; font-size: 0.84rem; font-weight: 700; color: var(--accent-dark); text-decoration: none;">Ver histórico</a>
                                </div>
                            </div>
                        </div>

                        <div class="dropdown-wrapper">
                            <div class="profile" id="profileTrigger" style="cursor: pointer;">
                                <div class="profile-avatar">{{ $userInitials ?: 'DT' }}</div>
                                <div class="profile-text">
                                    <div class="profile-name">{{ $authUser?->name }}</div>
                                    <div class="profile-role">{{ $roleLabel }}</div>
                                </div>
                                <i class="fas fa-chevron-down" style="font-size: 0.74rem; color: var(--muted); padding-right: 4px;"></i>
                            </div>
                            <div class="dropdown-menu" id="profileMenu">
                                <div class="dropdown-header">
                                    <h4>Minha Conta</h4>
                                    <p>{{ $authUser?->email }}</p>
                                </div>
                                <a href="{{ route('configuracoes.index') }}" class="dropdown-item">
                                    <i class="far fa-user"></i>
                                    <span>Meus Dados</span>
                                </a>
                                <a href="{{ route('configuracoes.index') }}" class="dropdown-item">
                                    <i class="far fa-gear"></i>
                                    <span>Configurações</span>
                                </a>
                                <a href="#" class="dropdown-item">
                                    <i class="far fa-circle-question"></i>
                                    <span>Central de Ajuda</span>
                                </a>
                                <div style="border-top: 1px solid rgba(210, 223, 240, 0.5); margin: 8px 0;"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item is-danger">
                                        <i class="fas fa-arrow-right-from-bracket"></i>
                                        <span>Sair do sistema</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <section class="content-wrapper">
                @yield('content')
            </section>
        </main>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Dropdown logic
            const dropdowns = [
                { trigger: 'clinicSwitcherTrigger', menu: 'clinicSwitcherMenu' },
                { trigger: 'notificationsTrigger', menu: 'notificationsMenu' },
                { trigger: 'profileTrigger', menu: 'profileMenu' }
            ];

            dropdowns.forEach(dd => {
                const trigger = document.getElementById(dd.trigger);
                const menu = document.getElementById(dd.menu);

                if (trigger && menu) {
                    trigger.addEventListener('click', function(e) {
                        e.stopPropagation();
                        
                        // Close other dropdowns
                        dropdowns.forEach(other => {
                            if (other.trigger !== dd.trigger) {
                                document.getElementById(other.menu).classList.remove('is-active');
                            }
                        });

                        menu.classList.toggle('is-active');
                    });
                }
            });

            // Mobile Sidebar Drawer Toggle
            const mobileMenuBtn = document.getElementById('mobileMenuToggle');
            const sidebar = document.getElementById('appSidebar');
            const sidebarBackdrop = document.getElementById('sidebarBackdrop');

            function toggleSidebar() {
                if (sidebar && sidebarBackdrop) {
                    sidebar.classList.toggle('is-open');
                    sidebarBackdrop.classList.toggle('is-active');
                }
            }

            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    toggleSidebar();
                });
            }

            if (sidebarBackdrop) {
                sidebarBackdrop.addEventListener('click', toggleSidebar);
            }

            // Close on click outside
            document.addEventListener('click', function() {
                dropdowns.forEach(dd => {
                    const menu = document.getElementById(dd.menu);
                    if (menu) menu.classList.remove('is-active');
                });
            });

            // Search shortcut (Ctrl+K)
            const searchInput = document.getElementById('globalSearchInput');
            document.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    if (searchInput) searchInput.focus();
                }
            });

            // Toast system
            window.showToast = function(message, icon = 'fa-info-circle') {
                const container = document.getElementById('toastContainer');
                const toast = document.createElement('div');
                toast.className = 'toast';
                toast.innerHTML = `<i class="fas ${icon}"></i><span>${message}</span>`;
                container.appendChild(toast);
                
                setTimeout(() => toast.classList.add('is-active'), 100);
                setTimeout(() => {
                    toast.classList.remove('is-active');
                    setTimeout(() => toast.remove(), 400);
                }, 3000);
            };

            // Clinic Switcher Simulation
            document.querySelectorAll('.clinic-switcher-item').forEach(item => {
                item.addEventListener('click', function() {
                    const name = this.querySelector('span').innerText;
                    const currentName = document.querySelector('.clinic-name');
                    
                    if (currentName.innerText !== name) {
                        currentName.innerText = name;
                        
                        // Update active state
                        document.querySelectorAll('.clinic-switcher-item').forEach(i => i.classList.remove('is-active'));
                        this.classList.add('is-active');
                        if (!this.querySelector('.fa-check-circle')) {
                             // Remove from others and add here (simplified)
                             document.querySelectorAll('.fa-check-circle').forEach(i => i.remove());
                             const check = document.createElement('i');
                             check.className = 'fas fa-check-circle';
                             check.style.color = 'var(--accent)';
                             this.appendChild(check);
                        }

                        showToast(`Unidade alterada para ${name}`, 'fa-hospital');
                    }
                });
            });

            // Demo alerts for non-implemented links
            document.querySelectorAll('a[href="#"]').forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.innerText.includes('Ver histórico') || 
                        this.innerText.includes('Central de Ajuda') ||
                        this.innerText.includes('Conhecer recurso') ||
                        this.innerText.includes('Suporte')) {
                        e.preventDefault();
                        showToast('Recurso em desenvolvimento', 'fa-code');
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
