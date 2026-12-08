@extends('layouts.app')

@section('title', 'Gestión OCR | SIGLAC')

@section('content')

<style>
    .ocr-grid {
        display: grid;
        grid-template-columns: repeat(
            auto-fit, minmax(210px, 1fr)
        );
        gap: 18px;
    }

    .ocr-detail {
        padding: 14px;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        min-width: 0;
    }

    .ocr-detail-label {
        color: #667085;
        font-size: 12px;
        margin-bottom: 8px;
    }

    .ocr-detail-value {
        color: #17365d;
        font-weight: 600;
        font-size: 15px;
        overflow-wrap: anywhere;
    }

    .ocr-section {
        margin-bottom: 22px;
    }

    .ocr-section h3 {
        margin: 0 0 18px;
        color: #17365d;
        font-size: 17px;
    }

    .ocr-section h4 {
        margin: 20px 0 14px;
        color: #17365d;
        font-size: 15px;
    }

    .ocr-notice {
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 18px;
        line-height: 1.6;
        font-size: 14px;
        overflow-wrap: anywhere;
    }

    .ocr-notice strong {
        display: block;
        margin-bottom: 5px;
    }

    .ocr-notice-warning {
        background: #fffaeb;
        color: #93370d;
        border: 1px solid #fedf89;
    }

    .ocr-notice-info {
        background: #eff8ff;
        color: #1849a9;
        border: 1px solid #b2ddff;
    }

    .ocr-notice-success {
        background: #ecfdf3;
        color: #027a48;
        border: 1px solid #abefc6;
    }

    .ocr-notice-danger {
        background: #fef3f2;
        color: #b42318;
        border: 1px solid #fecdca;
    }

    .ocr-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .ocr-checkbox {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        margin-bottom: 18px;
        font-size: 14px;
        line-height: 1.5;
    }

    .badge-warning {
        background: #fffaeb;
        color: #b54708;
    }

    .badge-info {
        background: #eff8ff;
        color: #175cd3;
    }

    .badge-neutral {
        background: #f2f4f7;
        color: #475467;
    }

    .ocr-muted {
        color: #667085;
        font-size: 13px;
        line-height: 1.5;
    }

    .ocr-table-wrapper {
        overflow-x: auto;
    }

    .ocr-error {
        max-width: 320px;
        overflow-wrap: anywhere;
        color: #b42318;
        font-size: 12px;
    }

    .ocr-pagination {
        margin-top: 20px;
    }

    .ocr-documental-section {
        border-left: 4px solid #17365d;
    }

    .ocr-documental-pendiente {
        border-left: 4px solid #b54708;
    }

    .ocr-documental-cerrado {
        border-left: 4px solid #027a48;
    }

    .ocr-documental-inconsistente {
        border-left: 4px solid #b42318;
    }

    .ocr-trazabilidad {
        margin-top: 18px;
        padding: 16px;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .ocr-trazabilidad h4 {
        margin-top: 0;
    }

    .ocr-trazabilidad .ocr-grid {
        gap: 12px;
    }

    .ocr-trazabilidad .ocr-detail {
        background: #ffffff;
    }

    .ocr-observaciones {
        margin-top: 14px;
        padding: 14px;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .ocr-observaciones-contenido {
        margin-top: 8px;
        color: #344054;
        font-size: 14px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .ocr-proteccion {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-top: 18px;
        padding: 14px;
        background: #f2f4f7;
        border: 1px solid #d0d5dd;
        border-radius: 8px;
        color: #344054;
        font-size: 13px;
        line-height: 1.6;
    }

    .ocr-proteccion strong {
        display: block;
        margin-bottom: 4px;
    }

    @media (max-width: 768px) {

        .ocr-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .ocr-actions {
            align-items: stretch;
        }

        .ocr-trazabilidad {
            padding: 12px;
        }

    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | Estados del reconocimiento OCR
    |--------------------------------------------------------------------------
    */

    $estadosOcr = [
        'pendiente' => ['Pendiente', 'badge-warning'],
        'procesando' => ['Procesando', 'badge-info'],
        'procesado' => ['Procesado', 'badge-success'],
        'error' => ['Error', 'badge-danger'],
    ];

    $estadosRevision = [
        'pendiente' => ['Pendiente', 'badge-warning'],
        'en_revision' => ['En revisión', 'badge-info'],
        'validado' => ['Validado', 'badge-success'],
        'rechazado' => ['Rechazado', 'badge-danger'],
    ];

    $estadoOcr =
        $estadosOcr[$digitalizacion->estado_ocr]
        ?? ['Desconocido', 'badge-neutral'];

    $estadoRevision =
        $estadosRevision[$digitalizacion->estado_revision]
        ?? ['Desconocido', 'badge-neutral'];

    /*
    |--------------------------------------------------------------------------
    | Usuario y permisos de consulta
    |--------------------------------------------------------------------------
    */

    $usuarioOcr = auth()->user();

    $usuarioActivo =
        $usuarioOcr
        && $usuarioOcr->activo;

    $permisoVer =
        $usuarioActivo
        && $usuarioOcr->hasPermission(
            'digitalizaciones.ver'
        );

    $permisoRevisar =
        $usuarioActivo
        && $usuarioOcr->hasPermission(
            'digitalizaciones.revisar'
        );

    $permisoEstudiantes =
        $usuarioActivo
        && $usuarioOcr->hasPermission(
            'estudiantes.ver'
        );

    /*
    |--------------------------------------------------------------------------
    | Resultados OCR disponibles
    |--------------------------------------------------------------------------
    */

    $datosExtraidos =
        $digitalizacion->datos_extraidos;

    $resultadosDisponibles =

        $digitalizacion->estado_ocr === 'procesado'

        && is_array($datosExtraidos)

        && is_array(
            $datosExtraidos['extraccion'] ?? null
        )

        && is_array(
            $datosExtraidos['normalizado'] ?? null
        );

    /*
    |--------------------------------------------------------------------------
    | Persistencia académica y cierre documental
    |--------------------------------------------------------------------------
    |
    | Los indicadores enviados por el controlador tienen prioridad.
    | La información registrada en datos_extraidos permite mostrar
    | la trazabilidad y detectar estados que requieren verificación.
    |
    */

    $datosDocumentalesOcr =
        is_array($datosExtraidos)
            ? $datosExtraidos
            : [];

    $persistenciaExistente =
        array_key_exists(
            'persistencia_academica',
            $datosDocumentalesOcr
        );

    $cierreExistente =
        array_key_exists(
            'cierre_documental',
            $datosDocumentalesOcr
        );

    $persistenciaAcademicaOcr =
        $persistenciaAcademica
        ?? (
            $datosDocumentalesOcr['persistencia_academica']
            ?? []
        );

    $persistenciaAcademicaOcr =
        is_array($persistenciaAcademicaOcr)
            ? $persistenciaAcademicaOcr
            : [];

    $cierreDocumentalOcr =
        $cierreDocumental
        ?? (
            $datosDocumentalesOcr['cierre_documental']
            ?? []
        );

    $cierreDocumentalOcr =
        is_array($cierreDocumentalOcr)
            ? $cierreDocumentalOcr
            : [];

    $resultadoPersistenciaOcr =
        $persistenciaAcademicaOcr['resultado']
        ?? [];

    $resultadoPersistenciaOcr =
        is_array($resultadoPersistenciaOcr)
            ? $resultadoPersistenciaOcr
            : [];

    /*
    |--------------------------------------------------------------------------
    | Verificación del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    $almacenamientoRegistrado =

        $persistenciaExistente

        && (
            $persistenciaAcademicaOcr['persistido']
            ?? false
        ) === true;

    $documentoAlmacenadoOcr =

        (
            $documentoAlmacenado
            ?? $almacenamientoRegistrado
        ) === true

        && $almacenamientoRegistrado;

    /*
    |--------------------------------------------------------------------------
    | Verificación del cierre documental
    |--------------------------------------------------------------------------
    */

    $cierreRegistrado =

        $documentoAlmacenadoOcr

        && $cierreExistente

        && $digitalizacion->estado_revision === 'validado'

        && (
            $cierreDocumentalOcr['cierre_definitivo']
            ?? false
        ) === true

        && (
            $cierreDocumentalOcr['integridad_verificada']
            ?? false
        ) === true

        && (
            $persistenciaAcademicaOcr['cierre_documental_pendiente']
            ?? null
        ) === false;

    $documentoCerradoOcr =

        (
            $documentoCerrado
            ?? $cierreRegistrado
        ) === true

        && $cierreRegistrado;

    /*
    |--------------------------------------------------------------------------
    | Documento almacenado pendiente de cierre
    |--------------------------------------------------------------------------
    */

    $cierrePendienteRegistrado =

        $documentoAlmacenadoOcr

        && !$documentoCerradoOcr

        && !$cierreExistente

        && $digitalizacion->estado_revision === 'en_revision'

        && (
            $persistenciaAcademicaOcr['cierre_documental_pendiente']
            ?? false
        ) === true;

    $cierreDocumentalPendienteOcr =

        (
            $cierreDocumentalPendiente
            ?? $cierrePendienteRegistrado
        ) === true

        && $cierrePendienteRegistrado;

    /*
    |--------------------------------------------------------------------------
    | Protección documental
    |--------------------------------------------------------------------------
    */

    $documentoProtegidoOcr =

        ($documentoProtegido ?? false)

        || $persistenciaExistente

        || $cierreExistente

        || $documentoAlmacenadoOcr

        || $documentoCerradoOcr

        || $digitalizacion->estado_revision === 'validado';

    $soloLecturaOcr =

        ($soloLectura ?? false)

        || $documentoProtegidoOcr

        || !$digitalizacion->activo

        || in_array(
            $digitalizacion->estado_revision,
            ['validado', 'rechazado'],
            true
        );

    /*
    |--------------------------------------------------------------------------
    | Detección de estados documentales inconsistentes
    |--------------------------------------------------------------------------
    |
    | Una revisión validada no demuestra por sí sola que exista
    | almacenamiento académico o cierre documental verificable.
    |
    */

    $estadoDocumentalInconsistenteOcr =

        (
            $persistenciaExistente
            || $cierreExistente
            || $documentoProtegidoOcr
        )

        && !$documentoCerradoOcr

        && !$cierreDocumentalPendienteOcr;

    /*
    |--------------------------------------------------------------------------
    | Tipo de documento académico
    |--------------------------------------------------------------------------
    */

    $esActaOcr = in_array(
        $digitalizacion->tipo_documento,
        [
            'acta_historica',
            'acta_subsanacion',
        ],
        true
    );

    $esCertificadoOcr =
        $digitalizacion->tipo_documento
        === 'certificado_historico';

    $esDocumentoAcademicoOcr =
        $esActaOcr
        || $esCertificadoOcr;

    /*
    |--------------------------------------------------------------------------
    | Permisos de navegación académica
    |--------------------------------------------------------------------------
    */

    $puedeRevisar =

        $resultadosDisponibles

        && $permisoVer

        && $permisoRevisar;

    $puedeConsultarConfirmacionOcr =

        $esDocumentoAcademicoOcr

        && $permisoVer

        && $permisoRevisar

        && $permisoEstudiantes

        && $digitalizacion->estado_ocr === 'procesado'

        && (
            $documentoAlmacenadoOcr
            || $documentoCerradoOcr
        );

    $puedeCerrarDesdeEstadoOcr =

        ($puedeCerrar ?? false) === true

        && $puedeConsultarConfirmacionOcr

        && $cierreDocumentalPendienteOcr

        && !$estadoDocumentalInconsistenteOcr

        && $digitalizacion->activo

        && !$procesamientoActivo;

    /*
    |--------------------------------------------------------------------------
    | Protección del inicio y reintento OCR
    |--------------------------------------------------------------------------
    |
    | La vista no concede permisos adicionales. Únicamente restringe
    | la opción que ya fue autorizada por el controlador.
    |
    */

    $puedeIniciarOcr =

        ($puedeIniciar ?? false)

        && $ocrHabilitado

        && $digitalizacion->activo

        && !$soloLecturaOcr

        && !$documentoProtegidoOcr

        && !$procesamientoActivo

        && !$estadoDocumentalInconsistenteOcr;

    /*
    |--------------------------------------------------------------------------
    | Indicadores del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    if ($documentoAlmacenadoOcr) {

        $estadoAlmacenamientoOcr = [
            'Almacenado',
            'badge-success',
        ];

    } elseif ($estadoDocumentalInconsistenteOcr) {

        $estadoAlmacenamientoOcr = [
            'Requiere verificación',
            'badge-danger',
        ];

    } elseif (!$esDocumentoAcademicoOcr) {

        $estadoAlmacenamientoOcr = [
            'No aplicable',
            'badge-neutral',
        ];

    } else {

        $estadoAlmacenamientoOcr = [
            'Pendiente',
            'badge-warning',
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Indicadores del cierre documental
    |--------------------------------------------------------------------------
    */

    if ($documentoCerradoOcr) {

        $estadoCierreOcr = [
            'Cierre definitivo',
            'badge-success',
        ];

    } elseif ($cierreDocumentalPendienteOcr) {

        $estadoCierreOcr = [
            'Pendiente de cierre',
            'badge-warning',
        ];

    } elseif ($estadoDocumentalInconsistenteOcr) {

        $estadoCierreOcr = [
            'Requiere verificación',
            'badge-danger',
        ];

    } elseif (!$esDocumentoAcademicoOcr) {

        $estadoCierreOcr = [
            'No aplicable',
            'badge-neutral',
        ];

    } else {

        $estadoCierreOcr = [
            'Pendiente de almacenamiento',
            'badge-neutral',
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Estado documental general
    |--------------------------------------------------------------------------
    */

    if ($documentoCerradoOcr) {

        $estadoDocumentalGeneralOcr = [
            'Validado definitivamente',
            'badge-success',
        ];

        $claseSeccionDocumentalOcr =
            'ocr-documental-cerrado';

    } elseif ($estadoDocumentalInconsistenteOcr) {

        $estadoDocumentalGeneralOcr = [
            'Requiere verificación',
            'badge-danger',
        ];

        $claseSeccionDocumentalOcr =
            'ocr-documental-inconsistente';

    } elseif ($cierreDocumentalPendienteOcr) {

        $estadoDocumentalGeneralOcr = [
            'Almacenado pendiente de cierre',
            'badge-warning',
        ];

        $claseSeccionDocumentalOcr =
            'ocr-documental-pendiente';

    } elseif ($digitalizacion->estado_revision === 'rechazado') {

        $estadoDocumentalGeneralOcr = [
            'Revisión rechazada',
            'badge-danger',
        ];

        $claseSeccionDocumentalOcr =
            'ocr-documental-section';

    } elseif ($digitalizacion->estado_revision === 'en_revision') {

        $estadoDocumentalGeneralOcr = [
            'En revisión documental',
            'badge-info',
        ];

        $claseSeccionDocumentalOcr =
            'ocr-documental-section';

    } else {

        $estadoDocumentalGeneralOcr = [
            'Pendiente de revisión',
            'badge-neutral',
        ];

        $claseSeccionDocumentalOcr =
            'ocr-documental-section';

    }

    /*
    |--------------------------------------------------------------------------
    | Formato seguro de valores de trazabilidad
    |--------------------------------------------------------------------------
    */

    $mostrarValorOcr = static function (
        $valor,
        $alternativa = 'No registrado'
    ) {

        if (is_bool($valor)) {

            return $valor ? 'Sí' : 'No';

        }

        if (
            is_scalar($valor)
            && trim((string) $valor) !== ''
        ) {

            return (string) $valor;

        }

        return $alternativa;

    };

    /*
    |--------------------------------------------------------------------------
    | Información general del documento
    |--------------------------------------------------------------------------
    */

    $detalles = [

        'Archivo original' =>
            $digitalizacion->nombre_original,

        'Tipo documental' =>
            $tipoDocumento,

        'Formato' =>
            $digitalizacion->mime_type,

        'Tamaño del archivo' =>
            number_format(
                $digitalizacion->tamanio_bytes / 1024 / 1024,
                2
            ) . ' MB',

        'Motor OCR utilizado' =>
            $digitalizacion->motor_ocr
                ? strtoupper($digitalizacion->motor_ocr)
                : 'No utilizado',

        'Número de páginas' =>
            $digitalizacion->numero_paginas
                ?? 'No determinado',

        'Confianza promedio del OCR' =>
            $digitalizacion->confianza_ocr !== null
                ? number_format(
                    (float) $digitalizacion->confianza_ocr,
                    2
                ) . ' %'
                : 'No disponible',

    ];

    /*
    |--------------------------------------------------------------------------
    | Trazabilidad del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    $detallesPersistenciaOcr = [];

    if ($documentoAlmacenadoOcr) {

        if ($esActaOcr) {

            $detallesPersistenciaOcr['Identificador del acta'] =
                $resultadoPersistenciaOcr['acta_id']
                ?? null;

        }

        if ($esCertificadoOcr) {

            $detallesPersistenciaOcr['Identificador del certificado'] =
                $resultadoPersistenciaOcr['certificado_id']
                ?? null;

        }

        $detallesPersistenciaOcr['Estudiantes registrados o vinculados'] =
            $resultadoPersistenciaOcr['total_estudiantes']
            ?? null;

        if ($esCertificadoOcr) {

            $detallesPersistenciaOcr['Periodos académicos registrados'] =
                $resultadoPersistenciaOcr['total_periodos']
                ?? null;

        }

        $detallesPersistenciaOcr['Usuario responsable del almacenamiento'] =
            $persistenciaAcademicaOcr['almacenado_por']
            ?? null;

        $detallesPersistenciaOcr['Fecha de almacenamiento'] =
            $persistenciaAcademicaOcr['almacenado_en']
            ?? null;

        $detallesPersistenciaOcr['Versión de revisión almacenada'] =
            $persistenciaAcademicaOcr['revision_version']
            ?? null;

        $detallesPersistenciaOcr['Cierre documental pendiente'] =
            $persistenciaAcademicaOcr['cierre_documental_pendiente']
            ?? null;

    }

    /*
    |--------------------------------------------------------------------------
    | Trazabilidad del cierre documental
    |--------------------------------------------------------------------------
    */

    $detallesCierreOcr = [];

    if ($documentoCerradoOcr) {

        $detallesCierreOcr = [

            'Estado final' =>
                'Validado',

            'Cierre definitivo' =>
                $cierreDocumentalOcr['cierre_definitivo']
                ?? null,

            'Integridad verificada al cierre' =>
                $cierreDocumentalOcr['integridad_verificada']
                ?? null,

            'Usuario responsable del cierre' =>
                $cierreDocumentalOcr['cerrado_por']
                ?? null,

            'Fecha del cierre documental' =>
                $cierreDocumentalOcr['cerrado_en']
                ?? null,

            'Versión de revisión cerrada' =>
                $cierreDocumentalOcr['revision_version']
                ?? null,

        ];

    }

    $observacionCierreOcr =
        $mostrarValorOcr(
            $cierreDocumentalOcr['observacion'] ?? null,
            'Sin observaciones registradas.'
        );

@endphp

{{-- ENCABEZADO PRINCIPAL --}}

<div class="page-header">

    <div>

        <h2>Gestión de reconocimiento OCR</h2>

        <p>
            Procesamiento, revisión, almacenamiento académico
            y seguimiento documental de archivos históricos digitalizados.
        </p>

    </div>

    <a
        href="{{ route('digitalizaciones.index') }}"
        class="btn btn-secondary"
    >
        Volver a digitalizaciones
    </a>

</div>

{{-- ERRORES DE VALIDACIÓN --}}

@if ($errors->any())

    <div class="alert alert-error">

        @foreach ($errors->all() as $error)

            <div>{{ $error }}</div>

        @endforeach

    </div>

@endif

{{-- INFORMACIÓN DOCUMENTAL --}}

<div class="card ocr-section">

    <h3>1. Información del documento</h3>

    <div class="ocr-grid">

        @foreach ($detalles as $etiqueta => $valor)

            <div class="ocr-detail">

                <div class="ocr-detail-label">
                    {{ $etiqueta }}
                </div>

                <div class="ocr-detail-value">
                    {{ $valor }}
                </div>

            </div>

        @endforeach

        {{-- ESTADO DEL REGISTRO --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Estado del registro
            </div>

            <span class="badge {{ $digitalizacion->activo
                ? 'badge-success'
                : 'badge-danger' }}">

                {{ $digitalizacion->activo
                    ? 'Activo'
                    : 'Inactivo' }}

            </span>

        </div>

        {{-- ESTADO OCR --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Estado del reconocimiento
            </div>

            <span class="badge {{ $estadoOcr[1] }}">

                {{ $estadoOcr[0] }}

            </span>

        </div>

        {{-- ESTADO DE REVISIÓN --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Estado de revisión
            </div>

            <span class="badge {{ $estadoRevision[1] }}">

                {{ $estadoRevision[0] }}

            </span>

        </div>

        {{-- ESTADO DEL ALMACENAMIENTO ACADÉMICO --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Almacenamiento académico
            </div>

            <span class="badge {{ $estadoAlmacenamientoOcr[1] }}">

                {{ $estadoAlmacenamientoOcr[0] }}

            </span>

        </div>

        {{-- ESTADO DEL CIERRE DOCUMENTAL --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Cierre documental
            </div>

            <span class="badge {{ $estadoCierreOcr[1] }}">

                {{ $estadoCierreOcr[0] }}

            </span>

        </div>

        {{-- ESTADO DOCUMENTAL GENERAL --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Estado documental general
            </div>

            <span class="badge {{ $estadoDocumentalGeneralOcr[1] }}">

                {{ $estadoDocumentalGeneralOcr[0] }}

            </span>

        </div>

        {{-- PROTECCIÓN DOCUMENTAL --}}

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Protección documental
            </div>

            @if ($soloLecturaOcr)

                <span class="badge badge-info">
                    Solo lectura
                </span>

            @else

                <span class="badge badge-neutral">
                    Según estado y permisos
                </span>

            @endif

        </div>

    </div>

    <div class="ocr-actions" style="margin-top: 20px;">

        @if (
            $usuarioActivo
            && $usuarioOcr->hasPermission(
                'digitalizaciones.descargar'
            )
        )

            <a
                href="{{ route(
                    'digitalizaciones.descargar',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >
                Descargar archivo original
            </a>

        @endif

        <a
            href="{{ route(
                'digitalizaciones.ocr.estado',
                $digitalizacion
            ) }}"
            class="btn btn-secondary"
        >
            Actualizar estado
        </a>

    </div>

</div>

{{-- CONTROL DE PROCESAMIENTO --}}

<div class="card ocr-section">

    <h3>2. Control del procesamiento OCR</h3>

    {{-- PROVEEDOR OCR DESHABILITADO --}}

    @if (!$ocrHabilitado)

        <div class="ocr-notice ocr-notice-warning">

            <strong>Servicio OCR deshabilitado</strong>

            <div>

                El reconocimiento automático de documentos
                no se encuentra habilitado actualmente.

                Puede continuar con el registro manual
                y consultar los resultados anteriores,
                cuando estén disponibles y el estado
                documental lo permita.

            </div>

        </div>

    @endif

    {{-- PROCESAMIENTO ACTIVO --}}

    @if (
        $procesamientoActivo
        || $digitalizacion->estado_ocr === 'procesando'
    )

        <div class="ocr-notice ocr-notice-info">

            <strong>
                Procesamiento pendiente de finalizar
            </strong>

            <div>

                El documento tiene un procesamiento
                en curso o pendiente de seguimiento.

                Utilice Actualizar estado
                para consultar su avance.

            </div>

        </div>

    @endif

    {{-- RESULTADOS OCR PROCESADOS --}}

    @if ($digitalizacion->estado_ocr === 'procesado')

        <div class="ocr-notice ocr-notice-success">

            <strong>
                Reconocimiento documental completado
            </strong>

            <div>

                @if ($documentoCerradoOcr)

                    El documento cuenta con resultados OCR,
                    almacenamiento académico y cierre
                    documental definitivo.

                @elseif ($cierreDocumentalPendienteOcr)

                    El reconocimiento documental fue completado
                    y la información académica se encuentra
                    almacenada.

                    El cierre documental definitivo
                    todavía está pendiente.

                @elseif ($estadoDocumentalInconsistenteOcr)

                    El reconocimiento documental fue completado,
                    pero el estado del almacenamiento o del
                    cierre requiere verificación.

                @elseif ($digitalizacion->estado_revision === 'validado')

                    El documento cuenta con resultados
                    y su revisión figura como validada.

                @elseif ($digitalizacion->estado_revision === 'en_revision')

                    Existen correcciones en proceso
                    de revisión documental.

                @elseif ($digitalizacion->estado_revision === 'rechazado')

                    La revisión documental fue rechazada.

                @else

                    La información reconocida
                    requiere revisión documental.

                @endif

            </div>

        </div>

        {{-- ACCESO A LA REVISIÓN DOCUMENTAL --}}

        @if ($puedeRevisar)

            <div class="ocr-actions" style="margin-bottom: 20px;">

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.revision',
                        $digitalizacion
                    ) }}"
                    class="btn {{ $soloLecturaOcr
                        ? 'btn-secondary'
                        : 'btn-primary' }}"
                >

                    @if ($soloLecturaOcr)

                        Consultar revisión documental

                    @elseif ($digitalizacion->estado_revision === 'en_revision')

                        Continuar revisión documental

                    @else

                        Revisar resultados OCR

                    @endif

                </a>

            </div>

        @elseif (!$resultadosDisponibles)

            <p class="ocr-muted">

                No se encontraron resultados estructurados
                disponibles para la revisión.

            </p>

        @endif

    @endif

    {{-- ERROR DEL PROCESAMIENTO OCR --}}

    @if ($digitalizacion->estado_ocr === 'error')

        <div class="alert alert-error">

            <strong>
                El procesamiento no finalizó correctamente.
            </strong>

            <div>

                {{ $digitalizacion->error_ocr
                    ?: 'No fue posible completar el reconocimiento.' }}

            </div>

        </div>

    @endif

    {{-- DOCUMENTO INACTIVO --}}

    @if (!$digitalizacion->activo)

        <div class="ocr-notice ocr-notice-warning">

            <strong>Documento inactivo</strong>

            El documento está inactivo.
            No se pueden iniciar nuevos procesamientos
            ni realizar operaciones de modificación.

        </div>

    @endif

    {{-- PROTECCIÓN DEL PROCESAMIENTO OCR --}}

    @if ($documentoProtegidoOcr)

        <div class="ocr-notice ocr-notice-info">

            <strong>
                Procesamiento OCR protegido
            </strong>

            @if ($documentoCerradoOcr)

                El documento cuenta con cierre definitivo.
                No se permite iniciar o reintentar el
                reconocimiento OCR ni reemplazar los
                resultados que originaron el registro académico.

            @elseif ($cierreDocumentalPendienteOcr)

                La información académica ya fue almacenada.

                No se permite iniciar un nuevo procesamiento
                ni modificar los resultados OCR vinculados
                al almacenamiento existente.

            @else

                El estado documental requiere verificación.

                Los nuevos procesamientos OCR permanecen
                bloqueados para proteger la información registrada.

            @endif

        </div>

    @endif

    {{-- INICIO O REINTENTO DEL PROCESAMIENTO --}}

    @if ($puedeIniciarOcr)

        <form
            method="POST"
            action="{{ route(
                'digitalizaciones.ocr.iniciar',
                $digitalizacion
            ) }}"
        >

            @csrf

            <div class="ocr-notice ocr-notice-info">

                @if (config('ocr.driver') === 'tesseract')

                    El documento será procesado localmente
                    mediante Tesseract, sin enviarlo a un
                    proveedor externo de reconocimiento.

                @else

                    El documento será enviado al proveedor
                    de reconocimiento configurado.
                    El servicio externo puede generar costos.

                @endif

                El procesamiento de documentos con datos
                personales requiere autorización institucional.

                Los resultados deberán ser revisados
                antes de guardar la información académica.

            </div>

            <label class="ocr-checkbox">

                <input
                    type="checkbox"
                    name="confirmar_procesamiento"
                    value="1"
                    required
                >

                <span>

                    Confirmo que estoy autorizado
                    para procesar este documento
                    mediante el reconocimiento OCR.

                </span>

            </label>

            <button
                type="submit"
                class="btn btn-primary"
            >

                {{ $digitalizacion->estado_ocr === 'error'
                    ? 'Reintentar procesamiento OCR'
                    : 'Iniciar procesamiento OCR' }}

            </button>

        </form>

    @else

        <p class="ocr-muted">

            @if ($documentoProtegidoOcr)

                El inicio y reintento del reconocimiento OCR
                están bloqueados por protección documental.

            @else

                No se encuentra disponible la opción
                de iniciar un nuevo procesamiento
                con el estado y los permisos actuales.

            @endif

        </p>

    @endif

</div>

{{-- ALMACENAMIENTO ACADÉMICO Y CIERRE DOCUMENTAL --}}

<div class="card ocr-section {{ $claseSeccionDocumentalOcr }}">

    <h3>3. Almacenamiento académico y cierre documental</h3>

    {{-- DOCUMENTO VALIDADO DEFINITIVAMENTE --}}

    @if ($documentoCerradoOcr)

        <div class="ocr-notice ocr-notice-success">

            <strong>
                Documento validado definitivamente
            </strong>

            <div>

                El almacenamiento académico fue completado
                y el cierre documental se encuentra registrado.

                La integridad académica y documental fue
                verificada al momento del cierre.

                El documento permanece protegido en modo
                de solo lectura.

            </div>

        </div>

    {{-- ESTADO DOCUMENTAL INCONSISTENTE --}}

    @elseif ($estadoDocumentalInconsistenteOcr)

        <div class="ocr-notice ocr-notice-danger">

            <strong>
                Estado documental pendiente de verificación
            </strong>

            <div>

                La información disponible no permite confirmar
                de manera consistente el almacenamiento
                académico y el cierre documental.

                No se debe repetir el almacenamiento,
                modificar la revisión ni iniciar un nuevo
                procesamiento OCR hasta verificar el estado
                correspondiente.

            </div>

        </div>

    {{-- DOCUMENTO ALMACENADO PENDIENTE DE CIERRE --}}

    @elseif ($cierreDocumentalPendienteOcr)

        <div class="ocr-notice ocr-notice-warning">

            <strong>
                Almacenamiento académico completado.
                Cierre documental pendiente.
            </strong>

            <div>

                Los registros académicos correspondientes
                al documento ya fueron almacenados en SIGLAC.

                El documento continúa en revisión hasta
                que un usuario autorizado ejecute el cierre
                documental definitivo.

                No se permite repetir el almacenamiento
                ni modificar los resultados que originaron
                los registros existentes.

            </div>

        </div>

    {{-- DOCUMENTO NO ACADÉMICO --}}

    @elseif (!$esDocumentoAcademicoOcr)

        <div class="ocr-notice ocr-notice-info">

            <strong>
                Almacenamiento académico no aplicable
            </strong>

            <div>

                El tipo documental actual no corresponde
                a las actas o certificados contemplados
                en el flujo de almacenamiento académico
                mediante OCR.

            </div>

        </div>

    {{-- DOCUMENTO RECHAZADO --}}

    @elseif ($digitalizacion->estado_revision === 'rechazado')

        <div class="ocr-notice ocr-notice-warning">

            <strong>
                Revisión documental rechazada
            </strong>

            <div>

                El documento no se encuentra habilitado
                para continuar con el almacenamiento
                académico mediante el flujo actual.

            </div>

        </div>

    {{-- DOCUMENTO PENDIENTE DE ALMACENAMIENTO --}}

    @else

        <div class="ocr-notice ocr-notice-info">

            <strong>
                Almacenamiento académico pendiente
            </strong>

            <div>

                El reconocimiento OCR y la revisión
                documental no constituyen por sí mismos
                un almacenamiento académico definitivo.

                Para completar el proceso, corresponde
                revisar la información, confirmar las
                coincidencias académicas, validar la
                selección y autorizar su almacenamiento.

                El cierre documental se realizará
                posteriormente mediante una operación
                independiente.

            </div>

        </div>

    @endif

    {{-- INDICADORES DOCUMENTALES --}}

    <div class="ocr-grid">

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Almacenamiento académico
            </div>

            <span class="badge {{ $estadoAlmacenamientoOcr[1] }}">

                {{ $estadoAlmacenamientoOcr[0] }}

            </span>

        </div>

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Cierre documental
            </div>

            <span class="badge {{ $estadoCierreOcr[1] }}">

                {{ $estadoCierreOcr[0] }}

            </span>

        </div>

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Integridad académica al cierre
            </div>

            @if ($documentoCerradoOcr)

                <span class="badge badge-success">
                    Verificada
                </span>

            @elseif ($estadoDocumentalInconsistenteOcr)

                <span class="badge badge-danger">
                    Requiere verificación
                </span>

            @elseif (!$esDocumentoAcademicoOcr)

                <span class="badge badge-neutral">
                    No aplicable
                </span>

            @else

                <span class="badge badge-neutral">
                    Pendiente de cierre
                </span>

            @endif

        </div>

        <div class="ocr-detail">

            <div class="ocr-detail-label">
                Modificación de información OCR
            </div>

            @if ($soloLecturaOcr)

                <span class="badge badge-info">
                    Bloqueada
                </span>

            @else

                <span class="badge badge-neutral">
                    Según estado y permisos
                </span>

            @endif

        </div>

    </div>

    {{-- TRAZABILIDAD DEL ALMACENAMIENTO ACADÉMICO --}}

    @if ($documentoAlmacenadoOcr)

        <div class="ocr-trazabilidad">

            <h4>
                Trazabilidad del almacenamiento académico
            </h4>

            <div class="ocr-grid">

                @foreach ($detallesPersistenciaOcr as $etiqueta => $valor)

                    <div class="ocr-detail">

                        <div class="ocr-detail-label">
                            {{ $etiqueta }}
                        </div>

                        <div class="ocr-detail-value">

                            {{ $mostrarValorOcr($valor) }}

                        </div>

                    </div>

                @endforeach

            </div>

        </div>

    @endif

    {{-- TRAZABILIDAD DEL CIERRE DOCUMENTAL --}}

    @if ($documentoCerradoOcr)

        <div class="ocr-trazabilidad">

            <h4>
                Trazabilidad del cierre documental definitivo
            </h4>

            <div class="ocr-grid">

                @foreach ($detallesCierreOcr as $etiqueta => $valor)

                    <div class="ocr-detail">

                        <div class="ocr-detail-label">
                            {{ $etiqueta }}
                        </div>

                        <div class="ocr-detail-value">

                            {{ $mostrarValorOcr($valor) }}

                        </div>

                    </div>

                @endforeach

            </div>

            <div class="ocr-observaciones">

                <div class="ocr-detail-label">
                    Observaciones del cierre documental
                </div>

                <div class="ocr-observaciones-contenido">{{ $observacionCierreOcr }}</div>

            </div>

        </div>

    @endif

    {{-- AVISO DE PROTECCIÓN DOCUMENTAL --}}

    @if ($soloLecturaOcr)

        <div class="ocr-proteccion">

            <div>

                <strong>
                    Documento protegido en modo de solo lectura
                </strong>

                @if ($documentoCerradoOcr)

                    El documento ha completado el flujo
                    de almacenamiento académico y cierre
                    documental.

                    No se permite repetir el almacenamiento,
                    modificar la revisión OCR ni ejecutar
                    nuevamente el cierre definitivo.

                @elseif ($cierreDocumentalPendienteOcr)

                    Los resultados OCR y la selección
                    académica almacenada permanecen protegidos.

                    El cierre documental constituye una
                    operación independiente, sujeta a
                    autorización y verificación del servidor.

                @elseif ($estadoDocumentalInconsistenteOcr)

                    Las operaciones de modificación
                    permanecen bloqueadas hasta verificar
                    la consistencia documental.

                @else

                    El estado actual del documento
                    no permite realizar modificaciones
                    mediante este flujo.

                @endif

            </div>

        </div>

    @endif

    {{-- ACCIONES DE CONFIRMACIÓN Y CIERRE DOCUMENTAL --}}

    <div class="ocr-actions" style="margin-top: 20px;">

        @if (
            $puedeConsultarConfirmacionOcr
            && !$estadoDocumentalInconsistenteOcr
        )

            @if ($documentoCerradoOcr)

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.confirmacion',
                        $digitalizacion
                    ) }}"
                    class="btn btn-primary"
                >
                    Consultar información académica y cierre
                </a>

            @elseif ($cierreDocumentalPendienteOcr)

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.confirmacion',
                        $digitalizacion
                    ) }}"
                    class="btn btn-primary"
                >

                    @if ($puedeCerrarDesdeEstadoOcr)

                        Continuar al cierre documental

                    @else

                        Consultar almacenamiento académico

                    @endif

                </a>

            @endif

        @elseif (
            !$soloLecturaOcr
            && $esDocumentoAcademicoOcr
            && $puedeRevisar
        )

            <a
                href="{{ route(
                    'digitalizaciones.ocr.revision',
                    $digitalizacion
                ) }}"
                class="btn btn-primary"
            >
                Continuar flujo de revisión académica
            </a>

        @endif

        <a
            href="{{ route(
                'digitalizaciones.ocr.estado',
                $digitalizacion
            ) }}"
            class="btn btn-secondary"
        >
            Actualizar estado documental
        </a>

    </div>

    {{-- INFORMACIÓN SOBRE AUTORIZACIÓN DEL CIERRE --}}

    @if (
        $cierreDocumentalPendienteOcr
        && !$estadoDocumentalInconsistenteOcr
    )

        @if ($puedeCerrarDesdeEstadoOcr)

            <p class="ocr-muted" style="margin-top: 12px;">

                El cierre definitivo se realizará desde
                la interfaz de confirmación académica.

                Será necesario autorizar expresamente
                la operación y superar las verificaciones
                de integridad correspondientes.

            </p>

        @elseif ($puedeConsultarConfirmacionOcr)

            <p class="ocr-muted" style="margin-top: 12px;">

                Puede consultar la información académica
                almacenada.

                La disponibilidad del cierre definitivo
                será determinada por el servidor en la
                interfaz de confirmación académica.

            </p>

        @else

            <p class="ocr-muted" style="margin-top: 12px;">

                El acceso a la confirmación académica
                no se encuentra disponible con el estado
                y los permisos actuales.

            </p>

        @endif

    @endif

</div>

{{-- HISTORIAL DE PROCESAMIENTOS --}}

<div class="card ocr-section">

    <h3>4. Historial de procesamientos</h3>

    <div class="ocr-table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>ID</th>
                    <th>Proveedor</th>
                    <th>Estado</th>
                    <th>Solicitado por</th>
                    <th>Fecha de registro</th>
                    <th>Inicio</th>
                    <th>Finalización</th>
                    <th>Consultas</th>
                    <th>Observaciones</th>

                </tr>

            </thead>

            <tbody>

                @forelse ($procesamientos as $procesamiento)

                    @php

                        $claseEstado = match (
                            $procesamiento->estado
                        ) {

                            'completado' =>
                                'badge-success',

                            'error' =>
                                'badge-danger',

                            'procesando',
                            'iniciando' =>
                                'badge-info',

                            'pendiente' =>
                                'badge-warning',

                            default =>
                                'badge-neutral',

                        };

                    @endphp

                    <tr>

                        <td>
                            #{{ $procesamiento->id }}
                        </td>

                        <td>
                            {{ strtoupper($procesamiento->proveedor) }}
                        </td>

                        <td>

                            <span class="badge {{ $claseEstado }}">

                                {{ $procesamiento->estado_label }}

                            </span>

                        </td>

                        <td>

                            {{ $procesamiento->createdBy?->name
                                ?? 'No disponible' }}

                        </td>

                        <td>

                            {{ $procesamiento->created_at
                                ?->format('d/m/Y H:i:s') }}

                        </td>

                        <td>

                            {{ $procesamiento->fecha_inicio
                                ?->format('d/m/Y H:i:s')
                                ?? 'Pendiente' }}

                        </td>

                        <td>

                            {{ $procesamiento->fecha_fin
                                ?->format('d/m/Y H:i:s')
                                ?? 'Pendiente' }}

                        </td>

                        <td>
                            {{ $procesamiento->consultas }}
                        </td>

                        <td>

                            @if ($procesamiento->error)

                                <div class="ocr-error">

                                    {{ $procesamiento->error }}

                                </div>

                            @else

                                <span class="ocr-muted">

                                    Sin observaciones

                                </span>

                            @endif

                            @if (
                                $procesamiento->limpieza_pendiente
                                && $procesamiento->estaFinalizado()
                            )

                                <div class="ocr-muted">

                                    Limpieza de recursos
                                    externos pendiente.

                                </div>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="9">

                            No existen procesamientos OCR
                            registrados para este documento.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if ($procesamientos->hasPages())

        <div class="ocr-pagination">

            {{ $procesamientos->links() }}

        </div>

    @endif

</div>

@endsection