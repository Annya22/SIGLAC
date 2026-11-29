@php

    $tiposExportacion = [
        'reportes.index' => 'index',
        'reportes.actas' => 'actas',
        'reportes.subsanaciones' => 'subsanaciones',
        'reportes.solicitudes' => 'solicitudes',
        'reportes.tiempos' => 'tiempos',
        'reportes.ubicaciones' => 'ubicaciones',
        'reportes.digitalizaciones' => 'digitalizaciones',
    ];

    $nombreRutaExportacion = request()->route()?->getName();

    $tipoExportacion = $tiposExportacion[
        $nombreRutaExportacion
    ] ?? null;

    $mostrarExportaciones =
        ($puedeExportar ?? false)
        && $tipoExportacion !== null
        && auth()->user()?->hasPermission('reportes.ver')
        && auth()->user()?->hasPermission('reportes.exportar');

@endphp

@if ($mostrarExportaciones)

    @php

        /*
         * Únicamente se utilizan los filtros validados
         * y aplicados por ReporteController.
         *
         * No se incluye la página actual.
         */

        $filtrosExportacion = $filtros ?? [];

        unset($filtrosExportacion['page']);

        $urlExportacionCsv = route(
            'reportes.exportar',
            array_merge(
                $filtrosExportacion,
                [
                    'tipo' => $tipoExportacion,
                    'formato' => 'csv',
                ]
            )
        );

        $urlExportacionPdf = route(
            'reportes.exportar',
            array_merge(
                $filtrosExportacion,
                [
                    'tipo' => $tipoExportacion,
                    'formato' => 'pdf',
                ]
            )
        );

    @endphp

    <style>

        .siglac-export-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 18px;
            padding: 18px 20px;
            margin-bottom: 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
        }

        .siglac-export-info {
            flex: 1;
            min-width: 220px;
        }

        .siglac-export-title {
            margin: 0 0 6px;
            color: #17365d;
            font-size: 15px;
            font-weight: 750;
        }

        .siglac-export-description {
            margin: 0;
            color: #64748b;
            font-size: 12px;
            line-height: 1.6;
        }

        .siglac-export-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .siglac-export-btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 9px;
            min-height: 42px;
            padding: 11px 16px;
            border: 1px solid transparent;
            border-radius: 8px;
            color: #ffffff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 650;
            line-height: 1.4;
            transition: background .2s ease;
        }

        .siglac-export-btn.csv {
            background: #027a48;
            border-color: #027a48;
        }

        .siglac-export-btn.csv:hover {
            background: #05603a;
            color: #ffffff;
            text-decoration: none;
        }

        .siglac-export-btn.pdf {
            background: #b42318;
            border-color: #b42318;
        }

        .siglac-export-btn.pdf:hover {
            background: #912018;
            color: #ffffff;
            text-decoration: none;
        }

        .siglac-export-btn:focus-visible {
            outline: 3px solid #60a5fa;
            outline-offset: 3px;
        }

        .siglac-export-icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .siglac-export-note {
            width: 100%;
            margin: 0;
            padding-top: 12px;
            border-top: 1px solid #edf2f7;
            color: #64748b;
            font-size: 11px;
            line-height: 1.65;
        }

        @media (max-width: 650px) {

            .siglac-export-toolbar {
                padding: 15px;
            }

            .siglac-export-info {
                min-width: 0;
                width: 100%;
            }

            .siglac-export-actions {
                width: 100%;
            }

            .siglac-export-btn {
                flex: 1;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .siglac-export-btn {
                transition: none;
            }

        }

    </style>

    <section
        class="siglac-export-toolbar"
        aria-labelledby="siglac-export-title"
    >

        <div class="siglac-export-info">

            <h2
                class="siglac-export-title"
                id="siglac-export-title"
            >
                Exportación de reportes
            </h2>

            <p class="siglac-export-description">

                @if ($tipoExportacion === 'index')

                    Descarga el resumen general de indicadores
                    y estadísticas institucionales.

                @else

                    Descarga la información correspondiente
                    a los filtros de consulta aplicados.

                @endif

            </p>

        </div>

        <div class="siglac-export-actions">

            {{-- EXPORTACIÓN CSV --}}

            <a
                href="{{ $urlExportacionCsv }}"
                class="siglac-export-btn csv"
                title="Descargar reporte en formato CSV"
            >

                <svg
                    class="siglac-export-icon"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >

                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>

                    <path d="M14 2v6h6"/>

                    <path d="M8 12h8"/>

                    <path d="M8 16h8"/>

                    <path d="M12 12v8"/>

                </svg>

                Exportar CSV

            </a>

            {{-- EXPORTACIÓN PDF --}}

            <a
                href="{{ $urlExportacionPdf }}"
                class="siglac-export-btn pdf"
                title="Descargar reporte en formato PDF"
            >

                <svg
                    class="siglac-export-icon"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >

                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>

                    <path d="M14 2v6h6"/>

                    <path d="M8 13h8"/>

                    <path d="M8 17h8"/>

                </svg>

                Exportar PDF

            </a>

        </div>

        <p class="siglac-export-note">

            @if ($tipoExportacion === 'index')

                El CSV contiene los indicadores y agrupaciones
                del resumen general. El PDF presenta un
                documento de consulta institucional, con un
                máximo de 30 categorías por agrupación.

            @else

                CSV: todos los registros detallados que cumplen
                los filtros aplicados.

                PDF: indicadores, agrupaciones y hasta
                200 registros detallados, con un máximo de
                30 categorías por agrupación.

                Aplica los filtros antes de exportar.

            @endif

        </p>

    </section>

@endif