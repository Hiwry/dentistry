<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Dentistry CRM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand: #18b8be;
            --brand-dark: #109aa7;
            --ink: #143465;
            --muted: #6981a3;
            --line: rgba(161, 186, 221, 0.34);
            --surface: rgba(255, 255, 255, 0.82);
            --surface-strong: #ffffff;
            --bg: #e9f5ff;
            --success: #16a34a;
            --danger: #c2410c;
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
                radial-gradient(circle at top left, rgba(255, 255, 255, 0.9), transparent 36%),
                radial-gradient(circle at bottom right, rgba(120, 214, 232, 0.24), transparent 28%),
                linear-gradient(135deg, #dcedfa 0%, #edf7ff 48%, #dceefe 100%);
            padding: 24px;
            position: relative;
            overflow-x: hidden;
        }

        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 999px;
            pointer-events: none;
            z-index: 0;
        }

        body::before {
            width: 380px;
            height: 380px;
            top: -140px;
            right: -120px;
            background: rgba(78, 201, 220, 0.18);
            filter: blur(12px);
        }

        body::after {
            width: 320px;
            height: 320px;
            bottom: -120px;
            left: -100px;
            background: rgba(255, 255, 255, 0.72);
            filter: blur(20px);
        }

        button,
        input,
        a {
            font: inherit;
        }

        .login-shell {
            position: relative;
            z-index: 1;
            width: min(1640px, 100%);
            margin: 0 auto;
            padding: 28px 28px 18px;
            border-radius: 32px;
            background: var(--surface);
            border: 1px solid rgba(255, 255, 255, 0.75);
            box-shadow: 0 26px 70px rgba(86, 123, 168, 0.18);
            backdrop-filter: blur(18px);
            overflow: hidden;
        }

        .login-shell::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                linear-gradient(140deg, rgba(255, 255, 255, 0.72), rgba(255, 255, 255, 0) 42%),
                radial-gradient(circle at 78% 82%, rgba(152, 213, 255, 0.16), transparent 18%);
            pointer-events: none;
        }

        .login-frame {
            display: grid;
            grid-template-columns: minmax(0, 1.28fr) minmax(430px, 560px);
            gap: 40px;
            align-items: stretch;
            min-height: calc(100vh - 116px);
        }

        .brand-side {
            position: relative;
            display: flex;
            flex-direction: column;
            padding: 28px 18px 0 18px;
            overflow: hidden;
        }

        .brand-side::before {
            content: '';
            position: absolute;
            top: -120px;
            left: 120px;
            width: 780px;
            height: 520px;
            background: linear-gradient(135deg, rgba(214, 237, 255, 0.9), rgba(255, 255, 255, 0.15));
            clip-path: polygon(0 0, 56% 0, 100% 88%, 18% 88%);
            opacity: 0.84;
        }

        .brand-lockup,
        .kicker,
        .hero,
        .feature-list,
        .preview-stage,
        .quote-card {
            position: relative;
            z-index: 1;
        }

        .brand-lockup {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 34px;
        }

        .tooth-mark {
            width: 48px;
            height: 48px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--brand);
            flex-shrink: 0;
        }

        .tooth-mark svg {
            width: 100%;
            height: 100%;
        }

        .brand-name {
            font-size: 1.06rem;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .kicker {
            display: inline-flex;
            align-items: center;
            width: fit-content;
            padding: 8px 16px;
            border-radius: 999px;
            background: rgba(24, 184, 190, 0.1);
            color: #1e75dd;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .hero {
            max-width: 520px;
            margin-bottom: 28px;
        }

        .hero h1 {
            font-size: clamp(2.2rem, 4vw, 3.35rem);
            line-height: 1.02;
            letter-spacing: -0.05em;
            margin-bottom: 18px;
        }

        .hero .accent {
            color: var(--brand);
        }

        .hero p {
            max-width: 460px;
            font-size: 1.08rem;
            line-height: 1.68;
            color: var(--muted);
        }

        .feature-list {
            display: grid;
            gap: 18px;
            max-width: 450px;
            margin-bottom: 34px;
        }

        .feature-item {
            display: grid;
            grid-template-columns: 56px 1fr;
            gap: 14px;
            align-items: start;
        }

        .feature-icon {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            display: grid;
            place-items: center;
            background: rgba(255, 255, 255, 0.76);
            box-shadow: 0 14px 36px rgba(128, 163, 199, 0.18);
            color: var(--brand);
        }

        .feature-icon svg {
            width: 26px;
            height: 26px;
        }

        .feature-copy h3 {
            font-size: 1.02rem;
            margin-bottom: 6px;
            letter-spacing: -0.03em;
        }

        .feature-copy p {
            color: var(--muted);
            font-size: 0.93rem;
            line-height: 1.6;
        }

        .preview-stage {
            flex: 1;
            min-height: 360px;
            margin-top: 6px;
        }

        .dot-grid {
            position: absolute;
            top: 22px;
            right: 120px;
            width: 110px;
            height: 110px;
            opacity: 0.25;
            background-image: radial-gradient(circle, rgba(67, 149, 213, 0.4) 0, rgba(67, 149, 213, 0.4) 1.5px, transparent 1.5px);
            background-size: 14px 14px;
        }

        .preview-board {
            position: absolute;
            left: 42%;
            top: 34px;
            width: min(560px, 66vw);
            border-radius: 26px;
            background: rgba(255, 255, 255, 0.76);
            border: 1px solid rgba(188, 208, 232, 0.7);
            box-shadow: 0 34px 68px rgba(94, 128, 170, 0.22);
            transform: rotate(8deg);
            transform-origin: center;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .preview-board::after {
            content: '';
            position: absolute;
            inset: auto 28px 18px 28px;
            height: 74px;
            border-radius: 18px;
            background: radial-gradient(circle at left top, rgba(205, 236, 238, 0.42), transparent 60%);
            pointer-events: none;
        }

        .preview-layout {
            display: grid;
            grid-template-columns: 92px 1fr;
            min-height: 356px;
        }

        .preview-nav {
            background: linear-gradient(180deg, #7fd9e6 0%, #85baf0 100%);
            padding: 24px 18px;
            color: rgba(255, 255, 255, 0.92);
        }

        .preview-nav .tooth-mark {
            width: 34px;
            height: 34px;
            color: #ffffff;
            margin-bottom: 22px;
        }

        .preview-nav ul {
            list-style: none;
            display: grid;
            gap: 16px;
            font-size: 0.82rem;
            opacity: 0.96;
        }

        .preview-nav li {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .preview-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.84);
        }

        .preview-content {
            padding: 26px 24px 24px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.92), rgba(247, 250, 255, 0.92));
        }

        .preview-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .preview-title {
            font-size: 0.96rem;
            font-weight: 700;
        }

        .preview-actions {
            display: flex;
            gap: 10px;
        }

        .preview-actions span {
            width: 28px;
            height: 28px;
            border-radius: 999px;
            background: #f4f8fd;
        }

        .preview-metrics {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 16px;
        }

        .mini-card,
        .mini-panel,
        .mini-chart {
            background: rgba(255, 255, 255, 0.92);
            border-radius: 18px;
            border: 1px solid rgba(213, 225, 240, 0.78);
            box-shadow: 0 10px 22px rgba(133, 160, 193, 0.12);
        }

        .mini-card {
            padding: 16px 15px;
        }

        .mini-card small,
        .mini-panel small,
        .mini-chart small {
            display: block;
            color: #7b8da8;
            font-size: 0.7rem;
            margin-bottom: 6px;
        }

        .mini-card strong,
        .mini-panel strong,
        .mini-chart strong {
            display: block;
            font-size: 1.1rem;
            color: var(--ink);
            letter-spacing: -0.04em;
        }

        .preview-panels {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 14px;
        }

        .mini-panel {
            padding: 18px 16px;
        }

        .mini-appointments {
            display: grid;
            gap: 12px;
            margin-top: 12px;
        }

        .mini-appointment {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.78rem;
            color: var(--ink);
        }

        .mini-time {
            width: 40px;
            color: #5d7595;
            font-weight: 700;
        }

        .mini-avatar {
            width: 22px;
            height: 22px;
            border-radius: 999px;
            background: linear-gradient(135deg, #4ad0d2, #84a7ff);
        }

        .mini-chart {
            padding: 18px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .mini-chart svg {
            width: 100%;
            height: 128px;
            margin-top: 10px;
        }

        .floating-card {
            position: absolute;
            right: 84px;
            bottom: 24px;
            min-width: 250px;
            padding: 20px 22px;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(202, 221, 241, 0.9);
            box-shadow: 0 24px 46px rgba(86, 124, 168, 0.18);
            backdrop-filter: blur(8px);
        }

        .floating-card small {
            display: block;
            color: #7b8da8;
            margin-bottom: 8px;
        }

        .floating-rating {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .floating-emoji {
            width: 52px;
            height: 52px;
            border-radius: 18px;
            display: grid;
            place-items: center;
            background: rgba(24, 184, 190, 0.12);
            color: var(--brand);
            font-size: 1.5rem;
        }

        .floating-score strong {
            display: block;
            font-size: 2rem;
            line-height: 1;
            letter-spacing: -0.06em;
        }

        .floating-score span {
            color: #7b8da8;
            font-size: 0.84rem;
        }

        .quote-card {
            margin-top: auto;
            max-width: 440px;
            padding: 24px 28px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.86);
            border: 1px solid rgba(205, 224, 244, 0.88);
            box-shadow: 0 22px 46px rgba(102, 134, 173, 0.14);
        }

        .quote-mark {
            color: rgba(24, 184, 190, 0.55);
            font-size: 3.4rem;
            line-height: 1;
            margin-bottom: 10px;
        }

        .quote-card p {
            color: #627b9b;
            font-size: 0.98rem;
            line-height: 1.75;
            margin-bottom: 16px;
        }

        .quote-stars {
            color: var(--brand);
            letter-spacing: 0.16em;
            margin-bottom: 14px;
        }

        .quote-author {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.94rem;
            color: var(--ink);
        }

        .quote-author strong {
            font-size: 0.98rem;
        }

        .quote-author span {
            color: #7b8da8;
        }

        .auth-side {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 26px 0 0;
        }

        .auth-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 620px;
            padding: 48px 44px 38px;
            border-radius: 30px;
            background: var(--surface-strong);
            border: 1px solid rgba(210, 226, 245, 0.86);
            box-shadow: 0 30px 60px rgba(91, 127, 166, 0.16);
        }

        .auth-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .auth-title h2 {
            font-size: clamp(2rem, 3vw, 3rem);
            letter-spacing: -0.05em;
            margin-bottom: 10px;
        }

        .auth-title p {
            font-size: 1.02rem;
            color: var(--muted);
        }

        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 16px;
            border-radius: 16px;
            margin-bottom: 18px;
            font-size: 0.95rem;
            line-height: 1.55;
        }

        .alert-error {
            color: #b45309;
            background: #fff7ed;
            border: 1px solid rgba(251, 191, 36, 0.36);
        }

        .alert-success {
            color: #166534;
            background: #f0fdf4;
            border: 1px solid rgba(34, 197, 94, 0.22);
        }

        .field {
            margin-bottom: 22px;
        }

        .field label {
            display: block;
            margin-bottom: 10px;
            font-size: 0.96rem;
            font-weight: 700;
            color: var(--ink);
        }

        .input-shell {
            position: relative;
        }

        .input-icon,
        .input-action {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            color: #8091ad;
        }

        .input-icon {
            left: 18px;
            width: 20px;
            height: 20px;
        }

        .input-action {
            right: 18px;
            width: 22px;
            height: 22px;
            border: 0;
            background: transparent;
            padding: 0;
            cursor: pointer;
        }

        .input-shell input {
            width: 100%;
            height: 62px;
            padding: 0 54px 0 58px;
            border-radius: 18px;
            border: 1px solid #d8e5f2;
            background: #ffffff;
            color: var(--ink);
            font-size: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }

        .input-shell input::placeholder {
            color: #8a9cb6;
        }

        .input-shell input:focus {
            outline: none;
            border-color: rgba(24, 184, 190, 0.72);
            box-shadow: 0 0 0 5px rgba(24, 184, 190, 0.09);
        }

        .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-top: 4px;
            margin-bottom: 26px;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #566f91;
            font-size: 0.98rem;
        }

        .remember input {
            width: 18px;
            height: 18px;
            accent-color: var(--brand);
        }

        .inline-link {
            color: var(--brand);
            font-weight: 700;
            text-decoration: none;
        }

        .inline-link:hover {
            text-decoration: underline;
        }

        .primary-button,
        .social-button {
            width: 100%;
            border-radius: 18px;
            border: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }

        .primary-button {
            height: 60px;
            background: linear-gradient(90deg, var(--brand) 0%, var(--brand-dark) 100%);
            color: white;
            font-size: 1.12rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            box-shadow: 0 20px 34px rgba(24, 184, 190, 0.24);
        }

        .primary-button:hover,
        .social-button:hover {
            transform: translateY(-1px);
        }

        .primary-button .arrow-chip {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.42);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .primary-button svg,
        .social-button svg {
            width: 20px;
            height: 20px;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 18px;
            margin: 28px 0 18px;
            color: #8899b2;
            font-size: 0.96rem;
            text-align: center;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #dce7f2;
        }

        .social-button {
            height: 54px;
            background: #ffffff;
            border: 1px solid #d9e5f2;
            color: var(--ink);
            font-weight: 700;
        }

        .social-button:hover {
            box-shadow: 0 12px 24px rgba(149, 170, 196, 0.16);
        }

        .request-access {
            margin-top: 32px;
            padding-top: 26px;
            border-top: 1px solid #e6eef7;
            text-align: center;
            color: #7086a4;
            font-size: 0.98rem;
        }

        .request-access a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--brand);
            font-weight: 800;
            text-decoration: none;
        }

        .request-access a:hover {
            text-decoration: underline;
        }

        .trust-strip {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 12px;
            padding: 22px 14px 8px;
        }

        .trust-item {
            display: flex;
            align-items: center;
            gap: 14px;
            justify-content: center;
            text-align: left;
            color: var(--ink);
        }

        .trust-icon {
            width: 42px;
            height: 42px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background: rgba(24, 184, 190, 0.08);
            color: var(--brand);
            flex-shrink: 0;
        }

        .trust-icon svg {
            width: 22px;
            height: 22px;
        }

        .trust-copy strong {
            display: block;
            font-size: 0.96rem;
            margin-bottom: 4px;
        }

        .trust-copy span {
            color: #6f86a5;
            font-size: 0.9rem;
        }

        .ornament-tooth {
            position: absolute;
            right: 22px;
            bottom: 10px;
            width: 120px;
            height: 120px;
            color: rgba(144, 193, 238, 0.55);
        }

        .ornament-tooth svg {
            width: 100%;
            height: 100%;
        }

        @media (max-width: 1380px) {
            .preview-board {
                left: 34%;
                width: min(500px, 64vw);
            }
        }

        @media (max-width: 1180px) {
            .login-frame {
                grid-template-columns: 1fr;
                min-height: auto;
            }

            .brand-side {
                padding-bottom: 20px;
            }

            .auth-side {
                padding-top: 0;
            }

            .auth-card {
                max-width: 100%;
            }

            .preview-stage {
                min-height: 320px;
            }

            .preview-board {
                position: relative;
                left: auto;
                top: auto;
                width: min(100%, 720px);
                margin: 12px auto 0;
                transform: none;
            }

            .floating-card {
                right: 18px;
                bottom: 8px;
            }
        }

        @media (max-width: 900px) {
            body {
                padding: 14px;
            }

            .login-shell {
                padding: 18px 18px 12px;
                border-radius: 24px;
            }

            .quote-card,
            .trust-strip {
                display: none;
            }

            .preview-stage {
                min-height: auto;
            }

            .preview-board {
                width: 100%;
            }

            .floating-card {
                display: none;
            }

            .auth-card {
                padding: 34px 24px 26px;
            }

            .form-meta {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 640px) {
            .feature-list,
            .preview-stage {
                display: none;
            }

            .brand-side {
                padding: 10px 8px 0;
            }

            .brand-lockup {
                margin-bottom: 24px;
            }

            .hero {
                margin-bottom: 0;
            }

            .hero p {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-shell">
        <div class="login-frame">
            <section class="brand-side">
                <div class="brand-lockup">
                    <span class="tooth-mark" aria-hidden="true">
                        <svg viewBox="0 0 64 64" fill="none">
                            <path d="M20.4 9.3c-7.2 0-12.2 5.7-12.2 13.4 0 13.7 6.1 30.1 13.4 30.1 4.2 0 4.6-15 10.4-15 5.8 0 6.2 15 10.4 15 7.3 0 13.4-16.4 13.4-30.1 0-7.7-5-13.4-12.2-13.4-4 0-7.3 1.4-10.1 4.1-2.8-2.7-6.1-4.1-10.1-4.1Z" stroke="currentColor" stroke-width="3.3" stroke-linejoin="round"/>
                            <path d="M25.5 14.3c2.2 0 4.3.6 6.5 2.1 2.3-1.5 4.3-2.1 6.5-2.1" stroke="currentColor" stroke-width="3.3" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <div class="brand-name">Dentistry</div>
                </div>

                <span class="kicker">CRM odontológico</span>

                <div class="hero">
                    <h1>
                        Gerencie pacientes,
                        agenda e relacionamento
                        <span class="accent">em um só lugar</span>
                    </h1>
                    <p>
                        O Dentistry ajuda clínicas odontológicas a organizar processos,
                        encantar pacientes e crescer com eficiência.
                    </p>
                </div>

                <div class="feature-list">
                    <article class="feature-item">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <path d="M16 20h5v-2.2a3 3 0 0 0-5.2-2.1M16 20H8m8 0v-1.2a5 5 0 0 0-8 0V20M8 20H3v-2.2a3 3 0 0 1 5.2-2.1M14.5 7.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm6 2a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm-13 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="feature-copy">
                            <h3>Gestão completa de pacientes</h3>
                            <p>Histórico, anamnese, documentos e acompanhamento centralizados em um só fluxo.</p>
                        </div>
                    </article>

                    <article class="feature-item">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <path d="M7 3.5v4M17 3.5v4M4 9.5h16M5.5 6h13A1.5 1.5 0 0 1 20 7.5v11A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6Z" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="feature-copy">
                            <h3>Agenda inteligente</h3>
                            <p>Visualize a rotina da clínica, evite conflitos e mantenha confirmações em dia.</p>
                        </div>
                    </article>

                    <article class="feature-item">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <path d="M4 18.5h16M6.5 15l3.4-3.4 2.7 2.7 5-5" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M16.8 6.3H19v2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="feature-copy">
                            <h3>Relatórios e insights</h3>
                            <p>Acompanhe indicadores, oportunidades e resultados com uma leitura rápida do negócio.</p>
                        </div>
                    </article>
                </div>

                <div class="preview-stage" aria-hidden="true">
                    <div class="dot-grid"></div>

                    <div class="preview-board">
                        <div class="preview-layout">
                            <aside class="preview-nav">
                                <span class="tooth-mark">
                                    <svg viewBox="0 0 64 64" fill="none">
                                        <path d="M20.4 9.3c-7.2 0-12.2 5.7-12.2 13.4 0 13.7 6.1 30.1 13.4 30.1 4.2 0 4.6-15 10.4-15 5.8 0 6.2 15 10.4 15 7.3 0 13.4-16.4 13.4-30.1 0-7.7-5-13.4-12.2-13.4-4 0-7.3 1.4-10.1 4.1-2.8-2.7-6.1-4.1-10.1-4.1Z" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <ul>
                                    <li><span class="preview-dot"></span> Painel</li>
                                    <li><span class="preview-dot"></span> Agenda</li>
                                    <li><span class="preview-dot"></span> Pacientes</li>
                                    <li><span class="preview-dot"></span> Financeiro</li>
                                </ul>
                            </aside>

                            <div class="preview-content">
                                <div class="preview-top">
                                    <div class="preview-title">Resumo da clínica</div>
                                    <div class="preview-actions">
                                        <span></span>
                                        <span></span>
                                    </div>
                                </div>

                                <div class="preview-metrics">
                                    <div class="mini-card">
                                        <small>Pacientes ativos</small>
                                        <strong>1.248</strong>
                                    </div>
                                    <div class="mini-card">
                                        <small>Consultas hoje</small>
                                        <strong>28</strong>
                                    </div>
                                    <div class="mini-card">
                                        <small>Faturamento</small>
                                        <strong>R$ 45,7k</strong>
                                    </div>
                                </div>

                                <div class="preview-panels">
                                    <div class="mini-panel">
                                        <small>Próximas consultas</small>
                                        <div class="mini-appointments">
                                            <div class="mini-appointment">
                                                <span class="mini-time">09:00</span>
                                                <span class="mini-avatar"></span>
                                                <span>Juliana Martins</span>
                                            </div>
                                            <div class="mini-appointment">
                                                <span class="mini-time">10:00</span>
                                                <span class="mini-avatar"></span>
                                                <span>Carlos Eduardo</span>
                                            </div>
                                            <div class="mini-appointment">
                                                <span class="mini-time">11:30</span>
                                                <span class="mini-avatar"></span>
                                                <span>Ana Beatriz</span>
                                            </div>
                                            <div class="mini-appointment">
                                                <span class="mini-time">14:00</span>
                                                <span class="mini-avatar"></span>
                                                <span>Rodrigo Almeida</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mini-chart">
                                        <div>
                                            <small>Receita mensal</small>
                                            <strong>50k</strong>
                                        </div>
                                        <svg viewBox="0 0 180 120" fill="none">
                                            <defs>
                                                <linearGradient id="lineFill" x1="0" y1="0" x2="0" y2="1">
                                                    <stop offset="0%" stop-color="#77d6df" stop-opacity="0.5"/>
                                                    <stop offset="100%" stop-color="#77d6df" stop-opacity="0"/>
                                                </linearGradient>
                                            </defs>
                                            <path d="M12 99C32 82 42 64 60 59C78 54 92 29 110 26C128 23 138 50 154 42C164 36 170 24 172 20V108H12V99Z" fill="url(#lineFill)"/>
                                            <path d="M12 99C32 82 42 64 60 59C78 54 92 29 110 26C128 23 138 50 154 42C164 36 170 24 172 20" stroke="#18b8be" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="floating-card">
                        <small>Satisfação dos pacientes</small>
                        <div class="floating-rating">
                            <div class="floating-emoji">☺</div>
                            <div class="floating-score">
                                <strong>4,9/5</strong>
                                <span>Baseado em 512 avaliações</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="quote-card">
                    <div class="quote-mark">“</div>
                    <p>
                        O Dentistry transformou a gestão da nossa clínica.
                        Mais organização, mais tempo e pacientes mais felizes.
                    </p>
                    <div class="quote-stars">★★★★★</div>
                    <div class="quote-author">
                        <strong>Dra. Fernanda Lima</strong>
                        <span>Clínica Sorriso</span>
                    </div>
                </div>
            </section>

            <section class="auth-side">
                <div class="auth-card">
                    <div class="auth-title">
                        <h2>Bem-vindo de volta</h2>
                        <p>Faça login para acessar o sistema Dentistry</p>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-error">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 8v5M12 17h.01" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M10.3 3.7 2.7 17a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3L13.7 3.7a2 2 0 0 0-3.4 0Z" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}">
                        @csrf

                        <div class="field">
                            <label for="email">E-mail</label>
                            <div class="input-shell">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 7.5 12 14l9-6.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M4.5 5h15A1.5 1.5 0 0 1 21 6.5v11a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5v-11A1.5 1.5 0 0 1 4.5 5Z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="seu@email.com"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="field">
                            <label for="password">Senha</label>
                            <div class="input-shell">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M7 10V7.5a5 5 0 0 1 10 0V10" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M5.5 10h13A1.5 1.5 0 0 1 20 11.5v7a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-7A1.5 1.5 0 0 1 5.5 10Z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="••••••••"
                                    autocomplete="current-password"
                                    required
                                >
                                <button type="button" class="input-action" onclick="togglePassword()" aria-label="Mostrar ou ocultar senha">
                                    <svg id="eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke-linecap="round" stroke-linejoin="round"/>
                                        <circle cx="12" cy="12" r="3" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-meta">
                            <label class="remember" for="remember">
                                <input type="checkbox" id="remember" name="remember">
                                <span>Lembrar-me</span>
                            </label>

                            <a href="#" class="inline-link">Esqueci minha senha</a>
                        </div>

                        <button type="submit" class="primary-button">
                            <span>Entrar</span>
                            <span class="arrow-chip" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </button>
                    </form>

                    <div class="divider">ou continue com</div>

                    <button type="button" class="social-button" onclick="alert('Funcionalidade em desenvolvimento')">
                        <svg viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09Z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23Z"/>
                            <path fill="#FBBC05" d="M5.84 14.09a6.9 6.9 0 0 1 0-4.18V7.07H2.18A11 11 0 0 0 1 12c0 1.78.43 3.45 1.18 4.93l3.66-2.84Z"/>
                            <path fill="#EA4335" d="M12 5.38c1.77 0 3.35.61 4.6 1.8l3.45-3.45C17.45 1.48 14.97.5 12 .5 7.7.5 3.99 2.97 2.18 6.57l3.66 2.84c.87-2.61 3.3-4.03 6.16-4.03Z"/>
                        </svg>
                        <span>Continuar com Google</span>
                    </button>

                    <div class="request-access">
                        Ainda não tem acesso?
                        <a href="#">
                            Solicitar acesso
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </section>
        </div>

        <div class="trust-strip" aria-hidden="true">
            <div class="trust-item">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12 3 5 6v5c0 5 3.1 8.8 7 10 3.9-1.2 7-5 7-10V6l-7-3Z" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="trust-copy">
                    <strong>Seus dados estão seguros</strong>
                    <span>Criptografia e backups diários</span>
                </div>
            </div>

            <div class="trust-item">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M7 18h8a4 4 0 1 0-.5-8A5 5 0 1 0 6 13.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="trust-copy">
                    <strong>Sistema 100% em nuvem</strong>
                    <span>Acesse de onde estiver, quando quiser</span>
                </div>
            </div>

            <div class="trust-item">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 10V8a6 6 0 1 1 12 0v2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M6 14v1a3 3 0 0 0 3 3h2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M18 14v2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M18 16a2 2 0 1 1-2 2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="trust-copy">
                    <strong>Suporte humano especializado</strong>
                    <span>Estamos aqui para ajudar sua clínica</span>
                </div>
            </div>
        </div>

        <div class="ornament-tooth" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none">
                <path d="M20.4 9.3c-7.2 0-12.2 5.7-12.2 13.4 0 13.7 6.1 30.1 13.4 30.1 4.2 0 4.6-15 10.4-15 5.8 0 6.2 15 10.4 15 7.3 0 13.4-16.4 13.4-30.1 0-7.7-5-13.4-12.2-13.4-4 0-7.3 1.4-10.1 4.1-2.8-2.7-6.1-4.1-10.1-4.1Z" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M25.5 14.3c2.2 0 4.3.6 6.5 2.1 2.3-1.5 4.3-2.1 6.5-2.1" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
            </svg>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = '<path d="m3 3 18 18" stroke-linecap="round" stroke-linejoin="round"/><path d="M10.6 10.7A3 3 0 0 0 12 15a3 3 0 0 0 3.3-1.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M9.9 5.1A10.9 10.9 0 0 1 12 5c6 0 9.5 7 9.5 7a16.6 16.6 0 0 1-3.1 3.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.3 6.5C4.1 8 2.5 12 2.5 12s3.5 6 9.5 6c1 0 2-.2 2.9-.4" stroke-linecap="round" stroke-linejoin="round"/>';
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = '<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke-linecap="round" stroke-linejoin="round"/>';
            }
        }
    </script>
</body>
</html>
