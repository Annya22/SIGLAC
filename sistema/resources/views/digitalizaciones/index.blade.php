@extends('layouts.app')

@section('title', 'Digitalizaciones | SIGLAC')

@section('content')

<style>
    .search-bar {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .search-input {
        width: 100%;
        max-width: 520px;
        padding: 10px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 7px;
        font-size: 14px;
        outline: none;
    }

    .search-input:focus {
        border-color: #17365d;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .main-text {
        font-weight: 600;
        color: #101828;
        overflow-wrap: anywhere;
    }

    .secondary-text {
        margin-top: 4px;
        color: #667085;
        font-size: 12px;
        line-height: 1.5;
    }

    .empty-text {
        color: #667085;
        font-size: 13px;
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

    .ocr-status-box {
        padding: 15px 18px;
        margin-bottom: 20px;
        border-radius: 8px;
        border: 1px solid #d0d5dd;
        background: #ffffff;
    }

    .ocr-status-box strong {
        color: #17365d;
    }

    .ocr-status-box p {
        font-size: 13px;
        color: #667085;
        margin: 7px 0 0;
        line-height: 1.6;
    }

    .document-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
        align-items: center;
        min-width: 190px;
    }

    .document-actions .btn {
        font-size: 12px;
        padding: 8px 11px;
    }

    .document-actions form {
        margin: 0;
    }

    .pagination-container {
        margin-top: 20px;
    }

    .documental-guide {
        padding: 16px 18px;
        margin-bottom: 20px;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .documental-guide h3 {
        margin: 0 0 12px;
        color: #17365d;
        font-size: 15px;
    }

    .documental-guide p {
        margin: 8px 0 0;
        color: #667085;
        font-size: 13px;
        line-height: 1.6;
    }

    .documental-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .documental-state {
        min-width: 145px;
        line-height: 1.6;
    }

    .documental-state .badge {
        display: inline-block;
        max-width: 100%;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .documental-protection {
        margin-top: 8px;
        padding: 7px 9px;
        border-radius: 6px;
        border: 1px solid #d0d5dd;
        background: #f2f4f7;
        color: #344054;
        font-size: 11px;
        line-height: 1.5;
    }

    .documental-protection strong {
        display: block;
        margin-bottom: 3px;
    }

    .documental-warning-text {
        color: #b54708;
    }

    .documental-danger-text {
        color: #b42318;
    }

    .documental-success-text {
        color: #027a48;
    }

    .document-row-pending > td:first-child {
        border-left: 4px solid #b54708;
    }

    .document-row-closed > td:first-child {
        border-left: 4px solid #027a48;
    }

    .document-row-inconsistent > td:first-child {
        border-left: 4px solid #b42318;
    }

    .document-actions-note {
        flex-basis: 100%;
        font-size: 11px;
        line-height: 1.5;
        color: #667085;
    }

    @media (max-width: 768px) {

        .search-input {
            max-width: 100%;
        }

        .documental-guide {
            padding: 12px;
        }

        .documental-legend {
            align-items: flex-start;
        }

    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | Usuario autenticado y permisos
    |--------------------------------------------------------------------------
    */

    $usuarioDigitalizaciones = auth()->user();

    $usuarioActivoDigitalizaciones =
        $usuarioDigitalizaciones
        && $usuarioDigitalizaciones->activo;

    $permisoVerDigitalizaciones =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'digitalizaciones.ver'
        );

    $permisoCrearDigitalizaciones =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'digitalizaciones.crear'
        );

    $permisoProcesarOcr =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'digitalizaciones.procesar_ocr'
        );

    $permisoRevisarDigitalizaciones =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'digitalizaciones.revisar'
        );

    $permisoDescargarDigitalizaciones =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'digitalizaciones.descargar'
        );

    $permisoCambiarEstadoDigitalizaciones =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'digitalizaciones.cambiar_estado'
        );

    $permisoVerEstudiantes =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'estudiantes.ver'
        );

    $permisoConsultarCertificados =

        $usuarioActivoDigitalizaciones

        && $usuarioDigitalizaciones->hasPermission(
            'certificados.ver'
        )

        && $usuarioDigitalizaciones->hasPermission(
            'certificados.editar'
        );

    /*
    |--------------------------------------------------------------------------
    | Catálogo de estados OCR
    |--------------------------------------------------------------------------
    */

    $estadosOcr = [

        'pendiente' => [
            'Pendiente',
            'badge-warning',
        ],

        'procesando' => [
            'Procesando',
            'badge-info',
        ],

        'procesado' => [
            'Procesado',
            'badge-success',
        ],

        'error' => [
            'Error',
            'badge-danger',
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | Catálogo de estados de revisión
    |--------------------------------------------------------------------------
    */

    $estadosRevision = [

        'pendiente' => [
            'Pendiente',
            'badge-warning',
        ],

        'en_revision' => [
            'En revisión',
            'badge-info',
        ],

        'validado' => [
            'Validado',
            'badge-success',
        ],

        'rechazado' => [
            'Rechazado',
            'badge-danger',
        ],

    ];

    /*
    |--------------------------------------------------------------------------
    | Tipos documentales académicos
    |--------------------------------------------------------------------------
    */

    $tiposDocumentalesAcademicos = [

        'acta_historica',

        'acta_subsanacion',

        'certificado_historico',

    ];

@endphp

{{-- ENCABEZADO PRINCIPAL --}}

<div class="page-header">

    <div>

        <h2>Documentos digitalizados</h2>

        <p>

            Repositorio de documentos históricos,
            reconocimiento OCR, almacenamiento académico
            y seguimiento documental.

        </p>

    </div>

    @if ($permisoCrearDigitalizaciones)

        <a
            href="{{ route('digitalizaciones.create') }}"
            class="btn btn-primary"
        >
            + Digitalizar documento
        </a>

    @endif

</div>

{{-- ERRORES DE VALIDACIÓN --}}

@if ($errors->any())

    <div class="alert alert-error">

        @foreach ($errors->all() as $error)

            <div>{{ $error }}</div>

        @endforeach

    </div>

@endif

{{-- DISPONIBILIDAD DEL SERVICIO OCR --}}

<div class="ocr-status-box">

    <strong>
        Servicio de reconocimiento documental
    </strong>

    @if ($ocrHabilitado)

        <span class="badge badge-success">
            OCR habilitado
        </span>

        <p>

            Puede solicitar el reconocimiento documental
            desde la opción Gestionar OCR.

            La disponibilidad depende del proveedor
            configurado, los permisos del usuario
            y el estado documental.

            Los documentos protegidos no permiten
            iniciar nuevos procesamientos.

        </p>

    @else

        <span class="badge badge-warning">
            OCR deshabilitado
        </span>

        <p>

            El reconocimiento automático no se encuentra
            disponible.

            Puede continuar registrando, consultando
            y descargando documentos mediante las
            funcionalidades manuales de SIGLAC.

            Los resultados OCR existentes pueden consultarse
            y continuar su flujo documental cuando
            el estado y los permisos lo permitan.

        </p>

    @endif

</div>

{{-- GUÍA DE ESTADOS DOCUMENTALES --}}

<div class="documental-guide">

    <h3>
        Seguimiento del almacenamiento y cierre documental
    </h3>

    <div class="documental-legend">

        <span class="badge badge-neutral">
            Pendiente de revisión
        </span>

        <span class="badge badge-info">
            En revisión documental
        </span>

        <span class="badge badge-warning">
            Almacenado pendiente de cierre
        </span>

        <span class="badge badge-success">
            Validado definitivamente
        </span>

        <span class="badge badge-danger">
            Requiere verificación
        </span>

    </div>

    <p>

        El almacenamiento académico y el cierre documental
        son operaciones independientes.

        Los documentos almacenados o cerrados permanecen
        protegidos contra modificaciones dentro del flujo OCR.

        El cierre definitivo requiere autorización expresa
        y verificación de integridad.

    </p>

</div>

{{-- LISTADO PRINCIPAL --}}

<div class="card">

    {{-- FORMULARIO DE BÚSQUEDA --}}

    <form
        method="GET"
        action="{{ route('digitalizaciones.index') }}"
        class="search-bar"
    >

        <input
            type="text"
            name="buscar"
            class="search-input"
            value="{{ $buscar }}"
            placeholder="Buscar por archivo, tipo, acta, institución o estado..."
        >

        <button
            type="submit"
            class="btn btn-primary"
        >
            Buscar
        </button>

        @if ($buscar !== '')

            <a
                href="{{ route('digitalizaciones.index') }}"
                class="btn btn-secondary"
            >
                Limpiar
            </a>

        @endif

    </form>

    {{-- TABLA DE DOCUMENTOS DIGITALIZADOS --}}

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>Documento</th>

                    <th>Tipo</th>

                    <th>Documento vinculado</th>

                    <th>OCR</th>

                    <th>Revisión</th>

                    <th>Almacenamiento académico</th>

                    <th>Cierre documental</th>

                    <th>Estado documental</th>

                    <th>Tamaño</th>

                    <th>Estado</th>

                    <th>Acciones</th>

                </tr>

            </thead>

            <tbody>

                @forelse ($digitalizaciones as $digitalizacion)

                    @php

                        /*
                        |--------------------------------------------------------------------------
                        | Tipo y estados básicos del documento
                        |--------------------------------------------------------------------------
                        */

                        $tipoDocumento =

                            $tiposDocumento[
                                $digitalizacion->tipo_documento
                            ]

                            ?? $digitalizacion->tipo_documento;

                        $estadoOcr =

                            $estadosOcr[
                                $digitalizacion->estado_ocr
                            ]

                            ?? [
                                'Desconocido',
                                'badge-neutral',
                            ];

                        $estadoRevision =

                            $estadosRevision[
                                $digitalizacion->estado_revision
                            ]

                            ?? [
                                'Desconocido',
                                'badge-neutral',
                            ];

                        $ocrEnCurso =

                            $digitalizacion->procesamiento_activo_id !== null

                            || $digitalizacion->estado_ocr === 'procesando';

                        /*
                        |--------------------------------------------------------------------------
                        | Tipo documental académico
                        |--------------------------------------------------------------------------
                        */

                        $esDocumentoAcademicoListado =

                            in_array(

                                $digitalizacion->tipo_documento,

                                $tiposDocumentalesAcademicos,

                                true

                            );

                        /*
                        |--------------------------------------------------------------------------
                        | Información documental registrada
                        |--------------------------------------------------------------------------
                        */

                        $datosExtraidosListado =

                            $digitalizacion->datos_extraidos;

                        $datosDocumentalesListado =

                            is_array($datosExtraidosListado)

                                ? $datosExtraidosListado

                                : [];

                        $persistenciaExistenteListado =

                            array_key_exists(

                                'persistencia_academica',

                                $datosDocumentalesListado

                            );

                        $cierreExistenteListado =

                            array_key_exists(

                                'cierre_documental',

                                $datosDocumentalesListado

                            );

                        $persistenciaAcademicaListado =

                            $datosDocumentalesListado[
                                'persistencia_academica'
                            ]

                            ?? [];

                        $persistenciaAcademicaListado =

                            is_array($persistenciaAcademicaListado)

                                ? $persistenciaAcademicaListado

                                : [];

                        $cierreDocumentalListado =

                            $datosDocumentalesListado[
                                'cierre_documental'
                            ]

                            ?? [];

                        $cierreDocumentalListado =

                            is_array($cierreDocumentalListado)

                                ? $cierreDocumentalListado

                                : [];

                        $resultadoPersistenciaListado =

                            $persistenciaAcademicaListado[
                                'resultado'
                            ]

                            ?? [];

                        $resultadoPersistenciaListado =

                            is_array($resultadoPersistenciaListado)

                                ? $resultadoPersistenciaListado

                                : [];

                        /*
                        |--------------------------------------------------------------------------
                        | Resultados OCR disponibles
                        |--------------------------------------------------------------------------
                        */

                        $resultadosDisponiblesListado =

                            $digitalizacion->estado_ocr === 'procesado'

                            && is_array(

                                $datosDocumentalesListado[
                                    'extraccion'
                                ]

                                ?? null

                            )

                            && is_array(

                                $datosDocumentalesListado[
                                    'normalizado'
                                ]

                                ?? null

                            );

                        /*
                        |--------------------------------------------------------------------------
                        | Almacenamiento académico
                        |--------------------------------------------------------------------------
                        */

                        $documentoAlmacenadoListado =

                            $persistenciaExistenteListado

                            && (

                                $persistenciaAcademicaListado[
                                    'persistido'
                                ]

                                ?? false

                            ) === true;

                        /*
                        |--------------------------------------------------------------------------
                        | Cierre documental definitivo
                        |--------------------------------------------------------------------------
                        */

                        $documentoCerradoListado =

                            $documentoAlmacenadoListado

                            && $cierreExistenteListado

                            && $digitalizacion->estado_revision === 'validado'

                            && (

                                $cierreDocumentalListado[
                                    'cierre_definitivo'
                                ]

                                ?? false

                            ) === true

                            && (

                                $cierreDocumentalListado[
                                    'integridad_verificada'
                                ]

                                ?? false

                            ) === true

                            && (

                                $persistenciaAcademicaListado[
                                    'cierre_documental_pendiente'
                                ]

                                ?? null

                            ) === false;

                        /*
                        |--------------------------------------------------------------------------
                        | Almacenamiento pendiente de cierre
                        |--------------------------------------------------------------------------
                        */

                        $cierreDocumentalPendienteListado =

                            $documentoAlmacenadoListado

                            && !$documentoCerradoListado

                            && !$cierreExistenteListado

                            && $digitalizacion->estado_revision === 'en_revision'

                            && (

                                $persistenciaAcademicaListado[
                                    'cierre_documental_pendiente'
                                ]

                                ?? false

                            ) === true;

                        /*
                        |--------------------------------------------------------------------------
                        | Protección documental
                        |--------------------------------------------------------------------------
                        */

                        $documentoProtegidoListado =

                            $persistenciaExistenteListado

                            || $cierreExistenteListado

                            || $documentoAlmacenadoListado

                            || $documentoCerradoListado

                            || $digitalizacion->estado_revision === 'validado';

                        $soloLecturaListado =

                            $documentoProtegidoListado

                            || !$digitalizacion->activo

                            || in_array(

                                $digitalizacion->estado_revision,

                                [
                                    'validado',
                                    'rechazado',
                                ],

                                true

                            );

                        /*
                        |--------------------------------------------------------------------------
                        | Estados documentales inconsistentes
                        |--------------------------------------------------------------------------
                        */

                        $estadoDocumentalInconsistenteListado =

                            $documentoProtegidoListado

                            && !$documentoCerradoListado

                            && !$cierreDocumentalPendienteListado;

                        /*
                        |--------------------------------------------------------------------------
                        | Indicador de almacenamiento académico
                        |--------------------------------------------------------------------------
                        */

                        if ($documentoAlmacenadoListado) {

                            $estadoAlmacenamientoListado = [

                                'Almacenado',

                                'badge-success',

                            ];

                        } elseif ($estadoDocumentalInconsistenteListado) {

                            $estadoAlmacenamientoListado = [

                                'Requiere verificación',

                                'badge-danger',

                            ];

                        } elseif (!$esDocumentoAcademicoListado) {

                            $estadoAlmacenamientoListado = [

                                'No aplicable',

                                'badge-neutral',

                            ];

                        } else {

                            $estadoAlmacenamientoListado = [

                                'Pendiente',

                                'badge-warning',

                            ];

                        }

                        /*
                        |--------------------------------------------------------------------------
                        | Indicador de cierre documental
                        |--------------------------------------------------------------------------
                        */

                        if ($documentoCerradoListado) {

                            $estadoCierreListado = [

                                'Cierre definitivo',

                                'badge-success',

                            ];

                        } elseif ($cierreDocumentalPendienteListado) {

                            $estadoCierreListado = [

                                'Pendiente de cierre',

                                'badge-warning',

                            ];

                        } elseif ($estadoDocumentalInconsistenteListado) {

                            $estadoCierreListado = [

                                'Requiere verificación',

                                'badge-danger',

                            ];

                        } elseif (!$esDocumentoAcademicoListado) {

                            $estadoCierreListado = [

                                'No aplicable',

                                'badge-neutral',

                            ];

                        } else {

                            $estadoCierreListado = [

                                'Pendiente de almacenamiento',

                                'badge-neutral',

                            ];

                        }

                        /*
                        |--------------------------------------------------------------------------
                        | Estado documental general
                        |--------------------------------------------------------------------------
                        */

                        $claseFilaDocumental = '';

                        if ($documentoCerradoListado) {

                            $estadoDocumentalListado = [

                                'Validado definitivamente',

                                'badge-success',

                            ];

                            $claseFilaDocumental =
                                'document-row-closed';

                        } elseif ($estadoDocumentalInconsistenteListado) {

                            $estadoDocumentalListado = [

                                'Requiere verificación',

                                'badge-danger',

                            ];

                            $claseFilaDocumental =
                                'document-row-inconsistent';

                        } elseif ($cierreDocumentalPendienteListado) {

                            $estadoDocumentalListado = [

                                'Almacenado pendiente de cierre',

                                'badge-warning',

                            ];

                            $claseFilaDocumental =
                                'document-row-pending';

                        } elseif (
                            $digitalizacion->estado_revision === 'rechazado'
                        ) {

                            $estadoDocumentalListado = [

                                'Revisión rechazada',

                                'badge-danger',

                            ];

                        } elseif (
                            $digitalizacion->estado_revision === 'en_revision'
                        ) {

                            $estadoDocumentalListado = [

                                'En revisión documental',

                                'badge-info',

                            ];

                        } else {

                            $estadoDocumentalListado = [

                                'Pendiente de revisión',

                                'badge-neutral',

                            ];

                        }

                        /*
                        |--------------------------------------------------------------------------
                        | Permisos de navegación
                        |--------------------------------------------------------------------------
                        */

                        $puedeConsultarRevisionListado =

                            $permisoVerDigitalizaciones

                            && $permisoRevisarDigitalizaciones

                            && $resultadosDisponiblesListado;

                        $puedeConsultarConfirmacionListado =

                            $permisoVerDigitalizaciones

                            && $permisoRevisarDigitalizaciones

                            && $permisoVerEstudiantes

                            && $esDocumentoAcademicoListado

                            && $digitalizacion->estado_ocr === 'procesado'

                            && !$estadoDocumentalInconsistenteListado

                            && (

                                $documentoAlmacenadoListado

                                || $documentoCerradoListado

                            );

                        /*
                        |--------------------------------------------------------------------------
                        | Acceso al cierre documental
                        |--------------------------------------------------------------------------
                        |
                        | Este indicador solo permite navegar hacia la
                        | confirmación académica.
                        |
                        | La autorización efectiva del cierre corresponde
                        | al controlador y al servicio de cierre documental.
                        |
                        */

                        $puedeAccederCierreListado =

                            $puedeConsultarConfirmacionListado

                            && $cierreDocumentalPendienteListado

                            && $digitalizacion->activo

                            && !$ocrEnCurso;

                        /*
                        |--------------------------------------------------------------------------
                        | Cambio del estado administrativo
                        |--------------------------------------------------------------------------
                        */

                        $puedeCambiarEstadoListado =

                            $permisoCambiarEstadoDigitalizaciones

                            && !$documentoProtegidoListado

                            && !$estadoDocumentalInconsistenteListado

                            && !$ocrEnCurso;

                        /*
                        |--------------------------------------------------------------------------
                        | Datos de trazabilidad
                        |--------------------------------------------------------------------------
                        */

                        $fechaAlmacenamientoListado =

                            $persistenciaAcademicaListado[
                                'almacenado_en'
                            ]

                            ?? null;

                        $fechaCierreListado =

                            $cierreDocumentalListado[
                                'cerrado_en'
                            ]

                            ?? null;

                        $totalEstudiantesListado =

                            $resultadoPersistenciaListado[
                                'total_estudiantes'
                            ]

                            ?? null;

                        $totalPeriodosListado =

                            $resultadoPersistenciaListado[
                                'total_periodos'
                            ]

                            ?? null;

                    @endphp

                    <tr class="{{ $claseFilaDocumental }}">

                        {{-- DOCUMENTO ORIGINAL --}}

                        <td>

                            <div class="main-text">

                                {{ $digitalizacion->nombre_original }}

                            </div>

                            <div class="secondary-text">

                                {{ strtoupper(

                                    pathinfo(

                                        $digitalizacion->nombre_original,

                                        PATHINFO_EXTENSION

                                    )

                                ) }}

                            </div>

                            @if ($digitalizacion->createdBy)

                                <div class="secondary-text">

                                    Registrado por:

                                    {{ $digitalizacion->createdBy->name }}

                                </div>

                            @endif

                            <div class="secondary-text">

                                {{ $digitalizacion->created_at
                                    ?->format('d/m/Y') }}

                            </div>

                        </td>

                        {{-- TIPO DOCUMENTAL --}}

                        <td>

                            {{ $tipoDocumento }}

                        </td>

                        {{-- DOCUMENTO VINCULADO --}}

                        <td>

                            @if ($digitalizacion->acta)

                                <div class="main-text">

                                    {{ $digitalizacion->acta->numero_acta
                                        ?: 'Acta sin número' }}

                                </div>

                                <div class="secondary-text">

                                    Año:

                                    {{ $digitalizacion->acta->anio }}

                                </div>

                                @if (
                                    $digitalizacion->acta->institucionEducativa
                                )

                                    <div class="secondary-text">

                                        {{ $digitalizacion
                                            ->acta
                                            ->institucionEducativa
                                            ->nombre }}

                                    </div>

                                @endif

                            @endif

                            @if ($digitalizacion->certificado_vinculado_id)

                                <div class="secondary-text">

                                    <strong>

                                        Certificado histórico vinculado

                                    </strong>

                                </div>

                                @if (
                                    $permisoConsultarCertificados

                                    && !$documentoProtegidoListado
                                )

                                    <div class="secondary-text">

                                        <a href="{{ route(

                                            'certificados.edit',

                                            $digitalizacion
                                                ->certificado_vinculado_id

                                        ) }}">

                                            Consultar certificado

                                        </a>

                                    </div>

                                @elseif ($documentoProtegidoListado)

                                    <div class="secondary-text">

                                        Vinculación académica protegida.

                                    </div>

                                @endif

                            @endif

                            @if (

                                !$digitalizacion->acta

                                && !$digitalizacion->certificado_vinculado_id

                            )

                                <span class="empty-text">

                                    Pendiente de vinculación

                                </span>

                            @endif

                        </td>

                        {{-- ESTADO OCR --}}

                        <td>

                            <span class="badge {{ $estadoOcr[1] }}">

                                {{ $estadoOcr[0] }}

                            </span>

                            @if ($digitalizacion->motor_ocr)

                                <div class="secondary-text">

                                    Motor:

                                    {{ strtoupper(
                                        $digitalizacion->motor_ocr
                                    ) }}

                                </div>

                            @endif

                            @if ($digitalizacion->confianza_ocr !== null)

                                <div class="secondary-text">

                                    Confianza:

                                    {{ number_format(

                                        (float) $digitalizacion->confianza_ocr,

                                        2

                                    ) }} %

                                </div>

                            @endif

                            @if ($digitalizacion->numero_paginas !== null)

                                <div class="secondary-text">

                                    Páginas:

                                    {{ $digitalizacion->numero_paginas }}

                                </div>

                            @endif

                            @if ($ocrEnCurso)

                                <div class="secondary-text">

                                    Procesamiento activo.

                                </div>

                            @endif

                        </td>

                        {{-- ESTADO DE REVISIÓN --}}

                        <td>

                            <span class="badge {{ $estadoRevision[1] }}">

                                {{ $estadoRevision[0] }}

                            </span>

                            @if ($documentoCerradoListado)

                                <div class="secondary-text documental-success-text">

                                    Cierre definitivo registrado.

                                </div>

                            @elseif ($cierreDocumentalPendienteListado)

                                <div class="secondary-text documental-warning-text">

                                    Pendiente de cierre definitivo.

                                </div>

                            @elseif ($estadoDocumentalInconsistenteListado)

                                <div class="secondary-text documental-danger-text">

                                    Estado pendiente de verificación.

                                </div>

                            @endif

                        </td>

                        {{-- ALMACENAMIENTO ACADÉMICO --}}

                        <td class="documental-state">

                            <span class="badge {{ $estadoAlmacenamientoListado[1] }}">

                                {{ $estadoAlmacenamientoListado[0] }}

                            </span>

                            @if ($documentoAlmacenadoListado)

                                @if (is_numeric($totalEstudiantesListado))

                                    <div class="secondary-text">

                                        Estudiantes:

                                        {{ $totalEstudiantesListado }}

                                    </div>

                                @endif

                                @if (is_numeric($totalPeriodosListado))

                                    <div class="secondary-text">

                                        Periodos:

                                        {{ $totalPeriodosListado }}

                                    </div>

                                @endif

                                @if (
                                    is_string($fechaAlmacenamientoListado)

                                    && trim($fechaAlmacenamientoListado) !== ''
                                )

                                    <div class="secondary-text">

                                        Fecha:

                                        {{ $fechaAlmacenamientoListado }}

                                    </div>

                                @endif

                                <div class="secondary-text">

                                    Información almacenada protegida.

                                </div>

                            @endif

                        </td>

                        {{-- CIERRE DOCUMENTAL --}}

                        <td class="documental-state">

                            <span class="badge {{ $estadoCierreListado[1] }}">

                                {{ $estadoCierreListado[0] }}

                            </span>

                            @if ($documentoCerradoListado)

                                <div class="secondary-text documental-success-text">

                                    Integridad verificada al cierre.

                                </div>

                                @if (

                                    is_string($fechaCierreListado)

                                    && trim($fechaCierreListado) !== ''

                                )

                                    <div class="secondary-text">

                                        Fecha:

                                        {{ $fechaCierreListado }}

                                    </div>

                                @endif

                            @elseif ($cierreDocumentalPendienteListado)

                                <div class="secondary-text documental-warning-text">

                                    Requiere autorización definitiva.

                                </div>

                            @elseif ($estadoDocumentalInconsistenteListado)

                                <div class="secondary-text documental-danger-text">

                                    No ejecutar nuevamente el almacenamiento.

                                </div>

                            @endif

                        </td>

                        {{-- ESTADO DOCUMENTAL GENERAL --}}

                        <td class="documental-state">

                            <span class="badge {{ $estadoDocumentalListado[1] }}">

                                {{ $estadoDocumentalListado[0] }}

                            </span>

                            @if ($documentoProtegidoListado)

                                <div class="documental-protection">

                                    <strong>

                                        Documento protegido

                                    </strong>

                                    @if ($documentoCerradoListado)

                                        Solo lectura.

                                        Cierre definitivo.

                                    @elseif ($cierreDocumentalPendienteListado)

                                        Solo lectura de los datos almacenados.

                                        Cierre pendiente.

                                    @else

                                        Modificaciones bloqueadas.

                                        Requiere verificación.

                                    @endif

                                </div>

                            @elseif ($soloLecturaListado)

                                <div class="documental-protection">

                                    <strong>

                                        Solo lectura

                                    </strong>

                                    @if (!$digitalizacion->activo)

                                        Documento inactivo.

                                    @else

                                        Según estado de revisión.

                                    @endif

                                </div>

                            @endif

                        </td>

                        {{-- TAMAÑO DEL ARCHIVO --}}

                        <td>

                            {{ number_format(

                                $digitalizacion->tamanio_bytes / 1024 / 1024,

                                2

                            ) }} MB

                        </td>

                        {{-- ESTADO ADMINISTRATIVO --}}

                        <td>

                            @if ($digitalizacion->activo)

                                <span class="badge badge-success">

                                    Activo

                                </span>

                            @else

                                <span class="badge badge-danger">

                                    Inactivo

                                </span>

                            @endif

                            @if ($documentoProtegidoListado)

                                <div class="secondary-text">

                                    Cambio de estado restringido.

                                </div>

                            @endif

                        </td>

                        {{-- ACCIONES DISPONIBLES --}}

                        <td>

                            <div class="document-actions">

                                {{-- CONSULTA DEL ESTADO OCR --}}

                                @if ($permisoVerDigitalizaciones)

                                    <a
                                        href="{{ route(

                                            'digitalizaciones.ocr.estado',

                                            $digitalizacion

                                        ) }}"
                                        class="btn {{ $soloLecturaListado
                                            ? 'btn-secondary'
                                            : 'btn-primary' }}"
                                    >

                                        @if ($documentoProtegidoListado)

                                            Consultar estado OCR

                                        @elseif (
                                            $permisoProcesarOcr

                                            && !$soloLecturaListado
                                        )

                                            Gestionar OCR

                                        @else

                                            Estado OCR

                                        @endif

                                    </a>

                                @endif

                                {{-- CONSULTA Y REVISIÓN DOCUMENTAL --}}

                                @if ($puedeConsultarRevisionListado)

                                    <a
                                        href="{{ route(

                                            'digitalizaciones.ocr.revision',

                                            $digitalizacion

                                        ) }}"
                                        class="btn btn-secondary"
                                    >

                                        @if ($soloLecturaListado)

                                            Consultar revisión

                                        @elseif (
                                            $digitalizacion->estado_revision
                                            === 'en_revision'
                                        )

                                            Continuar revisión

                                        @else

                                            Revisar OCR

                                        @endif

                                    </a>

                                @endif

                                {{-- CONFIRMACIÓN ACADÉMICA Y CIERRE --}}

                                @if ($puedeConsultarConfirmacionListado)

                                    @if ($documentoCerradoListado)

                                        <a
                                            href="{{ route(

                                                'digitalizaciones.ocr.confirmacion',

                                                $digitalizacion

                                            ) }}"
                                            class="btn btn-secondary"
                                        >

                                            Consultar cierre

                                        </a>

                                    @elseif ($puedeAccederCierreListado)

                                        <a
                                            href="{{ route(

                                                'digitalizaciones.ocr.confirmacion',

                                                $digitalizacion

                                            ) }}"
                                            class="btn btn-primary"
                                        >

                                            Ir al cierre documental

                                        </a>

                                        <span class="document-actions-note">

                                            Sujeto a autorización
                                            y verificación del servidor.

                                        </span>

                                    @else

                                        <a
                                            href="{{ route(

                                                'digitalizaciones.ocr.confirmacion',

                                                $digitalizacion

                                            ) }}"
                                            class="btn btn-secondary"
                                        >

                                            Consultar almacenamiento

                                        </a>

                                    @endif

                                @endif

                                {{-- DESCARGA DEL ARCHIVO ORIGINAL --}}

                                @if ($permisoDescargarDigitalizaciones)

                                    <a
                                        href="{{ route(

                                            'digitalizaciones.descargar',

                                            $digitalizacion

                                        ) }}"
                                        class="btn btn-secondary"
                                    >

                                        Descargar

                                    </a>

                                @endif

                                {{-- CAMBIO DE ESTADO ADMINISTRATIVO --}}

                                @if ($permisoCambiarEstadoDigitalizaciones)

                                    @if ($documentoProtegidoListado)

                                        <span class="document-actions-note">

                                            Activación y desactivación
                                            restringidas por protección
                                            documental.

                                        </span>

                                    @elseif ($ocrEnCurso)

                                        <span class="document-actions-note">

                                            Procesamiento activo.

                                            Cambio de estado no disponible.

                                        </span>

                                    @elseif ($puedeCambiarEstadoListado)

                                        <form
                                            method="POST"
                                            action="{{ route(

                                                'digitalizaciones.cambiar-estado',

                                                $digitalizacion

                                            ) }}"
                                            onsubmit="return confirm('¿Desea cambiar el estado del documento?');"
                                        >

                                            @csrf

                                            @method('PATCH')

                                            @if ($digitalizacion->activo)

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger"
                                                >

                                                    Desactivar

                                                </button>

                                            @else

                                                <button
                                                    type="submit"
                                                    class="btn btn-success"
                                                >

                                                    Activar

                                                </button>

                                            @endif

                                        </form>

                                    @endif

                                @endif

                                {{-- AVISO DE INCONSISTENCIA DOCUMENTAL --}}

                                @if ($estadoDocumentalInconsistenteListado)

                                    <span class="document-actions-note documental-danger-text">

                                        Verificar el estado documental
                                        antes de realizar cualquier
                                        operación de modificación.

                                    </span>

                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="11">

                            @if ($buscar !== '')

                                No se encontraron documentos
                                con ese criterio de búsqueda.

                            @else

                                No existen documentos
                                digitalizados registrados.

                            @endif

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- PAGINACIÓN --}}

    @if ($digitalizaciones->hasPages())

        <div class="pagination-container">

            {{ $digitalizaciones->links() }}

        </div>

    @endif

</div>

@endsection