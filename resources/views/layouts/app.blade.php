<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f0f1a">
    <script>document.documentElement.classList.add('js-loaded');</script>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@hasSection('page-title'){{ trim(preg_replace('/\s+/', ' ', strip_tags($__env->yieldContent('page-title')))) }} · @endif{{ config('app.name', 'Controle Financeiro') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== Design tokens =====
           Primitivas em canais RGB (para transparência): rgba(var(--rgb-receita), .25)
           Semânticas por papel: --cor-receita, --cor-texto-suave, --borda-suave...
           Ao criar estilos novos, use estas variáveis em vez de cores fixas. */
        :root {
            /* Canais RGB */
            --rgb-branco: 255, 255, 255;
            --rgb-preto: 0, 0, 0;
            --rgb-receita: 0, 255, 136;
            --rgb-despesa: 255, 71, 87;
            --rgb-destaque: 55, 66, 250;
            --rgb-atencao: 255, 193, 7;
            --rgb-roxo: 111, 66, 193;
            --rgb-ouro: 255, 215, 0;
            --rgb-fundo: 15, 15, 26;
            --rgb-fundo-profundo: 10, 10, 20;
            --rgb-fundo-abissal: 8, 8, 18;
            --rgb-superficie: 20, 20, 35;
            --rgb-superficie-foco: 25, 25, 45;
            --rgb-superficie-elevada: 30, 30, 50;
            --rgb-superficie-35: 35, 35, 55;
            --rgb-superficie-alta: 40, 40, 60;
            --rgb-superficie-40: 40, 40, 65;
            --rgb-superficie-hover: 60, 60, 80;
            --rgb-superficie-60: 60, 60, 90;

            /* Marca e significado financeiro */
            --cor-receita: #00ff88;
            --cor-receita-escura: #00cc6a;
            --cor-sobre-receita: #0d2818;   /* texto sobre fundo verde */
            --cor-despesa: #ff4757;
            --cor-despesa-escura: #ff3344;
            --cor-perigo: #d62839;          /* botões destrutivos (texto branco 5:1) */
            --cor-perigo-escura: #c81e2e;
            --cor-atencao: #ffc107;
            --cor-destaque: #3742fa;        /* azul: bordas e fundos (não usar como texto) */
            --cor-destaque-texto: #8c94ff;  /* azul legível como texto/ícone (6,8:1) */
            --cor-destaque-suave: #8f97ff;
            --cor-destaque-claro: #a5b4fc;
            --cor-destaque-palido: #c9d1ff;
            --cor-roxo-texto: #a97bf0;

            /* Fundos */
            --cor-fundo: #0f0f1a;
            --cor-fundo-2: #1a1a2e;
            --cor-fundo-3: #0d1421;

            /* Texto (do mais forte ao mais fraco) */
            --cor-texto-forte: #fff;
            --cor-texto: #e4e4e4;
            --cor-texto-neutro: #ccc;
            --cor-texto-label: #aaa;
            --cor-texto-suave: #999;
            --cor-placeholder: #9a9ab0;
            --cor-texto-apagado: #8b8b98;   /* 5,5:1 sobre os cards (antes #6b6b78, 3,5:1) */
            --cor-texto-inativo: #8b8b98;   /* itens inativos da navegação (antes #555, 2,5:1) */

            /* Bordas */
            --borda-suave: rgba(var(--rgb-branco), 0.08);
            --borda-media: rgba(var(--rgb-branco), 0.15);
            --borda-forte: rgba(var(--rgb-branco), 0.2);

            /* Tipografia */
            --fonte-base: 'IBM Plex Sans', system-ui, sans-serif;
            --fs-xs: 0.75rem;
            --fs-sm: 0.85rem;
            --fs-md: 1rem;
            --fs-lg: 1.25rem;

            /* Raios */
            --raio-sm: 8px;
            --raio-md: 12px;
            --raio-lg: 15px;
        }

        *, *::before, *::after {
            -webkit-tap-highlight-color: transparent;
            box-sizing: border-box;
        }
        .card, .btn, .nav-link, .form-control, .form-select,
        .sidebar, .main-content, .bottom-nav-item {
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.15s ease;
        }
        button, a, .btn, .nav-link, label, .categoria-pill {
            touch-action: manipulation;
        }
        @media (hover: none) {
            .card:hover {
                transform: none !important;
                box-shadow: none !important;
            }
        }
        body {
            font-family: 'IBM Plex Sans', system-ui, sans-serif;
            background: linear-gradient(135deg, var(--cor-fundo) 0%, var(--cor-fundo-2) 50%, var(--cor-fundo-3) 100%);
            min-height: 100vh;
            color: var(--cor-texto);
        }

        /* Layout com Sidebar */
        .app-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: rgba(var(--rgb-fundo-profundo),0.95);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(var(--rgb-branco),0.08);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, width 0.3s ease;
        }
        .sidebar.collapsed {
            width: 70px;
        }
        .sidebar.collapsed .nav-text,
        .sidebar.collapsed .sidebar-header span,
        .sidebar.collapsed .sidebar-footer small {
            display: none;
        }
        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 12px;
        }
        .sidebar.collapsed .nav-link i {
            margin-right: 0;
            font-size: 1.2rem;
        }
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        .sidebar:not(.hidden) {
            opacity: 1 !important;
        }
        .sidebar.hidden ~ .main-content {
            margin-left: 0;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(var(--rgb-branco),0.08);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-header i {
            font-size: 1.5rem;
            color: var(--cor-receita);
        }
        .sidebar-header span {
            font-weight: 600;
            font-size: 1.1rem;
            white-space: nowrap;
        }
        .btn-hide-sidebar {
            background: transparent;
            border: none;
            color: var(--cor-texto-suave);
            cursor: pointer;
            padding: 5px 8px;
            border-radius: 5px;
            transition: background-color 0.2s ease, color 0.2s ease;
            margin-left: auto;
        }
        .btn-hide-sidebar:hover {
            background: rgba(var(--rgb-branco),0.1);
            color: var(--cor-texto-forte);
        }
        .sidebar.collapsed .btn-hide-sidebar {
            display: none;
        }

        .sidebar-nav {
            flex: 1;
            padding: 15px 0;
            overflow-y: auto;
        }
        .sidebar-nav .nav-section {
            padding: 10px 20px 5px;
            font-size: var(--fs-xs);
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--cor-texto-suave);
        }
        .sidebar.collapsed .nav-section {
            display: none;
        }
        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--cor-texto-label);
            text-decoration: none;
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
            border-left: 3px solid transparent;
        }
        .sidebar-nav .nav-link:hover {
            background: rgba(var(--rgb-destaque),0.15);
            color: var(--cor-texto-forte);
            border-left-color: rgba(var(--rgb-destaque),0.5);
        }
        .sidebar-nav .nav-link.active {
            background: rgba(var(--rgb-receita),0.1);
            color: var(--cor-receita);
            border-left-color: var(--cor-receita);
        }
        .sidebar-nav .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }
        .sidebar-nav .nav-text {
            white-space: nowrap;
        }
        .sidebar-nav .nav-badge {
            margin-left: auto;
            background: rgba(var(--rgb-despesa),0.2);
            color: var(--cor-despesa);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
        }

        .sidebar-footer {
            padding: 15px 20px;
            border-top: 1px solid rgba(var(--rgb-branco),0.08);
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            transition: margin-left 0.3s ease;
        }
        .sidebar.collapsed ~ .main-content {
            margin-left: 70px;
        }

        /* Top Bar */
        .topbar {
            background: rgba(var(--rgb-fundo-profundo),0.8);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(var(--rgb-branco),0.08);
            padding: 12px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-toggle-sidebar {
            background: transparent;
            border: none;
            color: var(--cor-texto-label);
            font-size: 1.3rem;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 5px;
            transition: background-color 0.2s ease, color 0.2s ease;
            position: relative;
        }
        .btn-toggle-sidebar:hover {
            background: rgba(var(--rgb-branco),0.1);
            color: var(--cor-texto-forte);
        }
        .btn-toggle-sidebar.highlight {
            color: var(--cor-receita);
        }
        .btn-toggle-sidebar.highlight::after {
            content: '';
            position: absolute;
            top: 4px;
            right: 4px;
            width: 6px;
            height: 6px;
            background: var(--cor-receita);
            border-radius: 50%;
            pointer-events: none;
        }

        /* Content Area */
        .content-area {
            padding: 25px;
            overscroll-behavior: contain;
        }

        /* Mobile */
        @media (max-width: 991px) {
            .sidebar {
                transform: translateX(-100%);
                width: 260px !important;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .sidebar.collapsed {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0 !important;
            }
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(var(--rgb-preto),0.5);
                z-index: 1055;
            }
            .sidebar-overlay.show {
                display: block;
            }
            .sidebar {
                z-index: 1060 !important;
            }
            .bottom-nav {
                display: flex;
            }
            .content-area {
                padding-bottom: calc(72px + env(safe-area-inset-bottom, 0px));
            }
        }

        /* Responsividade Mobile */
        @media (max-width: 767px) {
            .content-area {
                padding: 15px 10px;
                padding-bottom: calc(72px + env(safe-area-inset-bottom, 0px));
            }
            .topbar {
                padding: 10px 15px;
            }
            .card-body {
                padding: 12px;
            }
            .card-title {
                font-size: 1.3rem;
            }
            .card-subtitle {
                font-size: 0.75rem;
            }
            .table {
                font-size: 0.85rem;
            }
            .table td, .table th {
                padding: 8px 6px;
            }
            .btn-sm {
                padding: 4px 8px;
                font-size: 0.8rem;
            }
            .modal-dialog {
                margin: 10px;
            }
            .modal-body {
                padding: 15px;
            }
            /* Cards de resumo em 2 colunas no mobile */
            .row > [class*="col-md-3"] {
                flex: 0 0 50%;
                max-width: 50%;
                padding: 5px;
            }
            /* Graficos em coluna unica no mobile */
            .chart-card {
                margin-bottom: 10px;
            }
            .row > .col-md-4 {
                padding: 5px;
            }
            /* Tabelas com scroll horizontal */
            .table-responsive {
                font-size: 0.8rem;
            }
            /* Ajuste modal de multiplas despesas */
            #modalMultiplasDespesas .col-5,
            #modalMultiplasDespesas .col-3,
            #modalMultiplasDespesas .col-1 {
                flex: 0 0 100%;
                max-width: 100%;
                margin-bottom: 8px;
            }
            #modalMultiplasDespesas .despesa-item {
                border-bottom: 1px solid rgba(var(--rgb-branco),0.1);
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            /* Botoes do topbar */
            .topbar-right .btn {
                padding: 6px 10px;
            }
            /* Progress bar */
            .progress {
                height: 6px !important;
            }
            /* Remove scroll aninhado em listas recorrentes */
            .card-body-scroll {
                max-height: none !important;
                overflow-y: visible !important;
            }
        }

        @media (max-width: 480px) {
            /* Cards em coluna unica em telas muito pequenas */
            .row > [class*="col-md-3"] {
                flex: 0 0 100%;
                max-width: 100%;
            }
            .card-title {
                font-size: 1.1rem;
            }
            .topbar-right .btn span {
                display: none;
            }
            /* Esconder texto dos botoes, manter icones */
            .card-body .btn-sm {
                padding: 6px 10px;
            }
            .card-body .btn-sm i + span,
            .card-body .btn-sm span:not(:only-child) {
                display: none;
            }
            /* Pills de categoria mais compactas em telas pequenas */
            .categoria-pill {
                padding: 5px 7px !important;
                font-size: var(--fs-xs) !important;
            }
            .categoria-pill i:first-child {
                font-size: 12px !important;
            }
        }

        /* iOS input zoom prevention */
        @media (max-width: 991px) {
            input[type="text"],
            input[type="number"],
            input[type="date"],
            input[type="email"],
            input[type="password"],
            input[type="tel"],
            select,
            textarea {
                font-size: 16px !important;
            }
        }

        /* Bottom Navigation (mobile) */
        .bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(var(--rgb-fundo-abissal),0.98);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(var(--rgb-branco),0.1);
            z-index: 1050;
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }
        .bottom-nav-inner {
            display: flex;
            align-items: stretch;
            height: 56px;
        }
        .bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
            padding: 6px 2px;
            color: var(--cor-texto-inativo);
            text-decoration: none;
            font-size: var(--fs-xs);
            letter-spacing: 0.02em;
            gap: 3px;
            transition: color 0.2s;
            cursor: pointer;
            border: none;
            background: transparent;
            min-height: 44px;
        }
        .bottom-nav-item i {
            font-size: 1.2rem;
            line-height: 1;
        }
        .bottom-nav-item span {
            line-height: 1;
            white-space: nowrap;
        }
        .bottom-nav-item.active {
            color: var(--cor-receita);
        }
        .bottom-nav-item:active {
            opacity: 0.6;
        }

        /* Cards e outros estilos existentes */
        .card {
            background: rgba(var(--rgb-fundo),0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(var(--rgb-branco),0.08);
            border-radius: 15px;
            overflow: hidden;
        }
        .card:hover {
            border-color: rgba(var(--rgb-branco),0.2);
            transform: translateY(-2px);
            box-shadow: 0 10px 40px rgba(var(--rgb-preto),0.3);
        }
        .card-receita { border-left: 4px solid var(--cor-receita); }
        .card-despesa { border-left: 4px solid var(--cor-despesa); }
        .card-saldo { border-left: 4px solid var(--cor-destaque); }
        .card-header {
            background: rgba(var(--rgb-superficie),0.9) !important;
            border-bottom: 1px solid rgba(var(--rgb-branco),0.08);
            color: var(--cor-texto-forte) !important;
        }
        .card-header.bg-success { background: linear-gradient(135deg, rgba(var(--rgb-receita),0.25), rgba(var(--rgb-fundo),0.9)) !important; color: var(--cor-texto-forte) !important; }
        .card-header.bg-danger { background: linear-gradient(135deg, rgba(var(--rgb-despesa),0.25), rgba(var(--rgb-fundo),0.9)) !important; color: var(--cor-texto-forte) !important; }
        .card-header.bg-warning { background: linear-gradient(135deg, rgba(var(--rgb-atencao),0.25), rgba(var(--rgb-fundo),0.9)) !important; color: var(--cor-texto-forte) !important; }
        .card-header.bg-info { background: linear-gradient(135deg, rgba(var(--rgb-destaque),0.25), rgba(var(--rgb-fundo),0.9)) !important; color: var(--cor-texto-forte) !important; }
        .card-header.bg-primary { background: linear-gradient(135deg, rgba(var(--rgb-destaque),0.25), rgba(var(--rgb-fundo),0.9)) !important; color: var(--cor-texto-forte) !important; }
        .card-header.bg-light { background: rgba(var(--rgb-superficie),0.9) !important; color: var(--cor-texto-forte) !important; }
        .table { color: var(--cor-texto-forte); background: transparent; --bs-table-bg: transparent; }
        .table-hover tbody tr:hover { background: rgba(var(--rgb-superficie-hover),0.5); }
        .table thead { background: rgba(var(--rgb-superficie-alta),0.8) !important; border-bottom: 1px solid rgba(var(--rgb-branco),0.15); }
        .table thead th { background: transparent !important; color: var(--cor-texto-forte); border: none; font-weight: 500; }
        .table td, .table th { background: transparent !important; border-color: rgba(var(--rgb-branco),0.08); color: var(--cor-texto-forte); }
        .table tbody tr { background: rgba(var(--rgb-superficie-elevada),0.4); }
        .table tbody tr:nth-child(even) { background: rgba(var(--rgb-superficie-35),0.5); }
        .valor-positivo { color: var(--cor-receita) !important; font-weight: 600; text-shadow: 0 0 20px rgba(var(--rgb-receita),0.3); }
        .valor-negativo { color: var(--cor-despesa) !important; font-weight: 600; text-shadow: 0 0 20px rgba(var(--rgb-despesa),0.3); }
        .valor-atencao { color: var(--cor-atencao) !important; font-weight: 600; }
        .border-atencao { border-left: 4px solid var(--cor-atencao) !important; }
        .btn-success { background: linear-gradient(135deg, var(--cor-receita), var(--cor-receita-escura)); border: none; color: var(--cor-sobre-receita) !important; font-weight: 600; }
        .btn-success:hover { background: linear-gradient(135deg, var(--cor-receita-escura), var(--cor-receita)); color: var(--cor-sobre-receita) !important; }
        .btn-danger { background: linear-gradient(135deg, var(--cor-perigo), var(--cor-perigo-escura)); border: none; color: var(--cor-texto-forte); }
        .btn-danger:hover { background: linear-gradient(135deg, var(--cor-perigo-escura), var(--cor-perigo)); color: var(--cor-texto-forte); }
        .btn-outline-success { border-color: var(--cor-receita); color: var(--cor-receita); }
        .btn-outline-success:hover { background: var(--cor-receita); color: var(--cor-fundo-2); }
        .btn-outline-danger { border-color: var(--cor-despesa); color: var(--cor-despesa); }
        .btn-outline-danger:hover { background: var(--cor-perigo); border-color: var(--cor-perigo); color: var(--cor-texto-forte); }
        .btn-outline-warning { border-color: var(--cor-atencao); color: var(--cor-atencao); }
        .btn-outline-warning:hover { background: var(--cor-atencao); color: var(--cor-fundo-2); }
        .btn:hover {
            filter: brightness(1.1);
        }
        .btn:active {
            transform: scale(0.97) !important;
            transition: transform 0.08s ease !important;
        }
        .btn-icon {
            min-width: 32px;
            min-height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 8px !important;
        }
        .progress { background: rgba(var(--rgb-superficie),0.8); border-radius: 10px; overflow: hidden; }
        .progress-bar.bg-success { background: linear-gradient(90deg, var(--cor-receita), var(--cor-receita-escura)) !important; }
        .progress-bar.bg-danger { background: linear-gradient(90deg, var(--cor-despesa), var(--cor-despesa-escura)) !important; }
        .modal-content {
            background: rgba(var(--rgb-fundo),0.98);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(var(--rgb-branco),0.08);
            border-radius: 15px;
        }
        .modal-header { border-bottom: 1px solid rgba(var(--rgb-branco),0.08); }
        .modal-footer { border-top: 1px solid rgba(var(--rgb-branco),0.08); }
        .form-control, .form-select {
            background: rgba(var(--rgb-superficie),0.8);
            border: 1px solid rgba(var(--rgb-branco),0.08);
            color: var(--cor-texto);
        }
        .form-control:focus, .form-select:focus {
            background: rgba(var(--rgb-superficie-foco),0.9);
            border-color: var(--cor-receita);
            color: var(--cor-texto-forte);
            box-shadow: 0 0 0 0.2rem rgba(var(--rgb-receita),0.25);
        }
        .form-label { color: var(--cor-texto-label); }

        /* ===== Acessibilidade: contraste e foco ===== */
        /* Placeholder: o Bootstrap usa cinza-escuro pensado para fundo claro (~1,2:1 aqui). */
        .form-control::placeholder { color: var(--cor-placeholder); opacity: 1; }

        /* Foco visível só na navegação por teclado (o glow azul 25% do Bootstrap some no fundo escuro). */
        a:focus-visible, button:focus-visible, .btn:focus-visible, .nav-link:focus-visible,
        .btn-close:focus-visible, .form-check-input:focus-visible, .dropdown-item:focus-visible,
        .bottom-nav-item:focus-visible, .categoria-pill:focus-visible, [tabindex]:focus-visible {
            outline: 2px solid var(--cor-receita) !important;
            outline-offset: 2px;
            box-shadow: none !important;
        }
        .form-control:focus-visible, .form-select:focus-visible {
            box-shadow: 0 0 0 3px rgba(var(--rgb-receita),0.55);
        }

        /* Cabeçalhos de modal coloridos: mesmo tratamento escuro dos card-header,
           para o título branco não ficar sobre amarelo/ciano (1,6:1 e 2,0:1). */
        .modal-header.bg-success { background: linear-gradient(135deg, rgba(var(--rgb-receita),0.25), rgba(var(--rgb-fundo),0.95)) !important; }
        .modal-header.bg-danger  { background: linear-gradient(135deg, rgba(var(--rgb-despesa),0.30), rgba(var(--rgb-fundo),0.95)) !important; }
        .modal-header.bg-warning { background: linear-gradient(135deg, rgba(var(--rgb-atencao),0.25), rgba(var(--rgb-fundo),0.95)) !important; }
        .modal-header.bg-info,
        .modal-header.bg-primary { background: linear-gradient(135deg, rgba(var(--rgb-destaque),0.35), rgba(var(--rgb-fundo),0.95)) !important; }
        .modal-header[class*="bg-"], .modal-header[class*="bg-"] .modal-title { color: var(--cor-texto-forte) !important; }
        .badge.bg-info { color: var(--cor-fundo) !important; }
        /* Botões de fundo claro (ciano/amarelo) precisam de texto escuro: branco fica em 2,0:1 e 1,6:1. */
        .btn-info, .btn-info:hover, .btn-info:focus, .btn-info:active,
        .btn-warning, .btn-warning:hover, .btn-warning:focus, .btn-warning:active { color: var(--cor-fundo) !important; }

        /* Azul de texto/ícone: var(--cor-destaque) tem 2,9:1 sobre o fundo; esta variante clara tem 6,8:1. */
        .text-azul { color: var(--cor-destaque-texto) !important; }
        /* Quem pede menos movimento no sistema não recebe animações nem transições. */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }

        /* Telas de toque: alvos de pelo menos 44px (no mouse os botões continuam compactos). */
        @media (pointer: coarse) {
            .btn, .form-control, .form-select, .page-link, .dropdown-item { min-height: 44px; }
            .btn-icon, .btn-close { min-width: 44px; min-height: 44px; }
            .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.25rem; }
        }

        /* Utilitários (substituem estilos inline repetidos) */
        .visivel { opacity: 1 !important; }   /* cards fora de .row: a animação de entrada não os revela */
        .cursor-pointer { cursor: pointer; }
        .fundo-sutil { background: rgba(var(--rgb-branco), 0.05); }
        .fs-compacto { font-size: var(--fs-sm) !important; }
        .prefixo-campo { background: rgba(var(--rgb-superficie), 0.8); color: var(--cor-texto-label); border-color: var(--borda-suave); }
        .confirmar-item { color: var(--cor-texto-forte); font-weight: 600; word-break: break-word; }
        .btn .spinner-border-sm { width: 0.9em; height: 0.9em; border-width: 0.15em; vertical-align: -0.1em; }
        .btn:disabled { cursor: progress; }

        /* Título da página: h1 semântico com o tamanho visual de antes; aparece também no celular. */
        .topbar-title {
            font-size: 1.25rem;
            font-weight: 500;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        @media (max-width: 767px) { .topbar-title { font-size: 1.05rem; } }
        .topbar-left { min-width: 0; }
        .alert-success {
            background: rgba(var(--rgb-receita),0.1);
            border: 1px solid rgba(var(--rgb-receita),0.3);
            color: var(--cor-receita);
        }
        .alert-danger {
            background: rgba(var(--rgb-despesa),0.1);
            border: 1px solid rgba(var(--rgb-despesa),0.3);
            color: var(--cor-despesa);
        }
        .badge.bg-light { background: rgba(var(--rgb-superficie-elevada),0.8) !important; }
        .badge.bg-dark { background: rgba(var(--rgb-fundo-profundo),0.8) !important; }
        .badge.bg-success { background: rgba(var(--rgb-receita),0.2) !important; color: var(--cor-receita); }
        .text-muted { color: var(--cor-texto-suave) !important; }
        .bg-light { background: rgba(var(--rgb-superficie),0.8) !important; }
        .sticky-top.bg-white { background: rgba(var(--rgb-fundo),0.95) !important; }
        .table-secondary { background: rgba(var(--rgb-superficie),0.5) !important; }
        .btn-group .btn-outline-secondary {
            border-color: rgba(var(--rgb-branco),0.2);
            color: var(--cor-texto-label);
        }
        .btn-group .btn-check:checked + .btn-outline-secondary {
            background: rgba(var(--rgb-superficie-elevada),0.9);
            color: var(--cor-texto-forte);
            border-color: rgba(var(--rgb-branco),0.2);
        }
        .alert-info {
            background: rgba(var(--rgb-destaque),0.1);
            border: 1px solid rgba(var(--rgb-destaque),0.3);
            color: var(--cor-destaque-claro);
        }

        /* Paginacao */
        .pagination { margin-bottom: 0; }
        .pagination .page-link {
            background: rgba(var(--rgb-superficie),0.8);
            border-color: rgba(var(--rgb-branco),0.1);
            color: var(--cor-texto);
        }
        .pagination .page-link:hover {
            background: rgba(var(--rgb-destaque),0.3);
            border-color: rgba(var(--rgb-destaque),0.5);
            color: var(--cor-texto-forte);
        }
        .pagination .page-item.active .page-link {
            background: rgba(var(--rgb-destaque),0.6);
            border-color: rgba(var(--rgb-destaque),0.8);
        }
        .pagination .page-item.disabled .page-link {
            background: rgba(var(--rgb-superficie),0.5);
            color: var(--cor-texto-suave);
        }

        /* Animacoes iniciais — somente quando JS carregou */
        .js-loaded .card,
        .js-loaded .alert { opacity: 0; }
        .js-loaded .topbar { opacity: 0; transform: translateY(-20px); }
        /* Sidebar: animação de entrada só no desktop; mobile usa CSS + .show */
        @media (min-width: 992px) {
            .js-loaded .sidebar { opacity: 0; }
        }

        /* Efeito glow nos cards */
        .glow-green { box-shadow: 0 0 30px rgba(var(--rgb-receita),0.1); }
        .glow-red { box-shadow: 0 0 30px rgba(var(--rgb-despesa),0.1); }
        .glow-blue { box-shadow: 0 0 30px rgba(var(--rgb-destaque),0.1); }
        .glow-purple { box-shadow: 0 0 30px rgba(var(--rgb-roxo),0.1); }

        /* Scrollbar personalizada */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: rgba(var(--rgb-fundo),0.8); }
        ::-webkit-scrollbar-thumb { background: rgba(var(--rgb-superficie-40),0.8); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(var(--rgb-superficie-60),0.8); }

        /* Validacao de formularios */
        .form-control.is-invalid, .form-select.is-invalid {
            border-color: var(--cor-despesa) !important;
            background-image: none;
            box-shadow: 0 0 0 0.2rem rgba(var(--rgb-despesa),0.25);
        }
        .form-control.is-valid, .form-select.is-valid {
            border-color: var(--cor-receita) !important;
            background-image: none;
            box-shadow: 0 0 0 0.2rem rgba(var(--rgb-receita),0.15);
        }
        .invalid-feedback {
            color: var(--cor-despesa);
            font-size: 0.8rem;
            margin-top: 4px;
            display: block;
        }
        .valid-feedback {
            color: var(--cor-receita);
            font-size: 0.8rem;
            margin-top: 4px;
        }
        .form-control.is-invalid ~ .invalid-feedback,
        .form-select.is-invalid ~ .invalid-feedback {
            display: block;
        }

        /* ===== Componentes de design compartilhados (hero, abas, feed) ===== */
        .engage-bar{ display:flex; flex-wrap:wrap; align-items:center; gap:14px; background: rgba(var(--rgb-receita),0.06); border:1px solid rgba(var(--rgb-receita),0.25); border-radius:12px; padding:12px 18px; margin-bottom:1.25rem; box-shadow: 0 0 30px rgba(var(--rgb-receita),0.08); }
        .engage-bar .streak{ display:flex; align-items:center; gap:8px; font-size:0.9rem; white-space:nowrap; }
        .engage-sep{ width:1px; align-self:stretch; background: rgba(var(--rgb-branco),0.1); }
        .engage-insights{ display:flex; flex-direction:column; gap:6px; flex:1; min-width:200px; }
        .engage-insight{ display:flex; align-items:center; gap:8px; color:var(--cor-destaque-palido); font-size:0.85rem; }
        .engage-insight i{ color:var(--cor-destaque-texto); }
        .hero-card{ border-left:4px solid var(--cor-destaque); padding:26px 28px; display:flex; flex-direction:column; gap:16px; justify-content:center; }
        .hero-top{ display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; }
        .hero-label{ display:flex; align-items:center; gap:8px; color:var(--cor-texto-suave); font-size:0.85rem; }
        .hero-label i{ color:var(--cor-destaque-texto); }
        .hero-value{ font-size:2.5rem; font-weight:600; line-height:1; margin-top:8px; color:var(--cor-texto-forte); }
        .hero-trend{ font-size:0.85rem; margin-top:8px; color:var(--cor-texto-forte); }
        .hero-actions{ display:flex; gap:10px; flex-wrap:wrap; }
        .stat-list-card{ display:flex; flex-direction:column; justify-content:center; }
        .stat-row{ display:flex; align-items:center; gap:12px; padding:16px 20px; border-bottom:1px solid rgba(var(--rgb-branco),0.08); }
        .stat-row:last-child{ border-bottom:none; }
        .stat-row.clickable{ cursor:pointer; }
        .stat-icon{ width:36px; height:36px; border-radius:10px; flex:none; display:flex; align-items:center; justify-content:center; font-size:1rem; }
        .stat-icon.g{ background: rgba(var(--rgb-receita),0.12); color:var(--cor-receita); }
        .stat-icon.r{ background: rgba(var(--rgb-despesa),0.12); color:var(--cor-despesa); }
        .stat-icon.p{ background: rgba(var(--rgb-roxo),0.16); color:var(--cor-roxo-texto); }
        .stat-icon.b{ background: rgba(var(--rgb-destaque),0.14); color:var(--cor-destaque-suave); }
        .stat-icon.w{ background: rgba(var(--rgb-atencao),0.14); color:var(--cor-atencao); }
        .stat-icon.n{ background: rgba(var(--rgb-branco),0.08); color:var(--cor-texto-neutro); }
        .stat-body{ flex:1; min-width:0; }
        .stat-label{ font-size:0.76rem; color:var(--cor-texto-suave); }
        .stat-value{ font-size:1.15rem; font-weight:600; margin-top:2px; color:var(--cor-texto-forte); }
        .stat-delta{ font-size:var(--fs-xs); color:var(--cor-texto-apagado); margin-top:1px; }
        .dashboard-tabs{ border-bottom:none; gap:4px; background: rgba(var(--rgb-superficie),0.9); border:1px solid rgba(var(--rgb-branco),0.08); border-radius:10px; padding:4px; width:fit-content; max-width:100%; overflow-x:auto; flex-wrap:nowrap; }
        .dashboard-tabs .nav-link{ border:none; color:var(--cor-texto-suave); border-radius:7px; padding:8px 16px; font-size:0.85rem; font-weight:500; white-space:nowrap; }
        .dashboard-tabs .nav-link.active, .dashboard-tabs .nav-link:hover{ background: rgba(var(--rgb-receita),0.12); color:var(--cor-receita); }
        .dashboard-tab-content{ margin-top:14px; }
        .donut-wrap{ display:flex; flex-direction:column; align-items:center; gap:6px; max-width:230px; margin:0 auto; }
        .donut-legend{ width:100%; max-width:220px; }
        .donut-legend .legend-row{ display:flex; align-items:center; gap:8px; font-size:0.88rem; margin-top:8px; }
        .donut-legend .legend-dot{ width:10px; height:10px; border-radius:2px; flex:none; }
        .donut-legend .name{ color:var(--cor-texto-suave); flex:1; }
        .feed-row{ display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid rgba(var(--rgb-branco),0.08); }
        .feed-row:last-child{ border-bottom:none; }
        .feed-icon{ width:34px; height:34px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex:none; }
        .feed-icon.g{ background:rgba(var(--rgb-receita),0.12); color:var(--cor-receita); }
        .feed-icon.r{ background:rgba(var(--rgb-despesa),0.12); color:var(--cor-despesa); }
        .feed-icon.b{ background:rgba(var(--rgb-destaque),0.14); color:var(--cor-destaque-suave); }
        .feed-icon.p{ background:rgba(var(--rgb-roxo),0.16); color:var(--cor-roxo-texto); }
        .feed-icon.w{ background: rgba(var(--rgb-atencao),0.14); color:var(--cor-atencao); }
        .feed-icon.n{ background: rgba(var(--rgb-branco),0.08); color:var(--cor-texto-neutro); }
        .feed-body{ flex:1; min-width:0; color:var(--cor-texto-forte); }
        .feed-cat{ font-size:0.75rem; color:var(--cor-texto-suave); }
        .feed-when{ font-size:0.75rem; color:var(--cor-texto-apagado); width:44px; text-align:right; flex:none; }
        .feed-amt{ font-weight:600; min-width:110px; text-align:right; color:var(--cor-texto-forte); }
        .empty-state{ text-align:center; color:var(--cor-texto-suave); padding:3rem 1rem; }
        .empty-state > i{ font-size:2.5rem; display:block; margin-bottom:0.75rem; opacity:0.35; }
        .empty-state p{ color:var(--cor-texto-suave); margin:0 0 4px; }
        .empty-state small{ color:var(--cor-texto-apagado); }
        @media (max-width: 767px){ .hero-value{ font-size:2rem; } }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Overlay (mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <i class="bi bi-wallet2" aria-hidden="true"></i>
                <span>Financeiro</span>
                <button class="btn-hide-sidebar ms-auto" id="hideSidebar" aria-label="Ocultar menu lateral">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="sidebar-nav" aria-label="Menu principal">
                <div class="nav-section">Principal</div>
                <a href="{{ route('financas.index') }}" class="nav-link {{ request()->routeIs('financas.index') ? 'active' : '' }}">
                    <i class="bi bi-house" aria-hidden="true"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
                <a href="{{ route('financas.transacoes') }}" class="nav-link {{ request()->routeIs('financas.transacoes') ? 'active' : '' }}">
                    <i class="bi bi-table" aria-hidden="true"></i>
                    <span class="nav-text">Transações</span>
                </a>
                <a href="{{ route('categorizacao.index') }}" class="nav-link {{ request()->routeIs('categorizacao.*') ? 'active' : '' }}">
                    <i class="bi bi-tags" aria-hidden="true"></i>
                    <span class="nav-text">Categorizar</span>
                    @if(($pendentesCategorizar ?? 0) > 0)
                        <span class="badge rounded-pill bg-warning ms-auto" aria-label="{{ $pendentesCategorizar }} lançamentos sem categoria">{{ $pendentesCategorizar }}</span>
                    @endif
                </a>

                <a href="{{ route('dividas.index') }}" class="nav-link {{ request()->routeIs('dividas.*') ? 'active' : '' }}">
                    <i class="bi bi-credit-card" aria-hidden="true"></i>
                    <span class="nav-text">Dívidas</span>
                    @php
                        $dividasEmAtraso = \App\Models\Divida::emAtraso()->count();
                    @endphp
                    @if($dividasEmAtraso > 0)
                        <span class="nav-badge">{{ $dividasEmAtraso }}</span>
                    @endif
                </a>

                <a href="{{ route('cartoes.index') }}" class="nav-link {{ request()->routeIs('cartoes.*') ? 'active' : '' }}">
                    <i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
                    <span class="nav-text">Cartões</span>
                </a>

                <a href="{{ route('relatorios.fluxoCaixa') }}" class="nav-link {{ request()->routeIs('relatorios.*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up" aria-hidden="true"></i>
                    <span class="nav-text">Relatórios</span>
                </a>

                <div class="nav-section">Configurações</div>
                <a href="{{ route('categorias.index') }}" class="nav-link {{ request()->routeIs('categorias.index') ? 'active' : '' }}">
                    <i class="bi bi-tags" aria-hidden="true"></i>
                    <span class="nav-text">Categorias</span>
                </a>
                <a href="{{ route('metas.index') }}" class="nav-link {{ request()->routeIs('metas.index') ? 'active' : '' }}">
                    <i class="bi bi-bullseye" aria-hidden="true"></i>
                    <span class="nav-text">Metas</span>
                </a>
                <a href="{{ route('alertas.index') }}" class="nav-link {{ request()->routeIs('alertas.index') ? 'active' : '' }}">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <span class="nav-text">Alertas</span>
                    @php
                        $alertasCount = \App\Models\Alerta::naoLidos()->count();
                    @endphp
                    @if($alertasCount > 0)
                        <span class="nav-badge">{{ $alertasCount }}</span>
                    @endif
                </a>

                <div class="nav-section">Sistema</div>
                <a href="{{ route('logs.index') }}" class="nav-link {{ request()->routeIs('logs.index') ? 'active' : '' }}">
                    <i class="bi bi-journal-text" aria-hidden="true"></i>
                    <span class="nav-text">Logs de Auditoria</span>
                </a>
                <a href="{{ route('backup.index') }}" class="nav-link {{ request()->routeIs('backup.*') ? 'active' : '' }}">
                    <i class="bi bi-cloud-arrow-down" aria-hidden="true"></i>
                    <span class="nav-text">Backup / Exportar</span>
                </a>
                <a href="{{ route('importacao.index') }}" class="nav-link {{ request()->routeIs('importacao.*') ? 'active' : '' }}">
                    <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                    <span class="nav-text">Importar Extrato</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <small class="text-muted">&copy; {{ date('Y') }} Financeiro</small>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="btn-toggle-sidebar" id="toggleSidebar" aria-label="Abrir menu lateral">
                        <i class="bi bi-list" aria-hidden="true"></i>
                    </button>
                    <h1 class="topbar-title mb-0">@yield('page-title', 'Dashboard')</h1>
                </div>
                <div class="topbar-right">
                    @hasSection('page-actions')
                        @yield('page-actions')
                    @else
                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalReceita" aria-label="Nova receita">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> <span class="d-none d-sm-inline">Receita</span>
                        </button>
                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalDespesa" aria-label="Nova despesa">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> <span class="d-none d-sm-inline">Despesa</span>
                        </button>
                        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalMultiplasDespesas" aria-label="Adicionar múltiplas despesas">
                            <i class="bi bi-list-ul" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            </header>

            <!-- Content Area -->
            <main class="content-area">
                {{-- Avisos pós-redirecionamento. O texto também é copiado para #regiaoAnuncio
                     depois do carregamento, porque leitores de tela não anunciam de forma confiável
                     um role="alert" que já existe quando a página abre. --}}
                <div id="regiaoAnuncio" class="visually-hidden" role="status" aria-live="polite" aria-atomic="true"></div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" data-anunciar>
                        <i class="bi bi-check-circle" aria-hidden="true"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar aviso"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" data-anunciar>
                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar aviso"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" data-anunciar>
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar aviso"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Confirmação de ações destrutivas (substitui o confirm() nativo).
         Uso: <form data-confirm="Excluir despesa?" data-confirm-item="Mercado · R$ 45,90"
                    data-confirm-detalhe="Esta ação não pode ser desfeita."> ou confirmarAcao({...}) no JS. --}}
    <div class="modal fade" id="modalConfirmar" tabindex="-1" aria-labelledby="modalConfirmarTitulo" aria-describedby="modalConfirmarCorpo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
            <div class="modal-content">
                <div class="modal-header bg-danger py-2">
                    <h2 class="modal-title h6 mb-0" id="modalConfirmarTitulo"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> <span data-titulo>Confirmar exclusão</span></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body" id="modalConfirmarCorpo">
                    <p class="confirmar-item mb-2" data-item></p>
                    <p class="text-muted small mb-0" data-detalhe></p>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-cancelar>Cancelar</button>
                    <button type="button" class="btn btn-danger" data-confirmar><i class="bi bi-trash" aria-hidden="true"></i> <span data-botao>Excluir</span></button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/validation.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>

    <script>
        // Registrar plugin ScrollTrigger
        gsap.registerPlugin(ScrollTrigger);

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Toggle Sidebar
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleBtn = document.getElementById('toggleSidebar');
        const hideBtn = document.getElementById('hideSidebar');

        function isMobile() {
            return window.innerWidth < 992;
        }

        // Toggle: colapsar ou mostrar sidebar oculta
        toggleBtn.addEventListener('click', () => {
            if (isMobile()) {
                // Limpa qualquer transform inline deixado pelo GSAP antes de alternar
                sidebar.style.transform = '';
                sidebar.style.opacity = '';
                sidebar.classList.remove('hidden');
                sidebar.classList.toggle('show');
                overlay.classList.toggle('show');
            } else {
                // Se estiver oculta, mostrar
                if (sidebar.classList.contains('hidden')) {
                    sidebar.classList.remove('hidden');
                    if (!prefersReducedMotion) {
                        gsap.to(sidebar, {
                            x: 0,
                            opacity: 1,
                            duration: 0.3,
                            ease: 'power2.out'
                        });
                    } else {
                        sidebar.style.opacity = '1';
                        sidebar.style.transform = 'none';
                    }
                    localStorage.setItem('sidebarHidden', 'false');
                    updateToggleButton();
                } else {
                    // Colapsar/expandir
                    sidebar.classList.toggle('collapsed');
                    localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
                }
            }
        });

        // Ocultar completamente a sidebar
        hideBtn.addEventListener('click', () => {
            if (isMobile()) {
                // No mobile apenas fecha (sem persistir estado)
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            } else {
                if (!prefersReducedMotion) {
                    gsap.to(sidebar, {
                        x: '-100%',
                        duration: 0.3,
                        ease: 'power2.in',
                        onComplete: () => {
                            sidebar.classList.add('hidden');
                            sidebar.classList.remove('collapsed');
                        }
                    });
                } else {
                    sidebar.style.opacity = '0';
                    sidebar.style.transform = 'translateX(-100%)';
                    sidebar.classList.add('hidden');
                    sidebar.classList.remove('collapsed');
                }
                localStorage.setItem('sidebarHidden', 'true');
                localStorage.setItem('sidebarCollapsed', 'false');
                updateToggleButton();
            }
        });

        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });

        // Fechar sidebar no mobile ao clicar em um link
        document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (isMobile()) {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                }
            });
        });

        // Restaurar estado da sidebar do localStorage
        const sidebarHidden = localStorage.getItem('sidebarHidden');
        const sidebarCollapsed = localStorage.getItem('sidebarCollapsed');

        function updateToggleButton() {
            if (sidebar.classList.contains('hidden')) {
                toggleBtn.classList.add('highlight');
                toggleBtn.setAttribute('aria-label', 'Mostrar menu lateral');
            } else {
                toggleBtn.classList.remove('highlight');
                toggleBtn.setAttribute('aria-label', 'Abrir menu lateral');
            }
        }

        if (!isMobile()) {
            if (sidebarHidden === 'true') {
                sidebar.classList.add('hidden');
            } else if (sidebarCollapsed === 'true') {
                sidebar.classList.add('collapsed');
            }
        }

        updateToggleButton();

        // Observer para mudanças na sidebar (atualiza botão automaticamente)
        const sidebarObserver = new MutationObserver(updateToggleButton);
        sidebarObserver.observe(sidebar, { attributes: true, attributeFilter: ['class'] });

        // Animacao da sidebar e topbar (apenas se nao estiver oculta)
        if (prefersReducedMotion) {
            // Mostrar imediatamente sem animacao
            document.querySelectorAll('.js-loaded .card, .js-loaded .alert').forEach(el => {
                el.style.opacity = '1';
                el.style.transform = 'none';
            });
            // Desktop: remover opacity inicial; mobile: CSS já está correto, não mexer
            if (!isMobile()) {
                sidebar.style.opacity = '1';
            }
            document.querySelector('.topbar').style.opacity = '1';
            document.querySelector('.topbar').style.transform = 'none';
        } else {
            // Mobile: sem animação na sidebar — CSS controla posição e visibilidade
            if (!isMobile()) {
                if (!sidebar.classList.contains('hidden')) {
                    // Desktop: slide-in + fade com fromTo explícito
                    gsap.fromTo(sidebar,
                        { x: -20, opacity: 0 },
                        { x: 0, opacity: 1, duration: 0.6, ease: 'power3.out' }
                    );
                }
                // Se hidden: sidebar está fora da tela (CSS), não precisa de GSAP
            }

            gsap.to('.topbar', {
                opacity: 1,
                y: 0,
                duration: 0.6,
                delay: 0.1,
                ease: 'power3.out'
            });
        }

        // Animacao dos alerts
        if (!prefersReducedMotion) {
            gsap.to('.alert', {
                opacity: 1,
                y: 0,
                duration: 0.5,
                delay: 0.3,
                ease: 'back.out(1.7)'
            });
        }

        // Animacao dos cards principais (primeira linha)
        if (!prefersReducedMotion) {
            gsap.to('.row:first-child .card', {
                opacity: 1,
                y: 0,
                duration: 0.6,
                stagger: 0.1,
                delay: 0.2,
                ease: 'power3.out',
                onStart: function() {
                    document.querySelectorAll('.row:first-child .card').forEach(card => {
                        card.style.transform = 'translateY(30px)';
                    });
                }
            });
        }

        // Animacao dos demais cards com ScrollTrigger
        if (!prefersReducedMotion) {
            gsap.utils.toArray('.row:not(:first-child) .card').forEach((card, i) => {
                gsap.to(card, {
                    scrollTrigger: {
                        trigger: card,
                        start: 'top 85%',
                        toggleActions: 'play none none none'
                    },
                    opacity: 1,
                    y: 0,
                    duration: 0.6,
                    delay: i * 0.05,
                    ease: 'power3.out',
                    onStart: function() {
                        card.style.transform = 'translateY(20px)';
                    }
                });
            });
        }

        // Animacao de contagem nos valores
        function animateValue(element, start, end, duration) {
            const range = end - start;
            const startTime = performance.now();

            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeProgress = 1 - Math.pow(1 - progress, 3);
                const current = start + (range * easeProgress);

                element.textContent = 'R$ ' + current.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });

                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }
            requestAnimationFrame(update);
        }

        // Animar valores ao carregar
        document.addEventListener('DOMContentLoaded', function() {
            if (prefersReducedMotion) return;
            setTimeout(() => {
                document.querySelectorAll('.card-title').forEach(el => {
                    const text = el.textContent.trim();
                    if (text.startsWith('R$')) {
                        const value = parseFloat(text.replace('R$', '').replace(/\./g, '').replace(',', '.').trim());
                        if (!isNaN(value)) {
                            animateValue(el, 0, value, 1500);
                        }
                    }
                });
            }, 500);
        });

        // Animacao dos modais
        if (!prefersReducedMotion) {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.addEventListener('show.bs.modal', function() {
                    const dialog = this.querySelector('.modal-dialog');
                    gsap.fromTo(dialog,
                        { opacity: 0, scale: 0.8, y: -50 },
                        { opacity: 1, scale: 1, y: 0, duration: 0.4, ease: 'back.out(1.7)' }
                    );
                });
            });
        }

        // Animacao das linhas da tabela
        if (!prefersReducedMotion) {
            gsap.utils.toArray('tbody tr').forEach((row, i) => {
                gsap.fromTo(row,
                    { opacity: 0, x: -20 },
                    {
                        opacity: 1,
                        x: 0,
                        duration: 0.4,
                        delay: 0.8 + (i * 0.03),
                        ease: 'power2.out'
                    }
                );
            });
        }

        // Efeito ripple nos botoes
        if (!prefersReducedMotion) {
            document.querySelectorAll('.btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    ripple.style.cssText = `
                        position: absolute;
                        background: rgba(255,255,255,0.3);
                        border-radius: 50%;
                        pointer-events: none;
                        transform: scale(0);
                        left: ${e.clientX - rect.left}px;
                        top: ${e.clientY - rect.top}px;
                        width: 100px;
                        height: 100px;
                        margin-left: -50px;
                        margin-top: -50px;
                    `;
                    this.style.position = 'relative';
                    this.style.overflow = 'hidden';
                    this.appendChild(ripple);
                    gsap.to(ripple, {
                        scale: 3,
                        opacity: 0,
                        duration: 0.6,
                        ease: 'power2.out',
                        onComplete: () => ripple.remove()
                    });
                });
            });
        }

        // Animacao dos links da sidebar
        if (!prefersReducedMotion) {
            gsap.utils.toArray('.sidebar-nav .nav-link').forEach((link, i) => {
                gsap.fromTo(link,
                    { opacity: 0, x: -20 },
                    {
                        opacity: 1,
                        x: 0,
                        duration: 0.4,
                        delay: 0.3 + (i * 0.05),
                        ease: 'power2.out'
                    }
                );
            });
        }
    </script>

    <script>
    (function () {
        const el = document.getElementById('modalConfirmar');
        if (!el) return;
        const modal = bootstrap.Modal.getOrCreateInstance(el);
        const $ = sel => el.querySelector(sel);
        const btnConfirmar = $('[data-confirmar]');
        let resolver = null;

        // Abre o modal e resolve true (confirmou) ou false (cancelou/fechou).
        window.confirmarAcao = function ({ titulo = 'Confirmar exclusão', item = '', detalhe = 'Esta ação não pode ser desfeita.', botao = 'Excluir' } = {}) {
            $('[data-titulo]').textContent = titulo;
            $('[data-item]').textContent = item;
            $('[data-item]').hidden = !item;
            $('[data-detalhe]').textContent = detalhe;
            $('[data-botao]').textContent = botao;
            btnConfirmar.disabled = false;
            if (resolver) resolver(false);
            return new Promise(resolve => { resolver = resolve; modal.show(); });
        };

        // Foco inicial no "Cancelar": a opção segura é a padrão (Enter não apaga por engano).
        el.addEventListener('shown.bs.modal', () => $('[data-cancelar]').focus());
        el.addEventListener('hidden.bs.modal', () => { if (resolver) { resolver(false); resolver = null; } });
        btnConfirmar.addEventListener('click', () => {
            btnConfirmar.disabled = true;
            const r = resolver; resolver = null;
            modal.hide();
            if (r) r(true);
        });

        // Formulários com data-confirm pedem confirmação antes de enviar.
        document.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmado) return;
            e.preventDefault();
            const ok = await window.confirmarAcao({
                titulo: form.dataset.confirm,
                item: form.dataset.confirmItem || '',
                detalhe: form.dataset.confirmDetalhe || 'Esta ação não pode ser desfeita.',
                botao: form.dataset.confirmBotao || 'Excluir',
            });
            if (ok) { form.dataset.confirmado = '1'; window.marcarEnviando(form); form.submit(); }
        }, true);
    })();

    // Anuncia os avisos da página (sucesso/erro) para leitores de tela.
    window.addEventListener('load', () => {
        const regiao = document.getElementById('regiaoAnuncio');
        const texto = [...document.querySelectorAll('[data-anunciar]')].map(a => a.innerText.trim()).join('. ');
        if (regiao && texto) setTimeout(() => { regiao.textContent = texto; }, 300);
    });

    // Botões de envio: desativa e mostra indicador enquanto o formulário é enviado,
    // evitando lançamentos duplicados por clique duplo. Ignora GET (filtros), forms com
    // target (download/nova aba) e forms marcados com data-sem-carregando.
    (function () {
        const SPINNER = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';

        window.marcarEnviando = function (form, submitter) {
            if (!form || form.dataset.enviando) return;
            form.dataset.enviando = '1';
            form.setAttribute('aria-busy', 'true');
            const botoes = [...form.querySelectorAll('button[type=submit], button:not([type]), input[type=submit]')];
            if (form.id) botoes.push(...document.querySelectorAll(`[type=submit][form="${form.id}"]`));
            if (submitter && !botoes.includes(submitter)) botoes.push(submitter);
            const principal = submitter || botoes[0];
            botoes.forEach(btn => {
                btn.dataset.htmlOriginal = btn.innerHTML;
                btn.disabled = true;
            });
            if (principal && principal.tagName === 'BUTTON') {
                const icone = principal.querySelector('i.bi');
                if (icone) icone.outerHTML = SPINNER;
                else principal.insertAdjacentHTML('afterbegin', SPINNER + ' ');
            }
        };

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (e.defaultPrevented || !(form instanceof HTMLFormElement)) return;
            if ((form.method || 'get').toLowerCase() === 'get' || form.target || 'semCarregando' in form.dataset) return;
            const submitter = e.submitter;
            // Depois do envio começar: desativar antes removeria o valor do botão dos dados enviados.
            setTimeout(() => window.marcarEnviando(form, submitter), 0);
        });

        // Voltar pelo navegador (bfcache) não pode deixar botões travados.
        window.addEventListener('pageshow', (e) => {
            if (!e.persisted) return;
            document.querySelectorAll('form[data-enviando]').forEach(form => {
                delete form.dataset.enviando;
                form.removeAttribute('aria-busy');
                form.querySelectorAll('[data-html-original]').forEach(btn => {
                    btn.innerHTML = btn.dataset.htmlOriginal;
                    delete btn.dataset.htmlOriginal;
                    btn.disabled = false;
                });
            });
        });
    })();
    </script>
    @yield('scripts')

    <!-- Bottom Navigation (mobile only) -->
    @php $rn = request()->route() ? request()->route()->getName() : ''; @endphp
    <nav class="bottom-nav" aria-label="Navegação principal">
        <div class="bottom-nav-inner">
            <a href="{{ route('financas.index') }}" class="bottom-nav-item {{ $rn === 'financas.index' ? 'active' : '' }}">
                <i class="bi bi-house{{ $rn === 'financas.index' ? '-fill' : '' }}" aria-hidden="true"></i>
                <span>Início</span>
            </a>
            <a href="{{ route('financas.transacoes') }}" class="bottom-nav-item {{ $rn === 'financas.transacoes' ? 'active' : '' }}">
                <i class="bi bi-list-ul" aria-hidden="true"></i>
                <span>Transações</span>
            </a>
            <a href="{{ route('dividas.index') }}" class="bottom-nav-item {{ \Illuminate\Support\Str::startsWith($rn, 'dividas') ? 'active' : '' }}">
                <i class="bi bi-credit-card{{ \Illuminate\Support\Str::startsWith($rn, 'dividas') ? '-fill' : '' }}" aria-hidden="true"></i>
                <span>Dívidas</span>
            </a>
            <a href="{{ route('metas.index') }}" class="bottom-nav-item {{ in_array($rn, ['metas.index', 'categorias.index', 'alertas.index']) ? 'active' : '' }}">
                <i class="bi bi-bullseye" aria-hidden="true"></i>
                <span>Config</span>
            </a>
            <button type="button" class="bottom-nav-item" id="bottomNavMenu" aria-label="Abrir menu completo">
                <i class="bi bi-grid-fill" aria-hidden="true"></i>
                <span>Mais</span>
            </button>
        </div>
    </nav>
    <script>
        document.getElementById('bottomNavMenu').addEventListener('click', function() {
            document.getElementById('toggleSidebar').click();
        });
    </script>
</body>
</html>
