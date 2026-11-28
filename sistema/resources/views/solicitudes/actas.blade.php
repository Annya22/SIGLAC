@extends('layouts.app')

@section('title', 'Vincular actas históricas | SIGLAC')

@section('content')

<style>
    .link-wrapper {
        max-width: 1250px;
    }

    .header-actions,
    .filter-actions,
    .link-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .section-card {
        margin-bottom: 22px;
    }

    .section-title {
        margin: 0 0 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #eaecf0;
        color: #17365d;
        font-size: 17px;
    }

    .section-description {
        margin: 0 0 18px;
        color: #667085;
        font-size: 13px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | Información de la solicitud
    |--------------------------------------------------------------------------
    */

    .request-summary {
        border-left: 4px solid #17365d;
    }

    .request-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .request-code {
        margin: 0;
        color: #17365d;
        font-size: 22px;
        font-weight: 700;
    }

    .request-date {
        margin-top: 6px;
        color: #667085;
        font-size: 13px;
    }

    .summary-grid,
    .filters-grid,
    .acta-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .summary-item,
    .filter-field {
        min-width: 0;
    }

    .summary-label,
    .acta-label {
        display: block;
        margin-bottom: 6px;
        color: #667085;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .summary-value,
    .acta-value {
        color: #101828;
        font-size: 14px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .status-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-search,
    .status-linked {
        background: #eff8ff;
        color: #175cd3;
    }

    .status-observed,
    .status-inactive {
        background: #fffaeb;
        color: #b54708;
    }

    .status-available {
        background: #ecfdf3;
        color: #027a48;
    }

    .status-neutral {
        background: #f2f4f7;
        color: #475467;
    }

    /*
    |--------------------------------------------------------------------------
    | Filtros de búsqueda
    |--------------------------------------------------------------------------
    */

    .filter-wide {
        grid-column: 1 / -1;
    }

    .filter-label {
        display: block;
        margin-bottom: 7px;
        color: #344054;
        font-size: 13px;
        font-weight: 600;
    }

    .filter-input,
    .filter-select,
    .link-textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 8px;
        background: #ffffff;
        color: #101828;
        font-family: inherit;
        font-size: 14px;
        box-sizing: border-box;
        outline: none;
    }

    .filter-input,
    .filter-select {
        min-height: 42px;
    }

    .filter-input:focus,
    .filter-select:focus,
    .link-textarea:focus {
        border-color: #17365d;
        box-shadow: 0 0 0 3px rgba(23, 54, 93, 0.08);
    }

    .filter-input.is-invalid,
    .filter-select.is-invalid,
    .link-textarea.is-invalid {
        border-color: #d92d20;
    }

    .filter-help,
    .textarea-help {
        margin-top: 6px;
        color: #667085;
        font-size: 12px;
        line-height: 1.5;
    }

    .filter-actions {
        margin-top: 22px;
    }

    .field-error {
        margin-top: 7px;
        color: #b42318;
        font-size: 12px;
    }

    .info-notice,
    .warning-notice,
    .linked-notice {
        padding: 14px 16px;
        border-radius: 8px;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .info-notice {
        margin-top: 18px;
        border: 1px solid #b2ddff;
        background: #eff8ff;
        color: #175cd3;
    }

    .warning-notice {
        margin-top: 14px;
        border: 1px solid #fedf89;
        background: #fffaeb;
        color: #93370d;
    }

    .linked-notice {
        border: 1px solid #abefc6;
        background: #ecfdf3;
        color: #027a48;
    }

    /*
    |--------------------------------------------------------------------------
    | Resultados de búsqueda
    |--------------------------------------------------------------------------
    */

    .results-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .results-title {
        margin: 0;
        color: #17365d;
        font-size: 17px;
        font-weight: 700;
    }

    .results-count {
        color: #667085;
        font-size: 13px;
    }

    .results-list {
        display: grid;
        gap: 16px;
    }

    .acta-card {
        padding: 20px;
        border: 1px solid #eaecf0;
        border-radius: 10px;
        background: #ffffff;
    }

    .acta-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .acta-title {
        margin: 0 0 6px;
        color: #17365d;
        font-size: 16px;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .acta-identifier {
        color: #667085;
        font-size: 12px;
    }

    .acta-grid {
        margin-bottom: 18px;
    }

    /*
    |--------------------------------------------------------------------------
    | Ubicación física
    |--------------------------------------------------------------------------
    */

    .location-box {
        padding: 14px 16px;
        margin-bottom: 18px;
        border: 1px solid #d1e9ff;
        border-radius: 8px;
        background: #f5faff;
    }

    .location-title {
        margin-bottom: 6px;
        color: #17365d;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .location-value {
        color: #1849a9;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .location-missing {
        color: #b54708;
    }

    /*
    |--------------------------------------------------------------------------
    | Formularios de vinculación
    |--------------------------------------------------------------------------
    */

    .link-form {
        padding-top: 18px;
        margin-top: 18px;
        border-top: 1px solid #eaecf0;
    }

    .link-textarea {
        min-height: 90px;
        line-height: 1.6;
        resize: vertical;
    }

    .textarea-help {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .character-counter {
        font-weight: 600;
    }

    .character-counter.limit-reached {
        color: #b42318;
    }

    .link-actions {
        margin-top: 16px;
    }

    .previous-observations {
        padding: 12px 14px;
        margin-top: 12px;
        border: 1px solid #eaecf0;
        border-radius: 8px;
        background: #f9fafb;
        color: #475467;
        font-size: 13px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    /*
    |--------------------------------------------------------------------------
    | Resultados vacíos y paginación
    |--------------------------------------------------------------------------
    */

    .empty-results {
        padding: 35px 20px;
        border: 1px dashed #d0d5dd;
        border-radius: 10px;
        background: #f9fafb;
        text-align: center;
    }

    .empty-title {
        margin-bottom: 8px;
        color: #344054;
        font-size: 16px;
        font-weight: 700;
    }

    .empty-description {
        margin: 0;
        color: #667085;
        font-size: 13px;
        line-height: 1.6;
    }

    .pagination-wrapper {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
        padding-top: 20px;
        margin-top: 22px;
        border-top: 1px solid #eaecf0;
    }

    .pagination-description {
        color: #667085;
        font-size: 13px;
    }

    .pagination-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .pagination-disabled {
        display: inline-block;
        padding: 9px 14px;
        border: 1px solid #eaecf0;
        border-radius: 6px;
        background: #f9fafb;
        color: #98a2b3;
        font-size: 13px;
        cursor: not-allowed;
    }

    .pagination-current {
        padding: 8px 12px;
        color: #17365d;
        font-size: 13px;
        font-weight: 600;
    }

    @media (max-width: 1000px) {
        .summary-grid,
        .filters-grid,
        .acta-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {
        .summary-grid,
        .filters-grid,
        .acta-grid {
            grid-template-columns: 1fr;
        }

        .acta-card {
            padding: 15px;
        }

        .pagination-wrapper {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>

@php
    $estadoTexto = match ($solicitud->estado) {
        'en_busqueda' => 'En búsqueda',
        'observada' => 'Observada',
        'atendida' => 'Atendida',
        'no_localizada' => 'No localizada',
        default => ucfirst($solicitud->estado),
    };

    $estadoClase = match ($solicitud->estado) {
        'en_busqueda' => 'status-search',
        'observada' => 'status-observed',
        default => 'status-neutral',
    };

    $anioInicio = $solicitud->anio_inicio_declarado;
    $anioFin = $solicitud->anio_fin_declarado;

    if ($anioInicio && $anioFin) {
        $periodoDeclarado = $anioInicio === $anioFin
            ? (string) $anioInicio
            : "{$anioInicio} - {$anioFin}";
    } elseif ($anioInicio) {
        $periodoDeclarado = "Desde {$anioInicio}";
    } elseif ($anioFin) {
        $periodoDeclarado = "Hasta {$anioFin}";
    } else {
        $periodoDeclarado = 'No precisado';
    }

    $nombreEstudianteIdentificado = null;

    if ($solicitud->estudiante) {
        $nombreEstudianteIdentificado = trim(
            implode(' ', array_filter([
                $solicitud->estudiante->apellido_paterno,
                $solicitud->estudiante->apellido_materno,
                $solicitud->estudiante->nombres,
            ]))
        );
    }

    $puedeVincular = auth()->user()->hasPermission(
        'solicitudes.vincular_documentos'
    ) && $solicitud->estaAbierta();

    $hayFiltros = collect($filtros)->contains(
        fn ($valor) => $valor !== null && $valor !== ''
    );

    $desaprobadoTexto = match ($solicitud->declara_desaprobado) {
        'si' => 'Sí',
        'no' => 'No',
        default => 'No precisa',
    };

    $datosReferencia = [
        'Estudiante declarado' =>
            $solicitud->nombres_estudiante_declarados ?: 'No precisado',

        'Institución declarada' =>
            $solicitud->institucion_declarada ?: 'No precisada',

        'Nivel declarado' =>
            $solicitud->nivel_declarado ?: 'No precisado',

        'Estudiante identificado' =>
            $nombreEstudianteIdentificado ?: 'Todavía no identificado',

        'Institución identificada' =>
            $solicitud->institucionEducativa?->nombre
                ?? 'Todavía no identificada',

        'Nivel identificado' =>
            $solicitud->nivel?->nombre
                ?? 'Todavía no identificado',

        'Periodo declarado' =>
            $periodoDeclarado,

        'Cursos desaprobados declarados' =>
            $desaprobadoTexto,
    ];

    $catalogosFiltros = [
        [
            'campo' => 'institucion_educativa_id',
            'etiqueta' => 'Institución educativa',
            'opcion' => 'Todas las instituciones',
            'registros' => $instituciones,
        ],
        [
            'campo' => 'nivel_id',
            'etiqueta' => 'Nivel educativo',
            'opcion' => 'Todos los niveles',
            'registros' => $niveles,
        ],
        [
            'campo' => 'grado_id',
            'etiqueta' => 'Grado académico',
            'opcion' => 'Todos los grados',
            'registros' => $grados,
        ],
        [
            'campo' => 'tipo_acta_id',
            'etiqueta' => 'Tipo de acta',
            'opcion' => 'Todos los tipos',
            'registros' => $tiposActa,
        ],
    ];
@endphp

<div class="link-wrapper">

    {{--
    |--------------------------------------------------------------------------
    | ENCABEZADO
    |--------------------------------------------------------------------------
    --}}

    <div class="page-header">

        <div>
            <h2>Vincular actas históricas</h2>

            <p>
                Busque y seleccione los documentos históricos
                relacionados con la atención de la solicitud.
            </p>
        </div>

        <div class="header-actions">

            <a
                href="{{ route('solicitudes.show', $solicitud) }}"
                class="btn btn-secondary"
            >
                Volver a la solicitud
            </a>

        </div>

    </div>

    {{--
    |--------------------------------------------------------------------------
    | INFORMACIÓN DE REFERENCIA
    |--------------------------------------------------------------------------
    --}}

    <div class="card section-card request-summary">

        <div class="request-header">

            <div>

                <h3 class="request-code">
                    {{ $solicitud->codigo }}
                </h3>

                <div class="request-date">
                    Fecha de ingreso:
                    {{ $solicitud->fecha_ingreso?->format('d/m/Y H:i') ?? 'No registrada' }}
                </div>

            </div>

            <span class="status-badge {{ $estadoClase }}">
                {{ $estadoTexto }}
            </span>

        </div>

        <div class="summary-grid">

            @foreach ($datosReferencia as $etiqueta => $valor)

                <div class="summary-item">

                    <span class="summary-label">
                        {{ $etiqueta }}
                    </span>

                    <div class="summary-value">
                        {{ $valor }}
                    </div>

                </div>

            @endforeach

        </div>

        <div class="info-notice">

            <strong>Información de referencia:</strong>

            Utilice los datos declarados e identificados de la
            solicitud para orientar la búsqueda documental.

            Los filtros pueden modificarse libremente para ampliar
            o reducir los resultados sin alterar la información
            original de la solicitud.

        </div>

    </div>

    {{--
    |--------------------------------------------------------------------------
    | FILTROS DE BÚSQUEDA
    |--------------------------------------------------------------------------
    --}}

    <div class="card section-card">

        <h3 class="section-title">
            Filtros de búsqueda documental
        </h3>

        <p class="section-description">
            Utilice uno o varios criterios para localizar las actas
            históricas relacionadas con la solicitud.
        </p>

        @if ($errors->any())

            <div
                class="warning-notice"
                style="margin-top: 0; margin-bottom: 18px;"
                role="alert"
            >

                <strong>Revise la información ingresada:</strong>

                <ul style="margin-bottom: 0;">

                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif

        <form
            method="GET"
            action="{{ route('solicitudes.actas.buscar', $solicitud) }}"
            id="search-actas-form"
        >

            <div class="filters-grid">

                {{-- BÚSQUEDA GENERAL --}}

                <div class="filter-field filter-wide">

                    <label for="buscar" class="filter-label">
                        Búsqueda general
                    </label>

                    <input
                        type="text"
                        name="buscar"
                        id="buscar"
                        class="filter-input @error('buscar') is-invalid @enderror"
                        value="{{ $filtros['buscar'] }}"
                        maxlength="250"
                        placeholder="Número de acta, institución educativa o tipo de acta..."
                    >

                    <div class="filter-help">
                        Busca coincidencias en los datos generales
                        de las actas históricas.
                    </div>

                    @error('buscar')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                {{-- BÚSQUEDA POR ESTUDIANTE --}}

                <div class="filter-field filter-wide">

                    <label for="estudiante" class="filter-label">
                        Nombres y apellidos del estudiante
                    </label>

                    <input
                        type="text"
                        name="estudiante"
                        id="estudiante"
                        class="filter-input @error('estudiante') is-invalid @enderror"
                        value="{{ $filtros['estudiante'] }}"
                        maxlength="250"
                        placeholder="Ingrese nombres o apellidos del estudiante..."
                    >

                    <div class="filter-help">
                        Busca estudiantes asociados a las actas
                        mediante vinculaciones activas.
                    </div>

                    @error('estudiante')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                {{-- CATÁLOGOS ACADÉMICOS Y DOCUMENTALES --}}

                @foreach ($catalogosFiltros as $catalogo)

                    <div class="filter-field">

                        <label
                            for="{{ $catalogo['campo'] }}"
                            class="filter-label"
                        >
                            {{ $catalogo['etiqueta'] }}
                        </label>

                        <select
                            name="{{ $catalogo['campo'] }}"
                            id="{{ $catalogo['campo'] }}"
                            class="filter-select {{ $errors->has($catalogo['campo']) ? 'is-invalid' : '' }}"
                        >

                            <option value="">
                                {{ $catalogo['opcion'] }}
                            </option>

                            @foreach ($catalogo['registros'] as $registro)

                                <option
                                    value="{{ $registro->id }}"
                                    @selected(
                                        (string) $filtros[$catalogo['campo']]
                                        === (string) $registro->id
                                    )
                                >
                                    {{ $registro->nombre }}
                                </option>

                            @endforeach

                        </select>

                        @if ($errors->has($catalogo['campo']))

                            <div class="field-error">
                                {{ $errors->first($catalogo['campo']) }}
                            </div>

                        @endif

                    </div>

                @endforeach

                {{-- AÑO ACADÉMICO --}}

                <div class="filter-field">

                    <label for="anio" class="filter-label">
                        Año académico
                    </label>

                    <input
                        type="number"
                        name="anio"
                        id="anio"
                        class="filter-input @error('anio') is-invalid @enderror"
                        value="{{ $filtros['anio'] }}"
                        min="1"
                        max="9999"
                        step="1"
                        placeholder="Ejemplo: 1995"
                    >

                    @error('anio')
                        <div class="field-error">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>

            <div class="filter-actions">

                <button type="submit" class="btn btn-primary">
                    Buscar actas
                </button>

                <a
                    href="{{ route('solicitudes.actas.buscar', $solicitud) }}"
                    class="btn btn-secondary"
                >
                    Limpiar filtros
                </a>

            </div>

        </form>

    </div>

    {{--
    |--------------------------------------------------------------------------
    | RESULTADOS DE BÚSQUEDA
    |--------------------------------------------------------------------------
    --}}

    <div class="card section-card">

        <div class="results-header">

            <h3 class="results-title">
                Resultados de búsqueda
            </h3>

            <div class="results-count">

                {{ $actas->total() }}

                {{ $actas->total() === 1
                    ? 'acta encontrada'
                    : 'actas encontradas' }}

            </div>

        </div>

        <p class="section-description">

            @if ($hayFiltros)

                Se muestran las actas activas que coinciden
                con los filtros seleccionados.

            @else

                Se muestran las actas activas registradas
                en SIGLAC. Utilice los filtros para reducir
                los resultados.

            @endif

        </p>

        <div class="results-list">

            @forelse ($actas as $acta)

                @php
                    $vinculo = $vinculos->get($acta->id);

                    $yaVinculada = $vinculo !== null
                        && $vinculo->activo;

                    $vinculoInactivo = $vinculo !== null
                        && !$vinculo->activo;

                    $estadoVinculoTexto = match (true) {
                        $yaVinculada => 'Ya vinculada',
                        $vinculoInactivo => 'Vínculo inactivo',
                        default => 'Disponible',
                    };

                    $estadoVinculoClase = match (true) {
                        $yaVinculada => 'status-linked',
                        $vinculoInactivo => 'status-inactive',
                        default => 'status-available',
                    };

                    $codigoUbicacion =
                        $acta->ubicacion?->codigo_ubicacion
                        ?? $acta->ubicacion?->codigo
                        ?? null;

                    $recuperarObservaciones =
                        (string) old('acta_id')
                        === (string) $acta->id;

                    $observacionesFormulario = $recuperarObservaciones
                        ? old('observaciones_vinculo', '')
                        : '';

                    $observacionesFormulario = is_string(
                        $observacionesFormulario
                    ) ? $observacionesFormulario : '';

                    $datosActa = [
                        'Número de acta' =>
                            $acta->numero_acta ?: 'Sin número registrado',

                        'Institución educativa' =>
                            $acta->institucionEducativa?->nombre
                                ?? 'No precisada',

                        'Año académico' =>
                            $acta->anio ?? 'No precisado',

                        'Nivel educativo' =>
                            $acta->nivel?->nombre ?? 'No precisado',

                        'Grado académico' =>
                            $acta->grado?->nombre ?? 'No precisado',

                        'Sección' =>
                            $acta->seccion ?: 'No precisada',

                        'Fecha del acta' =>
                            $acta->fecha_acta?->format('d/m/Y')
                                ?? 'No registrada',
                    ];
                @endphp

                <article class="acta-card">

                    {{-- ENCABEZADO DEL ACTA --}}

                    <div class="acta-card-header">

                        <div>

                            <h4 class="acta-title">

                                {{ $acta->tipoActa?->nombre ?? 'Acta histórica' }}

                                @if ($acta->numero_acta)
                                    — {{ $acta->numero_acta }}
                                @endif

                            </h4>

                            <div class="acta-identifier">
                                Identificador documental:
                                #{{ $acta->id }}
                            </div>

                        </div>

                        <span class="status-badge {{ $estadoVinculoClase }}">
                            {{ $estadoVinculoTexto }}
                        </span>

                    </div>

                    {{-- INFORMACIÓN DEL DOCUMENTO --}}

                    <div class="acta-grid">

                        @foreach ($datosActa as $etiqueta => $valor)

                            <div>

                                <span class="acta-label">
                                    {{ $etiqueta }}
                                </span>

                                <div class="acta-value">
                                    {{ $valor }}
                                </div>

                            </div>

                        @endforeach

                    </div>

                    {{-- UBICACIÓN FÍSICA --}}

                    <div class="location-box">

                        <div class="location-title">
                            Ubicación física del documento
                        </div>

                        @if ($acta->ubicacion)

                            <div class="location-value">

                                {{ $codigoUbicacion ?: 'Ubicación registrada' }}

                            </div>

                        @else

                            <div class="location-value location-missing">

                                Ubicación pendiente de verificar.

                            </div>

                        @endif

                    </div>

                    {{-- OBSERVACIONES DEL DOCUMENTO --}}

                    @if ($acta->observaciones)

                        <div style="margin-bottom: 18px;">

                            <span class="acta-label">
                                Observaciones del documento
                            </span>

                            <div class="previous-observations">{{ $acta->observaciones }}</div>

                        </div>

                    @endif

                    {{--
                    |--------------------------------------------------------------------------
                    | ACTA YA VINCULADA
                    |--------------------------------------------------------------------------
                    --}}

                    @if ($yaVinculada)

                        <div class="linked-notice">

                            <strong>
                                Esta acta ya se encuentra vinculada
                                a la solicitud.
                            </strong>

                            <div style="margin-top: 6px;">

                                No es necesario volver a registrarla.
                                Puede consultar la vinculación desde
                                la ficha de atención.

                            </div>

                        </div>

                        @if ($vinculo->observaciones)

                            <div style="margin-top: 12px;">

                                <span class="acta-label">
                                    Observaciones del vínculo
                                </span>

                                <div class="previous-observations">{{ $vinculo->observaciones }}</div>

                            </div>

                        @endif

                        <div class="link-actions">

                            <a
                                href="{{ route('solicitudes.show', $solicitud) }}"
                                class="btn btn-secondary"
                            >
                                Consultar solicitud
                            </a>

                        </div>

                    @elseif ($puedeVincular)

                        {{-- VINCULACIÓN INACTIVA --}}

                        @if ($vinculoInactivo)

                            <div class="warning-notice">

                                <strong>
                                    Vinculación anteriormente desactivada.
                                </strong>

                                <div style="margin-top: 6px;">

                                    Puede reactivar esta asociación
                                    sin crear un nuevo registro.

                                    Las observaciones anteriores se
                                    conservarán si no ingresa nuevas.

                                </div>

                            </div>

                            @if ($vinculo->observaciones)

                                <div style="margin-top: 12px;">

                                    <span class="acta-label">
                                        Observaciones anteriores
                                    </span>

                                    <div class="previous-observations">{{ $vinculo->observaciones }}</div>

                                </div>

                            @endif

                        @endif

                        {{--
                        |--------------------------------------------------------------------------
                        | FORMULARIO DE VINCULACIÓN O REACTIVACIÓN
                        |--------------------------------------------------------------------------
                        --}}

                        <form
                            method="POST"
                            action="{{ route('solicitudes.actas.vincular', $solicitud) }}"
                            class="link-form"
                            data-link-form
                            data-confirm="{{ $vinculoInactivo
                                ? '¿Está seguro de reactivar la vinculación de esta acta histórica?'
                                : '¿Está seguro de vincular esta acta histórica a la solicitud?' }}"
                        >

                            @csrf

                            <input
                                type="hidden"
                                name="acta_id"
                                value="{{ $acta->id }}"
                            >

                            <label
                                for="observaciones_vinculo_{{ $acta->id }}"
                                class="filter-label"
                            >

                                {{ $vinculoInactivo
                                    ? 'Nuevas observaciones del vínculo'
                                    : 'Observaciones de vinculación' }}

                                (opcional)

                            </label>

                            <textarea
                                name="observaciones_vinculo"
                                id="observaciones_vinculo_{{ $acta->id }}"
                                class="link-textarea {{ $recuperarObservaciones && $errors->has('observaciones_vinculo') ? 'is-invalid' : '' }}"
                                rows="3"
                                maxlength="2000"
                                aria-describedby="link-help-{{ $acta->id }} link-counter-{{ $acta->id }}"
                                placeholder="{{ $vinculoInactivo
                                    ? 'Ingrese nuevas observaciones o deje el campo vacío para conservar las anteriores...'
                                    : 'Describa la relación del documento con la solicitud de atención...' }}"
                                data-link-textarea
                            >{{ $observacionesFormulario }}</textarea>

                            <div class="textarea-help">

                                <span id="link-help-{{ $acta->id }}">
                                    Máximo 2000 caracteres.
                                </span>

                                <span
                                    id="link-counter-{{ $acta->id }}"
                                    class="character-counter"
                                    data-link-counter
                                >
                                    0 / 2000
                                </span>

                            </div>

                            @if (
                                $recuperarObservaciones
                                && $errors->has('observaciones_vinculo')
                            )

                                <div class="field-error">
                                    {{ $errors->first('observaciones_vinculo') }}
                                </div>

                            @endif

                            @if (
                                $recuperarObservaciones
                                && $errors->has('acta_id')
                            )

                                <div class="field-error">
                                    {{ $errors->first('acta_id') }}
                                </div>

                            @endif

                            <div class="link-actions">

                                @if ($vinculoInactivo)

                                    <button
                                        type="submit"
                                        class="btn btn-primary"
                                    >
                                        Reactivar vinculación
                                    </button>

                                @else

                                    <button
                                        type="submit"
                                        class="btn btn-success"
                                    >
                                        Vincular acta
                                    </button>

                                @endif

                            </div>

                        </form>

                    @else

                        <div class="warning-notice">

                            No se encuentra habilitada la
                            vinculación de documentos para
                            esta solicitud.

                        </div>

                    @endif

                </article>

            @empty

                <div class="empty-results">

                    <div class="empty-title">
                        No se encontraron actas históricas.
                    </div>

                    <p class="empty-description">

                        @if ($hayFiltros)

                            No se encontraron documentos activos
                            que coincidan con los criterios
                            seleccionados. Intente modificar
                            o eliminar algunos filtros.

                        @else

                            No hay actas históricas disponibles
                            en esta página.

                        @endif

                    </p>

                    <div
                        class="filter-actions"
                        style="justify-content: center;"
                    >

                        <a
                            href="{{ route('solicitudes.actas.buscar', $solicitud) }}"
                            class="btn btn-secondary"
                        >
                            Restablecer búsqueda
                        </a>

                    </div>

                </div>

            @endforelse

        </div>

        {{--
        |--------------------------------------------------------------------------
        | PAGINACIÓN
        |--------------------------------------------------------------------------
        --}}

        @if ($actas->hasPages())

            <div class="pagination-wrapper">

                <div class="pagination-description">

                    @if ($actas->count() > 0)

                        Mostrando
                        {{ $actas->firstItem() }}
                        a
                        {{ $actas->lastItem() }}
                        de
                        {{ $actas->total() }}
                        resultados.

                    @else

                        No hay resultados en esta página.

                    @endif

                </div>

                <nav
                    class="pagination-actions"
                    aria-label="Paginación de actas históricas"
                >

                    @if ($actas->onFirstPage())

                        <span
                            class="pagination-disabled"
                            aria-disabled="true"
                        >
                            Anterior
                        </span>

                    @else

                        <a
                            href="{{ $actas->previousPageUrl() }}"
                            class="btn btn-secondary"
                        >
                            Anterior
                        </a>

                    @endif

                    <span class="pagination-current">

                        Página {{ $actas->currentPage() }}
                        de {{ $actas->lastPage() }}

                    </span>

                    @if ($actas->hasMorePages())

                        <a
                            href="{{ $actas->nextPageUrl() }}"
                            class="btn btn-secondary"
                        >
                            Siguiente
                        </a>

                    @else

                        <span
                            class="pagination-disabled"
                            aria-disabled="true"
                        >
                            Siguiente
                        </span>

                    @endif

                </nav>

            </div>

        @endif

    </div>

    {{--
    |--------------------------------------------------------------------------
    | CONSIDERACIONES DE VINCULACIÓN
    |--------------------------------------------------------------------------
    --}}

    <div class="card section-card">

        <h3 class="section-title">
            Consideraciones de vinculación
        </h3>

        <div class="info-notice" style="margin-top: 0;">

            <strong>Importante:</strong>

            <p>
                Vincular un acta histórica no modifica la
                información original del documento ni su
                ubicación física.
            </p>

            <p>
                Cada vinculación quedará registrada en el
                historial de atención de la solicitud,
                identificando al usuario responsable y
                la fecha de la operación.
            </p>

            <p style="margin-bottom: 0;">

                La vinculación de un acta no cierra
                automáticamente la solicitud. El cierre
                deberá realizarse desde la ficha de atención,
                una vez concluida la búsqueda documental.

            </p>

        </div>

        <div class="filter-actions">

            <a
                href="{{ route('solicitudes.show', $solicitud) }}"
                class="btn btn-secondary"
            >
                Volver a la solicitud
            </a>

        </div>

    </div>

</div>

{{--
|--------------------------------------------------------------------------
| CONTADORES Y CONFIRMACIONES
|--------------------------------------------------------------------------
--}}

<script>
    (function () {

        const formularios = document.querySelectorAll(
            '[data-link-form]'
        );

        formularios.forEach(function (formulario) {

            const campo = formulario.querySelector(
                '[data-link-textarea]'
            );

            const contador = formulario.querySelector(
                '[data-link-counter]'
            );

            const limite = 2000;

            function actualizarContador() {

                if (!campo || !contador) {
                    return;
                }

                const cantidad = campo.value.length;

                contador.textContent =
                    cantidad + ' / ' + limite;

                contador.classList.toggle(
                    'limit-reached',
                    cantidad >= limite
                );

                if (cantidad > limite) {

                    campo.setCustomValidity(
                        'Las observaciones no pueden superar los 2000 caracteres.'
                    );

                } else {

                    campo.setCustomValidity('');

                }

            }

            if (campo) {
                campo.addEventListener(
                    'input',
                    actualizarContador
                );
            }

            actualizarContador();

            formulario.addEventListener(
                'submit',
                function (event) {

                    actualizarContador();

                    if (!formulario.checkValidity()) {

                        event.preventDefault();

                        formulario.reportValidity();

                        return;

                    }

                    const mensaje =
                        formulario.dataset.confirm
                        || '¿Está seguro de realizar esta operación?';

                    if (!window.confirm(mensaje)) {
                        event.preventDefault();
                    }

                }
            );

        });

    })();
</script>

@endsection