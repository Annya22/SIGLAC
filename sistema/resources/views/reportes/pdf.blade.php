<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>{{ $titulo }} - SIGLAC</title>

    <style>

        @page {
            margin: 32px 32px 48px 32px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #26364a;
            line-height: 1.5;
            margin: 0;
        }

        .encabezado {
            border-bottom: 3px solid #17365d;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .encabezado-tabla {
            width: 100%;
            border-collapse: collapse;
        }

        .encabezado-tabla td {
            vertical-align: middle;
            padding: 0;
        }

        .marca {
            background: #17365d;
            color: #ffffff;
            padding: 14px 12px;
            text-align: center;
            width: 85px;
            font-size: 18px;
            font-weight: bold;
        }

        .institucion {
            padding-left: 14px !important;
        }

        .institucion h1 {
            font-size: 15px;
            color: #17365d;
            margin: 0 0 3px;
        }

        .institucion p {
            font-size: 9px;
            color: #64748b;
            margin: 2px 0;
        }

        .codigo-reporte {
            text-align: right;
            color: #17365d;
            font-size: 12px;
            font-weight: bold;
        }

        .titulo-documento {
            margin: 0 0 8px;
            color: #17365d;
            font-size: 21px;
            font-weight: bold;
            line-height: 1.3;
        }

        .subtitulo {
            color: #64748b;
            font-size: 9px;
            margin: 0 0 15px;
        }

        .clasificacion {
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            padding: 9px 12px;
            margin-bottom: 18px;
            color: #334155;
            font-size: 9px;
        }

        .seccion {
            margin-top: 20px;
            margin-bottom: 17px;
        }

        .titulo-seccion {
            font-size: 13px;
            font-weight: bold;
            color: #17365d;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 6px;
            margin: 0 0 10px;
            page-break-after: avoid;
        }

        .tabla {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        .tabla thead {
            display: table-header-group;
        }

        .tabla tr {
            page-break-inside: avoid;
        }

        .tabla th {
            background: #17365d;
            color: #ffffff;
            text-align: left;
            font-weight: bold;
            padding: 8px 6px;
            font-size: 9px;
            border: 1px solid #17365d;
            word-wrap: break-word;
        }

        .tabla td {
            padding: 7px 6px;
            border: 1px solid #dbe3ed;
            vertical-align: top;
            word-wrap: break-word;
            font-size: 9px;
        }

        .tabla tbody tr:nth-child(even) {
            background: #f5f8fc;
        }

        .tabla-detalle th {
            font-size: 8px;
            padding: 7px 4px;
        }

        .tabla-detalle td {
            font-size: 8px;
            padding: 6px 4px;
        }

        .tabla-indicadores td:first-child {
            width: 70%;
        }

        .tabla-indicadores td:last-child {
            width: 30%;
            color: #17365d;
            font-weight: bold;
            text-align: right;
        }

        .grupo-titulo {
            font-size: 11px;
            color: #17365d;
            margin: 14px 0 7px;
            page-break-after: avoid;
        }

        .numero {
            text-align: right;
        }

        .muted {
            color: #64748b;
        }

        .sin-registros {
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            color: #64748b;
            text-align: center;
            padding: 14px;
            margin-bottom: 12px;
        }

        .nota {
            background: #eff6ff;
            border: 1px solid #cfe0f4;
            border-left: 3px solid #2563eb;
            padding: 10px 12px;
            font-size: 9px;
            color: #234b77;
            line-height: 1.6;
            margin: 10px 0;
        }

        .aviso {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
            padding: 10px 12px;
            font-size: 9px;
            margin-bottom: 12px;
        }

        .pie-documento {
            color: #64748b;
            font-size: 8px;
            border-top: 1px solid #cbd5e1;
            padding-top: 10px;
            margin-top: 20px;
            line-height: 1.7;
        }

    </style>

</head>

<body>

    {{-- ENCABEZADO INSTITUCIONAL --}}

    <div class="encabezado">

        <table class="encabezado-tabla">

            <tr>

                <td style="width: 85px;">

                    <div class="marca">
                        SIGLAC
                    </div>

                </td>

                <td class="institucion">

                    <h1>
                        UGEL N.° 08 – Cañete
                    </h1>

                    <p>
                        Área de Actas y Certificados
                    </p>

                    <p>
                        Sistema Web de Gestión y Localización
                        de Actas y Certificados Históricos
                    </p>

                </td>

                <td
                    class="codigo-reporte"
                    style="width: 75px;"
                >

                    {{ $codigo }}

                </td>

            </tr>

        </table>

    </div>

    <h1 class="titulo-documento">
        {{ $titulo }}
    </h1>

    <p class="subtitulo">

        Módulo 8 — Reportes y estadísticas

        | Fecha de generación:
        {{ $fechaGeneracion }}

    </p>

    <div class="clasificacion">

        <strong>Documento de uso institucional.</strong>

        Información generada automáticamente a partir
        de los registros existentes en SIGLAC.

        No constituye un certificado oficial de estudios.

    </div>

    {{-- FILTROS APLICADOS --}}

    <div class="seccion">

        <h2 class="titulo-seccion">
            1. Filtros aplicados
        </h2>

        @if (count($filtros) > 0)

            <table class="tabla">

                <thead>

                    <tr>
                        <th style="width: 45%;">
                            Criterio
                        </th>

                        <th style="width: 55%;">
                            Valor aplicado
                        </th>
                    </tr>

                </thead>

                <tbody>

                    @foreach ($filtros as $filtro)

                        <tr>

                            <td>
                                {{ $filtro['etiqueta'] }}
                            </td>

                            <td>
                                {{ $filtro['valor'] }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        @else

            <div class="sin-registros">

                Consulta general sin filtros adicionales.

            </div>

        @endif

    </div>

    {{-- CRITERIOS DE INTERPRETACIÓN --}}

    <div class="nota">

        <strong>
            Alcance de la información:
        </strong>

        {{ $nota }}

    </div>

    {{-- INDICADORES --}}

    <div class="seccion">

        <h2 class="titulo-seccion">
            2. Indicadores estadísticos
        </h2>

        @if (count($indicadores) > 0)

            <table class="tabla tabla-indicadores">

                <thead>

                    <tr>

                        <th style="width: 70%;">
                            Indicador
                        </th>

                        <th style="width: 30%;">
                            Resultado
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @foreach ($indicadores as $indicador)

                        <tr>

                            <td>
                                {{ $indicador['etiqueta'] }}
                            </td>

                            <td>
                                {{ $indicador['valor'] }}
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        @else

            <div class="sin-registros">

                No existen indicadores disponibles.

            </div>

        @endif

    </div>

    {{-- AGRUPACIONES ESTADÍSTICAS --}}

    <div class="seccion">

        <h2 class="titulo-seccion">
            3. Distribución estadística
        </h2>

        @forelse ($grupos as $grupo)

            <h3 class="grupo-titulo">

                {{ $grupo['titulo'] }}

            </h3>

            @if (count($grupo['filas']) > 0)

                <table class="tabla">

                    <thead>

                        <tr>

                            <th
                                style="width: {{ $grupo['esTiempo'] ? '55%' : '75%' }};"
                            >
                                Categoría
                            </th>

                            <th
                                style="width: {{ $grupo['esTiempo'] ? '20%' : '25%' }};"
                            >
                                Cantidad
                            </th>

                            @if ($grupo['esTiempo'])

                                <th style="width: 25%;">
                                    Promedio
                                </th>

                            @endif

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($grupo['filas'] as $fila)

                            <tr>

                                <td>

                                    {{ $fila['categoria'] }}

                                </td>

                                <td class="numero">

                                    {{ number_format(
                                        $fila['total'],
                                        0,
                                        '.',
                                        ','
                                    ) }}

                                </td>

                                @if ($grupo['esTiempo'])

                                    <td class="numero">

                                        {{ $fila['promedio'] }}

                                    </td>

                                @endif

                            </tr>

                        @endforeach

                    </tbody>

                </table>

                @if ($grupo['truncado'])

                    <div class="aviso">

                        Se muestran las primeras
                        {{ count($grupo['filas']) }}
                        categorías de un total de
                        {{ $grupo['totalCategorias'] }}.

                        Consulta la interfaz del reporte
                        para visualizar las agrupaciones completas.

                    </div>

                @endif

            @else

                <div class="sin-registros">

                    No existen registros para esta agrupación.

                </div>

            @endif

        @empty

            <div class="sin-registros">

                No existen agrupaciones disponibles.

            </div>

        @endforelse

    </div>

    {{-- DETALLE DE REGISTROS --}}

    @if ($tipo !== 'index')

        <div class="seccion">

            <h2 class="titulo-seccion">
                4. Detalle de registros
            </h2>

            <p class="muted">

                Total de registros encontrados:
                {{ number_format(
                    $totalRegistros ?? 0,
                    0,
                    '.',
                    ','
                ) }}

                | Registros incluidos:
                {{ count($filas) }}

            </p>

            @if ($detalleTruncado)

                <div class="aviso">

                    <strong>
                        Límite de exportación PDF:
                    </strong>

                    Este documento incluye un máximo de
                    {{ $limitePdf }} registros detallados.

                    Para obtener todos los registros que
                    cumplen los filtros aplicados,
                    utiliza la exportación CSV.

                    Los indicadores estadísticos corresponden
                    al conjunto consultado, no solamente
                    a las filas incluidas en este PDF.

                </div>

            @endif

            @if (count($filas) > 0)

                <table class="tabla tabla-detalle">

                    <thead>

                        <tr>

                            @foreach ($columnas as $columna)

                                <th>
                                    {{ $columna }}
                                </th>

                            @endforeach

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($filas as $fila)

                            <tr>

                                @foreach ($fila as $valor)

                                    <td>

                                        {{ $valor === null || $valor === ''
                                            ? 'Sin datos'
                                            : $valor }}

                                    </td>

                                @endforeach

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            @else

                <div class="sin-registros">

                    No se encontraron registros con
                    los filtros aplicados.

                </div>

            @endif

        </div>

    @endif

    {{-- PIE DEL DOCUMENTO --}}

    <div class="pie-documento">

        <strong>
            Sistema Web de Gestión y Localización de Actas
            y Certificados Históricos — SIGLAC.
        </strong>

        <br>

        UGEL N.° 08 – Cañete.

        <br>

        Documento generado automáticamente para
        fines de consulta y gestión interna.

        <br>

        La información corresponde a los registros
        consultados en el momento de generación
        del reporte.

    </div>

</body>

</html>