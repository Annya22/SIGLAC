@extends('layouts.app')

@section('title', 'Detalle de solicitud | SIGLAC')

@section('content')

<style>
    .detail-wrapper {
        max-width: 1150px;
    }

    .header-actions,
    .observation-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .summary-card,
    .section-card {
        margin-bottom: 22px;
    }

    .summary-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        flex-wrap: wrap;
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

    .status-badge {
        display: inline-block;
        padding: 7px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-search {
        background: #eff8ff;
        color: #175cd3;
    }

    .status-observed {
        background: #fffaeb;
        color: #b54708;
    }

    .status-attended {
        background: #ecfdf3;
        color: #027a48;
    }

    .status-not-found {
        background: #fef3f2;
        color: #b42318;
    }

    .section-title {
        margin: 0 0 18px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eaecf0;
        color: #17365d;
        font-size: 17px;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 30px;
    }

    .detail-grid-three {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px 30px;
    }

    .detail-item {
        min-width: 0;
    }

    .detail-label {
        display: block;
        margin-bottom: 5px;
        color: #667085;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .detail-value {
        color: #101828;
        font-size: 14px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .muted-value {
        color: #98a2b3;
        font-style: italic;
    }

    .info-box {
        padding: 14px 16px;
        border: 1px solid #eaecf0;
        border-radius: 8px;
        background: #f9fafb;
        font-size: 14px;
        line-height: 1.6;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .empty-box {
        padding: 20px;
        border: 1px dashed #d0d5dd;
        border-radius: 8px;
        text-align: center;
        color: #667085;
        background: #f9fafb;
        font-size: 14px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | DOCUMENTOS VINCULADOS
    |--------------------------------------------------------------------------
    */

    .document-list {
        display: grid;
        gap: 16px;
    }

    .document-item {
        padding: 18px;
        border: 1px solid #eaecf0;
        border-radius: 8px;
        background: #ffffff;
    }

    .document-title {
        margin-bottom: 8px;
        color: #17365d;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .document-meta {
        display: flex;
        gap: 8px 20px;
        flex-wrap: wrap;
        color: #475467;
        font-size: 13px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .document-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        flex-wrap: wrap;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #eaecf0;
    }

    .document-section-title {
        margin: 0;
        color: #17365d;
        font-size: 17px;
    }

    .document-count {
        display: inline-block;
        margin-left: 8px;
        padding: 4px 9px;
        border-radius: 15px;
        background: #eff8ff;
        color: #175cd3;
        font-size: 12px;
        font-weight: 700;
    }

    .document-section-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .document-location {
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid #d1e9ff;
        border-radius: 8px;
        background: #f5faff;
        color: #1849a9;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .document-linked,
    .document-inactive {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 700;
    }

    .document-linked {
        background: #ecfdf3;
        color: #027a48;
    }

    .document-inactive {
        background: #fffaeb;
        color: #b54708;
    }

    .document-audit {
        margin-top: 12px;
        color: #667085;
        font-size: 12px;
        line-height: 1.6;
    }

    .document-subtitle {
        margin: 18px 0 12px;
        color: #17365d;
        font-size: 14px;
        font-weight: 700;
    }

    .document-related-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
        margin-top: 14px;
        align-items: start;
    }

    .document-related-card {
        border: 1px solid #dce4ed;
        border-radius: 8px;
        overflow: hidden;
        background: #ffffff;
    }

    .document-related-title {
        padding: 12px 15px;
        background: #edf3fa;
        color: #17365d;
        font-size: 13px;
        font-weight: 700;
        border-bottom: 1px solid #dce4ed;
    }

    .document-related-body {
        padding: 12px 15px;
    }

    .document-related-row {
        display: grid;
        grid-template-columns: 105px minmax(0, 1fr);
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        color: #344054;
        font-size: 12px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .document-related-row:last-child {
        border-bottom: 0;
    }

    .document-related-label {
        color: #667085;
        font-weight: 600;
    }

    .document-warning-list {
        margin: 8px 0 0;
        padding-left: 20px;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIOS DE DESVINCULACIÓN
    |--------------------------------------------------------------------------
    */

    .unlink-details {
        margin-top: 18px;
        padding-top: 15px;
        border-top: 1px solid #eaecf0;
    }

    .unlink-summary {
        color: #b42318;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        width: fit-content;
    }

    .unlink-summary:hover {
        color: #912018;
    }

    .unlink-panel {
        margin-top: 14px;
        padding: 16px;
        border: 1px solid #fecdca;
        border-radius: 8px;
        background: #fef3f2;
    }

    .unlink-description {
        margin: 0 0 14px;
        color: #912018;
        font-size: 13px;
        line-height: 1.6;
    }

    .unlink-panel .observation-textarea {
        min-height: 85px;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIOS DE SEGUIMIENTO
    |--------------------------------------------------------------------------
    */

    .observation-description {
        margin: 0 0 18px;
        color: #667085;
        font-size: 13px;
        line-height: 1.6;
    }

    .observation-label {
        display: block;
        margin-bottom: 8px;
        color: #344054;
        font-size: 13px;
        font-weight: 600;
    }

    .observation-textarea {
        width: 100%;
        min-height: 120px;
        padding: 12px;
        border: 1px solid #d0d5dd;
        border-radius: 8px;
        background: #ffffff;
        color: #101828;
        font-family: inherit;
        font-size: 14px;
        line-height: 1.6;
        resize: vertical;
        box-sizing: border-box;
        outline: none;
    }

    .observation-textarea:focus,
    .state-select:focus {
        border-color: #17365d;
        box-shadow: 0 0 0 3px rgba(23, 54, 93, .08);
    }

    .observation-textarea.is-invalid,
    .state-select.is-invalid {
        border-color: #d92d20;
    }

    .observation-help {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 7px;
        color: #667085;
        font-size: 12px;
    }

    .observation-counter {
        font-weight: 600;
    }

    .observation-counter.limit-reached {
        color: #b42318;
    }

    .observation-error {
        margin-top: 8px;
        color: #b42318;
        font-size: 12px;
    }

    .observation-actions {
        margin-top: 18px;
    }

    .observation-notice {
        padding: 12px 14px;
        margin-top: 18px;
        border: 1px solid #b2ddff;
        border-radius: 8px;
        background: #eff8ff;
        color: #175cd3;
        font-size: 12px;
        line-height: 1.6;
    }

    /*
    |--------------------------------------------------------------------------
    | CAMBIO DE ESTADO
    |--------------------------------------------------------------------------
    */

    .state-current {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
        padding: 12px 15px;
        border: 1px solid #eaecf0;
        border-radius: 8px;
        background: #f9fafb;
        color: #344054;
        font-size: 13px;
    }

    .state-field {
        margin-bottom: 18px;
    }

    .state-select {
        width: 100%;
        max-width: 420px;
        min-height: 42px;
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

    /*
    |--------------------------------------------------------------------------
    | CIERRE Y REAPERTURA
    |--------------------------------------------------------------------------
    */

    .closure-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .closure-option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 15px;
        border: 1px solid #d0d5dd;
        border-radius: 8px;
        background: #ffffff;
        cursor: pointer;
        transition: border-color .15s, background .15s;
    }

    .closure-option:hover {
        border-color: #17365d;
        background: #f9fafb;
    }

    .closure-option:focus-within {
        border-color: #17365d;
        box-shadow: 0 0 0 3px rgba(23, 54, 93, .08);
    }

    .closure-option:has(input:checked) {
        border-color: #17365d;
        background: #eff8ff;
    }

    .closure-option input[type="radio"] {
        margin-top: 4px;
        flex-shrink: 0;
        accent-color: #17365d;
        cursor: pointer;
    }

    .closure-option-title {
        display: block;
        margin-bottom: 6px;
        color: #101828;
        font-size: 14px;
        font-weight: 700;
    }

    .closure-option-description {
        display: block;
        color: #667085;
        font-size: 12px;
        line-height: 1.6;
    }

    .closure-option-title.attended {
        color: #027a48;
    }

    .closure-option-title.not-found {
        color: #b42318;
    }

    .closure-warning {
        padding: 14px 16px;
        margin-top: 18px;
        border: 1px solid #fedf89;
        border-radius: 8px;
        background: #fffaeb;
        color: #93370d;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .closure-fieldset {
        min-width: 0;
        border: 0;
        padding: 0;
        margin: 0 0 18px;
    }

    /*
    |--------------------------------------------------------------------------
    | HISTORIAL DE ATENCIÓN
    |--------------------------------------------------------------------------
    */

    .timeline {
        position: relative;
        margin-left: 8px;
    }

    .timeline-item {
        position: relative;
        padding: 0 0 22px 28px;
        border-left: 2px solid #e4e7ec;
    }

    .timeline-item:last-child {
        padding-bottom: 0;
    }

    .timeline-dot {
        position: absolute;
        left: -7px;
        top: 2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #17365d;
    }

    .timeline-dot-closed,
    .timeline-dot-linked {
        background: #027a48;
    }

    .timeline-dot-not-found {
        background: #b42318;
    }

    .timeline-dot-reopened,
    .timeline-dot-reactivated {
        background: #175cd3;
    }

    .timeline-dot-unlinked {
        background: #b54708;
    }

    .timeline-title {
        margin-bottom: 5px;
        color: #101828;
        font-weight: 700;
        font-size: 14px;
    }

    .timeline-meta {
        margin-bottom: 6px;
        color: #667085;
        font-size: 12px;
    }

    .timeline-detail {
        color: #475467;
        font-size: 13px;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .timeline-observation {
        white-space: pre-wrap;
    }

    .audit-box {
        display: flex;
        gap: 25px;
        flex-wrap: wrap;
        color: #667085;
        font-size: 12px;
    }

    /*
    |--------------------------------------------------------------------------
    | DISEÑO RESPONSIVO
    |--------------------------------------------------------------------------
    */

    @media (max-width: 800px) {

        .detail-grid,
        .detail-grid-three,
        .closure-options,
        .document-related-grid {
            grid-template-columns: 1fr;
        }

        .state-select {
            max-width: 100%;
        }

        .document-section-header {
            align-items: flex-start;
        }

    }

    @media (max-width: 480px) {

        .document-item {
            padding: 12px;
        }

        .document-related-row {
            grid-template-columns: 90px minmax(0, 1fr);
        }

    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | ESTADOS Y PERMISOS
    |--------------------------------------------------------------------------
    */

    $estadosTexto = [
        'en_busqueda' => 'En búsqueda',
        'observada' => 'Observada',
        'atendida' => 'Atendida',
        'no_localizada' => 'No localizada',
    ];

    $estadoClase = match ($solicitud->estado) {
        'en_busqueda' => 'status-search',
        'observada' => 'status-observed',
        'atendida' => 'status-attended',
        'no_localizada' => 'status-not-found',
        default => '',
    };

    $estadoTexto = $estadosTexto[$solicitud->estado]
        ?? ucfirst($solicitud->estado);

    $desaprobadoTexto = match ($solicitud->declara_desaprobado) {
        'si' => 'Sí',
        'no' => 'No',
        default => 'No precisa',
    };

    $estadosAbiertos = [
        'en_busqueda',
        'observada',
    ];

    $estadosCerrados = [
        'atendida',
        'no_localizada',
    ];

    $solicitudAbierta = $solicitud->estaAbierta();

    $solicitudCerrada = $solicitud->estaCerrada();

    $usuario = auth()->user();

    $puedeEditar = $usuario->hasPermission(
        'solicitudes.editar'
    );

    $puedeCambiarEstado = $usuario->hasPermission(
        'solicitudes.cambiar_estado'
    );

    $puedeRegistrarObservacion = $usuario->hasPermission(
        'solicitudes.registrar_observacion'
    );

    $puedeVincularDocumentos = $usuario->hasPermission(
        'solicitudes.vincular_documentos'
    );

    $puedeGestionarVinculos =
        $puedeVincularDocumentos && $solicitudAbierta;

    $puedeConsultarCertificados =
        $usuario->hasPermission('solicitudes.ver')
        && $usuario->hasPermission('certificados.ver');

    $puedeGestionarCertificados =
        $puedeConsultarCertificados
        && $puedeGestionarVinculos
        && $solicitud->fecha_cierre === null;

    $estadosPermitidos = match ($solicitud->estado) {
        'en_busqueda' => [
            'observada' => 'Observada',
        ],
        'observada' => [
            'en_busqueda' => 'En búsqueda',
        ],
        default => [],
    };

    /*
    |--------------------------------------------------------------------------
    | PERIODO DECLARADO
    |--------------------------------------------------------------------------
    */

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

    /*
    |--------------------------------------------------------------------------
    | FUNCIONES DE PRESENTACIÓN
    |--------------------------------------------------------------------------
    */

    $formatearEstudiante = function ($estudiante) {

        if (!$estudiante) {
            return null;
        }

        return trim(
            implode(' ', array_filter([
                $estudiante->apellido_paterno,
                $estudiante->apellido_materno,
                $estudiante->nombres,
            ]))
        ) ?: null;

    };

    $formatearResultado = function ($resultado) {

        $resultado = trim((string) $resultado);

        return $resultado !== ''
            ? ucfirst(str_replace('_', ' ', $resultado))
            : 'No precisado';

    };

    $claseResultadoAcademico = function ($resultado) {

        return match (
            mb_strtolower(trim((string) $resultado))
        ) {
            'aprobado', 'aprobada' => 'status-attended',
            'desaprobado', 'desaprobada' => 'status-not-found',
            'pendiente' => 'status-observed',
            default => '',
        };

    };

    /*
    |--------------------------------------------------------------------------
    | DATOS DEL SOLICITANTE
    |--------------------------------------------------------------------------
    */

    $nombreSolicitante = trim(
        implode(' ', array_filter([
            $solicitud->nombres_solicitante,
            $solicitud->apellidos_solicitante,
        ]))
    );

    $documentoSolicitante = $solicitud->numero_documento
        ? trim(
            ($solicitud->tipo_documento ?: 'Documento')
            . ' '
            . $solicitud->numero_documento
        )
        : null;

    $nombreEstudiante = $formatearEstudiante(
        $solicitud->estudiante
    );

    $datosSolicitante = [
        'Nombres y apellidos' => $nombreSolicitante,
        'Documento' => $documentoSolicitante,
        'Celular' => $solicitud->celular,
        'Correo electrónico' => $solicitud->correo,
    ];

    $datosDeclarados = [
        'Estudiante declarado' =>
            $solicitud->nombres_estudiante_declarados,

        'Institución declarada' =>
            $solicitud->institucion_declarada,

        'Nivel declarado' =>
            $solicitud->nivel_declarado,

        'Periodo declarado' =>
            $periodoDeclarado,

        '¿Declaró cursos desaprobados?' =>
            $desaprobadoTexto,
    ];

    $datosIdentificados = [
        'Estudiante identificado' =>
            $nombreEstudiante,

        'Institución identificada' =>
            $solicitud->institucionEducativa?->nombre,

        'Nivel identificado' =>
            $solicitud->nivel?->nombre,
    ];

    /*
    |--------------------------------------------------------------------------
    | SECCIONES DE DOCUMENTOS VINCULADOS
    |--------------------------------------------------------------------------
    */

    $gruposDocumentos = [

        [
            'tipo' => 'acta',

            'id' => 'actas-vinculadas',

            'titulo' => 'Actas vinculadas',

            'descripcion' =>
                'Documentos históricos asociados a la solicitud durante el proceso de búsqueda y atención documental.',

            'registros' => $solicitud->solicitudActas,

            'ruta_busqueda' => 'solicitudes.actas.buscar',

            'ruta_desvinculacion' =>
                'solicitudes.actas.desvincular',

            'parametro' => 'solicitudActa',

            'boton' => 'Buscar y vincular actas',

            'vacio' =>
                'Todavía no se han vinculado actas a esta solicitud.',
        ],

        [
            'tipo' => 'subsanacion',

            'id' => 'subsanaciones-vinculadas',

            'titulo' => 'Subsanaciones vinculadas',

            'descripcion' =>
                'Subsanaciones académicas localizadas y asociadas a la solicitud, junto con el curso desaprobado, el acta original y el documento de subsanación.',

            'registros' => $solicitud->solicitudSubsanaciones,

            'ruta_busqueda' =>
                'solicitudes.subsanaciones.buscar',

            'ruta_desvinculacion' =>
                'solicitudes.subsanaciones.desvincular',

            'parametro' => 'solicitudSubsanacion',

            'boton' => 'Buscar y vincular subsanaciones',

            'vacio' =>
                'Todavía no se han vinculado subsanaciones a esta solicitud.',
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | SECCIONES DE INFORMACIÓN GENERAL
    |--------------------------------------------------------------------------
    */

    $seccionesInformacion = [

        [
            'titulo' => '1. Datos del solicitante',
            'datos' => $datosSolicitante,
            'clase' => 'detail-grid',
            'vacio' => 'No registrado',
        ],

        [
            'titulo' => '2. Información declarada para la búsqueda',
            'datos' => $datosDeclarados,
            'clase' => 'detail-grid',
            'vacio' => 'No precisado',
        ],

        [
            'titulo' => '3. Registros identificados en SIGLAC',
            'datos' => $datosIdentificados,
            'clase' => 'detail-grid-three',
            'vacio' => 'Todavía sin identificar',
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | ETIQUETAS DE EVENTOS DOCUMENTALES
    |--------------------------------------------------------------------------
    */

    $eventosDocumentales = [

        'vinculacion_acta' => [
            'Vinculación de acta histórica',
            'timeline-dot-linked',
            'Documento vinculado:',
        ],

        'reactivacion_acta' => [
            'Reactivación de vinculación de acta',
            'timeline-dot-reactivated',
            'Vinculación recuperada:',
        ],

        'desvinculacion_acta' => [
            'Desvinculación de acta histórica',
            'timeline-dot-unlinked',
            'Documento desvinculado:',
        ],

        'vinculacion_subsanacion' => [
            'Vinculación de subsanación',
            'timeline-dot-linked',
            'Subsanación vinculada:',
        ],

        'reactivacion_subsanacion' => [
            'Reactivación de vinculación de subsanación',
            'timeline-dot-reactivated',
            'Vinculación recuperada:',
        ],

        'desvinculacion_subsanacion' => [
            'Desvinculación de subsanación',
            'timeline-dot-unlinked',
            'Subsanación desvinculada:',
        ],

    ];

@endphp
<div class="detail-wrapper">

    {{-- ENCABEZADO --}}

    <div class="page-header">

        <div>
            <h2>Detalle de solicitud</h2>

            <p>
                Consulte la información registrada y el seguimiento
                documental de la solicitud.
            </p>
        </div>

        <div class="header-actions">

            @if ($puedeEditar && $solicitudAbierta)

                <a
                    href="{{ route('solicitudes.edit', $solicitud) }}"
                    class="btn btn-primary"
                >
                    Editar
                </a>

            @endif

            <a
                href="{{ route('solicitudes.index') }}"
                class="btn btn-secondary"
            >
                Volver
            </a>

        </div>

    </div>

    {{-- RESUMEN DE SOLICITUD --}}

    <div class="card summary-card">

        <div class="summary-top">

            <div>

                <h3 class="request-code">
                    {{ $solicitud->codigo }}
                </h3>

                <div class="request-date">

                    Ingresada el

                    {{ $solicitud->fecha_ingreso?->format('d/m/Y H:i')
                        ?? 'Sin fecha registrada' }}

                </div>

            </div>

            <span class="status-badge {{ $estadoClase }}">
                {{ $estadoTexto }}
            </span>

        </div>

    </div>

    {{-- CAMBIO DE ESTADO --}}

    @if ($puedeCambiarEstado)

        <div class="card section-card">

            <h3 class="section-title">
                Cambiar estado de solicitud
            </h3>

            @if ($solicitudAbierta)

                <p class="observation-description">
                    Actualice el estado de la solicitud de acuerdo
                    con el avance de la búsqueda y atención documental.
                </p>

                <div class="state-current">

                    <strong>Estado actual:</strong>

                    <span class="status-badge {{ $estadoClase }}">
                        {{ $estadoTexto }}
                    </span>

                </div>

                <form
                    method="POST"
                    action="{{ route('solicitudes.cambiar-estado', $solicitud) }}"
                    id="state-change-form"
                >

                    @csrf
                    @method('PATCH')

                    <div class="state-field">

                        <label
                            for="nuevo_estado"
                            class="observation-label"
                        >
                            Nuevo estado *
                        </label>

                        <select
                            name="estado"
                            id="nuevo_estado"
                            class="state-select @error('estado') is-invalid @enderror"
                            required
                            @error('estado')
                                aria-invalid="true"
                            @enderror
                        >

                            <option value="">
                                Seleccione un estado
                            </option>

                            @foreach ($estadosPermitidos as $valor => $nombre)

                                <option
                                    value="{{ $valor }}"
                                    @selected(old('estado') === $valor)
                                >
                                    {{ $nombre }}
                                </option>

                            @endforeach

                        </select>

                        @error('estado')
                            <div class="observation-error">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="state-field">

                        <label
                            for="motivo"
                            class="observation-label"
                        >
                            Motivo del cambio de estado *
                        </label>

                        <textarea
                            name="motivo"
                            id="motivo"
                            class="observation-textarea @error('motivo') is-invalid @enderror"
                            rows="4"
                            maxlength="2000"
                            required
                            aria-describedby="state-help state-counter"
                            @error('motivo')
                                aria-invalid="true"
                            @enderror
                            placeholder="Explique el motivo por el cual se modifica el estado de la solicitud..."
                        >{{ is_string(old('motivo')) ? old('motivo') : '' }}</textarea>

                        <div class="observation-help">

                            <span id="state-help">
                                Máximo 2000 caracteres.
                            </span>

                            <span
                                id="state-counter"
                                class="observation-counter"
                            >
                                0 / 2000
                            </span>

                        </div>

                        @error('motivo')
                            <div class="observation-error">
                                {{ $message }}
                            </div>
                        @enderror

                    </div>

                    <div class="observation-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Actualizar estado
                        </button>

                    </div>

                    <div class="observation-notice">

                        <strong>Importante:</strong>

                        El cambio de estado quedará registrado
                        en el historial de atención junto con
                        el estado anterior, el nuevo estado,
                        el motivo, la fecha y el usuario responsable.

                        <div style="margin-top: 8px;">

                            @if ($solicitud->estado === 'en_busqueda')

                                Seleccione Observada cuando existan
                                inconsistencias o se requiera
                                información adicional para continuar
                                la búsqueda.

                            @elseif ($solicitud->estado === 'observada')

                                Seleccione En búsqueda cuando se
                                hayan resuelto las observaciones
                                y pueda continuar la atención.

                            @endif

                        </div>

                    </div>

                </form>

            @else

                <div class="empty-box">

                    @if ($solicitudCerrada)

                        Esta solicitud se encuentra cerrada.
                        Debe reabrirla antes de modificar su estado.

                    @else

                        El estado actual no permite realizar
                        esta operación.

                    @endif

                </div>

            @endif

        </div>

    @endif

    {{--
    |--------------------------------------------------------------------------
    | INFORMACIÓN GENERAL DE LA SOLICITUD
    |--------------------------------------------------------------------------
    --}}

    @foreach ($seccionesInformacion as $seccion)

        <div class="card section-card">

            <h3 class="section-title">
                {{ $seccion['titulo'] }}
            </h3>

            <div class="{{ $seccion['clase'] }}">

                @foreach ($seccion['datos'] as $etiqueta => $valor)

                    <div class="detail-item">

                        <span class="detail-label">
                            {{ $etiqueta }}
                        </span>

                        <div class="detail-value">

                            @if ($valor !== null && $valor !== '')

                                {{ $valor }}

                            @else

                                <span class="muted-value">
                                    {{ $seccion['vacio'] }}
                                </span>

                            @endif

                        </div>

                    </div>

                @endforeach

            </div>

        </div>

    @endforeach

    {{-- OBSERVACIONES GENERALES --}}

    <div class="card section-card">

        <h3 class="section-title">
            4. Observaciones generales
        </h3>

        @if ($solicitud->observaciones)

            <div class="info-box">
                {{ $solicitud->observaciones }}
            </div>

        @else

            <div class="empty-box">
                No se registraron observaciones iniciales.
            </div>

        @endif

    </div>

    {{-- RESULTADO DE ATENCIÓN --}}

    @if ($solicitud->respuesta || $solicitud->fecha_cierre)

        <div class="card section-card">

            <h3 class="section-title">
                5. Resultado de atención
            </h3>

            <div class="detail-grid">

                <div class="detail-item">

                    <span class="detail-label">
                        Fecha de cierre
                    </span>

                    <div class="detail-value">

                        {{ $solicitud->fecha_cierre?->format('d/m/Y H:i')
                            ?? 'No registrada' }}

                    </div>

                </div>

                <div class="detail-item">

                    <span class="detail-label">
                        Estado de cierre
                    </span>

                    <div class="detail-value">

                        <span class="status-badge {{ $estadoClase }}">
                            {{ $estadoTexto }}
                        </span>

                    </div>

                </div>

            </div>

            <div style="margin-top: 18px;">

                <span class="detail-label">
                    Respuesta o conclusión
                </span>

                <div class="info-box">

                    {{ $solicitud->respuesta
                        ?: 'Sin respuesta registrada.' }}

                </div>

            </div>

        </div>

    @endif

    {{--
    |--------------------------------------------------------------------------
    | MÓDULOS 7.21 Y 7.22
    | ACTAS HISTÓRICAS Y SUBSANACIONES VINCULADAS
    |--------------------------------------------------------------------------
    --}}

    @foreach ($gruposDocumentos as $grupo)

        @php

            $esActa = $grupo['tipo'] === 'acta';

            $cantidadDocumentos = $grupo['registros']->count();

            $tipoDocumentoTexto = $esActa
                ? 'acta'
                : 'subsanación';

            $errorDesvinculacion =
                old('tipo_vinculo') === $grupo['tipo']
                && $errors->has('motivo_desvinculacion');

        @endphp

        <div
            class="card section-card"
            id="{{ $grupo['id'] }}"
        >

            {{-- ENCABEZADO DE DOCUMENTOS --}}

            <div class="document-section-header">

                <h3 class="document-section-title">

                    {{ $grupo['titulo'] }}

                    <span class="document-count">
                        {{ $cantidadDocumentos }}
                    </span>

                </h3>

                @if ($puedeGestionarVinculos)

                    <div class="document-section-actions">

                        <a
                            href="{{ route($grupo['ruta_busqueda'], $solicitud) }}"
                            class="btn btn-primary"
                        >
                            {{ $grupo['boton'] }}
                        </a>

                    </div>

                @endif

            </div>

            <p class="observation-description">

                {{ $grupo['descripcion'] }}

                Las vinculaciones permiten mantener la trazabilidad
                de los documentos localizados durante la atención.

            </p>

            {{-- RESTRICCIÓN POR ESTADO --}}

            @if ($puedeVincularDocumentos && !$solicitudAbierta)

                <div
                    class="observation-notice"
                    style="margin-top: 0; margin-bottom: 18px;"
                >

                    @if ($solicitudCerrada)

                        La solicitud está cerrada.

                        Los documentos vinculados permanecen
                        disponibles para consulta, pero deberá
                        reabrirla para modificar sus asociaciones.

                    @else

                        El estado actual de la solicitud no permite
                        modificar las vinculaciones documentales.

                    @endif

                </div>

            @endif

            {{-- ERROR GENERAL DE DESVINCULACIÓN --}}

            @if ($errorDesvinculacion)

                <div
                    class="closure-warning"
                    style="margin-top: 0; margin-bottom: 18px;"
                    role="alert"
                >
                    {{ $errors->first('motivo_desvinculacion') }}
                </div>

            @endif

            <div class="document-list">

                @forelse ($grupo['registros'] as $vinculo)

                    @php

                        /*
                        |--------------------------------------------------------------------------
                        | IDENTIFICADORES INDEPENDIENTES
                        |--------------------------------------------------------------------------
                        */

                        $identificadorFormulario =
                            $grupo['tipo'] . '-' . $vinculo->id;

                        $formularioId =
                            'unlink-form-' . $identificadorFormulario;

                        $campoMotivoId =
                            'motivo-desvinculacion-' . $identificadorFormulario;

                        $contadorId =
                            'unlink-counter-' . $identificadorFormulario;

                        $ayudaId =
                            'unlink-help-' . $identificadorFormulario;

                        /*
                        |--------------------------------------------------------------------------
                        | RECUPERACIÓN DE DATOS TRAS ERROR DE VALIDACIÓN
                        |--------------------------------------------------------------------------
                        */

                        $recuperarMotivo =
                            old('tipo_vinculo') === $grupo['tipo']
                            && is_scalar(old('vinculo_id'))
                            && (string) old('vinculo_id')
                                === (string) $vinculo->id;

                        $motivoAnterior = $recuperarMotivo
                            ? old('motivo_desvinculacion', '')
                            : '';

                        $motivoAnterior = is_string($motivoAnterior)
                            ? $motivoAnterior
                            : '';

                        $errorFormulario =
                            $recuperarMotivo
                            && $errors->has('motivo_desvinculacion');

                    @endphp

                    <article class="document-item">

                        {{--
                        |--------------------------------------------------------------------------
                        | INFORMACIÓN DEL ACTA HISTÓRICA
                        |--------------------------------------------------------------------------
                        --}}

                        @if ($esActa)

                            @php

                                $acta = $vinculo->acta;

                                $ubicacionActa = $acta?->ubicacion;

                            @endphp

                            @if ($acta)

                                <div class="document-section-header">

                                    <div>

                                        <div class="document-title">

                                            {{ $acta->tipoActa?->nombre
                                                ?? 'Acta histórica' }}

                                            @if ($acta->numero_acta)

                                                — {{ $acta->numero_acta }}

                                            @endif

                                        </div>

                                        <div class="document-meta">

                                            <span>
                                                ID del acta: #{{ $acta->id }}
                                            </span>

                                            <span>
                                                ID del vínculo: #{{ $vinculo->id }}
                                            </span>

                                        </div>

                                    </div>

                                    <div>

                                        <span class="document-linked">
                                            Vinculada
                                        </span>

                                        @if (!$acta->activo)

                                            <span class="document-inactive">
                                                Acta inactiva
                                            </span>

                                        @endif

                                    </div>

                                </div>

                                @php

                                    $datosActa = [

                                        'Año' =>
                                            $acta->anio ?? 'No precisado',

                                        'Institución' =>
                                            $acta->institucionEducativa?->nombre
                                                ?? 'No precisada',

                                        'Nivel' =>
                                            $acta->nivel?->nombre
                                                ?? 'No precisado',

                                        'Grado' =>
                                            $acta->grado?->nombre
                                                ?? 'No precisado',

                                        'Sección' =>
                                            $acta->seccion ?: 'No precisada',

                                        'Fecha del acta' =>
                                            $acta->fecha_acta?->format('d/m/Y')
                                                ?? 'No registrada',
                                    ];

                                @endphp

                                <div class="document-meta">

                                    @foreach ($datosActa as $etiqueta => $valor)

                                        <span>

                                            <strong>{{ $etiqueta }}:</strong>

                                            {{ $valor }}

                                        </span>

                                    @endforeach

                                </div>

                                {{-- UBICACIÓN FÍSICA DEL ACTA --}}

                                <div class="document-location">

                                    <strong>Ubicación física:</strong>

                                    {{ $ubicacionActa?->codigo_ubicacion
                                        ?? 'Por verificar' }}

                                    @if ($ubicacionActa?->descripcion)

                                        <div style="margin-top: 5px;">

                                            {{ $ubicacionActa->descripcion }}

                                        </div>

                                    @endif

                                    @if ($ubicacionActa && !$ubicacionActa->activo)

                                        <div style="margin-top: 5px;">

                                            Advertencia: ubicación inactiva.

                                        </div>

                                    @endif

                                </div>

                                @if (!$acta->activo)

                                    <div class="closure-warning">

                                        El documento histórico se
                                        encuentra inactivo en el
                                        catálogo de actas.

                                        Su vinculación se conserva
                                        para mantener la trazabilidad
                                        de la solicitud.

                                    </div>

                                @endif

                            @else

                                <div class="document-title">

                                    Acta histórica #{{ $vinculo->acta_id }}

                                </div>

                                <div class="closure-warning">

                                    No se pudo recuperar la información
                                    del documento asociado.

                                </div>

                            @endif

                        {{--
                        |--------------------------------------------------------------------------
                        | INFORMACIÓN DE LA SUBSANACIÓN
                        |--------------------------------------------------------------------------
                        --}}

                        @else

                            @php

                                $subsanacion = $vinculo->subsanacion;

                                $curso = $subsanacion?->cursoDesaprobado;

                                $actaEstudiante = $curso?->actaEstudiante;

                                $estudianteSubsanacion =
                                    $actaEstudiante?->estudiante;

                                $asignatura = $curso?->asignatura;

                                $actaOriginal = $actaEstudiante?->acta;

                                $actaSubsanacion =
                                    $subsanacion?->actaSubsanacion;

                                $ubicacionSubsanacion =
                                    $actaSubsanacion?->ubicacion;

                                $nombreSubsanacion =
                                    $formatearEstudiante(
                                        $estudianteSubsanacion
                                    );

                            @endphp

                            @if ($subsanacion)

                                <div class="document-section-header">

                                    <div>

                                        <div class="document-title">

                                            Subsanación —

                                            {{ $asignatura?->nombre
                                                ?? 'Asignatura no identificada' }}

                                        </div>

                                        <div class="document-meta">

                                            <span>
                                                ID de subsanación:
                                                #{{ $subsanacion->id }}
                                            </span>

                                            <span>
                                                ID del vínculo:
                                                #{{ $vinculo->id }}
                                            </span>

                                        </div>

                                    </div>

                                    <div>

                                        <span class="document-linked">
                                            Vinculada
                                        </span>

                                        <span
                                            class="status-badge {{ $claseResultadoAcademico($subsanacion->resultado) }}"
                                        >

                                            {{ $formatearResultado(
                                                $subsanacion->resultado
                                            ) }}

                                        </span>

                                        @if (!$subsanacion->activo)

                                            <span class="document-inactive">
                                                Subsanación inactiva
                                            </span>

                                        @endif

                                    </div>

                                </div>

                                {{-- DATOS ACADÉMICOS --}}

                                @php

                                    $datosAcademicos = [

                                        'Estudiante' =>
                                            $nombreSubsanacion
                                                ?? 'No identificado',

                                        'Documento de identidad' =>
                                            $estudianteSubsanacion?->numero_documento
                                                ?: 'No registrado',

                                        'Asignatura desaprobada' =>
                                            $asignatura?->nombre
                                                ?? 'No precisada',

                                        'Fecha de subsanación' =>
                                            $subsanacion->fecha_subsanacion?->format('d/m/Y')
                                                ?? 'No precisada',

                                        'Calificación' =>
                                            $subsanacion->calificacion
                                                ?? 'No registrada',

                                        'Resultado académico' =>
                                            $formatearResultado(
                                                $subsanacion->resultado
                                            ),

                                    ];

                                @endphp

                                <h4 class="document-subtitle">
                                    Información académica
                                </h4>

                                <div class="detail-grid-three">

                                    @foreach ($datosAcademicos as $etiqueta => $valor)

                                        <div class="detail-item">

                                            <span class="detail-label">
                                                {{ $etiqueta }}
                                            </span>

                                            <div class="detail-value">
                                                {{ $valor }}
                                            </div>

                                        </div>

                                    @endforeach

                                </div>

                                {{--
                                |--------------------------------------------------------------------------
                                | ACTA ORIGINAL Y ACTA DE SUBSANACIÓN
                                |--------------------------------------------------------------------------
                                --}}

                                @php

                                    $documentosRelacionados = [

                                        [
                                            'titulo' =>
                                                'Acta académica original',

                                            'acta' =>
                                                $actaOriginal,
                                        ],

                                        [
                                            'titulo' =>
                                                'Acta de subsanación',

                                            'acta' =>
                                                $actaSubsanacion,
                                        ],

                                    ];

                                @endphp

                                <h4 class="document-subtitle">
                                    Documentos relacionados
                                </h4>

                                <div class="document-related-grid">

                                    @foreach ($documentosRelacionados as $documentoRelacionado)

                                        @php

                                            $documento = $documentoRelacionado['acta'];

                                        @endphp

                                        <div class="document-related-card">

                                            <div class="document-related-title">

                                                {{ $documentoRelacionado['titulo'] }}

                                            </div>

                                            <div class="document-related-body">

                                                @if ($documento)

                                                    @php

                                                        $datosDocumento = [

                                                            'ID de acta' =>
                                                                $documento->id,

                                                            'Número' =>
                                                                $documento->numero_acta
                                                                    ?: 'Sin número',

                                                            'Tipo de acta' =>
                                                                $documento->tipoActa?->nombre
                                                                    ?? 'No precisado',

                                                            'Institución' =>
                                                                $documento->institucionEducativa?->nombre
                                                                    ?? 'No precisada',

                                                            'Nivel' =>
                                                                $documento->nivel?->nombre
                                                                    ?? 'No precisado',

                                                            'Grado' =>
                                                                $documento->grado?->nombre
                                                                    ?? 'No precisado',

                                                            'Año' =>
                                                                $documento->anio
                                                                    ?? 'No precisado',

                                                            'Sección' =>
                                                                $documento->seccion
                                                                    ?: 'No precisada',

                                                            'Fecha' =>
                                                                $documento->fecha_acta?->format('d/m/Y')
                                                                    ?? 'No registrada',

                                                            'Ubicación' =>
                                                                $documento->ubicacion?->codigo_ubicacion
                                                                    ?? 'Por verificar',

                                                        ];

                                                    @endphp

                                                    @foreach ($datosDocumento as $etiqueta => $valor)

                                                        <div class="document-related-row">

                                                            <span class="document-related-label">
                                                                {{ $etiqueta }}
                                                            </span>

                                                            <span>
                                                                {{ $valor }}
                                                            </span>

                                                        </div>

                                                    @endforeach

                                                    <div class="document-related-row">

                                                        <span class="document-related-label">
                                                            Estado
                                                        </span>

                                                        <span>

                                                            @if ($documento->activo)

                                                                <span class="document-linked">
                                                                    Activo
                                                                </span>

                                                            @else

                                                                <span class="document-inactive">
                                                                    Inactivo
                                                                </span>

                                                            @endif

                                                        </span>

                                                    </div>

                                                @else

                                                    <div class="empty-box">

                                                        No se dispone
                                                        del acta asociada.

                                                    </div>

                                                @endif

                                            </div>

                                        </div>

                                    @endforeach

                                </div>
                                {{--
                                |--------------------------------------------------------------------------
                                | UBICACIÓN FÍSICA DEL ACTA DE SUBSANACIÓN
                                |--------------------------------------------------------------------------
                                --}}

                                <div class="document-location">

                                    <strong>

                                        Ubicación física del acta
                                        de subsanación:

                                    </strong>

                                    <div style="margin-top: 5px;">

                                        {{ $ubicacionSubsanacion?->codigo_ubicacion
                                            ?? 'No se dispone de una ubicación física registrada.' }}

                                    </div>

                                    @if ($ubicacionSubsanacion?->descripcion)

                                        <div style="margin-top: 5px;">

                                            {{ $ubicacionSubsanacion->descripcion }}

                                        </div>

                                    @endif

                                    @if (
                                        $ubicacionSubsanacion
                                        && !$ubicacionSubsanacion->activo
                                    )

                                        <div style="margin-top: 5px;">

                                            Advertencia: ubicación inactiva.

                                        </div>

                                    @endif

                                </div>

                                {{-- OBSERVACIONES ACADÉMICAS --}}

                                @php

                                    $observacionesAcademicas = [

                                        'Observación del curso desaprobado' =>
                                            $curso?->observacion,

                                        'Observación de la subsanación' =>
                                            $subsanacion->observacion,

                                    ];

                                @endphp

                                @foreach ($observacionesAcademicas as $etiqueta => $observacionAcademica)

                                    @if (
                                        $observacionAcademica !== null
                                        && $observacionAcademica !== ''
                                    )

                                        <div style="margin-top: 14px;">

                                            <span class="detail-label">
                                                {{ $etiqueta }}
                                            </span>

                                            <div class="info-box">
                                                {{ $observacionAcademica }}
                                            </div>

                                        </div>

                                    @endif

                                @endforeach

                                {{--
                                |--------------------------------------------------------------------------
                                | ADVERTENCIAS SOBRE REGISTROS RELACIONADOS
                                |--------------------------------------------------------------------------
                                --}}

                                @php

                                    $advertencias = [];

                                    if (!$subsanacion->activo) {

                                        $advertencias[] =
                                            'La subsanación se encuentra inactiva.';

                                    }

                                    if (!$curso) {

                                        $advertencias[] =
                                            'No se encontró el curso desaprobado asociado.';

                                    } elseif (!$curso->activo) {

                                        $advertencias[] =
                                            'El curso desaprobado se encuentra inactivo.';

                                    }

                                    if (!$actaEstudiante) {

                                        $advertencias[] =
                                            'No se encontró la asociación entre el estudiante y el acta original.';

                                    } elseif (!$actaEstudiante->activo) {

                                        $advertencias[] =
                                            'La asociación entre estudiante y acta original está inactiva.';

                                    }

                                    if (!$estudianteSubsanacion) {

                                        $advertencias[] =
                                            'No se encontró el estudiante asociado.';

                                    } elseif (!$estudianteSubsanacion->activo) {

                                        $advertencias[] =
                                            'El estudiante asociado se encuentra inactivo.';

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
                                            'El acta académica original se encuentra inactiva.';

                                    }

                                    if (!$actaSubsanacion) {

                                        $advertencias[] =
                                            'No se encontró el acta de subsanación asociada.';

                                    } elseif (!$actaSubsanacion->activo) {

                                        $advertencias[] =
                                            'El acta de subsanación se encuentra inactiva.';

                                    }

                                    if (
                                        $solicitud->estudiante_id !== null
                                        && $estudianteSubsanacion !== null
                                        && (string) $solicitud->estudiante_id
                                            !== (string) $estudianteSubsanacion->id
                                    ) {

                                        $advertencias[] =
                                            'El estudiante de la subsanación no coincide con el estudiante identificado en la solicitud.';

                                    }

                                @endphp

                                @if (!empty($advertencias))

                                    <div class="closure-warning">

                                        <strong>
                                            Advertencias documentales:
                                        </strong>

                                        <ul class="document-warning-list">

                                            @foreach ($advertencias as $advertencia)

                                                <li>{{ $advertencia }}</li>

                                            @endforeach

                                        </ul>

                                        <div style="margin-top: 8px;">

                                            Revise la información
                                            antes de utilizar estos
                                            documentos para concluir
                                            la atención.

                                            La vinculación se conserva
                                            para mantener la trazabilidad.

                                        </div>

                                    </div>

                                @endif

                            @else

                                <div class="document-title">

                                    Subsanación #{{ $vinculo->subsanacion_id }}

                                </div>

                                <div class="closure-warning">

                                    No se pudo recuperar la información
                                    de la subsanación asociada.

                                </div>

                            @endif

                        @endif

                        {{--
                        |--------------------------------------------------------------------------
                        | OBSERVACIONES DEL VÍNCULO
                        |--------------------------------------------------------------------------
                        --}}

                        @if (
                            $vinculo->observaciones !== null
                            && $vinculo->observaciones !== ''
                        )

                            <div style="margin-top: 14px;">

                                <span class="detail-label">
                                    Observaciones de vinculación
                                </span>

                                <div class="info-box">
                                    {{ $vinculo->observaciones }}
                                </div>

                            </div>

                        @endif

                        {{-- AUDITORÍA DEL VÍNCULO --}}

                        <div class="document-audit">

                            <strong>Vinculación inicial:</strong>

                            {{ $vinculo->created_at?->format('d/m/Y H:i')
                                ?? 'No registrada' }}

                            @if (
                                $vinculo->updated_at
                                && $vinculo->created_at
                                && $vinculo->updated_at->gt($vinculo->created_at)
                            )

                                <div>

                                    <strong>Última actualización:</strong>

                                    {{ $vinculo->updated_at->format('d/m/Y H:i') }}

                                </div>

                            @endif

                        </div>

                        {{--
                        |--------------------------------------------------------------------------
                        | FORMULARIO REUTILIZABLE DE DESVINCULACIÓN
                        |--------------------------------------------------------------------------
                        --}}

                        @if ($puedeGestionarVinculos)

                            <details
                                class="unlink-details"
                                @if ($errorFormulario)
                                    open
                                @endif
                            >

                                <summary class="unlink-summary">

                                    Desvincular {{ $tipoDocumentoTexto }}

                                </summary>

                                <div class="unlink-panel">

                                    <p class="unlink-description">

                                        <strong>Importante:</strong>

                                        Esta operación desactivará
                                        únicamente la vinculación
                                        de este registro con la solicitud.

                                        El documento original, su información
                                        académica y ubicación física
                                        permanecerán en SIGLAC.

                                    </p>

                                    <form
                                        method="POST"
                                        action="{{ route(
                                            $grupo['ruta_desvinculacion'],
                                            [
                                                'solicitud' => $solicitud,
                                                $grupo['parametro'] => $vinculo,
                                            ]
                                        ) }}"
                                        id="{{ $formularioId }}"
                                        data-unlink-form
                                        data-tipo-documento="{{ $tipoDocumentoTexto }}"
                                        data-campo-id="{{ $campoMotivoId }}"
                                        data-contador-id="{{ $contadorId }}"
                                    >

                                        @csrf
                                        @method('PATCH')

                                        <input
                                            type="hidden"
                                            name="tipo_vinculo"
                                            value="{{ $grupo['tipo'] }}"
                                        >

                                        <input
                                            type="hidden"
                                            name="vinculo_id"
                                            value="{{ $vinculo->id }}"
                                        >

                                        <label
                                            for="{{ $campoMotivoId }}"
                                            class="observation-label"
                                        >

                                            Motivo de desvinculación
                                            (opcional)

                                        </label>

                                        <textarea
                                            name="motivo_desvinculacion"
                                            id="{{ $campoMotivoId }}"
                                            class="observation-textarea {{ $errorFormulario ? 'is-invalid' : '' }}"
                                            rows="3"
                                            maxlength="2000"
                                            aria-describedby="{{ $ayudaId }} {{ $contadorId }}"
                                            placeholder="Indique por qué este registro ya no debe estar asociado a la solicitud..."
                                            @if ($errorFormulario)
                                                aria-invalid="true"
                                            @endif
                                        >{{ $motivoAnterior }}</textarea>

                                        <div class="observation-help">

                                            <span id="{{ $ayudaId }}">

                                                Máximo 2000 caracteres.

                                            </span>

                                            <span
                                                id="{{ $contadorId }}"
                                                class="observation-counter"
                                            >
                                                0 / 2000
                                            </span>

                                        </div>

                                        @if ($errorFormulario)

                                            <div class="observation-error">

                                                {{ $errors->first('motivo_desvinculacion') }}

                                            </div>

                                        @endif

                                        <div class="observation-actions">

                                            <button
                                                type="submit"
                                                class="btn btn-danger"
                                            >

                                                Confirmar desvinculación

                                            </button>

                                            <button
                                                type="button"
                                                class="btn btn-secondary"
                                                data-cancel-unlink
                                            >

                                                Cancelar

                                            </button>

                                        </div>

                                    </form>

                                </div>

                            </details>

                        @endif

                    </article>

                @empty

                    <div class="empty-box">

                        {{ $grupo['vacio'] }}

                        @if ($puedeGestionarVinculos)

                            <div style="margin-top: 15px;">

                                <a
                                    href="{{ route($grupo['ruta_busqueda'], $solicitud) }}"
                                    class="btn btn-primary"
                                >
                                    {{ $grupo['boton'] }}
                                </a>

                            </div>

                        @endif

                    </div>

                @endforelse

            </div>

            @if ($cantidadDocumentos > 0)

                <div class="observation-notice">

                    <strong>Consideraciones:</strong>

                    Los documentos vinculados no modifican
                    automáticamente el estado de la solicitud.

                    Los vínculos desactivados pueden recuperarse
                    mediante la opción de búsqueda y vinculación,
                    siempre que la solicitud esté abierta y el
                    registro documental permanezca activo.

                    Todas estas operaciones quedan registradas
                    en el historial de atención.

                </div>

            @endif

        </div>

    @endforeach

    {{--
    |--------------------------------------------------------------------------
    | CERTIFICADOS HISTÓRICOS VINCULADOS
    |--------------------------------------------------------------------------
    --}}

    @if ($puedeConsultarCertificados)

        <div
            class="card section-card"
            id="certificados-vinculados"
        >

            <div class="document-section-header">

                <h3 class="document-section-title">

                    Certificados históricos vinculados

                </h3>

                <div class="document-section-actions">

                    <a
                        href="{{ route(
                            'solicitudes.certificados.index',
                            $solicitud
                        ) }}"
                        class="btn btn-primary"
                    >

                        @if ($puedeGestionarCertificados)

                            Buscar y vincular certificados

                        @else

                            Consultar certificados históricos

                        @endif

                    </a>

                    @if ($usuario->hasPermission('busquedas.ver'))

                        <a
                            href="{{ route(
                                'busqueda.index',
                                ['tipo' => 'certificados']
                            ) }}"
                            class="btn btn-secondary"
                        >

                            Búsqueda académica avanzada

                        </a>

                    @endif

                </div>

            </div>

            <p class="observation-description">

                Consulte los certificados históricos asociados
                a esta solicitud, su información académica,
                ubicación física y los documentos digitalizados
                disponibles, de acuerdo con los permisos asignados.

                Las vinculaciones permiten mantener la trazabilidad
                de los certificados localizados durante el proceso
                de búsqueda y atención documental.

            </p>

            @if ($puedeGestionarCertificados)

                <div class="document-location">

                    <strong>

                        Gestión documental habilitada:

                    </strong>

                    <div style="margin-top: 5px;">

                        Puede buscar, vincular, reactivar y
                        desvincular certificados históricos
                        relacionados con la atención de
                        esta solicitud.

                    </div>

                    <div style="margin-top: 8px;">

                        Utilice la opción Buscar y vincular
                        certificados para consultar los registros
                        asociados y localizar nuevos documentos.

                    </div>

                </div>

                <div class="observation-notice">

                    <strong>Consideraciones:</strong>

                    La vinculación de certificados históricos
                    no modifica automáticamente el estado
                    de la solicitud.

                    Los vínculos desactivados podrán recuperarse
                    siempre que la solicitud permanezca abierta
                    y se cumplan las condiciones de validación
                    del registro documental.

                    Las operaciones de vinculación, reactivación
                    y desvinculación quedarán registradas en
                    el historial de atención.

                </div>

            @else

                <div
                    class="observation-notice"
                    style="margin-top: 0;"
                >

                    <strong>Modo de consulta:</strong>

                    Los certificados históricos asociados
                    permanecen disponibles para consulta,
                    de acuerdo con los permisos asignados.

                    @if ($solicitudCerrada || $solicitud->fecha_cierre !== null)

                        <div style="margin-top: 8px;">

                            La solicitud se encuentra cerrada
                            o tiene una fecha de cierre registrada.

                            No se permite modificar las vinculaciones
                            documentales mientras permanezca en
                            esta condición.

                        </div>

                    @elseif (!$puedeVincularDocumentos)

                        <div style="margin-top: 8px;">

                            Su perfil de usuario no cuenta
                            con autorización para modificar
                            las vinculaciones documentales.

                        </div>

                    @else

                        <div style="margin-top: 8px;">

                            El estado actual de la solicitud
                            no permite modificar las vinculaciones
                            de certificados históricos.

                        </div>

                    @endif

                </div>

            @endif

        </div>

    @endif

    {{--
    |--------------------------------------------------------------------------
    | REGISTRAR OBSERVACIONES DE SEGUIMIENTO
    |--------------------------------------------------------------------------
    --}}

    @if ($puedeRegistrarObservacion)

        <div class="card section-card">

            <h3 class="section-title">
                Registrar observación de seguimiento
            </h3>

            @if ($solicitudAbierta)

                <p class="observation-description">

                    Registre las acciones realizadas durante
                    la búsqueda documental, los documentos revisados,
                    las posibles coincidencias encontradas o
                    la información adicional requerida para
                    atender la solicitud.

                </p>

                <form
                    method="POST"
                    action="{{ route('solicitudes.observaciones.store', $solicitud) }}"
                    id="observation-form"
                >

                    @csrf

                    <div>

                        <label
                            for="observacion"
                            class="observation-label"
                        >

                            Observación de seguimiento *

                        </label>

                        <textarea
                            id="observacion"
                            name="observacion"
                            class="observation-textarea @error('observacion') is-invalid @enderror"
                            rows="5"
                            maxlength="2000"
                            required
                            aria-describedby="observation-help observation-counter"
                            @error('observacion')
                                aria-invalid="true"
                            @enderror
                            placeholder="Describa las acciones realizadas durante la atención de esta solicitud..."
                        >{{ is_string(old('observacion')) ? old('observacion') : '' }}</textarea>

                        <div class="observation-help">

                            <span id="observation-help">
                                Máximo 2000 caracteres.
                            </span>

                            <span
                                id="observation-counter"
                                class="observation-counter"
                            >

                                0 / 2000

                            </span>

                        </div>

                        @error('observacion')

                            <div class="observation-error">
                                {{ $message }}
                            </div>

                        @enderror

                    </div>

                    <div class="observation-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Registrar observación

                        </button>

                    </div>

                    <div class="observation-notice">

                        <strong>Importante:</strong>

                        La observación será incorporada al
                        historial de atención junto con la
                        fecha, hora y usuario responsable.

                        Su registro no modificará las observaciones
                        iniciales ni el estado actual de la solicitud.

                    </div>

                </form>

            @else

                <div class="empty-box">

                    @if ($solicitudCerrada)

                        Esta solicitud se encuentra cerrada.
                        Debe reabrirla antes de registrar nuevas
                        observaciones de seguimiento.

                    @else

                        El estado actual no permite registrar
                        observaciones.

                    @endif

                </div>

            @endif

        </div>

    @endif
     {{--
    |--------------------------------------------------------------------------
    | CIERRE DE SOLICITUD
    |--------------------------------------------------------------------------
    --}}

    @if ($puedeCambiarEstado && $solicitudAbierta)

        <div class="card section-card">

            <h3 class="section-title">
                Cerrar solicitud
            </h3>

            <p class="observation-description">

                Finalice la atención de la solicitud una vez
                concluida la búsqueda documental.

                Seleccione el resultado correspondiente y
                registre una respuesta que sustente el cierre.

            </p>

            <div class="state-current">

                <strong>Estado actual:</strong>

                <span class="status-badge {{ $estadoClase }}">
                    {{ $estadoTexto }}
                </span>

            </div>

            <form
                method="POST"
                action="{{ route('solicitudes.cerrar', $solicitud) }}"
                id="closure-form"
            >

                @csrf
                @method('PATCH')

                <fieldset class="closure-fieldset">

                    <legend class="observation-label">

                        Estado de cierre *

                    </legend>

                    <div class="closure-options">

                        <label
                            for="cierre_atendida"
                            class="closure-option"
                        >

                            <input
                                type="radio"
                                name="estado_cierre"
                                id="cierre_atendida"
                                value="atendida"
                                required
                                @checked(old('estado_cierre') === 'atendida')
                                @error('estado_cierre')
                                    aria-invalid="true"
                                @enderror
                            >

                            <span>

                                <span class="closure-option-title attended">

                                    Atendida

                                </span>

                                <span class="closure-option-description">

                                    La búsqueda documental ha concluido
                                    satisfactoriamente y se cuenta con
                                    un resultado que permite atender
                                    la solicitud.

                                </span>

                            </span>

                        </label>

                        <label
                            for="cierre_no_localizada"
                            class="closure-option"
                        >

                            <input
                                type="radio"
                                name="estado_cierre"
                                id="cierre_no_localizada"
                                value="no_localizada"
                                required
                                @checked(old('estado_cierre') === 'no_localizada')
                                @error('estado_cierre')
                                    aria-invalid="true"
                                @enderror
                            >

                            <span>

                                <span class="closure-option-title not-found">

                                    No localizada

                                </span>

                                <span class="closure-option-description">

                                    Después de realizar las acciones
                                    de búsqueda correspondientes,
                                    no se logró localizar la
                                    documentación requerida.

                                </span>

                            </span>

                        </label>

                    </div>

                    @error('estado_cierre')

                        <div class="observation-error">
                            {{ $message }}
                        </div>

                    @enderror

                </fieldset>

                {{-- RESPUESTA DE CIERRE --}}

                <div class="state-field">

                    <label
                        for="respuesta"
                        class="observation-label"
                    >

                        Respuesta o conclusión de atención *

                    </label>

                    <textarea
                        id="respuesta"
                        name="respuesta"
                        class="observation-textarea @error('respuesta') is-invalid @enderror"
                        rows="5"
                        maxlength="2000"
                        required
                        aria-describedby="closure-help closure-counter"
                        @error('respuesta')
                            aria-invalid="true"
                        @enderror
                        placeholder="Describa el resultado de la búsqueda, los documentos localizados o las razones por las cuales no se pudo localizar la documentación..."
                    >{{ is_string(old('respuesta')) ? old('respuesta') : '' }}</textarea>

                    <div class="observation-help">

                        <span id="closure-help">
                            Máximo 2000 caracteres.
                        </span>

                        <span
                            id="closure-counter"
                            class="observation-counter"
                        >
                            0 / 2000
                        </span>

                    </div>

                    @error('respuesta')

                        <div class="observation-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

                <div class="detail-item">

                    <span class="detail-label">
                        Fecha de cierre
                    </span>

                    <div class="detail-value">

                        Se registrará automáticamente al confirmar
                        el cierre de la solicitud.

                    </div>

                </div>

                {{-- ADVERTENCIA DE CIERRE --}}

                <div class="closure-warning">

                    <strong>Importante:</strong>

                    Una vez cerrada la solicitud, no será posible
                    modificar los registros identificados, cambiar
                    su estado, vincular o desvincular actas,
                    subsanaciones y certificados históricos ni
                    registrar nuevas observaciones de seguimiento
                    hasta que sea reabierta.

                    <div style="margin-top: 8px;">

                        El resultado de atención, la respuesta,
                        la fecha de cierre y el usuario responsable
                        quedarán registrados en el historial.

                    </div>

                </div>

                <div class="observation-actions">

                    <button
                        type="submit"
                        class="btn btn-danger"
                    >

                        Cerrar solicitud

                    </button>

                </div>

            </form>

        </div>

    @endif

    {{--
    |--------------------------------------------------------------------------
    | REAPERTURA DE SOLICITUD
    |--------------------------------------------------------------------------
    --}}

    @if ($puedeCambiarEstado && $solicitudCerrada)

        <div class="card section-card">

            <h3 class="section-title">
                Reabrir solicitud
            </h3>

            <p class="observation-description">

                Reabra la solicitud cuando exista información
                adicional, documentación encontrada posteriormente
                o alguna circunstancia que justifique continuar
                la búsqueda.

            </p>

            <div class="state-current">

                <strong>Estado actual:</strong>

                <span class="status-badge {{ $estadoClase }}">
                    {{ $estadoTexto }}
                </span>

                <span aria-hidden="true">→</span>

                <strong>Nuevo estado:</strong>

                <span class="status-badge status-search">
                    En búsqueda
                </span>

            </div>

            <form
                method="POST"
                action="{{ route('solicitudes.reabrir', $solicitud) }}"
                id="reopening-form"
            >

                @csrf
                @method('PATCH')

                <div class="state-field">

                    <label
                        for="motivo_reapertura"
                        class="observation-label"
                    >

                        Motivo de reapertura *

                    </label>

                    <textarea
                        id="motivo_reapertura"
                        name="motivo_reapertura"
                        class="observation-textarea @error('motivo_reapertura') is-invalid @enderror"
                        rows="5"
                        maxlength="2000"
                        required
                        aria-describedby="reopening-help reopening-counter"
                        @error('motivo_reapertura')
                            aria-invalid="true"
                        @enderror
                        placeholder="Explique las razones por las cuales se requiere reabrir la solicitud y continuar la búsqueda documental..."
                    >{{ is_string(old('motivo_reapertura')) ? old('motivo_reapertura') : '' }}</textarea>

                    <div class="observation-help">

                        <span id="reopening-help">
                            Máximo 2000 caracteres.
                        </span>

                        <span
                            id="reopening-counter"
                            class="observation-counter"
                        >
                            0 / 2000
                        </span>

                    </div>

                    @error('motivo_reapertura')

                        <div class="observation-error">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

                <div class="observation-notice">

                    <strong>Importante:</strong>

                    Al reabrir la solicitud, retornará al estado
                    En búsqueda y se habilitarán nuevamente
                    las operaciones de seguimiento autorizadas.

                    <div style="margin-top: 8px;">

                        La fecha y la respuesta del cierre vigente
                        se limpiarán de la ficha actual, pero
                        permanecerán registradas en el historial.

                    </div>

                    <div style="margin-top: 8px;">

                        Los datos originales de la solicitud,
                        las actas, las subsanaciones y los
                        certificados históricos vinculados
                        se conservarán.

                        Las operaciones de vinculación y desvinculación
                        estarán nuevamente disponibles para los usuarios
                        que cuenten con los permisos correspondientes.

                    </div>

                </div>

                <div class="observation-actions">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        Reabrir solicitud

                    </button>

                </div>

            </form>

        </div>

    @endif

    {{--
    |--------------------------------------------------------------------------
    | HISTORIAL DE ATENCIÓN
    |--------------------------------------------------------------------------
    --}}

    <div class="card section-card">

        <h3 class="section-title">
            Historial de atención
        </h3>

        <div class="timeline">

            @forelse ($solicitud->eventos as $evento)

                @php

                    /*
                    |--------------------------------------------------------------------------
                    | IDENTIFICAR CIERRES Y REAPERTURAS
                    |--------------------------------------------------------------------------
                    */

                    $esCierre =
                        $evento->tipo === 'cambio_estado'
                        && in_array(
                            $evento->estado_anterior,
                            $estadosAbiertos,
                            true
                        )
                        && in_array(
                            $evento->estado_nuevo,
                            $estadosCerrados,
                            true
                        );

                    $esReapertura =
                        $evento->tipo === 'cambio_estado'
                        && in_array(
                            $evento->estado_anterior,
                            $estadosCerrados,
                            true
                        )
                        && $evento->estado_nuevo === 'en_busqueda';

                    /*
                    |--------------------------------------------------------------------------
                    | ETIQUETAS Y COLORES DEL HISTORIAL
                    |--------------------------------------------------------------------------
                    */

                    $tipoTexto = '';
                    $claseEvento = '';
                    $detalleTitulo = null;

                    if ($esCierre) {

                        $tipoTexto = 'Cierre de solicitud';

                        $claseEvento =
                            $evento->estado_nuevo === 'atendida'
                                ? 'timeline-dot-closed'
                                : 'timeline-dot-not-found';

                        $detalleTitulo = 'Respuesta de cierre:';

                    } elseif ($esReapertura) {

                        $tipoTexto = 'Reapertura de solicitud';

                        $claseEvento = 'timeline-dot-reopened';

                        $detalleTitulo = 'Motivo de reapertura:';

                    } elseif (isset($eventosDocumentales[$evento->tipo])) {

                        [
                            $tipoTexto,
                            $claseEvento,
                            $detalleTitulo,
                        ] = $eventosDocumentales[$evento->tipo];

                    } else {

                        $tipoTexto = match ($evento->tipo) {

                            'registro' =>
                                'Registro de solicitud',

                            'cambio_estado' =>
                                'Cambio de estado',

                            'observacion' =>
                                'Observación',

                            default =>
                                ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $evento->tipo
                                    )
                                ),

                        };

                    }

                @endphp

                <div class="timeline-item">

                    <span
                        class="timeline-dot {{ $claseEvento }}"
                    ></span>

                    <div class="timeline-title">

                        {{ $tipoTexto }}

                    </div>

                    <div class="timeline-meta">

                        {{ $evento->fecha?->format('d/m/Y H:i')
                            ?? 'Sin fecha' }}

                        @if ($evento->usuario)

                            · {{ $evento->usuario->name }}

                        @endif

                    </div>

                    {{-- TRANSICIÓN DE ESTADO --}}

                    @if ($evento->estado_anterior || $evento->estado_nuevo)

                        <div class="timeline-detail">

                            @if ($evento->estado_anterior)

                                <strong>Estado anterior:</strong>

                                {{ $estadosTexto[$evento->estado_anterior]
                                    ?? ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $evento->estado_anterior
                                        )
                                    ) }}

                            @endif

                            @if (
                                $evento->estado_anterior
                                && $evento->estado_nuevo
                            )

                                →

                            @endif

                            @if ($evento->estado_nuevo)

                                <strong>Estado nuevo:</strong>

                                {{ $estadosTexto[$evento->estado_nuevo]
                                    ?? ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $evento->estado_nuevo
                                        )
                                    ) }}

                            @endif

                        </div>

                    @endif

                    {{-- DETALLE DEL EVENTO --}}

                    @if ($evento->detalle)

                        @if ($detalleTitulo)

                            <div
                                class="timeline-detail"
                                style="margin-top: 8px;"
                            >

                                <strong>
                                    {{ $detalleTitulo }}
                                </strong>

                            </div>

                        @endif

                        <div
                            class="timeline-detail timeline-observation"
                            style="margin-top: 5px;"
                        >{{ $evento->detalle }}</div>

                    @endif

                </div>

            @empty

                <div class="empty-box">

                    Esta solicitud todavía no tiene eventos registrados.

                </div>

            @endforelse

        </div>

    </div>

    {{--
    |--------------------------------------------------------------------------
    | INFORMACIÓN DE AUDITORÍA
    |--------------------------------------------------------------------------
    --}}

    <div class="card">

        <div class="audit-box">

            <span>

                <strong>Registrado por:</strong>

                {{ $solicitud->createdBy?->name
                    ?? 'No disponible' }}

            </span>

            <span>

                <strong>Creación:</strong>

                {{ $solicitud->created_at?->format('d/m/Y H:i')
                    ?? '—' }}

            </span>

            @if ($solicitud->updatedBy)

                <span>

                    <strong>Última modificación:</strong>

                    {{ $solicitud->updatedBy->name }}

                </span>

            @endif

        </div>

    </div>

</div>

{{--
|--------------------------------------------------------------------------
| JAVASCRIPT - CONTADORES Y VALIDACIÓN DE FORMULARIOS
|--------------------------------------------------------------------------
--}}

<script>

    (function () {

        /*
        |--------------------------------------------------------------------------
        | FUNCIÓN REUTILIZABLE PARA CONTADORES
        |--------------------------------------------------------------------------
        */

        function configurarContador(
            campoId,
            contadorId,
            formularioId,
            mensajeRequerido = null,
            mensajeConfirmacion = null
        ) {

            const campo = document.getElementById(campoId);

            const contador = document.getElementById(contadorId);

            const formulario = document.getElementById(formularioId);

            if (!campo || !contador || !formulario) {
                return;
            }

            const limite = 2000;

            function actualizarContador() {

                const cantidad = campo.value.length;

                contador.textContent =
                    cantidad + ' / ' + limite;

                contador.classList.toggle(
                    'limit-reached',
                    cantidad >= limite
                );

                if (
                    mensajeRequerido
                    && campo.value.trim().length === 0
                ) {

                    campo.setCustomValidity(
                        mensajeRequerido
                    );

                } else if (cantidad > limite) {

                    campo.setCustomValidity(
                        'El texto no puede superar los 2000 caracteres.'
                    );

                } else {

                    campo.setCustomValidity('');

                }

            }

            campo.addEventListener(
                'input',
                actualizarContador
            );

            formulario.addEventListener(
                'submit',
                function (event) {

                    actualizarContador();

                    if (!formulario.checkValidity()) {

                        event.preventDefault();

                        formulario.reportValidity();

                        return;

                    }

                    if (mensajeConfirmacion) {

                        const mensaje =
                            typeof mensajeConfirmacion === 'function'
                                ? mensajeConfirmacion(formulario)
                                : mensajeConfirmacion;

                        if (!window.confirm(mensaje)) {

                            event.preventDefault();

                        }

                    }

                }
            );

            actualizarContador();

        }

        /*
        |--------------------------------------------------------------------------
        | OBSERVACIONES DE SEGUIMIENTO
        |--------------------------------------------------------------------------
        */

        configurarContador(
            'observacion',
            'observation-counter',
            'observation-form',
            'Ingrese una observación de seguimiento.'
        );

        /*
        |--------------------------------------------------------------------------
        | CAMBIO DE ESTADO
        |--------------------------------------------------------------------------
        */

        configurarContador(
            'motivo',
            'state-counter',
            'state-change-form',
            'Ingrese el motivo del cambio de estado.'
        );

        /*
        |--------------------------------------------------------------------------
        | CIERRE DE SOLICITUD
        |--------------------------------------------------------------------------
        */

        configurarContador(
            'respuesta',
            'closure-counter',
            'closure-form',
            'Ingrese la respuesta o conclusión de atención.',
            function (formulario) {

                const estadoSeleccionado =
                    formulario.querySelector(
                        'input[name="estado_cierre"]:checked'
                    );

                const nombreEstado =
                    estadoSeleccionado?.value === 'atendida'
                        ? 'Atendida'
                        : 'No localizada';

                return '¿Está seguro de cerrar esta solicitud como '
                    + nombreEstado
                    + '?\n\n'
                    + 'Se registrará la respuesta y fecha de cierre. '
                    + 'Para continuar la atención deberá reabrir la solicitud.';

            }
        );

        /*
        |--------------------------------------------------------------------------
        | REAPERTURA DE SOLICITUD
        |--------------------------------------------------------------------------
        */

        configurarContador(
            'motivo_reapertura',
            'reopening-counter',
            'reopening-form',
            'Ingrese el motivo de reapertura de la solicitud.',
            '¿Está seguro de reabrir esta solicitud?\n\n'
                + 'La solicitud retornará al estado En búsqueda. '
                + 'El historial de atención anterior se conservará.'
        );

        /*
        |--------------------------------------------------------------------------
        | DESVINCULACIÓN DE ACTAS Y SUBSANACIONES
        |--------------------------------------------------------------------------
        */

        const formulariosDesvinculacion =
            document.querySelectorAll(
                '[data-unlink-form]'
            );

        formulariosDesvinculacion.forEach(
            function (formulario) {

                const tipoDocumento =
                    formulario.dataset.tipoDocumento;

                const campoId =
                    formulario.dataset.campoId;

                const contadorId =
                    formulario.dataset.contadorId;

                configurarContador(
                    campoId,
                    contadorId,
                    formulario.id,
                    null,
                    '¿Está seguro de desvincular esta '
                        + tipoDocumento
                        + '?\n\n'
                        + 'El registro original no será eliminado. '
                        + 'Solo se desactivará su asociación con la solicitud. '
                        + 'La operación quedará registrada en el historial.'
                );

            }
        );

        /*
        |--------------------------------------------------------------------------
        | CANCELAR FORMULARIO DE DESVINCULACIÓN
        |--------------------------------------------------------------------------
        */

        const botonesCancelar =
            document.querySelectorAll(
                '[data-cancel-unlink]'
            );

        botonesCancelar.forEach(
            function (boton) {

                boton.addEventListener(
                    'click',
                    function () {

                        const panel =
                            boton.closest('details');

                        if (panel) {

                            panel.open = false;

                        }

                    }
                );

            }
        );

    })();

</script>
@endsection