@extends('layouts.app')

@section('title', 'Reportes y estadísticas')

@section('content')

@php
    /*
    |--------------------------------------------------------------------------
    | Preparación de indicadores
    |--------------------------------------------------------------------------
    */

    $formatearNumero = static function ($valor): string {
        return number_format((int) ($valor ?? 0), 0, '.', ',');
    };

    $formatearPorcentaje = static function ($valor): string {
        return $valor !== null
            ? number_format((float) $valor, 1, '.', '') . ' %'
            : 'Sin datos';
    };

    $tarjetas = [
        [
            'titulo' => 'Actas históricas',
            'valor' => $indicadores['actas'],
            'descripcion' => 'Documentos históricos activos',
            'icono' => 'AC',
            'color' => 'azul',
            'ruta' => 'reportes.actas',
        ],
        [
            'titulo' => 'Instituciones educativas',
            'valor' => $indicadores['instituciones'],
            'descripcion' => 'Instituciones activas registradas',
            'icono' => 'IE',
            'color' => 'violeta',
            'ruta' => null,
        ],
        [
            'titulo' => 'Estudiantes',
            'valor' => $indicadores['estudiantes'],
            'descripcion' => 'Estudiantes activos registrados',
            'icono' => 'ES',
            'color' => 'celeste',
            'ruta' => null,
        ],
        [
            'titulo' => 'Cursos desaprobados',
            'valor' => $indicadores['cursos_desaprobados'],
            'descripcion' => 'Registros académicos activos',
            'icono' => 'CD',
            'color' => 'naranja',
            'ruta' => 'reportes.subsanaciones',
        ],
        [
            'titulo' => 'Subsanaciones',
            'valor' => $indicadores['subsanaciones'],
            'descripcion' => 'Subsanaciones académicas activas',
            'icono' => 'SU',
            'color' => 'verde',
            'ruta' => 'reportes.subsanaciones',
        ],
        [
            'titulo' => 'Archivos digitales',
            'valor' => $indicadores['digitalizaciones'],
            'descripcion' => 'Archivos digitales activos',
            'icono' => 'DG',
            'color' => 'violeta',
            'ruta' => 'reportes.digitalizaciones',
        ],
        [
            'titulo' => 'Solicitudes registradas',
            'valor' => $indicadores['solicitudes'],
            'descripcion' => 'Total histórico de solicitudes',
            'icono' => 'SO',
            'color' => 'azul',
            'ruta' => 'reportes.solicitudes',
        ],
        [
            'titulo' => 'Solicitudes abiertas',
            'valor' => $indicadores['solicitudes_abiertas'],
            'descripcion' => 'En búsqueda u observadas',
            'icono' => 'PE',
            'color' => 'naranja',
            'ruta' => 'reportes.solicitudes',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | Cobertura documental
    |--------------------------------------------------------------------------
    */

    $coberturas = [
        [
            'titulo' => 'Cobertura de ubicación física',
            'porcentaje' => $indicadores['porcentaje_ubicacion'],
            'numerador' => $indicadores['actas_con_ubicacion'],
            'denominador' => $indicadores['actas'],
            'descripcion' => 'Actas activas con ubicación activa',
            'color' => 'verde',
        ],
        [
            'titulo' => 'Cobertura de digitalización',
            'porcentaje' => $indicadores['porcentaje_digitalizacion'],
            'numerador' => $indicadores['actas_digitalizadas'],
            'denominador' => $indicadores['actas'],
            'descripcion' => 'Actas activas con archivos digitales activos',
            'color' => 'azul',
        ],
        [
            'titulo' => 'Solicitudes cerradas',
            'porcentaje' => $indicadores['porcentaje_cierre'],
            'numerador' => $indicadores['solicitudes_cerradas'],
            'denominador' => $indicadores['solicitudes'],
            'descripcion' => 'Solicitudes atendidas y no localizadas',
            'color' => 'violeta',
        ],
        [
            'titulo' => 'Atendidas entre las cerradas',
            'porcentaje' => $indicadores['porcentaje_atencion'],
            'numerador' => $indicadores['solicitudes_atendidas'],
            'denominador' => $indicadores['solicitudes_cerradas'],
            'descripcion' => 'Proporción de solicitudes atendidas',
            'color' => 'verde',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | Distribución de solicitudes
    |--------------------------------------------------------------------------
    */

    $solicitudesAgrupadas = collect(
        $grupos['solicitudes_por_estado'] ?? []
    )->keyBy('etiqueta');

    $estados = [
        'en_busqueda' => [
            'nombre' => 'En búsqueda',
            'color' => 'azul',
        ],
        'observada' => [
            'nombre' => 'Observadas',
            'color' => 'naranja',
        ],
        'atendida' => [
            'nombre' => 'Atendidas',
            'color' => 'verde',
        ],
        'no_localizada' => [
            'nombre' => 'No localizadas',
            'color' => 'rojo',
        ],
    ];

    $totalSolicitudes = (int) $indicadores['solicitudes'];

    $totalEstadosConocidos = 0;

    foreach ($estados as $clave => $estado) {
        $cantidad = (int) (
            $solicitudesAgrupadas->get($clave)->total ?? 0
        );

        $estados[$clave]['cantidad'] = $cantidad;

        $estados[$clave]['porcentaje'] = $totalSolicitudes > 0
            ? round(($cantidad / $totalSolicitudes) * 100, 1)
            : null;

        $totalEstadosConocidos += $cantidad;
    }

    $otrosEstados = max(
        0,
        $totalSolicitudes - $totalEstadosConocidos
    );

    if ($otrosEstados > 0) {
        $estados['otros'] = [
            'nombre' => 'Otros estados',
            'color' => 'gris',
            'cantidad' => $otrosEstados,
            'porcentaje' => round(
                ($otrosEstados / $totalSolicitudes) * 100,
                1
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Agrupaciones estadísticas
    |--------------------------------------------------------------------------
    */

    $actasPorAnio = collect(
        $grupos['actas_por_anio'] ?? []
    );

    $actasPorNivel = collect(
        $grupos['actas_por_nivel'] ?? []
    );

    $maximoAnio = max(
        1,
        (int) $actasPorAnio->max('total')
    );

    $maximoNivel = max(
        1,
        (int) $actasPorNivel->max('total')
    );

    /*
    |--------------------------------------------------------------------------
    | Accesos a reportes especializados
    |--------------------------------------------------------------------------
    */

    $reportes = [
        [
            'codigo' => 'R02',
            'titulo' => 'Actas históricas',
            'descripcion' => 'Consulta documentos por institución, nivel, grado, tipo y año académico.',
            'ruta' => 'reportes.actas',
            'color' => 'azul',
        ],
        [
            'codigo' => 'R03',
            'titulo' => 'Subsanaciones académicas',
            'descripcion' => 'Analiza cursos desaprobados, subsanaciones y resultados académicos.',
            'ruta' => 'reportes.subsanaciones',
            'color' => 'naranja',
        ],
        [
            'codigo' => 'R04',
            'titulo' => 'Gestión de solicitudes',
            'descripcion' => 'Consulta solicitudes registradas, estados y vínculos documentales.',
            'ruta' => 'reportes.solicitudes',
            'color' => 'celeste',
        ],
        [
            'codigo' => 'R05',
            'titulo' => 'Tiempos de atención',
            'descripcion' => 'Analiza tiempos hasta el cierre, antigüedad y reaperturas.',
            'ruta' => 'reportes.tiempos',
            'color' => 'violeta',
        ],
        [
            'codigo' => 'R06',
            'titulo' => 'Ubicación física',
            'descripcion' => 'Identifica la distribución documental por ambiente, estante y caja.',
            'ruta' => 'reportes.ubicaciones',
            'color' => 'verde',
        ],
        [
            'codigo' => 'R07',
            'titulo' => 'Digitalización documental',
            'descripcion' => 'Consulta cobertura digital, archivos, estados OCR y revisión.',
            'ruta' => 'reportes.digitalizaciones',
            'color' => 'azul',
        ],
    ];
@endphp

<style>
    .reportes-page {
        --rep-primary: #17365d;
        --rep-primary-dark: #112b4c;
        --rep-text: #26364a;
        --rep-muted: #64748b;
        --rep-border: #e2e8f0;
        --rep-background: #f8fafc;
        color: var(--rep-text);
        width: 100%;
        min-width: 0;
    }

    .reportes-page *,
    .reportes-page *::before,
    .reportes-page *::after {
        box-sizing: border-box;
    }

    .reportes-page .rep-header {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 24px;
        padding: 30px;
        margin-bottom: 24px;
        overflow: hidden;
        border-radius: 16px;
        background: linear-gradient(
            125deg,
            #17365d 0%,
            #234b77 70%,
            #315d88 100%
        );
        color: #ffffff;
        box-shadow: 0 8px 22px rgba(23, 54, 93, 0.15);
    }

    .reportes-page .rep-header-content {
        position: relative;
        z-index: 1;
        max-width: 850px;
    }

    .reportes-page .rep-header::after {
        content: '';
        position: absolute;
        width: 280px;
        height: 280px;
        border: 42px solid rgba(255, 255, 255, 0.04);
        border-radius: 50%;
        right: -80px;
        top: -100px;
        pointer-events: none;
    }

    .reportes-page .rep-eyebrow {
        display: inline-block;
        padding: 6px 11px;
        margin-bottom: 12px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.13);
        color: #e6eef8;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.7px;
        text-transform: uppercase;
    }

    .reportes-page .rep-header h1 {
        margin: 0 0 10px;
        color: #ffffff;
        font-size: 29px;
        font-weight: 750;
        line-height: 1.3;
    }

    .reportes-page .rep-header p {
        margin: 0;
        color: #dce8f5;
        font-size: 14px;
        line-height: 1.7;
    }

    .reportes-page .rep-header-actions {
        position: relative;
        z-index: 1;
        flex-shrink: 0;
    }

    .reportes-page .rep-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 40px;
        padding: 10px 16px;
        border-radius: 8px;
        border: 1px solid transparent;
        background: var(--rep-primary);
        color: #ffffff;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        line-height: 1.4;
        transition: background 0.2s, border-color 0.2s;
    }

    .reportes-page .rep-btn:hover {
        background: var(--rep-primary-dark);
        color: #ffffff;
        text-decoration: none;
    }

    .reportes-page .rep-btn-light {
        background: #ffffff;
        color: var(--rep-primary);
    }

    .reportes-page .rep-btn-light:hover {
        background: #eaf1fa;
        color: var(--rep-primary-dark);
    }

    .reportes-page a:focus-visible {
        outline: 3px solid #60a5fa;
        outline-offset: 3px;
    }

    .reportes-page .rep-section {
        margin-bottom: 27px;
    }

    .reportes-page .rep-section-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 15px;
    }

    .reportes-page .rep-section-heading h2 {
        color: var(--rep-primary);
        margin: 0 0 5px;
        font-size: 19px;
        font-weight: 750;
    }

    .reportes-page .rep-section-heading p {
        margin: 0;
        color: var(--rep-muted);
        font-size: 13px;
        line-height: 1.6;
    }

    .reportes-page .rep-grid {
        display: grid;
        gap: 16px;
        min-width: 0;
    }

    .reportes-page .rep-grid-four {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .reportes-page .rep-grid-three {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .reportes-page .rep-grid-two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .reportes-page .rep-card {
        min-width: 0;
        padding: 20px;
        border: 1px solid var(--rep-border);
        border-radius: 13px;
        background: #ffffff;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
    }

    .reportes-page .rep-metric {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .reportes-page .rep-icon {
        display: flex;
        justify-content: center;
        align-items: center;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        border-radius: 11px;
        font-size: 13px;
        font-weight: 800;
        letter-spacing: 0.5px;
    }

    .reportes-page .rep-icon.azul {
        color: #175cd3;
        background: #eaf2ff;
    }

    .reportes-page .rep-icon.verde {
        color: #027a48;
        background: #e7f8ef;
    }

    .reportes-page .rep-icon.naranja {
        color: #b54708;
        background: #fff4e5;
    }

    .reportes-page .rep-icon.violeta {
        color: #6941c6;
        background: #f1ebff;
    }

    .reportes-page .rep-icon.celeste {
        color: #0369a1;
        background: #e0f2fe;
    }

    .reportes-page .rep-metric-title {
        margin: 0;
        font-size: 13px;
        color: var(--rep-muted);
        font-weight: 650;
    }

    .reportes-page .rep-metric-value {
        margin: 0;
        color: var(--rep-primary);
        font-size: 32px;
        font-weight: 800;
        line-height: 1.1;
        overflow-wrap: anywhere;
        font-variant-numeric: tabular-nums;
    }

    .reportes-page .rep-description {
        margin: 0;
        color: var(--rep-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .reportes-page .rep-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: auto;
        padding-top: 5px;
        color: #175cd3;
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .reportes-page .rep-link:hover {
        text-decoration: underline;
    }

    .reportes-page .rep-progress-track {
        position: relative;
        width: 100%;
        height: 10px;
        overflow: hidden;
        border-radius: 20px;
        background: #edf1f6;
    }

    .reportes-page .rep-progress-fill {
        display: block;
        height: 100%;
        border-radius: 20px;
    }

    .reportes-page .rep-progress-fill.azul {
        background: #2563eb;
    }

    .reportes-page .rep-progress-fill.verde {
        background: #16a34a;
    }

    .reportes-page .rep-progress-fill.naranja {
        background: #d97706;
    }

    .reportes-page .rep-progress-fill.violeta {
        background: #7c3aed;
    }

    .reportes-page .rep-progress-fill.rojo {
        background: #dc2626;
    }

    .reportes-page .rep-progress-fill.gris {
        background: #64748b;
    }

    .reportes-page .rep-coverage-title {
        color: var(--rep-text);
        font-size: 14px;
        font-weight: 700;
        margin: 0 0 12px;
    }

    .reportes-page .rep-coverage-value {
        font-size: 27px;
        font-weight: 800;
        color: var(--rep-primary);
        margin: 0 0 15px;
        font-variant-numeric: tabular-nums;
    }

    .reportes-page .rep-coverage-count {
        margin: 11px 0 5px;
        font-size: 13px;
        font-weight: 650;
        color: var(--rep-text);
    }

    .reportes-page .rep-panel-title {
        margin: 0 0 6px;
        color: var(--rep-primary);
        font-size: 16px;
        font-weight: 750;
    }

    .reportes-page .rep-panel-description {
        margin: 0 0 20px;
        color: var(--rep-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .reportes-page .rep-chart {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .reportes-page .rep-chart-row {
        min-width: 0;
    }

    .reportes-page .rep-chart-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 7px;
        font-size: 13px;
    }

    .reportes-page .rep-chart-label {
        color: var(--rep-text);
        overflow-wrap: anywhere;
    }

    .reportes-page .rep-chart-number {
        flex-shrink: 0;
        color: var(--rep-primary);
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .reportes-page .rep-chart-scroll {
        max-height: 340px;
        overflow-y: auto;
        padding-right: 6px;
    }

    .reportes-page .rep-empty {
        padding: 26px 16px;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        text-align: center;
        color: var(--rep-muted);
        font-size: 13px;
        line-height: 1.6;
    }

    .reportes-page .rep-empty strong {
        display: block;
        margin-bottom: 6px;
        color: var(--rep-primary);
    }

    .reportes-page .rep-detail-list {
        display: flex;
        flex-direction: column;
        gap: 0;
    }

    .reportes-page .rep-detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        padding: 13px 0;
        border-bottom: 1px solid #edf1f6;
        font-size: 13px;
    }

    .reportes-page .rep-detail-row:last-child {
        border-bottom: 0;
    }

    .reportes-page .rep-detail-value {
        flex-shrink: 0;
        font-weight: 750;
        color: var(--rep-primary);
        font-variant-numeric: tabular-nums;
    }

    .reportes-page .rep-detail-value.warning {
        color: #b54708;
    }

    .reportes-page .rep-detail-value.danger {
        color: #b42318;
    }

    .reportes-page .rep-access-card {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .reportes-page .rep-access-card:hover {
        border-color: #a5b9d2;
        box-shadow: 0 6px 16px rgba(23, 54, 93, 0.07);
    }

    .reportes-page .rep-access-card h3 {
        color: var(--rep-primary);
        margin: 0;
        font-size: 15px;
        font-weight: 750;
    }

    .reportes-page .rep-access-card p {
        color: var(--rep-muted);
        margin: 0;
        font-size: 13px;
        line-height: 1.65;
    }

    .reportes-page .rep-access-card .rep-btn {
        margin-top: auto;
        width: 100%;
    }

    .reportes-page .rep-note {
        border: 1px solid #cfe0f4;
        border-left: 4px solid #2563eb;
        border-radius: 9px;
        background: #eff6ff;
        color: #234b77;
        padding: 16px 18px;
        font-size: 13px;
        line-height: 1.7;
    }

    .reportes-page .rep-note strong {
        display: block;
        margin-bottom: 4px;
    }

    .reportes-page .rep-footer {
        padding: 18px 0 5px;
        border-top: 1px solid var(--rep-border);
        text-align: center;
        color: var(--rep-muted);
        font-size: 11px;
        line-height: 1.7;
    }

    @media (max-width: 1200px) {
        .reportes-page .rep-grid-four {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 900px) {
        .reportes-page .rep-grid-three {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .reportes-page .rep-header {
            flex-wrap: wrap;
            padding: 24px;
        }
    }

    @media (max-width: 650px) {
        .reportes-page .rep-grid-four,
        .reportes-page .rep-grid-three,
        .reportes-page .rep-grid-two {
            grid-template-columns: minmax(0, 1fr);
        }

        .reportes-page .rep-header {
            padding: 20px;
        }

        .reportes-page .rep-header h1 {
            font-size: 23px;
        }

        .reportes-page .rep-header-actions {
            width: 100%;
        }

        .reportes-page .rep-header-actions .rep-btn {
            width: 100%;
        }

        .reportes-page .rep-card {
            padding: 17px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .reportes-page * {
            transition: none !important;
        }
    }
</style>

<div class="reportes-page">

    {{-- ================================================================
         ENCABEZADO PRINCIPAL
    ================================================================= --}}

    <header class="rep-header">

        <div class="rep-header-content">

            <span class="rep-eyebrow">
                Módulo 8 · Gestión institucional
            </span>

            <h1>Reportes y estadísticas</h1>

            <p>
                Consulta los indicadores de gestión documental,
                información académica, digitalización y atención
                de solicitudes del área de Actas y Certificados
                de la UGEL N.° 08 – Cañete.
            </p>

        </div>

        <div class="rep-header-actions">
            <a
                href="{{ route('reportes.index') }}"
                class="rep-btn rep-btn-light"
            >
                Actualizar indicadores
            </a>
        </div>

    </header>

    {{-- ================================================================
         INDICADORES GENERALES
    ================================================================= --}}

    <section
        class="rep-section"
        aria-labelledby="rep-titulo-indicadores"
    >

        <div class="rep-section-heading">

            <div>

                <h2 id="rep-titulo-indicadores">
                    Indicadores generales
                </h2>

                <p>
                    Resumen de la información almacenada actualmente
                    en SIGLAC.
                </p>

            </div>

        </div>

        <div class="rep-grid rep-grid-four">

            @foreach ($tarjetas as $tarjeta)

                <article class="rep-card rep-metric">

                    <div
                        class="rep-icon {{ $tarjeta['color'] }}"
                        aria-hidden="true"
                    >
                        {{ $tarjeta['icono'] }}
                    </div>

                    <h3 class="rep-metric-title">
                        {{ $tarjeta['titulo'] }}
                    </h3>

                    <div class="rep-metric-value">
                        {{ $formatearNumero($tarjeta['valor']) }}
                    </div>

                    <p class="rep-description">
                        {{ $tarjeta['descripcion'] }}
                    </p>

                    @if ($tarjeta['ruta'])

                        <a
                            href="{{ route($tarjeta['ruta']) }}"
                            class="rep-link"
                        >
                            Consultar reporte &rarr;
                        </a>

                    @endif

                </article>

            @endforeach

        </div>

    </section>

    {{-- ================================================================
         COBERTURA DOCUMENTAL Y ATENCIÓN
    ================================================================= --}}

    <section
        class="rep-section"
        aria-labelledby="rep-titulo-cobertura"
    >

        <div class="rep-section-heading">

            <div>

                <h2 id="rep-titulo-cobertura">
                    Cobertura documental y atención
                </h2>

                <p>
                    Indicadores porcentuales de organización,
                    digitalización y seguimiento de solicitudes.
                </p>

            </div>

        </div>

        <div class="rep-grid rep-grid-four">

            @foreach ($coberturas as $cobertura)

                @php
                    $ancho = max(
                        0,
                        min(
                            100,
                            (float) ($cobertura['porcentaje'] ?? 0)
                        )
                    );
                @endphp

                <article class="rep-card">

                    <h3 class="rep-coverage-title">
                        {{ $cobertura['titulo'] }}
                    </h3>

                    <div class="rep-coverage-value">
                        {{ $formatearPorcentaje(
                            $cobertura['porcentaje']
                        ) }}
                    </div>

                    @if ($cobertura['porcentaje'] !== null)

                        <div
                            class="rep-progress-track"
                            role="progressbar"
                            aria-label="{{ $cobertura['titulo'] }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $ancho }}"
                        >

                            <span
                                class="rep-progress-fill {{ $cobertura['color'] }}"
                                style="width: {{ $ancho }}%;"
                            ></span>

                        </div>

                    @else

                        <div class="rep-description">
                            Sin registros suficientes para
                            calcular el porcentaje.
                        </div>

                    @endif

                    <p class="rep-coverage-count">

                        {{ $formatearNumero(
                            $cobertura['numerador']
                        ) }}

                        de

                        {{ $formatearNumero(
                            $cobertura['denominador']
                        ) }}

                    </p>

                    <p class="rep-description">
                        {{ $cobertura['descripcion'] }}
                    </p>

                </article>

            @endforeach

        </div>

    </section>

    {{-- ================================================================
         DISTRIBUCIÓN DE SOLICITUDES
    ================================================================= --}}

    <section
        class="rep-section"
        aria-labelledby="rep-titulo-solicitudes"
    >

        <div class="rep-section-heading">

            <div>

                <h2 id="rep-titulo-solicitudes">
                    Seguimiento de solicitudes
                </h2>

                <p>
                    Estado actual de las solicitudes de atención
                    documental.
                </p>

            </div>

        </div>

        <div class="rep-grid rep-grid-two">

            <article class="rep-card">

                <h3 class="rep-panel-title">
                    Solicitudes por estado
                </h3>

                <p class="rep-panel-description">
                    Distribución respecto al total de solicitudes
                    registradas.
                </p>

                @if ($totalSolicitudes === 0)

                    <div class="rep-empty">

                        <strong>
                            No existen solicitudes registradas
                        </strong>

                        Los indicadores se actualizarán cuando se
                        incorporen solicitudes al sistema.

                    </div>

                @else

                    <div class="rep-chart">

                        @foreach ($estados as $estado)

                            <div class="rep-chart-row">

                                <div class="rep-chart-heading">

                                    <span class="rep-chart-label">
                                        {{ $estado['nombre'] }}
                                    </span>

                                    <span class="rep-chart-number">

                                        {{ $formatearNumero(
                                            $estado['cantidad']
                                        ) }}

                                        ({{ $formatearPorcentaje(
                                            $estado['porcentaje']
                                        ) }})

                                    </span>

                                </div>

                                <div
                                    class="rep-progress-track"
                                    aria-hidden="true"
                                >

                                    <span
                                        class="rep-progress-fill {{ $estado['color'] }}"
                                        style="width: {{ max(0, min(100, $estado['porcentaje'] ?? 0)) }}%;"
                                    ></span>

                                </div>

                            </div>

                        @endforeach

                    </div>

                @endif

            </article>

            <article class="rep-card">

                <h3 class="rep-panel-title">
                    Resumen de atención documental
                </h3>

                <p class="rep-panel-description">
                    Solicitudes y documentos asociados mediante
                    vínculos activos.
                </p>

                <div class="rep-detail-list">

                    <div class="rep-detail-row">

                        <span>Total de solicitudes</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['solicitudes']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Solicitudes abiertas</span>

                        <span class="rep-detail-value warning">
                            {{ $formatearNumero(
                                $indicadores['solicitudes_abiertas']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Solicitudes cerradas</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['solicitudes_cerradas']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Solicitudes atendidas</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['solicitudes_atendidas']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Actas distintas vinculadas</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['actas_vinculadas']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Subsanaciones distintas vinculadas</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['subsanaciones_vinculadas']
                            ) }}
                        </span>

                    </div>

                </div>

                <a
                    href="{{ route('reportes.solicitudes') }}"
                    class="rep-link"
                >
                    Consultar detalle de solicitudes &rarr;
                </a>

            </article>

        </div>

    </section>

    {{-- ================================================================
         DISTRIBUCIÓN DE ACTAS
    ================================================================= --}}

    <section
        class="rep-section"
        aria-labelledby="rep-titulo-actas"
    >

        <div class="rep-section-heading">

            <div>

                <h2 id="rep-titulo-actas">
                    Distribución de actas históricas
                </h2>

                <p>
                    Clasificación de documentos activos por
                    año académico y nivel educativo.
                </p>

            </div>

        </div>

        <div class="rep-grid rep-grid-two">

            <article class="rep-card">

                <h3 class="rep-panel-title">
                    Actas por año académico
                </h3>

                <p class="rep-panel-description">
                    Cantidad de actas registradas en cada año.
                </p>

                <div class="rep-chart rep-chart-scroll">

                    @forelse ($actasPorAnio as $grupo)

                        @php
                            $ancho = min(
                                100,
                                max(
                                    0,
                                    ((int) $grupo->total / $maximoAnio)
                                        * 100
                                )
                            );
                        @endphp

                        <div class="rep-chart-row">

                            <div class="rep-chart-heading">

                                <span class="rep-chart-label">
                                    {{ $grupo->etiqueta ?? 'Sin año' }}
                                </span>

                                <span class="rep-chart-number">
                                    {{ $formatearNumero(
                                        $grupo->total
                                    ) }}
                                </span>

                            </div>

                            <div
                                class="rep-progress-track"
                                aria-hidden="true"
                            >

                                <span
                                    class="rep-progress-fill azul"
                                    style="width: {{ $ancho }}%;"
                                ></span>

                            </div>

                        </div>

                    @empty

                        <div class="rep-empty">

                            <strong>
                                Sin actas disponibles
                            </strong>

                            No existen registros activos para
                            esta agrupación.

                        </div>

                    @endforelse

                </div>

            </article>

            <article class="rep-card">

                <h3 class="rep-panel-title">
                    Actas por nivel educativo
                </h3>

                <p class="rep-panel-description">
                    Distribución documental por nivel.
                </p>

                <div class="rep-chart rep-chart-scroll">

                    @forelse ($actasPorNivel as $grupo)

                        @php
                            $ancho = min(
                                100,
                                max(
                                    0,
                                    ((int) $grupo->total / $maximoNivel)
                                        * 100
                                )
                            );
                        @endphp

                        <div class="rep-chart-row">

                            <div class="rep-chart-heading">

                                <span class="rep-chart-label">
                                    {{ $grupo->etiqueta ?? 'Sin nivel' }}
                                </span>

                                <span class="rep-chart-number">
                                    {{ $formatearNumero(
                                        $grupo->total
                                    ) }}
                                </span>

                            </div>

                            <div
                                class="rep-progress-track"
                                aria-hidden="true"
                            >

                                <span
                                    class="rep-progress-fill violeta"
                                    style="width: {{ $ancho }}%;"
                                ></span>

                            </div>

                        </div>

                    @empty

                        <div class="rep-empty">

                            <strong>
                                Sin actas disponibles
                            </strong>

                            No existen documentos activos para
                            esta agrupación.

                        </div>

                    @endforelse

                </div>

            </article>

        </div>

    </section>

    {{-- ================================================================
         ORGANIZACIÓN Y DIGITALIZACIÓN
    ================================================================= --}}

    <section
        class="rep-section"
        aria-labelledby="rep-titulo-organizacion"
    >

        <div class="rep-section-heading">

            <div>

                <h2 id="rep-titulo-organizacion">
                    Organización y digitalización documental
                </h2>

                <p>
                    Identificación de actas pendientes de organización
                    física o incorporación al repositorio digital.
                </p>

            </div>

        </div>

        <div class="rep-grid rep-grid-two">

            <article class="rep-card">

                <h3 class="rep-panel-title">
                    Ubicación física documental
                </h3>

                <div class="rep-detail-list">

                    <div class="rep-detail-row">

                        <span>Actas con ubicación activa</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['actas_con_ubicacion']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Actas sin ubicación asignada</span>

                        <span class="rep-detail-value warning">
                            {{ $formatearNumero(
                                $indicadores['actas_sin_ubicacion']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Actas con ubicación inactiva</span>

                        <span class="rep-detail-value danger">
                            {{ $formatearNumero(
                                $indicadores['actas_ubicacion_inactiva']
                            ) }}
                        </span>

                    </div>

                </div>

                <a
                    href="{{ route('reportes.ubicaciones') }}"
                    class="rep-link"
                >
                    Consultar ubicación documental &rarr;
                </a>

            </article>

            <article class="rep-card">

                <h3 class="rep-panel-title">
                    Digitalización documental
                </h3>

                <div class="rep-detail-list">

                    <div class="rep-detail-row">

                        <span>Actas con digitalización activa</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['actas_digitalizadas']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Actas sin digitalización activa</span>

                        <span class="rep-detail-value warning">
                            {{ $formatearNumero(
                                $indicadores['actas_no_digitalizadas']
                            ) }}
                        </span>

                    </div>

                    <div class="rep-detail-row">

                        <span>Total de archivos digitales activos</span>

                        <span class="rep-detail-value">
                            {{ $formatearNumero(
                                $indicadores['digitalizaciones']
                            ) }}
                        </span>

                    </div>

                </div>

                <a
                    href="{{ route('reportes.digitalizaciones') }}"
                    class="rep-link"
                >
                    Consultar digitalizaciones &rarr;
                </a>

            </article>

        </div>

    </section>

    {{-- ================================================================
         ACCESO A REPORTES ESPECIALIZADOS
    ================================================================= --}}

    <section
        class="rep-section"
        aria-labelledby="rep-titulo-especializados"
    >

        <div class="rep-section-heading">

            <div>

                <h2 id="rep-titulo-especializados">
                    Reportes especializados
                </h2>

                <p>
                    Accede a las consultas detalladas y aplica
                    los filtros correspondientes.
                </p>

            </div>

        </div>

        <div class="rep-grid rep-grid-three">

            @foreach ($reportes as $reporte)

                <article class="rep-card rep-access-card">

                    <div
                        class="rep-icon {{ $reporte['color'] }}"
                        aria-hidden="true"
                    >
                        {{ $reporte['codigo'] }}
                    </div>

                    <h3>
                        {{ $reporte['titulo'] }}
                    </h3>

                    <p>
                        {{ $reporte['descripcion'] }}
                    </p>

                    <a
                        href="{{ route($reporte['ruta']) }}"
                        class="rep-btn"
                    >
                        Abrir reporte &rarr;
                    </a>

                </article>

            @endforeach

        </div>

    </section>

    {{-- ================================================================
         CONSIDERACIONES SOBRE LOS INDICADORES
    ================================================================= --}}

    <div class="rep-section rep-note">

        <strong>
            Consideraciones sobre la información presentada
        </strong>

        Los indicadores se calculan utilizando los registros
        existentes en SIGLAC. La cobertura de ubicación y
        digitalización se determina sobre actas activas.

        Una ubicación registrada no garantiza la verificación
        física del documento. La existencia de archivos digitales
        tampoco implica que hayan sido procesados mediante OCR
        o validados por el personal responsable.

    </div>

    <footer class="rep-footer">

        Sistema Web de Gestión y Localización de Actas y
        Certificados Históricos — SIGLAC.

        <br>

        UGEL N.° 08 – Cañete |
        Reportes y estadísticas.

        <br>

        Consulta generada:
        {{ now()->format('d/m/Y H:i') }}

    </footer>

</div>

@endsection