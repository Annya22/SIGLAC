@extends('layouts.app')

@section('title', 'Revisión documental | SIGLAC')

@section('content')

<style>
    .rv-section {
        margin-bottom: 22px;
    }

    .rv-section h3 {
        margin: 0 0 18px;
        color: #17365d;
        font-size: 17px;
    }

    .rv-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 18px;
    }

    .rv-field {
        border: 1px solid #e5e7eb;
        padding: 14px;
        border-radius: 8px;
    }

    .rv-field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 8px;
    }

    .rv-input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d0d5dd;
        border-radius: 6px;
        font-size: 14px;
        background: white;
        color: #101828;
        box-sizing: border-box;
    }

    .rv-input:focus {
        outline: none;
        border-color: #17365d;
    }

    .rv-input:disabled,
    .rv-input[readonly] {
        background: #f2f4f7;
        color: #344054;
    }

    .rv-muted {
        font-size: 12px;
        color: #667085;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .rv-original {
        font-size: 12px;
        background: #f8fafc;
        border-radius: 6px;
        padding: 9px;
        margin: 9px 0;
        overflow-wrap: anywhere;
    }

    .rv-warning {
        padding: 15px;
        background: #fffaeb;
        border: 1px solid #fedf89;
        color: #93370d;
        border-radius: 8px;
        margin-bottom: 18px;
        line-height: 1.6;
        font-size: 13px;
    }

    .rv-info {
        padding: 15px;
        background: #eff8ff;
        border: 1px solid #b2ddff;
        color: #1849a9;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.6;
    }

    .rv-success {
        padding: 15px;
        background: #ecfdf3;
        border: 1px solid #abefc6;
        color: #067647;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.6;
    }

    .rv-danger {
        padding: 15px;
        background: #fef3f2;
        border: 1px solid #fecdca;
        color: #b42318;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.6;
    }

    .rv-protection {
        border-left: 5px solid #667085;
    }

    .rv-protection-pending {
        border-left-color: #dc6803;
    }

    .rv-protection-closed {
        border-left-color: #079455;
    }

    .rv-protection-inconsistent {
        border-left-color: #d92d20;
    }

    .rv-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
    }

    .rv-badge-neutral {
        background: #f2f4f7;
        color: #475467;
    }

    .rv-badge-info {
        background: #eff8ff;
        color: #175cd3;
    }

    .rv-badge-warning {
        background: #fffaeb;
        color: #b54708;
    }

    .rv-badge-success {
        background: #ecfdf3;
        color: #027a48;
    }

    .rv-badge-danger {
        background: #fef3f2;
        color: #b42318;
    }

    .rv-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        margin-top: 15px;
    }

    .rv-table {
        overflow-x: auto;
    }

    .rv-table input {
        min-width: 140px;
    }

    .rv-table th,
    .rv-table td {
        padding: 9px;
        vertical-align: top;
    }

    .rv-source {
        max-height: 400px;
        overflow: auto;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        background: #f8fafc;
        padding: 15px;
        border: 1px solid #e5e7eb;
        border-radius: 7px;
        font-size: 13px;
        line-height: 1.6;
    }

    .rv-details {
        margin: 12px 0;
        padding: 12px;
        border: 1px solid #e5e7eb;
        border-radius: 7px;
    }

    .rv-details summary {
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        color: #17365d;
    }

    .rv-status {
        font-size: 12px;
        font-weight: 600;
        color: #475467;
    }

    .rv-low {
        color: #b54708;
    }

    .rv-good {
        color: #027a48;
    }

    .rv-bad {
        color: #b42318;
    }

    .rv-save {
        margin-top: 20px;
    }

    .rv-counter {
        font-size: 13px;
        color: #667085;
    }

    .rv-readonly-label {
        font-size: 12px;
        font-weight: 600;
        color: #475467;
        margin-top: 8px;
    }

    .rv-traceability {
        margin-top: 18px;
    }

    .rv-traceability-value {
        font-size: 14px;
        font-weight: 600;
        color: #344054;
        overflow-wrap: anywhere;
    }

    .rv-navigation {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    /*
    |--------------------------------------------------------------------------
    | Controles de información académica
    |--------------------------------------------------------------------------
    */

    .rv-subject-table select {
        min-width: 180px;
    }

    .rv-subject-table .rv-reference {
        min-width: 240px;
    }

    .rv-subject-table .rv-subject-name {
        min-width: 220px;
    }

    .rv-subject-table .rv-subject-observation {
        min-width: 220px;
    }

    @media (max-width: 640px) {

        .rv-grid {
            grid-template-columns: 1fr;
        }

        .rv-navigation,
        .rv-actions {
            align-items: stretch;
        }

        .rv-navigation .btn,
        .rv-actions .btn {
            white-space: normal;
        }

    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | Identificación del tipo documental
    |--------------------------------------------------------------------------
    */

    $esActa = in_array(
        $digitalizacion->tipo_documento,
        ['acta_historica', 'acta_subsanacion'],
        true
    );

    $esCertificado =
        $digitalizacion->tipo_documento
        === 'certificado_historico';

    $tipoAcademicoRevision =
        $esActa || $esCertificado;

    /*
    |--------------------------------------------------------------------------
    | Información documental
    |--------------------------------------------------------------------------
    */

    $datos = is_array($datos ?? null)
        ? $datos
        : [];

    $revision = is_array($revision ?? null)
        ? $revision
        : [];

    $extraccion = is_array($extraccion ?? null)
        ? $extraccion
        : [];

    $campos = is_array($campos ?? null)
        ? $campos
        : [];

    $camposEstudiante = is_array($camposEstudiante ?? null)
        ? $camposEstudiante
        : [];

    $camposAsignatura = is_array($camposAsignatura ?? null)
        ? $camposAsignatura
        : [
            'asignatura' => 'Asignatura o área curricular',
            'calificacion' => 'Calificación',
            'resultado' => 'Resultado académico',
            'observacion' => 'Observación',
        ];

    $resultadosAcademicosRevision = [

        'aprobado' => 'Aprobado',

        'desaprobado' => 'Desaprobado',

        'promovido' => 'Promovido',

        'no_promovido' => 'No promovido',

        'retirado' => 'Retirado',

        'trasladado' => 'Trasladado',

        'ausente' => 'Ausente',

        'no_presentado' => 'No presentado',

        'pendiente' => 'Pendiente',

        'recuperacion' => 'Recuperación',

        'subsanacion' => 'Subsanación',

    ];

    $asignaturasOriginalesRevision = is_array(
        $extraccion['subjects'] ?? null
    )
        ? $extraccion['subjects']
        : [];

    /*
    |--------------------------------------------------------------------------
    | Recuperar trazabilidad académica
    |--------------------------------------------------------------------------
    */

    $existePersistenciaRevision = array_key_exists(
        'persistencia_academica',
        $datos
    );

    $existeCierreRevision = array_key_exists(
        'cierre_documental',
        $datos
    );

    $persistenciaAcademicaRevision = is_array(
        $datos['persistencia_academica'] ?? null
    )
        ? $datos['persistencia_academica']
        : [];

    $cierreDocumentalRevision = is_array(
        $datos['cierre_documental'] ?? null
    )
        ? $datos['cierre_documental']
        : [];

    /*
    |--------------------------------------------------------------------------
    | Identificación del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    $documentoAlmacenadoRevision =

        $existePersistenciaRevision

        && (
            $persistenciaAcademicaRevision['persistido']
            ?? null
        ) === true;

    /*
    |--------------------------------------------------------------------------
    | Identificación del cierre definitivo
    |--------------------------------------------------------------------------
    */

    $documentoCerradoRevision =

        $documentoAlmacenadoRevision

        && $existeCierreRevision

        && (
            $cierreDocumentalRevision['cierre_definitivo']
            ?? null
        ) === true

        && (
            $cierreDocumentalRevision['integridad_verificada']
            ?? null
        ) === true

        && (
            $persistenciaAcademicaRevision[
                'cierre_documental_pendiente'
            ] ?? null
        ) === false

        && $digitalizacion->estado_revision
            === 'validado';

    /*
    |--------------------------------------------------------------------------
    | Identificación del cierre pendiente
    |--------------------------------------------------------------------------
    */

    $cierreDocumentalPendienteRevision =

        $documentoAlmacenadoRevision

        && !$existeCierreRevision

        && (
            $persistenciaAcademicaRevision[
                'cierre_documental_pendiente'
            ] ?? null
        ) === true

        && $digitalizacion->estado_revision
            === 'en_revision';

    /*
    |--------------------------------------------------------------------------
    | Protección documental conservadora
    |--------------------------------------------------------------------------
    */

    $documentoProtegidoRevision =

        $existePersistenciaRevision

        || $existeCierreRevision

        || $digitalizacion->estado_revision
            === 'validado';

    /*
    |--------------------------------------------------------------------------
    | Identificación de inconsistencias
    |--------------------------------------------------------------------------
    */

    $estadoDocumentalInconsistenteRevision =

        $documentoProtegidoRevision

        && !$documentoCerradoRevision

        && !$cierreDocumentalPendienteRevision;

    /*
    |--------------------------------------------------------------------------
    | Usuario y permisos
    |--------------------------------------------------------------------------
    */

    $usuarioRevision = auth()->user();

    $puedeVerDigitalizacionRevision =

        $usuarioRevision

        && $usuarioRevision->activo

        && $usuarioRevision->hasPermission(
            'digitalizaciones.ver'
        );

    $puedeRevisarDocumentoRevision =

        $puedeVerDigitalizacionRevision

        && $usuarioRevision->hasPermission(
            'digitalizaciones.revisar'
        );

    $puedeConsultarEstudiantesRevision =

        $puedeRevisarDocumentoRevision

        && $usuarioRevision->hasPermission(
            'estudiantes.ver'
        );

    $puedeDescargarDocumentoRevision =

        $puedeVerDigitalizacionRevision

        && $usuarioRevision->hasPermission(
            'digitalizaciones.descargar'
        );

    /*
    |--------------------------------------------------------------------------
    | Conservar autorización original del controlador
    |--------------------------------------------------------------------------
    */

    $editableControladorRevision = (bool) (
        $editable ?? false
    );

    /*
    |--------------------------------------------------------------------------
    | Autorización efectiva de edición
    |--------------------------------------------------------------------------
    */

    $editable =

        $editableControladorRevision

        && $puedeRevisarDocumentoRevision

        && $digitalizacion->activo

        && $digitalizacion->estado_ocr
            === 'procesado'

        && !$documentoProtegidoRevision

        && !$estadoDocumentalInconsistenteRevision;

    $soloLecturaRevision = !$editable;

    /*
    |--------------------------------------------------------------------------
    | Verificar revisión guardada
    |--------------------------------------------------------------------------
    */

    $revisionGuardadaRevision =

        $digitalizacion->estado_revision
            === 'en_revision'

        && is_array($datos['revision'] ?? null)

        && is_string(
            $datos['revision']['version'] ?? null
        )

        && trim($datos['revision']['version']) !== ''

        && (
            $datos['revision']['schema_version']
            ?? null
        ) === 1;

    /*
    |--------------------------------------------------------------------------
    | Acceso al autocompletado académico
    |--------------------------------------------------------------------------
    */

    $puedeGenerarAutocompletadoRevision =

        $editable

        && $tipoAcademicoRevision

        && $revisionGuardadaRevision

        && !$documentoProtegidoRevision;

    /*
    |--------------------------------------------------------------------------
    | Acceso a la consulta académica protegida
    |--------------------------------------------------------------------------
    */

    $puedeConsultarConfirmacionRevision =

        $puedeConsultarEstudiantesRevision

        && $tipoAcademicoRevision

        && $digitalizacion->estado_ocr
            === 'procesado'

        && !$estadoDocumentalInconsistenteRevision

        && (
            $cierreDocumentalPendienteRevision
            || $documentoCerradoRevision
        );

    /*
    |--------------------------------------------------------------------------
    | Permisos académicos específicos de cierre
    |--------------------------------------------------------------------------
    */

    $permisoAcademicoCierreRevision =

        $usuarioRevision

        && (
            (
                $esActa

                && $usuarioRevision->hasPermission(
                    'actas.ver'
                )
            )

            || (
                $esCertificado

                && $usuarioRevision->hasPermission(
                    'certificados.ver'
                )
            )
        );

    $puedeAccederCierreRevision =

        $puedeConsultarConfirmacionRevision

        && $cierreDocumentalPendienteRevision

        && $digitalizacion->activo

        && $permisoAcademicoCierreRevision;

    /*
    |--------------------------------------------------------------------------
    | Etiquetas de estado documental
    |--------------------------------------------------------------------------
    */

    $estadoDocumentalRevision = match (true) {

        $estadoDocumentalInconsistenteRevision =>
            'Requiere verificación',

        $documentoCerradoRevision =>
            'Cerrado definitivamente',

        $cierreDocumentalPendienteRevision =>
            'Almacenado — cierre pendiente',

        $editable =>
            'Revisión editable',

        default =>
            'Consulta documental',

    };

    $claseEstadoDocumentalRevision = match (true) {

        $estadoDocumentalInconsistenteRevision =>
            'rv-badge-danger',

        $documentoCerradoRevision =>
            'rv-badge-success',

        $cierreDocumentalPendienteRevision =>
            'rv-badge-warning',

        $editable =>
            'rv-badge-info',

        default =>
            'rv-badge-neutral',

    };

    $claseProteccionRevision = match (true) {

        $estadoDocumentalInconsistenteRevision =>
            'rv-protection-inconsistent',

        $documentoCerradoRevision =>
            'rv-protection-closed',

        $cierreDocumentalPendienteRevision =>
            'rv-protection-pending',

        default =>
            '',

    };

    /*
    |--------------------------------------------------------------------------
    | Etiquetas de extracción OCR
    |--------------------------------------------------------------------------
    */

    $estadoLabels = [

        'detectado' => 'Detectado',

        'no_detectado' => 'No detectado',

        'baja_confianza' => 'Baja confianza',

        'sin_confianza' => 'Sin confianza disponible',

        'valor_invalido' => 'Valor inválido',

        'conflicto' => 'Valores contradictorios',

        'valor_ambiguo' => 'Valor ambiguo',

    ];

    $estadoRevisionLabels = [

        'pendiente' => 'Pendiente',

        'en_revision' => 'En revisión',

        'validado' => 'Validado',

        'rechazado' => 'Rechazado',

    ];

    $tablas = is_array(
        $datos['normalizado']['tables'] ?? null
    )
        ? $datos['normalizado']['tables']
        : [];

    $textoOriginal = (string) (
        $digitalizacion->texto_ocr ?? ''
    );

    /*
    |--------------------------------------------------------------------------
    | Formatear fechas de trazabilidad
    |--------------------------------------------------------------------------
    */

    $formatearFechaRevision = static function (
        $valor
    ): string {

        if (!is_string($valor) || trim($valor) === '') {

            return 'No disponible';

        }

        try {

            return \Illuminate\Support\Carbon::parse(
                $valor
            )->format('d/m/Y H:i:s');

        } catch (\Throwable $exception) {

            return 'Fecha no disponible';

        }

    };

@endphp

{{-- ==========================================================
     ENCABEZADO
========================================================== --}}

<div class="page-header">

    <div>

        <h2>Revisión de información documental</h2>

        <p>

            @if ($soloLecturaRevision)

                Consulta de los resultados OCR y de la
                información documental registrada en SIGLAC.

            @else

                Consulta y corrección de los resultados
                del reconocimiento óptico de caracteres.

            @endif

        </p>

    </div>

    <div class="rv-navigation">

        <a
            href="{{ route(
                'digitalizaciones.ocr.estado',
                $digitalizacion
            ) }}"
            class="btn btn-secondary"
        >
            Volver a gestión OCR
        </a>

        <a
            href="{{ route('digitalizaciones.index') }}"
            class="btn btn-secondary"
        >
            Digitalizaciones
        </a>

    </div>

</div>

{{-- ==========================================================
     MENSAJES DE SESIÓN
========================================================== --}}

@if (session('success'))

    <div class="rv-success" role="status">

        {{ session('success') }}

    </div>

@endif

@if (session('info'))

    <div class="rv-info" role="status">

        {{ session('info') }}

    </div>

@endif

@if (session('warning'))

    <div class="rv-warning" role="alert">

        {{ session('warning') }}

    </div>

@endif

@if (session('error'))

    <div class="rv-danger" role="alert">

        {{ session('error') }}

    </div>

@endif

@if ($errors->any())

    <div class="alert alert-error" role="alert">

        @foreach ($errors->all() as $error)

            <div>{{ $error }}</div>

        @endforeach

    </div>

@endif

<noscript>

    <div class="rv-warning">

        @if ($editable)

            Debe habilitar JavaScript para editar
            y guardar los campos de revisión.

        @else

            Debe habilitar JavaScript para visualizar
            los campos y las filas de la revisión documental.

        @endif

    </div>

</noscript>

{{-- ==========================================================
     PROTECCIÓN Y ESTADO DOCUMENTAL
========================================================== --}}

<div class="card rv-section rv-protection {{ $claseProteccionRevision }}">

    <h3>Estado y protección documental</h3>

    <div class="rv-grid">

        <div class="rv-field">

            <label>Estado documental</label>

            <span class="rv-badge {{ $claseEstadoDocumentalRevision }}">

                {{ $estadoDocumentalRevision }}

            </span>

        </div>

        <div class="rv-field">

            <label>Almacenamiento académico</label>

            @if ($documentoAlmacenadoRevision)

                <span class="rv-badge rv-badge-success">
                    Almacenado
                </span>

            @elseif ($existePersistenciaRevision)

                <span class="rv-badge rv-badge-danger">
                    Requiere verificación
                </span>

            @else

                <span class="rv-badge rv-badge-neutral">
                    No almacenado
                </span>

            @endif

        </div>

        <div class="rv-field">

            <label>Cierre documental</label>

            @if ($documentoCerradoRevision)

                <span class="rv-badge rv-badge-success">
                    Cierre definitivo
                </span>

            @elseif ($cierreDocumentalPendienteRevision)

                <span class="rv-badge rv-badge-warning">
                    Pendiente de cierre
                </span>

            @elseif ($estadoDocumentalInconsistenteRevision)

                <span class="rv-badge rv-badge-danger">
                    Requiere verificación
                </span>

            @else

                <span class="rv-badge rv-badge-neutral">
                    No realizado
                </span>

            @endif

        </div>

        <div class="rv-field">

            <label>Modo de acceso</label>

            @if ($editable)

                <span class="rv-badge rv-badge-info">
                    Edición habilitada
                </span>

            @else

                <span class="rv-badge rv-badge-neutral">
                    Solo lectura
                </span>

            @endif

        </div>

    </div>

    <div style="margin-top: 18px;">

        @if ($estadoDocumentalInconsistenteRevision)

            <div class="rv-danger" role="alert">

                <strong>
                    Protección preventiva del documento
                </strong>

                <p>

                    Se ha identificado una combinación de
                    estados o registros de trazabilidad
                    que requiere verificación.

                    No se permite modificar la revisión,
                    generar nuevas coincidencias ni iniciar
                    operaciones académicas desde esta interfaz.

                </p>

                Consulte el estado documental antes de
                realizar cualquier operación adicional.

            </div>

        @elseif ($documentoCerradoRevision)

            <div class="rv-success">

                <strong>
                    Documento cerrado definitivamente
                </strong>

                <p>

                    La información académica fue almacenada
                    y el cierre documental se encuentra registrado.

                    Los campos de revisión permanecen protegidos
                    y únicamente pueden consultarse.

                </p>

                No se permite guardar correcciones ni generar
                nuevas propuestas de autocompletado académico.

            </div>

        @elseif ($cierreDocumentalPendienteRevision)

            <div class="rv-warning">

                <strong>
                    Información académica almacenada
                </strong>

                <p>

                    La revisión documental se encuentra protegida
                    porque sus datos académicos ya fueron almacenados.

                    El cierre definitivo todavía está pendiente.

                </p>

                El cierre deberá realizarse expresamente
                desde la interfaz de confirmación académica,
                por un usuario autorizado.

            </div>

        @elseif ($editable)

            <div class="rv-info">

                <strong>
                    Revisión documental habilitada
                </strong>

                <p>

                    Puede corregir los datos reconocidos,
                    guardar el borrador y generar posteriormente
                    las coincidencias académicas.

                </p>

                Las correcciones no modifican directamente
                los registros académicos.

            </div>

        @else

            <div class="rv-warning">

                El documento se encuentra en modo de consulta.
                Su estado actual o los permisos disponibles
                no permiten guardar correcciones.

            </div>

        @endif

    </div>

    {{-- TRAZABILIDAD DEL ALMACENAMIENTO --}}

    @if (
        $puedeConsultarEstudiantesRevision
        && $documentoAlmacenadoRevision
    )

        <div class="rv-traceability">

            <h3>Trazabilidad del almacenamiento</h3>

            <div class="rv-grid">

                <div class="rv-field">

                    <label>Fecha de almacenamiento</label>

                    <div class="rv-traceability-value">

                        {{ $formatearFechaRevision(
                            $persistenciaAcademicaRevision[
                                'almacenado_en'
                            ] ?? null
                        ) }}

                    </div>

                </div>

                <div class="rv-field">

                    <label>Usuario responsable</label>

                    <div class="rv-traceability-value">

                        {{ $persistenciaAcademicaRevision[
                            'almacenado_por'
                        ] ?? 'No disponible' }}

                    </div>

                </div>

                <div class="rv-field">

                    <label>Versión académica almacenada</label>

                    <div class="rv-traceability-value">

                        {{ $persistenciaAcademicaRevision[
                            'revision_version'
                        ] ?? 'No disponible' }}

                    </div>

                </div>

            </div>

        </div>

    @endif

    {{-- TRAZABILIDAD DEL CIERRE --}}

    @if (
        $puedeConsultarEstudiantesRevision
        && $documentoCerradoRevision
    )

        <div class="rv-traceability">

            <h3>Trazabilidad del cierre definitivo</h3>

            <div class="rv-grid">

                <div class="rv-field">

                    <label>Fecha de cierre</label>

                    <div class="rv-traceability-value">

                        {{ $formatearFechaRevision(
                            $cierreDocumentalRevision[
                                'cerrado_en'
                            ] ?? null
                        ) }}

                    </div>

                </div>

                <div class="rv-field">

                    <label>Usuario responsable del cierre</label>

                    <div class="rv-traceability-value">

                        {{ $cierreDocumentalRevision[
                            'cerrado_por'
                        ] ?? 'No disponible' }}

                    </div>

                </div>

                <div class="rv-field">

                    <label>Integridad académica</label>

                    <span class="rv-badge rv-badge-success">

                        Verificada al momento del cierre

                    </span>

                </div>

                <div class="rv-field">

                    <label>Versión documental cerrada</label>

                    <div class="rv-traceability-value">

                        {{ $cierreDocumentalRevision[
                            'revision_version'
                        ] ?? 'No disponible' }}

                    </div>

                </div>

            </div>

            @if (
                !empty(
                    $cierreDocumentalRevision['observacion']
                )
            )

                <div
                    class="rv-original"
                    style="white-space: pre-wrap;"
                >{{ $cierreDocumentalRevision['observacion'] }}</div>

            @endif

        </div>

    @endif

    {{-- ACCESO A CONFIRMACIÓN PROTEGIDA --}}

    @if ($puedeConsultarConfirmacionRevision)

        <div class="rv-actions">

            <a
                href="{{ route(
                    'digitalizaciones.ocr.confirmacion',
                    $digitalizacion
                ) }}"
                class="btn btn-primary"
            >

                @if ($puedeAccederCierreRevision)

                    Continuar al cierre documental

                @elseif ($documentoCerradoRevision)

                    Consultar información académica cerrada

                @else

                    Consultar almacenamiento académico

                @endif

            </a>

        </div>

    @endif

</div>

{{-- ==========================================================
     ACCESO AL AUTOCOMPLETADO ACADÉMICO
========================================================== --}}

@if (
    $editable
    && $tipoAcademicoRevision
)

    <div class="card rv-section">

        <h3>Autocompletado académico</h3>

        @if ($puedeGenerarAutocompletadoRevision)

            <div class="rv-info">

                La revisión documental guardada permite generar
                coincidencias con las instituciones educativas,
                niveles, grados y estudiantes registrados en SIGLAC.

                Guarde cualquier modificación pendiente antes de
                acceder al autocompletado.

                Se utilizará únicamente la última versión guardada.

            </div>

            <div class="rv-actions">

                <a
                    id="revision-autocompletado"
                    href="{{ route(
                        'digitalizaciones.ocr.autocompletado',
                        $digitalizacion
                    ) }}"
                    class="btn btn-primary"
                >
                    Generar autocompletado académico
                </a>

            </div>

        @else

            <div class="rv-info">

                Para habilitar el autocompletado académico,
                primero debe revisar y guardar la información
                extraída del documento.

            </div>

        @endif

    </div>

@endif

{{-- ==========================================================
     INFORMACIÓN GENERAL
========================================================== --}}

<div class="card rv-section">

    <h3>1. Información del documento</h3>

    <div class="rv-grid">

        <div class="rv-field">

            <label>Archivo original</label>

            <strong>
                {{ $digitalizacion->nombre_original }}
            </strong>

        </div>

        <div class="rv-field">

            <label>Tipo de documento</label>

            {{ ucfirst(str_replace(
                '_',
                ' ',
                $digitalizacion->tipo_documento
            )) }}

        </div>

        <div class="rv-field">

            <label>Estado de revisión</label>

            {{ $estadoRevisionLabels[
                $digitalizacion->estado_revision
            ] ?? ucfirst(str_replace(
                '_',
                ' ',
                $digitalizacion->estado_revision ?? ''
            )) }}

        </div>

        <div class="rv-field">

            <label>Confianza promedio OCR</label>

            @if ($digitalizacion->confianza_ocr !== null)

                {{ number_format(
                    (float) $digitalizacion->confianza_ocr,
                    2
                ) }} %

            @else

                No disponible

            @endif

        </div>

        <div class="rv-field">

            <label>Estado administrativo</label>

            @if ($digitalizacion->activo)

                <span class="rv-badge rv-badge-success">
                    Activo
                </span>

            @else

                <span class="rv-badge rv-badge-neutral">
                    Inactivo
                </span>

            @endif

        </div>

        <div class="rv-field">

            <label>Versión de revisión</label>

            <div class="rv-traceability-value">

                {{ $version ?? 'No disponible' }}

            </div>

        </div>

    </div>

    @if ($puedeDescargarDocumentoRevision)

        <div class="rv-actions">

            <a
                href="{{ route(
                    'digitalizaciones.descargar',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >
                Descargar documento original
            </a>

        </div>

    @endif

</div>

@if ($editable)

    <div class="rv-info">

        Compare los datos reconocidos con el documento
        original antes de realizar modificaciones.

        Las correcciones se guardarán como borrador
        y no modificarán todavía los registros académicos.

    </div>

@endif

@if (!empty($extraccion['warnings']))

    <div class="rv-warning">

        <strong>Advertencias de extracción</strong>

        <ul>

            @foreach ($extraccion['warnings'] as $warning)

                @if (is_string($warning))

                    <li>{{ $warning }}</li>

                @endif

            @endforeach

        </ul>

    </div>

@endif

{{-- ==========================================================
     CONTENEDOR DE REVISIÓN
========================================================== --}}

@if ($editable)

    <form
        id="revision-form"
        method="POST"
        action="{{ route(
            'digitalizaciones.ocr.revision.update',
            $digitalizacion
        ) }}"
    >

        @csrf

        @method('PUT')

        <input
            type="hidden"
            name="version"
            value="{{ $version }}"
        >

        <input
            type="hidden"
            name="contenido"
            id="revision-contenido"
        >

@else

    <div id="revision-readonly">

@endif

    {{-- ======================================================
         CAMPOS DOCUMENTALES
    ====================================================== --}}

    <div class="card rv-section">

        <h3>2. Datos académicos y documentales</h3>

        @if ($soloLecturaRevision)

            <p class="rv-readonly-label">

                Información documental en modo de solo lectura.

            </p>

        @endif

        @if ($campos === [])

            <p class="rv-muted">

                No existen campos académicos definidos
                para este tipo de documento.

            </p>

        @endif

        <div class="rv-grid">

            @foreach ($campos as $campo => $etiqueta)

                @php

                    $original =
                        $extraccion['fields'][$campo]
                        ?? [];

                    $estado =
                        $original['status']
                        ?? 'no_detectado';

                    $confianza =
                        $original['confidence']
                        ?? null;

                    $clase = match ($estado) {

                        'detectado' => 'rv-good',

                        'conflicto',
                        'valor_invalido',
                        'valor_ambiguo' => 'rv-bad',

                        default => 'rv-low',

                    };

                @endphp

                <div class="rv-field">

                    <label for="campo-{{ $campo }}">

                        {{ $etiqueta }}

                    </label>

                    <div class="rv-original">

                        <div>

                            OCR:

                            {{ $original['value']
                                ?? 'No determinado' }}

                        </div>

                        <div class="rv-status {{ $clase }}">

                            {{ $estadoLabels[$estado]
                                ?? $estado }}

                        </div>

                        @if ($confianza !== null)

                            <div class="rv-muted">

                                Confianza:
                                {{ $confianza }} %

                            </div>

                        @endif

                    </div>

                    <input
                        id="campo-{{ $campo }}"
                        class="rv-input"
                        type="text"
                        data-document-field="{{ $campo }}"
                        @disabled(!$editable)
                    >

                    @if (
                        $editable
                        && in_array(
                            $campo,
                            ['fecha_acta', 'fecha_emision'],
                            true
                        )
                    )

                        <div class="rv-muted">

                            Formato: AAAA-MM-DD.

                        </div>

                    @endif

                    @if (!empty($original['candidates']))

                        <details class="rv-details">

                            <summary>

                                Valores reconocidos

                            </summary>

                            @foreach (
                                $original['candidates']
                                as $candidato
                            )

                                <p class="rv-muted">

                                    {{ $candidato['raw_value'] ?? '' }}

                                    — Página

                                    {{ $candidato['page'] ?? '?' }}

                                    @if (
                                        ($candidato['confidence'] ?? null)
                                        !== null
                                    )

                                        — {{ $candidato['confidence'] }} %

                                    @endif

                                </p>

                            @endforeach

                        </details>

                    @endif

                </div>

            @endforeach

        </div>

    </div>

    {{-- ======================================================
         ESTUDIANTES DE ACTAS
    ====================================================== --}}

    @if ($esActa)

        <div class="card rv-section">

            <h3>3. Estudiantes identificados</h3>

            <p class="rv-muted">

                @if ($editable)

                    Corrija los nombres e identificadores
                    y agregue las filas que no fueron reconocidas.

                    El código de estudiante no se considera un DNI.

                @else

                    Consulte los estudiantes registrados
                    en la revisión documental.

                    Las filas se encuentran protegidas
                    contra modificaciones desde esta interfaz.

                @endif

            </p>

            <p
                id="students-counter"
                class="rv-counter"
            ></p>

            <div class="rv-table">

                <table>

                    <thead>

                        <tr>

                            <th>N.°</th>

                            @foreach (
                                $camposEstudiante
                                as $campo => $etiqueta
                            )

                                <th>{{ $etiqueta }}</th>

                            @endforeach

                            @if ($editable)

                                <th>Acciones</th>

                            @endif

                        </tr>

                    </thead>

                    <tbody id="students-body"></tbody>

                </table>

            </div>

            @if ($editable)

                <div class="rv-actions">

                    <button
                        type="button"
                        id="add-student"
                        class="btn btn-secondary"
                    >
                        + Agregar estudiante
                    </button>

                </div>

            @endif

            @if (!empty($extraccion['students']))

                <details class="rv-details">

                    <summary>

                        Consultar propuestas originales del OCR

                    </summary>

                    @foreach (
                        $extraccion['students']
                        as $indice => $fila
                    )

                        <div class="rv-original">

                            <strong>

                                Propuesta {{ $indice + 1 }}

                                — Página {{ $fila['page'] ?? '?' }}

                                — Fila {{ $fila['row'] ?? '?' }}

                            </strong>

                            @foreach (
                                $fila['fields'] ?? []
                                as $campo => $valor
                            )

                                <div class="rv-muted">

                                    {{ $camposEstudiante[$campo]
                                        ?? $campo }}:

                                    {{ $valor['raw_value']
                                        ?? 'No detectado' }}

                                    @if (
                                        ($valor['confidence'] ?? null)
                                        !== null
                                    )

                                        ({{ $valor['confidence'] }} %)

                                    @endif

                                </div>

                            @endforeach

                        </div>

                    @endforeach

                </details>

            @endif

        </div>

    @endif

    {{-- ======================================================
         PERIODOS ACADÉMICOS DE CERTIFICADOS
    ====================================================== --}}

    @if ($esCertificado)

        <div class="card rv-section">

            <h3>3. Periodos académicos</h3>

            <p class="rv-muted">

                @if ($editable)

                    Indique el grado ordinal y el año académico.

                    No utilice el identificador interno
                    del grado en MySQL.

                @else

                    Consulte los grados y años académicos
                    registrados en la revisión documental.

                    No se permite agregar, modificar ni
                    eliminar periodos desde esta interfaz.

                @endif

            </p>

            <p
                id="periods-counter"
                class="rv-counter"
            ></p>

            <div class="rv-table">

                <table>

                    <thead>

                        <tr>

                            <th>N.°</th>

                            <th>Grado (1 a 6)</th>

                            <th>Año académico</th>

                            @if ($editable)

                                <th>Acciones</th>

                            @endif

                        </tr>

                    </thead>

                    <tbody id="periods-body"></tbody>

                </table>

            </div>

            @if ($editable)

                <div class="rv-actions">

                    <button
                        type="button"
                        id="add-period"
                        class="btn btn-secondary"
                    >
                        + Agregar periodo
                    </button>

                </div>

            @endif

            @if (!empty($extraccion['academic_periods']))

                <details class="rv-details">

                    <summary>

                        Consultar periodos reconocidos por OCR

                    </summary>

                    @foreach (
                        $extraccion['academic_periods']
                        as $fila
                    )

                        <div class="rv-original">

                            Página {{ $fila['page'] ?? '?' }} —

                            Grado:

                            {{ $fila['fields']['grado']['raw_value']
                                ?? 'No detectado' }} —

                            Año:

                            {{ $fila['fields']['anio']['raw_value']
                                ?? 'No detectado' }}

                        </div>

                    @endforeach

                </details>

            @endif

        </div>

    @endif

    {{-- ======================================================
         ASIGNATURAS Y RESULTADOS ACADÉMICOS
    ====================================================== --}}

    @if ($tipoAcademicoRevision)

        <div class="card rv-section">

            <h3>4. Asignaturas y resultados académicos</h3>

            @if ($editable)

                <div class="rv-info">

                    Revise las asignaturas, calificaciones y
                    resultados comparándolos con el documento
                    original.

                    @if ($esActa)

                        Seleccione el estudiante al que
                        corresponde cada asignatura.

                    @elseif ($esCertificado)

                        Seleccione el periodo académico al
                        que corresponde cada asignatura.

                    @endif

                    No se determinará automáticamente si
                    una calificación es aprobatoria o
                    desaprobatoria.

                </div>

                @if (
                    $digitalizacion->tipo_documento
                    === 'acta_subsanacion'
                )

                    <div class="rv-warning">

                        Los resultados de subsanación deberán
                        corresponder al estudiante y a la
                        asignatura registrados en el documento.

                        La vinculación definitiva con el curso
                        desaprobado se realizará durante la
                        confirmación académica.

                    </div>

                @endif

            @else

                <p class="rv-readonly-label">

                    Las asignaturas y los resultados académicos
                    se encuentran disponibles únicamente
                    para consulta.

                </p>

            @endif

            <p
                id="subjects-counter"
                class="rv-counter"
            ></p>

            <div class="rv-table rv-subject-table">

                <table>

                    <thead>

                        <tr>

                            <th>N.°</th>

                            @if ($esActa)

                                <th>Estudiante</th>

                            @elseif ($esCertificado)

                                <th>Periodo académico</th>

                            @endif

                            @foreach (
                                $camposAsignatura
                                as $campo => $etiqueta
                            )

                                <th>{{ $etiqueta }}</th>

                            @endforeach

                            @if ($editable)

                                <th>Acciones</th>

                            @endif

                        </tr>

                    </thead>

                    <tbody id="subjects-body"></tbody>

                </table>

            </div>

            @if ($editable)

                <div class="rv-actions">

                    <button
                        type="button"
                        id="add-subject"
                        class="btn btn-secondary"
                    >
                        + Agregar asignatura
                    </button>

                </div>

                <p class="rv-muted">

                    Las asignaturas que todavía no tengan
                    una relación académica identificada
                    podrán conservarse como borrador.

                    Deberán completarse antes del
                    almacenamiento definitivo.

                </p>

            @endif

            @if ($asignaturasOriginalesRevision !== [])

                <details class="rv-details">

                    <summary>

                        Consultar asignaturas originales
                        reconocidas por OCR

                        ({{ count($asignaturasOriginalesRevision) }})

                    </summary>

                    @foreach (
                        array_slice(
                            $asignaturasOriginalesRevision,
                            0,
                            300
                        ) as $indice => $fila
                    )

                        @if (is_array($fila))

                            <div class="rv-original">

                                <strong>

                                    Propuesta {{ $indice + 1 }}

                                    — Página
                                    {{ $fila['page'] ?? '?' }}

                                </strong>

                                @foreach (
                                    $camposAsignatura
                                    as $campo => $etiqueta
                                )

                                    @php

                                        $valorAsignatura =
                                            $fila['fields'][$campo]
                                            ?? [];

                                    @endphp

                                    <div class="rv-muted">

                                        {{ $etiqueta }}:

                                        {{ $valorAsignatura['raw_value']
                                            ?? $valorAsignatura['value']
                                            ?? 'No detectado' }}

                                        @if (
                                            ($valorAsignatura['confidence'] ?? null)
                                            !== null
                                        )

                                            ({{ $valorAsignatura['confidence'] }} %)

                                        @endif

                                    </div>

                                @endforeach

                                @if (
                                    ($fila['possible_failed_course'] ?? false)
                                    === true
                                )

                                    <div class="rv-status rv-low">

                                        Posible curso desaprobado.
                                        Requiere revisión.

                                    </div>

                                @endif

                            </div>

                        @endif

                    @endforeach

                    @if (
                        count($asignaturasOriginalesRevision)
                        > 300
                    )

                        <p class="rv-muted">

                            Se muestran las primeras 300
                            propuestas originales.

                            Los resultados completos permanecen
                            almacenados en SIGLAC.

                        </p>

                    @endif

                </details>

            @endif

        </div>

    @endif
        {{-- ======================================================
         OBSERVACIONES DE REVISIÓN
    ====================================================== --}}

    <div class="card rv-section">

        <h3>Observaciones de revisión</h3>

        <p class="rv-muted">

            Registre las aclaraciones, diferencias o
            incidencias identificadas durante la revisión
            del documento original.

        </p>

        <textarea
            id="revision-observaciones"
            class="rv-input"
            rows="5"
            maxlength="10000"
            @disabled(!$editable)
        ></textarea>

    </div>

    {{-- ======================================================
         GUARDAR CORRECCIONES
    ====================================================== --}}

    @if ($editable)

        <div class="card rv-section">

            <h3>Guardar revisión documental</h3>

            <div class="rv-info">

                Las correcciones se almacenarán como borrador.

                Guardar la revisión no significa que la
                información académica haya sido validada
                ni almacenada definitivamente.

            </div>

            <div
                id="revision-mensaje"
                class="rv-danger"
                role="alert"
                hidden
            ></div>

            <div class="rv-actions rv-save">

                <button
                    type="submit"
                    id="revision-save"
                    class="btn btn-primary"
                    disabled
                >
                    Guardar correcciones
                </button>

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.estado',
                        $digitalizacion
                    ) }}"
                    class="btn btn-secondary"
                >
                    Volver a gestión OCR
                </a>

            </div>

        </div>

    @endif

@if ($editable)

    </form>

@else

    </div>

@endif

{{-- ==========================================================
     TEXTO ORIGINAL RECONOCIDO
========================================================== --}}

<div class="card rv-section">

    <h3>Texto original reconocido por OCR</h3>

    <p class="rv-muted">

        El contenido de esta sección corresponde al
        reconocimiento original del documento.

        Las correcciones del borrador no modifican
        este resultado.

    </p>

    @if ($textoOriginal !== '')

        <details class="rv-details">

            <summary>

                Consultar texto completo reconocido

            </summary>

            <div class="rv-source">{{ $textoOriginal }}</div>

        </details>

    @else

        <p class="rv-muted">

            No existe texto OCR disponible para consulta.

        </p>

    @endif

</div>

{{-- ==========================================================
     TABLAS ORIGINALES RECONOCIDAS
========================================================== --}}

<div class="card rv-section">

    <h3>Tablas reconocidas en el documento</h3>

    <p class="rv-muted">

        Las tablas representan la estructura identificada
        durante el procesamiento OCR.

        Su contenido constituye una propuesta de extracción
        y debe compararse con el documento original.

    </p>

    @if ($tablas === [])

        <div class="rv-info">

            No se identificaron tablas estructuradas
            en el documento.

            Puede registrar manualmente la información
            académica correspondiente.

        </div>

    @else

        <p class="rv-counter">

            Total de tablas identificadas:

            {{ count($tablas) }}

        </p>

        @foreach ($tablas as $indiceTabla => $tabla)

            @if (is_array($tabla))

                @php

                    $celdasTabla = is_array(
                        $tabla['cells'] ?? null
                    )
                        ? $tabla['cells']
                        : [];

                    $filasTabla = [];

                    $numeroColumnasTabla = 0;

                    foreach ($celdasTabla as $celdaTabla) {

                        if (!is_array($celdaTabla)) {

                            continue;

                        }

                        $filaTabla = (int) (
                            $celdaTabla['row'] ?? 0
                        );

                        $columnaTabla = (int) (
                            $celdaTabla['column'] ?? 0
                        );

                        if (
                            $filaTabla < 1
                            || $filaTabla > 500
                            || $columnaTabla < 1
                            || $columnaTabla > 60
                        ) {

                            continue;

                        }

                        $filasTabla[$filaTabla][$columnaTabla] =
                            $celdaTabla;

                        $numeroColumnasTabla = max(
                            $numeroColumnasTabla,
                            $columnaTabla
                        );

                    }

                    ksort($filasTabla);

                @endphp

                <details class="rv-details">

                    <summary>

                        Tabla {{ $indiceTabla + 1 }}

                        — Página {{ $tabla['page'] ?? '?' }}

                        — {{ $tabla['rows'] ?? count($filasTabla) }} filas

                        — {{ $tabla['columns'] ?? $numeroColumnasTabla }} columnas

                    </summary>

                    @if (
                        ($tabla['requires_review'] ?? false)
                        === true
                    )

                        <div class="rv-warning">

                            Esta tabla requiere revisión manual.

                            Su estructura no constituye una
                            confirmación académica definitiva.

                        </div>

                    @endif

                    @if (
                        ($tabla['source'] ?? null)
                        === 'local_geometry'
                    )

                        <p class="rv-muted">

                            Tabla reconstruida mediante
                            la posición de las palabras
                            reconocidas por el motor OCR local.

                        </p>

                    @endif

                    @if (
                        ($tabla['confidence'] ?? null)
                        !== null
                    )

                        <p class="rv-muted">

                            Confianza de la tabla:

                            {{ $tabla['confidence'] }} %

                        </p>

                    @endif

                    @if (
                        $filasTabla !== []
                        && $numeroColumnasTabla > 0
                    )

                        <div class="rv-table">

                            <table>

                                <thead>

                                    <tr>

                                        <th>Fila</th>

                                        @for (
                                            $columna = 1;
                                            $columna <= $numeroColumnasTabla;
                                            $columna++
                                        )

                                            <th>

                                                {{ $columna }}

                                            </th>

                                        @endfor

                                    </tr>

                                </thead>

                                <tbody>

                                    @foreach (
                                        $filasTabla
                                        as $numeroFila => $columnasFila
                                    )

                                        <tr>

                                            <th>

                                                {{ $numeroFila }}

                                            </th>

                                            @for (
                                                $columna = 1;
                                                $columna <= $numeroColumnasTabla;
                                                $columna++
                                            )

                                                @php

                                                    $celdaActual =
                                                        $columnasFila[$columna]
                                                        ?? [];

                                                @endphp

                                                <td>

                                                    <div>

                                                        {{ $celdaActual['text'] ?? '' }}

                                                    </div>

                                                    @if (
                                                        ($celdaActual['confidence'] ?? null)
                                                        !== null
                                                    )

                                                        <div class="rv-muted">

                                                            {{ $celdaActual['confidence'] }} %

                                                        </div>

                                                    @endif

                                                </td>

                                            @endfor

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @else

                        <p class="rv-muted">

                            No existen celdas disponibles
                            para representar esta tabla.

                        </p>

                    @endif

                    @if (!empty($tabla['merged_cells']))

                        <p class="rv-muted">

                            La tabla contiene celdas combinadas.

                            Consulte el documento original
                            para verificar su distribución.

                        </p>

                    @endif

                </details>

            @endif

        @endforeach

    @endif

</div>

{{-- ==========================================================
     NAVEGACIÓN FINAL
========================================================== --}}

<div class="card rv-section">

    <h3>Continuar gestión documental</h3>

    <div class="rv-actions">

        <a
            href="{{ route(
                'digitalizaciones.ocr.estado',
                $digitalizacion
            ) }}"
            class="btn btn-secondary"
        >
            Volver a gestión OCR
        </a>

        <a
            href="{{ route('digitalizaciones.index') }}"
            class="btn btn-secondary"
        >
            Volver a digitalizaciones
        </a>

        @if ($puedeConsultarConfirmacionRevision)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.confirmacion',
                    $digitalizacion
                ) }}"
                class="btn btn-primary"
            >

                @if ($puedeAccederCierreRevision)

                    Continuar al cierre documental

                @else

                    Consultar información académica

                @endif

            </a>

        @endif

    </div>

</div>

{{-- ==========================================================
     ADMINISTRACIÓN DINÁMICA DE LA REVISIÓN
========================================================== --}}

<script>
    (() => {

        'use strict';

        /*
        |--------------------------------------------------------------------------
        | Configuración de la revisión
        |--------------------------------------------------------------------------
        */

        const configuracion = {{ \Illuminate\Support\Js::from([
            'editable' => $editable,
            'esActa' => $esActa,
            'esCertificado' => $esCertificado,
            'revision' => $revision,
            'campos' => array_keys($campos),
            'camposEstudiante' => array_keys($camposEstudiante),
            'camposAsignatura' => array_keys($camposAsignatura),
            'resultados' => $resultadosAcademicosRevision,
            'anioActual' => now()->year,
            'maxEstudiantes' => 500,
            'maxPeriodos' => 30,
            'maxAsignaturas' => 3000,
            'maxBytes' => 1000000,
        ]) }};

        const soloLectura = !configuracion.editable;

        const revisionInicial =
            configuracion.revision || {};

        const esActa =
            configuracion.esActa === true;

        const esCertificado =
            configuracion.esCertificado === true;

        const admiteAsignaturas =
            esActa || esCertificado;

        const formulario =
            document.getElementById('revision-form');

        const contenidoInput =
            document.getElementById('revision-contenido');

        const observaciones =
            document.getElementById('revision-observaciones');

        const save =
            document.getElementById('revision-save');

        const mensaje =
            document.getElementById('revision-mensaje');

        const studentsBody =
            document.getElementById('students-body');

        const periodsBody =
            document.getElementById('periods-body');

        const subjectsBody =
            document.getElementById('subjects-body');

        const studentsCounter =
            document.getElementById('students-counter');

        const periodsCounter =
            document.getElementById('periods-counter');

        const subjectsCounter =
            document.getElementById('subjects-counter');

        const addStudent =
            document.getElementById('add-student');

        const addPeriod =
            document.getElementById('add-period');

        const addSubject =
            document.getElementById('add-subject');

        const autocompletado =
            document.getElementById('revision-autocompletado');

        let enviando = false;

        let modificado = false;

        let secuenciaIdentificadores = 0;

        /*
        |--------------------------------------------------------------------------
        | Funciones auxiliares
        |--------------------------------------------------------------------------
        */

        function esObjeto(valor) {

            return valor !== null
                && typeof valor === 'object'
                && !Array.isArray(valor);

        }

        function comoLista(valor) {

            return Array.isArray(valor)
                ? valor
                : [];

        }

        function comoTexto(valor) {

            if (
                typeof valor === 'string'
                || typeof valor === 'number'
            ) {

                return String(valor);

            }

            return '';

        }

        function limpiarTexto(valor) {

            const texto = comoTexto(valor).trim();

            return texto === ''
                ? null
                : texto;

        }

        function enteroOpcional(valor) {

            if (
                valor === null
                || valor === undefined
                || valor === ''
            ) {

                return null;

            }

            const texto = comoTexto(valor).trim();

            if (!/^[0-9]+$/.test(texto)) {

                return null;

            }

            const numero = Number(texto);

            return Number.isSafeInteger(numero)
                ? numero
                : null;

        }

        function nuevoIdentificador(prefijo) {

            secuenciaIdentificadores++;

            return prefijo
                + '-'
                + secuenciaIdentificadores;

        }

        function mostrarMensaje(texto) {

            if (!mensaje) {

                return;

            }

            mensaje.textContent = texto;

            mensaje.hidden = false;

            mensaje.scrollIntoView({

                behavior: 'smooth',

                block: 'nearest',

            });

        }

        function ocultarMensaje() {

            if (!mensaje) {

                return;

            }

            mensaje.textContent = '';

            mensaje.hidden = true;

        }

        function marcarModificado() {

            if (soloLectura || enviando) {

                return;

            }

            modificado = true;

            ocultarMensaje();

        }

        function crearCelda(fila, texto = '') {

            const celda = document.createElement('td');

            celda.textContent = comoTexto(texto);

            fila.appendChild(celda);

            return celda;

        }

        function crearBoton(texto, clase, accion) {

            const boton = document.createElement('button');

            boton.type = 'button';

            boton.className = clase;

            boton.textContent = texto;

            boton.addEventListener('click', accion);

            return boton;

        }

        function crearInput(valor, opciones = {}) {

            const input = document.createElement('input');

            input.type = opciones.tipo || 'text';

            input.className =
                'rv-input'
                + (
                    opciones.clase
                        ? ' ' + opciones.clase
                        : ''
                );

            input.value = comoTexto(valor);

            input.disabled = soloLectura;

            input.autocomplete = 'off';

            if (opciones.maxLength) {

                input.maxLength = opciones.maxLength;

            }

            if (opciones.min !== undefined) {

                input.min = String(opciones.min);

            }

            if (opciones.max !== undefined) {

                input.max = String(opciones.max);

            }

            if (opciones.step !== undefined) {

                input.step = String(opciones.step);

            }

            if (opciones.inputMode) {

                input.inputMode = opciones.inputMode;

            }

            if (opciones.etiqueta) {

                input.setAttribute(
                    'aria-label',
                    opciones.etiqueta
                );

            }

            return input;

        }

        function agregarOpcion(
            select,
            valor,
            etiqueta
        ) {

            const opcion =
                document.createElement('option');

            opcion.value = comoTexto(valor);

            opcion.textContent =
                comoTexto(etiqueta);

            select.appendChild(opcion);

        }

        function crearSelect(etiqueta) {

            const select =
                document.createElement('select');

            select.className = 'rv-input';

            select.disabled = soloLectura;

            select.setAttribute(
                'aria-label',
                etiqueta
            );

            return select;

        }

        /*
        |--------------------------------------------------------------------------
        | Inicializar campos documentales
        |--------------------------------------------------------------------------
        */

        const camposIniciales = esObjeto(
            revisionInicial.fields
        )
            ? revisionInicial.fields
            : {};

        const inputsDocumentales = Array.from(

            document.querySelectorAll(
                '[data-document-field]'
            )

        );

        inputsDocumentales.forEach(input => {

            const campo =
                input.dataset.documentField;

            input.value =
                comoTexto(camposIniciales[campo]);

            input.disabled = soloLectura;

            input.addEventListener(
                'input',
                marcarModificado
            );

        });

        if (observaciones) {

            observaciones.value =
                comoTexto(
                    revisionInicial.observaciones
                );

            observaciones.disabled =
                soloLectura;

            observaciones.addEventListener(
                'input',
                marcarModificado
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Preparar estudiantes con identificadores internos
        |--------------------------------------------------------------------------
        |
        | Los identificadores internos existen solamente
        | durante la edición en el navegador.
        |
        | Permiten mantener las asociaciones académicas
        | aunque se eliminen filas anteriores.
        |
        */

        const estudiantesOriginales = comoLista(
            revisionInicial.students
        );

        const estudiantes = esActa

            ? estudiantesOriginales.map(fila => {

                const datos = {};

                configuracion.camposEstudiante.forEach(
                    campo => {

                        datos[campo] = comoTexto(
                            esObjeto(fila)
                                ? fila[campo]
                                : null
                        );

                    }
                );

                return {

                    id: nuevoIdentificador('estudiante'),

                    datos,

                };

            })

            : [];

        /*
        |--------------------------------------------------------------------------
        | Preparar periodos con identificadores internos
        |--------------------------------------------------------------------------
        */

        const periodosOriginales = comoLista(
            revisionInicial.academic_periods
        );

        const periodos = esCertificado

            ? periodosOriginales.map(fila => ({

                id: nuevoIdentificador('periodo'),

                grado: comoTexto(
                    esObjeto(fila)
                        ? fila.grado
                        : null
                ),

                anio: comoTexto(
                    esObjeto(fila)
                        ? fila.anio
                        : null
                ),

            }))

            : [];

        /*
        |--------------------------------------------------------------------------
        | Preparar asignaturas y relaciones académicas
        |--------------------------------------------------------------------------
        */

        const asignaturasOriginales = comoLista(
            revisionInicial.subjects
        );

        const asignaturas = admiteAsignaturas

            ? asignaturasOriginales.map(fila => {

                const datos = esObjeto(fila)
                    ? fila
                    : {};

                const indiceEstudiante =
                    enteroOpcional(
                        datos.estudiante_indice
                    );

                const indicePeriodo =
                    enteroOpcional(
                        datos.periodo_indice
                    );

                const estudiante =

                    esActa
                    && indiceEstudiante !== null

                        ? estudiantes[indiceEstudiante]

                        : null;

                const periodo =

                    esCertificado
                    && indicePeriodo !== null

                        ? periodos[indicePeriodo]

                        : null;

                return {

                    id: nuevoIdentificador('asignatura'),

                    estudianteId:
                        estudiante?.id || null,

                    periodoId:
                        periodo?.id || null,

                    asignatura:
                        comoTexto(datos.asignatura),

                    calificacion:
                        comoTexto(datos.calificacion),

                    resultado:
                        comoTexto(datos.resultado),

                    observacion:
                        comoTexto(datos.observacion),

                };

            })

            : [];

        /*
        |--------------------------------------------------------------------------
        | Verificar límites iniciales
        |--------------------------------------------------------------------------
        |
        | No se eliminan automáticamente registros
        | reconocidos por el OCR cuando superan los límites.
        |
        */

        function limitesExcedidos() {

            return estudiantes.length
                    > configuracion.maxEstudiantes

                || periodos.length
                    > configuracion.maxPeriodos

                || asignaturas.length
                    > configuracion.maxAsignaturas;

        }

        /*
        |--------------------------------------------------------------------------
        | Etiquetas de estudiantes y periodos
        |--------------------------------------------------------------------------
        */

        function etiquetaEstudiante(
            estudiante,
            indice
        ) {

            const datos = estudiante.datos;

            const nombreCompleto =

                limpiarTexto(datos.nombre_completo)

                || [

                    datos.apellido_paterno,

                    datos.apellido_materno,

                    datos.nombres,

                ].map(comoTexto)
                    .map(valor => valor.trim())
                    .filter(Boolean)
                    .join(' ');

            let etiqueta =

                String(indice + 1)
                + '. '
                + (
                    nombreCompleto
                    || 'Estudiante sin nombre'
                );

            if (limpiarTexto(datos.dni)) {

                etiqueta +=

                    ' — DNI: '
                    + datos.dni.trim();

            }

            return etiqueta;

        }

        function etiquetaPeriodo(
            periodo,
            indice
        ) {

            return String(indice + 1)

                + '. Grado '

                + (
                    limpiarTexto(periodo.grado)
                    || 'pendiente'
                )

                + ' — Año '

                + (
                    limpiarTexto(periodo.anio)
                    || 'pendiente'
                );

        }

        /*
        |--------------------------------------------------------------------------
        | Actualizar opciones de relaciones académicas
        |--------------------------------------------------------------------------
        */

        function cargarOpcionesReferencia(
            select,
            asignatura
        ) {

            select.replaceChildren();

            agregarOpcion(

                select,

                '',

                esActa
                    ? 'Estudiante pendiente'
                    : 'Periodo pendiente'

            );

            if (esActa) {

                estudiantes.forEach(
                    (estudiante, indice) => {

                        agregarOpcion(

                            select,

                            estudiante.id,

                            etiquetaEstudiante(
                                estudiante,
                                indice
                            )

                        );

                    }
                );

                select.value =
                    asignatura.estudianteId || '';

            } else if (esCertificado) {

                periodos.forEach(
                    (periodo, indice) => {

                        agregarOpcion(

                            select,

                            periodo.id,

                            etiquetaPeriodo(
                                periodo,
                                indice
                            )

                        );

                    }
                );

                select.value =
                    asignatura.periodoId || '';

            }

            if (select.selectedIndex === -1) {

                select.value = '';

            }

        }

        const controlesReferencia = new Map();

        function actualizarReferencias() {

            asignaturas.forEach(asignatura => {

                const select =
                    controlesReferencia.get(
                        asignatura.id
                    );

                if (select) {

                    cargarOpcionesReferencia(
                        select,
                        asignatura
                    );

                }

            });

        }

        /*
        |--------------------------------------------------------------------------
        | Actualizar contadores y botones
        |--------------------------------------------------------------------------
        */

        function actualizarContadores() {

            if (studentsCounter) {

                studentsCounter.textContent =

                    estudiantes.length
                    + ' de '
                    + configuracion.maxEstudiantes
                    + ' estudiantes permitidos.';

            }

            if (periodsCounter) {

                periodsCounter.textContent =

                    periodos.length
                    + ' de '
                    + configuracion.maxPeriodos
                    + ' periodos permitidos.';

            }

            if (subjectsCounter) {

                subjectsCounter.textContent =

                    asignaturas.length
                    + ' de '
                    + configuracion.maxAsignaturas
                    + ' asignaturas permitidas.';

            }

            if (addStudent) {

                addStudent.disabled =

                    soloLectura

                    || estudiantes.length
                        >= configuracion.maxEstudiantes;

            }

            if (addPeriod) {

                addPeriod.disabled =

                    soloLectura

                    || periodos.length
                        >= configuracion.maxPeriodos;

            }

            if (addSubject) {

                addSubject.disabled =

                    soloLectura

                    || asignaturas.length
                        >= configuracion.maxAsignaturas;

            }

            if (save) {

                save.disabled =

                    soloLectura

                    || enviando

                    || limitesExcedidos();

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Representar estudiantes
        |--------------------------------------------------------------------------
        */

        const etiquetasEstudiantes = {

            apellido_paterno: 'Apellido paterno',

            apellido_materno: 'Apellido materno',

            nombres: 'Nombres',

            nombre_completo: 'Nombre completo',

            dni: 'DNI',

            codigo_estudiante: 'Código de estudiante',

        };

        const longitudesEstudiantes = {

            apellido_paterno: 100,

            apellido_materno: 100,

            nombres: 150,

            nombre_completo: 350,

            dni: 8,

            codigo_estudiante: 30,

        };

        function renderEstudiantes() {

            if (!studentsBody) {

                return;

            }

            studentsBody.replaceChildren();

            const fragmento =
                document.createDocumentFragment();

            if (estudiantes.length === 0) {

                const fila =
                    document.createElement('tr');

                const celda = crearCelda(

                    fila,

                    'No existen estudiantes registrados.'

                );

                celda.colSpan =

                    1

                    + configuracion.camposEstudiante.length

                    + (soloLectura ? 0 : 1);

                celda.className = 'rv-muted';

                fragmento.appendChild(fila);

            }

            estudiantes.forEach(
                (estudiante, indice) => {

                    const fila =
                        document.createElement('tr');

                    crearCelda(fila, indice + 1);

                    configuracion.camposEstudiante.forEach(
                        campo => {

                            const celda =
                                crearCelda(fila);

                            const input = crearInput(

                                estudiante.datos[campo],

                                {

                                    maxLength:
                                        longitudesEstudiantes[campo]
                                        || 255,

                                    inputMode:
                                        campo === 'dni'
                                            ? 'numeric'
                                            : 'text',

                                    etiqueta:

                                        (
                                            etiquetasEstudiantes[campo]
                                            || campo
                                        )

                                        + ' del estudiante '

                                        + (indice + 1),

                                }

                            );

                            input.addEventListener(
                                'input',
                                () => {

                                    estudiante.datos[campo] =
                                        input.value;

                                    marcarModificado();

                                }
                            );

                            input.addEventListener(
                                'change',
                                actualizarReferencias
                            );

                            celda.appendChild(input);

                        }
                    );

                    if (!soloLectura) {

                        const celda =
                            crearCelda(fila);

                        const boton = crearBoton(

                            'Eliminar',

                            'btn btn-secondary',

                            () => {

                                eliminarEstudiante(
                                    estudiante.id
                                );

                            }

                        );

                        celda.appendChild(boton);

                    }

                    fragmento.appendChild(fila);

                }
            );

            studentsBody.appendChild(fragmento);

            actualizarContadores();

        }

        /*
        |--------------------------------------------------------------------------
        | Agregar estudiante
        |--------------------------------------------------------------------------
        */

        function agregarEstudiante() {

            if (

                soloLectura

                || estudiantes.length
                    >= configuracion.maxEstudiantes

            ) {

                return;

            }

            const datos = {};

            configuracion.camposEstudiante.forEach(
                campo => {

                    datos[campo] = '';

                }
            );

            estudiantes.push({

                id: nuevoIdentificador('estudiante'),

                datos,

            });

            marcarModificado();

            renderEstudiantes();

            actualizarReferencias();

        }

        /*
        |--------------------------------------------------------------------------
        | Eliminar estudiante sin reasignar sus asignaturas
        |--------------------------------------------------------------------------
        */

        function eliminarEstudiante(id) {

            if (soloLectura) {

                return;

            }

            const indice = estudiantes.findIndex(
                estudiante => estudiante.id === id
            );

            if (indice === -1) {

                return;

            }

            const relacionadas = asignaturas.filter(
                asignatura => asignatura.estudianteId === id
            );

            let pregunta =

                '¿Desea eliminar este estudiante '
                + 'del borrador de revisión?';

            if (relacionadas.length > 0) {

                pregunta +=

                    '\n\nExisten '

                    + relacionadas.length

                    + ' asignaturas relacionadas.'

                    + '\nLas asignaturas se conservarán, '

                    + 'pero quedarán pendientes de asignación.';

            }

            if (!window.confirm(pregunta)) {

                return;

            }

            relacionadas.forEach(asignatura => {

                asignatura.estudianteId = null;

            });

            estudiantes.splice(indice, 1);

            marcarModificado();

            renderEstudiantes();

            actualizarReferencias();

        }

        /*
        |--------------------------------------------------------------------------
        | Representar periodos académicos
        |--------------------------------------------------------------------------
        */

        function renderPeriodos() {

            if (!periodsBody) {

                return;

            }

            periodsBody.replaceChildren();

            const fragmento =
                document.createDocumentFragment();

            if (periodos.length === 0) {

                const fila =
                    document.createElement('tr');

                const celda = crearCelda(

                    fila,

                    'No existen periodos académicos registrados.'

                );

                celda.colSpan =
                    soloLectura ? 3 : 4;

                celda.className = 'rv-muted';

                fragmento.appendChild(fila);

            }

            periodos.forEach(
                (periodo, indice) => {

                    const fila =
                        document.createElement('tr');

                    crearCelda(fila, indice + 1);

                    const celdaGrado =
                        crearCelda(fila);

                    const inputGrado = crearInput(

                        periodo.grado,

                        {

                            maxLength: 1,

                            inputMode: 'numeric',

                            etiqueta:

                                'Grado del periodo '

                                + (indice + 1),

                        }

                    );

                    inputGrado.addEventListener(
                        'input',
                        () => {

                            periodo.grado =
                                inputGrado.value;

                            marcarModificado();

                        }
                    );

                    inputGrado.addEventListener(
                        'change',
                        actualizarReferencias
                    );

                    celdaGrado.appendChild(inputGrado);

                    const celdaAnio =
                        crearCelda(fila);

                    const inputAnio = crearInput(

                        periodo.anio,

                        {

                            maxLength: 4,

                            inputMode: 'numeric',

                            etiqueta:

                                'Año del periodo '

                                + (indice + 1),

                        }

                    );

                    inputAnio.addEventListener(
                        'input',
                        () => {

                            periodo.anio =
                                inputAnio.value;

                            marcarModificado();

                        }
                    );

                    inputAnio.addEventListener(
                        'change',
                        actualizarReferencias
                    );

                    celdaAnio.appendChild(inputAnio);

                    if (!soloLectura) {

                        const celda =
                            crearCelda(fila);

                        const boton = crearBoton(

                            'Eliminar',

                            'btn btn-secondary',

                            () => {

                                eliminarPeriodo(
                                    periodo.id
                                );

                            }

                        );

                        celda.appendChild(boton);

                    }

                    fragmento.appendChild(fila);

                }
            );

            periodsBody.appendChild(fragmento);

            actualizarContadores();

        }

        /*
        |--------------------------------------------------------------------------
        | Agregar periodo académico
        |--------------------------------------------------------------------------
        */

        function agregarPeriodo() {

            if (

                soloLectura

                || periodos.length
                    >= configuracion.maxPeriodos

            ) {

                return;

            }

            periodos.push({

                id: nuevoIdentificador('periodo'),

                grado: '',

                anio: '',

            });

            marcarModificado();

            renderPeriodos();

            actualizarReferencias();

        }

        /*
        |--------------------------------------------------------------------------
        | Eliminar periodo sin reasignar sus asignaturas
        |--------------------------------------------------------------------------
        */

        function eliminarPeriodo(id) {

            if (soloLectura) {

                return;

            }

            const indice = periodos.findIndex(
                periodo => periodo.id === id
            );

            if (indice === -1) {

                return;

            }

            const relacionadas = asignaturas.filter(
                asignatura => asignatura.periodoId === id
            );

            let pregunta =

                '¿Desea eliminar este periodo '
                + 'del borrador de revisión?';

            if (relacionadas.length > 0) {

                pregunta +=

                    '\n\nExisten '

                    + relacionadas.length

                    + ' asignaturas relacionadas.'

                    + '\nLas asignaturas se conservarán, '

                    + 'pero quedarán pendientes de asignación.';

            }

            if (!window.confirm(pregunta)) {

                return;

            }

            relacionadas.forEach(asignatura => {

                asignatura.periodoId = null;

            });

            periodos.splice(indice, 1);

            marcarModificado();

            renderPeriodos();

            actualizarReferencias();

        }

        /*
        |--------------------------------------------------------------------------
        | Representar asignaturas y resultados
        |--------------------------------------------------------------------------
        */

        const etiquetasAsignaturas = {

            asignatura: 'Asignatura',

            calificacion: 'Calificación',

            resultado: 'Resultado académico',

            observacion: 'Observación',

        };

        const longitudesAsignaturas = {

            asignatura: 255,

            calificacion: 50,

            observacion: 1000,

        };

        function renderAsignaturas() {

            if (!subjectsBody) {

                return;

            }

            subjectsBody.replaceChildren();

            controlesReferencia.clear();

            const fragmento =
                document.createDocumentFragment();

            if (asignaturas.length === 0) {

                const fila =
                    document.createElement('tr');

                const celda = crearCelda(

                    fila,

                    'No existen asignaturas registradas.'

                );

                celda.colSpan =

                    2

                    + configuracion.camposAsignatura.length

                    + (soloLectura ? 0 : 1);

                celda.className = 'rv-muted';

                fragmento.appendChild(fila);

            }

            asignaturas.forEach(
                (asignatura, indice) => {

                    const fila =
                        document.createElement('tr');

                    crearCelda(fila, indice + 1);

                    /*
                    |--------------------------------------------------------------------------
                    | Relación con estudiante o periodo
                    |--------------------------------------------------------------------------
                    */

                    const celdaReferencia =
                        crearCelda(fila);

                    const selectReferencia =
                        crearSelect(

                            (
                                esActa
                                    ? 'Estudiante'
                                    : 'Periodo académico'
                            )

                            + ' de la asignatura '

                            + (indice + 1)

                        );

                    selectReferencia.classList.add(
                        'rv-reference'
                    );

                    cargarOpcionesReferencia(

                        selectReferencia,

                        asignatura

                    );

                    selectReferencia.addEventListener(
                        'change',
                        () => {

                            const valor =
                                selectReferencia.value
                                || null;

                            if (esActa) {

                                asignatura.estudianteId =
                                    valor;

                            } else if (esCertificado) {

                                asignatura.periodoId =
                                    valor;

                            }

                            marcarModificado();

                        }
                    );

                    controlesReferencia.set(

                        asignatura.id,

                        selectReferencia

                    );

                    celdaReferencia.appendChild(
                        selectReferencia
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Campos de la asignatura
                    |--------------------------------------------------------------------------
                    */

                    configuracion.camposAsignatura.forEach(
                        campo => {

                            const celda =
                                crearCelda(fila);

                            const etiqueta =

                                (
                                    etiquetasAsignaturas[campo]
                                    || campo
                                )

                                + ' de la fila '

                                + (indice + 1);

                            if (campo === 'resultado') {

                                const select =
                                    crearSelect(etiqueta);

                                agregarOpcion(

                                    select,

                                    '',

                                    'Sin determinar'

                                );

                                Object.entries(
                                    configuracion.resultados
                                ).forEach(
                                    ([valor, texto]) => {

                                        agregarOpcion(

                                            select,

                                            valor,

                                            texto

                                        );

                                    }
                                );

                                const resultadoActual =
                                    asignatura.resultado;

                                if (

                                    resultadoActual

                                    && !Object.prototype.hasOwnProperty.call(

                                        configuracion.resultados,

                                        resultadoActual

                                    )

                                ) {

                                    agregarOpcion(

                                        select,

                                        resultadoActual,

                                        'Resultado no reconocido: '

                                            + resultadoActual

                                    );

                                }

                                select.value =
                                    resultadoActual || '';

                                select.addEventListener(
                                    'change',
                                    () => {

                                        asignatura.resultado =
                                            select.value;

                                        marcarModificado();

                                    }
                                );

                                celda.appendChild(select);

                                return;

                            }

                            let clase = '';

                            if (campo === 'asignatura') {

                                clase = 'rv-subject-name';

                            } else if (
                                campo === 'observacion'
                            ) {

                                clase =
                                    'rv-subject-observation';

                            }

                            const input = crearInput(

                                asignatura[campo],

                                {

                                    maxLength:

                                        longitudesAsignaturas[campo]

                                        || 255,

                                    etiqueta,

                                    clase,

                                }

                            );

                            input.addEventListener(
                                'input',
                                () => {

                                    asignatura[campo] =
                                        input.value;

                                    marcarModificado();

                                }
                            );

                            celda.appendChild(input);

                        }
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Acción de eliminación
                    |--------------------------------------------------------------------------
                    */

                    if (!soloLectura) {

                        const celda =
                            crearCelda(fila);

                        const boton = crearBoton(

                            'Eliminar',

                            'btn btn-secondary',

                            () => {

                                eliminarAsignatura(
                                    asignatura.id
                                );

                            }

                        );

                        celda.appendChild(boton);

                    }

                    fragmento.appendChild(fila);

                }
            );

            subjectsBody.appendChild(fragmento);

            actualizarContadores();

        }

        /*
        |--------------------------------------------------------------------------
        | Agregar asignatura
        |--------------------------------------------------------------------------
        */

        function agregarAsignatura() {

            if (

                soloLectura

                || !admiteAsignaturas

                || asignaturas.length
                    >= configuracion.maxAsignaturas

            ) {

                return;

            }

            asignaturas.push({

                id: nuevoIdentificador('asignatura'),

                estudianteId: null,

                periodoId: null,

                asignatura: '',

                calificacion: '',

                resultado: '',

                observacion: '',

            });

            marcarModificado();

            renderAsignaturas();

        }

        /*
        |--------------------------------------------------------------------------
        | Eliminar asignatura
        |--------------------------------------------------------------------------
        */

        function eliminarAsignatura(id) {

            if (soloLectura) {

                return;

            }

            const indice = asignaturas.findIndex(
                asignatura => asignatura.id === id
            );

            if (indice === -1) {

                return;

            }

            const confirmar = window.confirm(

                '¿Desea eliminar esta asignatura '

                + 'del borrador de revisión?'

            );

            if (!confirmar) {

                return;

            }

            asignaturas.splice(indice, 1);

            marcarModificado();

            renderAsignaturas();

        }

        /*
        |--------------------------------------------------------------------------
        | Validar estudiantes
        |--------------------------------------------------------------------------
        */

        function validarEstudiantes() {

            for (
                let indice = 0;
                indice < estudiantes.length;
                indice++
            ) {

                const estudiante =
                    estudiantes[indice];

                const dni = limpiarTexto(
                    estudiante.datos.dni
                );

                if (
                    dni !== null
                    && !/^[0-9]{8}$/.test(dni)
                ) {

                    throw new Error(

                        'El DNI del estudiante '

                        + (indice + 1)

                        + ' debe contener exactamente '

                        + 'ocho dígitos.'

                    );

                }

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Validar periodos
        |--------------------------------------------------------------------------
        */

        function validarPeriodos() {

            for (
                let indice = 0;
                indice < periodos.length;
                indice++
            ) {

                const periodo =
                    periodos[indice];

                const gradoTexto =
                    limpiarTexto(periodo.grado);

                const anioTexto =
                    limpiarTexto(periodo.anio);

                if (gradoTexto !== null) {

                    const grado =
                        enteroOpcional(gradoTexto);

                    if (

                        grado === null

                        || grado < 1

                        || grado > 6

                    ) {

                        throw new Error(

                            'El grado del periodo '

                            + (indice + 1)

                            + ' debe ser un número '

                            + 'entero entre 1 y 6.'

                        );

                    }

                }

                if (anioTexto !== null) {

                    const anio =
                        enteroOpcional(anioTexto);

                    if (

                        anio === null

                        || anio < 1800

                        || anio > configuracion.anioActual

                    ) {

                        throw new Error(

                            'El año académico del periodo '

                            + (indice + 1)

                            + ' no es válido.'

                        );

                    }

                }

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Validar asignaturas
        |--------------------------------------------------------------------------
        */

        function validarAsignaturas() {

            for (
                let indice = 0;
                indice < asignaturas.length;
                indice++
            ) {

                const fila =
                    asignaturas[indice];

                const nombre =
                    limpiarTexto(fila.asignatura);

                const calificacion =
                    limpiarTexto(fila.calificacion);

                const resultado =
                    limpiarTexto(fila.resultado);

                const observacion =
                    limpiarTexto(fila.observacion);

                const tieneContenido =

                    nombre !== null

                    || calificacion !== null

                    || resultado !== null

                    || observacion !== null

                    || fila.estudianteId !== null

                    || fila.periodoId !== null;

                if (!tieneContenido) {

                    continue;

                }

                if (

                    nombre === null

                    || !/\p{L}/u.test(nombre)

                ) {

                    throw new Error(

                        'Indique una asignatura válida '

                        + 'en la fila académica '

                        + (indice + 1)

                        + '.'

                    );

                }

                if (

                    calificacion !== null

                    && !/[\p{L}\p{N}]/u.test(
                        calificacion
                    )

                ) {

                    throw new Error(

                        'La calificación de la asignatura '

                        + (indice + 1)

                        + ' no tiene un formato válido.'

                    );

                }

                if (

                    resultado !== null

                    && !Object.prototype.hasOwnProperty.call(

                        configuracion.resultados,

                        resultado

                    )

                ) {

                    throw new Error(

                        'Seleccione un resultado válido '

                        + 'para la asignatura '

                        + (indice + 1)

                        + '.'

                    );

                }

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Preparar contenido para el controlador
        |--------------------------------------------------------------------------
        */

        function prepararContenido() {

            const fields = {};

            inputsDocumentales.forEach(input => {

                const campo =
                    input.dataset.documentField;

                fields[campo] =
                    limpiarTexto(input.value);

            });

            /*
            |--------------------------------------------------------------------------
            | Conservar índices de estudiantes
            |--------------------------------------------------------------------------
            */

            const indicesEstudiantes = new Map();

            const students = [];

            estudiantes.forEach(estudiante => {

                const datos = {};

                configuracion.camposEstudiante.forEach(
                    campo => {

                        datos[campo] = limpiarTexto(
                            estudiante.datos[campo]
                        );

                    }
                );

                const tieneContenido = Object.values(
                    datos
                ).some(
                    valor => valor !== null
                );

                if (!tieneContenido) {

                    return;

                }

                indicesEstudiantes.set(

                    estudiante.id,

                    students.length

                );

                students.push(datos);

            });

            /*
            |--------------------------------------------------------------------------
            | Conservar índices de periodos
            |--------------------------------------------------------------------------
            */

            const indicesPeriodos = new Map();

            const academicPeriods = [];

            periodos.forEach(periodo => {

                const grado =
                    enteroOpcional(periodo.grado);

                const anio =
                    enteroOpcional(periodo.anio);

                if (

                    grado === null

                    && anio === null

                ) {

                    return;

                }

                indicesPeriodos.set(

                    periodo.id,

                    academicPeriods.length

                );

                academicPeriods.push({

                    grado,

                    anio,

                });

            });

            /*
            |--------------------------------------------------------------------------
            | Convertir referencias internas en índices
            |--------------------------------------------------------------------------
            */

            const subjects = [];

            asignaturas.forEach(
                (asignatura, indice) => {

                    const nombre =
                        limpiarTexto(
                            asignatura.asignatura
                        );

                    const calificacion =
                        limpiarTexto(
                            asignatura.calificacion
                        );

                    const resultado =
                        limpiarTexto(
                            asignatura.resultado
                        );

                    const observacion =
                        limpiarTexto(
                            asignatura.observacion
                        );

                    if (

                        nombre === null

                        && calificacion === null

                        && resultado === null

                        && observacion === null

                        && asignatura.estudianteId === null

                        && asignatura.periodoId === null

                    ) {

                        return;

                    }

                    let estudianteIndice = null;

                    let periodoIndice = null;

                    if (

                        esActa

                        && asignatura.estudianteId !== null

                    ) {

                        if (
                            !indicesEstudiantes.has(
                                asignatura.estudianteId
                            )
                        ) {

                            throw new Error(

                                'La asignatura '

                                + (indice + 1)

                                + ' está relacionada con '

                                + 'un estudiante vacío '

                                + 'o inexistente.'

                            );

                        }

                        estudianteIndice =
                            indicesEstudiantes.get(
                                asignatura.estudianteId
                            );

                    }

                    if (

                        esCertificado

                        && asignatura.periodoId !== null

                    ) {

                        if (
                            !indicesPeriodos.has(
                                asignatura.periodoId
                            )
                        ) {

                            throw new Error(

                                'La asignatura '

                                + (indice + 1)

                                + ' está relacionada con '

                                + 'un periodo vacío '

                                + 'o inexistente.'

                            );

                        }

                        periodoIndice =
                            indicesPeriodos.get(
                                asignatura.periodoId
                            );

                    }

                    subjects.push({

                        estudiante_indice:
                            estudianteIndice,

                        periodo_indice:
                            periodoIndice,

                        asignatura:
                            nombre,

                        calificacion,

                        resultado,

                        observacion,

                    });

                }
            );

            return {

                fields,

                students,

                academic_periods:
                    academicPeriods,

                subjects,

                observaciones:

                    observaciones

                        ? limpiarTexto(
                            observaciones.value
                        )

                        : null,

            };

        }

        /*
        |--------------------------------------------------------------------------
        | Inicializar representación de registros
        |--------------------------------------------------------------------------
        */

        renderEstudiantes();

        renderPeriodos();

        renderAsignaturas();

        actualizarContadores();

        /*
        |--------------------------------------------------------------------------
        | Protección de documentos en modo de consulta
        |--------------------------------------------------------------------------
        */

        if (soloLectura) {

            return;

        }

        /*
        |--------------------------------------------------------------------------
        | Registrar eventos de edición
        |--------------------------------------------------------------------------
        */

        if (addStudent) {

            addStudent.addEventListener(

                'click',

                agregarEstudiante

            );

        }

        if (addPeriod) {

            addPeriod.addEventListener(

                'click',

                agregarPeriodo

            );

        }

        if (addSubject) {

            addSubject.addEventListener(

                'click',

                agregarAsignatura

            );

        }

        if (limitesExcedidos()) {

            mostrarMensaje(

                'La extracción contiene más registros '

                + 'de los permitidos por el borrador. '

                + 'Revise y reduzca las filas correspondientes '

                + 'antes de guardar. No se han eliminado '

                + 'registros automáticamente.'

            );

        }

        /*
        |--------------------------------------------------------------------------
        | Evitar autocompletado con cambios pendientes
        |--------------------------------------------------------------------------
        */

        if (autocompletado) {

            autocompletado.addEventListener(
                'click',
                event => {

                    if (modificado || enviando) {

                        event.preventDefault();

                        mostrarMensaje(

                            'Debe guardar las correcciones '

                            + 'antes de continuar al '

                            + 'autocompletado académico.'

                        );

                    }

                }
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Advertir sobre modificaciones sin guardar
        |--------------------------------------------------------------------------
        */

        window.addEventListener(
            'beforeunload',
            event => {

                if (modificado && !enviando) {

                    event.preventDefault();

                    event.returnValue = '';

                }

            }
        );

        /*
        |--------------------------------------------------------------------------
        | Verificar disponibilidad del formulario
        |--------------------------------------------------------------------------
        */

        if (

            !formulario

            || !contenidoInput

            || !save

        ) {

            mostrarMensaje(

                'No fue posible inicializar el '

                + 'formulario de revisión documental.'

            );

            if (save) {

                save.disabled = true;

            }

            return;

        }

        /*
        |--------------------------------------------------------------------------
        | Guardar revisión documental
        |--------------------------------------------------------------------------
        */

        formulario.addEventListener(
            'submit',
            event => {

                ocultarMensaje();

                if (

                    soloLectura

                    || enviando

                ) {

                    event.preventDefault();

                    return;

                }

                if (limitesExcedidos()) {

                    event.preventDefault();

                    mostrarMensaje(

                        'La cantidad de registros supera '

                        + 'los límites permitidos.'

                    );

                    return;

                }

                try {

                    /*
                    |--------------------------------------------------------------------------
                    | Validaciones previas
                    |--------------------------------------------------------------------------
                    */

                    validarEstudiantes();

                    validarPeriodos();

                    validarAsignaturas();

                    /*
                    |--------------------------------------------------------------------------
                    | Preparar borrador completo
                    |--------------------------------------------------------------------------
                    */

                    const contenido =
                        prepararContenido();

                    const contenidoJson =
                        JSON.stringify(contenido);

                    const tamanioBytes =
                        new TextEncoder()
                            .encode(contenidoJson)
                            .length;

                    if (

                        tamanioBytes
                            > configuracion.maxBytes

                    ) {

                        throw new Error(

                            'La revisión supera el tamaño '

                            + 'máximo permitido. Reduzca '

                            + 'el contenido antes de guardar.'

                        );

                    }

                    contenidoInput.value =
                        contenidoJson;

                } catch (error) {

                    event.preventDefault();

                    mostrarMensaje(

                        error instanceof Error

                            ? error.message

                            : 'No fue posible preparar '

                                + 'la revisión documental.'

                    );

                    return;

                }

                /*
                |--------------------------------------------------------------------------
                | Prevenir envíos duplicados
                |--------------------------------------------------------------------------
                */

                enviando = true;

                save.disabled = true;

                save.textContent =
                    'Guardando correcciones...';

            }
        );

        /*
        |--------------------------------------------------------------------------
        | Recuperar estado al regresar desde el navegador
        |--------------------------------------------------------------------------
        */

        window.addEventListener(
            'pageshow',
            event => {

                if (

                    event.persisted

                    && !soloLectura

                ) {

                    window.location.reload();

                }

            }
        );

    })();
</script>

@endsection