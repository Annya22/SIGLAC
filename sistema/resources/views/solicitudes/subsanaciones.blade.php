@extends('layouts.app')

@section('title', 'Vincular subsanaciones')

@section('content')

<style>
    .subsanaciones-page {
        --primary: #17365d;
        --primary-light: #edf3fa;
        --border: #dce4ed;
        --muted: #64748b;
        --success: #166534;
        --warning: #92400e;
        color: #243447;
    }

    .subsanaciones-page * {
        box-sizing: border-box;
    }

    .subsanaciones-page .sub-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
    }

    .sub-header h1 {
        margin: 0 0 8px;
        color: var(--primary);
        font-size: 26px;
    }

    .sub-header p {
        margin: 0;
        color: var(--muted);
        font-size: 14px;
        line-height: 1.6;
    }

    .sub-button {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 11px 17px;
        border: 1px solid transparent;
        border-radius: 7px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color .2s;
    }

    .sub-button-primary {
        background: #17365d;
        color: #ffffff;
    }

    .sub-button-primary:hover {
        background: #102744;
        color: #ffffff;
    }

    .sub-button-secondary {
        background: #ffffff;
        border-color: #cbd5e1;
        color: #17365d;
    }

    .sub-button-secondary:hover {
        background: #edf3fa;
    }

    .sub-button-success {
        background: #166534;
        color: #ffffff;
    }

    .sub-button-success:hover {
        background: #14532d;
        color: #ffffff;
    }

    .sub-button-warning {
        background: #a16207;
        color: #ffffff;
    }

    .sub-button-warning:hover {
        background: #854d0e;
        color: #ffffff;
    }

    .sub-card {
        background: #ffffff;
        border: 1px solid var(--border);
        border-radius: 10px;
        margin-bottom: 22px;
        overflow: hidden;
        box-shadow: 0 2px 7px rgba(15, 23, 42, .04);
    }

    .sub-card-header {
        padding: 17px 20px;
        background: #f8fafc;
        border-bottom: 1px solid var(--border);
    }

    .sub-card-header h2,
    .sub-card-header h3 {
        color: var(--primary);
        font-size: 16px;
        margin: 0;
    }

    .sub-card-header p {
        color: var(--muted);
        font-size: 13px;
        margin: 6px 0 0;
        line-height: 1.5;
    }

    .sub-card-body {
        padding: 20px;
    }

    .sub-reference-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    .sub-code {
        font-weight: 700;
        color: var(--primary);
        font-size: 17px;
    }

    .sub-reference-grid,
    .sub-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .sub-reference-item,
    .sub-info-item {
        min-width: 0;
    }

    .sub-reference-item label,
    .sub-info-item label {
        display: block;
        color: var(--muted);
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .sub-reference-item span,
    .sub-info-item span {
        display: block;
        color: #243447;
        font-size: 14px;
        font-weight: 500;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .sub-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 20px;
        padding: 6px 11px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .sub-badge-blue {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .sub-badge-green {
        background: #dcfce7;
        color: #166534;
    }

    .sub-badge-amber {
        background: #fef3c7;
        color: #92400e;
    }

    .sub-badge-gray {
        background: #e2e8f0;
        color: #475569;
    }

    .sub-badge-red {
        background: #fee2e2;
        color: #991b1b;
    }

    .sub-filters-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .sub-field {
        min-width: 0;
    }

    .sub-field label {
        display: block;
        margin-bottom: 7px;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
    }

    .sub-field input,
    .sub-field select,
    .sub-field textarea {
        width: 100%;
        min-height: 42px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        padding: 10px 12px;
        color: #243447;
        font-family: inherit;
        font-size: 13px;
    }

    .sub-field input:focus,
    .sub-field select:focus,
    .sub-field textarea:focus {
        outline: none;
        border-color: #4775ad;
        box-shadow: 0 0 0 3px rgba(71, 117, 173, .12);
    }

    .sub-field textarea {
        resize: vertical;
        min-height: 85px;
        line-height: 1.6;
    }

    .sub-field small {
        display: block;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.5;
        margin-top: 6px;
    }

    .sub-filter-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid var(--border);
    }

    .sub-alert {
        border: 1px solid transparent;
        padding: 13px 16px;
        border-radius: 7px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .sub-alert-success {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #166534;
    }

    .sub-alert-error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
    }

    .sub-alert-warning {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }

    .sub-alert-info {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1e40af;
    }

    .sub-alert ul {
        margin: 7px 0 0;
        padding-left: 20px;
    }

    .sub-results-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 26px 0 16px;
    }

    .sub-results-header h2 {
        color: var(--primary);
        margin: 0;
        font-size: 19px;
    }

    .sub-results-header span {
        color: var(--muted);
        font-size: 13px;
    }

    .sub-result-card {
        background: #ffffff;
        border: 1px solid var(--border);
        border-radius: 10px;
        margin-bottom: 18px;
        overflow: hidden;
        box-shadow: 0 2px 7px rgba(15, 23, 42, .04);
    }

    .sub-result-linked {
        border-left: 4px solid #16a34a;
    }

    .sub-result-inactive {
        border-left: 4px solid #d97706;
    }

    .sub-result-available {
        border-left: 4px solid #17365d;
    }

    .sub-result-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        padding: 17px 20px;
        border-bottom: 1px solid var(--border);
        background: #f8fafc;
    }

    .sub-result-top h3 {
        color: var(--primary);
        margin: 0 0 7px;
        font-size: 17px;
        overflow-wrap: anywhere;
    }

    .sub-result-top p {
        color: var(--muted);
        font-size: 12px;
        margin: 0;
        line-height: 1.5;
    }

    .sub-result-badges {
        display: flex;
        gap: 6px;
        align-items: center;
        flex-wrap: wrap;
    }

    .sub-result-body {
        padding: 20px;
    }

    .sub-section-title {
        color: var(--primary);
        font-size: 14px;
        font-weight: 700;
        margin: 0 0 15px;
    }

    .sub-section-divider {
        margin: 21px 0;
        border: 0;
        border-top: 1px solid var(--border);
    }

    .sub-document-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        align-items: start;
    }

    .sub-document-panel {
        border: 1px solid var(--border);
        border-radius: 8px;
        background: #ffffff;
        overflow: hidden;
    }

    .sub-document-header {
        padding: 12px 15px;
        background: #edf3fa;
        color: var(--primary);
        border-bottom: 1px solid var(--border);
        font-size: 13px;
        font-weight: 700;
    }

    .sub-document-content {
        padding: 15px;
    }

    .sub-document-row {
        display: grid;
        grid-template-columns: 115px minmax(0, 1fr);
        gap: 10px;
        padding: 7px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12px;
        line-height: 1.5;
    }

    .sub-document-row:last-child {
        border-bottom: 0;
    }

    .sub-document-label {
        color: var(--muted);
        font-weight: 600;
    }

    .sub-document-value {
        color: #243447;
        overflow-wrap: anywhere;
    }

    .sub-location {
        background: #edf3fa;
        border: 1px solid #c5d5e8;
        border-radius: 8px;
        padding: 14px 16px;
        margin-top: 17px;
        line-height: 1.6;
    }

    .sub-location h4 {
        color: var(--primary);
        font-size: 13px;
        margin: 0 0 8px;
    }

    .sub-location p {
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .sub-location small {
        color: var(--muted);
        font-size: 12px;
        display: block;
        margin-top: 5px;
        overflow-wrap: anywhere;
    }

    .sub-observation {
        padding: 12px 15px;
        margin-top: 16px;
        background: #f8fafc;
        border: 1px solid var(--border);
        border-radius: 7px;
    }

    .sub-observation strong {
        display: block;
        color: var(--primary);
        font-size: 12px;
        margin-bottom: 6px;
    }

    .sub-observation p {
        color: #334155;
        font-size: 13px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        margin: 0;
    }

    .sub-link-panel {
        padding: 18px 20px;
        background: #f8fafc;
        border-top: 1px solid var(--border);
    }

    .sub-link-panel h4 {
        margin: 0 0 8px;
        color: var(--primary);
        font-size: 14px;
    }

    .sub-link-panel p {
        font-size: 12px;
        color: var(--muted);
        margin: 0 0 12px;
        line-height: 1.6;
    }

    .sub-linked-notice {
        border: 1px solid #bbf7d0;
        border-radius: 7px;
        background: #f0fdf4;
        color: #166534;
        padding: 12px 14px;
        font-size: 13px;
        line-height: 1.6;
    }

    .sub-counter {
        display: block;
        text-align: right;
        font-size: 11px;
        color: var(--muted);
        margin-top: 6px;
    }

    .sub-counter-limit {
        color: #991b1b;
        font-weight: 700;
    }

    .sub-link-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 13px;
    }

    .sub-empty {
        text-align: center;
        background: #ffffff;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 45px 20px;
    }

    .sub-empty h3 {
        color: var(--primary);
        font-size: 17px;
        margin: 0 0 12px;
    }

    .sub-empty p {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
        margin: 0 auto 18px;
        max-width: 520px;
    }

    .sub-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: #ffffff;
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 14px 18px;
        margin-top: 22px;
    }

    .sub-pagination-info {
        color: var(--muted);
        font-size: 12px;
    }

    .sub-pagination-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .sub-pagination-disabled {
        background: #f1f5f9;
        color: #94a3b8;
        border-color: #e2e8f0;
        cursor: default;
    }

    .sub-page-number {
        font-weight: 600;
        font-size: 12px;
        color: var(--primary);
    }

    .sub-bottom-actions {
        margin-top: 22px;
        display: flex;
        justify-content: flex-start;
    }

    @media (max-width: 1050px) {

        .sub-reference-grid,
        .sub-info-grid,
        .sub-filters-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 750px) {

        .sub-document-grid {
            grid-template-columns: 1fr;
        }

        .sub-card-body,
        .sub-result-body,
        .sub-link-panel {
            padding: 15px;
        }

    }

    @media (max-width: 540px) {

        .sub-reference-grid,
        .sub-info-grid,
        .sub-filters-grid {
            grid-template-columns: 1fr;
        }

        .sub-header h1 {
            font-size: 22px;
        }

        .sub-filter-actions,
        .sub-link-actions {
            justify-content: stretch;
        }

        .sub-filter-actions .sub-button,
        .sub-link-actions .sub-button {
            flex: 1;
        }

        .sub-document-row {
            grid-template-columns: 95px minmax(0, 1fr);
        }

    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | Información de referencia de la solicitud
    |--------------------------------------------------------------------------
    */

    $estudianteIdentificado = $solicitud->estudiante;

    $nombreIdentificado = $estudianteIdentificado
        ? trim(implode(' ', array_filter([
            $estudianteIdentificado->apellido_paterno,
            $estudianteIdentificado->apellido_materno,
            $estudianteIdentificado->nombres,
        ])))
        : null;

    $periodoDeclarado = 'No precisado';

    if (
        $solicitud->anio_inicio_declarado !== null
        && $solicitud->anio_fin_declarado !== null
    ) {

        $periodoDeclarado =
            $solicitud->anio_inicio_declarado .
            ' - ' .
            $solicitud->anio_fin_declarado;

    } elseif ($solicitud->anio_inicio_declarado !== null) {

        $periodoDeclarado =
            'Desde ' . $solicitud->anio_inicio_declarado;

    } elseif ($solicitud->anio_fin_declarado !== null) {

        $periodoDeclarado =
            'Hasta ' . $solicitud->anio_fin_declarado;

    }

    $estadoSolicitud = match ($solicitud->estado) {
        'en_busqueda' => 'En búsqueda',
        'observada' => 'Observada',
        'atendida' => 'Atendida',
        'no_localizada' => 'No localizada',
        default => 'Estado no identificado',
    };

    $claseEstado = match ($solicitud->estado) {
        'en_busqueda' => 'sub-badge-blue',
        'observada' => 'sub-badge-amber',
        'atendida' => 'sub-badge-green',
        'no_localizada' => 'sub-badge-red',
        default => 'sub-badge-gray',
    };

    $declaraDesaprobado = match (
        $solicitud->declara_desaprobado
    ) {
        'si' => 'Sí',
        'no' => 'No',
        default => 'No precisa',
    };

    $datosReferencia = [

        [
            'Estudiante declarado',
            $solicitud->nombres_estudiante_declarados
                ?: 'No precisado',
        ],

        [
            'Estudiante identificado',
            $nombreIdentificado
                ?: 'Pendiente de identificación',
        ],

        [
            'Institución declarada',
            $solicitud->institucion_declarada
                ?: 'No precisada',
        ],

        [
            'Institución identificada',
            $solicitud->institucionEducativa?->nombre
                ?? 'Pendiente de identificación',
        ],

        [
            'Nivel declarado',
            $solicitud->nivel_declarado
                ?: 'No precisado',
        ],

        [
            'Nivel identificado',
            $solicitud->nivel?->nombre
                ?? 'Pendiente de identificación',
        ],

        [
            'Periodo académico declarado',
            $periodoDeclarado,
        ],

        [
            'Declara cursos desaprobados',
            $declaraDesaprobado,
        ],

        [
            'Fecha de ingreso',
            $solicitud->fecha_ingreso?->format('d/m/Y H:i')
                ?? 'No registrada',
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | Catálogos de búsqueda
    |--------------------------------------------------------------------------
    */

    $catalogosFiltros = [

        [
            'institucion_educativa_id',
            'Institución educativa',
            'Todas las instituciones',
            $instituciones,
        ],

        [
            'nivel_id',
            'Nivel educativo',
            'Todos los niveles',
            $niveles,
        ],

        [
            'grado_id',
            'Grado académico',
            'Todos los grados',
            $grados,
        ],

        [
            'asignatura_id',
            'Asignatura desaprobada',
            'Todas las asignaturas',
            $asignaturas,
        ],

    ];

    $hayFiltros = collect($filtros)
        ->contains(
            fn ($valor) =>
                $valor !== null && $valor !== ''
        );

    $puedeVincular = auth()->user()?->hasPermission(
        'solicitudes.vincular_documentos'
    ) && $solicitud->estaAbierta();

@endphp

<div class="subsanaciones-page">

    {{-- ENCABEZADO PRINCIPAL --}}

    <div class="sub-header">

        <div>

            <h1>Vincular subsanaciones</h1>

            <p>
                Localice y seleccione las subsanaciones académicas
                relacionadas con la solicitud de atención.
            </p>

        </div>

        <a
            href="{{ route('solicitudes.show', $solicitud) }}"
            class="sub-button sub-button-secondary"
        >
            Volver a la solicitud
        </a>

    </div>

    {{-- MENSAJES DEL SISTEMA --}}

    @if (session('success'))

        <div
            class="sub-alert sub-alert-success"
            role="status"
        >
            {{ session('success') }}
        </div>

    @endif

    @if (session('error'))

        <div
            class="sub-alert sub-alert-error"
            role="alert"
        >
            {{ session('error') }}
        </div>

    @endif

    @if ($errors->any())

        <div
            class="sub-alert sub-alert-error"
            role="alert"
        >

            <strong>
                Revise la información ingresada:
            </strong>

            <ul>

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    {{-- INFORMACIÓN DE REFERENCIA --}}

    <section class="sub-card">

        <div class="sub-card-header">

            <div class="sub-reference-title">

                <div>

                    <h2>Solicitud de referencia</h2>

                    <p>
                        Utilice los datos declarados e identificados
                        para orientar la búsqueda.
                    </p>

                </div>

                <div class="sub-code">

                    {{ $solicitud->codigo }}

                    <span class="sub-badge {{ $claseEstado }}">

                        {{ $estadoSolicitud }}

                    </span>

                </div>

            </div>

        </div>

        <div class="sub-card-body">

            <div class="sub-reference-grid">

                @foreach ($datosReferencia as [$etiqueta, $valor])

                    <div class="sub-reference-item">

                        <label>{{ $etiqueta }}</label>

                        <span>{{ $valor }}</span>

                    </div>

                @endforeach

            </div>

        </div>

    </section>

    @if (!$puedeVincular)

        <div class="sub-alert sub-alert-warning">

            No se encuentra habilitada la vinculación
            de documentos para esta solicitud.

            Verifique su estado y los permisos asignados
            al usuario.

        </div>

    @endif

    {{-- FILTROS DE BÚSQUEDA --}}

    <section class="sub-card">

        <div class="sub-card-header">

            <h2>Filtros de búsqueda</h2>

            <p>
                Puede utilizar uno o varios filtros para
                localizar la subsanación correspondiente.
            </p>

        </div>

        <div class="sub-card-body">

            <form
                method="GET"
                action="{{ route(
                    'solicitudes.subsanaciones.buscar',
                    $solicitud
                ) }}"
            >

                <div class="sub-filters-grid">

                    {{-- BÚSQUEDA GENERAL --}}

                    <div class="sub-field">

                        <label for="buscar">
                            Búsqueda general
                        </label>

                        <input
                            type="text"
                            id="buscar"
                            name="buscar"
                            maxlength="250"
                            value="{{ $filtros['buscar'] }}"
                            placeholder="Acta, institución o asignatura"
                        >

                        <small>
                            También puede buscar por ID de subsanación
                            o resultado académico.
                        </small>

                    </div>

                    {{-- BÚSQUEDA POR ESTUDIANTE --}}

                    <div class="sub-field">

                        <label for="estudiante">
                            Nombres y apellidos del estudiante
                        </label>

                        <input
                            type="text"
                            id="estudiante"
                            name="estudiante"
                            maxlength="250"
                            value="{{ $filtros['estudiante'] }}"
                            placeholder="Nombres o apellidos"
                        >

                        <small>
                            Puede ingresar nombres completos
                            o términos parciales.
                        </small>

                    </div>

                    {{-- CATÁLOGOS --}}

                    @foreach (
                        $catalogosFiltros
                        as [$campo, $etiqueta, $placeholder, $opciones]
                    )

                        <div class="sub-field">

                            <label for="{{ $campo }}">
                                {{ $etiqueta }}
                            </label>

                            <select
                                name="{{ $campo }}"
                                id="{{ $campo }}"
                            >

                                <option value="">
                                    {{ $placeholder }}
                                </option>

                                @foreach ($opciones as $opcion)

                                    <option
                                        value="{{ $opcion->id }}"
                                        @selected(
                                            (string) ($filtros[$campo] ?? '')
                                            === (string) $opcion->id
                                        )
                                    >

                                        {{ $opcion->nombre }}

                                        @if (!$opcion->activo)
                                            (Inactivo)
                                        @endif

                                    </option>

                                @endforeach

                            </select>

                            @if ($campo === 'grado_id')

                                <small>
                                    Corresponde al grado del
                                    acta académica original.
                                </small>

                            @endif

                        </div>

                    @endforeach

                    {{-- AÑO ACADÉMICO ORIGINAL --}}

                    <div class="sub-field">

                        <label for="anio">
                            Año académico original
                        </label>

                        <input
                            type="number"
                            id="anio"
                            name="anio"
                            min="1"
                            max="9999"
                            step="1"
                            value="{{ $filtros['anio'] }}"
                            placeholder="Año del curso desaprobado"
                        >

                        <small>
                            Año correspondiente al acta original.
                        </small>

                    </div>

                    {{-- AÑO DE SUBSANACIÓN --}}

                    <div class="sub-field">

                        <label for="anio_subsanacion">
                            Año de subsanación
                        </label>

                        <input
                            type="number"
                            id="anio_subsanacion"
                            name="anio_subsanacion"
                            min="1"
                            max="9999"
                            step="1"
                            value="{{ $filtros['anio_subsanacion'] }}"
                            placeholder="Año de la subsanación"
                        >

                        <small>
                            Año de la fecha registrada
                            de subsanación.
                        </small>

                    </div>

                    {{-- RESULTADO ACADÉMICO --}}

                    <div class="sub-field">

                        <label for="resultado">
                            Resultado académico
                        </label>

                        <select
                            name="resultado"
                            id="resultado"
                        >

                            <option value="">
                                Todos los resultados
                            </option>

                            @foreach ($resultados as $resultado)

                                <option
                                    value="{{ $resultado }}"
                                    @selected(
                                        (string) $filtros['resultado']
                                        === (string) $resultado
                                    )
                                >

                                    {{ ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $resultado
                                        )
                                    ) }}

                                </option>

                            @endforeach

                        </select>

                        <small>
                            Resultados existentes
                            en el registro documental.
                        </small>

                    </div>

                </div>

                <div class="sub-filter-actions">

                    <a
                        href="{{ route(
                            'solicitudes.subsanaciones.buscar',
                            $solicitud
                        ) }}"
                        class="sub-button sub-button-secondary"
                    >
                        Limpiar filtros
                    </a>

                    <button
                        type="submit"
                        class="sub-button sub-button-primary"
                    >
                        Buscar subsanaciones
                    </button>

                </div>

            </form>

        </div>

    </section>

    {{-- INFORMACIÓN SOBRE LA BÚSQUEDA --}}

    <div class="sub-alert sub-alert-info">

        <strong>Información:</strong>

        Los datos de institución, nivel, grado y año académico
        corresponden al acta original del estudiante.

        El año de subsanación corresponde a la fecha
        registrada de la subsanación.

        Verifique la identidad del estudiante y los datos
        académicos antes de vincular un resultado.

    </div>

    {{-- ENCABEZADO DE RESULTADOS --}}

    <div class="sub-results-header">

        <div>

            <h2>Resultados de búsqueda</h2>

            @if ($hayFiltros)

                <span>
                    Resultados según los filtros aplicados.
                </span>

            @else

                <span>
                    Mostrando subsanaciones activas registradas.
                </span>

            @endif

        </div>

        <span class="sub-badge sub-badge-blue">

            {{ $subsanaciones->total() }}

            {{ $subsanaciones->total() === 1
                ? 'resultado'
                : 'resultados' }}

        </span>

    </div>

    {{-- RESULTADOS --}}

    @forelse ($subsanaciones as $subsanacion)

        @php

            /*
            |--------------------------------------------------------------------------
            | Recuperar relaciones académicas
            |--------------------------------------------------------------------------
            */

            $curso = $subsanacion->cursoDesaprobado;

            $actaEstudiante = $curso?->actaEstudiante;

            $estudiante = $actaEstudiante?->estudiante;

            $asignatura = $curso?->asignatura;

            $actaOriginal = $actaEstudiante?->acta;

            $actaSubsanacion = $subsanacion->actaSubsanacion;

            $ubicacionSubsanacion = $actaSubsanacion?->ubicacion;

            /*
            |--------------------------------------------------------------------------
            | Identificar estado de vinculación
            |--------------------------------------------------------------------------
            */

            $vinculo = $vinculos->get($subsanacion->id);

            $vinculoActivo = $vinculo !== null
                && $vinculo->activo;

            $vinculoInactivo = $vinculo !== null
                && !$vinculo->activo;

            $claseResultado = $vinculoActivo
                ? 'sub-result-linked'
                : (
                    $vinculoInactivo
                        ? 'sub-result-inactive'
                        : 'sub-result-available'
                );

            /*
            |--------------------------------------------------------------------------
            | Nombre completo del estudiante
            |--------------------------------------------------------------------------
            */

            $nombreEstudiante = $estudiante
                ? trim(implode(' ', array_filter([
                    $estudiante->apellido_paterno,
                    $estudiante->apellido_materno,
                    $estudiante->nombres,
                ])))
                : null;

            /*
            |--------------------------------------------------------------------------
            | Resultado académico
            |--------------------------------------------------------------------------
            */

            $resultadoOriginal = trim(
                (string) $subsanacion->resultado
            );

            $resultadoTexto = $resultadoOriginal !== ''
                ? ucfirst(str_replace('_', ' ', $resultadoOriginal))
                : 'No precisado';

            $resultadoNormalizado = mb_strtolower(
                $resultadoOriginal
            );

            $claseResultadoAcademico = match (
                $resultadoNormalizado
            ) {

                'aprobado', 'aprobada' =>
                    'sub-badge-green',

                'desaprobado', 'desaprobada' =>
                    'sub-badge-red',

                'pendiente' =>
                    'sub-badge-amber',

                default =>
                    'sub-badge-gray',

            };

            /*
            |--------------------------------------------------------------------------
            | Comparación con estudiante identificado
            |--------------------------------------------------------------------------
            */

            $estudianteDiferente =
                $solicitud->estudiante_id !== null
                && $estudiante !== null
                && (string) $solicitud->estudiante_id
                    !== (string) $estudiante->id;

            /*
            |--------------------------------------------------------------------------
            | Advertencias sobre relaciones históricas
            |--------------------------------------------------------------------------
            */

            $advertencias = [];

            if (!$estudiante) {
                $advertencias[] =
                    'No se encontró el estudiante asociado.';
            } elseif (!$estudiante->activo) {
                $advertencias[] =
                    'El estudiante asociado se encuentra inactivo.';
            }

            if (!$curso) {
                $advertencias[] =
                    'No se encontró el curso desaprobado asociado.';
            } elseif (!$curso->activo) {
                $advertencias[] =
                    'El curso desaprobado asociado está inactivo.';
            }

            if (!$actaEstudiante) {
                $advertencias[] =
                    'No se encontró la asociación entre estudiante y acta.';
            } elseif (!$actaEstudiante->activo) {
                $advertencias[] =
                    'La asociación entre estudiante y acta está inactiva.';
            }

            if (!$asignatura) {
                $advertencias[] =
                    'No se encontró la asignatura asociada.';
            } elseif (!$asignatura->activo) {
                $advertencias[] =
                    'La asignatura asociada se encuentra inactiva.';
            }

            if (!$actaOriginal) {
                $advertencias[] =
                    'No se encontró el acta académica original.';
            } elseif (!$actaOriginal->activo) {
                $advertencias[] =
                    'El acta académica original está inactiva.';
            }

            if (!$actaSubsanacion) {
                $advertencias[] =
                    'No se encontró un acta de subsanación asociada.';
            } elseif (!$actaSubsanacion->activo) {
                $advertencias[] =
                    'El acta de subsanación asociada está inactiva.';
            }

            if (
                $ubicacionSubsanacion
                && !$ubicacionSubsanacion->activo
            ) {
                $advertencias[] =
                    'La ubicación física registrada se encuentra inactiva.';
            }

            /*
            |--------------------------------------------------------------------------
            | Información académica
            |--------------------------------------------------------------------------
            */

            $datosAcademicos = [

                [
                    'Estudiante',
                    $nombreEstudiante
                        ?: 'No identificado',
                ],

                [
                    'Número de documento',
                    $estudiante?->numero_documento
                        ?: 'No registrado',
                ],

                [
                    'Asignatura desaprobada',
                    $asignatura?->nombre
                        ?? 'No precisada',
                ],

                [
                    'Fecha de subsanación',
                    $subsanacion->fecha_subsanacion?->format('d/m/Y')
                        ?? 'No precisada',
                ],

                [
                    'Calificación',
                    $subsanacion->calificacion !== null
                        ? $subsanacion->calificacion
                        : 'No registrada',
                ],

                [
                    'Resultado académico',
                    $resultadoTexto,
                ],

            ];

            /*
            |--------------------------------------------------------------------------
            | Documentos relacionados
            |--------------------------------------------------------------------------
            */

            $documentos = [

                [
                    'Acta académica original',
                    $actaOriginal,
                ],

                [
                    'Acta de subsanación',
                    $actaSubsanacion,
                ],

            ];

            /*
            |--------------------------------------------------------------------------
            | Recuperar observación tras error de validación
            |--------------------------------------------------------------------------
            */

            $subsanacionAnterior = old('subsanacion_id');

            $observacionAnterior = old('observaciones_vinculo');

            $recuperarObservacion =
                is_scalar($subsanacionAnterior)
                && (string) $subsanacionAnterior
                    === (string) $subsanacion->id;

            $textoObservacion =
                $recuperarObservacion
                && is_string($observacionAnterior)
                    ? $observacionAnterior
                    : '';

        @endphp

        <article
            class="sub-result-card {{ $claseResultado }}"
        >

            {{-- IDENTIFICACIÓN DEL RESULTADO --}}

            <div class="sub-result-top">

                <div>

                    <h3>

                        {{ $asignatura?->nombre
                            ?? 'Subsanación académica' }}

                    </h3>

                    <p>

                        Subsanación ID: {{ $subsanacion->id }}

                        &nbsp;|&nbsp;

                        {{ $nombreEstudiante
                            ?: 'Estudiante no identificado' }}

                    </p>

                </div>

                <div class="sub-result-badges">

                    <span
                        class="sub-badge {{ $claseResultadoAcademico }}"
                    >

                        {{ $resultadoTexto }}

                    </span>

                    @if ($vinculoActivo)

                        <span class="sub-badge sub-badge-green">
                            Ya vinculada
                        </span>

                    @elseif ($vinculoInactivo)

                        <span class="sub-badge sub-badge-amber">
                            Vínculo inactivo
                        </span>

                    @else

                        <span class="sub-badge sub-badge-gray">
                            Disponible
                        </span>

                    @endif

                </div>

            </div>

            <div class="sub-result-body">

                {{-- INFORMACIÓN ACADÉMICA --}}

                <h4 class="sub-section-title">

                    Información académica

                </h4>

                <div class="sub-info-grid">

                    @foreach (
                        $datosAcademicos
                        as [$etiqueta, $valor]
                    )

                        <div class="sub-info-item">

                            <label>
                                {{ $etiqueta }}
                            </label>

                            <span>
                                {{ $valor }}
                            </span>

                        </div>

                    @endforeach

                </div>

                <hr class="sub-section-divider">

                {{-- INFORMACIÓN DOCUMENTAL --}}

                <h4 class="sub-section-title">

                    Documentos relacionados

                </h4>

                <div class="sub-document-grid">

                    @foreach (
                        $documentos
                        as [$tituloDocumento, $documento]
                    )

                        <div class="sub-document-panel">

                            <div class="sub-document-header">

                                {{ $tituloDocumento }}

                            </div>

                            <div class="sub-document-content">

                                @if ($documento)

                                    @php

                                        $datosDocumento = [

                                            [
                                                'ID de acta',
                                                $documento->id,
                                            ],

                                            [
                                                'Número de acta',
                                                $documento->numero_acta
                                                    ?: 'Sin número',
                                            ],

                                            [
                                                'Tipo de acta',
                                                $documento->tipoActa?->nombre
                                                    ?? 'No precisado',
                                            ],

                                            [
                                                'Institución',
                                                $documento->institucionEducativa?->nombre
                                                    ?? 'No precisada',
                                            ],

                                            [
                                                'Nivel',
                                                $documento->nivel?->nombre
                                                    ?? 'No precisado',
                                            ],

                                            [
                                                'Grado',
                                                $documento->grado?->nombre
                                                    ?? 'No precisado',
                                            ],

                                            [
                                                'Año',
                                                $documento->anio
                                                    ?? 'No precisado',
                                            ],

                                            [
                                                'Sección',
                                                $documento->seccion
                                                    ?: 'No precisada',
                                            ],

                                            [
                                                'Fecha de acta',
                                                $documento->fecha_acta?->format('d/m/Y')
                                                    ?? 'No registrada',
                                            ],

                                            [
                                                'Ubicación',
                                                $documento->ubicacion?->codigo_ubicacion
                                                    ?? 'Sin ubicación registrada',
                                            ],

                                        ];

                                    @endphp

                                    @foreach (
                                        $datosDocumento
                                        as [$etiqueta, $valor]
                                    )

                                        <div class="sub-document-row">

                                            <span class="sub-document-label">

                                                {{ $etiqueta }}

                                            </span>

                                            <span class="sub-document-value">

                                                {{ $valor }}

                                            </span>

                                        </div>

                                    @endforeach

                                    <div class="sub-document-row">

                                        <span class="sub-document-label">

                                            Estado

                                        </span>

                                        <span>

                                            @if ($documento->activo)

                                                <span class="sub-badge sub-badge-green">
                                                    Activo
                                                </span>

                                            @else

                                                <span class="sub-badge sub-badge-gray">
                                                    Inactivo
                                                </span>

                                            @endif

                                        </span>

                                    </div>

                                @else

                                    <div class="sub-alert sub-alert-warning">

                                        No se dispone de un acta
                                        asociada a este registro.

                                    </div>

                                @endif

                            </div>

                        </div>

                    @endforeach

                </div>

                {{-- UBICACIÓN FÍSICA DE LA SUBSANACIÓN --}}

                <div class="sub-location">

                    <h4>

                        Ubicación física del acta de subsanación

                    </h4>

                    @if ($ubicacionSubsanacion)

                        <p>

                            {{ $ubicacionSubsanacion->codigo_ubicacion }}

                        </p>

                        @if ($ubicacionSubsanacion->descripcion)

                            <small>

                                {{ $ubicacionSubsanacion->descripcion }}

                            </small>

                        @endif

                        @if (!$ubicacionSubsanacion->activo)

                            <small>

                                Advertencia: ubicación inactiva.

                            </small>

                        @endif

                    @else

                        <p>

                            No se dispone de una ubicación
                            física registrada para este documento.

                        </p>

                    @endif

                </div>

                {{-- OBSERVACIÓN ACADÉMICA --}}

                @if ($subsanacion->observacion)

                    <div class="sub-observation">

                        <strong>

                            Observación de la subsanación

                        </strong>

                        <p>{{ $subsanacion->observacion }}</p>

                    </div>

                @endif

                {{-- OBSERVACIÓN DEL CURSO DESAPROBADO --}}

                @if ($curso?->observacion)

                    <div class="sub-observation">

                        <strong>

                            Observación del curso desaprobado

                        </strong>

                        <p>{{ $curso->observacion }}</p>

                    </div>

                @endif

                {{-- ADVERTENCIA DE ESTUDIANTE DIFERENTE --}}

                @if ($estudianteDiferente)

                    <div
                        class="sub-alert sub-alert-warning"
                        style="margin-top: 17px; margin-bottom: 0;"
                    >

                        <strong>

                            Verifique la identidad del estudiante.

                        </strong>

                        El estudiante asociado a esta subsanación
                        no coincide con el estudiante identificado
                        en la solicitud.

                        Revise la información antes de establecer
                        la vinculación.

                    </div>

                @endif

                {{-- ADVERTENCIAS DOCUMENTALES --}}

                @if (!empty($advertencias))

                    <div
                        class="sub-alert sub-alert-warning"
                        style="margin-top: 17px; margin-bottom: 0;"
                    >

                        <strong>

                            Advertencias sobre los registros relacionados:

                        </strong>

                        <ul>

                            @foreach (
                                $advertencias
                                as $advertencia
                            )

                                <li>

                                    {{ $advertencia }}

                                </li>

                            @endforeach

                        </ul>

                        <p style="margin-bottom: 0;">

                            Revise la información documental
                            antes de continuar.

                        </p>

                    </div>

                @endif

            </div>

            {{-- VINCULACIÓN DE LA SUBSANACIÓN --}}

            <div class="sub-link-panel">

                @if ($vinculoActivo)

                    <div class="sub-linked-notice">

                        <strong>

                            Esta subsanación ya se encuentra
                            vinculada a la solicitud.

                        </strong>

                        <div style="margin-top: 5px;">

                            Puede consultar la asociación
                            desde la ficha de atención.

                        </div>

                    </div>

                    @if ($vinculo->observaciones)

                        <div class="sub-observation">

                            <strong>

                                Observaciones del vínculo

                            </strong>

                            <p>{{ $vinculo->observaciones }}</p>

                        </div>

                    @endif

                    <div class="sub-link-actions">

                        <a
                            href="{{ route(
                                'solicitudes.show',
                                $solicitud
                            ) }}#subsanaciones-vinculadas"
                            class="sub-button sub-button-secondary"
                        >

                            Ver subsanaciones vinculadas

                        </a>

                    </div>

                @elseif ($puedeVincular)

                    @if ($vinculoInactivo)

                        <h4>

                            Reactivar vinculación anterior

                        </h4>

                        <p>

                            Esta subsanación estuvo vinculada
                            anteriormente a la solicitud.

                            Puede reactivar la asociación sin
                            crear un registro duplicado.

                        </p>

                        @if ($vinculo->observaciones)

                            <div class="sub-observation">

                                <strong>

                                    Observaciones anteriores

                                </strong>

                                <p>{{ $vinculo->observaciones }}</p>

                            </div>

                            <p style="margin-top: 10px;">

                                Si deja las nuevas observaciones
                                en blanco, se conservarán
                                las anteriores.

                            </p>

                        @endif

                    @else

                        <h4>

                            Vincular subsanación a la solicitud

                        </h4>

                        <p>

                            Confirme que la subsanación localizada
                            corresponde a la atención solicitada.

                        </p>

                    @endif

                    <form
                        method="POST"
                        action="{{ route(
                            'solicitudes.subsanaciones.vincular',
                            $solicitud
                        ) }}"
                        class="sub-link-form"
                        data-reactivar="{{ $vinculoInactivo ? '1' : '0' }}"
                        data-estudiante-diferente="{{ $estudianteDiferente ? '1' : '0' }}"
                        data-advertencias="{{ !empty($advertencias) ? '1' : '0' }}"
                    >

                        @csrf

                        <input
                            type="hidden"
                            name="subsanacion_id"
                            value="{{ $subsanacion->id }}"
                        >

                        <div class="sub-field">

                            <label
                                for="observaciones_{{ $subsanacion->id }}"
                            >

                                Observaciones de vinculación
                                (opcional)

                            </label>

                            <textarea
                                id="observaciones_{{ $subsanacion->id }}"
                                name="observaciones_vinculo"
                                maxlength="2000"
                                rows="3"
                                class="sub-observaciones-input"
                                placeholder="Ingrese información complementaria sobre la asociación documental."
                            >{{ $textoObservacion }}</textarea>

                            <span
                                class="sub-counter"
                                data-counter
                            >

                                0 / 2000 caracteres

                            </span>

                        </div>

                        <div class="sub-link-actions">

                            @if ($vinculoInactivo)

                                <button
                                    type="submit"
                                    class="sub-button sub-button-warning"
                                >

                                    Reactivar vinculación

                                </button>

                            @else

                                <button
                                    type="submit"
                                    class="sub-button sub-button-success"
                                >

                                    Vincular subsanación

                                </button>

                            @endif

                        </div>

                    </form>

                @else

                    <div class="sub-alert sub-alert-warning">

                        La vinculación de esta subsanación
                        no se encuentra habilitada.

                    </div>

                @endif

            </div>

        </article>

    @empty

        {{-- SIN RESULTADOS --}}

        <div class="sub-empty">

            <h3>

                No se encontraron subsanaciones

            </h3>

            @if ($hayFiltros)

                <p>

                    No existen subsanaciones activas
                    que coincidan con los criterios ingresados.

                    Intente modificar los filtros o utilizar
                    información parcial del estudiante.

                </p>

                <a
                    href="{{ route(
                        'solicitudes.subsanaciones.buscar',
                        $solicitud
                    ) }}"
                    class="sub-button sub-button-secondary"
                >

                    Limpiar filtros

                </a>

            @else

                <p>

                    Actualmente no hay subsanaciones activas
                    disponibles para vincular a esta solicitud.

                    Puede regresar a la ficha de atención
                    y continuar con la búsqueda documental.

                </p>

                <a
                    href="{{ route(
                        'solicitudes.show',
                        $solicitud
                    ) }}"
                    class="sub-button sub-button-secondary"
                >

                    Volver a la solicitud

                </a>

            @endif

        </div>

    @endforelse

    {{-- PAGINACIÓN --}}

    @if ($subsanaciones->total() > 0)

        <div class="sub-pagination">

            <div class="sub-pagination-info">

                Mostrando

                {{ $subsanaciones->firstItem() ?? 0 }}

                -

                {{ $subsanaciones->lastItem() ?? 0 }}

                de

                {{ $subsanaciones->total() }}

                resultados.

            </div>

            <div class="sub-pagination-actions">

                @if ($subsanaciones->onFirstPage())

                    <span
                        class="sub-button sub-pagination-disabled"
                        aria-disabled="true"
                    >

                        Anterior

                    </span>

                @else

                    <a
                        href="{{ $subsanaciones->previousPageUrl() }}"
                        class="sub-button sub-button-secondary"
                        rel="prev"
                    >

                        Anterior

                    </a>

                @endif

                <span class="sub-page-number">

                    Página {{ $subsanaciones->currentPage() }}

                    de {{ $subsanaciones->lastPage() }}

                </span>

                @if ($subsanaciones->hasMorePages())

                    <a
                        href="{{ $subsanaciones->nextPageUrl() }}"
                        class="sub-button sub-button-secondary"
                        rel="next"
                    >

                        Siguiente

                    </a>

                @else

                    <span
                        class="sub-button sub-pagination-disabled"
                        aria-disabled="true"
                    >

                        Siguiente

                    </span>

                @endif

            </div>

        </div>

    @endif

    {{-- NAVEGACIÓN INFERIOR --}}

    <div class="sub-bottom-actions">

        <a
            href="{{ route('solicitudes.show', $solicitud) }}"
            class="sub-button sub-button-secondary"
        >

            Volver a la ficha de solicitud

        </a>

    </div>

</div>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        /*
        |--------------------------------------------------------------------------
        | Contadores y confirmación de vinculación
        |--------------------------------------------------------------------------
        */

        const formularios = document.querySelectorAll(
            '.sub-link-form'
        );

        formularios.forEach(function (formulario) {

            const textarea = formulario.querySelector(
                '.sub-observaciones-input'
            );

            const contador = formulario.querySelector(
                '[data-counter]'
            );

            const limite = 2000;

            function actualizarContador() {

                if (!textarea || !contador) {
                    return;
                }

                const cantidad = textarea.value.length;

                contador.textContent =
                    cantidad +
                    ' / ' +
                    limite +
                    ' caracteres';

                contador.classList.toggle(
                    'sub-counter-limit',
                    cantidad >= limite
                );

            }

            if (textarea) {

                textarea.addEventListener(
                    'input',
                    actualizarContador
                );

                actualizarContador();

            }

            formulario.addEventListener(
                'submit',
                function (evento) {

                    if (
                        textarea
                        && textarea.value.length > limite
                    ) {

                        evento.preventDefault();

                        alert(
                            'Las observaciones no pueden superar los 2000 caracteres.'
                        );

                        textarea.focus();

                        return;

                    }

                    const reactivar =
                        formulario.dataset.reactivar === '1';

                    const estudianteDiferente =
                        formulario.dataset.estudianteDiferente === '1';

                    const tieneAdvertencias =
                        formulario.dataset.advertencias === '1';

                    let mensaje = reactivar

                        ? '¿Está seguro de reactivar la vinculación de esta subsanación?'

                        : '¿Está seguro de vincular esta subsanación a la solicitud?';

                    if (estudianteDiferente) {

                        mensaje +=
                            '\n\nAdvertencia: el estudiante no coincide con el estudiante identificado en la solicitud.';

                    }

                    if (tieneAdvertencias) {

                        mensaje +=
                            '\n\nExisten advertencias sobre los registros relacionados. Verifique que la asociación sea correcta.';

                    }

                    if (!window.confirm(mensaje)) {

                        evento.preventDefault();

                    }

                }
            );

        });

    });

</script>

@endsection