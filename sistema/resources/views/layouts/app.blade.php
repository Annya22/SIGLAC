<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#17365d">
    <title>@yield('title', 'SIGLAC')</title>

    <style>
        /* IDENTIDAD VISUAL DEL SIGLAC */

        :root {
            --siglac-primary: #17365d;
            --siglac-primary-dark: #102744;
            --siglac-blue: #2563eb;
            --siglac-blue-dark: #1d4ed8;
            --siglac-blue-light: #eff6ff;
            --siglac-cyan: #0891b2;
            --siglac-green: #059669;
            --siglac-purple: #7c3aed;
            --siglac-orange: #d97706;
            --siglac-red: #dc2626;
            --siglac-indigo: #4f46e5;
            --siglac-background: #f1f5f9;
            --siglac-surface: #ffffff;
            --siglac-text: #1e293b;
            --siglac-muted: #64748b;
            --siglac-border: #e2e8f0;
            --siglac-header-height: 80px;
            --siglac-sidebar-width: 265px;
            --siglac-radius: 12px;
            --siglac-radius-small: 8px;
            --siglac-shadow:
                0 3px 8px rgba(15, 23, 42, .03),
                0 8px 24px rgba(15, 23, 42, .04);
            --siglac-transition: .18s ease;
        }

        /* CONFIGURACIÓN GENERAL */

        * {
            box-sizing: border-box;
        }

        html {
            min-height: 100%;
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            background: var(--siglac-background);
            color: var(--siglac-text);
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        button,
        input,
        select,
        textarea {
            font-family: inherit;
        }

        button,
        a,
        input,
        select,
        textarea {
            -webkit-tap-highlight-color: transparent;
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .35);
            outline-offset: 3px;
        }

        [hidden] {
            display: none !important;
        }

        /* ICONOS DEL SISTEMA */

        .siglac-icon-library {
            position: absolute;
            width: 0;
            height: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .siglac-icon {
            width: 19px;
            height: 19px;
            display: inline-block;
            flex-shrink: 0;
            vertical-align: middle;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* BARRA SUPERIOR INSTITUCIONAL */

        .topbar {
            min-height: var(--siglac-header-height);
            background: linear-gradient(110deg, #102744 0%, #17365d 55%, #1e497a 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 12px 28px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 18px rgba(15, 23, 42, .13);
        }

        .siglac-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        /* LOGO INSTITUCIONAL */

        .siglac-brand-logo {
            width: 56px;
            height: 56px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2px;
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, .85);
            border-radius: 50%;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(0, 0, 0, .20);
        }

        .siglac-brand-logo img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            border-radius: 50%;
        }

        .siglac-brand-text {
            min-width: 0;
        }

        .brand h1 {
            margin: 0;
            color: #ffffff;
            font-size: 23px;
            font-weight: 750;
            letter-spacing: .6px;
            line-height: 1.2;
        }

        .brand span {
            display: block;
            margin-top: 3px;
            font-size: 11px;
            color: #cbdcf1;
            letter-spacing: .15px;
        }

        /* INFORMACIÓN DEL USUARIO */

        .user-area {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .siglac-user-profile {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .siglac-user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: linear-gradient(145deg, #60a5fa, #2563eb);
            color: #ffffff;
            border: 2px solid rgba(255, 255, 255, .20);
            font-size: 14px;
            font-weight: 700;
            letter-spacing: .5px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, .12);
        }

        .user-info {
            text-align: left;
            min-width: 0;
            font-size: 12px;
        }

        .user-info strong {
            display: block;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            max-width: 240px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .user-info span {
            display: block;
            margin-top: 2px;
            color: #cbdcf1;
            max-width: 240px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .siglac-logout-form {
            margin: 0;
        }

        .logout {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: rgba(255, 255, 255, .09);
            border: 1px solid rgba(255, 255, 255, .22);
            color: #ffffff;
            padding: 10px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition:
                background var(--siglac-transition),
                border-color var(--siglac-transition);
        }

        .logout:hover {
            background: rgba(255, 255, 255, .18);
            border-color: rgba(255, 255, 255, .40);
        }

        .logout .siglac-icon {
            width: 16px;
            height: 16px;
        }

        /* NAVEGACIÓN MÓVIL */

        .siglac-mobile-toggle {
            display: none;
            width: 40px;
            height: 40px;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid rgba(255, 255, 255, .20);
            background: rgba(255, 255, 255, .10);
            border-radius: 9px;
            color: #ffffff;
            cursor: pointer;
        }

        .siglac-mobile-toggle:hover {
            background: rgba(255, 255, 255, .20);
        }

        .siglac-mobile-toggle .siglac-icon {
            width: 23px;
            height: 23px;
        }

        .siglac-sidebar-overlay {
            display: none;
        }

        /* ESTRUCTURA GENERAL */

        .layout {
            display: flex;
            align-items: flex-start;
            min-height: calc(100vh - var(--siglac-header-height));
        }

        /* MENÚ LATERAL */

        .sidebar {
            width: var(--siglac-sidebar-width);
            flex: 0 0 var(--siglac-sidebar-width);
            background: #ffffff;
            padding: 22px 15px 16px;
            border-right: 1px solid var(--siglac-border);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: var(--siglac-header-height);
            height: calc(100vh - var(--siglac-header-height));
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
            z-index: 90;
        }

        .sidebar::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .siglac-sidebar-caption {
            margin: 0 10px 12px;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.15px;
        }

        .siglac-sidebar-caption-secondary {
            margin-top: 19px;
        }

        .siglac-sidebar-divider {
            height: 1px;
            margin: 12px 9px;
            background: var(--siglac-border);
        }

        .sidebar-section {
            margin-bottom: 5px;
            --siglac-module-color: #2563eb;
            --siglac-module-background: #eff6ff;
        }

        /* COLORES DE LOS OCHO MÓDULOS */

        .siglac-module-home {
            --siglac-module-color: #2563eb;
            --siglac-module-background: #eff6ff;
        }

        .siglac-module-users {
            --siglac-module-color: #2563eb;
            --siglac-module-background: #eff6ff;
        }

        .siglac-module-security {
            --siglac-module-color: #7c3aed;
            --siglac-module-background: #f5f3ff;
        }

        .siglac-module-academic {
            --siglac-module-color: #0369a1;
            --siglac-module-background: #f0f9ff;
        }

        .siglac-module-documents {
            --siglac-module-color: #047857;
            --siglac-module-background: #ecfdf5;
        }

        .siglac-module-search {
            --siglac-module-color: #0e7490;
            --siglac-module-background: #ecfeff;
        }

        .siglac-module-requests {
            --siglac-module-color: #b45309;
            --siglac-module-background: #fffbeb;
        }

        .siglac-module-remediation {
            --siglac-module-color: #be123c;
            --siglac-module-background: #fff1f2;
        }

        .siglac-module-reports {
            --siglac-module-color: #4f46e5;
            --siglac-module-background: #eef2ff;
        }

        /* ENLACES PRINCIPALES */

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 9px;
            min-height: 48px;
            padding: 8px 10px;
            margin-bottom: 4px;
            border-radius: 9px;
            text-decoration: none;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.4;
            transition:
                background var(--siglac-transition),
                color var(--siglac-transition),
                box-shadow var(--siglac-transition);
        }

        .sidebar a:hover {
            background: var(--siglac-module-background);
            color: var(--siglac-module-color);
        }

        .siglac-nav-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 8px;
            color: var(--siglac-module-color);
            background: var(--siglac-module-background);
            transition:
                background var(--siglac-transition),
                color var(--siglac-transition);
        }

        .siglac-nav-icon .siglac-icon {
            width: 18px;
            height: 18px;
        }

        .siglac-nav-label {
            flex: 1;
            min-width: 0;
            overflow-wrap: break-word;
        }

        /* NUMERACIÓN DE LOS MÓDULOS */

        .siglac-module-number {
            display: inline;
            margin-right: 3px;
            color: var(--siglac-module-color);
            font-size: 11px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .sidebar a.active .siglac-module-number {
            color: rgba(255, 255, 255, .90);
        }

        /* ESTADO ACTIVO DE LOS ACCESOS DIRECTOS */

        .sidebar a.active {
            background: var(--siglac-module-color);
            color: #ffffff;
            font-weight: 650;
            box-shadow: 0 4px 10px rgba(15, 23, 42, .12);
        }

        .sidebar a.active .siglac-nav-icon {
            background: rgba(255, 255, 255, .15);
            color: #ffffff;
        }

        .siglac-module-home a.active {
            background: linear-gradient(110deg, #1d4ed8, #2563eb);
            box-shadow: 0 4px 10px rgba(37, 99, 235, .19);
        }

        /* MÓDULOS DESPLEGABLES */

        .sidebar-toggle {
            width: 100%;
            min-height: 48px;
            border: 1px solid transparent;
            background: transparent;
            padding: 8px 9px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            border-radius: 9px;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.4;
            text-align: left;
            transition:
                background var(--siglac-transition),
                color var(--siglac-transition),
                border-color var(--siglac-transition),
                box-shadow var(--siglac-transition);
        }

        .sidebar-toggle:hover {
            background: var(--siglac-module-background);
            color: var(--siglac-module-color);
        }

        .sidebar-toggle[aria-expanded="true"] {
            background: var(--siglac-module-background);
            color: var(--siglac-module-color);
            border-color: var(--siglac-module-background);
        }

        .sidebar-toggle.siglac-module-active {
            background: var(--siglac-module-color);
            color: #ffffff;
            border-color: var(--siglac-module-color);
            box-shadow: 0 4px 10px rgba(15, 23, 42, .12);
        }

        .sidebar-toggle.siglac-module-active .siglac-nav-icon {
            background: rgba(255, 255, 255, .15);
            color: #ffffff;
        }

        .sidebar-toggle.siglac-module-active .siglac-module-number {
            color: rgba(255, 255, 255, .90);
        }

        /* INDICADORES DE EXPANSIÓN */

        .sidebar-arrow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 15px;
            height: 15px;
            color: #94a3b8;
            flex-shrink: 0;
            transition: transform .2s ease;
        }

        .sidebar-arrow .siglac-icon {
            width: 14px;
            height: 14px;
        }

        .sidebar-toggle[aria-expanded="true"] .sidebar-arrow {
            transform: rotate(180deg);
            color: var(--siglac-module-color);
        }

        .sidebar-toggle.siglac-module-active .sidebar-arrow {
            color: #ffffff;
        }

        /*
        |--------------------------------------------------------------------------
        | NAVEGACIÓN DIRECTA Y EXPANSIÓN INDEPENDIENTE
        |--------------------------------------------------------------------------
        |
        | El nombre y el icono permiten ingresar al módulo.
        | La flecha únicamente abre o cierra sus submenús.
        |
        */

        .siglac-module-row {
            display: flex;
            align-items: stretch;
            min-height: 48px;
            margin-bottom: 4px;
            border-radius: 9px;
            background: transparent;
            color: #475569;
            transition:
                background var(--siglac-transition),
                color var(--siglac-transition),
                box-shadow var(--siglac-transition);
        }

        .sidebar .siglac-module-row .siglac-module-link {
            flex: 1;
            min-width: 0;
            min-height: 48px;
            margin: 0;
            padding: 8px 6px 8px 10px;
            border-radius: 9px 0 0 9px;
            background: transparent;
            color: inherit;
            box-shadow: none;
        }

        .siglac-module-row:hover {
            background: var(--siglac-module-background);
            color: var(--siglac-module-color);
        }

        .sidebar .siglac-module-row .siglac-module-link:hover {
            background: rgba(15, 23, 42, .035);
            color: inherit;
        }

        .siglac-module-row .siglac-module-expand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: 0 0 36px;
            width: 36px;
            min-height: 48px;
            margin: 0;
            padding: 0;
            background: transparent;
            border: 0;
            border-left: 1px solid rgba(148, 163, 184, .18);
            border-radius: 0 9px 9px 0;
            color: inherit;
            cursor: pointer;
            transition:
                background var(--siglac-transition),
                color var(--siglac-transition);
        }

        .siglac-module-expand:hover {
            background: rgba(15, 23, 42, .06);
        }

        .siglac-module-expand .sidebar-arrow {
            width: 16px;
            height: 16px;
            color: inherit;
        }

        .siglac-module-expand[aria-expanded="true"] .sidebar-arrow {
            transform: rotate(180deg);
        }

        .siglac-module-row.siglac-module-active {
            background: var(--siglac-module-color);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(15, 23, 42, .12);
        }

        .siglac-module-row.siglac-module-active .siglac-nav-icon {
            background: rgba(255, 255, 255, .15);
            color: #ffffff;
        }

        .siglac-module-row.siglac-module-active .siglac-module-number {
            color: rgba(255, 255, 255, .90);
        }

        .siglac-module-row.siglac-module-active .siglac-module-link {
            color: #ffffff;
            font-weight: 650;
        }

        .siglac-module-row.siglac-module-active .siglac-module-expand {
            border-left-color: rgba(255, 255, 255, .22);
            color: #ffffff;
        }

        .siglac-module-row.siglac-module-active .siglac-module-link:hover,
        .siglac-module-row.siglac-module-active .siglac-module-expand:hover {
            background: rgba(255, 255, 255, .12);
            color: #ffffff;
        }

        /* SUBMENÚS DE LOS MÓDULOS */

        .sidebar-menu {
            margin: 7px 0 10px 25px;
            padding-left: 12px;
            border-left: 2px solid var(--siglac-module-background);
        }

        .sidebar-menu[hidden] {
            display: none;
        }

        .sidebar-menu a {
            min-height: 37px;
            padding: 9px 10px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 3px;
            position: relative;
        }

        .sidebar-menu a::before {
            content: "";
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #cbd5e1;
            flex-shrink: 0;
        }

        .sidebar-menu a:hover::before {
            background: var(--siglac-module-color);
        }

        .sidebar-menu a.active {
            color: var(--siglac-module-color);
            background: var(--siglac-module-background);
            box-shadow: none;
            font-weight: 700;
        }

        .sidebar-menu a.active::before {
            background: var(--siglac-module-color);
        }

        /* PIE DEL MENÚ LATERAL */

        .siglac-sidebar-footer {
            margin-top: auto;
            padding: 24px 9px 4px;
        }

        .siglac-sidebar-footer-card {
            padding: 13px;
            background: linear-gradient(145deg, #f8fafc, #eff6ff);
            border: 1px solid #e2e8f0;
            border-radius: 11px;
        }

        .siglac-sidebar-footer-title {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #17365d;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .siglac-sidebar-footer-title .siglac-icon {
            width: 15px;
            height: 15px;
            color: #2563eb;
        }

        .siglac-sidebar-footer-text {
            margin: 0;
            color: #64748b;
            font-size: 10px;
            line-height: 1.6;
        }

        /* CONTENIDO PRINCIPAL */

        .content {
            flex: 1;
            min-width: 0;
            min-height: calc(100vh - var(--siglac-header-height));
            padding: 30px;
            overflow-x: auto;
            background:
                radial-gradient(
                    ellipse at top right,
                    rgba(219, 234, 254, .35),
                    transparent 42%
                ),
                var(--siglac-background);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .page-header h2 {
            margin: 0;
            color: var(--siglac-primary);
            font-size: 25px;
            font-weight: 700;
            letter-spacing: -.5px;
            line-height: 1.3;
        }

        .page-header p {
            margin: 7px 0 0;
            color: var(--siglac-muted);
            font-size: 13px;
            line-height: 1.6;
        }

        /* TARJETAS GENERALES */

        .card {
            background: var(--siglac-surface);
            border: 1px solid rgba(226, 232, 240, .85);
            border-radius: var(--siglac-radius);
            padding: 23px;
            box-shadow: var(--siglac-shadow);
        }

        .card h2,
        .card h3,
        .card h4 {
            color: var(--siglac-primary);
        }

        /* BOTONES GENERALES */

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: 1px solid transparent;
            border-radius: var(--siglac-radius-small);
            padding: 10px 15px;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.4;
            transition:
                background var(--siglac-transition),
                color var(--siglac-transition),
                border-color var(--siglac-transition),
                box-shadow var(--siglac-transition);
        }

        .btn-primary {
            background: linear-gradient(110deg, #1d4ed8, #2563eb);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(37, 99, 235, .15);
        }

        .btn-primary:hover {
            background: #1d4ed8;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, .22);
        }

        .btn-secondary {
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #475569;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            color: #1e293b;
        }

        .btn-danger {
            background: #dc2626;
            color: #ffffff;
        }

        .btn-danger:hover {
            background: #b91c1c;
            color: #ffffff;
        }

        .btn-success {
            background: #059669;
            color: #ffffff;
        }

        .btn-success:hover {
            background: #047857;
            color: #ffffff;
        }

        .btn-warning {
            background: #d97706;
            color: #ffffff;
        }

        .btn-warning:hover {
            background: #b45309;
            color: #ffffff;
        }

        .btn-info {
            background: #0891b2;
            color: #ffffff;
        }

        .btn-info:hover {
            background: #0e7490;
            color: #ffffff;
        }

        .btn-outline {
            background: #ffffff;
            color: #2563eb;
            border-color: #bfdbfe;
        }

        .btn-outline:hover {
            background: #eff6ff;
            border-color: #93c5fd;
        }

        .btn-sm {
            padding: 7px 11px;
            font-size: 12px;
        }

        .btn:disabled,
        button:disabled {
            opacity: .55;
            cursor: not-allowed;
            box-shadow: none;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        /* MENSAJES DEL SISTEMA */

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 14px 16px;
            border: 1px solid transparent;
            border-left-width: 4px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .alert .siglac-icon {
            margin-top: 1px;
        }

        .alert-success {
            background: #ecfdf5;
            border-color: #bbf7d0;
            border-left-color: #059669;
            color: #047857;
        }

        .alert-error,
        .alert-danger {
            background: #fef2f2;
            border-color: #fecaca;
            border-left-color: #dc2626;
            color: #b91c1c;
        }

        .alert-warning {
            background: #fffbeb;
            border-color: #fde68a;
            border-left-color: #d97706;
            color: #92400e;
        }

        .alert-info {
            background: #eff6ff;
            border-color: #bfdbfe;
            border-left-color: #2563eb;
            color: #1e40af;
        }

        /* TABLAS */

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 13px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
            vertical-align: middle;
        }

        th {
            background: #f1f5f9;
            color: #475569;
            font-weight: 650;
        }

        tbody tr {
            transition: background var(--siglac-transition);
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: 9px;
        }

        /* ESTADOS Y ETIQUETAS */

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 650;
            line-height: 1.4;
        }

        .badge-success {
            background: #dcfce7;
            color: #047857;
        }

        .badge-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .badge-role {
            background: #ede9fe;
            color: #6d28d9;
            margin: 2px;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-info {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-secondary {
            background: #e2e8f0;
            color: #475569;
        }

        /* FORMULARIOS GENERALES */

        .form-control,
        .form-select {
            display: block;
            width: 100%;
            padding: 10px 12px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: var(--siglac-text);
            font-size: 13px;
            line-height: 1.5;
            transition:
                border-color var(--siglac-transition),
                box-shadow var(--siglac-transition);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #60a5fa;
            outline: none;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
        }

        .form-control:disabled,
        .form-select:disabled {
            background: #f1f5f9;
            color: #64748b;
            cursor: not-allowed;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        input[type="checkbox"],
        input[type="radio"] {
            accent-color: #2563eb;
        }

        /* FORMULARIOS DE BÚSQUEDA */

        .search-form {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-form input {
            flex: 1;
            min-width: 160px;
            max-width: 400px;
            padding: 10px 13px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #334155;
            font-size: 13px;
            transition:
                border-color var(--siglac-transition),
                box-shadow var(--siglac-transition);
        }

        .search-form input:focus {
            outline: none;
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
        }

        /* DISEÑO RESPONSIVO */

        @media (max-width: 1200px) {
            :root {
                --siglac-sidebar-width: 245px;
            }

            .content {
                padding: 24px;
            }

            .sidebar {
                padding-left: 11px;
                padding-right: 11px;
            }
        }

        @media (max-width: 1000px) {
            .topbar {
                padding-left: 20px;
                padding-right: 20px;
            }

            .content {
                padding: 22px;
            }

            .page-header {
                align-items: flex-start;
                flex-wrap: wrap;
            }
        }

        @media (max-width: 800px) {
            :root {
                --siglac-header-height: 70px;
                --siglac-sidebar-width: 265px;
            }

            .topbar {
                min-height: var(--siglac-header-height);
                padding: 10px 16px;
                gap: 12px;
            }

            .siglac-mobile-toggle {
                display: inline-flex;
            }

            .sidebar {
                position: fixed;
                left: 0;
                top: var(--siglac-header-height);
                bottom: 0;
                height: calc(100vh - var(--siglac-header-height));
                width: var(--siglac-sidebar-width);
                max-width: 85vw;
                transform: translateX(-100%);
                visibility: hidden;
                transition:
                    transform .25s ease,
                    visibility .25s ease;
                box-shadow: 8px 0 25px rgba(15, 23, 42, .10);
            }

            .sidebar.siglac-sidebar-open {
                transform: translateX(0);
                visibility: visible;
            }

            .siglac-sidebar-overlay {
                position: fixed;
                inset: var(--siglac-header-height) 0 0 0;
                background: rgba(15, 23, 42, .42);
                z-index: 85;
                border: 0;
                padding: 0;
                width: 100%;
                cursor: pointer;
            }

            .siglac-sidebar-overlay:not([hidden]) {
                display: block;
            }

            body.siglac-menu-open {
                overflow: hidden;
            }

            .content {
                width: 100%;
                padding: 20px;
            }

            .user-info {
                display: none;
            }

            .siglac-user-avatar {
                width: 36px;
                height: 36px;
                font-size: 12px;
            }

            .siglac-brand-logo {
                width: 46px;
                height: 46px;
            }

            .brand h1 {
                font-size: 20px;
            }

            .brand span {
                font-size: 10px;
            }

            .page-header h2 {
                font-size: 22px;
            }
        }

        @media (max-width: 480px) {
            .topbar {
                padding-left: 11px;
                padding-right: 11px;
                gap: 8px;
            }

            .siglac-header-left {
                gap: 9px;
            }

            .brand {
                gap: 8px;
            }

            .siglac-brand-logo {
                display: flex;
                width: 36px;
                height: 36px;
                padding: 1px;
            }

            .brand h1 {
                font-size: 19px;
            }

            .brand span {
                font-size: 9px;
            }

            .user-area {
                gap: 8px;
            }

            .siglac-user-avatar {
                width: 33px;
                height: 33px;
            }

            .logout {
                padding: 9px;
            }

            .logout .siglac-logout-text {
                display: none;
            }

            .logout .siglac-icon {
                width: 19px;
                height: 19px;
            }

            .content {
                padding: 15px;
            }

            .card {
                padding: 17px;
            }

            .page-header {
                gap: 13px;
                margin-bottom: 20px;
            }

            .page-header h2 {
                font-size: 21px;
            }

            .search-form input {
                width: 100%;
                max-width: none;
            }

            th,
            td {
                padding: 10px;
                font-size: 12px;
            }
        }

        @media (max-width: 360px) {
            .siglac-user-avatar {
                display: none;
            }
        }

        /* ACCESIBILIDAD Y MOVIMIENTO REDUCIDO */

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .sidebar,
            .sidebar a,
            .sidebar-toggle,
            .sidebar-arrow,
            .siglac-module-row,
            .siglac-module-expand,
            .siglac-nav-icon,
            .logout,
            .btn,
            .form-control,
            .form-select,
            .search-form input,
            tbody tr {
                transition: none;
            }
        }
    </style>
</head>
<body>
    {{-- BIBLIOTECA LOCAL DE ICONOS SVG --}}

<svg
    class="siglac-icon-library"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    focusable="false"
>
    <symbol id="siglac-icon-brand" viewBox="0 0 24 24">
        <path d="M3 9l9-5 9 5-9 5-9-5z"/>
        <path d="M7 11.5V17c3 3 7 3 10 0v-5.5"/>
        <path d="M21 9v6"/>
    </symbol>

    <symbol id="siglac-icon-home" viewBox="0 0 24 24">
        <path d="M3 10.5L12 3l9 7.5"/>
        <path d="M5 9v12h14V9"/>
        <path d="M9 21v-7h6v7"/>
    </symbol>

    <symbol id="siglac-icon-users" viewBox="0 0 24 24">
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
    </symbol>

    <symbol id="siglac-icon-security" viewBox="0 0 24 24">
        <path d="M12 3l8 3v6c0 5-4 8-8 10-4-2-8-5-8-10V6l8-3z"/>
        <path d="M8.5 12l2.5 2.5 4.5-5"/>
    </symbol>

    <symbol id="siglac-icon-academic" viewBox="0 0 24 24">
        <path d="M3 9l9-5 9 5-9 5-9-5z"/>
        <path d="M7 11.5V17c3 3 7 3 10 0v-5.5"/>
        <path d="M21 9v6"/>
    </symbol>

    <symbol id="siglac-icon-documents" viewBox="0 0 24 24">
        <path d="M3 7a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9H3V7z"/>
        <path d="M3 11h18"/>
    </symbol>

    <symbol id="siglac-icon-search" viewBox="0 0 24 24">
        <circle cx="10.5" cy="10.5" r="6.5"/>
        <path d="M16 16l5 5"/>
    </symbol>

    <symbol id="siglac-icon-requests" viewBox="0 0 24 24">
        <rect x="5" y="4" width="14" height="17" rx="2"/>
        <rect x="9" y="2" width="6" height="4" rx="1"/>
        <path d="M9 11h6M9 15h6M9 18h4"/>
    </symbol>

    <symbol id="siglac-icon-remediation" viewBox="0 0 24 24">
        <path d="M12 5c-3-2-6-2-10-1v15c4-1 7-1 10 1 3-2 6-2 10-1V4c-4-1-7-1-10 1z"/>
        <path d="M12 5v15"/>
        <path d="M15 11l2 2 3-4"/>
    </symbol>

    <symbol id="siglac-icon-reports" viewBox="0 0 24 24">
        <path d="M4 3v17h17"/>
        <path d="M8 16v-5M13 16V7M18 16V4"/>
    </symbol>

    <symbol id="siglac-icon-chevron" viewBox="0 0 24 24">
        <path d="M6 9l6 6 6-6"/>
    </symbol>

    <symbol id="siglac-icon-menu" viewBox="0 0 24 24">
        <path d="M4 6h16M4 12h16M4 18h16"/>
    </symbol>

    <symbol id="siglac-icon-logout" viewBox="0 0 24 24">
        <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5"/>
        <path d="M9 12h12M16 7l5 5-5 5"/>
    </symbol>

    <symbol id="siglac-icon-check" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9"/>
        <path d="M8 12l3 3 5-6"/>
    </symbol>

    <symbol id="siglac-icon-error" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9"/>
        <path d="M9 9l6 6M15 9l-6 6"/>
    </symbol>

    <symbol id="siglac-icon-warning" viewBox="0 0 24 24">
        <path d="M12 3L2 20h20L12 3z"/>
        <path d="M12 9v4M12 17h.01"/>
    </symbol>

    <symbol id="siglac-icon-info" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 11v6M12 7h.01"/>
    </symbol>
</svg>

{{-- CONFIGURACIÓN DEL USUARIO AUTENTICADO --}}

@php

    $siglacUsuario = auth()->user();

    $siglacPartesNombre = preg_split(
        '/\s+/u',
        trim((string) $siglacUsuario->name),
        -1,
        PREG_SPLIT_NO_EMPTY
    ) ?: [];

    $siglacIniciales = '';

    foreach (array_slice($siglacPartesNombre, 0, 2) as $siglacParteNombre) {

        $siglacIniciales .= mb_strtoupper(
            mb_substr($siglacParteNombre, 0, 1, 'UTF-8'),
            'UTF-8'
        );

    }

    if ($siglacIniciales === '') {
        $siglacIniciales = 'U';
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESO AL DASHBOARD
    |--------------------------------------------------------------------------
    */

    $siglacInicioActivo = request()->routeIs('dashboard');

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE LOS OCHO MÓDULOS DEL SIGLAC
    |--------------------------------------------------------------------------
    |
    | Cada módulo dispone de un acceso principal.
    |
    | Los módulos desplegables disponen adicionalmente de una flecha
    | independiente para abrir o cerrar sus submenús.
    |
    | Se mantienen las rutas y los permisos originales.
    |
    */

    $siglacModulos = [

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 01 - USUARIOS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '01',
            'id' => 'usuarios-menu',
            'titulo' => 'Usuarios',
            'tipo' => 'directo',
            'icono' => 'users',
            'clase' => 'siglac-module-users',
            'enlaces' => [
                [
                    'titulo' => 'Usuarios',
                    'ruta' => 'usuarios.index',
                    'patron' => 'usuarios.*',
                    'permiso' => 'usuarios.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 02 - ROLES Y PERMISOS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '02',
            'id' => 'roles-permisos-menu',
            'titulo' => 'Roles y permisos',
            'tipo' => 'desplegable',
            'icono' => 'security',
            'clase' => 'siglac-module-security',
            'enlaces' => [
                [
                    'titulo' => 'Roles',
                    'ruta' => 'roles.index',
                    'patron' => 'roles.*',
                    'permiso' => 'roles.ver',
                ],
                [
                    'titulo' => 'Permisos',
                    'ruta' => 'permisos.index',
                    'patron' => 'permisos.*',
                    'permiso' => 'permisos.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 03 - DATOS ACADÉMICOS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '03',
            'id' => 'academicos-menu',
            'titulo' => 'Datos académicos',
            'tipo' => 'desplegable',
            'icono' => 'academic',
            'clase' => 'siglac-module-academic',
            'enlaces' => [
                [
                    'titulo' => 'Estudiantes',
                    'ruta' => 'estudiantes.index',
                    'patron' => 'estudiantes.*',
                    'permiso' => 'estudiantes.ver',
                ],
                [
                    'titulo' => 'Instituciones',
                    'ruta' => 'instituciones.index',
                    'patron' => 'instituciones.*',
                    'permiso' => 'instituciones.ver',
                ],
                [
                    'titulo' => 'Niveles',
                    'ruta' => 'niveles.index',
                    'patron' => 'niveles.*',
                    'permiso' => 'niveles.ver',
                ],
                [
                    'titulo' => 'Grados',
                    'ruta' => 'grados.index',
                    'patron' => 'grados.*',
                    'permiso' => 'grados.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 04 - GESTIÓN DOCUMENTAL
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '04',
            'id' => 'documental-menu',
            'titulo' => 'Gestión documental',
            'tipo' => 'desplegable',
            'icono' => 'documents',
            'clase' => 'siglac-module-documents',
            'enlaces' => [
                [
                    'titulo' => 'Actas históricas',
                    'ruta' => 'actas.index',
                    'patron' => 'actas.*',
                    'permiso' => 'actas.ver',
                ],
                [
                    'titulo' => 'Certificados',
                    'ruta' => 'certificados.index',
                    'patron' => 'certificados.*',
                    'permiso' => 'certificados.ver',
                ],
                [
                    'titulo' => 'Digitalización OCR',
                    'ruta' => 'digitalizaciones.index',
                    'patron' => 'digitalizaciones.*',
                    'permiso' => 'digitalizaciones.ver',
                ],
                [
                    'titulo' => 'Ubicaciones',
                    'ruta' => 'ubicaciones.index',
                    'patron' => 'ubicaciones.*',
                    'permiso' => 'ubicaciones.ver',
                ],
                [
                    'titulo' => 'Tipos de acta',
                    'ruta' => 'tipos-acta.index',
                    'patron' => 'tipos-acta.*',
                    'permiso' => 'tipos_acta.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 05 - BÚSQUEDA Y LOCALIZACIÓN
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '05',
            'id' => 'busqueda-menu',
            'titulo' => 'Búsqueda y localización',
            'tipo' => 'directo',
            'icono' => 'search',
            'clase' => 'siglac-module-search',
            'enlaces' => [
                [
                    'titulo' => 'Búsqueda y localización',
                    'ruta' => 'busqueda.index',
                    'patron' => 'busqueda.*',
                    'permiso' => 'busquedas.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 06 - GESTIÓN DE SOLICITUDES
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '06',
            'id' => 'solicitudes-menu',
            'titulo' => 'Gestión de solicitudes',
            'tipo' => 'directo',
            'icono' => 'requests',
            'clase' => 'siglac-module-requests',
            'enlaces' => [
                [
                    'titulo' => 'Gestión de solicitudes',
                    'ruta' => 'solicitudes.index',
                    'patron' => 'solicitudes.*',
                    'permiso' => 'solicitudes.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 07 - SUBSANACIONES
        |--------------------------------------------------------------------------
        |
        | Subsanaciones es el acceso principal del módulo.
        |
        | No debe repetirse dentro del submenú cuando ya se encuentra
        | disponible mediante el enlace principal.
        |
        | Los submenús complementarios son:
        |
        | - Cursos desaprobados.
        | - Asignaturas.
        |
        */

        [
            'numero' => '07',
            'id' => 'subsanaciones-menu',
            'titulo' => 'Subsanaciones',
            'tipo' => 'desplegable',
            'icono' => 'remediation',
            'clase' => 'siglac-module-remediation',
            'enlaces' => [
                [
                    'titulo' => 'Subsanaciones',
                    'ruta' => 'subsanaciones.index',
                    'patron' => 'subsanaciones.*',
                    'permiso' => 'subsanaciones.ver',
                ],
                [
                    'titulo' => 'Cursos desaprobados',
                    'ruta' => 'cursos-desaprobados.index',
                    'patron' => 'cursos-desaprobados.*',
                    'permiso' => 'cursos_desaprobados.ver',
                ],
                [
                    'titulo' => 'Asignaturas',
                    'ruta' => 'asignaturas.index',
                    'patron' => 'asignaturas.*',
                    'permiso' => 'asignaturas.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | MÓDULO 08 - REPORTES Y ESTADÍSTICAS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '08',
            'id' => 'reportes-menu',
            'titulo' => 'Reportes y estadísticas',
            'tipo' => 'directo',
            'icono' => 'reports',
            'clase' => 'siglac-module-reports',
            'enlaces' => [
                [
                    'titulo' => 'Reportes y estadísticas',
                    'ruta' => 'reportes.index',
                    'patron' => 'reportes.*',
                    'permiso' => 'reportes.ver',
                ],
            ],
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | FILTRADO DE MÓDULOS SEGÚN RUTAS Y PERMISOS
    |--------------------------------------------------------------------------
    */

    $siglacModulosVisibles = [];

    foreach ($siglacModulos as $siglacModulo) {

        $siglacEnlacesPermitidos = [];

        foreach ($siglacModulo['enlaces'] as $siglacEnlace) {

            $siglacRutaDisponible =
                \Illuminate\Support\Facades\Route::has(
                    $siglacEnlace['ruta']
                );

            if (!$siglacRutaDisponible) {
                continue;
            }

            $siglacTienePermiso =
                $siglacEnlace['permiso'] === null ||
                $siglacUsuario->hasPermission(
                    $siglacEnlace['permiso']
                );

            if (!$siglacTienePermiso) {
                continue;
            }

            $siglacEnlace['activo'] = request()->routeIs(
                $siglacEnlace['patron']
            );

            $siglacEnlacesPermitidos[] = $siglacEnlace;

        }

        /*
        |--------------------------------------------------------------------------
        | OCULTAR MÓDULOS SIN ACCESOS AUTORIZADOS
        |--------------------------------------------------------------------------
        */

        if (count($siglacEnlacesPermitidos) === 0) {
            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | IDENTIFICACIÓN DEL MÓDULO ACTIVO
        |--------------------------------------------------------------------------
        */

        $siglacModuloActivo = false;

        foreach ($siglacEnlacesPermitidos as $siglacEnlace) {

            if ($siglacEnlace['activo']) {

                $siglacModuloActivo = true;

                break;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | DETERMINACIÓN DEL ACCESO PRINCIPAL
        |--------------------------------------------------------------------------
        |
        | Se utiliza el primer acceso autorizado del módulo.
        |
        | Si el usuario no tiene permiso sobre el acceso habitual,
        | se selecciona el siguiente acceso disponible.
        |
        */

        $siglacAccesoPrincipal = $siglacEnlacesPermitidos[0];

        /*
        |--------------------------------------------------------------------------
        | CONSTRUCCIÓN DE LOS SUBMENÚS
        |--------------------------------------------------------------------------
        |
        | Se conservan los nombres específicos de los submenús de
        | Roles y permisos, Datos académicos y Gestión documental.
        |
        | En Subsanaciones se elimina únicamente el enlace duplicado
        | cuando coincide con el acceso principal.
        |
        */

        $siglacSubmenus = [];

        if ($siglacModulo['tipo'] === 'desplegable') {

            foreach ($siglacEnlacesPermitidos as $siglacEnlace) {

                $siglacEsSubsanacionDuplicada =
                    $siglacModulo['numero'] === '07' &&
                    $siglacEnlace['ruta'] === 'subsanaciones.index' &&
                    $siglacAccesoPrincipal['ruta'] === 'subsanaciones.index';

                if ($siglacEsSubsanacionDuplicada) {
                    continue;
                }

                $siglacSubmenus[] = $siglacEnlace;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | DETERMINAR SI EXISTEN SUBMENÚS ADICIONALES
        |--------------------------------------------------------------------------
        */

        $siglacTieneSubmenus =
            $siglacModulo['tipo'] === 'desplegable' &&
            count($siglacSubmenus) > 0;

        /*
        |--------------------------------------------------------------------------
        | CONFIGURACIÓN FINAL DEL MÓDULO VISIBLE
        |--------------------------------------------------------------------------
        */

        $siglacModulo['enlaces'] = $siglacEnlacesPermitidos;

        $siglacModulo['principal'] = $siglacAccesoPrincipal;

        $siglacModulo['submenus'] = $siglacSubmenus;

        $siglacModulo['tiene_submenus'] = $siglacTieneSubmenus;

        $siglacModulo['activo'] = $siglacModuloActivo;

        $siglacModulo['abierto'] =
            $siglacTieneSubmenus &&
            $siglacModuloActivo;

        $siglacModulosVisibles[] = $siglacModulo;

    }

@endphp

{{-- BARRA SUPERIOR INSTITUCIONAL --}}

<header class="topbar">

    <div class="siglac-header-left">

        <button
            type="button"
            id="siglac-mobile-toggle"
            class="siglac-mobile-toggle"
            aria-label="Abrir menú de navegación"
            aria-controls="siglac-sidebar"
            aria-expanded="false"
        >
            <svg class="siglac-icon" aria-hidden="true">
                <use href="#siglac-icon-menu"></use>
            </svg>
        </button>

        <div class="brand">

            <div class="siglac-brand-logo">

                <img
                    src="{{ asset('images/logo-ugel.webp') }}"
                    alt="Logo institucional de la UGEL N.° 08 – Cañete"
                    width="56"
                    height="56"
                >

            </div>

            <div class="siglac-brand-text">

                <h1>SIGLAC</h1>

                <span>UGEL N.° 08 – Cañete</span>

            </div>

        </div>

    </div>

    <div class="user-area">

        <div class="siglac-user-profile">

            <div
                class="siglac-user-avatar"
                aria-hidden="true"
            >
                {{ $siglacIniciales }}
            </div>

            <div class="user-info">

                <strong title="{{ $siglacUsuario->name }}">
                    {{ $siglacUsuario->name }}
                </strong>

                <span title="{{ $siglacUsuario->email }}">
                    {{ $siglacUsuario->email }}
                </span>

            </div>

        </div>

        <form
            method="POST"
            action="{{ route('logout') }}"
            class="siglac-logout-form"
        >

            @csrf

            <button
                class="logout"
                type="submit"
                aria-label="Cerrar sesión"
                title="Cerrar sesión"
            >

                <svg class="siglac-icon" aria-hidden="true">
                    <use href="#siglac-icon-logout"></use>
                </svg>

                <span class="siglac-logout-text">
                    Cerrar sesión
                </span>

            </button>

        </form>

    </div>

</header>

{{-- FONDO DEL MENÚ MÓVIL --}}

<button
    type="button"
    id="siglac-sidebar-overlay"
    class="siglac-sidebar-overlay"
    aria-label="Cerrar menú de navegación"
    tabindex="-1"
    hidden
></button>

<div class="layout">

    {{-- MENÚ LATERAL DEL SIGLAC --}}

    <aside
        id="siglac-sidebar"
        class="sidebar"
        aria-label="Menú lateral del SIGLAC"
    >

        <nav aria-label="Navegación principal">

            {{-- ACCESO AL DASHBOARD --}}

            <div class="siglac-sidebar-caption">
                Navegación principal
            </div>

            @if (\Illuminate\Support\Facades\Route::has('dashboard'))

                <div class="sidebar-section siglac-module-home">

                    <a
                        href="{{ route('dashboard') }}"
                        class="{{ $siglacInicioActivo ? 'active' : '' }}"
                        @if ($siglacInicioActivo)
                            aria-current="page"
                        @endif
                    >

                        <span class="siglac-nav-icon">

                            <svg
                                class="siglac-icon"
                                aria-hidden="true"
                            >
                                <use href="#siglac-icon-home"></use>
                            </svg>

                        </span>

                        <span class="siglac-nav-label">
                            Inicio
                        </span>

                    </a>

                </div>

            @endif

            {{-- OCHO MÓDULOS DEL SISTEMA --}}

            @if (count($siglacModulosVisibles) > 0)

                <div class="siglac-sidebar-divider"></div>

                <div class="siglac-sidebar-caption siglac-sidebar-caption-secondary">
                    Módulos del sistema
                </div>

                @foreach ($siglacModulosVisibles as $siglacModulo)

                    <div
                        class="sidebar-section {{ $siglacModulo['clase'] }}"
                        data-siglac-module="{{ $siglacModulo['numero'] }}"
                    >

                        {{-- MÓDULOS SIN SUBMENÚS --}}

                        @if (!$siglacModulo['tiene_submenus'])

                            <a
                                href="{{ route($siglacModulo['principal']['ruta']) }}"
                                class="{{ $siglacModulo['activo'] ? 'active' : '' }}"
                                title="Ir a {{ $siglacModulo['principal']['titulo'] }}"
                                @if ($siglacModulo['principal']['activo'])
                                    aria-current="page"
                                @endif
                            >

                                <span class="siglac-nav-icon">

                                    <svg
                                        class="siglac-icon"
                                        aria-hidden="true"
                                    >
                                        <use href="#siglac-icon-{{ $siglacModulo['icono'] }}"></use>
                                    </svg>

                                </span>

                                <span class="siglac-nav-label">

                                    <span class="siglac-module-number">
                                        {{ $siglacModulo['numero'] }}.
                                    </span>

                                    {{ $siglacModulo['titulo'] }}

                                </span>

                            </a>

                        @else

                            {{-- MÓDULOS CON NAVEGACIÓN INDEPENDIENTE --}}

                            <div
                                class="siglac-module-row {{ $siglacModulo['activo'] ? 'siglac-module-active' : '' }}"
                            >

                                {{-- ACCESO PRINCIPAL DEL MÓDULO --}}

                                <a
                                    href="{{ route($siglacModulo['principal']['ruta']) }}"
                                    class="siglac-module-link"
                                    title="Ir a {{ $siglacModulo['principal']['titulo'] }}"
                                    @if ($siglacModulo['principal']['activo'])
                                        aria-current="page"
                                    @endif
                                >

                                    <span class="siglac-nav-icon">

                                        <svg
                                            class="siglac-icon"
                                            aria-hidden="true"
                                        >
                                            <use href="#siglac-icon-{{ $siglacModulo['icono'] }}"></use>
                                        </svg>

                                    </span>

                                    <span class="siglac-nav-label">

                                        <span class="siglac-module-number">
                                            {{ $siglacModulo['numero'] }}.
                                        </span>

                                        {{ $siglacModulo['titulo'] }}

                                    </span>

                                </a>

                                {{-- FLECHA INDEPENDIENTE DE EXPANSIÓN --}}

                                <button
                                    type="button"
                                    class="siglac-module-expand"
                                    data-sidebar-toggle="{{ $siglacModulo['id'] }}"
                                    data-module-title="{{ $siglacModulo['titulo'] }}"
                                    aria-controls="{{ $siglacModulo['id'] }}"
                                    aria-expanded="{{ $siglacModulo['abierto'] ? 'true' : 'false' }}"
                                    aria-label="{{ $siglacModulo['abierto'] ? 'Contraer' : 'Desplegar' }} submenús de {{ $siglacModulo['titulo'] }}"
                                    title="{{ $siglacModulo['abierto'] ? 'Contraer' : 'Desplegar' }} submenús"
                                >

                                    <span
                                        class="sidebar-arrow"
                                        aria-hidden="true"
                                    >

                                        <svg class="siglac-icon">
                                            <use href="#siglac-icon-chevron"></use>
                                        </svg>

                                    </span>

                                </button>

                            </div>

                            {{-- SUBMENÚS AUTORIZADOS DEL MÓDULO --}}

                            <div
                                id="{{ $siglacModulo['id'] }}"
                                class="sidebar-menu"
                                @if (!$siglacModulo['abierto'])
                                    hidden
                                @endif
                            >

                                @foreach ($siglacModulo['submenus'] as $siglacEnlace)

                                    <a
                                        href="{{ route($siglacEnlace['ruta']) }}"
                                        class="{{ $siglacEnlace['activo'] ? 'active' : '' }}"
                                        @if ($siglacEnlace['activo'] && !$siglacModulo['principal']['activo'])
                                            aria-current="page"
                                        @endif
                                    >

                                        <span>
                                            {{ $siglacEnlace['titulo'] }}
                                        </span>

                                    </a>

                                @endforeach

                            </div>

                        @endif

                    </div>

                @endforeach

            @endif

        </nav>

        {{-- IDENTIDAD INSTITUCIONAL INFERIOR --}}

        <div class="siglac-sidebar-footer">

            <div class="siglac-sidebar-footer-card">

                <div class="siglac-sidebar-footer-title">

                    <svg
                        class="siglac-icon"
                        aria-hidden="true"
                    >
                        <use href="#siglac-icon-security"></use>
                    </svg>

                    SIGLAC

                </div>

                <p class="siglac-sidebar-footer-text">
                    Sistema Web de Gestión y Localización de Actas
                    y Certificados Históricos.
                </p>

                <p
                    class="siglac-sidebar-footer-text"
                    style="margin-top: 7px;"
                >
                    UGEL N.° 08 – Cañete
                </p>

            </div>

        </div>

    </aside>

    {{-- CONTENIDO PRINCIPAL DEL SISTEMA --}}

    <main class="content" id="siglac-main-content">

        {{-- MENSAJE DE ÉXITO --}}

        @if (session('success'))

            <div
                class="alert alert-success"
                role="status"
            >

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#siglac-icon-check"></use>
                </svg>

                <div>
                    {{ session('success') }}
                </div>

            </div>

        @endif

        {{-- MENSAJE DE ERROR --}}

        @if (session('error'))

            <div
                class="alert alert-error"
                role="alert"
            >

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#siglac-icon-error"></use>
                </svg>

                <div>
                    {{ session('error') }}
                </div>

            </div>

        @endif

        {{-- MENSAJE DE ADVERTENCIA --}}

        @if (session('warning'))

            <div
                class="alert alert-warning"
                role="alert"
            >

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#siglac-icon-warning"></use>
                </svg>

                <div>
                    {{ session('warning') }}
                </div>

            </div>

        @endif

        {{-- MENSAJE INFORMATIVO --}}

        @if (session('info'))

            <div
                class="alert alert-info"
                role="status"
            >

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#siglac-icon-info"></use>
                </svg>

                <div>
                    {{ session('info') }}
                </div>

            </div>

        @endif

        {{--
            MÓDULO 08 - BARRA REUTILIZABLE DE EXPORTACIONES

            Solamente se incluye en las interfaces de reportes.
            Se conservan las verificaciones de permisos.
        --}}

        @if (request()->routeIs('reportes.*'))

            @include('reportes.partials.exportaciones')

        @endif

        {{-- CONTENIDO ESPECÍFICO DE CADA MÓDULO --}}

        @yield('content')

    </main>

</div>

{{-- FUNCIONAMIENTO DE LA NAVEGACIÓN --}}

<script>

    (function () {

        'use strict';

        /*
        |--------------------------------------------------------------------------
        | SECCIONES DESPLEGABLES INDEPENDIENTES
        |--------------------------------------------------------------------------
        |
        | El evento de expansión se aplica únicamente a los botones
        | que contienen el atributo data-sidebar-toggle.
        |
        | Los enlaces principales conservan su navegación normal.
        |
        */

        document
            .querySelectorAll('[data-sidebar-toggle]')
            .forEach(function (button) {

                button.addEventListener('click', function () {

                    const menuId = button.getAttribute(
                        'data-sidebar-toggle'
                    );

                    const menu = document.getElementById(menuId);

                    if (!menu) {
                        return;
                    }

                    const estaAbierto =
                        button.getAttribute('aria-expanded') === 'true';

                    const nuevoEstado = !estaAbierto;

                    const tituloModulo =
                        button.getAttribute('data-module-title') ||
                        'este módulo';

                    button.setAttribute(
                        'aria-expanded',
                        nuevoEstado ? 'true' : 'false'
                    );

                    button.setAttribute(
                        'aria-label',
                        (nuevoEstado ? 'Contraer' : 'Desplegar') +
                        ' submenús de ' +
                        tituloModulo
                    );

                    button.setAttribute(
                        'title',
                        nuevoEstado
                            ? 'Contraer submenús'
                            : 'Desplegar submenús'
                    );

                    menu.hidden = !nuevoEstado;

                });

            });

        /*
        |--------------------------------------------------------------------------
        | NAVEGACIÓN EN DISPOSITIVOS MÓVILES
        |--------------------------------------------------------------------------
        */

        const sidebar = document.getElementById(
            'siglac-sidebar'
        );

        const mobileToggle = document.getElementById(
            'siglac-mobile-toggle'
        );

        const overlay = document.getElementById(
            'siglac-sidebar-overlay'
        );

        const mediaMovil = window.matchMedia(
            '(max-width: 800px)'
        );

        if (!sidebar || !mobileToggle || !overlay) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | CONSULTAR EL ESTADO DEL MENÚ MÓVIL
        |--------------------------------------------------------------------------
        */

        function menuEstaAbierto() {

            return sidebar.classList.contains(
                'siglac-sidebar-open'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | ABRIR EL MENÚ MÓVIL
        |--------------------------------------------------------------------------
        */

        function abrirMenuMovil() {

            if (!mediaMovil.matches) {
                return;
            }

            sidebar.classList.add(
                'siglac-sidebar-open'
            );

            mobileToggle.setAttribute(
                'aria-expanded',
                'true'
            );

            mobileToggle.setAttribute(
                'aria-label',
                'Cerrar menú de navegación'
            );

            overlay.hidden = false;

            document.body.classList.add(
                'siglac-menu-open'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | CERRAR EL MENÚ MÓVIL
        |--------------------------------------------------------------------------
        */

        function cerrarMenuMovil(devolverFoco = false) {

            const estabaAbierto = menuEstaAbierto();

            sidebar.classList.remove(
                'siglac-sidebar-open'
            );

            mobileToggle.setAttribute(
                'aria-expanded',
                'false'
            );

            mobileToggle.setAttribute(
                'aria-label',
                'Abrir menú de navegación'
            );

            overlay.hidden = true;

            document.body.classList.remove(
                'siglac-menu-open'
            );

            if (
                devolverFoco &&
                estabaAbierto &&
                mediaMovil.matches
            ) {

                mobileToggle.focus();

            }

        }

        /*
        |--------------------------------------------------------------------------
        | BOTÓN DE APERTURA Y CIERRE
        |--------------------------------------------------------------------------
        */

        mobileToggle.addEventListener(
            'click',
            function () {

                if (menuEstaAbierto()) {

                    cerrarMenuMovil();

                } else {

                    abrirMenuMovil();

                }

            }
        );

        /*
        |--------------------------------------------------------------------------
        | CIERRE MEDIANTE EL FONDO SUPERPUESTO
        |--------------------------------------------------------------------------
        */

        overlay.addEventListener(
            'click',
            function () {

                cerrarMenuMovil(true);

            }
        );

        /*
        |--------------------------------------------------------------------------
        | CERRAR MENÚ MEDIANTE LA TECLA ESCAPE
        |--------------------------------------------------------------------------
        */

        document.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key === 'Escape' &&
                    mediaMovil.matches &&
                    menuEstaAbierto()
                ) {

                    cerrarMenuMovil(true);

                }

            }
        );

        /*
        |--------------------------------------------------------------------------
        | CERRAR MENÚ AL SELECCIONAR UN ENLACE
        |--------------------------------------------------------------------------
        |
        | Se aplica a los accesos principales y a los submenús.
        |
        | Los botones de expansión no cierran el menú móvil.
        |
        */

        sidebar
            .querySelectorAll('a[href]')
            .forEach(function (link) {

                link.addEventListener(
                    'click',
                    function () {

                        if (mediaMovil.matches) {

                            cerrarMenuMovil();

                        }

                    }
                );

            });

        /*
        |--------------------------------------------------------------------------
        | RESTABLECER EL MENÚ AL CAMBIAR EL TAMAÑO DE PANTALLA
        |--------------------------------------------------------------------------
        */

        function actualizarNavegacionResponsiva() {

            if (!mediaMovil.matches) {

                cerrarMenuMovil();

            }

        }

        if (typeof mediaMovil.addEventListener === 'function') {

            mediaMovil.addEventListener(
                'change',
                actualizarNavegacionResponsiva
            );

        } else if (typeof mediaMovil.addListener === 'function') {

            mediaMovil.addListener(
                actualizarNavegacionResponsiva
            );

        }

        /*
        |--------------------------------------------------------------------------
        | RESTABLECER ESTADO AL REGRESAR MEDIANTE EL NAVEGADOR
        |--------------------------------------------------------------------------
        */

        window.addEventListener(
            'pageshow',
            function () {

                cerrarMenuMovil();

            }
        );

    })();

</script>

</body>
</html>