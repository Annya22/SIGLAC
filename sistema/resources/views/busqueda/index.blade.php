
@extends('layouts.app')

@section('title', 'Búsqueda y localización | SIGLAC')

@section('content')

<style>
    .search-card {
        margin-bottom: 22px;
    }

    .search-main {
        margin-bottom: 18px;
    }

    .search-main label,
    .filter-group label {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        font-weight: 600;
        color: #344054;
    }

    .search-input,
    .filter-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
        background: #ffffff;
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
    }

    .search-input:focus,
    .filter-control:focus {
        border-color: #17365d;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    .search-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 20px;
    }

    .search-help {
        margin-top: 7px;
        color: #667085;
        font-size: 12px;
    }

    .results-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .results-header h3 {
        margin: 0;
        color: #101828;
    }

    .results-count {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 14px;
        background: #f2f4f7;
        color: #344054;
        font-size: 12px;
        font-weight: 600;
    }

    .results-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .summary-item {
        padding: 16px;
        border: 1px solid #eaecf0;
        border-radius: 8px;
        background: #ffffff;
    }

    .summary-label {
        color: #667085;
        font-size: 13px;
        font-weight: 600;
    }

    .summary-value {
        display: block;
        margin-top: 7px;
        color: #17365d;
        font-size: 25px;
        font-weight: 700;
    }

    .result-card {
        border: 1px solid #eaecf0;
        border-radius: 9px;
        margin-bottom: 16px;
        overflow: hidden;
        background: #ffffff;
    }

    .result-top {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        padding: 16px 18px;
        border-bottom: 1px solid #eaecf0;
        background: #f9fafb;
    }

    .result-title {
        margin: 0 0 5px 0;
        color: #101828;
        font-size: 16px;
    }

    .result-subtitle {
        margin: 0;
        color: #667085;
        font-size: 13px;
    }

    .acta-year {
        min-width: 65px;
        text-align: center;
        align-self: flex-start;
        padding: 6px 10px;
        border-radius: 7px;
        background: #17365d;
        color: #ffffff;
        font-weight: 700;
        font-size: 13px;
    }

    .result-content {
        padding: 18px;
    }

    .result-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .section-title {
        margin: 0 0 12px 0;
        color: #344054;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    .data-list {
        display: grid;
        gap: 9px;
    }

    .data-row {
        display: grid;
        grid-template-columns: 130px 1fr;
        gap: 10px;
        font-size: 13px;
    }

    .data-label {
        color: #667085;
        font-weight: 600;
    }

    .data-value {
        color: #101828;
        word-break: break-word;
    }

    .location-box {
        border: 1px solid #b2ddff;
        background: #eff8ff;
        border-radius: 8px;
        padding: 14px;
    }

    .location-box.no-location {
        border-color: #fedf89;
        background: #fffaeb;
    }

    .location-title {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 12px;
        color: #175cd3;
        font-size: 14px;
        font-weight: 700;
    }

    .no-location .location-title {
        color: #b54708;
    }

    .students-section,
    .documents-section,
    .periods-section,
    .related-section {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #eaecf0;
    }

    .student-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .student-tag {
        display: inline-block;
        padding: 6px 9px;
        border-radius: 14px;
        background: #f2f4f7;
        color: #344054;
        font-size: 12px;
    }

    .document-item {
        padding: 14px;
        margin-bottom: 10px;
        border: 1px solid #eaecf0;
        border-radius: 7px;
        background: #f9fafb;
    }

    .document-name {
        margin-bottom: 8px;
        color: #17365d;
        font-size: 14px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .document-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
    }

    .document-status {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }

    .status-label {
        padding: 5px 9px;
        border-radius: 12px;
        background: #eaecf0;
        color: #344054;
        font-size: 12px;
        font-weight: 600;
    }

    .academic-table-container {
        overflow-x: auto;
    }

    .academic-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .academic-table th,
    .academic-table td {
        padding: 10px 12px;
        text-align: left;
        border-bottom: 1px solid #eaecf0;
    }

    .academic-table th {
        background: #f9fafb;
        color: #344054;
        font-weight: 600;
    }

    .empty-state {
        padding: 38px 20px;
        text-align: center;
        border: 1px dashed #d0d5dd;
        border-radius: 8px;
        color: #667085;
        background: #f9fafb;
    }

    .empty-state strong {
        display: block;
        margin-bottom: 6px;
        color: #344054;
    }

    .pagination-container {
        margin-top: 20px;
    }

    .search-error {
        padding: 14px;
        margin-bottom: 18px;
        border: 1px solid #fecdca;
        border-radius: 7px;
        background: #fef3f2;
        color: #b42318;
        font-size: 13px;
    }

    @media (max-width: 1000px) {
        .filters-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 760px) {
        .result-grid {
            grid-template-columns: 1fr;
        }

        .result-top {
            flex-direction: column;
        }

        .acta-year {
            align-self: flex-start;
        }
    }

    @media (max-width: 600px) {
        .filters-grid,
        .results-summary {
            grid-template-columns: 1fr;
        }

        .data-row {
            grid-template-columns: 1fr;
            gap: 3px;
        }
    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | Etiquetas de ubicación física
    |--------------------------------------------------------------------------
    */

    $camposUbicacion = [
        'sede' => 'Sede',
        'ambiente' => 'Ambiente',
        'archivo' => 'Archivo',
        'estante' => 'Estante',
        'caja' => 'Caja',
        'libro_tomo' => 'Libro / tomo',
        'referencia' => 'Referencia',
    ];

    /*
    |--------------------------------------------------------------------------
    | Etiquetas de estados documentales
    |--------------------------------------------------------------------------
    */

    $estadosOcr = [
        'pendiente' => 'Pendiente',
        'procesando' => 'Procesando',
        'procesado' => 'Procesado',
        'error' => 'Error',
    ];

    $estadosRevision = [
        'pendiente' => 'Pendiente',
        'en_revision' => 'En revisión',
        'validado' => 'Validado',
        'observado' => 'Observado',
        'rechazado' => 'Rechazado',
    ];

@endphp

{{-- ENCABEZADO --}}

<div class="page-header">

    <div>

        <h2>Búsqueda y localización</h2>

        <p>
            Consulte actas académicas, certificados históricos,
            estudiantes asociados y documentos digitalizados,
            incluyendo su ubicación física.
        </p>

    </div>

</div>

{{-- ERRORES DE VALIDACIÓN --}}

@if ($errors->any())

    <div class="search-error">

        <strong>Revise los criterios de búsqueda.</strong>

        @foreach ($errors->all() as $error)

            <div>{{ $error }}</div>

        @endforeach

    </div>

@endif

{{-- FORMULARIO DE BÚSQUEDA --}}

<div class="card search-card">

    <form
        method="GET"
        action="{{ route('busqueda.index') }}"
    >

        <div class="search-main">

            <label for="buscar">
                Búsqueda general
            </label>

            <input
                type="text"
                id="buscar"
                name="buscar"
                class="search-input"
                value="{{ $buscar }}"
                maxlength="250"
                placeholder="Estudiante, DNI, acta, serie o código modular..."
                autocomplete="off"
            >

            <div class="search-help">

                Puede escribir nombres, apellidos, número de
                documento, número de acta, serie del certificado,
                código modular o institución educativa.

                Los resultados se muestran según los permisos
                asignados a su usuario.

            </div>

        </div>

        <div class="filters-grid">

            {{-- TIPO DE DOCUMENTO --}}

            <div class="filter-group">

                <label for="tipo">
                    Tipo de documento
                </label>

                <select
                    id="tipo"
                    name="tipo"
                    class="filter-control"
                >

                    <option
                        value="todos"
                        @selected($tipo === 'todos')
                    >
                        Todos los permitidos
                    </option>

                    @if ($puedeVerActas)

                        <option
                            value="actas"
                            @selected($tipo === 'actas')
                        >
                            Actas académicas
                        </option>

                    @endif

                    @if ($puedeVerCertificados)

                        <option
                            value="certificados"
                            @selected($tipo === 'certificados')
                        >
                            Certificados históricos
                        </option>

                    @endif

                </select>

            </div>

            {{-- INSTITUCIÓN EDUCATIVA --}}

            <div class="filter-group">

                <label for="institucion_id">
                    Institución educativa
                </label>

                <select
                    id="institucion_id"
                    name="institucion_id"
                    class="filter-control"
                >

                    <option value="">
                        Todas las instituciones
                    </option>

                    @foreach ($instituciones as $institucion)

                        <option
                            value="{{ $institucion->id }}"
                            @selected(
                                (string) $institucionId ===
                                (string) $institucion->id
                            )
                        >

                            {{ $institucion->nombre }}

                            @if ($institucion->codigo_modular)

                                — {{ $institucion->codigo_modular }}

                            @endif

                        </option>

                    @endforeach

                </select>

            </div>

            {{-- NIVEL EDUCATIVO --}}

            <div class="filter-group">

                <label for="nivel_id">
                    Nivel
                </label>

                <select
                    id="nivel_id"
                    name="nivel_id"
                    class="filter-control"
                >

                    <option value="">
                        Todos los niveles
                    </option>

                    @foreach ($niveles as $nivel)

                        <option
                            value="{{ $nivel->id }}"
                            @selected(
                                (string) $nivelId ===
                                (string) $nivel->id
                            )
                        >

                            {{ $nivel->nombre }}

                        </option>

                    @endforeach

                </select>

            </div>

            {{-- GRADO ACADÉMICO --}}

            <div class="filter-group">

                <label for="grado_id">
                    Grado
                </label>

                <select
                    id="grado_id"
                    name="grado_id"
                    class="filter-control"
                >

                    <option value="">
                        Todos los grados
                    </option>

                    @foreach ($grados as $grado)

                        <option
                            value="{{ $grado->id }}"
                            data-nivel="{{ $grado->nivel_id }}"
                            @selected(
                                (string) $gradoId ===
                                (string) $grado->id
                            )
                        >

                            {{ $grado->nombre }}

                        </option>

                    @endforeach

                </select>

            </div>

            {{-- AÑO ACADÉMICO --}}

            <div class="filter-group">

                <label for="anio">
                    Año académico
                </label>

                <input
                    type="number"
                    id="anio"
                    name="anio"
                    class="filter-control"
                    value="{{ $anio }}"
                    min="1900"
                    max="{{ now()->year }}"
                    placeholder="Ejemplo: 1990"
                >

            </div>

        </div>

        {{-- ACCIONES DE BÚSQUEDA --}}

        <div class="search-actions">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Buscar documentos
            </button>

            @if (
                $buscar !== '' ||
                $tipo !== 'todos' ||
                ! empty($institucionId) ||
                ! empty($nivelId) ||
                ! empty($gradoId) ||
                $anio !== ''
            )

                <a
                    href="{{ route('busqueda.index') }}"
                    class="btn btn-secondary"
                >
                    Limpiar filtros
                </a>

            @endif

        </div>

    </form>

</div>

{{-- RESUMEN DE RESULTADOS --}}

<div class="results-summary">

    <div class="summary-item">

        <div class="summary-label">
            Total de documentos
        </div>

        <strong class="summary-value">
            {{ $totalResultados }}
        </strong>

    </div>

    <div class="summary-item">

        <div class="summary-label">
            Actas encontradas
        </div>

        <strong class="summary-value">
            {{ $actas?->total() ?? '—' }}
        </strong>

    </div>

    <div class="summary-item">

        <div class="summary-label">
            Certificados encontrados
        </div>

        <strong class="summary-value">
            {{ $certificados?->total() ?? '—' }}
        </strong>

    </div>

</div>

{{-- CONTROL DE PERMISOS --}}

@if (!$puedeVerActas && !$puedeVerCertificados)

    <div class="card search-card">

        <div class="empty-state">

            <strong>
                Consulta no disponible.
            </strong>

            Su usuario no dispone de permisos para consultar
            actas académicas ni certificados históricos.

        </div>

    </div>

@elseif ($actas === null && $certificados === null)

    <div class="card search-card">

        <div class="empty-state">

            <strong>
                Tipo de documento no disponible.
            </strong>

            Seleccione un tipo de documento permitido.

        </div>

    </div>

@endif

{{-- ====================================================== --}}
{{-- RESULTADOS DE ACTAS ACADÉMICAS                         --}}
{{-- ====================================================== --}}

@if ($actas !== null)

    <div class="card search-card">

        <div class="results-header">

            <h3>Actas académicas</h3>

            <span class="results-count">

                {{ $actas->total() }}

                {{ $actas->total() === 1
                    ? 'documento encontrado'
                    : 'documentos encontrados' }}

            </span>

        </div>

        @forelse ($actas as $acta)

            @php

                $ubicacion = $acta->ubicacion;

                $codigoUbicacion = $ubicacion
                    ? (
                        $ubicacion->codigo
                        ?? $ubicacion->codigo_ubicacion
                        ?? null
                    )
                    : null;

            @endphp

            <div class="result-card">

                <div class="result-top">

                    <div>

                        <h4 class="result-title">

                            {{ $acta->numero_acta
                                ?: 'Acta sin número registrado' }}

                        </h4>

                        <p class="result-subtitle">

                            {{ $acta->tipoActa?->nombre
                                ?? 'Tipo de acta no registrado' }}

                            ·

                            {{ $acta->institucionEducativa?->nombre
                                ?? 'Institución no registrada' }}

                        </p>

                    </div>

                    <div class="acta-year">

                        {{ $acta->anio ?: 'S/A' }}

                    </div>

                </div>

                <div class="result-content">

                    <div class="result-grid">

                        {{-- INFORMACIÓN DEL ACTA --}}

                        <div>

                            <h5 class="section-title">
                                Información del acta
                            </h5>

                            <div class="data-list">

                                @php

                                    $datosActa = [
                                        'Número' => $acta->numero_acta,
                                        'Año' => $acta->anio,
                                        'Tipo de acta' => $acta->tipoActa?->nombre,
                                        'Institución' => $acta->institucionEducativa?->nombre,
                                        'Código modular' => $acta->institucionEducativa?->codigo_modular,
                                        'Nivel' => $acta->nivel?->nombre,
                                        'Grado' => $acta->grado?->nombre,
                                        'Sección' => $acta->seccion,
                                    ];

                                @endphp

                                @foreach ($datosActa as $etiqueta => $valor)

                                    <div class="data-row">

                                        <div class="data-label">
                                            {{ $etiqueta }}:
                                        </div>

                                        <div class="data-value">
                                            {{ $valor ?: 'No registrado' }}
                                        </div>

                                    </div>

                                @endforeach

                            </div>

                        </div>

                        {{-- UBICACIÓN FÍSICA DEL ACTA --}}

                        <div>

                            @if ($ubicacion)

                                <div class="location-box">

                                    <div class="location-title">
                                        Ubicación física localizada
                                    </div>

                                    <div class="data-list">

                                        <div class="data-row">

                                            <div class="data-label">
                                                Código:
                                            </div>

                                            <div class="data-value">

                                                {{ $codigoUbicacion
                                                    ?: 'No registrado' }}

                                            </div>

                                        </div>

                                        @foreach ($camposUbicacion as $campo => $etiqueta)

                                            <div class="data-row">

                                                <div class="data-label">
                                                    {{ $etiqueta }}:
                                                </div>

                                                <div class="data-value">

                                                    {{ $ubicacion->{$campo}
                                                        ?: 'No registrado' }}

                                                </div>

                                            </div>

                                        @endforeach

                                    </div>

                                </div>

                            @else

                                <div class="location-box no-location">

                                    <div class="location-title">
                                        Ubicación física pendiente
                                    </div>

                                    <div class="data-value">

                                        Esta acta todavía no tiene
                                        una ubicación física registrada
                                        en SIGLAC.

                                    </div>

                                </div>

                            @endif

                        </div>

                    </div>

                    {{-- ESTUDIANTES ASOCIADOS --}}

                    @if ($puedeVerEstudiantes)

                        <div class="students-section">

                            <h5 class="section-title">

                                Estudiantes asociados
                                ({{ $acta->estudiantes->count() }})

                            </h5>

                            @if ($acta->estudiantes->isNotEmpty())

                                <div class="student-tags">

                                    @foreach ($acta->estudiantes as $estudiante)

                                        <span class="student-tag">

                                            {{ $estudiante->apellido_paterno }}

                                            {{ $estudiante->apellido_materno }}

                                            {{ $estudiante->nombres }}

                                        </span>

                                    @endforeach

                                </div>

                            @else

                                <span class="data-value">

                                    No hay estudiantes activos
                                    asociados a esta acta.

                                </span>

                            @endif

                        </div>

                    @endif

                    {{-- DOCUMENTOS DIGITALIZADOS DEL ACTA --}}

                    @if ($puedeVerDigitalizaciones)

                        <div class="documents-section">

                            <h5 class="section-title">

                                Documentos digitalizados
                                ({{ $acta->digitalizaciones->count() }})

                            </h5>

                            @forelse ($acta->digitalizaciones as $documento)

                                <div class="document-item">

                                    <div class="document-name">

                                        {{ $documento->nombre_original }}

                                    </div>

                                    <div class="document-status">

                                        <span class="status-label">

                                            OCR:

                                            {{ $estadosOcr[$documento->estado_ocr]
                                                ?? $documento->estado_ocr
                                                ?? 'No registrado' }}

                                        </span>

                                        <span class="status-label">

                                            Revisión:

                                            {{ $estadosRevision[$documento->estado_revision]
                                                ?? $documento->estado_revision
                                                ?? 'No registrada' }}

                                        </span>

                                    </div>

                                    <div class="document-actions">

                                        <a
                                            href="{{ route(
                                                'digitalizaciones.ocr.estado',
                                                $documento
                                            ) }}"
                                            class="btn btn-secondary"
                                        >
                                            Consultar estado documental
                                        </a>

                                        @if ($puedeDescargar)

                                            <a
                                                href="{{ route(
                                                    'digitalizaciones.descargar',
                                                    $documento
                                                ) }}"
                                                class="btn btn-primary"
                                            >
                                                Descargar documento
                                            </a>

                                        @endif

                                    </div>

                                </div>

                            @empty

                                <span class="data-value">

                                    No existen documentos digitalizados
                                    activos vinculados a esta acta.

                                </span>

                            @endforelse

                        </div>

                    @endif

                </div>

            </div>

        @empty

            <div class="empty-state">

                <strong>
                    No se encontraron actas.
                </strong>

                Revise los criterios ingresados
                e intente nuevamente.

            </div>

        @endforelse

        @if ($actas->hasPages())

            <div class="pagination-container">

                {{ $actas->links() }}

            </div>

        @endif

    </div>

@endif

{{-- ====================================================== --}}
{{-- RESULTADOS DE CERTIFICADOS HISTÓRICOS                   --}}
{{-- ====================================================== --}}

@if ($certificados !== null)

    <div class="card search-card">

        <div class="results-header">

            <h3>Certificados históricos</h3>

            <span class="results-count">

                {{ $certificados->total() }}

                {{ $certificados->total() === 1
                    ? 'documento encontrado'
                    : 'documentos encontrados' }}

            </span>

        </div>

        @forelse ($certificados as $certificado)

            @php

                $ubicacion = $certificado->ubicacion;

                $codigoUbicacion = $ubicacion
                    ? (
                        $ubicacion->codigo
                        ?? $ubicacion->codigo_ubicacion
                        ?? null
                    )
                    : null;

            @endphp

            <div class="result-card">

                <div class="result-top">

                    <div>

                        <h4 class="result-title">

                            Certificado

                            {{ $certificado->numero_serie
                                ?: 'Sin número de serie' }}

                        </h4>

                        <p class="result-subtitle">

                            {{ $certificado->institucionEducativa?->nombre
                                ?? 'Institución no registrada' }}

                        </p>

                    </div>

                    <div class="acta-year">

                        {{ $certificado->fecha_emision?->format('d/m/Y')
                            ?? 'Sin fecha' }}

                    </div>

                </div>

                <div class="result-content">

                    <div class="result-grid">

                        {{-- INFORMACIÓN DEL CERTIFICADO --}}

                        <div>

                            <h5 class="section-title">
                                Información del certificado
                            </h5>

                            <div class="data-list">

                                @php

                                    $datosCertificado = [
                                        'Número de serie' => $certificado->numero_serie,
                                        'Fecha de emisión' => $certificado->fecha_emision?->format('d/m/Y'),
                                        'Institución' => $certificado->institucionEducativa?->nombre,
                                        'Código modular' => $certificado->institucionEducativa?->codigo_modular,
                                        'Nivel' => $certificado->nivel?->nombre,
                                    ];

                                @endphp

                                @foreach ($datosCertificado as $etiqueta => $valor)

                                    <div class="data-row">

                                        <div class="data-label">
                                            {{ $etiqueta }}:
                                        </div>

                                        <div class="data-value">

                                            {{ $valor ?: 'No registrado' }}

                                        </div>

                                    </div>

                                @endforeach

                            </div>

                            {{-- ESTUDIANTE TITULAR --}}

                            @if ($puedeVerEstudiantes)

                                <div class="students-section">

                                    <h5 class="section-title">
                                        Estudiante titular
                                    </h5>

                                    @if ($certificado->estudiante)

                                        <div class="data-list">

                                            <div class="data-row">

                                                <div class="data-label">
                                                    Estudiante:
                                                </div>

                                                <div class="data-value">

                                                    {{ $certificado->estudiante->apellido_paterno }}

                                                    {{ $certificado->estudiante->apellido_materno }}

                                                    {{ $certificado->estudiante->nombres }}

                                                </div>

                                            </div>

                                            <div class="data-row">

                                                <div class="data-label">
                                                    Documento:
                                                </div>

                                                <div class="data-value">

                                                    {{ $certificado->estudiante->numero_documento
                                                        ?: 'No registrado' }}

                                                </div>

                                            </div>

                                        </div>

                                    @else

                                        <span class="data-value">

                                            No se encuentra disponible
                                            un estudiante titular activo.

                                        </span>

                                    @endif

                                </div>

                            @endif

                        </div>

                        {{-- UBICACIÓN FÍSICA DEL CERTIFICADO --}}

                        <div>

                            @if ($ubicacion)

                                <div class="location-box">

                                    <div class="location-title">
                                        Ubicación física localizada
                                    </div>

                                    <div class="data-list">

                                        <div class="data-row">

                                            <div class="data-label">
                                                Código:
                                            </div>

                                            <div class="data-value">

                                                {{ $codigoUbicacion
                                                    ?: 'No registrado' }}

                                            </div>

                                        </div>

                                        @foreach ($camposUbicacion as $campo => $etiqueta)

                                            <div class="data-row">

                                                <div class="data-label">
                                                    {{ $etiqueta }}:
                                                </div>

                                                <div class="data-value">

                                                    {{ $ubicacion->{$campo}
                                                        ?: 'No registrado' }}

                                                </div>

                                            </div>

                                        @endforeach

                                    </div>

                                </div>

                            @else

                                <div class="location-box no-location">

                                    <div class="location-title">
                                        Ubicación física pendiente
                                    </div>

                                    <div class="data-value">

                                        Este certificado todavía no
                                        tiene una ubicación física
                                        registrada en SIGLAC.

                                    </div>

                                </div>

                            @endif

                        </div>

                    </div>

                    {{-- PERIODOS ACADÉMICOS --}}

                    <div class="periods-section">

                        <h5 class="section-title">

                            Periodos académicos
                            ({{ $certificado->periodos->count() }})

                        </h5>

                        <div class="academic-table-container">

                            <table class="academic-table">

                                <thead>

                                    <tr>

                                        <th>Año académico</th>

                                        <th>Grado</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    @forelse ($certificado->periodos as $periodo)

                                        <tr>

                                            <td>

                                                {{ $periodo->anio
                                                    ?: 'No registrado' }}

                                            </td>

                                            <td>

                                                {{ $periodo->grado?->nombre
                                                    ?? 'No registrado' }}

                                            </td>

                                        </tr>

                                    @empty

                                        <tr>

                                            <td colspan="2">

                                                No existen periodos
                                                académicos activos.

                                            </td>

                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                    </div>

                    {{-- ACTAS RELACIONADAS --}}

                    @if ($puedeVerActas)

                        <div class="related-section">

                            <h5 class="section-title">

                                Actas relacionadas
                                ({{ $certificado->actas->count() }})

                            </h5>

                            <div class="academic-table-container">

                                <table class="academic-table">

                                    <thead>

                                        <tr>

                                            <th>Número de acta</th>

                                            <th>Año</th>

                                            <th>Acción</th>

                                        </tr>

                                    </thead>

                                    <tbody>

                                        @forelse ($certificado->actas as $actaRelacionada)

                                            <tr>

                                                <td>

                                                    {{ $actaRelacionada->numero_acta
                                                        ?: 'No registrado' }}

                                                </td>

                                                <td>

                                                    {{ $actaRelacionada->anio
                                                        ?: 'No registrado' }}

                                                </td>

                                                <td>

                                                    @if ($actaRelacionada->numero_acta)

                                                        <a
                                                            href="{{ route(
                                                                'busqueda.index',
                                                                [
                                                                    'tipo' => 'actas',
                                                                    'buscar' => $actaRelacionada->numero_acta,
                                                                    'anio' => $actaRelacionada->anio,
                                                                    'institucion_id' => $actaRelacionada->institucion_educativa_id,
                                                                ]
                                                            ) }}"
                                                            class="btn btn-secondary"
                                                        >
                                                            Localizar acta
                                                        </a>

                                                    @else

                                                        No disponible

                                                    @endif

                                                </td>

                                            </tr>

                                        @empty

                                            <tr>

                                                <td colspan="3">

                                                    No existen actas
                                                    activas relacionadas.

                                                </td>

                                            </tr>

                                        @endforelse

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    @endif

                    {{-- DOCUMENTO DIGITALIZADO DEL CERTIFICADO --}}

                    @if ($puedeVerDigitalizaciones)

                        <div class="documents-section">

                            <h5 class="section-title">
                                Documento digitalizado
                            </h5>

                            @if ($certificado->digitalizacion)

                                @php

                                    $documento = $certificado->digitalizacion;

                                @endphp

                                <div class="document-item">

                                    <div class="document-name">

                                        {{ $documento->nombre_original }}

                                    </div>

                                    <div class="document-status">

                                        <span class="status-label">

                                            OCR:

                                            {{ $estadosOcr[$documento->estado_ocr]
                                                ?? $documento->estado_ocr
                                                ?? 'No registrado' }}

                                        </span>

                                        <span class="status-label">

                                            Revisión:

                                            {{ $estadosRevision[$documento->estado_revision]
                                                ?? $documento->estado_revision
                                                ?? 'No registrada' }}

                                        </span>

                                    </div>

                                    <div class="document-actions">

                                        <a
                                            href="{{ route(
                                                'digitalizaciones.ocr.estado',
                                                $documento
                                            ) }}"
                                            class="btn btn-secondary"
                                        >
                                            Consultar estado documental
                                        </a>

                                        @if ($puedeDescargar)

                                            <a
                                                href="{{ route(
                                                    'digitalizaciones.descargar',
                                                    $documento
                                                ) }}"
                                                class="btn btn-primary"
                                            >
                                                Descargar documento
                                            </a>

                                        @endif

                                    </div>

                                </div>

                            @else

                                <span class="data-value">

                                    No existe un documento digitalizado
                                    activo vinculado a este certificado.

                                </span>

                            @endif

                        </div>

                    @endif

                </div>

            </div>

        @empty

            <div class="empty-state">

                <strong>
                    No se encontraron certificados.
                </strong>

                Revise los criterios ingresados
                e intente nuevamente.

            </div>

        @endforelse

        @if ($certificados->hasPages())

            <div class="pagination-container">

                {{ $certificados->links() }}

            </div>

        @endif

    </div>

@endif

{{-- FILTRO DINÁMICO DE GRADOS POR NIVEL --}}

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const nivel = document.getElementById('nivel_id');
        const grado = document.getElementById('grado_id');

        if (!nivel || !grado) {
            return;
        }

        function actualizarGrados() {

            const nivelSeleccionado = nivel.value;

            Array.from(grado.options).forEach(function (opcion) {

                if (opcion.value === '') {

                    opcion.hidden = false;
                    opcion.disabled = false;

                    return;
                }

                const nivelGrado = opcion.dataset.nivel;

                const disponible =
                    nivelSeleccionado === '' ||
                    nivelGrado === nivelSeleccionado;

                opcion.hidden = !disponible;
                opcion.disabled = !disponible;

                if (!disponible && opcion.selected) {

                    grado.value = '';
                }

            });
        }

        nivel.addEventListener(
            'change',
            actualizarGrados
        );

        actualizarGrados();

    });

</script>

@endsection
