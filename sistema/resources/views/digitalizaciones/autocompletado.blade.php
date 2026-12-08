@extends('layouts.app')

@section('title', 'Autocompletado académico | SIGLAC')

@section('content')

<style>
    .ac-section {
        margin-bottom: 22px;
    }

    .ac-section h3 {
        margin: 0 0 18px;
        color: #17365d;
        font-size: 17px;
    }

    .ac-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
    }

    .ac-field {
        padding: 14px;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow-wrap: anywhere;
    }

    .ac-label {
        display: block;
        margin-bottom: 8px;
        color: #667085;
        font-size: 13px;
        font-weight: 600;
    }

    .ac-value {
        color: #101828;
        font-size: 14px;
        line-height: 1.6;
    }

    .ac-muted {
        color: #667085;
        font-size: 12px;
        line-height: 1.6;
    }

    .ac-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .ac-info {
        padding: 15px;
        margin-bottom: 18px;
        border: 1px solid #b2ddff;
        border-radius: 8px;
        background: #eff8ff;
        color: #1849a9;
        font-size: 13px;
        line-height: 1.6;
    }

    .ac-warning {
        padding: 15px;
        margin-bottom: 18px;
        border: 1px solid #fedf89;
        border-radius: 8px;
        background: #fffaeb;
        color: #93370d;
        font-size: 13px;
        line-height: 1.6;
    }

    .ac-warning ul {
        margin: 10px 0 0;
        padding-left: 20px;
    }

    .ac-success {
        padding: 15px;
        margin-bottom: 18px;
        border: 1px solid #abefc6;
        border-radius: 8px;
        background: #ecfdf3;
        color: #027a48;
        font-size: 13px;
        line-height: 1.6;
    }

    .ac-danger {
        padding: 15px;
        margin-bottom: 18px;
        border: 1px solid #fecdca;
        border-radius: 8px;
        background: #fef3f2;
        color: #b42318;
        font-size: 13px;
        line-height: 1.6;
    }

    .ac-protected {
        padding: 16px;
        margin-bottom: 18px;
        border: 1px solid #d0d5dd;
        border-left: 4px solid #475467;
        border-radius: 8px;
        background: #f2f4f7;
        color: #344054;
        font-size: 13px;
        line-height: 1.7;
    }

    .ac-protected strong,
    .ac-success strong,
    .ac-danger strong {
        display: block;
        margin-bottom: 6px;
    }

    .ac-protected ul {
        margin: 10px 0 0;
        padding-left: 20px;
    }

    .ac-stat {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 16px;
    }

    .ac-stat strong {
        display: block;
        margin-bottom: 5px;
        font-size: 28px;
    }

    .ac-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.5;
    }

    .ac-exacta {
        background: #ecfdf3;
        color: #027a48;
    }

    .ac-probable {
        background: #eff8ff;
        color: #1849a9;
    }

    .ac-ambigua {
        background: #fffaeb;
        color: #b54708;
    }

    .ac-sin_coincidencia {
        background: #f2f4f7;
        color: #475467;
    }

    .ac-estado-success {
        background: #ecfdf3;
        color: #027a48;
    }

    .ac-estado-info {
        background: #eff8ff;
        color: #1849a9;
    }

    .ac-estado-warning {
        background: #fffaeb;
        color: #b54708;
    }

    .ac-estado-danger {
        background: #fef3f2;
        color: #b42318;
    }

    .ac-estado-neutral {
        background: #f2f4f7;
        color: #475467;
    }

    .ac-candidato {
        padding: 10px;
        margin-top: 8px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #f8fafc;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .ac-inactivo {
        color: #b42318;
        font-weight: 600;
    }

    .ac-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .ac-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .ac-table th,
    .ac-table td {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
        vertical-align: top;
    }

    .ac-table th {
        background: #f8fafc;
        color: #344054;
        font-weight: 600;
    }

    .ac-table td {
        min-width: 100px;
        overflow-wrap: anywhere;
    }

    .ac-table tbody tr:hover {
        background: #f9fafb;
    }

    .ac-empty {
        padding: 20px;
        text-align: center;
        color: #667085;
    }

    .ac-details {
        margin-top: 10px;
    }

    .ac-details summary {
        cursor: pointer;
        color: #17365d;
        font-size: 13px;
        font-weight: 600;
    }

    .ac-action-note {
        margin-top: 12px;
        color: #667085;
        font-size: 12px;
        line-height: 1.6;
    }

    @media (max-width: 768px) {

        .ac-grid {
            grid-template-columns: 1fr;
        }

        .ac-actions {
            align-items: stretch;
        }

        .ac-actions .btn {
            text-align: center;
        }

        .ac-protected,
        .ac-info,
        .ac-warning,
        .ac-success,
        .ac-danger {
            padding: 12px;
        }

    }
</style>

@php

    /*
    |--------------------------------------------------------------------------
    | Catálogo de coincidencias
    |--------------------------------------------------------------------------
    */

    $estados = [
        'exacta' => 'Coincidencia exacta',
        'probable' => 'Coincidencia probable',
        'ambigua' => 'Coincidencia ambigua',
        'sin_coincidencia' => 'Sin coincidencia',
    ];

    /*
    |--------------------------------------------------------------------------
    | Tipos documentales
    |--------------------------------------------------------------------------
    */

    $tipos = [
        'acta_historica' => 'Acta histórica',
        'acta_subsanacion' => 'Acta de subsanación',
        'certificado_historico' => 'Certificado histórico',
    ];

    /*
    |--------------------------------------------------------------------------
    | Etiquetas académicas
    |--------------------------------------------------------------------------
    */

    $etiquetas = [
        'codigo_modular' => 'Código modular',
        'institucion_educativa' => 'Institución educativa',
        'nivel' => 'Nivel educativo',
        'grado' => 'Grado académico',
        'ciclo' => 'Ciclo',
        'modalidad' => 'Modalidad',
        'numero_acta' => 'Número de acta',
        'anio_academico' => 'Año académico',
        'seccion' => 'Sección',
        'fecha_acta' => 'Fecha del acta',
        'numero_serie' => 'Número de serie',
        'fecha_emision' => 'Fecha de emisión',
        'apellido_paterno' => 'Apellido paterno',
        'apellido_materno' => 'Apellido materno',
        'nombres' => 'Nombres',
        'nombre_completo' => 'Nombre completo',
        'dni' => 'DNI',
        'codigo_estudiante' => 'Código de estudiante',
    ];

    /*
    |--------------------------------------------------------------------------
    | Etiquetas de resultados académicos
    |--------------------------------------------------------------------------
    */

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

    $clasesResultadosAcademicos = [
        'aprobado' => 'ac-estado-success',
        'desaprobado' => 'ac-estado-danger',
        'promovido' => 'ac-estado-success',
        'no_promovido' => 'ac-estado-danger',
        'retirado' => 'ac-estado-neutral',
        'trasladado' => 'ac-estado-neutral',
        'ausente' => 'ac-estado-warning',
        'no_presentado' => 'ac-estado-warning',
        'pendiente' => 'ac-estado-warning',
        'recuperacion' => 'ac-estado-info',
        'subsanacion' => 'ac-estado-info',
    ];

    /*
    |--------------------------------------------------------------------------
    | Resumen y catálogos académicos
    |--------------------------------------------------------------------------
    */

    $resumen = $propuesta['resumen'];

    $catalogos = [
        'institucion' => 'Institución educativa',
        'nivel' => 'Nivel educativo',
        'grado' => 'Grado académico',
    ];

    $indicadores = [
        [
            'titulo' => 'Estudiantes revisados',
            'valor' => $resumen['total_estudiantes'],
            'clase' => '',
        ],
        [
            'titulo' => 'Coincidencias exactas',
            'valor' => $resumen['exactas'],
            'clase' => 'ac-exacta',
        ],
        [
            'titulo' => 'Coincidencias probables',
            'valor' => $resumen['probables'],
            'clase' => 'ac-probable',
        ],
        [
            'titulo' => 'Coincidencias ambiguas',
            'valor' => $resumen['ambiguas'],
            'clase' => 'ac-ambigua',
        ],
        [
            'titulo' => 'Sin coincidencia',
            'valor' => $resumen['sin_coincidencia'],
            'clase' => 'ac-sin_coincidencia',
        ],
        [
            'titulo' => 'Periodos académicos',
            'valor' => $resumen['total_periodos'],
            'clase' => '',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | Usuario autenticado y permisos
    |--------------------------------------------------------------------------
    */

    $usuarioAutocompletado = auth()->user();

    $usuarioActivoAutocompletado =
        $usuarioAutocompletado
        && $usuarioAutocompletado->activo;

    $permisoVerDigitalizacionesAutocompletado =
        $usuarioActivoAutocompletado
        && $usuarioAutocompletado->hasPermission(
            'digitalizaciones.ver'
        );

    $permisoRevisarAutocompletado =
        $usuarioActivoAutocompletado
        && $usuarioAutocompletado->hasPermission(
            'digitalizaciones.revisar'
        );

    $permisoVerEstudiantesAutocompletado =
        $usuarioActivoAutocompletado
        && $usuarioAutocompletado->hasPermission(
            'estudiantes.ver'
        );

    $permisoVerAsignaturasAutocompletado =
        $usuarioActivoAutocompletado
        && $usuarioAutocompletado->hasPermission(
            'asignaturas.ver'
        );

    /*
    |--------------------------------------------------------------------------
    | Datos documentales registrados
    |--------------------------------------------------------------------------
    */

    $datosExtraidosAutocompletado =
        $digitalizacion->datos_extraidos;

    $datosDocumentalesAutocompletado =
        is_array($datosExtraidosAutocompletado)
            ? $datosExtraidosAutocompletado
            : [];

    $persistenciaExistenteAutocompletado =
        array_key_exists(
            'persistencia_academica',
            $datosDocumentalesAutocompletado
        );

    $cierreExistenteAutocompletado =
        array_key_exists(
            'cierre_documental',
            $datosDocumentalesAutocompletado
        );

    $persistenciaAcademicaAutocompletado =
        $datosDocumentalesAutocompletado[
            'persistencia_academica'
        ] ?? [];

    $persistenciaAcademicaAutocompletado =
        is_array($persistenciaAcademicaAutocompletado)
            ? $persistenciaAcademicaAutocompletado
            : [];

    $cierreDocumentalAutocompletado =
        $datosDocumentalesAutocompletado[
            'cierre_documental'
        ] ?? [];

    $cierreDocumentalAutocompletado =
        is_array($cierreDocumentalAutocompletado)
            ? $cierreDocumentalAutocompletado
            : [];

    /*
    |--------------------------------------------------------------------------
    | Asignaturas de la revisión documental
    |--------------------------------------------------------------------------
    */

    $esActaHistoricaAutocompletado =
        $propuesta['tipo_documento'] === 'acta_historica';

    $esSubsanacionAutocompletado =
        $propuesta['tipo_documento'] === 'acta_subsanacion';

    $esCertificadoAutocompletado =
        $propuesta['tipo_documento'] === 'certificado_historico';

    $revisionAutocompletado =
        $datosDocumentalesAutocompletado['revision']
        ?? null;

    $estructuraAsignaturasValidaAutocompletado =
        is_array($revisionAutocompletado);

    $asignaturasRevisadasAutocompletado = [];

    if (
        is_array($revisionAutocompletado)
        && array_key_exists(
            'subjects',
            $revisionAutocompletado
        )
    ) {

        $asignaturasRevisadasAutocompletado =
            $revisionAutocompletado['subjects'];

        $estructuraAsignaturasValidaAutocompletado =
            is_array($asignaturasRevisadasAutocompletado)
            && array_is_list(
                $asignaturasRevisadasAutocompletado
            )
            && count(
                $asignaturasRevisadasAutocompletado
            ) <= 3000;

    }

    if (!$estructuraAsignaturasValidaAutocompletado) {

        $asignaturasRevisadasAutocompletado = [];

    }

    $asignaturasAutocompletado =
        $propuesta['asignaturas'] ?? [];

    $estructuraPropuestaAsignaturasValidaAutocompletado =
        is_array($asignaturasAutocompletado)
        && array_is_list($asignaturasAutocompletado)
        && count($asignaturasAutocompletado) <= 3000;

    if (!$estructuraPropuestaAsignaturasValidaAutocompletado) {

        $asignaturasAutocompletado = [];

    }

    $estructuraAsignaturasValidaAutocompletado =
        $estructuraAsignaturasValidaAutocompletado
        && $estructuraPropuestaAsignaturasValidaAutocompletado
        && count($asignaturasRevisadasAutocompletado)
            === count($asignaturasAutocompletado);

    /*
    |--------------------------------------------------------------------------
    | Verificar correspondencia de las filas propuestas
    |--------------------------------------------------------------------------
    */

    if ($estructuraAsignaturasValidaAutocompletado) {

        foreach (
            $asignaturasAutocompletado
            as $indiceAsignatura => $filaAsignatura
        ) {

            if (
                !is_array($filaAsignatura)
                || ($filaAsignatura['indice'] ?? null)
                    !== $indiceAsignatura
                || !is_array(
                    $asignaturasRevisadasAutocompletado[
                        $indiceAsignatura
                    ] ?? null
                )
                || !is_array(
                    $filaAsignatura['datos_revisados'] ?? null
                )
                || !is_array(
                    $filaAsignatura['coincidencia'] ?? null
                )
                || !is_array(
                    $filaAsignatura['coincidencia']['candidatos']
                    ?? null
                )
                || !isset(
                    $estados[
                        $filaAsignatura['coincidencia']['estado']
                        ?? ''
                    ]
                )
            ) {

                $estructuraAsignaturasValidaAutocompletado =
                    false;

                break;

            }

        }

    }

    $totalAsignaturasAutocompletado =
        count($asignaturasRevisadasAutocompletado);

    $requiereConsultarAsignaturasAutocompletado =
        $totalAsignaturasAutocompletado > 0
        || $esSubsanacionAutocompletado;

    $puedeConsultarAsignaturasAutocompletado =
        $permisoVerDigitalizacionesAutocompletado
        && $permisoRevisarAutocompletado
        && $permisoVerEstudiantesAutocompletado
        && $permisoVerAsignaturasAutocompletado
        && $estructuraAsignaturasValidaAutocompletado;

    /*
    |--------------------------------------------------------------------------
    | Indicadores independientes de asignaturas
    |--------------------------------------------------------------------------
    */

    $indicadoresAsignaturasAutocompletado = [
        [
            'titulo' => 'Asignaturas revisadas',
            'valor' => $resumen['total_asignaturas'] ?? 0,
            'clase' => '',
        ],
        [
            'titulo' => 'Coincidencias exactas',
            'valor' => $resumen['asignaturas_exactas'] ?? 0,
            'clase' => 'ac-exacta',
        ],
        [
            'titulo' => 'Coincidencias probables',
            'valor' => $resumen['asignaturas_probables'] ?? 0,
            'clase' => 'ac-probable',
        ],
        [
            'titulo' => 'Coincidencias ambiguas',
            'valor' => $resumen['asignaturas_ambiguas'] ?? 0,
            'clase' => 'ac-ambigua',
        ],
        [
            'titulo' => 'Sin coincidencia',
            'valor' => $resumen['asignaturas_sin_coincidencia'] ?? 0,
            'clase' => 'ac-sin_coincidencia',
        ],
        [
            'titulo' => 'Referencias pendientes',
            'valor' => $resumen['asignaturas_sin_referencia'] ?? 0,
            'clase' => 'ac-estado-warning',
        ],
        [
            'titulo' => 'Resultados no válidos',
            'valor' => $resumen['asignaturas_resultado_invalido'] ?? 0,
            'clase' => 'ac-estado-warning',
        ],
    ];

    if ($esActaHistoricaAutocompletado) {

        $indicadoresAsignaturasAutocompletado[] = [
            'titulo' => 'Cursos desaprobados identificados',
            'valor' => $resumen['total_cursos_desaprobados'] ?? 0,
            'clase' => 'ac-estado-warning',
        ];

    }

    if ($esSubsanacionAutocompletado) {

        $indicadoresAsignaturasAutocompletado[] = [
            'titulo' => 'Subsanaciones revisadas',
            'valor' => $resumen['total_subsanaciones'] ?? 0,
            'clase' => '',
        ];

        $indicadoresAsignaturasAutocompletado[] = [
            'titulo' => 'Cursos de origen pendientes',
            'valor' => $resumen['total_cursos_origen_pendientes'] ?? 0,
            'clase' => 'ac-estado-warning',
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar condiciones de navegación académica
    |--------------------------------------------------------------------------
    */

    $asignaturasCompatiblesAutocompletado =
        $estructuraAsignaturasValidaAutocompletado
        && (
            !$requiereConsultarAsignaturasAutocompletado
            || $puedeConsultarAsignaturasAutocompletado
        );

    $asignaturasPendientesCorreccionAutocompletado =
        !$estructuraAsignaturasValidaAutocompletado
        || (
            $esSubsanacionAutocompletado
            && $totalAsignaturasAutocompletado === 0
        );

    if ($estructuraAsignaturasValidaAutocompletado) {

        foreach (
            $asignaturasAutocompletado
            as $filaAsignatura
        ) {

            if (
                ($filaAsignatura['referencia_valida'] ?? false)
                    !== true
                || ($filaAsignatura['resultado_valido'] ?? false)
                    !== true
                || !is_string(
                    $filaAsignatura['datos_revisados']['asignatura']
                    ?? null
                )
                || trim(
                    $filaAsignatura['datos_revisados']['asignatura']
                ) === ''
            ) {

                $asignaturasPendientesCorreccionAutocompletado =
                    true;

                break;

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento académico
    |--------------------------------------------------------------------------
    */

    $documentoAlmacenadoAutocompletado =
        $persistenciaExistenteAutocompletado
        && (
            $persistenciaAcademicaAutocompletado[
                'persistido'
            ] ?? false
        ) === true;

    /*
    |--------------------------------------------------------------------------
    | Cierre documental definitivo
    |--------------------------------------------------------------------------
    */

    $documentoCerradoAutocompletado =
        $documentoAlmacenadoAutocompletado
        && $cierreExistenteAutocompletado
        && $digitalizacion->estado_revision === 'validado'
        && (
            $cierreDocumentalAutocompletado[
                'cierre_definitivo'
            ] ?? false
        ) === true
        && (
            $cierreDocumentalAutocompletado[
                'integridad_verificada'
            ] ?? false
        ) === true
        && (
            $persistenciaAcademicaAutocompletado[
                'cierre_documental_pendiente'
            ] ?? null
        ) === false;

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento pendiente de cierre
    |--------------------------------------------------------------------------
    */

    $cierreDocumentalPendienteAutocompletado =
        $documentoAlmacenadoAutocompletado
        && !$documentoCerradoAutocompletado
        && !$cierreExistenteAutocompletado
        && $digitalizacion->estado_revision === 'en_revision'
        && (
            $persistenciaAcademicaAutocompletado[
                'cierre_documental_pendiente'
            ] ?? false
        ) === true;

    /*
    |--------------------------------------------------------------------------
    | Protección documental
    |--------------------------------------------------------------------------
    */

    $documentoProtegidoAutocompletado =
        $persistenciaExistenteAutocompletado
        || $cierreExistenteAutocompletado
        || $documentoAlmacenadoAutocompletado
        || $documentoCerradoAutocompletado
        || $digitalizacion->estado_revision === 'validado';

    $ocrEnCursoAutocompletado =
        $digitalizacion->estado_ocr === 'procesando'
        || \App\Models\ProcesamientoOcr::query()
            ->where('digitalizacion_id', $digitalizacion->id)
            ->where(function ($query) {
                $query->whereIn(
                    'estado',
                    \App\Models\ProcesamientoOcr::ESTADOS_ACTIVOS
                )->orWhere('bloqueo_activo', true);
            })
            ->exists();

    $soloLecturaAutocompletado =
        $documentoProtegidoAutocompletado
        || !$digitalizacion->activo
        || $ocrEnCursoAutocompletado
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

    $estadoDocumentalInconsistenteAutocompletado =
        $documentoProtegidoAutocompletado
        && !$documentoCerradoAutocompletado
        && !$cierreDocumentalPendienteAutocompletado;

    /*
    |--------------------------------------------------------------------------
    | Estado de revisión
    |--------------------------------------------------------------------------
    */

    $estadosRevisionAutocompletado = [

        'pendiente' => [
            'Pendiente',
            'ac-estado-warning',
        ],

        'en_revision' => [
            'En revisión',
            'ac-estado-info',
        ],

        'validado' => [
            'Validado',
            'ac-estado-success',
        ],

        'rechazado' => [
            'Rechazado',
            'ac-estado-danger',
        ],

    ];

    $estadoRevisionAutocompletado =
        $estadosRevisionAutocompletado[
            $digitalizacion->estado_revision
        ] ?? [
            'Desconocido',
            'ac-estado-neutral',
        ];

    /*
    |--------------------------------------------------------------------------
    | Estado OCR
    |--------------------------------------------------------------------------
    */

    $estadosOcrAutocompletado = [

        'pendiente' => [
            'Pendiente',
            'ac-estado-warning',
        ],

        'procesando' => [
            'Procesando',
            'ac-estado-info',
        ],

        'procesado' => [
            'Procesado',
            'ac-estado-success',
        ],

        'error' => [
            'Error',
            'ac-estado-danger',
        ],

    ];

    $estadoOcrAutocompletado =
        $estadosOcrAutocompletado[
            $digitalizacion->estado_ocr
        ] ?? [
            'Desconocido',
            'ac-estado-neutral',
        ];

    /*
    |--------------------------------------------------------------------------
    | Estado del almacenamiento académico
    |--------------------------------------------------------------------------
    */

    if ($documentoAlmacenadoAutocompletado) {

        $estadoAlmacenamientoAutocompletado = [
            'Almacenado',
            'ac-estado-success',
        ];

    } elseif ($estadoDocumentalInconsistenteAutocompletado) {

        $estadoAlmacenamientoAutocompletado = [
            'Requiere verificación',
            'ac-estado-danger',
        ];

    } else {

        $estadoAlmacenamientoAutocompletado = [
            'Pendiente de almacenamiento',
            'ac-estado-warning',
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Estado del cierre documental
    |--------------------------------------------------------------------------
    */

    if ($documentoCerradoAutocompletado) {

        $estadoCierreAutocompletado = [
            'Cierre definitivo',
            'ac-estado-success',
        ];

    } elseif ($cierreDocumentalPendienteAutocompletado) {

        $estadoCierreAutocompletado = [
            'Pendiente de cierre',
            'ac-estado-warning',
        ];

    } elseif ($estadoDocumentalInconsistenteAutocompletado) {

        $estadoCierreAutocompletado = [
            'Requiere verificación',
            'ac-estado-danger',
        ];

    } else {

        $estadoCierreAutocompletado = [
            'Pendiente de almacenamiento',
            'ac-estado-neutral',
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Estado documental general
    |--------------------------------------------------------------------------
    */

    if ($documentoCerradoAutocompletado) {

        $estadoDocumentalGeneralAutocompletado = [
            'Validado definitivamente',
            'ac-estado-success',
        ];

    } elseif ($estadoDocumentalInconsistenteAutocompletado) {

        $estadoDocumentalGeneralAutocompletado = [
            'Requiere verificación',
            'ac-estado-danger',
        ];

    } elseif ($cierreDocumentalPendienteAutocompletado) {

        $estadoDocumentalGeneralAutocompletado = [
            'Almacenado pendiente de cierre',
            'ac-estado-warning',
        ];

    } elseif ($digitalizacion->estado_revision === 'rechazado') {

        $estadoDocumentalGeneralAutocompletado = [
            'Revisión rechazada',
            'ac-estado-danger',
        ];

    } elseif ($digitalizacion->estado_revision === 'en_revision') {

        $estadoDocumentalGeneralAutocompletado = [
            'En revisión documental',
            'ac-estado-info',
        ];

    } else {

        $estadoDocumentalGeneralAutocompletado = [
            'Pendiente de revisión',
            'ac-estado-neutral',
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Tipo documental académico compatible
    |--------------------------------------------------------------------------
    */

    $tipoDocumentoCompatibleAutocompletado =
        array_key_exists(
            $propuesta['tipo_documento'],
            $tipos
        )
        && $propuesta['tipo_documento']
            === $digitalizacion->tipo_documento;

    /*
    |--------------------------------------------------------------------------
    | Permisos de navegación
    |--------------------------------------------------------------------------
    */

    $puedeConsultarEstadoOcrAutocompletado =
        $permisoVerDigitalizacionesAutocompletado;

    $puedeConsultarRevisionAutocompletado =
        $permisoVerDigitalizacionesAutocompletado
        && $permisoRevisarAutocompletado;

    $puedeEditarRevisionAutocompletado =
        $puedeConsultarRevisionAutocompletado
        && !$soloLecturaAutocompletado
        && $digitalizacion->estado_ocr === 'procesado'
        && $digitalizacion->estado_revision === 'en_revision';

    /*
    |--------------------------------------------------------------------------
    | Actualización de coincidencias
    |--------------------------------------------------------------------------
    */

    $puedeActualizarCoincidenciasAutocompletado =
        $puedeEditarRevisionAutocompletado
        && $tipoDocumentoCompatibleAutocompletado
        && $permisoVerEstudiantesAutocompletado
        && $asignaturasCompatiblesAutocompletado;

    /*
    |--------------------------------------------------------------------------
    | Confirmación académica preliminar
    |--------------------------------------------------------------------------
    */

    $puedeConfirmar =
        !$soloLecturaAutocompletado
        && !$estadoDocumentalInconsistenteAutocompletado
        && $digitalizacion->activo
        && $digitalizacion->estado_ocr === 'procesado'
        && $digitalizacion->estado_revision === 'en_revision'
        && $tipoDocumentoCompatibleAutocompletado
        && $permisoVerDigitalizacionesAutocompletado
        && $permisoRevisarAutocompletado
        && $permisoVerEstudiantesAutocompletado
        && $asignaturasCompatiblesAutocompletado
        && !$asignaturasPendientesCorreccionAutocompletado;

    /*
    |--------------------------------------------------------------------------
    | Consulta de información almacenada
    |--------------------------------------------------------------------------
    */

    $puedeConsultarConfirmacionAutocompletado =
        $permisoVerDigitalizacionesAutocompletado
        && $permisoRevisarAutocompletado
        && $permisoVerEstudiantesAutocompletado
        && $tipoDocumentoCompatibleAutocompletado
        && $digitalizacion->estado_ocr === 'procesado'
        && !$estadoDocumentalInconsistenteAutocompletado
        && (
            $documentoAlmacenadoAutocompletado
            || $documentoCerradoAutocompletado
        );

    /*
    |--------------------------------------------------------------------------
    | Acceso al cierre documental
    |--------------------------------------------------------------------------
    |
    | Este indicador únicamente autoriza la navegación hacia
    | la pantalla de confirmación académica.
    |
    | El cierre definitivo debe ser autorizado y validado
    | nuevamente por el controlador y el servicio.
    |
    */

    $puedeAccederCierreAutocompletado =
        $puedeConsultarConfirmacionAutocompletado
        && $cierreDocumentalPendienteAutocompletado
        && $digitalizacion->activo
        && !$ocrEnCursoAutocompletado;

    /*
    |--------------------------------------------------------------------------
    | Datos de trazabilidad
    |--------------------------------------------------------------------------
    */

    $fechaAlmacenamientoAutocompletado =
        $persistenciaAcademicaAutocompletado[
            'almacenado_en'
        ] ?? null;

    $fechaCierreAutocompletado =
        $cierreDocumentalAutocompletado[
            'cerrado_en'
        ] ?? null;

@endphp
{{-- ==========================================================
     ENCABEZADO
========================================================== --}}

<div class="page-header">

    <div>

        <h2>Autocompletado académico</h2>

        <p>
            Identificación de coincidencias entre la información
            documental revisada y los registros académicos de SIGLAC.
        </p>

    </div>

    <div class="ac-actions">

        @if ($puedeConsultarRevisionAutocompletado)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.revision',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >

                @if ($soloLecturaAutocompletado)

                    Consultar revisión

                @else

                    Volver a revisión

                @endif

            </a>

        @endif

        @if ($puedeConsultarEstadoOcrAutocompletado)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.estado',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >

                @if ($soloLecturaAutocompletado)

                    Consultar estado OCR

                @else

                    Gestión OCR

                @endif

            </a>

        @endif

    </div>

</div>

{{-- ==========================================================
     ERRORES DE VALIDACIÓN
========================================================== --}}

@if ($errors->any())

    <div class="ac-danger">

        <strong>
            Se encontraron observaciones.
        </strong>

        <ul>

            @foreach ($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    </div>

@endif

{{-- ==========================================================
     ESTADO Y PROTECCIÓN DOCUMENTAL
========================================================== --}}

@if ($estadoDocumentalInconsistenteAutocompletado)

    <div class="ac-danger" role="alert">

        <strong>
            Estado documental pendiente de verificación.
        </strong>

        Se ha identificado información de almacenamiento,
        cierre o validación documental que requiere
        comprobación adicional.

        Por seguridad, las acciones de modificación,
        actualización de coincidencias y nueva confirmación
        académica permanecen restringidas.

        No debe ejecutarse nuevamente el almacenamiento
        hasta verificar la integridad del documento.

    </div>

@elseif ($documentoCerradoAutocompletado)

    <div class="ac-success">

        <strong>
            Documento validado definitivamente.
        </strong>

        El documento registra un almacenamiento académico
        y un cierre documental definitivo.

        Esta pantalla se encuentra en modo de consulta.

        Las coincidencias mostradas no sustituyen los
        registros académicos almacenados ni constituyen
        una nueva autorización de modificación.

    </div>

@elseif ($cierreDocumentalPendienteAutocompletado)

    <div class="ac-warning">

        <strong>
            Documento almacenado pendiente de cierre.
        </strong>

        La información académica ya fue almacenada.

        Los datos revisados y las decisiones académicas
        permanecen protegidos contra modificaciones.

        El siguiente paso es consultar el almacenamiento
        y, cuando corresponda, realizar el cierre documental
        mediante la confirmación académica.

    </div>

@elseif (!$digitalizacion->activo)

    <div class="ac-warning">

        <strong>
            Documento inactivo.
        </strong>

        La información se encuentra disponible únicamente
        para consulta.

        Las operaciones de modificación y confirmación
        académica permanecen restringidas.

    </div>

@elseif ($ocrEnCursoAutocompletado)

    <div class="ac-warning">

        <strong>
            Procesamiento OCR en curso.
        </strong>

        Existe un procesamiento documental activo.

        Las acciones de modificación y confirmación
        permanecen restringidas hasta que finalice
        el procesamiento correspondiente.

    </div>

@elseif ($digitalizacion->estado_revision === 'rechazado')

    <div class="ac-warning">

        <strong>
            Revisión documental rechazada.
        </strong>

        No se encuentra disponible la confirmación académica
        para este estado documental.

    </div>

@else

    <div class="ac-info">

        <strong>
            Propuesta de autocompletado académico.
        </strong>

        La información presentada procede de la última
        revisión documental guardada.

        Las coincidencias son propuestas de vinculación
        y no constituyen registros académicos definitivos.

    </div>

@endif

{{-- ==========================================================
     AVISO DE PROTECCIÓN
========================================================== --}}

@if ($documentoProtegidoAutocompletado)

    <div class="ac-protected">

        <strong>
            Documento protegido — Solo lectura
        </strong>

        Las siguientes operaciones no se encuentran
        disponibles desde esta interfaz:

        <ul>

            <li>
                Modificar los datos de revisión documental.
            </li>

            <li>
                Actualizar las propuestas de coincidencias.
            </li>

            <li>
                Ejecutar una nueva confirmación preliminar.
            </li>

            <li>
                Repetir el almacenamiento académico.
            </li>

            @if ($documentoCerradoAutocompletado)

                <li>
                    Ejecutar nuevamente el cierre documental.
                </li>

            @endif

        </ul>

        @if ($cierreDocumentalPendienteAutocompletado)

            <p>

                El cierre documental pendiente constituye
                una operación independiente y requiere
                autorización expresa.

            </p>

        @endif

    </div>

@endif

{{-- ==========================================================
     INFORMACIÓN DEL DOCUMENTO
========================================================== --}}

<div class="card ac-section">

    <h3>1. Información del documento</h3>

    <div class="ac-grid">

        <div class="ac-field">

            <span class="ac-label">
                Archivo original
            </span>

            <div class="ac-value">
                {{ $digitalizacion->nombre_original }}
            </div>

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Tipo de documento
            </span>

            <div class="ac-value">

                {{ $tipos[$propuesta['tipo_documento']]
                    ?? $propuesta['tipo_documento'] }}

            </div>

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Estado OCR
            </span>

            <span class="ac-badge {{ $estadoOcrAutocompletado[1] }}">

                {{ $estadoOcrAutocompletado[0] }}

            </span>

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Estado de revisión
            </span>

            <span class="ac-badge {{ $estadoRevisionAutocompletado[1] }}">

                {{ $estadoRevisionAutocompletado[0] }}

            </span>

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Versión de revisión
            </span>

            <div class="ac-muted">

                {{ $propuesta['revision_version'] }}

            </div>

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Estado administrativo
            </span>

            @if ($digitalizacion->activo)

                <span class="ac-badge ac-estado-success">

                    Activo

                </span>

            @else

                <span class="ac-badge ac-estado-danger">

                    Inactivo

                </span>

            @endif

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Almacenamiento académico
            </span>

            <span class="ac-badge {{ $estadoAlmacenamientoAutocompletado[1] }}">

                {{ $estadoAlmacenamientoAutocompletado[0] }}

            </span>

            @if (
                $documentoAlmacenadoAutocompletado
                && is_string($fechaAlmacenamientoAutocompletado)
                && trim($fechaAlmacenamientoAutocompletado) !== ''
            )

                <p class="ac-muted">

                    Fecha:

                    {{ $fechaAlmacenamientoAutocompletado }}

                </p>

            @endif

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Cierre documental
            </span>

            <span class="ac-badge {{ $estadoCierreAutocompletado[1] }}">

                {{ $estadoCierreAutocompletado[0] }}

            </span>

            @if (
                $documentoCerradoAutocompletado
                && is_string($fechaCierreAutocompletado)
                && trim($fechaCierreAutocompletado) !== ''
            )

                <p class="ac-muted">

                    Fecha:

                    {{ $fechaCierreAutocompletado }}

                </p>

            @endif

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Estado documental general
            </span>

            <span class="ac-badge {{ $estadoDocumentalGeneralAutocompletado[1] }}">

                {{ $estadoDocumentalGeneralAutocompletado[0] }}

            </span>

        </div>

        <div class="ac-field">

            <span class="ac-label">
                Protección documental
            </span>

            @if ($documentoProtegidoAutocompletado)

                <span class="ac-badge ac-estado-neutral">

                    Documento protegido

                </span>

                <p class="ac-muted">

                    Solo lectura de información documental
                    y académica.

                </p>

            @elseif ($soloLecturaAutocompletado)

                <span class="ac-badge ac-estado-warning">

                    Operaciones restringidas

                </span>

            @else

                <span class="ac-badge ac-estado-info">

                    Flujo documental disponible

                </span>

                <p class="ac-muted">

                    Sujeto a permisos y validaciones.

                </p>

            @endif

        </div>

    </div>

</div>

{{-- ==========================================================
     ALCANCE DE LAS COINCIDENCIAS
========================================================== --}}

@if ($documentoProtegidoAutocompletado)

    <div class="ac-info">

        <strong>
            Alcance de la información mostrada.
        </strong>

        Los resultados de coincidencias presentados en esta
        pantalla tienen carácter informativo.

        Los catálogos y registros académicos pueden haber
        cambiado desde el almacenamiento original.

        Por tanto, estas coincidencias no deben interpretarse
        como una nueva selección de estudiantes, instituciones
        educativas, grados, periodos académicos o asignaturas.

        La información efectivamente almacenada debe consultarse
        mediante la pantalla de confirmación académica,
        cuando se encuentre disponible.

    </div>

@endif

{{-- ==========================================================
     RESUMEN
========================================================== --}}

<div class="card ac-section">

    <h3>2. Resumen de coincidencias de estudiantes</h3>

    @if ($documentoProtegidoAutocompletado)

        <p class="ac-muted">

            Indicadores de coincidencias de carácter informativo.

            No representan necesariamente los totales
            de registros académicos almacenados.

        </p>

    @endif

    <div class="ac-grid">

        @foreach ($indicadores as $indicador)

            <div class="ac-stat {{ $indicador['clase'] }}">

                <strong>
                    {{ $indicador['valor'] }}
                </strong>

                <span>
                    {{ $indicador['titulo'] }}
                </span>

            </div>

        @endforeach

    </div>

</div>

{{-- ==========================================================
     ADVERTENCIAS
========================================================== --}}

@if (!empty($propuesta['advertencias']))

    <div class="ac-warning">

        <strong>
            Advertencias de integridad:
            {{ count($propuesta['advertencias']) }}
        </strong>

        @if ($documentoProtegidoAutocompletado)

            <p>

                Estas advertencias corresponden a la propuesta
                de coincidencias mostrada.

                No autorizan modificaciones sobre información
                académica previamente almacenada.

            </p>

        @endif

        <ul>

            @foreach ($propuesta['advertencias'] as $advertencia)

                <li>{{ $advertencia }}</li>

            @endforeach

        </ul>

    </div>

@endif

{{-- ==========================================================
     VERIFICACIÓN DE ASIGNATURAS REVISADAS
========================================================== --}}

@if (!$estructuraAsignaturasValidaAutocompletado)

    <div class="ac-danger" role="alert">

        <strong>

            Estructura de asignaturas pendiente de verificación.

        </strong>

        La información de las asignaturas revisadas no coincide
        con la estructura esperada de la propuesta académica.

        Por seguridad, no se permite continuar con una nueva
        confirmación académica hasta verificar la revisión
        documental.

        @if ($puedeEditarRevisionAutocompletado)

            <p>

                Regrese a la revisión documental, compruebe
                las asignaturas y guarde nuevamente los datos.

            </p>

        @endif

    </div>

@elseif (
    $requiereConsultarAsignaturasAutocompletado
    && !$puedeConsultarAsignaturasAutocompletado
)

    <div class="ac-warning" role="alert">

        <strong>

            Consulta de asignaturas restringida.

        </strong>

        No dispone de los permisos necesarios para consultar
        las coincidencias de asignaturas académicas.

        La confirmación académica permanece restringida
        mientras no se cumplan las condiciones de autorización.

    </div>

@elseif (
    $asignaturasPendientesCorreccionAutocompletado
    && !$documentoProtegidoAutocompletado
)

    <div class="ac-warning" role="alert">

        <strong>

            Asignaturas pendientes de corrección documental.

        </strong>

        Existen datos de asignaturas que deben completarse
        o corregirse antes de continuar con la confirmación
        académica.

        @if (
            $esSubsanacionAutocompletado
            && $totalAsignaturasAutocompletado === 0
        )

            <p>

                El acta de subsanación debe contener al menos
                una asignatura revisada.

            </p>

        @else

            <p>

                Verifique los nombres de las asignaturas,
                las referencias de estudiantes o periodos
                académicos y los resultados revisados.

            </p>

        @endif

        @if ($puedeEditarRevisionAutocompletado)

            <div class="ac-actions">

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.revision',
                        $digitalizacion
                    ) }}"
                    class="btn btn-secondary"
                >

                    Corregir revisión documental

                </a>

            </div>

        @endif

    </div>

@endif

{{-- ==========================================================
     DATOS REVISADOS
========================================================== --}}

<div class="card ac-section">

    <h3>3. Información académica revisada</h3>

    @if ($soloLecturaAutocompletado)

        <p class="ac-muted">

            Información disponible únicamente para consulta.

        </p>

    @endif

    <div class="ac-grid">

        @forelse ($propuesta['campos_revisados'] as $campo => $valor)

            <div class="ac-field">

                <span class="ac-label">

                    {{ $etiquetas[$campo]
                        ?? ucfirst(str_replace('_', ' ', $campo)) }}

                </span>

                <div class="ac-value">

                    @if (
                        is_scalar($valor)
                        && trim((string) $valor) !== ''
                    )

                        {{ $valor }}

                    @else

                        <span class="ac-muted">

                            No registrado

                        </span>

                    @endif

                </div>

            </div>

        @empty

            <p class="ac-muted">

                No existen campos revisados.

            </p>

        @endforelse

    </div>

</div>

{{-- ==========================================================
     COINCIDENCIAS DE CATÁLOGOS
========================================================== --}}

<div class="card ac-section">

    <h3>4. Coincidencias de catálogos académicos</h3>

    @if ($documentoProtegidoAutocompletado)

        <p class="ac-muted">

            Los candidatos mostrados son referenciales.

            No constituyen una nueva selección académica.

        </p>

    @endif

    <div class="ac-grid">

        @foreach ($catalogos as $clave => $titulo)

            @php

                $resultado = $propuesta[$clave] ?? null;

            @endphp

            @if ($resultado !== null)

                <div class="ac-field">

                    <span class="ac-label">

                        {{ $titulo }}

                    </span>

                    <span class="ac-badge ac-{{ $resultado['estado'] }}">

                        {{ $estados[$resultado['estado']]
                            ?? $resultado['estado'] }}

                    </span>

                    <p class="ac-muted">

                        {{ $resultado['mensaje'] }}

                    </p>

                    @foreach ($resultado['candidatos'] as $candidato)

                        <div class="ac-candidato">

                            <strong>

                                {{ $candidato['nombre'] ?? 'Sin nombre' }}

                            </strong>

                            <div>

                                ID: {{ $candidato['id'] }}

                            </div>

                            @if (isset($candidato['codigo_modular']))

                                <div>

                                    Código modular:

                                    {{ $candidato['codigo_modular'] }}

                                </div>

                            @endif

                            @if (isset($candidato['orden']))

                                <div>

                                    Orden: {{ $candidato['orden'] }}

                                </div>

                            @endif

                            @if (!$candidato['activo'])

                                <div class="ac-inactivo">

                                    Registro inactivo

                                </div>

                            @elseif (
                                $resultado['seleccionado_id']
                                === $candidato['id']
                            )

                                <div class="ac-muted">

                                    @if ($documentoProtegidoAutocompletado)

                                        Coincidencia automática referencial

                                    @else

                                        Identificado automáticamente

                                    @endif

                                </div>

                            @else

                                <div class="ac-muted">

                                    @if ($soloLecturaAutocompletado)

                                        Candidato de consulta

                                    @else

                                        Pendiente de confirmación

                                    @endif

                                </div>

                            @endif

                        </div>

                    @endforeach

                    @if ($resultado['candidatos_truncados'])

                        <p class="ac-muted">

                            Existen candidatos adicionales
                            no mostrados.

                        </p>

                    @endif

                </div>

            @endif

        @endforeach

    </div>

</div>

{{-- ==========================================================
     ESTUDIANTES
========================================================== --}}

<div class="card ac-section">

    <h3>5. Coincidencias de estudiantes</h3>

    @if ($documentoProtegidoAutocompletado)

        <p class="ac-muted">

            Las coincidencias presentadas son informativas.

            La identificación automática de un candidato
            no acredita por sí sola que dicho estudiante
            corresponda al registro finalmente almacenado.

        </p>

    @endif

    <div class="ac-table-wrap">

        <table class="ac-table">

            <thead>

                <tr>

                    <th>N.°</th>

                    <th>Identidad revisada</th>

                    <th>DNI</th>

                    <th>Código de estudiante</th>

                    <th>Coincidencia</th>

                    <th>Registros encontrados</th>

                </tr>

            </thead>

            <tbody>

                @forelse ($propuesta['estudiantes'] as $fila)

                    @php

                        $estudiante = $fila['datos_revisados'];

                        $coincidencia = $fila['coincidencia'];

                        $nombre = trim(implode(' ', [

                            $estudiante['apellido_paterno'] ?? '',

                            $estudiante['apellido_materno'] ?? '',

                            $estudiante['nombres'] ?? '',

                        ]));

                        if ($nombre === '') {

                            $nombre = $estudiante['nombre_completo']
                                ?? 'No identificado';

                        }

                    @endphp

                    <tr>

                        <td>

                            {{ $loop->iteration }}

                        </td>

                        <td>

                            <strong>{{ $nombre }}</strong>

                            @if (
                                !empty($estudiante['nombre_completo'])
                                && $estudiante['nombre_completo'] !== $nombre
                            )

                                <div class="ac-muted">

                                    Nombre completo revisado:

                                    {{ $estudiante['nombre_completo'] }}

                                </div>

                            @endif

                        </td>

                        <td>

                            {{ $estudiante['dni'] ?? 'No registrado' }}

                        </td>

                        <td>

                            {{ $estudiante['codigo_estudiante'] ?? '—' }}

                        </td>

                        <td>

                            <span class="ac-badge ac-{{ $coincidencia['estado'] }}">

                                {{ $estados[$coincidencia['estado']]
                                    ?? $coincidencia['estado'] }}

                            </span>

                            <p class="ac-muted">

                                {{ $coincidencia['mensaje'] }}

                            </p>

                        </td>

                        <td>

                            @if (empty($coincidencia['candidatos']))

                                <span class="ac-muted">

                                    Sin registros encontrados

                                </span>

                            @else

                                <details
                                    class="ac-details"
                                    @if ($coincidencia['estado'] === 'exacta')
                                        open
                                    @endif
                                >

                                    <summary>

                                        {{ $coincidencia['cantidad_candidatos'] }}

                                        candidato(s)

                                    </summary>

                                    @foreach ($coincidencia['candidatos'] as $candidato)

                                        <div class="ac-candidato">

                                            <strong>

                                                {{ $candidato['apellido_paterno'] }}

                                                {{ $candidato['apellido_materno'] }}

                                                {{ $candidato['nombres'] }}

                                            </strong>

                                            <div>

                                                {{ $candidato['tipo_documento']
                                                    ?? 'Documento' }}:

                                                {{ $candidato['numero_documento']
                                                    ?? 'No registrado' }}

                                            </div>

                                            <div>

                                                ID: {{ $candidato['id'] }}

                                            </div>

                                            @if (!$candidato['activo'])

                                                <div class="ac-inactivo">

                                                    Registro inactivo

                                                </div>

                                            @elseif (
                                                $coincidencia['seleccionado_id']
                                                === $candidato['id']
                                            )

                                                <div class="ac-muted">

                                                    @if ($documentoProtegidoAutocompletado)

                                                        Coincidencia automática referencial

                                                    @else

                                                        Identificado automáticamente

                                                    @endif

                                                </div>

                                            @else

                                                <div class="ac-muted">

                                                    @if ($soloLecturaAutocompletado)

                                                        Candidato de consulta

                                                    @else

                                                        Pendiente de confirmación

                                                    @endif

                                                </div>

                                            @endif

                                        </div>

                                    @endforeach

                                    @if ($coincidencia['candidatos_truncados'])

                                        <p class="ac-muted">

                                            Existen candidatos adicionales.

                                        </p>

                                    @endif

                                </details>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6" class="ac-empty">

                            No existen estudiantes en la revisión guardada.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

{{-- ==========================================================
     PERIODOS ACADÉMICOS
========================================================== --}}

@if ($propuesta['tipo_documento'] === 'certificado_historico')

    <div class="card ac-section">

        <h3>6. Periodos académicos del certificado</h3>

        @if ($documentoProtegidoAutocompletado)

            <p class="ac-muted">

                Los periodos y candidatos mostrados corresponden
                a la propuesta de autocompletado.

                Los periodos efectivamente almacenados deben
                consultarse en la información académica
                persistida.

            </p>

        @endif

        <div class="ac-table-wrap">

            <table class="ac-table">

                <thead>

                    <tr>

                        <th>N.°</th>

                        <th>Grado revisado</th>

                        <th>Año académico</th>

                        <th>Coincidencia</th>

                        <th>Grados encontrados</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($propuesta['periodos_academicos'] as $periodo)

                        @php

                            $grado = $periodo['grado'];

                        @endphp

                        <tr>

                            <td>

                                {{ $loop->iteration }}

                            </td>

                            <td>

                                {{ $periodo['grado_revisado'] ?? '—' }}

                            </td>

                            <td>

                                {{ $periodo['anio_revisado'] ?? '—' }}

                            </td>

                            <td>

                                <span class="ac-badge ac-{{ $grado['estado'] }}">

                                    {{ $estados[$grado['estado']]
                                        ?? $grado['estado'] }}

                                </span>

                                <p class="ac-muted">

                                    {{ $grado['mensaje'] }}

                                </p>

                            </td>

                            <td>

                                @forelse ($grado['candidatos'] as $candidato)

                                    <div class="ac-candidato">

                                        <strong>

                                            {{ $candidato['nombre'] }}

                                        </strong>

                                        <div>

                                            ID: {{ $candidato['id'] }}

                                        </div>

                                        @if (!$candidato['activo'])

                                            <div class="ac-inactivo">

                                                Registro inactivo

                                            </div>

                                        @elseif ($documentoProtegidoAutocompletado)

                                            <div class="ac-muted">

                                                Candidato referencial

                                            </div>

                                        @endif

                                    </div>

                                @empty

                                    <span class="ac-muted">

                                        Sin coincidencias

                                    </span>

                                @endforelse

                                @if ($grado['candidatos_truncados'])

                                    <p class="ac-muted">

                                        Existen candidatos adicionales.

                                    </p>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="ac-empty">

                                No existen periodos académicos
                                en la revisión guardada.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

@endif
{{-- ==========================================================
     ASIGNATURAS Y RESULTADOS ACADÉMICOS
========================================================== --}}

@if ($puedeConsultarAsignaturasAutocompletado)

    <div class="card ac-section">

        <h3>7. Asignaturas y resultados académicos</h3>

        @if ($documentoProtegidoAutocompletado)

            <div class="ac-info">

                <strong>

                    Información académica referencial.

                </strong>

                Las asignaturas y resultados mostrados
                corresponden a la propuesta de autocompletado.

                Los registros académicos efectivamente
                almacenados deben consultarse mediante
                la pantalla de confirmación académica.

            </div>

        @else

            <div class="ac-info">

                <strong>

                    Propuesta de coincidencias de asignaturas.

                </strong>

                Las asignaturas presentadas proceden de la
                revisión documental guardada.

                Las coincidencias identificadas deberán
                verificarse durante la confirmación académica.

                Ninguna asignatura se registra automáticamente
                desde esta pantalla.

            </div>

        @endif

        {{-- RESUMEN DE ASIGNATURAS --}}

        <div class="ac-grid">

            @foreach (
                $indicadoresAsignaturasAutocompletado
                as $indicadorAsignatura
            )

                <div class="ac-stat {{ $indicadorAsignatura['clase'] }}">

                    <strong>

                        {{ $indicadorAsignatura['valor'] }}

                    </strong>

                    <span>

                        {{ $indicadorAsignatura['titulo'] }}

                    </span>

                </div>

            @endforeach

        </div>

        {{-- ALCANCE DE LOS RESULTADOS ACADÉMICOS --}}

        <p class="ac-muted">

            Las calificaciones y resultados corresponden
            a la información documental revisada.

            No se deduce automáticamente una condición
            de aprobación o desaprobación a partir
            de una calificación numérica.

        </p>

        {{-- CURSOS DESAPROBADOS --}}

        @if (
            $esActaHistoricaAutocompletado
            && ($resumen['total_cursos_desaprobados'] ?? 0) > 0
        )

            <div class="ac-warning">

                <strong>

                    Cursos desaprobados identificados.

                </strong>

                Se han identificado

                {{ $resumen['total_cursos_desaprobados'] }}

                asignatura(s) con resultado explícito
                de desaprobación.

                Su registro como curso desaprobado estará
                sujeto a la confirmación académica,
                los permisos correspondientes y las
                validaciones de almacenamiento.

                La identificación presentada no constituye
                un registro definitivo de cursos desaprobados.

            </div>

        @endif

        {{-- SUBSANACIONES --}}

        @if ($esSubsanacionAutocompletado)

            <div class="ac-warning">

                <strong>

                    Vinculación de subsanaciones.

                </strong>

                Cada asignatura de subsanación deberá
                vincularse expresamente con el curso
                desaprobado que le dio origen.

                La coincidencia del nombre de una asignatura
                no acredita por sí sola la correspondencia
                con un curso desaprobado.

                La selección del curso de origen deberá
                realizarse durante la confirmación académica.

                No se establecerán vínculos automáticos
                con cursos desaprobados desde esta pantalla.

            </div>

        @endif

        {{-- CERTIFICADOS HISTÓRICOS --}}

        @if ($esCertificadoAutocompletado)

            <div class="ac-info">

                <strong>

                    Asignaturas por periodo académico.

                </strong>

                Cada asignatura deberá corresponder
                a uno de los periodos académicos
                identificados en el certificado.

                Los resultados y calificaciones revisados
                no generan automáticamente registros
                de cursos desaprobados o subsanaciones.

            </div>

        @endif

        {{-- TABLA DE ASIGNATURAS --}}

        <div class="ac-table-wrap">

            <table class="ac-table">

                <thead>

                    <tr>

                        <th>N.°</th>

                        @if ($esCertificadoAutocompletado)

                            <th>Periodo académico</th>

                        @else

                            <th>Estudiante revisado</th>

                        @endif

                        <th>Asignatura revisada</th>

                        <th>Calificación</th>

                        <th>Resultado académico</th>

                        <th>Observación</th>

                        <th>Coincidencia</th>

                        <th>Asignaturas encontradas</th>

                        <th>Verificación académica</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse (
                        $asignaturasAutocompletado
                        as $filaAsignatura
                    )

                        @php

                            $datosAsignatura =
                                $filaAsignatura['datos_revisados'];

                            $coincidenciaAsignatura =
                                $filaAsignatura['coincidencia'];

                            $indiceAsignatura =
                                $filaAsignatura['indice'];

                            $referenciaValidaAsignatura =
                                (
                                    $filaAsignatura[
                                        'referencia_valida'
                                    ] ?? false
                                ) === true;

                            $resultadoValidoAsignatura =
                                (
                                    $filaAsignatura[
                                        'resultado_valido'
                                    ] ?? false
                                ) === true;

                            $referenciaEstudianteAsignatura =
                                $filaAsignatura[
                                    'referencia_estudiante'
                                ] ?? [];

                            $referenciaEstudianteAsignatura =
                                is_array(
                                    $referenciaEstudianteAsignatura
                                )
                                    ? $referenciaEstudianteAsignatura
                                    : [];

                            $referenciaPeriodoAsignatura =
                                $filaAsignatura[
                                    'referencia_periodo'
                                ] ?? [];

                            $referenciaPeriodoAsignatura =
                                is_array(
                                    $referenciaPeriodoAsignatura
                                )
                                    ? $referenciaPeriodoAsignatura
                                    : [];

                            $indiceEstudianteAsignatura =
                                $datosAsignatura[
                                    'estudiante_indice'
                                ] ?? null;

                            $indicePeriodoAsignatura =
                                $datosAsignatura[
                                    'periodo_indice'
                                ] ?? null;

                            $apellidosEstudianteAsignatura =
                                trim(
                                    (string) (
                                        $referenciaEstudianteAsignatura[
                                            'apellidos'
                                        ] ?? ''
                                    )
                                );

                            if (
                                $apellidosEstudianteAsignatura
                                === ''
                            ) {

                                $apellidosEstudianteAsignatura =
                                    trim(implode(' ', [

                                        $referenciaEstudianteAsignatura[
                                            'apellido_paterno'
                                        ] ?? '',

                                        $referenciaEstudianteAsignatura[
                                            'apellido_materno'
                                        ] ?? '',

                                    ]));

                            }

                            $nombreEstudianteAsignatura =
                                trim(implode(' ', [

                                    $apellidosEstudianteAsignatura,

                                    $referenciaEstudianteAsignatura[
                                        'nombres'
                                    ] ?? '',

                                ]));

                            if (
                                $nombreEstudianteAsignatura
                                === ''
                            ) {

                                $nombreEstudianteAsignatura =
                                    $referenciaEstudianteAsignatura[
                                        'nombre_completo'
                                    ] ?? 'No identificado';

                            }

                            $nombreAsignaturaRevisada =
                                $datosAsignatura['asignatura']
                                ?? null;

                            $calificacionAsignatura =
                                $datosAsignatura['calificacion']
                                ?? null;

                            $resultadoAcademicoAsignatura =
                                $datosAsignatura['resultado']
                                ?? null;

                            $observacionAsignatura =
                                $datosAsignatura['observacion']
                                ?? null;

                            $esCursoDesaprobadoAsignatura =
                                (
                                    $filaAsignatura[
                                        'es_curso_desaprobado'
                                    ] ?? false
                                ) === true;

                            $esSubsanacionAsignatura =
                                (
                                    $filaAsignatura[
                                        'es_subsanacion'
                                    ] ?? false
                                ) === true;

                            $requiereCursoOrigenAsignatura =
                                (
                                    $filaAsignatura[
                                        'requiere_vinculo_curso_desaprobado'
                                    ] ?? false
                                ) === true;

                            $estadoCoincidenciaAsignatura =
                                $coincidenciaAsignatura['estado'];

                            $claseResultadoAsignatura =
                                is_string(
                                    $resultadoAcademicoAsignatura
                                )
                                    ? (
                                        $clasesResultadosAcademicos[
                                            $resultadoAcademicoAsignatura
                                        ] ?? 'ac-estado-neutral'
                                    )
                                    : 'ac-estado-neutral';

                        @endphp

                        <tr>

                            {{-- NÚMERO DE FILA --}}

                            <td>

                                {{ $indiceAsignatura + 1 }}

                            </td>

                            {{-- REFERENCIA ACADÉMICA --}}

                            <td>

                                @if (!$referenciaValidaAsignatura)

                                    <span class="ac-badge ac-estado-danger">

                                        Referencia no válida

                                    </span>

                                    <p class="ac-muted">

                                        Requiere corrección
                                        documental.

                                    </p>

                                @elseif ($esCertificadoAutocompletado)

                                    @if (
                                        is_int(
                                            $indicePeriodoAsignatura
                                        )
                                    )

                                        <strong>

                                            Periodo N.°

                                            {{ $indicePeriodoAsignatura + 1 }}

                                        </strong>

                                    @endif

                                    <div>

                                        Grado:

                                        {{
                                            $referenciaPeriodoAsignatura[
                                                'grado'
                                            ]
                                            ?? $referenciaPeriodoAsignatura[
                                                'grado_revisado'
                                            ]
                                            ?? 'No registrado'
                                        }}

                                    </div>

                                    <div>

                                        Año:

                                        {{
                                            $referenciaPeriodoAsignatura[
                                                'anio'
                                            ]
                                            ?? $referenciaPeriodoAsignatura[
                                                'anio_revisado'
                                            ]
                                            ?? 'No registrado'
                                        }}

                                    </div>

                                @else

                                    @if (
                                        is_int(
                                            $indiceEstudianteAsignatura
                                        )
                                    )

                                        <div class="ac-muted">

                                            Estudiante N.°

                                            {{ $indiceEstudianteAsignatura + 1 }}

                                        </div>

                                    @endif

                                    <strong>

                                        {{ $nombreEstudianteAsignatura }}

                                    </strong>

                                    @if (
                                        !empty(
                                            $referenciaEstudianteAsignatura[
                                                'dni'
                                            ]
                                        )
                                    )

                                        <div class="ac-muted">

                                            DNI:

                                            {{
                                                $referenciaEstudianteAsignatura[
                                                    'dni'
                                                ]
                                            }}

                                        </div>

                                    @endif

                                @endif

                            </td>

                            {{-- ASIGNATURA REVISADA --}}

                            <td>

                                @if (
                                    is_string(
                                        $nombreAsignaturaRevisada
                                    )
                                    && trim(
                                        $nombreAsignaturaRevisada
                                    ) !== ''
                                )

                                    <strong>

                                        {{ $nombreAsignaturaRevisada }}

                                    </strong>

                                @else

                                    <span class="ac-badge ac-estado-danger">

                                        Sin asignatura

                                    </span>

                                @endif

                            </td>

                            {{-- CALIFICACIÓN --}}

                            <td>

                                @if (
                                    is_scalar(
                                        $calificacionAsignatura
                                    )
                                    && trim(
                                        (string) $calificacionAsignatura
                                    ) !== ''
                                )

                                    {{ $calificacionAsignatura }}

                                @else

                                    <span class="ac-muted">

                                        No registrada

                                    </span>

                                @endif

                            </td>

                            {{-- RESULTADO ACADÉMICO --}}

                            <td>

                                @if (
                                    is_string(
                                        $resultadoAcademicoAsignatura
                                    )
                                    && trim(
                                        $resultadoAcademicoAsignatura
                                    ) !== ''
                                )

                                    <span class="ac-badge {{ $claseResultadoAsignatura }}">

                                        {{
                                            $etiquetasResultadosAcademicos[
                                                $resultadoAcademicoAsignatura
                                            ]
                                            ?? $resultadoAcademicoAsignatura
                                        }}

                                    </span>

                                @else

                                    <span class="ac-muted">

                                        No registrado

                                    </span>

                                @endif

                                @if (!$resultadoValidoAsignatura)

                                    <p class="ac-inactivo">

                                        Resultado pendiente
                                        de corrección.

                                    </p>

                                @endif

                            </td>

                            {{-- OBSERVACIÓN DOCUMENTAL --}}

                            <td>

                                @if (
                                    is_scalar(
                                        $observacionAsignatura
                                    )
                                    && trim(
                                        (string) $observacionAsignatura
                                    ) !== ''
                                )

                                    {{ $observacionAsignatura }}

                                @else

                                    <span class="ac-muted">

                                        Sin observación

                                    </span>

                                @endif

                            </td>

                            {{-- ESTADO DE COINCIDENCIA --}}

                            <td>

                                <span class="ac-badge ac-{{ $estadoCoincidenciaAsignatura }}">

                                    {{
                                        $estados[
                                            $estadoCoincidenciaAsignatura
                                        ]
                                        ?? 'Sin coincidencia'
                                    }}

                                </span>

                                <p class="ac-muted">

                                    {{
                                        $coincidenciaAsignatura[
                                            'mensaje'
                                        ] ?? ''
                                    }}

                                </p>

                            </td>

                            {{-- CANDIDATOS DEL CATÁLOGO --}}

                            <td>

                                @if (
                                    empty(
                                        $coincidenciaAsignatura[
                                            'candidatos'
                                        ]
                                    )
                                )

                                    <span class="ac-muted">

                                        Sin asignaturas encontradas

                                    </span>

                                @else

                                    <details
                                        class="ac-details"
                                        @if (
                                            $estadoCoincidenciaAsignatura
                                            === 'exacta'
                                        )
                                            open
                                        @endif
                                    >

                                        <summary>

                                            {{
                                                $coincidenciaAsignatura[
                                                    'cantidad_candidatos'
                                                ]
                                                ?? count(
                                                    $coincidenciaAsignatura[
                                                        'candidatos'
                                                    ]
                                                )
                                            }}

                                            candidato(s)

                                        </summary>

                                        @foreach (
                                            $coincidenciaAsignatura[
                                                'candidatos'
                                            ]
                                            as $candidatoAsignatura
                                        )

                                            <div class="ac-candidato">

                                                <strong>

                                                    {{
                                                        $candidatoAsignatura[
                                                            'nombre'
                                                        ] ?? 'Sin nombre'
                                                    }}

                                                </strong>

                                                <div>

                                                    ID:

                                                    {{
                                                        $candidatoAsignatura[
                                                            'id'
                                                        ] ?? '—'
                                                    }}

                                                </div>

                                                @if (
                                                    !(
                                                        $candidatoAsignatura[
                                                            'activo'
                                                        ] ?? false
                                                    )
                                                )

                                                    <div class="ac-inactivo">

                                                        Registro inactivo

                                                    </div>

                                                @elseif (
                                                    isset(
                                                        $candidatoAsignatura[
                                                            'id'
                                                        ]
                                                    )
                                                    && (
                                                        $coincidenciaAsignatura[
                                                            'seleccionado_id'
                                                        ] ?? null
                                                    ) === $candidatoAsignatura[
                                                        'id'
                                                    ]
                                                )

                                                    <div class="ac-muted">

                                                        @if (
                                                            $documentoProtegidoAutocompletado
                                                        )

                                                            Coincidencia
                                                            automática
                                                            referencial

                                                        @else

                                                            Identificada
                                                            automáticamente

                                                        @endif

                                                    </div>

                                                @else

                                                    <div class="ac-muted">

                                                        @if (
                                                            $soloLecturaAutocompletado
                                                        )

                                                            Candidato
                                                            de consulta

                                                        @else

                                                            Pendiente
                                                            de confirmación

                                                        @endif

                                                    </div>

                                                @endif

                                            </div>

                                        @endforeach

                                        @if (
                                            $coincidenciaAsignatura[
                                                'candidatos_truncados'
                                            ] ?? false
                                        )

                                            <p class="ac-muted">

                                                Existen candidatos
                                                adicionales no mostrados.

                                            </p>

                                        @endif

                                    </details>

                                @endif

                            </td>

                            {{-- VERIFICACIÓN ACADÉMICA --}}

                            <td>

                                @if (
                                    !$referenciaValidaAsignatura
                                    || !$resultadoValidoAsignatura
                                    || !is_string(
                                        $nombreAsignaturaRevisada
                                    )
                                    || trim(
                                        $nombreAsignaturaRevisada
                                    ) === ''
                                )

                                    <span class="ac-badge ac-estado-danger">

                                        Requiere corrección

                                    </span>

                                    <p class="ac-muted">

                                        Verificar la revisión
                                        documental.

                                    </p>

                                @elseif (
                                    $esSubsanacionAsignatura
                                    || $esSubsanacionAutocompletado
                                )

                                    <span class="ac-badge ac-estado-info">

                                        Subsanación

                                    </span>

                                    @if (
                                        $requiereCursoOrigenAsignatura
                                    )

                                        <p>

                                            <span class="ac-badge ac-estado-warning">

                                                Curso de origen pendiente

                                            </span>

                                        </p>

                                        <p class="ac-muted">

                                            Requiere vinculación
                                            expresa con el curso
                                            desaprobado correspondiente.

                                        </p>

                                    @endif

                                @elseif (
                                    $esActaHistoricaAutocompletado
                                    && $esCursoDesaprobadoAsignatura
                                )

                                    <span class="ac-badge ac-estado-warning">

                                        Curso desaprobado

                                    </span>

                                    <p class="ac-muted">

                                        Registro pendiente
                                        de confirmación
                                        y almacenamiento.

                                    </p>

                                @elseif (
                                    $estadoCoincidenciaAsignatura
                                    !== 'exacta'
                                )

                                    <span class="ac-badge ac-estado-warning">

                                        Coincidencia pendiente

                                    </span>

                                    <p class="ac-muted">

                                        Requiere selección
                                        académica expresa.

                                    </p>

                                @else

                                    <span class="ac-badge ac-estado-info">

                                        Propuesta identificada

                                    </span>

                                    <p class="ac-muted">

                                        Pendiente de confirmación
                                        académica.

                                    </p>

                                @endif

                                @if ($documentoProtegidoAutocompletado)

                                    <p class="ac-muted">

                                        Información referencial.

                                    </p>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="9" class="ac-empty">

                                No existen asignaturas en
                                la revisión documental guardada.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- INFORMACIÓN COMPLEMENTARIA --}}

        @if (
            empty($asignaturasAutocompletado)
            && !$esSubsanacionAutocompletado
        )

            <p class="ac-muted">

                La revisión documental no contiene
                asignaturas registradas.

                Si el documento original contiene información
                de asignaturas, calificaciones o resultados,
                deberá comprobarse dicha información
                antes de continuar con el almacenamiento.

            </p>

        @endif

        @if (
            $asignaturasPendientesCorreccionAutocompletado
            && $puedeEditarRevisionAutocompletado
        )

            <div class="ac-actions">

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.revision',
                        $digitalizacion
                    ) }}"
                    class="btn btn-secondary"
                >

                    Corregir asignaturas en la revisión

                </a>

            </div>

        @endif

        <p class="ac-action-note">

            Esta sección tiene carácter informativo.

            No modifica estudiantes, asignaturas,
            actas, certificados, cursos desaprobados
            ni subsanaciones.

            La confirmación y el almacenamiento académico
            deberán realizar sus propias verificaciones
            de integridad y autorización.

        </p>

    </div>

@endif

{{-- ==========================================================
     ACCIONES FINALES Y CONFIRMACIÓN ACADÉMICA
========================================================== --}}

<div class="card ac-section">

    <h3>Acciones disponibles</h3>

    @if ($estadoDocumentalInconsistenteAutocompletado)

        <div class="ac-danger">

            <strong>

                Operaciones restringidas.

            </strong>

            El estado documental requiere verificación.

            No se permite continuar con una nueva confirmación
            académica, actualizar las coincidencias ni repetir
            el almacenamiento.

        </div>

    @elseif ($documentoCerradoAutocompletado)

        <div class="ac-success">

            <strong>

                Cierre documental definitivo registrado.

            </strong>

            Puede consultar la información almacenada
            y los datos del cierre documental, siempre
            que cuente con los permisos correspondientes.

            No se permite iniciar una nueva confirmación,
            repetir el almacenamiento ni ejecutar otro cierre.

        </div>

    @elseif ($cierreDocumentalPendienteAutocompletado)

        <div class="ac-warning">

            <strong>

                Almacenamiento académico completado.

            </strong>

            La información académica permanece protegida.

            Puede acceder a la confirmación académica
            para consultar los resultados almacenados
            y continuar con el cierre documental pendiente.

            El acceso a dicha pantalla no ejecuta
            automáticamente el cierre.

        </div>

    @elseif ($soloLecturaAutocompletado)

        <div class="ac-warning">

            <strong>

                Operaciones de modificación restringidas.

            </strong>

            El estado actual del documento no permite
            continuar con la confirmación académica
            ni actualizar las coincidencias.

        </div>

    @elseif (!$asignaturasCompatiblesAutocompletado)

        <div class="ac-warning">

            <strong>

                Confirmación de asignaturas restringida.

            </strong>

            La estructura de las asignaturas o los permisos
            del usuario no permiten continuar con una nueva
            confirmación académica.

            Deberán verificarse las condiciones correspondientes
            antes de continuar.

        </div>

    @elseif ($asignaturasPendientesCorreccionAutocompletado)

        <div class="ac-warning">

            <strong>

                Revisión documental pendiente de corrección.

            </strong>

            Existen asignaturas o referencias académicas
            que requieren corrección documental.

            Regrese a la revisión, compruebe la información
            y guarde nuevamente los datos.

            Posteriormente podrá generar una nueva propuesta
            de autocompletado académico.

        </div>

    @else

        <div class="ac-info">

            Puede regresar a la revisión documental para
            corregir los datos y generar nuevamente
            las coincidencias.

            También puede continuar con la confirmación
            académica para seleccionar los registros
            correspondientes, resolver las coincidencias
            pendientes y verificar la integridad
            de la información.

            @if ($totalAsignaturasAutocompletado > 0)

                <p>

                    Las asignaturas revisadas deberán
                    confirmarse expresamente antes
                    del almacenamiento académico.

                </p>

            @endif

            @if ($esSubsanacionAutocompletado)

                <p>

                    Los cursos desaprobados de origen
                    deberán seleccionarse y verificarse
                    individualmente durante la confirmación.

                </p>

            @endif

            La confirmación académica preliminar
            no constituye por sí sola el almacenamiento
            definitivo de actas, certificados, estudiantes,
            cursos desaprobados o subsanaciones.

            El almacenamiento académico y el cierre
            documental son operaciones independientes
            que requieren sus respectivas validaciones.

        </div>

    @endif

    @if (
        !$puedeConfirmar
        && !$puedeConsultarConfirmacionAutocompletado
        && !$soloLecturaAutocompletado
        && $asignaturasCompatiblesAutocompletado
        && !$asignaturasPendientesCorreccionAutocompletado
    )

        <div class="ac-warning">

            La confirmación académica no se encuentra
            disponible para este documento o su usuario
            no cuenta con los permisos necesarios.

            Las demás acciones estarán disponibles
            según los permisos y el estado documental.

        </div>

    @endif

    @if (
        $documentoProtegidoAutocompletado
        && !$estadoDocumentalInconsistenteAutocompletado
        && !$puedeConsultarConfirmacionAutocompletado
    )

        <div class="ac-warning">

            La consulta de la información almacenada
            no se encuentra disponible desde esta interfaz
            debido al estado documental, tipo de documento
            o permisos del usuario.

        </div>

    @endif

    <div class="ac-actions">

        {{-- CONFIRMACIÓN ACADÉMICA PRELIMINAR --}}

        @if ($puedeConfirmar)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.confirmacion',
                    $digitalizacion
                ) }}"
                class="btn btn-primary"
            >

                Continuar a confirmación académica

            </a>

        @endif

        {{-- CONSULTA DE INFORMACIÓN ALMACENADA --}}

        @if ($puedeConsultarConfirmacionAutocompletado)

            @if ($documentoCerradoAutocompletado)

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.confirmacion',
                        $digitalizacion
                    ) }}"
                    class="btn btn-secondary"
                >

                    Consultar cierre definitivo

                </a>

            @elseif ($puedeAccederCierreAutocompletado)

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.confirmacion',
                        $digitalizacion
                    ) }}"
                    class="btn btn-primary"
                >

                    Ir al cierre documental

                </a>

            @else

                <a
                    href="{{ route(
                        'digitalizaciones.ocr.confirmacion',
                        $digitalizacion
                    ) }}"
                    class="btn btn-secondary"
                >

                    Consultar almacenamiento académico

                </a>

            @endif

        @endif

        {{-- REVISIÓN DOCUMENTAL --}}

        @if ($puedeConsultarRevisionAutocompletado)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.revision',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >

                @if ($puedeEditarRevisionAutocompletado)

                    Regresar a revisión documental

                @else

                    Consultar revisión documental

                @endif

            </a>

        @endif

        {{-- ACTUALIZACIÓN DE COINCIDENCIAS --}}

        @if ($puedeActualizarCoincidenciasAutocompletado)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.autocompletado',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >

                Actualizar coincidencias

            </a>

        @endif

        {{-- ESTADO OCR --}}

        @if ($puedeConsultarEstadoOcrAutocompletado)

            <a
                href="{{ route(
                    'digitalizaciones.ocr.estado',
                    $digitalizacion
                ) }}"
                class="btn btn-secondary"
            >

                @if ($soloLecturaAutocompletado)

                    Consultar estado OCR

                @else

                    Volver a gestión OCR

                @endif

            </a>

        @endif

        {{-- LISTADO GENERAL --}}

        @if ($permisoVerDigitalizacionesAutocompletado)

            <a
                href="{{ route('digitalizaciones.index') }}"
                class="btn btn-secondary"
            >

                Volver a digitalizaciones

            </a>

        @endif

    </div>

    @if ($puedeAccederCierreAutocompletado)

        <p class="ac-action-note">

            La ejecución del cierre definitivo está sujeta
            a la autorización del usuario, la versión de
            revisión, el estado documental y las verificaciones
            de integridad realizadas por el servidor.

        </p>

    @endif

    @if ($documentoProtegidoAutocompletado)

        <p class="ac-action-note">

            Las restricciones visuales complementan
            las validaciones de seguridad implementadas
            en los controladores, servicios y middleware
            de SIGLAC.

        </p>

    @endif

</div>

@endsection