@extends('layouts.app')

@section('title', 'Confirmación académica | SIGLAC')

@section('content')

<style>
    .cf-container {
        width: 100%;
        min-width: 0;
    }

    .cf-section {
        background: #ffffff;
        border: 1px solid #dce3eb;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .cf-title {
        color: #17365d;
        font-size: 24px;
        font-weight: 700;
        margin: 0 0 8px;
    }

    .cf-section-title {
        color: #17365d;
        font-size: 18px;
        font-weight: 700;
        margin: 0 0 16px;
    }

    .cf-description {
        color: #64748b;
        font-size: 14px;
        line-height: 1.6;
    }

    .cf-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 16px;
    }

    .cf-field {
        margin-bottom: 15px;
        min-width: 0;
    }

    .cf-field label {
        display: block;
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 7px;
        color: #334155;
    }

    .cf-input,
    .cf-select,
    .cf-textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        background: #ffffff;
        color: #1e293b;
        font-size: 14px;
    }

    .cf-input:focus,
    .cf-select:focus,
    .cf-textarea:focus {
        outline: 2px solid #93c5fd;
        border-color: #2563eb;
    }

    .cf-select:disabled,
    .cf-input:disabled,
    .cf-textarea:disabled {
        background: #f1f5f9;
        color: #64748b;
    }

    .cf-textarea {
        resize: vertical;
        min-height: 75px;
    }

    .cf-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 14px;
    }

    .cf-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        border-radius: 5px;
        padding: 10px 16px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
    }

    .cf-primary {
        background: #17365d;
        color: #ffffff;
    }

    .cf-secondary {
        background: #ffffff;
        border-color: #cbd5e1;
        color: #334155;
    }

    .cf-button:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    .cf-small {
        padding: 7px 12px;
        font-size: 13px;
    }

    .cf-info,
    .cf-warning,
    .cf-error,
    .cf-success {
        padding: 13px 16px;
        border-radius: 5px;
        margin-bottom: 15px;
        font-size: 14px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .cf-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
    }

    .cf-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .cf-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .cf-success {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .cf-muted {
        color: #64748b;
        font-size: 13px;
    }

    .cf-record {
        border: 1px solid #dce3eb;
        border-radius: 6px;
        padding: 16px;
        margin-bottom: 14px;
        background: #f8fafc;
    }

    .cf-record-title {
        font-size: 15px;
        font-weight: 700;
        color: #17365d;
        margin-bottom: 12px;
    }

    .cf-badge {
        display: inline-block;
        border-radius: 4px;
        padding: 4px 9px;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .cf-exacta {
        background: #dcfce7;
        color: #166534;
    }

    .cf-probable {
        background: #fef3c7;
        color: #92400e;
    }

    .cf-ambigua {
        background: #ffedd5;
        color: #9a3412;
    }

    .cf-sin_coincidencia {
        background: #fee2e2;
        color: #991b1b;
    }

    .cf-checkbox {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 14px;
        margin: 12px 0;
        cursor: pointer;
    }

    .cf-checkbox input {
        margin-top: 3px;
    }

    .cf-search {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }

    .cf-search .cf-input {
        flex: 1;
        min-width: 160px;
    }

    .cf-table-wrapper {
        overflow-x: auto;
    }

    .cf-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .cf-table th,
    .cf-table td {
        border-bottom: 1px solid #e2e8f0;
        padding: 10px;
        text-align: left;
        vertical-align: top;
    }

    .cf-table th {
        background: #f1f5f9;
        color: #334155;
    }

    .cf-hidden,
    .cf-container [hidden] {
        display: none !important;
    }

    .cf-required {
        color: #b91c1c;
    }

    .cf-result {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .cf-storage-section {
        border-left: 4px solid #17365d;
    }

    .cf-storage-summary {
        background: #f8fafc;
        border: 1px solid #dce3eb;
        border-radius: 6px;
        padding: 16px;
        margin-bottom: 15px;
    }

    .cf-storage-summary p {
        margin: 6px 0;
        font-size: 14px;
    }

    .cf-closure-section {
        border-left: 4px solid #b45309;
    }

    .cf-closed-section {
        border-left: 4px solid #166534;
    }

    @media (max-width: 768px) {
        .cf-section {
            padding: 14px;
        }

        .cf-grid {
            grid-template-columns: 1fr;
        }

        .cf-actions {
            align-items: stretch;
        }

        .cf-title {
            font-size: 21px;
        }
    }
</style>

@php
    $propuesta = $preparacion['propuesta'] ?? [];
    $seleccion = $preparacion['seleccion'] ?? [];
    $revision = $preparacion['revision'] ?? [];
    $campos = $propuesta['campos_revisados'] ?? [];

    $estados = [
        'exacta' => 'Coincidencia exacta',
        'probable' => 'Coincidencia probable',
        'ambigua' => 'Coincidencia ambigua',
        'sin_coincidencia' => 'Sin coincidencia',
    ];

    $tiposDocumento = [
        'acta_historica' => 'Acta histórica',
        'acta_subsanacion' => 'Acta de subsanación',
        'certificado_historico' => 'Certificado histórico',
    ];

    $estadosRevision = [
        'pendiente' => 'Pendiente',
        'en_revision' => 'En revisión',
        'validado' => 'Validado',
        'rechazado' => 'Rechazado',
    ];

    $etiquetas = [
        'codigo_modular' => 'Código modular',
        'institucion_educativa' => 'Institución educativa',
        'nivel' => 'Nivel educativo',
        'grado' => 'Grado',
        'ciclo' => 'Ciclo',
        'modalidad' => 'Modalidad',
        'numero_acta' => 'Número de acta',
        'anio_academico' => 'Año académico',
        'seccion' => 'Sección',
        'fecha_acta' => 'Fecha del acta',
        'numero_serie' => 'Número de serie',
        'fecha_emision' => 'Fecha de emisión',
        'dni' => 'DNI',
        'apellido_paterno' => 'Apellido paterno',
        'apellido_materno' => 'Apellido materno',
        'nombres' => 'Nombres',
        'nombre_completo' => 'Nombre completo',
        'codigo_estudiante' => 'Código de estudiante',
    ];

    $etiquetasResultadosAcademicos = [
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

    /*
    |--------------------------------------------------------------------------
    | Información académica revisada
    |--------------------------------------------------------------------------
    */

    $esSubsanacion =
        $digitalizacion->tipo_documento === 'acta_subsanacion';

    $asignaturasRevisadas = $revision['subjects'] ?? [];

    $estructuraAsignaturasValida =
        is_array($asignaturasRevisadas)
        && array_is_list($asignaturasRevisadas)
        && count($asignaturasRevisadas) <= 3000;

    if ($estructuraAsignaturasValida) {

        foreach ($asignaturasRevisadas as $asignaturaRevisada) {

            if (!is_array($asignaturaRevisada)) {

                $estructuraAsignaturasValida = false;

                break;
            }
        }
    }

    $asignaturasRevisadas = $estructuraAsignaturasValida
        ? $asignaturasRevisadas
        : [];

    $totalAsignaturasRevisadas =
        count($asignaturasRevisadas);

    $totalCursosDesaprobadosRevisados = 0;

    if ($digitalizacion->tipo_documento === 'acta_historica') {

        foreach ($asignaturasRevisadas as $asignaturaRevisada) {

            if (($asignaturaRevisada['resultado'] ?? null) === 'desaprobado') {

                $totalCursosDesaprobadosRevisados++;
            }
        }
    }

    $mostrarAsignaturas =
        $totalAsignaturasRevisadas > 0
        || $esSubsanacion
        || !$estructuraAsignaturasValida;

    $propuestasAsignaturas = collect(
        $propuesta['asignaturas'] ?? []
    )->keyBy('indice');

    $seleccionesAsignaturas = collect(
        $seleccion['asignaturas'] ?? []
    )->keyBy('indice');

    /*
    |--------------------------------------------------------------------------
    | Estado documental y protección de registros
    |--------------------------------------------------------------------------
    */

    $datosPersistencia = $digitalizacion->datos_extraidos ?? [];

    $persistenciaExistente =
        is_array($datosPersistencia)
        && array_key_exists('persistencia_academica', $datosPersistencia);

    $cierreExistente =
        is_array($datosPersistencia)
        && array_key_exists('cierre_documental', $datosPersistencia);

    $persistenciaAcademica = $persistenciaAcademica
        ?? ($datosPersistencia['persistencia_academica'] ?? []);

    $persistenciaAcademica = is_array($persistenciaAcademica)
        ? $persistenciaAcademica
        : [];

    $cierreDocumental = $cierreDocumental
        ?? ($datosPersistencia['cierre_documental'] ?? []);

    $cierreDocumental = is_array($cierreDocumental)
        ? $cierreDocumental
        : [];

    $resultadoPersistencia = $persistenciaAcademica['resultado'] ?? [];

    $resultadoPersistencia = is_array($resultadoPersistencia)
        ? $resultadoPersistencia
        : [];

    $documentoAlmacenado =
        ($documentoAlmacenado ?? false) === true
        && $persistenciaExistente
        && ($persistenciaAcademica['persistido'] ?? false) === true;

    $documentoCerrado =
        ($documentoCerrado ?? false) === true
        && $documentoAlmacenado
        && $cierreExistente
        && $digitalizacion->estado_revision === 'validado'
        && ($cierreDocumental['cierre_definitivo'] ?? false) === true
        && ($cierreDocumental['integridad_verificada'] ?? false) === true
        && ($persistenciaAcademica['cierre_documental_pendiente'] ?? null) === false;

    $documentoProtegido =
        ($documentoProtegido ?? false)
        || ($soloLectura ?? false)
        || $persistenciaExistente
        || $cierreExistente
        || !is_array($datosPersistencia)
        || $digitalizacion->estado_revision !== 'en_revision';

    $cierreDocumentalPendiente =
        $documentoAlmacenado
        && !$documentoCerrado
        && !$cierreExistente
        && $digitalizacion->estado_revision === 'en_revision'
        && ($persistenciaAcademica['cierre_documental_pendiente'] ?? false) === true;

    $estadoInconsistente =
        $documentoProtegido
        && !$documentoCerrado
        && !$cierreDocumentalPendiente;

    $puedeCerrar =
        ($puedeCerrar ?? false) === true
        && $cierreDocumentalPendiente
        && $digitalizacion->activo
        && $digitalizacion->estado_ocr === 'procesado';

    $usuarioConfirmacion = auth()->user();

    /*
    |--------------------------------------------------------------------------
    | Autorizaciones académicas
    |--------------------------------------------------------------------------
    */

    $puedeConsultarAsignaturas =
        $usuarioConfirmacion
        && $usuarioConfirmacion->activo
        && $usuarioConfirmacion->hasPermission('asignaturas.ver');

    $puedeConsultarCursosOrigen =
        ($puedeConsultarCursosOrigen ?? false) === true
        && $puedeConsultarAsignaturas
        && $usuarioConfirmacion
        && $usuarioConfirmacion->hasPermission('cursos_desaprobados.ver')
        && $usuarioConfirmacion->hasPermission('actas.ver');

    $puedeRegistrarCursosDesaprobados =
        ($puedeRegistrarCursosDesaprobados ?? false) === true
        && $usuarioConfirmacion
        && $usuarioConfirmacion->hasPermission('cursos_desaprobados.crear');

    $puedeRegistrarSubsanaciones =
        ($puedeRegistrarSubsanaciones ?? false) === true
        && $usuarioConfirmacion
        && $usuarioConfirmacion->hasPermission('subsanaciones.crear');

    $puedeValidarAsignaturas =
        $estructuraAsignaturasValida
        && (
            $totalAsignaturasRevisadas === 0
            || $puedeConsultarAsignaturas
        )
        && (
            !$esSubsanacion
            || (
                $totalAsignaturasRevisadas > 0
                && $puedeConsultarCursosOrigen
            )
        );

    /*
    |--------------------------------------------------------------------------
    | Autorización de almacenamiento académico
    |--------------------------------------------------------------------------
    */

    $puedeAlmacenar =
        $usuarioConfirmacion
        && $usuarioConfirmacion->activo
        && $digitalizacion->activo
        && $digitalizacion->estado_ocr === 'procesado'
        && $digitalizacion->estado_revision === 'en_revision'
        && !$documentoProtegido
        && $puedeValidarAsignaturas
        && $usuarioConfirmacion->hasPermission('digitalizaciones.ver')
        && $usuarioConfirmacion->hasPermission('digitalizaciones.revisar')
        && $usuarioConfirmacion->hasPermission('estudiantes.ver')
        && (
            (
                $esActa
                && $usuarioConfirmacion->hasPermission('actas.crear')
                && $usuarioConfirmacion->hasPermission('actas.asignar_estudiantes')
            )
            ||
            (
                $esCertificado
                && $usuarioConfirmacion->hasPermission('certificados.crear')
            )
        )
        && (
            $totalCursosDesaprobadosRevisados === 0
            || $puedeRegistrarCursosDesaprobados
        )
        && (
            !$esSubsanacion
            || $puedeRegistrarSubsanaciones
        );

    $numeroSeccionAsignaturas = $esCertificado ? 5 : 4;

    $numeroSeccionValidacion =
        $numeroSeccionAsignaturas + ($mostrarAsignaturas ? 1 : 0);

    $numeroSeccionAlmacenamiento =
        $numeroSeccionValidacion + 1;

    /*
    |--------------------------------------------------------------------------
    | Configuración segura de JavaScript
    |--------------------------------------------------------------------------
    */

    $configuracionConfirmacion = [
        'esActa' => (bool) $esActa,
        'esCertificado' => (bool) $esCertificado,
        'esSubsanacion' => (bool) $esSubsanacion,
        'digitalizacionId' => (int) $digitalizacion->id,
        'tipoDocumento' => $digitalizacion->tipo_documento,
        'revisionVersion' => $preparacion['revision_version'] ?? '',
        'nivelInicial' => $seleccion['nivel_id'] ?? null,
        'gradoInicial' => $seleccion['grado_id'] ?? null,
        'puedeAlmacenar' => (bool) $puedeAlmacenar,
        'puedeCerrar' => (bool) $puedeCerrar,
        'puedeValidarAsignaturas' => (bool) $puedeValidarAsignaturas,
        'puedeConsultarAsignaturas' => (bool) $puedeConsultarAsignaturas,
        'puedeConsultarCursosOrigen' => (bool) $puedeConsultarCursosOrigen,
        'puedeRegistrarCursosDesaprobados' => (bool) $puedeRegistrarCursosDesaprobados,
        'puedeRegistrarSubsanaciones' => (bool) $puedeRegistrarSubsanaciones,
        'estructuraAsignaturasValida' => (bool) $estructuraAsignaturasValida,
        'totalAsignaturasRevisadas' => $totalAsignaturasRevisadas,
        'totalCursosDesaprobadosRevisados' => $totalCursosDesaprobadosRevisados,
        'maxAsignaturas' => 3000,
        'persistido' => (bool) $documentoAlmacenado,
        'cerrado' => (bool) $documentoCerrado,
        'actaId' => $resultadoPersistencia['acta_id'] ?? null,
        'certificadoId' => $resultadoPersistencia['certificado_id'] ?? null,

        'urlCatalogos' => route(
            'digitalizaciones.ocr.confirmacion.catalogo',
            [
                'digitalizacion' => $digitalizacion,
                'catalogo' => 'CATALOGO',
            ]
        ),

        'urlValidar' => route(
            'digitalizaciones.ocr.confirmacion.validar',
            $digitalizacion
        ),

        'urlAlmacenar' => route(
            'digitalizaciones.ocr.confirmacion.almacenar',
            $digitalizacion
        ),

        'urlCierre' => route(
            'digitalizaciones.ocr.cierre',
            $digitalizacion
        ),

        'urlConfirmacion' => route(
            'digitalizaciones.ocr.confirmacion',
            $digitalizacion
        ),

        'urlEstado' => route(
            'digitalizaciones.ocr.estado',
            $digitalizacion
        ),
    ];
@endphp

<div class="cf-container">

    {{-- ENCABEZADO --}}

    <div class="cf-section">

        <h1 class="cf-title">
            Confirmación académica
        </h1>

        <p class="cf-description" id="cf-descripcion-principal">

            @if ($documentoCerrado)
                Consulte la información académica almacenada
                y la trazabilidad del cierre documental definitivo.
            @elseif ($cierreDocumentalPendiente)
                Consulte los registros académicos almacenados
                y autorice el cierre documental cuando corresponda.
            @elseif ($estadoInconsistente)
                El documento se encuentra protegido.
                Verifique su estado antes de continuar.
            @else
                Verifique las coincidencias académicas,
                confirme los registros correspondientes
                al documento digitalizado y autorice
                su almacenamiento definitivo.
            @endif

        </p>

        <div class="cf-actions">

            @if (!$documentoProtegido)

                <a
                    href="{{ route('digitalizaciones.ocr.autocompletado', $digitalizacion) }}"
                    class="cf-button cf-secondary"
                    data-cf-edicion
                >
                    Volver al autocompletado
                </a>

                <a
                    href="{{ route('digitalizaciones.ocr.revision', $digitalizacion) }}"
                    class="cf-button cf-secondary"
                    data-cf-edicion
                >
                    Volver a la revisión
                </a>

            @endif

            <a
                href="{{ route('digitalizaciones.ocr.estado', $digitalizacion) }}"
                class="cf-button cf-secondary"
            >
                Estado documental
            </a>

            <a
                href="{{ route('digitalizaciones.index') }}"
                class="cf-button cf-secondary"
            >
                Volver a digitalizaciones
            </a>

        </div>
    </div>

    {{-- INFORMACIÓN GENERAL --}}

    <div class="cf-section">

        <h2 class="cf-section-title">
            Información del documento
        </h2>

        <div class="cf-grid">

            <div>
                <strong>ID de digitalización</strong>
                <p>{{ $digitalizacion->id }}</p>
            </div>

            <div>
                <strong>Tipo de documento</strong>
                <p>
                    {{ $tiposDocumento[$digitalizacion->tipo_documento]
                        ?? $digitalizacion->tipo_documento }}
                </p>
            </div>

            <div>
                <strong>Estado de revisión</strong>
                <p id="cf-estado-revision">
                    {{ $estadosRevision[$digitalizacion->estado_revision]
                        ?? $digitalizacion->estado_revision }}
                </p>
            </div>

            <div>
                <strong>Almacenamiento académico</strong>

                <p id="cf-estado-persistencia">

                    @if ($documentoAlmacenado)
                        <span class="cf-badge cf-exacta">
                            Almacenado
                        </span>
                    @elseif ($documentoProtegido)
                        <span class="cf-badge cf-ambigua">
                            Requiere verificación
                        </span>
                    @else
                        <span class="cf-badge cf-probable">
                            Pendiente de almacenamiento
                        </span>
                    @endif

                </p>
            </div>

            <div>
                <strong>Cierre documental</strong>

                <p id="cf-estado-cierre">

                    @if ($documentoCerrado)
                        <span class="cf-badge cf-exacta">
                            Cierre definitivo
                        </span>
                    @elseif ($cierreDocumentalPendiente)
                        <span class="cf-badge cf-probable">
                            Pendiente de cierre
                        </span>
                    @elseif ($estadoInconsistente)
                        <span class="cf-badge cf-ambigua">
                            Requiere verificación
                        </span>
                    @else
                        <span class="cf-badge cf-probable">
                            Pendiente de almacenamiento
                        </span>
                    @endif

                </p>
            </div>

        </div>

        <div id="cf-informacion-documental">

            @if ($estadoInconsistente)

                <div class="cf-error">
                    No se puede confirmar la consistencia del estado
                    documental. Las operaciones académicas y el cierre
                    permanecen bloqueados.
                </div>

            @elseif ($documentoCerrado)

                <div class="cf-success">
                    El documento ha sido validado definitivamente.
                    La información se presenta en modo de solo lectura.
                </div>

            @elseif ($cierreDocumentalPendiente)

                <div class="cf-success">
                    La información académica ya se encuentra almacenada.
                    No se permite repetir el almacenamiento ni modificar
                    la revisión que originó los registros.
                </div>

            @else

                <div class="cf-info">
                    Primero deberá validar la selección académica.
                    Después podrá autorizar su almacenamiento definitivo,
                    siempre que disponga de los permisos necesarios.
                </div>

                @if (!$puedeAlmacenar)

                    <div class="cf-warning">
                        El almacenamiento definitivo no está autorizado
                        para su usuario o para el estado actual del documento.
                    </div>

                @endif

                @if (!$estructuraAsignaturasValida)

                    <div class="cf-error">
                        La estructura de asignaturas revisadas no es válida
                        o supera el límite permitido.
                        Regrese a la revisión documental.
                    </div>

                @endif

                @if ($totalAsignaturasRevisadas > 0 && !$puedeConsultarAsignaturas)

                    <div class="cf-warning">
                        Su usuario no dispone de autorización para
                        consultar el catálogo de asignaturas.
                    </div>

                @endif

                @if ($totalCursosDesaprobadosRevisados > 0 && !$puedeRegistrarCursosDesaprobados)

                    <div class="cf-warning">
                        El documento contiene cursos desaprobados,
                        pero su usuario no dispone de autorización
                        para registrarlos.
                    </div>

                @endif

                @if ($esSubsanacion && !$puedeConsultarCursosOrigen)

                    <div class="cf-warning">
                        Su usuario no dispone de autorización para
                        consultar los cursos desaprobados de origen.
                    </div>

                @endif

                @if ($esSubsanacion && !$puedeRegistrarSubsanaciones)

                    <div class="cf-warning">
                        Su usuario no dispone de autorización
                        para registrar subsanaciones.
                    </div>

                @endif

                @if ($esSubsanacion && $totalAsignaturasRevisadas === 0)

                    <div class="cf-error">
                        El acta de subsanación no contiene asignaturas
                        revisadas. Complete la revisión antes de continuar.
                    </div>

                @endif

            @endif

        </div>
    </div>

    {{-- ADVERTENCIAS DEL AUTOCOMPLETADO --}}

    @if (!$documentoProtegido && !empty($propuesta['advertencias']))

        <div class="cf-section" data-cf-edicion>

            <h2 class="cf-section-title">
                Advertencias del autocompletado
            </h2>

            <div class="cf-warning">
                <ul>
                    @foreach ($propuesta['advertencias'] as $advertencia)
                        <li>{{ $advertencia }}</li>
                    @endforeach
                </ul>
            </div>

        </div>

    @endif

    {{-- DATOS DOCUMENTALES REVISADOS --}}

    <div class="cf-section">

        <h2 class="cf-section-title">
            Datos documentales revisados
        </h2>

        <div class="cf-table-wrapper">

            <table class="cf-table">

                <thead>
                    <tr>
                        <th>Campo</th>
                        <th>Valor revisado</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($campos as $campo => $valor)

                        @if (is_scalar($valor) || $valor === null)

                            <tr>
                                <td>
                                    {{ $etiquetas[$campo] ?? $campo }}
                                </td>

                                <td>
                                    {{ $valor !== null && $valor !== ''
                                        ? $valor
                                        : 'No registrado' }}
                                </td>
                            </tr>

                        @endif

                    @empty

                        <tr>
                            <td colspan="2">
                                No existen datos documentales disponibles.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>
    </div>

    {{-- DOCUMENTO PROTEGIDO --}}

    @if ($documentoProtegido)

        @if ($documentoAlmacenado)

            <div class="cf-section cf-storage-section">

                <h2 class="cf-section-title">
                    Resultado del almacenamiento académico
                </h2>

                <div class="cf-success">
                    La digitalización contiene una persistencia
                    académica registrada.
                </div>

                <div class="cf-storage-summary">

                    @if (!empty($resultadoPersistencia['acta_id']))
                        <p>
                            <strong>Identificador del acta:</strong>
                            {{ $resultadoPersistencia['acta_id'] }}
                        </p>
                    @endif

                    @if (!empty($resultadoPersistencia['certificado_id']))
                        <p>
                            <strong>Identificador del certificado:</strong>
                            {{ $resultadoPersistencia['certificado_id'] }}
                        </p>
                    @endif

                    <p>
                        <strong>Estudiantes:</strong>
                        {{ $resultadoPersistencia['total_estudiantes'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Periodos académicos:</strong>
                        {{ $resultadoPersistencia['total_periodos'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Asignaturas confirmadas:</strong>
                        {{ $resultadoPersistencia['total_asignaturas'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Cursos desaprobados registrados:</strong>
                        {{ $resultadoPersistencia['total_cursos_desaprobados'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Subsanaciones registradas:</strong>
                        {{ $resultadoPersistencia['total_subsanaciones'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Usuario responsable del almacenamiento:</strong>
                        {{ $persistenciaAcademica['almacenado_por'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Fecha de almacenamiento:</strong>
                        {{ $persistenciaAcademica['almacenado_en'] ?? 'No registrada' }}
                    </p>

                    <p>
                        <strong>Versión de revisión:</strong>
                        {{ $persistenciaAcademica['revision_version'] ?? 'No registrada' }}
                    </p>

                    <p>
                        <strong>Estado documental:</strong>

                        @if ($documentoCerrado)
                            Validado definitivamente
                        @elseif ($cierreDocumentalPendiente)
                            Pendiente de cierre documental
                        @else
                            Requiere verificación
                        @endif
                    </p>

                </div>

                @php
                    $datosAcademicosAlmacenados =
                        $persistenciaAcademica['datos_academicos'] ?? [];

                    $datosDocumentalesAlmacenados =
                        $persistenciaAcademica['datos_documentales'] ?? [];

                    $decisionesAlmacenadas =
                        $persistenciaAcademica['decisiones'] ?? [];

                    $etiquetasAcademicas = [
                        'institucion_educativa_id' => 'ID de institución educativa',
                        'nivel_id' => 'ID de nivel educativo',
                        'grado_id' => 'ID de grado académico',
                        'estudiante_id' => 'ID del titular',
                        'ubicacion_id' => 'ID de ubicación física',
                        'tipo_acta_id' => 'ID del tipo de acta',
                        'anio' => 'Año académico',
                        'anio_academico' => 'Año académico',
                        'numero_acta' => 'Número de acta',
                        'numero_serie' => 'Número de serie',
                        'fecha_acta' => 'Fecha del acta',
                        'fecha_emision' => 'Fecha de emisión',
                        'seccion' => 'Sección',
                        'observaciones' => 'Observaciones',
                    ];

                    $asignaturasAlmacenadas =
                        $datosAcademicosAlmacenados['asignaturas'] ?? [];

                    $cursosDesaprobadosAlmacenados =
                        $resultadoPersistencia['cursos_desaprobados_registrados'] ?? [];

                    $subsanacionesAlmacenadas =
                        $resultadoPersistencia['subsanaciones_registradas'] ?? [];
                @endphp

                <h3 class="cf-record-title">
                    Información académica y documental almacenada
                </h3>

                <div class="cf-table-wrapper">
                    <table class="cf-table">
                        <thead>
                            <tr>
                                <th>Campo</th>
                                <th>Valor registrado</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ([$datosAcademicosAlmacenados, $datosDocumentalesAlmacenados] as $grupo)

                                @if (is_array($grupo))

                                    @foreach ($grupo as $campo => $valor)

                                        @if (is_scalar($valor) || $valor === null)

                                            <tr>
                                                <td>
                                                    {{ $etiquetasAcademicas[$campo] ?? $etiquetas[$campo] ?? $campo }}
                                                </td>

                                                <td>
                                                    @if (is_bool($valor))
                                                        {{ $valor ? 'Sí' : 'No' }}
                                                    @else
                                                        {{ $valor !== null && $valor !== ''
                                                            ? $valor
                                                            : 'No registrado' }}
                                                    @endif
                                                </td>
                                            </tr>

                                        @endif

                                    @endforeach

                                @endif

                            @endforeach

                        </tbody>
                    </table>
                </div>

                @if (!empty($decisionesAlmacenadas['estudiantes']))

                    <h3 class="cf-record-title">
                        Estudiantes confirmados
                    </h3>

                    <div class="cf-table-wrapper">
                        <table class="cf-table">
                            <thead>
                                <tr>
                                    <th>Fila</th>
                                    <th>ID del estudiante</th>
                                    <th>Confirmado</th>
                                    <th>Justificación</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($decisionesAlmacenadas['estudiantes'] as $decision)

                                    @if (is_array($decision))

                                        <tr>
                                            <td>{{ $loop->iteration }}</td>

                                            <td>
                                                {{ $decision['estudiante_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ ($decision['confirmado'] ?? false) === true ? 'Sí' : 'No' }}
                                            </td>

                                            <td class="cf-result">
                                                {{ $decision['justificacion'] ?? 'Sin observaciones' }}
                                            </td>
                                        </tr>

                                    @endif

                                @endforeach

                            </tbody>
                        </table>
                    </div>

                @endif

                @if ($esCertificado && !empty($datosAcademicosAlmacenados['periodos_academicos']))

                    <h3 class="cf-record-title">
                        Periodos académicos almacenados
                    </h3>

                    <div class="cf-table-wrapper">
                        <table class="cf-table">
                            <thead>
                                <tr>
                                    <th>Periodo</th>
                                    <th>ID del grado</th>
                                    <th>Año académico</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($datosAcademicosAlmacenados['periodos_academicos'] as $periodo)

                                    @if (is_array($periodo))

                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $periodo['grado_id'] ?? 'No registrado' }}</td>
                                            <td>{{ $periodo['anio'] ?? 'No registrado' }}</td>
                                        </tr>

                                    @endif

                                @endforeach

                            </tbody>
                        </table>
                    </div>

                @endif

                {{-- ASIGNATURAS ALMACENADAS --}}

                @if (is_array($asignaturasAlmacenadas) && !empty($asignaturasAlmacenadas))

                    <h3 class="cf-record-title">
                        Asignaturas académicas confirmadas
                    </h3>

                    <div class="cf-table-wrapper">

                        <table class="cf-table">

                            <thead>
                                <tr>
                                    <th>Fila</th>
                                    <th>Estudiante</th>
                                    <th>Asignatura revisada</th>
                                    <th>Asignatura registrada</th>
                                    <th>Grado</th>
                                    <th>Año</th>
                                    <th>Calificación</th>
                                    <th>Resultado</th>
                                    <th>Observación</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($asignaturasAlmacenadas as $asignaturaAlmacenada)

                                    @if (is_array($asignaturaAlmacenada))

                                        <tr>

                                            <td>
                                                {{ $loop->iteration }}
                                            </td>

                                            <td>
                                                {{ $asignaturaAlmacenada['estudiante_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $asignaturaAlmacenada['asignatura_revisada'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $asignaturaAlmacenada['asignatura_registrada']
                                                    ?? $asignaturaAlmacenada['asignatura_id']
                                                    ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $asignaturaAlmacenada['grado_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $asignaturaAlmacenada['anio'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $asignaturaAlmacenada['calificacion'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $etiquetasResultadosAcademicos[$asignaturaAlmacenada['resultado'] ?? '']
                                                    ?? $asignaturaAlmacenada['resultado']
                                                    ?? 'No registrado' }}
                                            </td>

                                            <td class="cf-result">
                                                {{ $asignaturaAlmacenada['observacion'] ?? 'Sin observaciones' }}
                                            </td>

                                        </tr>

                                    @endif

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

                {{-- CURSOS DESAPROBADOS REGISTRADOS --}}

                @if (is_array($cursosDesaprobadosAlmacenados) && !empty($cursosDesaprobadosAlmacenados))

                    <h3 class="cf-record-title">
                        Cursos desaprobados registrados
                    </h3>

                    <div class="cf-table-wrapper">

                        <table class="cf-table">

                            <thead>
                                <tr>
                                    <th>ID del curso</th>
                                    <th>ID del estudiante</th>
                                    <th>ID de asignatura</th>
                                    <th>Calificación revisada</th>
                                    <th>Resultado</th>
                                    <th>Observación</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($cursosDesaprobadosAlmacenados as $cursoAlmacenado)

                                    @if (is_array($cursoAlmacenado))

                                        <tr>

                                            <td>
                                                {{ $cursoAlmacenado['curso_desaprobado_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $cursoAlmacenado['estudiante_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $cursoAlmacenado['asignatura_id'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $cursoAlmacenado['calificacion'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $etiquetasResultadosAcademicos[$cursoAlmacenado['resultado'] ?? '']
                                                    ?? $cursoAlmacenado['resultado']
                                                    ?? 'No registrado' }}
                                            </td>

                                            <td class="cf-result">
                                                {{ $cursoAlmacenado['observacion'] ?? 'Sin observaciones' }}
                                            </td>

                                        </tr>

                                    @endif

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

                {{-- SUBSANACIONES REGISTRADAS --}}

                @if (is_array($subsanacionesAlmacenadas) && !empty($subsanacionesAlmacenadas))

                    <h3 class="cf-record-title">
                        Subsanaciones registradas
                    </h3>

                    <div class="cf-table-wrapper">

                        <table class="cf-table">

                            <thead>
                                <tr>
                                    <th>ID de subsanación</th>
                                    <th>Curso de origen</th>
                                    <th>Acta de origen</th>
                                    <th>Estudiante</th>
                                    <th>Asignatura</th>
                                    <th>Fecha</th>
                                    <th>Calificación</th>
                                    <th>Resultado</th>
                                    <th>Observación</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach ($subsanacionesAlmacenadas as $subsanacionAlmacenada)

                                    @if (is_array($subsanacionAlmacenada))

                                        <tr>

                                            <td>
                                                {{ $subsanacionAlmacenada['subsanacion_id'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['curso_desaprobado_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['acta_origen_id'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['estudiante_id'] ?? 'No registrado' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['asignatura_id'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['fecha_subsanacion'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['calificacion'] ?? 'No registrada' }}
                                            </td>

                                            <td>
                                                {{ $subsanacionAlmacenada['resultado'] ?? 'No registrado' }}
                                            </td>

                                            <td class="cf-result">
                                                {{ $subsanacionAlmacenada['observacion'] ?? 'Sin observaciones' }}
                                            </td>

                                        </tr>

                                    @endif

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

                @if (!empty($persistenciaAcademica['justificacion']))

                    <div class="cf-storage-summary">
                        <strong>Justificación general registrada:</strong>
                        <p class="cf-result">
                            {{ $persistenciaAcademica['justificacion'] }}
                        </p>
                    </div>

                @endif

            </div>

        @endif
                {{-- DOCUMENTO VALIDADO DEFINITIVAMENTE --}}

        @if ($documentoCerrado)

            <div class="cf-section cf-closed-section">

                <h2 class="cf-section-title">
                    Cierre documental definitivo
                </h2>

                <div class="cf-success">
                    El documento se encuentra validado.
                    La integridad académica y documental fue verificada
                    satisfactoriamente al momento del cierre.
                </div>

                <div class="cf-storage-summary">

                    <p>
                        <strong>Estado final:</strong>
                        Validado
                    </p>

                    <p>
                        <strong>Integridad verificada:</strong>
                        Sí
                    </p>

                    <p>
                        <strong>Cierre definitivo:</strong>
                        Sí
                    </p>

                    <p>
                        <strong>Usuario responsable del cierre:</strong>
                        {{ $cierreDocumental['cerrado_por'] ?? 'No registrado' }}
                    </p>

                    <p>
                        <strong>Fecha de cierre:</strong>
                        {{ $cierreDocumental['cerrado_en'] ?? 'No registrada' }}
                    </p>

                    <p>
                        <strong>Versión documental cerrada:</strong>
                        {{ $cierreDocumental['revision_version'] ?? 'No registrada' }}
                    </p>

                    <p>
                        <strong>Observaciones del cierre:</strong>
                    </p>

                    <p class="cf-result">
                        {{ $cierreDocumental['observacion'] ?? 'Sin observaciones' }}
                    </p>

                </div>

                <div class="cf-info">
                    Documento protegido en modo de solo lectura.
                    No se permite repetir el almacenamiento,
                    modificar la revisión OCR ni ejecutar nuevamente
                    el cierre documental.
                </div>

            </div>

        {{-- DOCUMENTO ALMACENADO PENDIENTE DE CIERRE --}}

        @elseif ($cierreDocumentalPendiente)

            <div class="cf-section cf-closure-section">

                <h2 class="cf-section-title">
                    Cierre documental
                </h2>

                <div class="cf-warning">
                    La información académica ya fue almacenada,
                    pero el documento todavía no ha sido validado
                    definitivamente.
                </div>

                @if ($puedeCerrar)

                    <form
                        id="cf-form-cierre"
                        method="POST"
                        action="{{ route('digitalizaciones.ocr.cierre', $digitalizacion) }}"
                    >

                        @csrf

                        <input
                            type="hidden"
                            name="revision_version"
                            value="{{ $preparacion['revision_version'] }}"
                        >

                        <div class="cf-info">
                            El servidor verificará nuevamente la integridad
                            de los registros académicos y su correspondencia
                            con el documento antes de ejecutar el cierre.
                        </div>

                        <div class="cf-field">

                            <label for="cf-observacion-cierre">
                                Observaciones del cierre (opcional)
                            </label>

                            <textarea
                                id="cf-observacion-cierre"
                                name="observacion"
                                class="cf-textarea"
                                maxlength="10000"
                                rows="5"
                                placeholder="Registre las observaciones correspondientes al cierre documental."
                            ></textarea>

                            <p class="cf-muted">
                                Máximo 10 000 caracteres.
                            </p>

                        </div>

                        <div class="cf-warning">
                            El cierre documental es definitivo.
                            Una vez ejecutado, el documento quedará
                            validado y protegido contra modificaciones
                            mediante el flujo OCR.
                        </div>

                        <label class="cf-checkbox">

                            <input
                                type="checkbox"
                                id="cf-confirmar-cierre"
                                name="confirmar_cierre"
                                value="1"
                                required
                            >

                            <span>
                                Confirmo haber verificado la información
                                académica almacenada y autorizo expresamente
                                el cierre documental definitivo.
                            </span>

                        </label>

                        <div
                            id="cf-resultado-cierre"
                            class="cf-hidden cf-result"
                            role="status"
                            aria-live="polite"
                        ></div>

                        <div class="cf-actions">

                            <button
                                type="submit"
                                id="cf-cerrar"
                                class="cf-button cf-primary"
                                disabled
                            >
                                Realizar cierre documental definitivo
                            </button>

                            <a
                                href="{{ route('digitalizaciones.ocr.confirmacion', $digitalizacion) }}"
                                class="cf-button cf-secondary"
                                id="cf-verificar-cierre"
                                hidden
                            >
                                Actualizar estado documental
                            </a>

                        </div>

                    </form>

                @else

                    <div class="cf-warning">
                        Su usuario no dispone de autorización para ejecutar
                        el cierre documental o el documento no reúne
                        las condiciones necesarias.
                    </div>

                @endif

            </div>

        @endif

        <div class="cf-section">

            <div class="cf-actions">

                <a
                    href="{{ route('digitalizaciones.ocr.estado', $digitalizacion) }}"
                    class="cf-button cf-primary"
                >
                    Consultar estado documental
                </a>

                <a
                    href="{{ route('digitalizaciones.index') }}"
                    class="cf-button cf-secondary"
                >
                    Volver a digitalizaciones
                </a>

            </div>

        </div>

    @else

        {{-- FORMULARIO DE CONFIRMACIÓN ACADÉMICA --}}

        <form
            id="cf-form"
            method="POST"
            action="{{ route('digitalizaciones.ocr.confirmacion.validar', $digitalizacion) }}"
        >

            @csrf

            {{-- 1. CATÁLOGOS PRINCIPALES --}}

            <div class="cf-section">

                <h2 class="cf-section-title">
                    1. Selección académica
                </h2>

                <div class="cf-field">

                    <label for="cf-institucion">
                        Institución educativa
                        <span class="cf-required">*</span>
                    </label>

                    @php
                        $estadoInstitucion =
                            $propuesta['institucion']['estado']
                            ?? 'sin_coincidencia';
                    @endphp

                    <span class="cf-badge cf-{{ $estadoInstitucion }}">
                        {{ $estados[$estadoInstitucion] ?? 'Pendiente' }}
                    </span>

                    <div class="cf-search">

                        <input
                            type="text"
                            id="cf-buscar-institucion"
                            class="cf-input"
                            placeholder="Código modular o nombre"
                            maxlength="100"
                        >

                        <button
                            type="button"
                            id="cf-btn-institucion"
                            class="cf-button cf-secondary"
                        >
                            Buscar
                        </button>

                    </div>

                    <select
                        id="cf-institucion"
                        class="cf-select"
                        required
                    >

                        <option value="">
                            Seleccione una institución
                        </option>

                        @foreach ($propuesta['institucion']['candidatos'] ?? [] as $candidato)

                            @if ($candidato['activo'] ?? false)

                                <option
                                    value="{{ $candidato['id'] }}"
                                    @selected(
                                        ($seleccion['institucion_educativa_id'] ?? null)
                                        === $candidato['id']
                                    )
                                >
                                    {{ $candidato['codigo_modular'] }}
                                    -
                                    {{ $candidato['nombre'] }}
                                </option>

                            @endif

                        @endforeach

                    </select>

                    <div class="cf-actions">

                        <button
                            type="button"
                            id="cf-inst-anterior"
                            class="cf-button cf-secondary cf-small"
                            disabled
                        >
                            Anterior
                        </button>

                        <button
                            type="button"
                            id="cf-inst-siguiente"
                            class="cf-button cf-secondary cf-small"
                            disabled
                        >
                            Siguiente
                        </button>

                    </div>

                    <p
                        id="cf-institucion-mensaje"
                        class="cf-muted"
                        aria-live="polite"
                    ></p>

                </div>

                <div class="cf-grid">

                    <div class="cf-field">

                        <label for="cf-nivel">
                            Nivel educativo
                            <span class="cf-required">*</span>
                        </label>

                        <select
                            id="cf-nivel"
                            class="cf-select"
                            required
                            disabled
                        >
                            <option value="">
                                Seleccione una institución
                            </option>
                        </select>

                    </div>

                    @if ($esActa)

                        <div class="cf-field">

                            <label for="cf-grado">
                                Grado académico
                                <span class="cf-required">*</span>
                            </label>

                            <select
                                id="cf-grado"
                                class="cf-select"
                                required
                                disabled
                            >
                                <option value="">
                                    Seleccione un nivel
                                </option>
                            </select>

                        </div>

                    @endif

                </div>

                <div class="cf-field">

                    <label for="cf-justificacion">
                        Justificación de selección manual
                        de institución, nivel o grado
                    </label>

                    <textarea
                        id="cf-justificacion"
                        class="cf-textarea"
                        maxlength="2000"
                        placeholder="Explique las razones de la selección manual, cuando corresponda."
                    ></textarea>

                    <p class="cf-muted">
                        Cuando sea necesaria, la justificación debe
                        contener entre 10 y 2000 caracteres.
                    </p>

                </div>

            </div>

            {{-- 2. CLASIFICACIÓN Y UBICACIÓN DOCUMENTAL --}}

            <div class="cf-section">

                <h2 class="cf-section-title">
                    2. Clasificación y ubicación documental
                </h2>

                <div class="cf-field">

                    <label for="cf-ubicacion">
                        Ubicación física
                        <span class="cf-required">*</span>
                    </label>

                    <div class="cf-search">

                        <input
                            type="text"
                            id="cf-buscar-ubicacion"
                            class="cf-input"
                            maxlength="100"
                            placeholder="Ambiente, estante, caja o descripción"
                        >

                        <button
                            type="button"
                            id="cf-btn-ubicacion"
                            class="cf-button cf-secondary"
                        >
                            Buscar
                        </button>

                    </div>

                    <select
                        id="cf-ubicacion"
                        class="cf-select"
                        required
                    >
                        <option value="">
                            Seleccione una ubicación
                        </option>
                    </select>

                    <div class="cf-actions">

                        <button
                            type="button"
                            id="cf-ubi-anterior"
                            class="cf-button cf-secondary cf-small"
                            disabled
                        >
                            Anterior
                        </button>

                        <button
                            type="button"
                            id="cf-ubi-siguiente"
                            class="cf-button cf-secondary cf-small"
                            disabled
                        >
                            Siguiente
                        </button>

                    </div>

                    <p
                        id="cf-ubicacion-mensaje"
                        class="cf-muted"
                        aria-live="polite"
                    ></p>

                </div>

                @if ($esActa)

                    <div class="cf-field">

                        <label for="cf-tipo-acta">
                            Tipo de acta
                            <span class="cf-required">*</span>
                        </label>

                        <select
                            id="cf-tipo-acta"
                            class="cf-select"
                            required
                        >

                            <option value="">
                                Seleccione un tipo de acta
                            </option>

                            @foreach ($tiposActa as $tipo)

                                <option value="{{ $tipo['id'] }}">
                                    {{ $tipo['nombre'] }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                @endif

            </div>

            {{-- 3. CONFIRMACIÓN DE ESTUDIANTES --}}

            <div class="cf-section">

                <h2 class="cf-section-title">
                    3. Confirmación de estudiantes
                </h2>

                <div class="cf-info">
                    Compare los datos revisados con el estudiante
                    registrado en SIGLAC. Si existe una discrepancia
                    de DNI, deberá corregir primero la revisión.
                </div>

                @forelse ($propuesta['estudiantes'] ?? [] as $fila)

                    @php
                        $indice = (int) $fila['indice'];
                        $identidad = $fila['datos_revisados'] ?? [];
                        $coincidencia = $fila['coincidencia'] ?? [];
                        $estado = $coincidencia['estado'] ?? 'sin_coincidencia';

                        $nombreRevisado =
                            $identidad['nombre_completo']
                            ?? trim(implode(' ', [
                                $identidad['apellido_paterno'] ?? '',
                                $identidad['apellido_materno'] ?? '',
                                $identidad['nombres'] ?? '',
                            ]));
                    @endphp

                    <div
                        class="cf-record cf-estudiante-fila"
                        data-indice="{{ $indice }}"
                    >

                        <div class="cf-record-title">
                            Estudiante {{ $loop->iteration }}
                        </div>

                        <span class="cf-badge cf-{{ $estado }}">
                            {{ $estados[$estado] ?? $estado }}
                        </span>

                        <p>
                            <strong>Nombre revisado:</strong>
                            {{ $nombreRevisado ?: 'No identificado' }}
                        </p>

                        <p>
                            <strong>DNI revisado:</strong>
                            {{ $identidad['dni'] ?? 'No registrado' }}
                        </p>

                        <p class="cf-muted">
                            {{ $coincidencia['mensaje'] ?? '' }}
                        </p>

                        <div class="cf-field">

                            <label for="cf-estudiante-{{ $indice }}">
                                Estudiante registrado
                            </label>

                            <div class="cf-search">

                                <input
                                    type="text"
                                    class="cf-input cf-estudiante-busqueda"
                                    placeholder="DNI, nombres o apellidos"
                                    maxlength="100"
                                    aria-label="Buscar estudiante"
                                >

                                <button
                                    type="button"
                                    class="cf-button cf-secondary cf-estudiante-buscar"
                                >
                                    Buscar
                                </button>

                            </div>

                            <select
                                id="cf-estudiante-{{ $indice }}"
                                class="cf-select cf-estudiante-select"
                                required
                            >

                                <option value="">
                                    Seleccione un estudiante
                                </option>

                                @foreach ($coincidencia['candidatos'] ?? [] as $candidato)

                                    @if ($candidato['activo'] ?? false)

                                        <option
                                            value="{{ $candidato['id'] }}"
                                            @selected(
                                                ($coincidencia['seleccionado_id'] ?? null)
                                                === $candidato['id']
                                            )
                                        >
                                            {{ $candidato['apellido_paterno'] ?? '' }}
                                            {{ $candidato['apellido_materno'] ?? '' }}
                                            {{ $candidato['nombres'] ?? '' }}
                                            -
                                            {{ $candidato['tipo_documento'] ?? '' }}
                                            {{ $candidato['numero_documento'] ?? '' }}
                                        </option>

                                    @endif

                                @endforeach

                            </select>

                            <div class="cf-actions">

                                <button
                                    type="button"
                                    class="cf-button cf-secondary cf-small cf-estudiante-anterior"
                                    disabled
                                >
                                    Anterior
                                </button>

                                <button
                                    type="button"
                                    class="cf-button cf-secondary cf-small cf-estudiante-siguiente"
                                    disabled
                                >
                                    Siguiente
                                </button>

                            </div>

                            <p
                                class="cf-muted cf-estudiante-mensaje"
                                aria-live="polite"
                            ></p>

                        </div>

                        <div class="cf-field">

                            <label for="cf-justificacion-estudiante-{{ $indice }}">
                                Justificación de selección manual
                            </label>

                            <textarea
                                id="cf-justificacion-estudiante-{{ $indice }}"
                                class="cf-textarea cf-estudiante-justificacion"
                                maxlength="2000"
                                placeholder="Complete este campo si la selección no corresponde a una coincidencia exacta."
                            ></textarea>

                        </div>

                        <label class="cf-checkbox">

                            <input
                                type="checkbox"
                                class="cf-estudiante-confirmado"
                                required
                            >

                            <span>
                                Confirmo que el estudiante seleccionado
                                corresponde a esta fila del documento.
                            </span>

                        </label>

                    </div>

                @empty

                    <div class="cf-warning">
                        No existen estudiantes revisados.
                        Regrese a la revisión documental antes de continuar.
                    </div>

                @endforelse

            </div>

            {{-- 4. PERIODOS ACADÉMICOS DEL CERTIFICADO --}}

            @if ($esCertificado)

                <div class="cf-section">

                    <h2 class="cf-section-title">
                        4. Confirmación de periodos académicos
                    </h2>

                    @forelse ($propuesta['periodos_academicos'] ?? [] as $periodo)

                        @php
                            $indicePeriodo = (int) $periodo['indice'];

                            $estadoPeriodo =
                                $periodo['grado']['estado']
                                ?? 'sin_coincidencia';
                        @endphp

                        <div
                            class="cf-record cf-periodo-fila"
                            data-indice="{{ $indicePeriodo }}"
                        >

                            <div class="cf-record-title">
                                Periodo {{ $loop->iteration }}
                            </div>

                            <span class="cf-badge cf-{{ $estadoPeriodo }}">
                                {{ $estados[$estadoPeriodo] ?? $estadoPeriodo }}
                            </span>

                            <p>
                                <strong>Grado revisado:</strong>
                                {{ $periodo['grado_revisado'] ?? 'No registrado' }}
                            </p>

                            <div class="cf-grid">

                                <div class="cf-field">

                                    <label for="cf-periodo-grado-{{ $indicePeriodo }}">
                                        Grado académico
                                    </label>

                                    <select
                                        id="cf-periodo-grado-{{ $indicePeriodo }}"
                                        class="cf-select cf-periodo-grado"
                                        data-inicial="{{ $periodo['grado']['seleccionado_id'] ?? '' }}"
                                        required
                                        disabled
                                    >
                                        <option value="">
                                            Seleccione un nivel
                                        </option>
                                    </select>

                                </div>

                                <div class="cf-field">

                                    <label for="cf-periodo-anio-{{ $indicePeriodo }}">
                                        Año académico revisado
                                    </label>

                                    <input
                                        type="number"
                                        id="cf-periodo-anio-{{ $indicePeriodo }}"
                                        class="cf-input cf-periodo-anio"
                                        value="{{ $periodo['anio_revisado'] ?? '' }}"
                                        readonly
                                        required
                                    >

                                </div>

                            </div>

                            <div class="cf-field">

                                <label for="cf-periodo-justificacion-{{ $indicePeriodo }}">
                                    Justificación de selección manual
                                </label>

                                <textarea
                                    id="cf-periodo-justificacion-{{ $indicePeriodo }}"
                                    class="cf-textarea cf-periodo-justificacion"
                                    maxlength="2000"
                                ></textarea>

                            </div>

                            <label class="cf-checkbox">

                                <input
                                    type="checkbox"
                                    class="cf-periodo-confirmado"
                                    required
                                >

                                <span>
                                    Confirmo el grado y año
                                    correspondientes a este periodo.
                                </span>

                            </label>

                        </div>

                    @empty

                        <div class="cf-warning">
                            No existen periodos académicos
                            en la revisión documental.
                        </div>

                    @endforelse

                </div>

            @endif

            {{-- CONFIRMACIÓN DE ASIGNATURAS ACADÉMICAS --}}

            @if ($mostrarAsignaturas)

                <div class="cf-section" id="cf-seccion-asignaturas">

                    <h2 class="cf-section-title">
                        {{ $numeroSeccionAsignaturas }}.
                        Confirmación de asignaturas académicas
                    </h2>

                    <div class="cf-info">
                        Confirme la correspondencia de cada asignatura
                        revisada con el catálogo académico de SIGLAC.
                        Las calificaciones, resultados y observaciones
                        proceden de la revisión documental.
                        Para modificarlos deberá regresar a dicha revisión.
                    </div>

                    <div class="cf-storage-summary">

                        <p>
                            <strong>Asignaturas revisadas:</strong>
                            {{ $totalAsignaturasRevisadas }}
                        </p>

                        <p>
                            <strong>Asignaturas confirmadas:</strong>
                            <span id="cf-asignaturas-confirmadas">0</span>
                        </p>

                        @if ($digitalizacion->tipo_documento === 'acta_historica')

                            <p>
                                <strong>Cursos desaprobados identificados:</strong>
                                {{ $totalCursosDesaprobadosRevisados }}
                            </p>

                        @endif

                        @if ($esSubsanacion)

                            <p>
                                <strong>Subsanaciones por confirmar:</strong>
                                {{ $totalAsignaturasRevisadas }}
                            </p>

                            <p>
                                <strong>Cursos de origen seleccionados:</strong>
                                <span id="cf-cursos-origen-confirmados">0</span>
                            </p>

                        @endif

                    </div>

                    @if ($digitalizacion->tipo_documento === 'acta_historica')

                        <div class="cf-info">
                            Solamente se registrarán como cursos desaprobados
                            aquellas asignaturas cuyo resultado revisado
                            indique expresamente una desaprobación.
                            No se deducirá el resultado a partir
                            de una calificación numérica.
                        </div>

                    @endif

                    @if ($esSubsanacion)

                        <div class="cf-warning">
                            Cada subsanación deberá vincularse expresamente
                            con un curso desaprobado de origen registrado
                            en SIGLAC.

                            Primero seleccione y confirme al estudiante,
                            la institución, el nivel, el grado
                            y la asignatura correspondiente.

                            El servidor verificará la compatibilidad
                            académica y cronológica del curso seleccionado.
                        </div>

                    @endif

                    @if (!$estructuraAsignaturasValida)

                        <div class="cf-error">
                            La información de asignaturas revisadas
                            presenta una estructura inválida.
                            Regrese a la revisión documental.
                        </div>

                    @elseif (!$puedeConsultarAsignaturas && $totalAsignaturasRevisadas > 0)

                        <div class="cf-warning">
                            No dispone de los permisos necesarios
                            para consultar el catálogo de asignaturas.
                            La confirmación académica permanece bloqueada.
                        </div>

                    @else

                        @forelse ($asignaturasRevisadas as $indiceAsignatura => $asignatura)

                            @php
                                $propuestaAsignatura =
                                    $propuestasAsignaturas->get($indiceAsignatura, []);

                                $seleccionAsignatura =
                                    $seleccionesAsignaturas->get($indiceAsignatura, []);

                                $coincidenciaAsignatura =
                                    $propuestaAsignatura['coincidencia']
                                    ?? $propuestaAsignatura;

                                $estadoAsignatura =
                                    $coincidenciaAsignatura['estado']
                                    ?? 'sin_coincidencia';

                                $asignaturaInicial =
                                    $seleccionAsignatura['asignatura_id']
                                    ?? $coincidenciaAsignatura['seleccionado_id']
                                    ?? null;

                                $indiceEstudianteAsignatura =
                                    $asignatura['estudiante_indice'] ?? null;

                                $indicePeriodoAsignatura =
                                    $asignatura['periodo_indice'] ?? null;

                                $resultadoAsignatura =
                                    $asignatura['resultado'] ?? null;

                                $esCursoDesaprobado =
                                    $digitalizacion->tipo_documento === 'acta_historica'
                                    && $resultadoAsignatura === 'desaprobado';

                                $estudianteAsignatura =
                                    $indiceEstudianteAsignatura !== null
                                    ? ($revision['students'][$indiceEstudianteAsignatura] ?? [])
                                    : [];

                                $periodoAsignatura =
                                    $indicePeriodoAsignatura !== null
                                    ? ($revision['academic_periods'][$indicePeriodoAsignatura] ?? [])
                                    : [];

                                $nombreEstudianteAsignatura =
                                    $estudianteAsignatura['nombre_completo']
                                    ?? trim(implode(' ', [
                                        $estudianteAsignatura['apellido_paterno'] ?? '',
                                        $estudianteAsignatura['apellido_materno'] ?? '',
                                        $estudianteAsignatura['nombres'] ?? '',
                                    ]));

                                $referenciaAsignaturaValida =
                                    $esActa
                                        ? (
                                            $indiceEstudianteAsignatura !== null
                                            && !empty($estudianteAsignatura)
                                        )
                                        : (
                                            $indicePeriodoAsignatura !== null
                                            && !empty($periodoAsignatura)
                                        );

                                $resultadoSubsanacionValido =
                                    !$esSubsanacion
                                    || in_array(
                                        $resultadoAsignatura,
                                        ['aprobado', 'desaprobado', 'pendiente'],
                                        true
                                    );

                                $puedeConfirmarFilaAsignatura =
                                    $referenciaAsignaturaValida
                                    && $resultadoSubsanacionValido
                                    && (
                                        !$esSubsanacion
                                        || $puedeConsultarCursosOrigen
                                    );
                            @endphp

                            <div
                                class="cf-record cf-asignatura-fila"
                                data-indice="{{ $indiceAsignatura }}"
                                data-estudiante-indice="{{ $indiceEstudianteAsignatura ?? '' }}"
                                data-periodo-indice="{{ $indicePeriodoAsignatura ?? '' }}"
                                data-resultado="{{ $resultadoAsignatura ?? '' }}"
                                data-estado="{{ $estadoAsignatura }}"
                                data-asignatura-inicial="{{ $asignaturaInicial ?? '' }}"
                                data-referencia-valida="{{ $referenciaAsignaturaValida ? '1' : '0' }}"
                                data-resultado-valido="{{ $resultadoSubsanacionValido ? '1' : '0' }}"
                                data-curso-desaprobado="{{ $esCursoDesaprobado ? '1' : '0' }}"
                            >

                                <div class="cf-record-title">
                                    Asignatura {{ $loop->iteration }}:
                                    {{ $asignatura['asignatura'] ?? 'No identificada' }}
                                </div>

                                <span class="cf-badge cf-{{ $estadoAsignatura }}">
                                    {{ $estados[$estadoAsignatura] ?? 'Pendiente' }}
                                </span>

                                @if ($esCursoDesaprobado)

                                    <span class="cf-badge cf-sin_coincidencia">
                                        Curso desaprobado
                                    </span>

                                @endif

                                @if ($esSubsanacion)

                                    <span class="cf-badge cf-probable">
                                        Requiere curso de origen
                                    </span>

                                @endif

                                @if ($esActa)

                                    <p>
                                        <strong>Estudiante revisado:</strong>
                                        {{ $nombreEstudianteAsignatura ?: 'No identificado' }}
                                    </p>

                                    <p>
                                        <strong>Fila del estudiante:</strong>

                                        @if ($indiceEstudianteAsignatura !== null)
                                            {{ $indiceEstudianteAsignatura + 1 }}
                                        @else
                                            No registrada
                                        @endif
                                    </p>

                                    <p class="cf-muted cf-asignatura-estudiante-seleccionado">
                                        Estudiante registrado pendiente de verificación.
                                    </p>

                                @endif

                                @if ($esCertificado)

                                    <p>
                                        <strong>Periodo académico:</strong>

                                        @if ($indicePeriodoAsignatura !== null)
                                            {{ $indicePeriodoAsignatura + 1 }}
                                        @else
                                            No registrado
                                        @endif
                                    </p>

                                    <p>
                                        <strong>Grado revisado:</strong>
                                        {{ $periodoAsignatura['grado'] ?? 'No registrado' }}
                                    </p>

                                    <p>
                                        <strong>Año académico revisado:</strong>
                                        {{ $periodoAsignatura['anio'] ?? 'No registrado' }}
                                    </p>

                                    <p class="cf-muted cf-asignatura-periodo-seleccionado">
                                        Periodo registrado pendiente de verificación.
                                    </p>

                                @endif

                                <div class="cf-grid">

                                    <div>

                                        <strong>Calificación revisada:</strong>

                                        <p>
                                            {{ $asignatura['calificacion'] ?? 'No registrada' }}
                                        </p>

                                    </div>

                                    <div>

                                        <strong>Resultado revisado:</strong>

                                        <p>
                                            {{ $etiquetasResultadosAcademicos[$resultadoAsignatura ?? '']
                                                ?? $resultadoAsignatura
                                                ?? 'No registrado' }}
                                        </p>

                                    </div>

                                </div>

                                @if (!empty($asignatura['observacion']))

                                    <p class="cf-result">
                                        <strong>Observación revisada:</strong>
                                        {{ $asignatura['observacion'] }}
                                    </p>

                                @endif

                                @if (!$referenciaAsignaturaValida)

                                    <div class="cf-error">
                                        La asignatura no se encuentra vinculada
                                        correctamente con un estudiante
                                        o periodo académico de la revisión.
                                        Corrija esta información antes de continuar.
                                    </div>

                                @endif

                                @if (!$resultadoSubsanacionValido)

                                    <div class="cf-error">
                                        La subsanación requiere un resultado
                                        explícito: aprobado, desaprobado
                                        o pendiente.
                                        Corrija el resultado en la revisión.
                                    </div>

                                @endif

                                <p class="cf-muted">
                                    {{ $coincidenciaAsignatura['mensaje'] ?? '' }}
                                </p>

                                <div class="cf-field">

                                    <label for="cf-asignatura-{{ $indiceAsignatura }}">
                                        Asignatura registrada
                                        <span class="cf-required">*</span>
                                    </label>

                                    <div class="cf-search">

                                        <input
                                            type="text"
                                            class="cf-input cf-asignatura-busqueda"
                                            placeholder="Nombre de la asignatura"
                                            maxlength="100"
                                            value="{{ $asignatura['asignatura'] ?? '' }}"
                                            aria-label="Buscar asignatura"
                                        >

                                        <button
                                            type="button"
                                            class="cf-button cf-secondary cf-asignatura-buscar"
                                        >
                                            Buscar
                                        </button>

                                    </div>

                                    <select
                                        id="cf-asignatura-{{ $indiceAsignatura }}"
                                        class="cf-select cf-asignatura-select"
                                        required
                                    >

                                        <option value="">
                                            Seleccione una asignatura
                                        </option>

                                        @foreach ($coincidenciaAsignatura['candidatos'] ?? [] as $candidato)

                                            @if (
                                                is_array($candidato)
                                                && !empty($candidato['id'])
                                                && ($candidato['activo'] ?? true)
                                            )

                                                <option
                                                    value="{{ $candidato['id'] }}"
                                                    @selected(
                                                        (int) $asignaturaInicial
                                                        === (int) $candidato['id']
                                                    )
                                                >
                                                    {{ $candidato['nombre']
                                                        ?? $candidato['etiqueta']
                                                        ?? $candidato['id'] }}
                                                </option>

                                            @endif

                                        @endforeach

                                    </select>

                                    <div class="cf-actions">

                                        <button
                                            type="button"
                                            class="cf-button cf-secondary cf-small cf-asignatura-anterior"
                                            disabled
                                        >
                                            Anterior
                                        </button>

                                        <button
                                            type="button"
                                            class="cf-button cf-secondary cf-small cf-asignatura-siguiente"
                                            disabled
                                        >
                                            Siguiente
                                        </button>

                                    </div>

                                    <p
                                        class="cf-muted cf-asignatura-mensaje"
                                        aria-live="polite"
                                    ></p>

                                </div>

                                {{-- VINCULACIÓN DEL CURSO DESAPROBADO DE ORIGEN --}}

                                @if ($esSubsanacion)

                                    <div class="cf-field">

                                        <label for="cf-curso-origen-{{ $indiceAsignatura }}">
                                            Curso desaprobado de origen
                                            <span class="cf-required">*</span>
                                        </label>

                                        @if (!$puedeConsultarCursosOrigen)

                                            <div class="cf-warning">
                                                No dispone de autorización
                                                para consultar cursos
                                                desaprobados de origen.
                                            </div>

                                        @endif

                                        <div class="cf-search">

                                            <input
                                                type="text"
                                                class="cf-input cf-curso-busqueda"
                                                maxlength="100"
                                                placeholder="Número de acta o año académico"
                                                aria-label="Buscar curso desaprobado de origen"
                                                disabled
                                            >

                                            <button
                                                type="button"
                                                class="cf-button cf-secondary cf-curso-buscar"
                                                disabled
                                            >
                                                Buscar curso de origen
                                            </button>

                                        </div>

                                        <select
                                            id="cf-curso-origen-{{ $indiceAsignatura }}"
                                            class="cf-select cf-curso-select"
                                            required
                                            disabled
                                        >

                                            <option value="">
                                                Complete primero la selección académica
                                            </option>

                                        </select>

                                        <div class="cf-actions">

                                            <button
                                                type="button"
                                                class="cf-button cf-secondary cf-small cf-curso-anterior"
                                                disabled
                                            >
                                                Anterior
                                            </button>

                                            <button
                                                type="button"
                                                class="cf-button cf-secondary cf-small cf-curso-siguiente"
                                                disabled
                                            >
                                                Siguiente
                                            </button>

                                        </div>

                                        <p
                                            class="cf-muted cf-curso-mensaje"
                                            aria-live="polite"
                                        >
                                            Seleccione el estudiante,
                                            institución, nivel, grado
                                            y asignatura para consultar
                                            los cursos de origen.
                                        </p>

                                        <p class="cf-muted">
                                            La vinculación del curso
                                            desaprobado es obligatoria.
                                            No se seleccionará automáticamente
                                            ningún curso de origen.
                                        </p>

                                    </div>

                                @endif

                                <div class="cf-field">

                                    <label for="cf-asignatura-justificacion-{{ $indiceAsignatura }}">
                                        Justificación de selección manual
                                    </label>

                                    <textarea
                                        id="cf-asignatura-justificacion-{{ $indiceAsignatura }}"
                                        class="cf-textarea cf-asignatura-justificacion"
                                        maxlength="2000"
                                        placeholder="Justifique la selección cuando no corresponda a una coincidencia exacta."
                                    >{{ $seleccionAsignatura['justificacion'] ?? '' }}</textarea>

                                    <p class="cf-muted">
                                        Cuando corresponda, registre
                                        una justificación de entre
                                        10 y 2000 caracteres.
                                    </p>

                                </div>

                                <label class="cf-checkbox">

                                    <input
                                        type="checkbox"
                                        class="cf-asignatura-confirmado"
                                        required
                                        @disabled(!$puedeConfirmarFilaAsignatura)
                                    >

                                    <span>

                                        @if ($esSubsanacion)

                                            Confirmo la asignatura,
                                            el estudiante y el curso
                                            desaprobado de origen
                                            correspondientes a esta subsanación.

                                        @else

                                            Confirmo que la asignatura seleccionada
                                            corresponde a los datos académicos
                                            del documento revisado.

                                        @endif

                                    </span>

                                </label>

                            </div>

                        @empty

                            @if ($esSubsanacion)

                                <div class="cf-error">
                                    No existen asignaturas revisadas
                                    para registrar las subsanaciones.
                                    Regrese a la revisión documental.
                                </div>

                            @else

                                <div class="cf-info">
                                    No existen asignaturas pendientes
                                    de confirmación.
                                </div>

                            @endif

                        @endforelse

                    @endif

                </div>

            @endif

            {{-- CONFIRMACIÓN GENERAL --}}

            <div class="cf-section">

                <h2 class="cf-section-title">
                    {{ $numeroSeccionValidacion }}.
                    Validación de la selección
                </h2>

                <div class="cf-warning">
                    La validación de esta selección no implica
                    el almacenamiento definitivo ni el cierre
                    de la revisión documental.
                </div>

                @if (!$puedeValidarAsignaturas)

                    <div class="cf-error">
                        No es posible validar la selección académica.
                        Existen restricciones o información pendiente
                        en la confirmación de asignaturas.
                    </div>

                @endif

                <label class="cf-checkbox">

                    <input
                        type="checkbox"
                        id="cf-confirmacion-general"
                        required
                        @disabled(!$puedeValidarAsignaturas)
                    >

                    <span>
                        Confirmo haber verificado la información académica
                        y su correspondencia con el documento digitalizado.
                    </span>

                </label>

                <div
                    id="cf-resultado"
                    class="cf-hidden cf-result"
                    role="status"
                    aria-live="polite"
                ></div>

                <div class="cf-actions">

                    <button
                        type="submit"
                        id="cf-validar"
                        class="cf-button cf-primary"
                        disabled
                    >
                        Validar selección académica
                    </button>

                    <a
                        href="{{ route('digitalizaciones.ocr.autocompletado', $digitalizacion) }}"
                        class="cf-button cf-secondary"
                        id="cf-cancelar"
                        data-cf-edicion
                    >
                        Cancelar
                    </a>

                </div>

            </div>

            {{-- ALMACENAMIENTO ACADÉMICO DEFINITIVO --}}

            <div
                class="cf-section cf-storage-section"
                id="cf-seccion-almacenamiento"
                hidden
            >

                <h2 class="cf-section-title">
                    {{ $numeroSeccionAlmacenamiento }}.
                    Almacenamiento académico definitivo
                </h2>

                <div
                    class="cf-success"
                    id="cf-validacion-satisfactoria"
                >
                    La selección académica ha superado
                    la validación preliminar.
                </div>

                <div
                    class="cf-storage-summary"
                    id="cf-resumen-almacenamiento"
                >

                    <p>
                        <strong>Tipo de registro:</strong>

                        @if ($esSubsanacion)
                            Acta de subsanación
                        @elseif ($esActa)
                            Acta académica
                        @else
                            Certificado histórico
                        @endif
                    </p>

                    <p>
                        <strong>Estudiantes confirmados:</strong>
                        <span id="cf-total-estudiantes">0</span>
                    </p>

                    @if ($esCertificado)

                        <p>
                            <strong>Periodos confirmados:</strong>
                            <span id="cf-total-periodos">0</span>
                        </p>

                    @endif

                    <p>
                        <strong>Asignaturas confirmadas:</strong>
                        <span id="cf-total-asignaturas">0</span>
                    </p>

                    @if ($digitalizacion->tipo_documento === 'acta_historica')

                        <p>
                            <strong>Cursos desaprobados por registrar:</strong>
                            <span id="cf-total-cursos-desaprobados">0</span>
                        </p>

                    @endif

                    @if ($esSubsanacion)

                        <p>
                            <strong>Subsanaciones por registrar:</strong>
                            <span id="cf-total-subsanaciones">0</span>
                        </p>

                        <p>
                            <strong>Cursos de origen vinculados:</strong>
                            <span id="cf-total-cursos-origen">0</span>
                        </p>

                    @endif

                </div>

                <div
                    class="cf-warning"
                    id="cf-advertencia-almacenamiento"
                >
                    Esta operación registrará definitivamente
                    la información académica en SIGLAC.

                    Verifique que todos los datos correspondan
                    al documento digitalizado.

                    Una vez almacenados, no podrá modificar
                    la revisión OCR mediante esta interfaz.

                    El cierre documental deberá autorizarse
                    mediante una operación independiente.
                </div>

                <label
                    class="cf-checkbox"
                    id="cf-etiqueta-autorizacion"
                >

                    <input
                        type="checkbox"
                        id="cf-autorizar-almacenamiento"
                        disabled
                    >

                    <span>
                        Autorizo expresamente el almacenamiento definitivo
                        de la información académica previamente validada.
                    </span>

                </label>

                <div class="cf-actions">

                    <button
                        type="button"
                        id="cf-almacenar"
                        class="cf-button cf-primary"
                        disabled
                    >
                        Almacenar información académica
                    </button>

                </div>

                <div
                    id="cf-resultado-almacenamiento"
                    class="cf-hidden cf-result"
                    role="status"
                    aria-live="polite"
                ></div>

                <div
                    id="cf-acciones-almacenado"
                    class="cf-actions"
                    hidden
                >

                    <a
                        href="{{ route('digitalizaciones.ocr.confirmacion', $digitalizacion) }}"
                        class="cf-button cf-primary"
                        id="cf-continuar-cierre"
                    >
                        Actualizar y continuar al cierre documental
                    </a>

                    <a
                        href="{{ route('digitalizaciones.ocr.estado', $digitalizacion) }}"
                        class="cf-button cf-secondary"
                    >
                        Consultar estado documental
                    </a>

                    <a
                        href="{{ route('digitalizaciones.index') }}"
                        class="cf-button cf-secondary"
                    >
                        Volver a digitalizaciones
                    </a>

                </div>

            </div>

        </form>

    @endif

</div>
{{-- JAVASCRIPT COMÚN --}}

<script>

document.addEventListener('DOMContentLoaded', async function () {

    'use strict';

    const configuracion = {{ \Illuminate\Support\Js::from($configuracionConfirmacion) }};

    const porId = id => document.getElementById(id);

    let operacionCritica = false;

    /*
    |--------------------------------------------------------------------------
    | Protección de navegación
    |--------------------------------------------------------------------------
    */

    window.addEventListener('beforeunload', function (evento) {

        if (operacionCritica) {
            evento.preventDefault();
            evento.returnValue = '';
        }

    });

    document.addEventListener('click', function (evento) {

        if (!operacionCritica) {
            return;
        }

        const enlace = evento.target instanceof Element
            ? evento.target.closest('a[href]')
            : null;

        if (enlace) {
            evento.preventDefault();
        }

    }, true);

    /*
    |--------------------------------------------------------------------------
    | Funciones comunes de respuesta
    |--------------------------------------------------------------------------
    */

    async function leerRespuesta(respuesta) {

        const tipo = respuesta.headers.get('content-type') || '';

        if (!tipo.includes('application/json')) {
            throw new Error(
                'El servidor no devolvió una respuesta JSON válida. '
                + 'Compruebe su sesión y permisos.'
            );
        }

        const datos = await respuesta.json();

        if (
            datos === null
            || typeof datos !== 'object'
            || Array.isArray(datos)
        ) {
            throw new Error(
                'La respuesta del servidor no tiene el formato esperado.'
            );
        }

        return datos;
    }

    function obtenerMensajeError(datos, estado) {

        if (estado === 429) {
            return 'Demasiadas solicitudes. Espere un momento antes de continuar.';
        }

        if (estado === 419) {
            return 'La sesión ha expirado. Recargue la página.';
        }

        if (estado === 401) {
            return 'Debe iniciar sesión nuevamente.';
        }

        if (estado === 403) {
            return 'No dispone de los permisos necesarios.';
        }

        if (estado === 409) {
            return datos.mensaje
                || datos.message
                || 'El estado del documento ha cambiado. Consulte su estado documental.';
        }

        if (estado === 413) {
            return 'La solicitud supera el tamaño permitido.';
        }

        if (datos.errors) {
            return Object.values(datos.errors).flat().join('\n');
        }

        if (estado >= 500) {
            return 'Ocurrió un error interno del servidor.';
        }

        return datos.mensaje
            || datos.message
            || 'No fue posible completar la solicitud.';
    }

    function mostrarMensaje(elemento, mensaje, tipo = 'info') {

        const clases = {
            info: 'cf-info',
            success: 'cf-success',
            error: 'cf-error',
            warning: 'cf-warning'
        };

        elemento.className =
            'cf-result ' + (clases[tipo] || 'cf-info');

        elemento.textContent = mensaje;
    }

    function actualizarIndicador(elemento, texto, clase) {

        if (!elemento) {
            return;
        }

        const indicador = document.createElement('span');

        indicador.className = 'cf-badge ' + clase;
        indicador.textContent = texto;

        elemento.replaceChildren(indicador);
    }

    function ocultarAccionesEdicion() {

        document.querySelectorAll('[data-cf-edicion]')
            .forEach(function (elemento) {
                elemento.hidden = true;
            });
    }

    function identificadorValido(valor) {

        return Number.isSafeInteger(Number(valor))
            && Number(valor) > 0;
    }

    function indiceValido(valor, limite) {

        if (
            valor === null
            || valor === undefined
            || valor === ''
        ) {
            return false;
        }

        const indice = Number(valor);

        return Number.isSafeInteger(indice)
            && indice >= 0
            && indice < limite;
    }

    function actualizarTexto(id, valor) {

        const elemento = porId(id);

        if (elemento) {
            elemento.textContent = String(valor);
        }
    }

    async function enviarJson(url, csrf, contenido) {

        const cuerpo = JSON.stringify(contenido);

        if (new TextEncoder().encode(cuerpo).length > 2000000) {

            throw new Error(
                'La solicitud supera los 2 MB permitidos.'
            );
        }

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',

            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },

            body: cuerpo
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Cierre documental definitivo
    |--------------------------------------------------------------------------
    */

    const formCierre = porId('cf-form-cierre');

    if (formCierre) {

        const observacionCierre = porId('cf-observacion-cierre');
        const confirmarCierre = porId('cf-confirmar-cierre');
        const botonCerrar = porId('cf-cerrar');
        const resultadoCierre = porId('cf-resultado-cierre');
        const verificarCierre = porId('cf-verificar-cierre');

        const csrfCierre =
            formCierre.querySelector('input[name="_token"]').value;

        let cerrando = false;
        let cerrado = false;
        let cierreIncierto = false;

        function actualizarBotonCierre() {

            const bloqueado =
                !configuracion.puedeCerrar
                || cerrando
                || cerrado
                || cierreIncierto;

            confirmarCierre.disabled = bloqueado;
            observacionCierre.disabled = bloqueado;

            botonCerrar.disabled =
                bloqueado || !confirmarCierre.checked;
        }

        function mostrarCierreIncierto(mensaje = '') {

            cierreIncierto = true;

            confirmarCierre.checked = false;

            botonCerrar.textContent =
                'Verificación documental requerida';

            verificarCierre.hidden = false;

            actualizarIndicador(
                porId('cf-estado-cierre'),
                'Pendiente de verificación',
                'cf-ambigua'
            );

            mostrarMensaje(
                resultadoCierre,
                (mensaje ? mensaje + '\n\n' : '')
                + 'No se pudo verificar el resultado definitivo del cierre. '
                + 'Es posible que el servidor haya completado la operación. '
                + 'Actualice el estado documental antes de intentar nuevamente.',
                'warning'
            );

            actualizarBotonCierre();
        }

        confirmarCierre.checked = false;

        confirmarCierre.addEventListener(
            'change',
            actualizarBotonCierre
        );

        observacionCierre.addEventListener('input', function () {

            if (cerrando || cerrado || cierreIncierto) {
                return;
            }

            confirmarCierre.checked = false;

            actualizarBotonCierre();
        });

        formCierre.addEventListener('submit', async function (evento) {

            evento.preventDefault();

            if (
                !configuracion.puedeCerrar
                || cerrando
                || cerrado
                || cierreIncierto
                || !confirmarCierre.checked
            ) {
                return;
            }

            const observacion = observacionCierre.value.trim();

            if (observacion.length > 10000) {

                mostrarMensaje(
                    resultadoCierre,
                    'La observación supera los 10 000 caracteres permitidos.',
                    'error'
                );

                return;
            }

            if (!configuracion.revisionVersion) {

                mostrarCierreIncierto(
                    'No se dispone de una versión documental válida.'
                );

                return;
            }

            const autorizado = window.confirm(
                '¿Confirma el cierre documental definitivo en SIGLAC?\n\n'
                + 'El servidor verificará la integridad académica. '
                + 'Si la operación es satisfactoria, el documento '
                + 'quedará validado y protegido.'
            );

            if (!autorizado) {
                return;
            }

            try {

                cerrando = true;
                operacionCritica = true;

                actualizarBotonCierre();

                botonCerrar.textContent =
                    'Verificando integridad y cerrando documento...';

                mostrarMensaje(
                    resultadoCierre,
                    'Procesando el cierre documental. '
                    + 'No cierre ni actualice esta página.',
                    'info'
                );

                const respuesta = await enviarJson(
                    configuracion.urlCierre,
                    csrfCierre,
                    {
                        revision_version: configuracion.revisionVersion,
                        confirmar_cierre: true,
                        observacion: observacion || null
                    }
                );

                const datos = await leerRespuesta(respuesta);

                if (
                    respuesta.redirected
                    || respuesta.status >= 500
                    || respuesta.status === 409
                ) {

                    mostrarCierreIncierto();

                    return;
                }

                if (!respuesta.ok) {

                    const estadosControlados = [
                        400, 401, 403, 404, 405,
                        413, 419, 422, 429
                    ];

                    if (estadosControlados.includes(respuesta.status)) {

                        confirmarCierre.checked = false;

                        verificarCierre.hidden = false;

                        mostrarMensaje(
                            resultadoCierre,
                            obtenerMensajeError(datos, respuesta.status)
                            + '\n\nConsulte el estado documental '
                            + 'antes de volver a autorizar el cierre.',
                            'error'
                        );

                        return;
                    }

                    mostrarCierreIncierto();

                    return;
                }

                const resultado = datos.resultado;

                const identificadorCorrecto =
                    configuracion.esActa
                        ? identificadorValido(resultado?.acta_id)
                            && Number(resultado.acta_id) === Number(configuracion.actaId)
                        : identificadorValido(resultado?.certificado_id)
                            && Number(resultado.certificado_id) === Number(configuracion.certificadoId);

                if (
                    datos.correcto !== true
                    || !resultado
                    || resultado.persistido !== true
                    || resultado.cierre_definitivo !== true
                    || resultado.integridad_verificada !== true
                    || resultado.cierre_documental_pendiente !== false
                    || resultado.estado_revision !== 'validado'
                    || Number(resultado.digitalizacion_id) !== configuracion.digitalizacionId
                    || resultado.tipo_documento !== configuracion.tipoDocumento
                    || resultado.revision_version !== configuracion.revisionVersion
                    || !identificadorCorrecto
                ) {

                    mostrarCierreIncierto();

                    return;
                }

                cerrado = true;

                confirmarCierre.checked = false;

                botonCerrar.textContent =
                    'Documento validado';

                verificarCierre.hidden = false;

                porId('cf-estado-revision').textContent =
                    'Validado';

                actualizarIndicador(
                    porId('cf-estado-cierre'),
                    'Cierre definitivo',
                    'cf-exacta'
                );

                mostrarMensaje(
                    resultadoCierre,
                    'El cierre documental se realizó correctamente.\n\n'
                    + 'Integridad académica verificada.\n'
                    + 'Estado final: Validado.\n\n'
                    + 'Actualice la consulta para visualizar '
                    + 'la trazabilidad definitiva.',
                    'success'
                );

                porId('cf-descripcion-principal').textContent =
                    'El documento ha sido validado definitivamente.';

                const informacion = porId('cf-informacion-documental');

                const aviso = document.createElement('div');

                aviso.className = 'cf-success';

                aviso.textContent =
                    'Documento validado y protegido. '
                    + 'Actualice la consulta para visualizar el cierre registrado.';

                informacion.replaceChildren(aviso);

            } catch (error) {

                if (!cerrado) {
                    mostrarCierreIncierto();
                }

            } finally {

                cerrando = false;
                operacionCritica = false;

                if (!cerrado && !cierreIncierto) {
                    botonCerrar.textContent =
                        'Realizar cierre documental definitivo';
                }

                actualizarBotonCierre();

                if (cerrado) {

                    window.location.replace(
                        configuracion.urlConfirmacion
                    );
                }
            }

        });

        actualizarBotonCierre();

        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Confirmación académica
    |--------------------------------------------------------------------------
    */

    const form = porId('cf-form');

    if (!form) {
        return;
    }

    const institucion = porId('cf-institucion');
    const nivel = porId('cf-nivel');
    const grado = porId('cf-grado');
    const ubicacion = porId('cf-ubicacion');

    const resultado = porId('cf-resultado');
    const botonValidar = porId('cf-validar');

    const confirmacionGeneral =
        porId('cf-confirmacion-general');

    const csrf =
        form.querySelector('input[name="_token"]').value;

    const seccionAlmacenamiento =
        porId('cf-seccion-almacenamiento');

    const autorizarAlmacenamiento =
        porId('cf-autorizar-almacenamiento');

    const botonAlmacenar = porId('cf-almacenar');

    const resultadoAlmacenamiento =
        porId('cf-resultado-almacenamiento');

    const accionesAlmacenado =
        porId('cf-acciones-almacenado');

    const estadoPersistencia =
        porId('cf-estado-persistencia');

    const totalEstudiantes =
        porId('cf-total-estudiantes');

    const totalPeriodos =
        porId('cf-total-periodos');

    const etiquetaAutorizacion =
        porId('cf-etiqueta-autorizacion');

    const advertenciaAlmacenamiento =
        porId('cf-advertencia-almacenamiento');

    const validacionSatisfactoria =
        porId('cf-validacion-satisfactoria');

    const botonCancelar = porId('cf-cancelar');

    const filasEstudiantes = Array.from(
        form.querySelectorAll('.cf-estudiante-fila')
    );

    const filasPeriodos = Array.from(
        form.querySelectorAll('.cf-periodo-fila')
    );

    const filasAsignaturas = Array.from(
        form.querySelectorAll('.cf-asignatura-fila')
    );

    const estudiantesPorIndice = new Map(
        filasEstudiantes.map(function (fila) {

            return [
                Number(fila.dataset.indice),
                fila
            ];
        })
    );

    const periodosPorIndice = new Map(
        filasPeriodos.map(function (fila) {

            return [
                Number(fila.dataset.indice),
                fila
            ];
        })
    );

    const controlesAsignaturas = new Map();

    const asignaturasPorEstudiante = new Map();

    const asignaturasPorPeriodo = new Map();

    /*
    |--------------------------------------------------------------------------
    | Estado de la interfaz
    |--------------------------------------------------------------------------
    */

    let solicitudesPendientes = 0;
    let validando = false;
    let revisionInterfaz = 0;
    let secuenciaAcademica = 0;
    let seleccionValidada = null;
    let versionSeleccionValidada = null;
    let almacenando = false;
    let almacenado = false;
    let almacenamientoIncierto = false;
    let inicializando = true;

    function operacionBloqueada() {

        return almacenando
            || almacenado
            || almacenamientoIncierto;
    }

    function actualizarBoton() {

        botonValidar.disabled =
            inicializando
            || solicitudesPendientes > 0
            || validando
            || !configuracion.puedeValidarAsignaturas
            || operacionBloqueada();

        actualizarBotonAlmacenamiento();
    }

    function actualizarBotonAlmacenamiento() {

        const seleccionVigente =
            seleccionValidada !== null
            && versionSeleccionValidada === revisionInterfaz;

        autorizarAlmacenamiento.disabled =
            !configuracion.puedeAlmacenar
            || !seleccionVigente
            || inicializando
            || solicitudesPendientes > 0
            || validando
            || operacionBloqueada();

        botonAlmacenar.disabled =
            autorizarAlmacenamiento.disabled
            || !autorizarAlmacenamiento.checked;
    }

    function invalidarAlmacenamiento() {

        if (operacionBloqueada()) {
            return;
        }

        seleccionValidada = null;
        versionSeleccionValidada = null;

        autorizarAlmacenamiento.checked = false;
        autorizarAlmacenamiento.disabled = true;
        botonAlmacenar.disabled = true;

        seccionAlmacenamiento.hidden = true;
        accionesAlmacenado.hidden = true;

        resultadoAlmacenamiento.className =
            'cf-hidden cf-result';

        resultadoAlmacenamiento.textContent = '';
    }

    function invalidarResultado(
        conservarConfirmacionGeneral = false
    ) {

        if (operacionBloqueada()) {
            return;
        }

        revisionInterfaz++;

        if (!conservarConfirmacionGeneral) {
            confirmacionGeneral.checked = false;
        }

        resultado.className = 'cf-hidden cf-result';
        resultado.textContent = '';

        invalidarAlmacenamiento();

        actualizarBoton();
    }

    function mostrarResultado(mensaje, correcto) {

        mostrarMensaje(
            resultado,
            mensaje,
            correcto ? 'success' : 'error'
        );
    }

    function mostrarResultadoAlmacenamiento(
        mensaje,
        tipo = 'info'
    ) {

        mostrarMensaje(
            resultadoAlmacenamiento,
            mensaje,
            tipo
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas de catálogos
    |--------------------------------------------------------------------------
    */

    async function consultarCatalogo(
        catalogo,
        parametros = {},
        signal = undefined
    ) {

        if (operacionBloqueada()) {
            throw new Error(
                'La operación documental está bloqueada.'
            );
        }

        solicitudesPendientes++;

        actualizarBoton();

        try {

            const url = new URL(
                configuracion.urlCatalogos.replace(
                    'CATALOGO',
                    catalogo
                ),
                window.location.origin
            );

            Object.entries(parametros).forEach(
                ([clave, valor]) => {

                    if (
                        valor !== null
                        && valor !== undefined
                        && valor !== ''
                    ) {

                        url.searchParams.set(
                            clave,
                            String(valor)
                        );
                    }
                }
            );

            const respuesta = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                signal: signal,

                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const datos = await leerRespuesta(respuesta);

            if (
                respuesta.redirected
                || !respuesta.ok
                || datos.correcto !== true
            ) {

                throw new Error(
                    obtenerMensajeError(datos, respuesta.status)
                );
            }

            if (
                !datos.datos
                || typeof datos.datos !== 'object'
                || !Array.isArray(datos.datos.registros)
            ) {

                throw new Error(
                    'El catálogo no devolvió una lista válida de registros.'
                );
            }

            return datos.datos;

        } finally {

            solicitudesPendientes--;

            actualizarBoton();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Opciones seguras de selectores
    |--------------------------------------------------------------------------
    */

    function llenarSelect(
        select,
        registros,
        textoInicial,
        seleccionado = '',
        conservar = false
    ) {

        if (!select) {
            return;
        }

        const anterior =
            conservar && select.value
                ? select.selectedOptions[0]
                : null;

        const valorAnterior =
            anterior ? anterior.value : '';

        const textoAnterior =
            anterior ? anterior.textContent : '';

        select.replaceChildren();

        select.add(new Option(textoInicial, ''));

        const ids = new Set();

        registros.forEach(function (registro) {

            if (
                !registro
                || !identificadorValido(registro.id)
                || registro.activo === false
            ) {
                return;
            }

            const id = String(registro.id);

            if (ids.has(id)) {
                return;
            }

            ids.add(id);

            select.add(
                new Option(
                    registro.etiqueta
                    || registro.nombre
                    || String(registro.id),
                    id
                )
            );

        });

        if (
            anterior
            && !Array.from(select.options).some(
                opcion => opcion.value === valorAnterior
            )
        ) {

            select.add(
                new Option(textoAnterior, valorAnterior)
            );
        }

        const valor = String(
            seleccionado || valorAnterior || ''
        );

        if (
            Array.from(select.options).some(
                opcion => opcion.value === valor
            )
        ) {
            select.value = valor;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Buscadores paginados
    |--------------------------------------------------------------------------
    */

    function configurarBuscador(opciones) {

        let pagina = 1;
        let busqueda = '';
        let secuencia = 0;
        let controlador = null;

        function disponible() {

            return typeof opciones.disponible === 'function'
                ? opciones.disponible() === true
                : true;
        }

        function obtenerParametros() {

            return typeof opciones.parametros === 'function'
                ? opciones.parametros()
                : {};
        }

        function cancelarConsulta() {

            secuencia++;

            if (controlador) {

                controlador.abort();

                controlador = null;
            }
        }

        function reiniciar(
            mensaje = '',
            habilitado = true
        ) {

            cancelarConsulta();

            pagina = 1;
            busqueda = '';

            opciones.input.value = '';

            llenarSelect(
                opciones.select,
                [],
                opciones.placeholder
            );

            opciones.input.disabled = !habilitado;
            opciones.boton.disabled = !habilitado;
            opciones.select.disabled = !habilitado;

            opciones.anterior.disabled = true;
            opciones.siguiente.disabled = true;

            opciones.mensaje.textContent = mensaje;
        }

        async function cargar(
            nuevaPagina = 1,
            nuevaBusqueda = false
        ) {

            if (
                operacionBloqueada()
                || validando
                || !disponible()
            ) {
                return;
            }

            const parametros = obtenerParametros();

            if (parametros === null) {

                opciones.mensaje.textContent =
                    'Complete primero los datos académicos requeridos.';

                return;
            }

            cancelarConsulta();

            const solicitud = secuencia;

            controlador = new AbortController();

            const signal = controlador.signal;

            const contexto = JSON.stringify(parametros);

            if (nuevaBusqueda) {
                busqueda = opciones.input.value.trim();
            }

            if (!inicializando) {
                invalidarResultado();
            }

            opciones.mensaje.textContent =
                'Consultando registros...';

            opciones.boton.disabled = true;
            opciones.anterior.disabled = true;
            opciones.siguiente.disabled = true;

            try {

                const datos = await consultarCatalogo(
                    opciones.catalogo,
                    {
                        ...parametros,
                        q: busqueda,
                        pagina: nuevaPagina
                    },
                    signal
                );

                if (
                    solicitud !== secuencia
                    || operacionBloqueada()
                    || !disponible()
                    || contexto !== JSON.stringify(obtenerParametros())
                ) {
                    return;
                }

                pagina = Number(datos.pagina) || nuevaPagina;

                const valorAnterior = opciones.select.value;

                llenarSelect(
                    opciones.select,
                    datos.registros || [],
                    opciones.placeholder,
                    '',
                    true
                );

                const cantidad =
                    datos.cantidad
                    ?? datos.total
                    ?? datos.registros.length;

                opciones.mensaje.textContent =
                    datos.mensaje
                    || 'Página ' + pagina
                    + ' — ' + cantidad
                    + ' registros encontrados.';

                opciones.anterior.disabled = pagina <= 1;

                opciones.siguiente.disabled =
                    !(datos.tiene_mas ?? datos.hay_mas ?? false);

                if (
                    valorAnterior !== opciones.select.value
                    && typeof opciones.alCambiar === 'function'
                ) {

                    opciones.alCambiar();
                }

            } catch (error) {

                if (
                    solicitud === secuencia
                    && error.name !== 'AbortError'
                ) {

                    opciones.mensaje.textContent =
                        error.message;
                }

            } finally {

                if (
                    solicitud === secuencia
                    && !operacionBloqueada()
                ) {

                    controlador = null;

                    opciones.boton.disabled =
                        !disponible();
                }

                actualizarBoton();
            }
        }

        opciones.boton.addEventListener(
            'click',
            () => cargar(1, true)
        );

        opciones.input.addEventListener(
            'keydown',
            function (evento) {

                if (evento.key === 'Enter') {
                    evento.preventDefault();
                    cargar(1, true);
                }
            }
        );

        opciones.anterior.addEventListener(
            'click',
            () => cargar(Math.max(1, pagina - 1))
        );

        opciones.siguiente.addEventListener(
            'click',
            () => cargar(pagina + 1)
        );

        cargar.reiniciar = reiniciar;

        cargar.cancelar = cancelarConsulta;

        return cargar;
    }

    /*
    |--------------------------------------------------------------------------
    | Buscador de instituciones
    |--------------------------------------------------------------------------
    */

    const cargarInstituciones = configurarBuscador({

        catalogo: 'instituciones',
        input: porId('cf-buscar-institucion'),
        boton: porId('cf-btn-institucion'),
        select: institucion,
        anterior: porId('cf-inst-anterior'),
        siguiente: porId('cf-inst-siguiente'),
        mensaje: porId('cf-institucion-mensaje'),
        placeholder: 'Seleccione una institución'

    });

    /*
    |--------------------------------------------------------------------------
    | Buscador de ubicaciones
    |--------------------------------------------------------------------------
    */

    const cargarUbicaciones = configurarBuscador({

        catalogo: 'ubicaciones',
        input: porId('cf-buscar-ubicacion'),
        boton: porId('cf-btn-ubicacion'),
        select: ubicacion,
        anterior: porId('cf-ubi-anterior'),
        siguiente: porId('cf-ubi-siguiente'),
        mensaje: porId('cf-ubicacion-mensaje'),
        placeholder: 'Seleccione una ubicación'

    });

    /*
    |--------------------------------------------------------------------------
    | Referencias académicas de asignaturas
    |--------------------------------------------------------------------------
    */

    function obtenerFilaEstudianteAsignatura(fila) {

        if (!indiceValido(fila.dataset.estudianteIndice, 500)) {
            return null;
        }

        return estudiantesPorIndice.get(
            Number(fila.dataset.estudianteIndice)
        ) || null;
    }

    function obtenerFilaPeriodoAsignatura(fila) {

        if (!indiceValido(fila.dataset.periodoIndice, 30)) {
            return null;
        }

        return periodosPorIndice.get(
            Number(fila.dataset.periodoIndice)
        ) || null;
    }

    function obtenerTextoSeleccionado(select) {

        if (!select || !identificadorValido(select.value)) {
            return '';
        }

        return select.selectedOptions[0]?.textContent.trim() || '';
    }

    function obtenerContextoAsignatura(fila) {

        if (
            fila.dataset.referenciaValida !== '1'
            || fila.dataset.resultadoValido !== '1'
            || !identificadorValido(institucion.value)
            || !identificadorValido(nivel.value)
        ) {
            return null;
        }

        const selectAsignatura = fila.querySelector(
            '.cf-asignatura-select'
        );

        if (!identificadorValido(selectAsignatura.value)) {
            return null;
        }

        const contexto = {

            institucion_educativa_id: Number(institucion.value),

            nivel_id: Number(nivel.value),

            asignatura_id: Number(selectAsignatura.value)
        };

        if (configuracion.esActa) {

            const filaEstudiante =
                obtenerFilaEstudianteAsignatura(fila);

            if (!filaEstudiante || !grado) {
                return null;
            }

            const estudiante = filaEstudiante.querySelector(
                '.cf-estudiante-select'
            );

            const confirmado = filaEstudiante.querySelector(
                '.cf-estudiante-confirmado'
            );

            if (
                !identificadorValido(estudiante.value)
                || !confirmado.checked
                || !identificadorValido(grado.value)
            ) {
                return null;
            }

            contexto.estudiante_id =
                Number(estudiante.value);

            contexto.grado_id =
                Number(grado.value);

            return contexto;
        }

        if (configuracion.esCertificado) {

            if (filasEstudiantes.length !== 1) {
                return null;
            }

            const estudiante = filasEstudiantes[0].querySelector(
                '.cf-estudiante-select'
            );

            const estudianteConfirmado =
                filasEstudiantes[0].querySelector(
                    '.cf-estudiante-confirmado'
                );

            const filaPeriodo =
                obtenerFilaPeriodoAsignatura(fila);

            if (
                !filaPeriodo
                || !identificadorValido(estudiante.value)
                || !estudianteConfirmado.checked
            ) {
                return null;
            }

            const gradoPeriodo = filaPeriodo.querySelector(
                '.cf-periodo-grado'
            );

            const anioPeriodo = filaPeriodo.querySelector(
                '.cf-periodo-anio'
            );

            const periodoConfirmado = filaPeriodo.querySelector(
                '.cf-periodo-confirmado'
            );

            const anio = Number(anioPeriodo.value);

            if (
                !identificadorValido(gradoPeriodo.value)
                || !Number.isInteger(anio)
                || anio < 1800
                || !periodoConfirmado.checked
            ) {
                return null;
            }

            contexto.estudiante_id =
                Number(estudiante.value);

            contexto.grado_id =
                Number(gradoPeriodo.value);

            contexto.anio = anio;

            return contexto;
        }

        return null;
    }

    function obtenerParametrosCursoOrigen(fila) {

        if (
            !configuracion.esSubsanacion
            || !configuracion.puedeConsultarCursosOrigen
        ) {
            return null;
        }

        const contexto = obtenerContextoAsignatura(fila);

        if (!contexto) {
            return null;
        }

        return {

            institucion_educativa_id:
                contexto.institucion_educativa_id,

            nivel_id:
                contexto.nivel_id,

            grado_id:
                contexto.grado_id,

            estudiante_id:
                contexto.estudiante_id,

            asignatura_id:
                contexto.asignatura_id
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Contadores de asignaturas
    |--------------------------------------------------------------------------
    */

    function actualizarContadoresAsignaturas() {

        let confirmadas = 0;
        let cursosOrigen = 0;

        controlesAsignaturas.forEach(function (control) {

            if (
                control.confirmado.checked
                && identificadorValido(control.select.value)
                && !control.confirmado.disabled
            ) {

                confirmadas++;
            }

            if (
                control.cursoSelect
                && identificadorValido(control.cursoSelect.value)
                && !control.cursoSelect.disabled
            ) {

                cursosOrigen++;
            }
        });

        actualizarTexto(
            'cf-asignaturas-confirmadas',
            confirmadas
        );

        actualizarTexto(
            'cf-cursos-origen-confirmados',
            cursosOrigen
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Actualización de referencias visibles
    |--------------------------------------------------------------------------
    */

    function actualizarReferenciaVisible(fila) {

        if (configuracion.esActa) {

            const elemento = fila.querySelector(
                '.cf-asignatura-estudiante-seleccionado'
            );

            const filaEstudiante =
                obtenerFilaEstudianteAsignatura(fila);

            if (!elemento) {
                return;
            }

            if (!filaEstudiante) {

                elemento.textContent =
                    'La referencia al estudiante no es válida.';

                return;
            }

            const select = filaEstudiante.querySelector(
                '.cf-estudiante-select'
            );

            const confirmado = filaEstudiante.querySelector(
                '.cf-estudiante-confirmado'
            );

            const nombre = obtenerTextoSeleccionado(select);

            elemento.textContent = nombre
                ? 'Estudiante registrado: ' + nombre
                    + (confirmado.checked
                        ? ' — Confirmado'
                        : ' — Pendiente de confirmación')
                : 'Estudiante registrado pendiente de selección.';

            return;
        }

        if (configuracion.esCertificado) {

            const elemento = fila.querySelector(
                '.cf-asignatura-periodo-seleccionado'
            );

            const filaPeriodo =
                obtenerFilaPeriodoAsignatura(fila);

            if (!elemento) {
                return;
            }

            if (!filaPeriodo) {

                elemento.textContent =
                    'La referencia al periodo académico no es válida.';

                return;
            }

            const select = filaPeriodo.querySelector(
                '.cf-periodo-grado'
            );

            const anio = filaPeriodo.querySelector(
                '.cf-periodo-anio'
            );

            const confirmado = filaPeriodo.querySelector(
                '.cf-periodo-confirmado'
            );

            const nombre = obtenerTextoSeleccionado(select);

            elemento.textContent = nombre
                ? 'Periodo registrado: ' + nombre
                    + ' — ' + anio.value
                    + (confirmado.checked
                        ? ' — Confirmado'
                        : ' — Pendiente de confirmación')
                : 'Periodo académico pendiente de selección.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Control de dependencias de asignaturas y cursos de origen
    |--------------------------------------------------------------------------
    */

    function actualizarDependenciaAsignatura(
        fila,
        forzar = false
    ) {

        const control = controlesAsignaturas.get(fila);

        if (!control || operacionBloqueada()) {
            return;
        }

        actualizarReferenciaVisible(fila);

        const contexto = obtenerContextoAsignatura(fila);

        const firma = contexto
            ? JSON.stringify(contexto)
            : '';

        const cambioContexto =
            forzar || firma !== control.contexto;

        if (cambioContexto) {

            control.contexto = firma;

            control.confirmado.checked = false;

            if (control.cargarCursosOrigen) {

                const disponible =
                    obtenerParametrosCursoOrigen(fila) !== null;

                control.cargarCursosOrigen.reiniciar(
                    disponible
                        ? 'Puede consultar los cursos desaprobados de origen.'
                        : 'Complete y confirme primero los datos académicos.',
                    disponible
                );
            }
        }

        const cursoOrigenValido =
            !configuracion.esSubsanacion
            || (
                control.cursoSelect
                && !control.cursoSelect.disabled
                && identificadorValido(control.cursoSelect.value)
                && configuracion.puedeConsultarCursosOrigen
            );

        const habilitado =
            configuracion.puedeValidarAsignaturas
            && contexto !== null
            && cursoOrigenValido;

        control.confirmado.disabled = !habilitado;

        if (!habilitado) {
            control.confirmado.checked = false;
        }
    }

    function actualizarDependenciasAsignaturas(
        filas = filasAsignaturas,
        forzar = false
    ) {

        if (operacionBloqueada()) {
            return;
        }

        filas.forEach(function (fila) {

            actualizarDependenciaAsignatura(
                fila,
                forzar
            );
        });

        actualizarContadoresAsignaturas();
    }

    function registrarDependencia(mapa, indice, fila) {

        if (!mapa.has(indice)) {
            mapa.set(indice, []);
        }

        mapa.get(indice).push(fila);
    }

    /*
    |--------------------------------------------------------------------------
    | Niveles y grados dependientes
    |--------------------------------------------------------------------------
    */

    function limpiarGrados() {

        if (grado) {

            llenarSelect(
                grado,
                [],
                'Seleccione un nivel'
            );

            grado.disabled = true;
        }

        filasPeriodos.forEach(function (fila) {

            const select = fila.querySelector(
                '.cf-periodo-grado'
            );

            llenarSelect(
                select,
                [],
                'Seleccione un nivel'
            );

            select.disabled = true;

            fila.querySelector(
                '.cf-periodo-confirmado'
            ).checked = false;
        });

        actualizarDependenciasAsignaturas(
            filasAsignaturas,
            true
        );
    }

    async function cargarNiveles(
        nivelInicial = '',
        usarIniciales = false
    ) {

        if (operacionBloqueada()) {
            return;
        }

        const secuencia = ++secuenciaAcademica;

        llenarSelect(
            nivel,
            [],
            'Seleccione una institución'
        );

        nivel.disabled = true;

        limpiarGrados();

        if (!institucion.value) {
            return;
        }

        try {

            const datos = await consultarCatalogo(
                'niveles',
                {
                    institucion_educativa_id: institucion.value
                }
            );

            if (
                secuencia !== secuenciaAcademica
                || operacionBloqueada()
            ) {
                return;
            }

            llenarSelect(
                nivel,
                datos.registros || [],
                'Seleccione un nivel',
                nivelInicial
            );

            nivel.disabled = false;

            if (nivel.value) {
                await cargarGrados(usarIniciales);
            }

        } catch (error) {

            if (secuencia === secuenciaAcademica) {
                mostrarResultado(error.message, false);
            }

        } finally {

            actualizarDependenciasAsignaturas();
        }
    }

    async function cargarGrados(
        usarIniciales = false
    ) {

        if (operacionBloqueada()) {
            return;
        }

        const secuencia = ++secuenciaAcademica;

        limpiarGrados();

        if (!institucion.value || !nivel.value) {
            return;
        }

        try {

            const datos = await consultarCatalogo(
                'grados',
                {
                    institucion_educativa_id: institucion.value,
                    nivel_id: nivel.value
                }
            );

            if (
                secuencia !== secuenciaAcademica
                || operacionBloqueada()
            ) {
                return;
            }

            const registros = datos.registros || [];

            if (grado) {

                llenarSelect(
                    grado,
                    registros,
                    'Seleccione un grado',
                    usarIniciales
                        ? configuracion.gradoInicial
                        : ''
                );

                grado.disabled = false;
            }

            filasPeriodos.forEach(function (fila) {

                const select = fila.querySelector(
                    '.cf-periodo-grado'
                );

                llenarSelect(
                    select,
                    registros,
                    'Seleccione un grado',
                    usarIniciales
                        ? select.dataset.inicial
                        : ''
                );

                select.disabled = false;
            });

        } catch (error) {

            if (secuencia === secuenciaAcademica) {
                mostrarResultado(error.message, false);
            }

        } finally {

            actualizarDependenciasAsignaturas();
        }
    }

    institucion.addEventListener(
        'change',
        () => cargarNiveles()
    );

    nivel.addEventListener(
        'change',
        () => cargarGrados()
    );

    if (grado) {

        grado.addEventListener('change', function () {

            actualizarDependenciasAsignaturas(
                filasAsignaturas,
                true
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Buscadores individuales de estudiantes
    |--------------------------------------------------------------------------
    */

    filasEstudiantes.forEach(function (fila) {

        const select = fila.querySelector(
            '.cf-estudiante-select'
        );

        const confirmado = fila.querySelector(
            '.cf-estudiante-confirmado'
        );

        const indice = Number(fila.dataset.indice);

        function actualizarAsignaturasEstudiante() {

            const dependientes = configuracion.esCertificado
                ? filasAsignaturas
                : asignaturasPorEstudiante.get(indice) || [];

            actualizarDependenciasAsignaturas(
                dependientes,
                true
            );
        }

        configurarBuscador({

            catalogo: 'estudiantes',

            input: fila.querySelector(
                '.cf-estudiante-busqueda'
            ),

            boton: fila.querySelector(
                '.cf-estudiante-buscar'
            ),

            select: select,

            anterior: fila.querySelector(
                '.cf-estudiante-anterior'
            ),

            siguiente: fila.querySelector(
                '.cf-estudiante-siguiente'
            ),

            mensaje: fila.querySelector(
                '.cf-estudiante-mensaje'
            ),

            placeholder: 'Seleccione un estudiante',

            alCambiar: function () {

                confirmado.checked = false;

                actualizarAsignaturasEstudiante();
            }
        });

        select.addEventListener('change', function () {

            confirmado.checked = false;

            actualizarAsignaturasEstudiante();
        });

        confirmado.addEventListener('change', function () {

            if (!identificadorValido(select.value)) {
                confirmado.checked = false;
            }

            actualizarAsignaturasEstudiante();
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Confirmaciones individuales de periodos
    |--------------------------------------------------------------------------
    */

    filasPeriodos.forEach(function (fila) {

        const indice = Number(fila.dataset.indice);

        const select = fila.querySelector(
            '.cf-periodo-grado'
        );

        const confirmado = fila.querySelector(
            '.cf-periodo-confirmado'
        );

        function actualizarAsignaturasPeriodo() {

            actualizarDependenciasAsignaturas(
                asignaturasPorPeriodo.get(indice) || [],
                true
            );
        }

        select.addEventListener('change', function () {

            confirmado.checked = false;

            actualizarAsignaturasPeriodo();
        });

        confirmado.addEventListener('change', function () {

            if (!identificadorValido(select.value)) {
                confirmado.checked = false;
            }

            actualizarAsignaturasPeriodo();
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Buscadores y confirmaciones de asignaturas
    |--------------------------------------------------------------------------
    */

    filasAsignaturas.forEach(function (fila) {

        const select = fila.querySelector(
            '.cf-asignatura-select'
        );

        const confirmado = fila.querySelector(
            '.cf-asignatura-confirmado'
        );

        const justificacion = fila.querySelector(
            '.cf-asignatura-justificacion'
        );

        const cursoSelect = fila.querySelector(
            '.cf-curso-select'
        );

        const control = {

            select: select,

            confirmado: confirmado,

            justificacion: justificacion,

            cursoSelect: cursoSelect,

            cargarAsignaturas: null,

            cargarCursosOrigen: null,

            contexto: null
        };

        controlesAsignaturas.set(fila, control);

        if (indiceValido(fila.dataset.estudianteIndice, 500)) {

            registrarDependencia(
                asignaturasPorEstudiante,
                Number(fila.dataset.estudianteIndice),
                fila
            );
        }

        if (indiceValido(fila.dataset.periodoIndice, 30)) {

            registrarDependencia(
                asignaturasPorPeriodo,
                Number(fila.dataset.periodoIndice),
                fila
            );
        }

        function actualizarAsignaturaSeleccionada() {

            actualizarDependenciasAsignaturas(
                [fila],
                true
            );
        }

        control.cargarAsignaturas = configurarBuscador({

            catalogo: 'asignaturas',

            input: fila.querySelector(
                '.cf-asignatura-busqueda'
            ),

            boton: fila.querySelector(
                '.cf-asignatura-buscar'
            ),

            select: select,

            anterior: fila.querySelector(
                '.cf-asignatura-anterior'
            ),

            siguiente: fila.querySelector(
                '.cf-asignatura-siguiente'
            ),

            mensaje: fila.querySelector(
                '.cf-asignatura-mensaje'
            ),

            placeholder: 'Seleccione una asignatura',

            disponible: function () {

                return configuracion.puedeConsultarAsignaturas
                    === true;
            },

            alCambiar: actualizarAsignaturaSeleccionada
        });

        select.addEventListener(
            'change',
            actualizarAsignaturaSeleccionada
        );

        justificacion.addEventListener('input', function () {

            confirmado.checked = false;

            actualizarContadoresAsignaturas();
        });

        if (configuracion.esSubsanacion && cursoSelect) {

            control.cargarCursosOrigen = configurarBuscador({

                catalogo: 'cursos-desaprobados',

                input: fila.querySelector(
                    '.cf-curso-busqueda'
                ),

                boton: fila.querySelector(
                    '.cf-curso-buscar'
                ),

                select: cursoSelect,

                anterior: fila.querySelector(
                    '.cf-curso-anterior'
                ),

                siguiente: fila.querySelector(
                    '.cf-curso-siguiente'
                ),

                mensaje: fila.querySelector(
                    '.cf-curso-mensaje'
                ),

                placeholder: 'Seleccione el curso desaprobado de origen',

                parametros: function () {

                    return obtenerParametrosCursoOrigen(fila);
                },

                disponible: function () {

                    return obtenerParametrosCursoOrigen(fila)
                        !== null;
                },

                alCambiar: function () {

                    confirmado.checked = false;

                    actualizarDependenciasAsignaturas(
                        [fila]
                    );
                }
            });

            cursoSelect.addEventListener(
                'change',
                function () {

                    confirmado.checked = false;

                    actualizarDependenciasAsignaturas(
                        [fila]
                    );
                }
            );
        }

        confirmado.checked = false;

        confirmado.addEventListener('change', function () {

            actualizarDependenciaAsignatura(fila);

            if (
                confirmado.checked
                && (
                    confirmado.disabled
                    || !obtenerContextoAsignatura(fila)
                )
            ) {

                confirmado.checked = false;
            }

            actualizarContadoresAsignaturas();
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Invalidación de selecciones modificadas
    |--------------------------------------------------------------------------
    */

    function procesarCambioFormulario(evento) {

        if (operacionBloqueada()) {
            return;
        }

        if (evento.target === autorizarAlmacenamiento) {

            actualizarBotonAlmacenamiento();

            return;
        }

        if (evento.target === confirmacionGeneral) {

            invalidarResultado(true);

            return;
        }

        invalidarResultado();
    }

    form.addEventListener(
        'input',
        procesarCambioFormulario
    );

    form.addEventListener(
        'change',
        procesarCambioFormulario
    );
        /*
    |--------------------------------------------------------------------------
    | Obtención de la selección académica
    |--------------------------------------------------------------------------
    */

    function obtenerIdentificador(elemento) {

        if (!elemento || !identificadorValido(elemento.value)) {
            return null;
        }

        return Number(elemento.value);
    }

    function obtenerJustificacion(elemento) {

        if (!elemento) {
            return null;
        }

        return elemento.value.trim() || null;
    }

    function obtenerSeleccion() {

        const estudiantes = filasEstudiantes.map(function (fila) {

            return {

                indice: Number(fila.dataset.indice),

                estudiante_id: obtenerIdentificador(
                    fila.querySelector('.cf-estudiante-select')
                ),

                confirmado: fila.querySelector(
                    '.cf-estudiante-confirmado'
                ).checked,

                justificacion: obtenerJustificacion(
                    fila.querySelector('.cf-estudiante-justificacion')
                )
            };
        });

        const periodos = filasPeriodos.map(function (fila) {

            const anio = fila.querySelector(
                '.cf-periodo-anio'
            ).value;

            return {

                indice: Number(fila.dataset.indice),

                grado_id: obtenerIdentificador(
                    fila.querySelector('.cf-periodo-grado')
                ),

                anio: anio !== ''
                    ? Number(anio)
                    : null,

                confirmado: fila.querySelector(
                    '.cf-periodo-confirmado'
                ).checked,

                justificacion: obtenerJustificacion(
                    fila.querySelector('.cf-periodo-justificacion')
                )
            };
        });

        const asignaturas = filasAsignaturas.map(function (fila) {

            const control = controlesAsignaturas.get(fila);

            return {

                indice: Number(fila.dataset.indice),

                asignatura_id: obtenerIdentificador(
                    control.select
                ),

                curso_desaprobado_id: configuracion.esSubsanacion
                    ? obtenerIdentificador(control.cursoSelect)
                    : null,

                confirmado: control.confirmado.checked,

                justificacion: obtenerJustificacion(
                    control.justificacion
                )
            };
        });

        return {

            institucion_educativa_id:
                obtenerIdentificador(institucion),

            nivel_id:
                obtenerIdentificador(nivel),

            grado_id: configuracion.esActa
                ? obtenerIdentificador(grado)
                : null,

            estudiante_id: configuracion.esCertificado
                && estudiantes.length === 1
                    ? estudiantes[0].estudiante_id
                    : null,

            ubicacion_id:
                obtenerIdentificador(ubicacion),

            tipo_acta_id: configuracion.esActa
                ? obtenerIdentificador(porId('cf-tipo-acta'))
                : null,

            estudiantes: estudiantes,

            periodos_academicos: periodos,

            asignaturas: asignaturas,

            confirmado: confirmacionGeneral.checked,

            justificacion: obtenerJustificacion(
                porId('cf-justificacion')
            )
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Validación local de justificaciones
    |--------------------------------------------------------------------------
    */

    function validarJustificacionLocal(
        justificacion,
        descripcion
    ) {

        if (justificacion === null) {
            return;
        }

        if (
            typeof justificacion !== 'string'
            || justificacion.length < 10
            || justificacion.length > 2000
        ) {

            throw new Error(
                descripcion
                + ': la justificación debe contener '
                + 'entre 10 y 2000 caracteres.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validación local de estudiantes
    |--------------------------------------------------------------------------
    */

    function validarEstudiantesLocal(seleccion) {

        const estudiantes = seleccion.estudiantes;

        if (
            !Array.isArray(estudiantes)
            || estudiantes.length === 0
            || estudiantes.length > 500
        ) {

            throw new Error(
                'Debe confirmar entre 1 y 500 estudiantes.'
            );
        }

        if (
            configuracion.esCertificado
            && estudiantes.length !== 1
        ) {

            throw new Error(
                'El certificado debe corresponder '
                + 'a un único estudiante.'
            );
        }

        const indices = new Set();

        const identificadores = new Set();

        estudiantes.forEach(function (estudiante) {

            const descripcion =
                'Estudiante ' + (estudiante.indice + 1);

            if (
                !indiceValido(estudiante.indice, 500)
                || indices.has(estudiante.indice)
            ) {

                throw new Error(
                    'Existe una referencia de estudiante inválida o duplicada.'
                );
            }

            indices.add(estudiante.indice);

            if (!identificadorValido(estudiante.estudiante_id)) {

                throw new Error(
                    descripcion
                    + ': seleccione un estudiante registrado.'
                );
            }

            if (identificadores.has(estudiante.estudiante_id)) {

                throw new Error(
                    descripcion
                    + ': el estudiante ya fue seleccionado en otra fila.'
                );
            }

            identificadores.add(estudiante.estudiante_id);

            if (estudiante.confirmado !== true) {

                throw new Error(
                    descripcion
                    + ': debe confirmar expresamente la selección.'
                );
            }

            validarJustificacionLocal(
                estudiante.justificacion,
                descripcion
            );
        });

        if (
            configuracion.esCertificado
            && seleccion.estudiante_id !== estudiantes[0].estudiante_id
        ) {

            throw new Error(
                'El titular del certificado no coincide '
                + 'con el estudiante confirmado.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validación local de periodos académicos
    |--------------------------------------------------------------------------
    */

    function validarPeriodosLocal(seleccion) {

        const periodos = seleccion.periodos_academicos;

        if (!Array.isArray(periodos)) {

            throw new Error(
                'La estructura de periodos académicos no es válida.'
            );
        }

        if (configuracion.esActa) {

            if (periodos.length !== 0) {

                throw new Error(
                    'El acta no admite periodos académicos '
                    + 'individuales de certificado.'
                );
            }

            return;
        }

        if (
            configuracion.esCertificado
            && (
                periodos.length === 0
                || periodos.length > 30
            )
        ) {

            throw new Error(
                'Debe confirmar entre 1 y 30 periodos académicos.'
            );
        }

        const indices = new Set();

        const combinaciones = new Set();

        const anioActual = new Date().getFullYear();

        periodos.forEach(function (periodo) {

            const descripcion =
                'Periodo académico ' + (periodo.indice + 1);

            if (
                !indiceValido(periodo.indice, 30)
                || indices.has(periodo.indice)
            ) {

                throw new Error(
                    'Existe una referencia de periodo inválida o duplicada.'
                );
            }

            indices.add(periodo.indice);

            if (!identificadorValido(periodo.grado_id)) {

                throw new Error(
                    descripcion
                    + ': seleccione el grado académico.'
                );
            }

            if (
                !Number.isInteger(periodo.anio)
                || periodo.anio < 1800
                || periodo.anio > anioActual
            ) {

                throw new Error(
                    descripcion
                    + ': el año académico revisado no es válido.'
                );
            }

            const combinacion =
                periodo.grado_id + ':' + periodo.anio;

            if (combinaciones.has(combinacion)) {

                throw new Error(
                    descripcion
                    + ': existe otro periodo con el mismo grado y año.'
                );
            }

            combinaciones.add(combinacion);

            if (periodo.confirmado !== true) {

                throw new Error(
                    descripcion
                    + ': debe confirmar expresamente el periodo.'
                );
            }

            validarJustificacionLocal(
                periodo.justificacion,
                descripcion
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Validación local de asignaturas académicas
    |--------------------------------------------------------------------------
    */

    function validarAsignaturasLocal(seleccion) {

        if (
            configuracion.estructuraAsignaturasValida !== true
            || configuracion.puedeValidarAsignaturas !== true
        ) {

            throw new Error(
                'La confirmación de asignaturas no está autorizada '
                + 'o contiene información inválida.'
            );
        }

        const asignaturas = seleccion.asignaturas;

        if (
            !Array.isArray(asignaturas)
            || asignaturas.length > configuracion.maxAsignaturas
            || asignaturas.length !== configuracion.totalAsignaturasRevisadas
        ) {

            throw new Error(
                'La cantidad de asignaturas seleccionadas no coincide '
                + 'con la revisión documental.'
            );
        }

        if (
            configuracion.esSubsanacion
            && asignaturas.length === 0
        ) {

            throw new Error(
                'El acta de subsanación requiere al menos '
                + 'una asignatura revisada y confirmada.'
            );
        }

        const indices = new Set();

        const combinaciones = new Set();

        const cursosOrigen = new Set();

        asignaturas.forEach(function (asignatura, posicion) {

            const descripcion =
                'Asignatura ' + (asignatura.indice + 1);

            if (
                !indiceValido(
                    asignatura.indice,
                    configuracion.maxAsignaturas
                )
                || indices.has(asignatura.indice)
            ) {

                throw new Error(
                    'Existe una referencia de asignatura inválida o duplicada.'
                );
            }

            indices.add(asignatura.indice);

            if (!identificadorValido(asignatura.asignatura_id)) {

                throw new Error(
                    descripcion
                    + ': seleccione una asignatura registrada.'
                );
            }

            const fila = filasAsignaturas[posicion];

            const control = controlesAsignaturas.get(fila);

            const contexto = obtenerContextoAsignatura(fila);

            if (!contexto) {

                throw new Error(
                    descripcion
                    + ': confirme primero sus referencias académicas.'
                );
            }

            if (
                contexto.asignatura_id !== asignatura.asignatura_id
            ) {

                throw new Error(
                    descripcion
                    + ': la selección académica ha cambiado.'
                );
            }

            const combinacion = [

                contexto.estudiante_id,

                contexto.grado_id,

                contexto.anio ?? '',

                contexto.asignatura_id

            ].join(':');

            if (combinaciones.has(combinacion)) {

                throw new Error(
                    descripcion
                    + ': existe otra asignatura confirmada '
                    + 'para el mismo estudiante y periodo académico.'
                );
            }

            combinaciones.add(combinacion);

            if (configuracion.esSubsanacion) {

                if (
                    !configuracion.puedeConsultarCursosOrigen
                    || !control.cursoSelect
                    || control.cursoSelect.disabled
                    || !identificadorValido(
                        asignatura.curso_desaprobado_id
                    )
                ) {

                    throw new Error(
                        descripcion
                        + ': seleccione expresamente '
                        + 'el curso desaprobado de origen.'
                    );
                }

                if (
                    cursosOrigen.has(
                        asignatura.curso_desaprobado_id
                    )
                ) {

                    throw new Error(
                        descripcion
                        + ': el curso desaprobado de origen '
                        + 'ya fue vinculado en otra fila.'
                    );
                }

                cursosOrigen.add(
                    asignatura.curso_desaprobado_id
                );

                if (
                    ![
                        'aprobado',
                        'desaprobado',
                        'pendiente'
                    ].includes(fila.dataset.resultado)
                ) {

                    throw new Error(
                        descripcion
                        + ': el resultado de subsanación no es válido.'
                    );
                }

            } else if (
                asignatura.curso_desaprobado_id !== null
            ) {

                throw new Error(
                    descripcion
                    + ': no corresponde vincular un curso de origen.'
                );
            }

            if (
                asignatura.confirmado !== true
                || control.confirmado.disabled
            ) {

                throw new Error(
                    descripcion
                    + ': debe confirmar expresamente la asignatura.'
                );
            }

            validarJustificacionLocal(
                asignatura.justificacion,
                descripcion
            );

            const coincidenciaExacta =

                fila.dataset.estado === 'exacta'

                && identificadorValido(
                    fila.dataset.asignaturaInicial
                )

                && Number(fila.dataset.asignaturaInicial)
                    === asignatura.asignatura_id;

            if (
                !coincidenciaExacta
                && !asignatura.justificacion
            ) {

                throw new Error(
                    descripcion
                    + ': registre una justificación '
                    + 'para la selección manual.'
                );
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Validación integral de la selección
    |--------------------------------------------------------------------------
    */

    function validarSeleccionLocal(seleccion) {

        if (
            !configuracion.esActa
            && !configuracion.esCertificado
        ) {

            throw new Error(
                'El tipo de documento no admite '
                + 'confirmación académica.'
            );
        }

        if (
            typeof configuracion.revisionVersion !== 'string'
            || configuracion.revisionVersion.trim() === ''
        ) {

            throw new Error(
                'No se dispone de una versión válida de la revisión.'
            );
        }

        if (
            !identificadorValido(
                seleccion.institucion_educativa_id
            )
        ) {

            throw new Error(
                'Seleccione la institución educativa.'
            );
        }

        if (!identificadorValido(seleccion.nivel_id)) {

            throw new Error(
                'Seleccione el nivel educativo.'
            );
        }

        if (!identificadorValido(seleccion.ubicacion_id)) {

            throw new Error(
                'Seleccione la ubicación física del documento.'
            );
        }

        if (configuracion.esActa) {

            if (!identificadorValido(seleccion.grado_id)) {

                throw new Error(
                    'Seleccione el grado académico.'
                );
            }

            if (!identificadorValido(seleccion.tipo_acta_id)) {

                throw new Error(
                    'Seleccione el tipo de acta.'
                );
            }

            if (seleccion.estudiante_id !== null) {

                throw new Error(
                    'El acta no admite un titular individual.'
                );
            }
        }

        if (configuracion.esCertificado) {

            if (
                seleccion.grado_id !== null
                || seleccion.tipo_acta_id !== null
            ) {

                throw new Error(
                    'La selección contiene campos '
                    + 'que no corresponden al certificado.'
                );
            }

            if (!identificadorValido(seleccion.estudiante_id)) {

                throw new Error(
                    'Seleccione el titular del certificado.'
                );
            }
        }

        validarJustificacionLocal(
            seleccion.justificacion,
            'Selección académica general'
        );

        validarEstudiantesLocal(seleccion);

        validarPeriodosLocal(seleccion);

        validarAsignaturasLocal(seleccion);

        if (seleccion.confirmado !== true) {

            throw new Error(
                'Debe confirmar expresamente '
                + 'la información académica general.'
            );
        }

        const contenido = JSON.stringify({

            revision_version: configuracion.revisionVersion,

            seleccion: seleccion

        });

        if (
            new TextEncoder().encode(contenido).length
            > 2000000
        ) {

            throw new Error(
                'La selección supera el tamaño máximo permitido.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Resumen de la selección validada
    |--------------------------------------------------------------------------
    */

    function obtenerResumenSeleccion(seleccion) {

        return {

            total_estudiantes:
                seleccion.estudiantes.length,

            total_periodos:
                seleccion.periodos_academicos.length,

            total_asignaturas:
                seleccion.asignaturas.length,

            total_cursos_desaprobados:
                configuracion.tipoDocumento === 'acta_historica'
                    ? filasAsignaturas.filter(
                        fila => fila.dataset.resultado === 'desaprobado'
                    ).length
                    : 0,

            total_subsanaciones:
                configuracion.esSubsanacion
                    ? seleccion.asignaturas.length
                    : 0,

            total_cursos_origen:
                seleccion.asignaturas.filter(
                    asignatura => identificadorValido(
                        asignatura.curso_desaprobado_id
                    )
                ).length
        };
    }

    function mostrarResumenAlmacenamiento(seleccion) {

        const resumen = obtenerResumenSeleccion(seleccion);

        actualizarTexto(
            'cf-total-estudiantes',
            resumen.total_estudiantes
        );

        actualizarTexto(
            'cf-total-periodos',
            resumen.total_periodos
        );

        actualizarTexto(
            'cf-total-asignaturas',
            resumen.total_asignaturas
        );

        actualizarTexto(
            'cf-total-cursos-desaprobados',
            resumen.total_cursos_desaprobados
        );

        actualizarTexto(
            'cf-total-subsanaciones',
            resumen.total_subsanaciones
        );

        actualizarTexto(
            'cf-total-cursos-origen',
            resumen.total_cursos_origen
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verificación de vigencia de la selección
    |--------------------------------------------------------------------------
    */

    function seleccionContinuaVigente() {

        if (
            seleccionValidada === null
            || versionSeleccionValidada !== revisionInterfaz
            || solicitudesPendientes > 0
        ) {

            return false;
        }

        try {

            const seleccionActual = obtenerSeleccion();

            validarSeleccionLocal(seleccionActual);

            return JSON.stringify(seleccionActual)
                === JSON.stringify(seleccionValidada);

        } catch (error) {

            return false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Control de edición durante operaciones críticas
    |--------------------------------------------------------------------------
    */

    let estadoControles = null;

    function bloquearControlesFormulario() {

        if (estadoControles !== null) {
            return;
        }

        estadoControles = new Map();

        form.querySelectorAll(
            'input, select, textarea, button'
        ).forEach(function (control) {

            estadoControles.set(
                control,
                control.disabled
            );

            control.disabled = true;
        });
    }

    function restaurarControlesFormulario() {

        if (
            estadoControles === null
            || almacenado
            || almacenamientoIncierto
        ) {

            return;
        }

        estadoControles.forEach(
            function (deshabilitado, control) {

                control.disabled = deshabilitado;
            }
        );

        estadoControles = null;

        actualizarDependenciasAsignaturas();

        actualizarBoton();
    }

    function bloquearEdicionDefinitivamente() {

        bloquearControlesFormulario();

        ocultarAccionesEdicion();

        confirmacionGeneral.disabled = true;

        autorizarAlmacenamiento.disabled = true;

        botonValidar.disabled = true;

        botonAlmacenar.disabled = true;

        if (botonCancelar) {
            botonCancelar.hidden = true;
        }

        controlesAsignaturas.forEach(function (control) {

            if (control.cargarAsignaturas) {
                control.cargarAsignaturas.cancelar();
            }

            if (control.cargarCursosOrigen) {
                control.cargarCursosOrigen.cancelar();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Validación académica en el servidor
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', async function (evento) {

        evento.preventDefault();

        if (
            inicializando
            || solicitudesPendientes > 0
            || validando
            || operacionBloqueada()
        ) {

            return;
        }

        let seleccion;

        try {

            seleccion = obtenerSeleccion();

            validarSeleccionLocal(seleccion);

        } catch (error) {

            invalidarAlmacenamiento();

            mostrarResultado(error.message, false);

            return;
        }

        invalidarAlmacenamiento();

        const versionSolicitud = revisionInterfaz;

        const seleccionSolicitud = JSON.stringify(seleccion);

        try {

            validando = true;

            actualizarBoton();

            botonValidar.textContent =
                'Validando selección académica...';

            mostrarMensaje(
                resultado,
                'Verificando la información académica en el servidor.',
                'info'
            );

            const respuesta = await enviarJson(

                configuracion.urlValidar,

                csrf,

                {

                    revision_version:
                        configuracion.revisionVersion,

                    seleccion:
                        seleccion
                }
            );

            const datos = await leerRespuesta(respuesta);

            if (
                versionSolicitud !== revisionInterfaz
                || seleccionSolicitud !== JSON.stringify(
                    obtenerSeleccion()
                )
            ) {

                invalidarAlmacenamiento();

                mostrarResultado(
                    'La selección fue modificada durante la validación. '
                    + 'Confirme y valide nuevamente la información.',
                    false
                );

                return;
            }

            if (
                respuesta.redirected
                || !respuesta.ok
                || datos.correcto !== true
            ) {

                mostrarResultado(
                    obtenerMensajeError(
                        datos,
                        respuesta.status
                    ),
                    false
                );

                return;
            }

            const respuestaValidacion = datos.resultado;

            if (
                !respuestaValidacion
                || typeof respuestaValidacion !== 'object'
                || respuestaValidacion.confirmado !== true
                || respuestaValidacion.persistido !== false
            ) {

                mostrarResultado(
                    'El servidor no confirmó una validación '
                    + 'académica preliminar válida.',
                    false
                );

                return;
            }

            if (
                respuestaValidacion.revision_version !== undefined
                && respuestaValidacion.revision_version
                    !== configuracion.revisionVersion
            ) {

                mostrarResultado(
                    'La versión de la revisión ha cambiado. '
                    + 'Actualice la consulta documental.',
                    false
                );

                return;
            }

            if (
                respuestaValidacion.digitalizacion_id !== undefined
                && Number(
                    respuestaValidacion.digitalizacion_id
                ) !== configuracion.digitalizacionId
            ) {

                mostrarResultado(
                    'La respuesta no corresponde '
                    + 'a la digitalización consultada.',
                    false
                );

                return;
            }

            if (
                respuestaValidacion.tipo_documento !== undefined
                && respuestaValidacion.tipo_documento
                    !== configuracion.tipoDocumento
            ) {

                mostrarResultado(
                    'La respuesta no corresponde '
                    + 'al tipo de documento consultado.',
                    false
                );

                return;
            }

            seleccionValidada = JSON.parse(
                seleccionSolicitud
            );

            versionSeleccionValidada = versionSolicitud;

            mostrarResumenAlmacenamiento(
                seleccionValidada
            );

            mostrarResultado(
                'La selección académica fue validada correctamente.\n\n'
                + 'Todavía no se han almacenado registros académicos '
                + 'ni se ha realizado el cierre documental.',
                true
            );

            seccionAlmacenamiento.hidden = false;

            accionesAlmacenado.hidden = true;

            autorizarAlmacenamiento.checked = false;

            etiquetaAutorizacion.hidden =
                !configuracion.puedeAlmacenar;

            botonAlmacenar.hidden =
                !configuracion.puedeAlmacenar;

            if (!configuracion.puedeAlmacenar) {

                mostrarResultadoAlmacenamiento(
                    'La selección es válida, pero su usuario '
                    + 'no dispone de autorización para almacenarla.',
                    'warning'
                );

            } else {

                resultadoAlmacenamiento.className =
                    'cf-hidden cf-result';

                resultadoAlmacenamiento.textContent = '';
            }

            seccionAlmacenamiento.scrollIntoView({

                behavior: 'smooth',

                block: 'start'
            });

        } catch (error) {

            invalidarAlmacenamiento();

            mostrarResultado(
                error.message
                || 'No fue posible validar la selección académica.',
                false
            );

        } finally {

            validando = false;

            botonValidar.textContent =
                'Validar selección académica';

            actualizarBoton();
        }
    });

    /*
    |--------------------------------------------------------------------------
    | Autorización de almacenamiento
    |--------------------------------------------------------------------------
    */

    autorizarAlmacenamiento.addEventListener(
        'change',
        function () {

            if (operacionBloqueada()) {
                return;
            }

            if (
                autorizarAlmacenamiento.checked
                && !seleccionContinuaVigente()
            ) {

                invalidarAlmacenamiento();

                mostrarResultado(
                    'La selección académica ha cambiado. '
                    + 'Debe validarla nuevamente.',
                    false
                );

                return;
            }

            actualizarBotonAlmacenamiento();
        }
    );

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento con resultado incierto
    |--------------------------------------------------------------------------
    */

    function mostrarAlmacenamientoIncierto(mensaje = '') {

        almacenamientoIncierto = true;

        seleccionValidada = null;

        versionSeleccionValidada = null;

        autorizarAlmacenamiento.checked = false;

        bloquearEdicionDefinitivamente();

        seccionAlmacenamiento.hidden = false;

        accionesAlmacenado.hidden = false;

        etiquetaAutorizacion.hidden = true;

        botonAlmacenar.textContent =
            'Verificación documental requerida';

        validacionSatisfactoria.hidden = true;

        advertenciaAlmacenamiento.hidden = true;

        actualizarIndicador(

            estadoPersistencia,

            'Pendiente de verificación',

            'cf-ambigua'
        );

        actualizarIndicador(

            porId('cf-estado-cierre'),

            'Pendiente de verificación',

            'cf-ambigua'
        );

        mostrarResultadoAlmacenamiento(

            (mensaje ? mensaje + '\n\n' : '')

            + 'No se pudo verificar el resultado definitivo '
            + 'del almacenamiento académico.\n\n'

            + 'Es posible que el servidor haya registrado '
            + 'la información correctamente.\n\n'

            + 'Actualice el estado documental antes de realizar '
            + 'cualquier nuevo intento. No repita el almacenamiento '
            + 'desde esta página.',

            'warning'
        );

        porId('cf-continuar-cierre').textContent =
            'Actualizar y verificar estado documental';

        porId('cf-descripcion-principal').textContent =
            'El resultado del almacenamiento requiere verificación.';

        actualizarBoton();
    }

    /*
    |--------------------------------------------------------------------------
    | Verificación de la respuesta de almacenamiento
    |--------------------------------------------------------------------------
    */

    function verificarResultadoAlmacenamiento(
        datos,
        seleccion
    ) {

        if (
            datos.correcto !== true
            || !datos.resultado
            || typeof datos.resultado !== 'object'
        ) {

            return false;
        }

        const registro = datos.resultado;

        if (
            registro.persistido !== true
            || registro.cierre_documental_pendiente !== true
        ) {

            return false;
        }

        if (
            registro.cierre_definitivo === true
            || registro.estado_revision === 'validado'
        ) {

            return false;
        }

        if (
            Number(registro.digitalizacion_id)
                !== configuracion.digitalizacionId

            || registro.tipo_documento
                !== configuracion.tipoDocumento

            || registro.revision_version
                !== configuracion.revisionVersion
        ) {

            return false;
        }

        if (configuracion.esActa) {

            if (
                !identificadorValido(registro.acta_id)
                || identificadorValido(registro.certificado_id)
            ) {

                return false;
            }
        }

        if (configuracion.esCertificado) {

            if (
                !identificadorValido(registro.certificado_id)
                || identificadorValido(registro.acta_id)
            ) {

                return false;
            }
        }

        const resumen = obtenerResumenSeleccion(seleccion);

        const cantidades = [

            'total_estudiantes',

            'total_periodos',

            'total_asignaturas',

            'total_cursos_desaprobados',

            'total_subsanaciones'
        ];

        for (const campo of cantidades) {

            if (
                !Object.prototype.hasOwnProperty.call(
                    registro,
                    campo
                )

                || !Number.isSafeInteger(registro[campo])

                || registro[campo] < 0

                || registro[campo] !== resumen[campo]
            ) {

                return false;
            }
        }

        function verificarIdentificadores(
            identificadores,
            cantidad
        ) {

            if (
                !Array.isArray(identificadores)
                || identificadores.length !== cantidad
            ) {

                return false;
            }

            if (
                !identificadores.every(
                    identificadorValido
                )
            ) {

                return false;
            }

            return new Set(
                identificadores.map(Number)
            ).size === cantidad;
        }

        if (
            !verificarIdentificadores(

                registro.cursos_desaprobados_ids ?? [],

                resumen.total_cursos_desaprobados
            )
        ) {

            return false;
        }

        if (
            !verificarIdentificadores(

                registro.subsanaciones_ids ?? [],

                resumen.total_subsanaciones
            )
        ) {

            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento académico satisfactorio
    |--------------------------------------------------------------------------
    */

    function mostrarAlmacenamientoCorrecto(registro) {

        almacenado = true;

        seleccionValidada = null;

        versionSeleccionValidada = null;

        bloquearEdicionDefinitivamente();

        autorizarAlmacenamiento.checked = false;

        etiquetaAutorizacion.hidden = true;

        advertenciaAlmacenamiento.hidden = true;

        validacionSatisfactoria.hidden = true;

        seccionAlmacenamiento.hidden = false;

        accionesAlmacenado.hidden = false;

        botonAlmacenar.textContent =
            'Información académica almacenada';

        actualizarIndicador(

            estadoPersistencia,

            'Almacenado',

            'cf-exacta'
        );

        actualizarIndicador(

            porId('cf-estado-cierre'),

            'Pendiente de cierre',

            'cf-probable'
        );

        porId('cf-estado-revision').textContent =
            'En revisión';

        porId('cf-descripcion-principal').textContent =
            'Información académica almacenada. '
            + 'El documento está pendiente de cierre definitivo.';

        const informacion = porId(
            'cf-informacion-documental'
        );

        const aviso = document.createElement('div');

        aviso.className = 'cf-success';

        aviso.textContent =
            'Los registros académicos fueron almacenados correctamente. '
            + 'La revisión OCR queda protegida. '
            + 'Continúe con el cierre documental.';

        informacion.replaceChildren(aviso);

        const mensajes = [

            'La información académica fue almacenada correctamente.'
        ];

        if (identificadorValido(registro.acta_id)) {

            mensajes.push(
                'ID del acta: ' + registro.acta_id
            );
        }

        if (identificadorValido(registro.certificado_id)) {

            mensajes.push(
                'ID del certificado: ' + registro.certificado_id
            );
        }

        mensajes.push(

            'Estudiantes registrados: '
                + registro.total_estudiantes,

            'Periodos académicos: '
                + registro.total_periodos,

            'Asignaturas confirmadas: '
                + registro.total_asignaturas,

            'Cursos desaprobados registrados: '
                + registro.total_cursos_desaprobados,

            'Subsanaciones registradas: '
                + registro.total_subsanaciones,

            '',

            'El almacenamiento académico no equivale '
                + 'al cierre documental definitivo.',

            'Actualice la consulta para continuar '
                + 'con la verificación y cierre del documento.'
        );

        mostrarResultadoAlmacenamiento(

            mensajes.join('\n'),

            'success'
        );

        actualizarBoton();
    }

    /*
    |--------------------------------------------------------------------------
    | Ejecución del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    botonAlmacenar.addEventListener(
        'click',
        async function () {

            if (
                !configuracion.puedeAlmacenar
                || inicializando
                || validando
                || solicitudesPendientes > 0
                || operacionBloqueada()
                || !autorizarAlmacenamiento.checked
            ) {

                return;
            }

            if (!seleccionContinuaVigente()) {

                invalidarAlmacenamiento();

                mostrarResultado(
                    'La selección académica ha cambiado. '
                    + 'Debe validarla nuevamente.',
                    false
                );

                return;
            }

            const seleccion = JSON.parse(
                JSON.stringify(seleccionValidada)
            );

            const resumen = obtenerResumenSeleccion(
                seleccion
            );

            if (
                resumen.total_cursos_desaprobados > 0
                && !configuracion.puedeRegistrarCursosDesaprobados
            ) {

                mostrarResultadoAlmacenamiento(
                    'No dispone de autorización para registrar '
                    + 'los cursos desaprobados.',
                    'error'
                );

                return;
            }

            if (
                configuracion.esSubsanacion
                && !configuracion.puedeRegistrarSubsanaciones
            ) {

                mostrarResultadoAlmacenamiento(
                    'No dispone de autorización para registrar subsanaciones.',
                    'error'
                );

                return;
            }

            const mensajeConfirmacion = [

                '¿Autoriza el almacenamiento académico definitivo?',

                '',

                'Estudiantes: '
                    + resumen.total_estudiantes,

                'Periodos académicos: '
                    + resumen.total_periodos,

                'Asignaturas: '
                    + resumen.total_asignaturas,

                'Cursos desaprobados: '
                    + resumen.total_cursos_desaprobados,

                'Subsanaciones: '
                    + resumen.total_subsanaciones,

                '',

                'Una vez almacenada la información, '
                    + 'la revisión OCR quedará protegida.',

                'El cierre documental será una operación posterior.'

            ].join('\n');

            if (!window.confirm(mensajeConfirmacion)) {

                return;
            }

            if (!seleccionContinuaVigente()) {

                invalidarAlmacenamiento();

                mostrarResultado(
                    'La selección ha cambiado. Valídela nuevamente.',
                    false
                );

                return;
            }

            try {

                almacenando = true;

                operacionCritica = true;

                bloquearControlesFormulario();

                actualizarBoton();

                botonAlmacenar.textContent =
                    'Almacenando información académica...';

                mostrarResultadoAlmacenamiento(

                    'Registrando la información académica en SIGLAC. '
                    + 'No cierre ni actualice esta página.',

                    'info'
                );

                const respuesta = await enviarJson(

                    configuracion.urlAlmacenar,

                    csrf,

                    {

                        revision_version:
                            configuracion.revisionVersion,

                        confirmar_almacenamiento: true,

                        seleccion: seleccion
                    }
                );

                const datos = await leerRespuesta(respuesta);

                if (
                    respuesta.redirected
                    || respuesta.status >= 500
                    || respuesta.status === 409
                ) {

                    mostrarAlmacenamientoIncierto();

                    return;
                }

                if (!respuesta.ok) {

                    const estadosControlados = [

                        400,

                        401,

                        403,

                        404,

                        405,

                        413,

                        419,

                        422,

                        429
                    ];

                    if (
                        estadosControlados.includes(
                            respuesta.status
                        )
                    ) {

                        almacenando = false;

                        restaurarControlesFormulario();

                        invalidarAlmacenamiento();

                        confirmacionGeneral.checked = false;

                        mostrarResultado(

                            obtenerMensajeError(
                                datos,
                                respuesta.status
                            )

                            + '\n\nConsulte el estado documental '
                            + 'antes de volver a validar '
                            + 'y autorizar el almacenamiento.',

                            false
                        );

                        return;
                    }

                    mostrarAlmacenamientoIncierto();

                    return;
                }

                if (
                    respuesta.status !== 201
                    || !verificarResultadoAlmacenamiento(
                        datos,
                        seleccion
                    )
                ) {

                    mostrarAlmacenamientoIncierto(
                        'La respuesta recibida no permite confirmar '
                        + 'la integridad del almacenamiento académico.'
                    );

                    return;
                }

                mostrarAlmacenamientoCorrecto(
                    datos.resultado
                );

            } catch (error) {

                if (!almacenado) {

                    mostrarAlmacenamientoIncierto();
                }

            } finally {

                almacenando = false;

                operacionCritica = false;

                if (
                    !almacenado
                    && !almacenamientoIncierto
                ) {

                    restaurarControlesFormulario();

                    botonAlmacenar.textContent =
                        'Almacenar información académica';

                    autorizarAlmacenamiento.checked = false;
                }

                actualizarBoton();
            }
        }
    );

    /*
    |--------------------------------------------------------------------------
    | Protección frente a restauración de páginas anteriores
    |--------------------------------------------------------------------------
    */

    window.addEventListener('pageshow', function (evento) {

        if (
            evento.persisted
            || almacenado
            || almacenamientoIncierto
        ) {

            window.location.replace(
                configuracion.urlConfirmacion
            );
        }
    });

    /*
    |--------------------------------------------------------------------------
    | Inicialización de la confirmación académica
    |--------------------------------------------------------------------------
    */

    async function inicializarConfirmacion() {

        inicializando = true;

        confirmacionGeneral.checked = false;

        autorizarAlmacenamiento.checked = false;

        invalidarAlmacenamiento();

        actualizarBoton();

        try {

            if (
                configuracion.persistido
                || configuracion.cerrado
            ) {

                bloquearEdicionDefinitivamente();

                window.location.replace(
                    configuracion.urlConfirmacion
                );

                return;
            }

            filasEstudiantes.forEach(function (fila) {

                fila.querySelector(
                    '.cf-estudiante-confirmado'
                ).checked = false;
            });

            filasPeriodos.forEach(function (fila) {

                fila.querySelector(
                    '.cf-periodo-confirmado'
                ).checked = false;
            });

            filasAsignaturas.forEach(function (fila) {

                const control = controlesAsignaturas.get(fila);

                control.confirmado.checked = false;

                if (control.cursoSelect) {

                    control.cursoSelect.value = '';

                    control.cursoSelect.disabled = true;
                }
            });

            await cargarInstituciones(1);

            await cargarUbicaciones(1);

            if (identificadorValido(institucion.value)) {

                await cargarNiveles(

                    configuracion.nivelInicial || '',

                    true
                );
            }

            actualizarDependenciasAsignaturas(

                filasAsignaturas,

                true
            );

            actualizarContadoresAsignaturas();

        } catch (error) {

            mostrarResultado(

                error.message

                || 'No fue posible inicializar '
                    + 'la confirmación académica.',

                false
            );

        } finally {

            inicializando = false;

            confirmacionGeneral.checked = false;

            autorizarAlmacenamiento.checked = false;

            actualizarBoton();
        }
    }

    await inicializarConfirmacion();

});

</script>

@endsection