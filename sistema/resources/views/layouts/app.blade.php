<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'SIGLAC')</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f3f6fa;
            color: #1f2937;
        }

        /*
        |--------------------------------------------------------------------------
        | BARRA SUPERIOR
        |--------------------------------------------------------------------------
        */

        .topbar {
            height: 70px;
            background: #17365d;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
        }

        .brand h1 {
            margin: 0;
            font-size: 22px;
        }

        .brand span {
            font-size: 12px;
            opacity: 0.8;
        }

        .user-area {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .user-info {
            text-align: right;
            font-size: 13px;
        }

        .user-info strong {
            display: block;
        }

        .logout {
            background: transparent;
            border: 1px solid rgba(255,255,255,.6);
            color: white;
            padding: 8px 13px;
            border-radius: 6px;
            cursor: pointer;
        }

        /*
        |--------------------------------------------------------------------------
        | ESTRUCTURA GENERAL
        |--------------------------------------------------------------------------
        */

        .layout {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        .sidebar {
            width: 240px;
            background: #ffffff;
            padding: 20px 15px;
            border-right: 1px solid #e5e7eb;
        }

        /*
        |--------------------------------------------------------------------------
        | SECCIONES DESPLEGABLES
        |--------------------------------------------------------------------------
        */

        .sidebar-section {
            margin-bottom: 8px;
        }

        .sidebar-toggle {
            width: 100%;
            border: none;
            background: transparent;
            padding: 11px 12px;
            margin: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            border-radius: 7px;
            color: #6b7280;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
        }

        .sidebar-toggle:hover {
            background: #f3f6fa;
            color: #17365d;
        }

        .sidebar-arrow {
            font-size: 14px;
            transition: transform 0.2s ease;
        }

        .sidebar-toggle[aria-expanded="true"] .sidebar-arrow {
            transform: rotate(180deg);
        }

        .sidebar-menu {
            margin-top: 3px;
        }

        .sidebar-menu[hidden] {
            display: none;
        }

        .sidebar a {
            display: block;
            padding: 12px 14px;
            margin-bottom: 5px;
            border-radius: 7px;
            text-decoration: none;
            color: #374151;
            font-size: 14px;
        }

        .sidebar a:hover {
            background: #edf2f7;
            color: #17365d;
        }

        .sidebar a.active {
            background: #17365d;
            color: white;
        }

        /*
        |--------------------------------------------------------------------------
        | CONTENIDO PRINCIPAL
        |--------------------------------------------------------------------------
        */

        .content {
            flex: 1;
            padding: 32px;
            overflow-x: auto;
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
            color: #17365d;
        }

        .page-header p {
            margin: 6px 0 0;
            color: #6b7280;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 22px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        /*
        |--------------------------------------------------------------------------
        | BOTONES GENERALES
        |--------------------------------------------------------------------------
        */

        .btn {
            display: inline-block;
            border: none;
            border-radius: 7px;
            padding: 10px 15px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background: #17365d;
            color: white;
        }

        .btn-primary:hover {
            background: #102a4d;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-danger {
            background: #b42318;
            color: white;
        }

        .btn-success {
            background: #027a48;
            color: white;
        }

        /*
        |--------------------------------------------------------------------------
        | MENSAJES DEL SISTEMA
        |--------------------------------------------------------------------------
        */

        .alert {
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: #ecfdf3;
            color: #027a48;
        }

        .alert-error {
            background: #fef3f2;
            color: #b42318;
        }

        /*
        |--------------------------------------------------------------------------
        | TABLAS
        |--------------------------------------------------------------------------
        */

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 13px 12px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            color: #475467;
        }

        /*
        |--------------------------------------------------------------------------
        | ESTADOS Y ETIQUETAS
        |--------------------------------------------------------------------------
        */

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-success {
            background: #ecfdf3;
            color: #027a48;
        }

        .badge-danger {
            background: #fef3f2;
            color: #b42318;
        }

        .badge-role {
            background: #eef4ff;
            color: #3538cd;
            margin: 2px;
        }

        .actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        /*
        |--------------------------------------------------------------------------
        | FORMULARIOS DE BÚSQUEDA
        |--------------------------------------------------------------------------
        */

        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-form input {
            flex: 1;
            max-width: 400px;
            padding: 10px 12px;
            border: 1px solid #d0d5dd;
            border-radius: 7px;
        }

        /*
        |--------------------------------------------------------------------------
        | DISEÑO RESPONSIVO
        |--------------------------------------------------------------------------
        */

        @media (max-width: 800px) {

            .sidebar {
                display: none;
            }

            .content {
                padding: 20px;
            }

            .user-info {
                display: none;
            }

        }

    </style>

</head>

<body>

<header class="topbar">

    <div class="brand">

        <h1>SIGLAC</h1>

        <span>UGEL N.° 08 – Cañete</span>

    </div>

    <div class="user-area">

        <div class="user-info">

            <strong>{{ auth()->user()->name }}</strong>

            <span>{{ auth()->user()->email }}</span>

        </div>

        <form method="POST" action="{{ route('logout') }}">

            @csrf

            <button class="logout" type="submit">

                Cerrar sesión

            </button>

        </form>

    </div>

</header>

<div class="layout">

    <aside class="sidebar">

        {{-- ============================================================
             INICIO
        ============================================================ --}}

        <div class="sidebar-section">

            <a
                href="{{ route('dashboard') }}"
                class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"
            >

                Inicio

            </a>

        </div>

        {{-- ============================================================
             MÓDULO 6 - BÚSQUEDA Y LOCALIZACIÓN
        ============================================================ --}}

        @if (auth()->user()->hasPermission('busquedas.ver'))

            <div class="sidebar-section">

                <a
                    href="{{ route('busqueda.index') }}"
                    class="{{ request()->routeIs('busqueda.*') ? 'active' : '' }}"
                >

                    Búsqueda y localización

                </a>

            </div>

        @endif

        {{-- ============================================================
             MÓDULO 7 - GESTIÓN DE SOLICITUDES
        ============================================================ --}}

        @if (auth()->user()->hasPermission('solicitudes.ver'))

            <div class="sidebar-section">

                <a
                    href="{{ route('solicitudes.index') }}"
                    class="{{ request()->routeIs('solicitudes.*') ? 'active' : '' }}"
                >

                    Gestión de solicitudes

                </a>

            </div>

        @endif

        {{-- ============================================================
             MÓDULO 8 - REPORTES Y ESTADÍSTICAS
        ============================================================ --}}

        @if (auth()->user()->hasPermission('reportes.ver'))

            <div class="sidebar-section">

                <a
                    href="{{ route('reportes.index') }}"
                    class="{{ request()->routeIs('reportes.*') ? 'active' : '' }}"
                >

                    Reportes y estadísticas

                </a>

            </div>

        @endif

        {{-- ============================================================
             MÓDULO 1 - SEGURIDAD
        ============================================================ --}}

        @if (
            auth()->user()->hasPermission('usuarios.ver') ||
            auth()->user()->hasPermission('roles.ver') ||
            auth()->user()->hasPermission('permisos.ver')
        )

            @php

                $seguridadAbierta =
                    request()->routeIs('usuarios.*') ||
                    request()->routeIs('roles.*') ||
                    request()->routeIs('permisos.*');

            @endphp

            <div class="sidebar-section">

                <button
                    type="button"
                    class="sidebar-toggle"
                    data-sidebar-toggle="seguridad-menu"
                    aria-expanded="{{ $seguridadAbierta ? 'true' : 'false' }}"
                >

                    <span>Seguridad</span>

                    <span class="sidebar-arrow">⌄</span>

                </button>

                <div
                    id="seguridad-menu"
                    class="sidebar-menu"
                    @if (!$seguridadAbierta) hidden @endif
                >

                    @if (auth()->user()->hasPermission('usuarios.ver'))

                        <a
                            href="{{ route('usuarios.index') }}"
                            class="{{ request()->routeIs('usuarios.*') ? 'active' : '' }}"
                        >

                            Usuarios

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('roles.ver'))

                        <a
                            href="{{ route('roles.index') }}"
                            class="{{ request()->routeIs('roles.*') ? 'active' : '' }}"
                        >

                            Roles

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('permisos.ver'))

                        <a
                            href="{{ route('permisos.index') }}"
                            class="{{ request()->routeIs('permisos.*') ? 'active' : '' }}"
                        >

                            Permisos

                        </a>

                    @endif

                </div>

            </div>

        @endif

        {{-- ============================================================
             MÓDULO 2 - DATOS ACADÉMICOS
        ============================================================ --}}

        @if (
            auth()->user()->hasPermission('instituciones.ver') ||
            auth()->user()->hasPermission('niveles.ver') ||
            auth()->user()->hasPermission('grados.ver') ||
            auth()->user()->hasPermission('estudiantes.ver')
        )

            @php

                $academicosAbierto =
                    request()->routeIs('instituciones.*') ||
                    request()->routeIs('niveles.*') ||
                    request()->routeIs('grados.*') ||
                    request()->routeIs('estudiantes.*');

            @endphp

            <div class="sidebar-section">

                <button
                    type="button"
                    class="sidebar-toggle"
                    data-sidebar-toggle="academicos-menu"
                    aria-expanded="{{ $academicosAbierto ? 'true' : 'false' }}"
                >

                    <span>Datos académicos</span>

                    <span class="sidebar-arrow">⌄</span>

                </button>

                <div
                    id="academicos-menu"
                    class="sidebar-menu"
                    @if (!$academicosAbierto) hidden @endif
                >

                    @if (auth()->user()->hasPermission('instituciones.ver'))

                        <a
                            href="{{ route('instituciones.index') }}"
                            class="{{ request()->routeIs('instituciones.*') ? 'active' : '' }}"
                        >

                            Instituciones educativas

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('niveles.ver'))

                        <a
                            href="{{ route('niveles.index') }}"
                            class="{{ request()->routeIs('niveles.*') ? 'active' : '' }}"
                        >

                            Niveles

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('grados.ver'))

                        <a
                            href="{{ route('grados.index') }}"
                            class="{{ request()->routeIs('grados.*') ? 'active' : '' }}"
                        >

                            Grados

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('estudiantes.ver'))

                        <a
                            href="{{ route('estudiantes.index') }}"
                            class="{{ request()->routeIs('estudiantes.*') ? 'active' : '' }}"
                        >

                            Estudiantes

                        </a>

                    @endif

                </div>

            </div>

        @endif

        {{-- ============================================================
             MÓDULOS 3 Y 5 - GESTIÓN DOCUMENTAL
        ============================================================ --}}

        @if (
            auth()->user()->hasPermission('tipos_acta.ver') ||
            auth()->user()->hasPermission('ubicaciones.ver') ||
            auth()->user()->hasPermission('actas.ver') ||
            auth()->user()->hasPermission('certificados.ver') ||
            auth()->user()->hasPermission('digitalizaciones.ver')
        )

            @php

                $documentalAbierto =
                    request()->routeIs('tipos-acta.*') ||
                    request()->routeIs('ubicaciones.*') ||
                    request()->routeIs('actas.*') ||
                    request()->routeIs('certificados.*') ||
                    request()->routeIs('digitalizaciones.*');

            @endphp

            <div class="sidebar-section">

                <button
                    type="button"
                    class="sidebar-toggle"
                    data-sidebar-toggle="documental-menu"
                    aria-expanded="{{ $documentalAbierto ? 'true' : 'false' }}"
                >

                    <span>Gestión documental</span>

                    <span class="sidebar-arrow">⌄</span>

                </button>

                <div
                    id="documental-menu"
                    class="sidebar-menu"
                    @if (!$documentalAbierto) hidden @endif
                >

                    @if (auth()->user()->hasPermission('tipos_acta.ver'))

                        <a
                            href="{{ route('tipos-acta.index') }}"
                            class="{{ request()->routeIs('tipos-acta.*') ? 'active' : '' }}"
                        >

                            Tipos de acta

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('ubicaciones.ver'))

                        <a
                            href="{{ route('ubicaciones.index') }}"
                            class="{{ request()->routeIs('ubicaciones.*') ? 'active' : '' }}"
                        >

                            Ubicaciones

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('actas.ver'))

                        <a
                            href="{{ route('actas.index') }}"
                            class="{{ request()->routeIs('actas.*') ? 'active' : '' }}"
                        >

                            Actas históricas

                        </a>

                    @endif

                    {{-- CERTIFICADOS HISTÓRICOS --}}

                    @if (auth()->user()->hasPermission('certificados.ver'))

                        <a
                            href="{{ route('certificados.index') }}"
                            class="{{ request()->routeIs('certificados.*') ? 'active' : '' }}"
                        >

                            Certificados históricos

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('digitalizaciones.ver'))

                        <a
                            href="{{ route('digitalizaciones.index') }}"
                            class="{{ request()->routeIs('digitalizaciones.*') ? 'active' : '' }}"
                        >

                            Documentos digitalizados

                        </a>

                    @endif

                </div>

            </div>

        @endif

        {{-- ============================================================
             MÓDULO 4 - SUBSANACIONES
        ============================================================ --}}

        @if (
            auth()->user()->hasPermission('asignaturas.ver') ||
            auth()->user()->hasPermission('cursos_desaprobados.ver') ||
            auth()->user()->hasPermission('subsanaciones.ver')
        )

            @php

                $subsanacionesAbierto =
                    request()->routeIs('asignaturas.*') ||
                    request()->routeIs('cursos-desaprobados.*') ||
                    request()->routeIs('subsanaciones.*');

            @endphp

            <div class="sidebar-section">

                <button
                    type="button"
                    class="sidebar-toggle"
                    data-sidebar-toggle="subsanaciones-menu"
                    aria-expanded="{{ $subsanacionesAbierto ? 'true' : 'false' }}"
                >

                    <span>Subsanaciones</span>

                    <span class="sidebar-arrow">⌄</span>

                </button>

                <div
                    id="subsanaciones-menu"
                    class="sidebar-menu"
                    @if (!$subsanacionesAbierto) hidden @endif
                >

                    @if (auth()->user()->hasPermission('asignaturas.ver'))

                        <a
                            href="{{ route('asignaturas.index') }}"
                            class="{{ request()->routeIs('asignaturas.*') ? 'active' : '' }}"
                        >

                            Asignaturas

                        </a>

                    @endif

                    @if (
                        auth()->user()->hasPermission(
                            'cursos_desaprobados.ver'
                        )
                    )

                        <a
                            href="{{ route('cursos-desaprobados.index') }}"
                            class="{{ request()->routeIs('cursos-desaprobados.*') ? 'active' : '' }}"
                        >

                            Cursos desaprobados

                        </a>

                    @endif

                    @if (auth()->user()->hasPermission('subsanaciones.ver'))

                        <a
                            href="{{ route('subsanaciones.index') }}"
                            class="{{ request()->routeIs('subsanaciones.*') ? 'active' : '' }}"
                        >

                            Subsanaciones

                        </a>

                    @endif

                </div>

            </div>

        @endif

    </aside>

    {{-- ================================================================
         CONTENIDO PRINCIPAL DEL SISTEMA
    ================================================================ --}}

    <main class="content">

        @if (session('success'))

            <div class="alert alert-success">

                {{ session('success') }}

            </div>

        @endif

        @if (session('error'))

            <div class="alert alert-error">

                {{ session('error') }}

            </div>

        @endif

        {{-- ============================================================
             MÓDULO 8 - BARRA REUTILIZABLE DE EXPORTACIONES

             Solamente se incluye en las interfaces de reportes.
             La plantilla verifica adicionalmente los permisos
             y el tipo de reporte correspondiente.
        ============================================================ --}}

        @if (request()->routeIs('reportes.*'))

            @include('reportes.partials.exportaciones')

        @endif

        {{-- CONTENIDO ESPECÍFICO DE CADA MÓDULO --}}

        @yield('content')

    </main>

</div>

{{-- ================================================================
     FUNCIONAMIENTO DE LAS SECCIONES DESPLEGABLES
================================================================ --}}

<script>

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (button) {

        button.addEventListener('click', function () {

            const menuId = button.getAttribute('data-sidebar-toggle');

            const menu = document.getElementById(menuId);

            if (!menu) {
                return;
            }

            const estaAbierto =
                button.getAttribute('aria-expanded') === 'true';

            button.setAttribute(
                'aria-expanded',
                estaAbierto ? 'false' : 'true'
            );

            menu.hidden = estaAbierto;

        });

    });

</script>

</body>

</html>