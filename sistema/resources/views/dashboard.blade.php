@extends('layouts.app')

@section('title', 'Dashboard | SIGLAC')

@section('content')

<style>

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD PRINCIPAL DEL SIGLAC
    |--------------------------------------------------------------------------
    */

    .dashboard-container {
        width: 100%;
        max-width: 1800px;
        margin: 0 auto;
    }

    /*
    |--------------------------------------------------------------------------
    | ENCABEZADO DE BIENVENIDA
    |--------------------------------------------------------------------------
    */

    .welcome-card {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 30px;
        min-height: 210px;
        padding: 32px;
        margin-bottom: 28px;
        background: linear-gradient(
            115deg,
            #102744 0%,
            #17365d 42%,
            #1d4ed8 100%
        );
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 17px;
        color: #ffffff;
        box-shadow: 0 8px 25px rgba(23, 54, 93, .15);
    }

    .welcome-card::before {
        content: "";
        position: absolute;
        z-index: -1;
        width: 340px;
        height: 340px;
        top: -210px;
        right: -30px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .08);
        pointer-events: none;
    }

    .welcome-card::after {
        content: "";
        position: absolute;
        z-index: -1;
        width: 280px;
        height: 280px;
        bottom: -205px;
        right: 120px;
        border: 35px solid rgba(255, 255, 255, .06);
        border-radius: 50%;
        pointer-events: none;
    }

    .welcome-content {
        position: relative;
        flex: 1;
        min-width: 0;
        z-index: 1;
    }

    .welcome-institution {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 14px;
        padding: 6px 11px;
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 20px;
        background: rgba(255, 255, 255, .09);
        color: #dbeafe;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .7px;
        text-transform: uppercase;
    }

    .welcome-institution .siglac-icon {
        width: 15px;
        height: 15px;
    }

    .welcome-card h2 {
        margin: 0 0 12px;
        color: #ffffff;
        font-size: clamp(24px, 2.3vw, 32px);
        font-weight: 700;
        line-height: 1.3;
        letter-spacing: -.5px;
        overflow-wrap: anywhere;
    }

    .welcome-card p {
        max-width: 780px;
        margin: 0;
        color: #dbeafe;
        font-size: 14px;
        line-height: 1.8;
    }

    .welcome-session {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin-top: 20px;
        color: #dcfce7;
        font-size: 12px;
        font-weight: 500;
    }

    .welcome-session-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #4ade80;
        box-shadow: 0 0 0 4px rgba(74, 222, 128, .14);
    }

    /*
    |--------------------------------------------------------------------------
    | ENCABEZADO DE LOS MÓDULOS
    |--------------------------------------------------------------------------
    */

    .dashboard-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 20px;
    }

    .dashboard-section-heading {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .dashboard-section-line {
        width: 4px;
        height: 42px;
        flex-shrink: 0;
        border-radius: 6px;
        background: linear-gradient(
            180deg,
            #2563eb,
            #0891b2
        );
    }

    .dashboard-section-heading h2 {
        margin: 0;
        color: #17365d;
        font-size: 21px;
        font-weight: 700;
        letter-spacing: -.3px;
    }

    .dashboard-section-heading p {
        margin: 4px 0 0;
        color: #64748b;
        font-size: 12px;
        line-height: 1.5;
    }

    .dashboard-module-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .dashboard-module-count .siglac-icon {
        width: 16px;
        height: 16px;
        color: #2563eb;
    }

    /*
    |--------------------------------------------------------------------------
    | DISTRIBUCIÓN DE LAS TARJETAS
    |--------------------------------------------------------------------------
    */

    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        align-items: stretch;
    }

    /*
    |--------------------------------------------------------------------------
    | COLORES DE LOS MÓDULOS
    |--------------------------------------------------------------------------
    */

    .dashboard-module-users {
        --module-color: #2563eb;
        --module-light: #eff6ff;
        --module-border: #bfdbfe;
        --module-accent: #60a5fa;
    }

    .dashboard-module-security {
        --module-color: #7c3aed;
        --module-light: #f5f3ff;
        --module-border: #ddd6fe;
        --module-accent: #a78bfa;
    }

    .dashboard-module-academic {
        --module-color: #0369a1;
        --module-light: #f0f9ff;
        --module-border: #bae6fd;
        --module-accent: #38bdf8;
    }

    .dashboard-module-documents {
        --module-color: #047857;
        --module-light: #ecfdf5;
        --module-border: #a7f3d0;
        --module-accent: #34d399;
    }

    .dashboard-module-search {
        --module-color: #0e7490;
        --module-light: #ecfeff;
        --module-border: #a5f3fc;
        --module-accent: #22d3ee;
    }

    .dashboard-module-requests {
        --module-color: #b45309;
        --module-light: #fffbeb;
        --module-border: #fde68a;
        --module-accent: #fbbf24;
    }

    .dashboard-module-remediation {
        --module-color: #be123c;
        --module-light: #fff1f2;
        --module-border: #fecdd3;
        --module-accent: #fb7185;
    }

    .dashboard-module-reports {
        --module-color: #4f46e5;
        --module-light: #eef2ff;
        --module-border: #c7d2fe;
        --module-accent: #818cf8;
    }

    /*
    |--------------------------------------------------------------------------
    | TARJETAS DE LOS MÓDULOS
    |--------------------------------------------------------------------------
    */

    .dashboard-card {
        position: relative;
        display: flex;
        flex-direction: column;
        min-width: 0;
        overflow: hidden;
        padding: 21px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        box-shadow:
            0 3px 8px rgba(15, 23, 42, .025),
            0 7px 18px rgba(15, 23, 42, .035);
        transition:
            transform .22s ease,
            box-shadow .22s ease,
            border-color .22s ease;
    }

    .dashboard-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(
            90deg,
            var(--module-color),
            var(--module-accent)
        );
    }

    .dashboard-card:hover,
    .dashboard-card:focus-within {
        transform: translateY(-3px);
        border-color: var(--module-border);
        box-shadow: 0 10px 25px rgba(15, 23, 42, .08);
    }

    .dashboard-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 18px;
    }

    .dashboard-card-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 53px;
        height: 53px;
        flex-shrink: 0;
        background: var(--module-light);
        color: var(--module-color);
        border: 1px solid var(--module-border);
        border-radius: 13px;
        transition:
            transform .22s ease,
            background .22s ease;
    }

    .dashboard-card-icon .siglac-icon {
        width: 27px;
        height: 27px;
        stroke-width: 1.8;
    }

    .dashboard-card:hover .dashboard-card-icon {
        transform: scale(1.05);
    }

    .dashboard-card-number {
        color: #94a3b8;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .7px;
    }

    .dashboard-card h3 {
        margin: 0 0 9px;
        color: #1e293b;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.4;
    }

    .dashboard-card-description {
        margin: 0 0 17px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.75;
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESOS DIRECTOS
    |--------------------------------------------------------------------------
    */

    .dashboard-quick-links {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 6px;
        margin: 0 0 20px;
    }

    .dashboard-quick-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        max-width: 100%;
        padding: 5px 8px;
        border: 1px solid var(--module-border);
        border-radius: 6px;
        background: var(--module-light);
        color: var(--module-color);
        font-size: 10px;
        font-weight: 600;
        line-height: 1.5;
        text-decoration: none;
        overflow-wrap: anywhere;
        transition:
            background .18s ease,
            color .18s ease,
            border-color .18s ease;
    }

    .dashboard-quick-link:hover {
        background: var(--module-color);
        border-color: var(--module-color);
        color: #ffffff;
    }

    .dashboard-quick-link .siglac-icon {
        width: 12px;
        height: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | PIE DE CADA TARJETA
    |--------------------------------------------------------------------------
    */

    .dashboard-card-footer {
        margin-top: auto;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }

    .dashboard-access-button {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        padding: 10px 12px;
        background: var(--module-light);
        color: var(--module-color);
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
        transition:
            background .18s ease,
            color .18s ease,
            border-color .18s ease;
    }

    .dashboard-access-button:hover {
        background: var(--module-color);
        color: #ffffff;
        border-color: var(--module-color);
    }

    .dashboard-access-button .siglac-icon {
        width: 17px;
        height: 17px;
        transition: transform .18s ease;
    }

    .dashboard-access-button:hover .siglac-icon {
        transform: translateX(3px);
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADO SIN MÓDULOS DISPONIBLES
    |--------------------------------------------------------------------------
    */

    .dashboard-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 45px 25px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        text-align: center;
    }

    .dashboard-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        margin-bottom: 15px;
        border-radius: 16px;
        background: #eff6ff;
        color: #2563eb;
    }

    .dashboard-empty-icon .siglac-icon {
        width: 30px;
        height: 30px;
    }

    .dashboard-empty h3 {
        margin: 0 0 10px;
        color: #17365d;
        font-size: 17px;
    }

    .dashboard-empty p {
        max-width: 480px;
        margin: 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.7;
    }

    /*
    |--------------------------------------------------------------------------
    | PIE INSTITUCIONAL DEL DASHBOARD
    |--------------------------------------------------------------------------
    */

    .dashboard-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 27px;
        padding: 19px 3px 5px;
        border-top: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 11px;
    }

    .dashboard-footer-brand {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .dashboard-footer-logo {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        flex-shrink: 0;
        border-radius: 8px;
        background: #e2e8f0;
        color: #17365d;
    }

    .dashboard-footer-logo .siglac-icon {
        width: 19px;
        height: 19px;
    }

    .dashboard-footer strong {
        display: block;
        color: #17365d;
        font-size: 12px;
        font-weight: 700;
    }

    .dashboard-footer-text {
        margin: 0;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | DISEÑO RESPONSIVO
    |--------------------------------------------------------------------------
    */

    @media (max-width: 1450px) {

        .dashboard-grid {
            gap: 15px;
        }

        .dashboard-card {
            padding: 18px;
        }

        .dashboard-card h3 {
            font-size: 15px;
        }

    }

    @media (max-width: 1250px) {

        .dashboard-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

    }

    @media (max-width: 1050px) {

        .dashboard-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .welcome-card {
            padding: 26px;
        }

    }

    @media (max-width: 800px) {

        .welcome-card {
            min-height: 180px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .dashboard-grid {
            gap: 15px;
        }

    }

    @media (max-width: 580px) {

        .welcome-card {
            min-height: auto;
            padding: 22px;
            border-radius: 13px;
        }

        .welcome-card h2 {
            font-size: 23px;
        }

        .welcome-card p {
            font-size: 13px;
        }

        .welcome-institution {
            font-size: 9px;
        }

        .dashboard-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .dashboard-card {
            padding: 20px;
        }

        .dashboard-card h3 {
            font-size: 16px;
        }

        .dashboard-card-description {
            font-size: 13px;
        }

        .dashboard-section-heading h2 {
            font-size: 19px;
        }

        .dashboard-section-header {
            gap: 12px;
        }

        .dashboard-footer {
            align-items: flex-start;
            flex-direction: column;
        }

    }

    /*
    |--------------------------------------------------------------------------
    | ACCESIBILIDAD
    |--------------------------------------------------------------------------
    */

    @media (prefers-reduced-motion: reduce) {

        .dashboard-card,
        .dashboard-card-icon,
        .dashboard-quick-link,
        .dashboard-access-button,
        .dashboard-access-button .siglac-icon {
            transition: none;
        }

        .dashboard-card:hover,
        .dashboard-card:focus-within,
        .dashboard-card:hover .dashboard-card-icon,
        .dashboard-access-button:hover .siglac-icon {
            transform: none;
        }

    }

</style>

{{-- ICONOS COMPLEMENTARIOS DEL DASHBOARD --}}

<svg
    class="siglac-icon-library"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    focusable="false"
>

    <symbol id="dashboard-icon-users" viewBox="0 0 24 24">
        <circle cx="9" cy="7" r="3"/>
        <path d="M3 20v-2a6 6 0 0 1 12 0v2"/>
        <path d="M16 4a3 3 0 0 1 0 6"/>
        <path d="M17 13a5 5 0 0 1 4 5v2"/>
    </symbol>

    <symbol id="dashboard-icon-arrow" viewBox="0 0 24 24">
        <path d="M4 12h15"/>
        <path d="M13 6l6 6-6 6"/>
    </symbol>

    <symbol id="dashboard-icon-grid" viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1.5"/>
        <rect x="14" y="3" width="7" height="7" rx="1.5"/>
        <rect x="3" y="14" width="7" height="7" rx="1.5"/>
        <rect x="14" y="14" width="7" height="7" rx="1.5"/>
    </symbol>

    <symbol id="dashboard-icon-link" viewBox="0 0 24 24">
        <path d="M7 17L17 7"/>
        <path d="M7 7h10v10"/>
    </symbol>

</svg>

{{-- CONFIGURACIÓN DE LOS MÓDULOS DEL SIGLAC --}}

@php

    $dashboardUsuario = auth()->user();

    $dashboardModulos = [

        /*
        |--------------------------------------------------------------------------
        | 01. USUARIOS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '01',
            'titulo' => 'Usuarios',
            'descripcion' => 'Administración de cuentas, usuarios autorizados y acceso al sistema.',
            'icono' => 'dashboard-icon-users',
            'clase' => 'dashboard-module-users',

            'accesos' => [
                [
                    'titulo' => 'Usuarios',
                    'ruta' => 'usuarios.index',
                    'permiso' => 'usuarios.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 02. ROLES Y PERMISOS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '02',
            'titulo' => 'Roles y permisos',
            'descripcion' => 'Configuración de roles, perfiles de seguridad y permisos de acceso.',
            'icono' => 'siglac-icon-security',
            'clase' => 'dashboard-module-security',

            'accesos' => [
                [
                    'titulo' => 'Roles',
                    'ruta' => 'roles.index',
                    'permiso' => 'roles.ver',
                ],
                [
                    'titulo' => 'Permisos',
                    'ruta' => 'permisos.index',
                    'permiso' => 'permisos.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 03. DATOS ACADÉMICOS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '03',
            'titulo' => 'Datos académicos',
            'descripcion' => 'Administración de estudiantes, instituciones educativas y catálogos académicos.',
            'icono' => 'siglac-icon-academic',
            'clase' => 'dashboard-module-academic',

            'accesos' => [
                [
                    'titulo' => 'Estudiantes',
                    'ruta' => 'estudiantes.index',
                    'permiso' => 'estudiantes.ver',
                ],
                [
                    'titulo' => 'Instituciones',
                    'ruta' => 'instituciones.index',
                    'permiso' => 'instituciones.ver',
                ],
                [
                    'titulo' => 'Niveles',
                    'ruta' => 'niveles.index',
                    'permiso' => 'niveles.ver',
                ],
                [
                    'titulo' => 'Grados',
                    'ruta' => 'grados.index',
                    'permiso' => 'grados.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 04. GESTIÓN DOCUMENTAL
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '04',
            'titulo' => 'Gestión documental',
            'descripcion' => 'Gestión de actas, certificados históricos, ubicaciones físicas y digitalización OCR.',
            'icono' => 'siglac-icon-documents',
            'clase' => 'dashboard-module-documents',

            'accesos' => [
                [
                    'titulo' => 'Actas históricas',
                    'ruta' => 'actas.index',
                    'permiso' => 'actas.ver',
                ],
                [
                    'titulo' => 'Certificados',
                    'ruta' => 'certificados.index',
                    'permiso' => 'certificados.ver',
                ],
                [
                    'titulo' => 'Digitalización OCR',
                    'ruta' => 'digitalizaciones.index',
                    'permiso' => 'digitalizaciones.ver',
                ],
                [
                    'titulo' => 'Ubicaciones',
                    'ruta' => 'ubicaciones.index',
                    'permiso' => 'ubicaciones.ver',
                ],
                [
                    'titulo' => 'Tipos de acta',
                    'ruta' => 'tipos-acta.index',
                    'permiso' => 'tipos_acta.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 05. BÚSQUEDA Y LOCALIZACIÓN
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '05',
            'titulo' => 'Búsqueda y localización',
            'descripcion' => 'Consulta y localización de documentación histórica mediante múltiples criterios.',
            'icono' => 'siglac-icon-search',
            'clase' => 'dashboard-module-search',

            'accesos' => [
                [
                    'titulo' => 'Búsqueda avanzada',
                    'ruta' => 'busqueda.index',
                    'permiso' => 'busquedas.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 06. GESTIÓN DE SOLICITUDES
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '06',
            'titulo' => 'Gestión de solicitudes',
            'descripcion' => 'Registro, atención, seguimiento y gestión de solicitudes de documentación académica.',
            'icono' => 'siglac-icon-requests',
            'clase' => 'dashboard-module-requests',

            'accesos' => [
                [
                    'titulo' => 'Solicitudes',
                    'ruta' => 'solicitudes.index',
                    'permiso' => 'solicitudes.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 07. SUBSANACIONES
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '07',
            'titulo' => 'Subsanaciones',
            'descripcion' => 'Administración de asignaturas, cursos desaprobados y registros de subsanación.',
            'icono' => 'siglac-icon-remediation',
            'clase' => 'dashboard-module-remediation',

            'accesos' => [
                [
                    'titulo' => 'Subsanaciones',
                    'ruta' => 'subsanaciones.index',
                    'permiso' => 'subsanaciones.ver',
                ],
                [
                    'titulo' => 'Cursos desaprobados',
                    'ruta' => 'cursos-desaprobados.index',
                    'permiso' => 'cursos_desaprobados.ver',
                ],
                [
                    'titulo' => 'Asignaturas',
                    'ruta' => 'asignaturas.index',
                    'permiso' => 'asignaturas.ver',
                ],
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | 08. REPORTES Y ESTADÍSTICAS
        |--------------------------------------------------------------------------
        */

        [
            'numero' => '08',
            'titulo' => 'Reportes y estadísticas',
            'descripcion' => 'Consulta de información consolidada, reportes institucionales y exportación de datos.',
            'icono' => 'siglac-icon-reports',
            'clase' => 'dashboard-module-reports',

            'accesos' => [
                [
                    'titulo' => 'Reportes',
                    'ruta' => 'reportes.index',
                    'permiso' => 'reportes.ver',
                ],
            ],
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | FILTRADO DE MÓDULOS Y ACCESOS AUTORIZADOS
    |--------------------------------------------------------------------------
    */

    $dashboardModulosVisibles = [];

    foreach ($dashboardModulos as $dashboardModulo) {

        $dashboardAccesosPermitidos = [];

        foreach ($dashboardModulo['accesos'] as $dashboardAcceso) {

            if (
                !$dashboardUsuario->hasPermission(
                    $dashboardAcceso['permiso']
                )
            ) {
                continue;
            }

            if (
                !\Illuminate\Support\Facades\Route::has(
                    $dashboardAcceso['ruta']
                )
            ) {
                continue;
            }

            $dashboardAccesosPermitidos[] = $dashboardAcceso;

        }

        /*
        |--------------------------------------------------------------------------
        | OCULTAR MÓDULOS SIN ACCESOS AUTORIZADOS
        |--------------------------------------------------------------------------
        */

        if (count($dashboardAccesosPermitidos) === 0) {
            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | DETERMINAR EL ACCESO PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $dashboardModulo['accesos'] = $dashboardAccesosPermitidos;

        $dashboardModulo['ruta_principal'] =
            $dashboardAccesosPermitidos[0]['ruta'];

        $dashboardModulo['titulo_acceso_principal'] =
            $dashboardAccesosPermitidos[0]['titulo'];

        $dashboardModulosVisibles[] = $dashboardModulo;

    }

    $dashboardTotalModulos = count(
        $dashboardModulosVisibles
    );

@endphp

<div class="dashboard-container">

    {{-- BIENVENIDA INSTITUCIONAL --}}

    <section
        class="welcome-card"
        aria-labelledby="dashboard-welcome-title"
    >

        <div class="welcome-content">

            <div class="welcome-institution">

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#siglac-icon-brand"></use>
                </svg>

                UGEL N.° 08 – Cañete

            </div>

            <h2 id="dashboard-welcome-title">

                Bienvenido(a), {{ $dashboardUsuario->name }}

            </h2>

            <p>

                Sistema Web de Gestión y Localización de Actas
                y Certificados Históricos de la Unidad de Gestión
                Educativa Local N.° 08 Cañete.

            </p>

            <div class="welcome-session">

                <span
                    class="welcome-session-dot"
                    aria-hidden="true"
                ></span>

                Sesión activa

            </div>

        </div>

    </section>

    {{-- ENCABEZADO DE MÓDULOS --}}

    <section aria-labelledby="dashboard-modules-title">

        <div class="dashboard-section-header">

            <div class="dashboard-section-heading">

                <div
                    class="dashboard-section-line"
                    aria-hidden="true"
                ></div>

                <div>

                    <h2 id="dashboard-modules-title">

                        Módulos del sistema

                    </h2>

                    <p>

                        Selecciona un módulo para acceder
                        a sus funcionalidades.

                    </p>

                </div>

            </div>

            <div class="dashboard-module-count">

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#dashboard-icon-grid"></use>
                </svg>

                {{ $dashboardTotalModulos }}

                {{ $dashboardTotalModulos === 1
                    ? 'módulo disponible'
                    : 'módulos disponibles' }}

            </div>

        </div>

        {{-- TARJETAS DE LOS MÓDULOS AUTORIZADOS --}}

        @if ($dashboardTotalModulos > 0)

            <div class="dashboard-grid">

                @foreach ($dashboardModulosVisibles as $dashboardModulo)

                    <article
                        class="dashboard-card {{ $dashboardModulo['clase'] }}"
                        aria-labelledby="dashboard-module-{{ $dashboardModulo['numero'] }}"
                    >

                        {{-- ICONO Y NÚMERO DEL MÓDULO --}}

                        <div class="dashboard-card-top">

                            <div class="dashboard-card-icon">

                                <svg
                                    class="siglac-icon"
                                    aria-hidden="true"
                                >
                                    <use href="#{{ $dashboardModulo['icono'] }}"></use>
                                </svg>

                            </div>

                            <span
                                class="dashboard-card-number"
                                aria-hidden="true"
                            >

                                {{ $dashboardModulo['numero'] }}

                            </span>

                        </div>

                        {{-- TÍTULO --}}

                        <h3 id="dashboard-module-{{ $dashboardModulo['numero'] }}">

                            {{ $dashboardModulo['titulo'] }}

                        </h3>

                        {{-- DESCRIPCIÓN --}}

                        <p class="dashboard-card-description">

                            {{ $dashboardModulo['descripcion'] }}

                        </p>

                        {{-- ACCESOS DIRECTOS --}}

                        @if (count($dashboardModulo['accesos']) > 1)

                            <div class="dashboard-quick-links">

                                @foreach ($dashboardModulo['accesos'] as $dashboardAcceso)

                                    <a
                                        href="{{ route($dashboardAcceso['ruta']) }}"
                                        class="dashboard-quick-link"
                                        title="Acceder a {{ $dashboardAcceso['titulo'] }}"
                                    >

                                        {{ $dashboardAcceso['titulo'] }}

                                        <svg
                                            class="siglac-icon"
                                            aria-hidden="true"
                                        >
                                            <use href="#dashboard-icon-link"></use>
                                        </svg>

                                    </a>

                                @endforeach

                            </div>

                        @endif

                        {{-- ACCESO PRINCIPAL --}}

                        <div class="dashboard-card-footer">

                            <a
                                href="{{ route($dashboardModulo['ruta_principal']) }}"
                                class="dashboard-access-button"
                                title="Acceder a {{ $dashboardModulo['titulo_acceso_principal'] }}"
                                aria-label="Acceder a {{ $dashboardModulo['titulo_acceso_principal'] }}"
                            >

                                <span>

                                    Acceder al módulo

                                </span>

                                <svg
                                    class="siglac-icon"
                                    aria-hidden="true"
                                >
                                    <use href="#dashboard-icon-arrow"></use>
                                </svg>

                            </a>

                        </div>

                    </article>

                @endforeach

            </div>

        @else

            {{-- USUARIO SIN MÓDULOS DISPONIBLES --}}

            <div class="dashboard-empty">

                <div class="dashboard-empty-icon">

                    <svg
                        class="siglac-icon"
                        aria-hidden="true"
                    >
                        <use href="#siglac-icon-security"></use>
                    </svg>

                </div>

                <h3>

                    No hay módulos disponibles

                </h3>

                <p>

                    No se encontraron módulos habilitados
                    para tu cuenta.

                    Si necesitas acceder a alguna funcionalidad,
                    comunícate con el administrador del sistema.

                </p>

            </div>

        @endif

    </section>

    {{-- PIE INSTITUCIONAL --}}

    <footer class="dashboard-footer">

        <div class="dashboard-footer-brand">

            <div class="dashboard-footer-logo">

                <svg
                    class="siglac-icon"
                    aria-hidden="true"
                >
                    <use href="#siglac-icon-brand"></use>
                </svg>

            </div>

            <div>

                <strong>

                    SIGLAC

                </strong>

                <p class="dashboard-footer-text">

                    UGEL N.° 08 – Cañete

                </p>

            </div>

        </div>

        <p class="dashboard-footer-text">

            Sistema Web de Gestión y Localización
            de Actas y Certificados Históricos.

        </p>

    </footer>

</div>

@endsection