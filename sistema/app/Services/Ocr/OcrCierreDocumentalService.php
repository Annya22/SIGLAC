<?php

namespace App\Services\Ocr;

use App\Models\Acta;
use App\Models\ActaEstudiante;
use App\Models\Asignatura;
use App\Models\Certificado;
use App\Models\CertificadoPeriodo;
use App\Models\CursoDesaprobado;
use App\Models\Digitalizacion;
use App\Models\Estudiante;
use App\Models\Subsanacion;
use App\Models\TipoActa;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class OcrCierreDocumentalService
{
    private const VERSION_ESQUEMA = 1;

    private const MAX_ASIGNATURAS = 3000;

    private const TIPOS_ACTA = [
        'acta_historica',
        'acta_subsanacion',
    ];

    private const TIPOS_ADMITIDOS = [
        'acta_historica',
        'acta_subsanacion',
        'certificado_historico',
    ];

    private const RESULTADOS_SUBSANACION = [
        'aprobado' => 'Aprobado',
        'desaprobado' => 'Desaprobado',
        'pendiente' => 'Pendiente',
    ];

    /*
    |--------------------------------------------------------------------------
    | Dependencias
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private OcrIntegridadAcademicaService $integridad,
        private OcrConfirmacionAcademicaService $confirmacion
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Cierre documental definitivo
    |--------------------------------------------------------------------------
    */

    public function cerrar(
        Digitalizacion $digitalizacion,
        string $version,
        User $usuario,
        ?string $observacion = null
    ): array {

        if (
            !$digitalizacion->exists
            || (int) $digitalizacion->id <= 0
        ) {
            throw new DomainException(
                'La digitalización no existe.'
            );
        }

        if (
            !$usuario->exists
            || (int) $usuario->id <= 0
        ) {
            throw new DomainException(
                'El usuario responsable no es válido.'
            );
        }

        $observacion = $this->normalizarObservacion(
            $observacion
        );

        return DB::transaction(
            function () use (
                $digitalizacion,
                $version,
                $usuario,
                $observacion
            ) {

                $documento = Digitalizacion::query()
                    ->whereKey($digitalizacion->id)
                    ->lockForUpdate()
                    ->first();

                if (!$documento) {
                    throw new DomainException(
                        'La digitalización no existe.'
                    );
                }

                $responsable = User::query()
                    ->whereKey($usuario->id)
                    ->first();

                if (!$responsable || !$responsable->activo) {
                    throw new DomainException(
                        'El usuario responsable no está activo.'
                    );
                }

                $this->validarPermisos(
                    $responsable,
                    $documento
                );

                $this->validarEstadoDocumento(
                    $documento
                );

                $this->confirmacion
                    ->validarProcesamientoInactivo(
                        $documento
                    );

                $revision = $this->integridad
                    ->validarDocumento(
                        $documento,
                        $version
                    );

                $persistencia = $this->obtenerPersistencia(
                    $documento,
                    $version
                );

                if (in_array(
                    $documento->tipo_documento,
                    self::TIPOS_ACTA,
                    true
                )) {

                    $resultado = $this->verificarActa(
                        $documento,
                        $persistencia
                    );

                } else {

                    $resultado = $this->verificarCertificado(
                        $documento,
                        $persistencia
                    );

                }

                $resultadoAcademico =
                    $this->verificarAsignaturasAcademicas(
                        $documento,
                        $revision,
                        $persistencia,
                        $responsable
                    );

                $resultado = array_merge(
                    $resultado,
                    $resultadoAcademico
                );

                $fechaCierre = now();

                $cierre = [

                    'schema_version' =>
                        self::VERSION_ESQUEMA,

                    'digitalizacion_id' =>
                        (int) $documento->id,

                    'tipo_documento' =>
                        $documento->tipo_documento,

                    'revision_version' =>
                        $version,

                    'estado_anterior' =>
                        $documento->estado_revision,

                    'estado_final' =>
                        'validado',

                    'resultado' =>
                        $resultado,

                    'observacion' =>
                        $observacion,

                    'cerrado_por' =>
                        (int) $responsable->id,

                    'cerrado_en' =>
                        $fechaCierre->toIso8601String(),

                    'integridad_verificada' =>
                        true,

                    'cierre_definitivo' =>
                        true,

                ];

                $datos = $documento->datos_extraidos;

                $datos['persistencia_academica'][
                    'cierre_documental_pendiente'
                ] = false;

                $datos['cierre_documental'] = $cierre;

                $documento->datos_extraidos = $datos;

                $documento->estado_revision = 'validado';

                $documento->revisado_por =
                    $responsable->id;

                $documento->fecha_revision =
                    $fechaCierre;

                if ($observacion !== null) {

                    $documento->observacion_revision =
                        $observacion;

                }

                $documento->updated_by =
                    $responsable->id;

                if (!$documento->save()) {

                    throw new DomainException(
                        'No fue posible guardar el cierre documental.'
                    );

                }

                return [

                    'schema_version' =>
                        self::VERSION_ESQUEMA,

                    'digitalizacion_id' =>
                        (int) $documento->id,

                    'tipo_documento' =>
                        $documento->tipo_documento,

                    'revision_version' =>
                        $version,

                    'acta_id' =>
                        $resultado['acta_id'],

                    'certificado_id' =>
                        $resultado['certificado_id'],

                    'total_estudiantes' =>
                        $resultado['total_estudiantes'],

                    'total_periodos' =>
                        $resultado['total_periodos'],

                    'total_asignaturas' =>
                        $resultado['total_asignaturas'],

                    'total_cursos_desaprobados' =>
                        $resultado['total_cursos_desaprobados'],

                    'total_subsanaciones' =>
                        $resultado['total_subsanaciones'],

                    'cursos_desaprobados_ids' =>
                        $resultado['cursos_desaprobados_ids'],

                    'subsanaciones_ids' =>
                        $resultado['subsanaciones_ids'],

                    'estado_revision' =>
                        'validado',

                    'persistido' =>
                        true,

                    'integridad_verificada' =>
                        true,

                    'cierre_documental_pendiente' =>
                        false,

                    'cierre_definitivo' =>
                        true,

                    'cerrado_por' =>
                        (int) $responsable->id,

                    'cerrado_en' =>
                        $fechaCierre->toIso8601String(),

                    'mensaje' =>
                        'El documento fue validado y cerrado correctamente.',

                ];

            },
            3
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de permisos
    |--------------------------------------------------------------------------
    */

    private function validarPermisos(
        User $usuario,
        Digitalizacion $documento
    ): void {

        $permisos = [
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'estudiantes.ver',
        ];

        if (in_array(
            $documento->tipo_documento,
            self::TIPOS_ACTA,
            true
        )) {

            $permisos[] = 'actas.ver';

        } elseif (
            $documento->tipo_documento
            === 'certificado_historico'
        ) {

            $permisos[] = 'certificados.ver';

        } else {

            throw new DomainException(
                'El tipo documental no admite cierre académico.'
            );

        }

        foreach ($permisos as $permiso) {

            if (!$usuario->hasPermission($permiso)) {

                throw new DomainException(
                    'El usuario no dispone de autorización '
                    . 'para realizar el cierre documental.'
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Validación del estado documental
    |--------------------------------------------------------------------------
    */

    public function validarEstadoDocumento(
        Digitalizacion $documento
    ): void {

        if (!$documento->exists) {

            throw new DomainException(
                'La digitalización no existe.'
            );

        }

        if (!$documento->activo) {

            throw new DomainException(
                'La digitalización se encuentra inactiva.'
            );

        }

        if (!in_array(
            $documento->tipo_documento,
            self::TIPOS_ADMITIDOS,
            true
        )) {

            throw new DomainException(
                'El tipo documental no admite cierre académico.'
            );

        }

        if ($documento->estado_ocr !== 'procesado') {

            throw new DomainException(
                'El procesamiento OCR no está completado.'
            );

        }

        if ($documento->estado_revision === 'validado') {

            throw new DomainException(
                'El documento ya fue validado definitivamente.'
            );

        }

        if ($documento->estado_revision !== 'en_revision') {

            throw new DomainException(
                'El documento debe encontrarse en revisión.'
            );

        }

        if (!is_array($documento->datos_extraidos)) {

            throw new DomainException(
                'La información documental no tiene un formato válido.'
            );

        }

        if (array_key_exists(
            'cierre_documental',
            $documento->datos_extraidos
        )) {

            throw new DomainException(
                'Ya existe un registro de cierre documental.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Obtener persistencia académica
    |--------------------------------------------------------------------------
    */

    public function obtenerPersistencia(
        Digitalizacion $documento,
        string $version
    ): array {

        $datos = $documento->datos_extraidos;

        if (!is_array($datos)) {

            throw new DomainException(
                'La información documental no es válida.'
            );

        }

        $persistencia =
            $datos['persistencia_academica'] ?? null;

        if (!is_array($persistencia)) {

            throw new DomainException(
                'El documento no contiene persistencia académica.'
            );

        }

        if (
            ($persistencia['schema_version'] ?? null)
            !== self::VERSION_ESQUEMA
        ) {

            throw new DomainException(
                'La versión de persistencia académica no es compatible.'
            );

        }

        if (
            ($persistencia['persistido'] ?? false)
            !== true
        ) {

            throw new DomainException(
                'El almacenamiento académico no está confirmado.'
            );

        }

        if (
            ($persistencia['cierre_documental_pendiente'] ?? null)
            !== true
        ) {

            throw new DomainException(
                'La persistencia no admite un nuevo cierre documental.'
            );

        }

        if (
            (int) ($persistencia['digitalizacion_id'] ?? 0)
            !== (int) $documento->id
        ) {

            throw new DomainException(
                'La persistencia pertenece a otra digitalización.'
            );

        }

        if (
            ($persistencia['tipo_documento'] ?? null)
            !== $documento->tipo_documento
        ) {

            throw new DomainException(
                'El tipo documental no coincide con la persistencia.'
            );

        }

        $versionAlmacenada =
            $persistencia['revision_version'] ?? null;

        if (
            !is_string($versionAlmacenada)
            || $versionAlmacenada === ''
            || !hash_equals(
                $versionAlmacenada,
                $version
            )
        ) {

            throw new DomainException(
                'La versión de revisión no coincide '
                . 'con la información almacenada.'
            );

        }

        if (
            !is_array($persistencia['datos_academicos'] ?? null)
            || !is_array($persistencia['datos_documentales'] ?? null)
            || !is_array($persistencia['resultado'] ?? null)
        ) {

            throw new DomainException(
                'La trazabilidad académica está incompleta.'
            );

        }

        $this->validarIdentificador(
            $persistencia['almacenado_por'] ?? null,
            'usuario de almacenamiento'
        );

        if (
            !is_string($persistencia['almacenado_en'] ?? null)
            || trim($persistencia['almacenado_en']) === ''
        ) {

            throw new DomainException(
                'La fecha de almacenamiento no está registrada.'
            );

        }

        return $persistencia;

    }

    /*
    |--------------------------------------------------------------------------
    | Verificación integral del acta
    |--------------------------------------------------------------------------
    */

    private function verificarActa(
        Digitalizacion $documento,
        array $persistencia
    ): array {

        $academicos = $persistencia['datos_academicos'];

        $documentales = $persistencia['datos_documentales'];

        $resultado = $persistencia['resultado'];

        $actaId = $this->validarIdentificador(
            $resultado['acta_id'] ?? null,
            'acta'
        );

        if (!empty($resultado['certificado_id'])) {

            throw new DomainException(
                'La persistencia del acta contiene '
                . 'una asociación incompatible.'
            );

        }

        if ((int) $documento->acta_id !== $actaId) {

            throw new DomainException(
                'El acta vinculada no coincide '
                . 'con el acta almacenada.'
            );

        }

        $acta = Acta::query()
            ->whereKey($actaId)
            ->lockForUpdate()
            ->first();

        if (!$acta || !$acta->activo) {

            throw new DomainException(
                'El acta almacenada no existe o está inactiva.'
            );

        }

        $camposAcademicos = [
            'institucion_educativa_id',
            'nivel_id',
            'grado_id',
            'ubicacion_id',
            'tipo_acta_id',
        ];

        foreach ($camposAcademicos as $campo) {

            $esperado = $this->validarIdentificador(
                $academicos[$campo] ?? null,
                $campo
            );

            if ((int) $acta->{$campo} !== $esperado) {

                throw new DomainException(
                    'El acta presenta una discrepancia '
                    . 'en el campo: ' . $campo . '.'
                );

            }

        }

        $anioEsperado = $this->integridad->validarAnio(
            $documentales['anio']
                ?? $academicos['anio']
                ?? null
        );

        if ((int) $acta->anio !== $anioEsperado) {

            throw new DomainException(
                'El año académico del acta no coincide.'
            );

        }

        $this->compararTexto(
            $acta->numero_acta,
            $documentales['numero_acta'] ?? null,
            'número de acta'
        );

        $this->compararTexto(
            $acta->seccion,
            $documentales['seccion'] ?? null,
            'sección del acta'
        );

        $this->compararFecha(
            $acta->fecha_acta,
            $documentales['fecha_acta'] ?? null,
            'fecha del acta'
        );

        $estudiantesEsperados =
            $this->obtenerIdsEstudiantes(
                $academicos['estudiantes'] ?? []
            );

        $relaciones = ActaEstudiante::query()
            ->where('acta_id', $actaId)
            ->orderBy('estudiante_id')
            ->lockForUpdate()
            ->get();

        $estudiantesActuales = [];

        foreach ($relaciones as $relacion) {

            if (!$relacion->activo) {

                throw new DomainException(
                    'El acta contiene una relación '
                    . 'de estudiante inactiva.'
                );

            }

            $estudiantesActuales[] =
                (int) $relacion->estudiante_id;

        }

        sort($estudiantesActuales, SORT_NUMERIC);

        if (
            $estudiantesEsperados
            !== $estudiantesActuales
        ) {

            throw new DomainException(
                'Los estudiantes asociados al acta '
                . 'no coinciden con los estudiantes confirmados.'
            );

        }

        $this->verificarEstudiantesActivos(
            $estudiantesEsperados
        );

        $totalEstudiantes = count(
            $estudiantesEsperados
        );

        if (
            (int) ($resultado['total_estudiantes'] ?? -1)
            !== $totalEstudiantes
        ) {

            throw new DomainException(
                'La cantidad de estudiantes almacenados '
                . 'no coincide con la trazabilidad.'
            );

        }

        $certificadoAsociado = Certificado::query()
            ->where(
                'digitalizacion_id',
                $documento->id
            )
            ->lockForUpdate()
            ->first();

        if ($certificadoAsociado) {

            throw new DomainException(
                'La digitalización del acta contiene '
                . 'un certificado asociado incompatible.'
            );

        }

        return [

            'acta_id' => $actaId,

            'certificado_id' => null,

            'total_estudiantes' => $totalEstudiantes,

            'total_periodos' => 0,

            'integridad_verificada' => true,

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Verificación integral del certificado
    |--------------------------------------------------------------------------
    */

    private function verificarCertificado(
        Digitalizacion $documento,
        array $persistencia
    ): array {

        $academicos = $persistencia['datos_academicos'];

        $documentales = $persistencia['datos_documentales'];

        $resultado = $persistencia['resultado'];

        $certificadoId = $this->validarIdentificador(
            $resultado['certificado_id'] ?? null,
            'certificado'
        );

        if (
            $documento->acta_id !== null
            || !empty($resultado['acta_id'])
        ) {

            throw new DomainException(
                'El certificado contiene una vinculación '
                . 'directa con un acta incompatible.'
            );

        }

        $certificado = Certificado::query()
            ->whereKey($certificadoId)
            ->lockForUpdate()
            ->first();

        if (!$certificado || !$certificado->activo) {

            throw new DomainException(
                'El certificado almacenado no existe '
                . 'o está inactivo.'
            );

        }

        if (
            (int) $certificado->digitalizacion_id
            !== (int) $documento->id
        ) {

            throw new DomainException(
                'El certificado pertenece a otra digitalización.'
            );

        }

        $camposAcademicos = [
            'estudiante_id',
            'institucion_educativa_id',
            'nivel_id',
            'ubicacion_id',
        ];

        foreach ($camposAcademicos as $campo) {

            $esperado = $this->validarIdentificador(
                $academicos[$campo] ?? null,
                $campo
            );

            if ((int) $certificado->{$campo} !== $esperado) {

                throw new DomainException(
                    'El certificado presenta una discrepancia '
                    . 'en el campo: ' . $campo . '.'
                );

            }

        }

        $this->compararTexto(
            $certificado->numero_serie,
            $documentales['numero_serie'] ?? null,
            'número de serie'
        );

        $this->compararFecha(
            $certificado->fecha_emision,
            $documentales['fecha_emision'] ?? null,
            'fecha de emisión'
        );

        $estudianteId = $this->validarIdentificador(
            $certificado->estudiante_id,
            'estudiante del certificado'
        );

        $this->verificarTitularCertificado(
            $estudianteId,
            $persistencia
        );

        $this->verificarEstudiantesActivos(
            [$estudianteId]
        );

        $periodosEsperados = $this->normalizarPeriodos(
            $academicos['periodos_academicos'] ?? []
        );

        $registros = CertificadoPeriodo::query()
            ->where('certificado_id', $certificadoId)
            ->orderBy('grado_id')
            ->orderBy('anio')
            ->lockForUpdate()
            ->get();

        $periodosActuales = [];

        foreach ($registros as $registro) {

            if (!$registro->activo) {

                throw new DomainException(
                    'El certificado contiene '
                    . 'un periodo académico inactivo.'
                );

            }

            $periodosActuales[] = [

                'grado_id' =>
                    (int) $registro->grado_id,

                'anio' =>
                    (int) $registro->anio,

            ];

        }

        $periodosActuales = $this->normalizarPeriodos(
            $periodosActuales
        );

        if ($periodosEsperados !== $periodosActuales) {

            throw new DomainException(
                'Los periodos académicos del certificado '
                . 'no coinciden con la selección almacenada.'
            );

        }

        $totalPeriodos = count($periodosEsperados);

        if (
            (int) ($resultado['total_estudiantes'] ?? -1)
            !== 1
        ) {

            throw new DomainException(
                'La cantidad de estudiantes del certificado '
                . 'no coincide con la trazabilidad.'
            );

        }

        if (
            (int) ($resultado['total_periodos'] ?? -1)
            !== $totalPeriodos
        ) {

            throw new DomainException(
                'La cantidad de periodos académicos '
                . 'no coincide con la trazabilidad.'
            );

        }

        return [

            'acta_id' => null,

            'certificado_id' => $certificadoId,

            'total_estudiantes' => 1,

            'total_periodos' => $totalPeriodos,

            'integridad_verificada' => true,

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Verificación del titular del certificado
    |--------------------------------------------------------------------------
    */

    private function verificarTitularCertificado(
        int $estudianteId,
        array $persistencia
    ): void {

        $estudianteId = $this->validarIdentificador(
            $estudianteId,
            'estudiante del certificado'
        );

        $academicos =
            $persistencia['datos_academicos'] ?? null;

        if (!is_array($academicos)) {

            throw new DomainException(
                'La información académica del certificado '
                . 'no tiene una estructura válida.'
            );

        }

        $estudianteEsperado = $this->validarIdentificador(
            $academicos['estudiante_id'] ?? null,
            'estudiante confirmado del certificado'
        );

        if ($estudianteId !== $estudianteEsperado) {

            throw new DomainException(
                'El titular del certificado no coincide '
                . 'con el estudiante almacenado en la trazabilidad.'
            );

        }

        $decisiones = $persistencia['decisiones'] ?? null;

        if (!is_array($decisiones)) {

            throw new DomainException(
                'No existen decisiones de confirmación '
                . 'académica válidas.'
            );

        }

        $decisionesEstudiantes =
            $decisiones['estudiantes'] ?? null;

        if (
            !is_array($decisionesEstudiantes)
            || count($decisionesEstudiantes) !== 1
        ) {

            throw new DomainException(
                'El certificado debe contener exactamente '
                . 'una decisión de confirmación de estudiante.'
            );

        }

        $decisionEstudiante =
            array_values($decisionesEstudiantes)[0];

        if (!is_array($decisionEstudiante)) {

            throw new DomainException(
                'La decisión de confirmación del estudiante '
                . 'no tiene una estructura válida.'
            );

        }

        if (
            ($decisionEstudiante['confirmado'] ?? false)
            !== true
        ) {

            throw new DomainException(
                'El estudiante titular del certificado '
                . 'no fue confirmado expresamente.'
            );

        }

        $estudianteConfirmado =
            $this->validarIdentificador(
                $decisionEstudiante['estudiante_id'] ?? null,
                'estudiante de la decisión académica'
            );

        if ($estudianteConfirmado !== $estudianteId) {

            throw new DomainException(
                'El estudiante confirmado no coincide '
                . 'con el titular del certificado almacenado.'
            );

        }

        $estudiantesComplementarios =
            array_key_exists('estudiantes', $academicos)
                ? $academicos['estudiantes']
                : [];

        if (!is_array($estudiantesComplementarios)) {

            throw new DomainException(
                'La información complementaria de estudiantes '
                . 'no tiene una estructura válida.'
            );

        }

        if ($estudiantesComplementarios !== []) {

            $identificadoresComplementarios =
                $this->obtenerIdsEstudiantes(
                    $estudiantesComplementarios
                );

            if (
                $identificadoresComplementarios
                !== [$estudianteId]
            ) {

                throw new DomainException(
                    'La información complementaria de estudiantes '
                    . 'no coincide con el titular del certificado.'
                );

            }

        }

    }
        /*
    |--------------------------------------------------------------------------
    | Verificación de asignaturas académicas
    |--------------------------------------------------------------------------
    */

    private function verificarAsignaturasAcademicas(
        Digitalizacion $documento,
        array $revision,
        array $persistencia,
        User $usuario
    ): array {

        $academicos = $persistencia['datos_academicos'];

        $resultado = $persistencia['resultado'];

        $documentales = $persistencia['datos_documentales'];

        $tipoDocumento = $documento->tipo_documento;

        $revisadas = $this->obtenerListaAcademica(
            $revision,
            'subjects'
        );

        $asignaturas = $this->obtenerListaAcademica(
            $academicos,
            'asignaturas'
        );

        $cursos = $this->obtenerListaAcademica(
            $academicos,
            'cursos_desaprobados'
        );

        $subsanaciones = $this->obtenerListaAcademica(
            $academicos,
            'subsanaciones'
        );

        $cursosRegistrados = $this->obtenerListaAcademica(
            $resultado,
            'cursos_desaprobados_registrados'
        );

        $subsanacionesRegistradas =
            $this->obtenerListaAcademica(
                $resultado,
                'subsanaciones_registradas'
            );

        if (count($revisadas) !== count($asignaturas)) {

            throw new DomainException(
                'Las asignaturas almacenadas no coinciden '
                . 'con la revisión documental.'
            );

        }

        $this->verificarCantidad(
            $resultado,
            'total_asignaturas',
            count($asignaturas)
        );

        $this->verificarCantidad(
            $resultado,
            'total_cursos_desaprobados',
            count($cursos)
        );

        $this->verificarCantidad(
            $resultado,
            'total_subsanaciones',
            count($subsanaciones)
        );

        if (
            count($cursos) !== count($cursosRegistrados)
            || count($subsanaciones)
                !== count($subsanacionesRegistradas)
        ) {

            throw new DomainException(
                'Las cantidades de registros académicos '
                . 'no coinciden con la trazabilidad.'
            );

        }

        if (
            $asignaturas !== []
            && !$usuario->hasPermission('asignaturas.ver')
        ) {

            throw new DomainException(
                'El usuario no dispone de autorización '
                . 'para verificar las asignaturas.'
            );

        }

        if (
            $cursos !== []
            && !$usuario->hasPermission(
                'cursos_desaprobados.ver'
            )
        ) {

            throw new DomainException(
                'El usuario no dispone de autorización '
                . 'para verificar cursos desaprobados.'
            );

        }

        if ($subsanaciones !== []) {

            foreach ([
                'subsanaciones.ver',
                'cursos_desaprobados.ver',
            ] as $permiso) {

                if (!$usuario->hasPermission($permiso)) {

                    throw new DomainException(
                        'El usuario no dispone de autorización '
                        . 'para verificar las subsanaciones.'
                    );

                }

            }

        }

        $esActa = in_array(
            $tipoDocumento,
            self::TIPOS_ACTA,
            true
        );

        $estudiantesIds = $esActa
            ? $this->obtenerIdsEstudiantes(
                $academicos['estudiantes'] ?? []
            )
            : [
                $this->validarIdentificador(
                    $academicos['estudiante_id'] ?? null,
                    'titular del certificado'
                ),
            ];

        $periodos = $esActa
            ? []
            : $this->normalizarPeriodos(
                $academicos['periodos_academicos'] ?? []
            );

        $asignaturasPorIndice =
            $this->indexarFilasAcademicas(
                $asignaturas,
                'asignaturas confirmadas'
            );

        $cursosPorIndice =
            $this->indexarFilasAcademicas(
                $cursos,
                'cursos desaprobados'
            );

        $subsanacionesPorIndice =
            $this->indexarFilasAcademicas(
                $subsanaciones,
                'subsanaciones'
            );

        $asignaturasIds = [];

        $combinaciones = [];

        $indicesCursos = [];

        $indicesSubsanaciones = [];

        foreach (
            $asignaturasPorIndice
            as $indice => $asignatura
        ) {

            if (
                !isset($revisadas[$indice])
                || !is_array($revisadas[$indice])
                || ($asignatura['confirmado'] ?? false)
                    !== true
            ) {

                throw new DomainException(
                    'Existe una asignatura sin revisión '
                    . 'o confirmación válida.'
                );

            }

            $revisada = $revisadas[$indice];

            $asignaturaId = $this->validarIdentificador(
                $asignatura['asignatura_id'] ?? null,
                'asignatura'
            );

            $estudianteId = $this->validarIdentificador(
                $asignatura['estudiante_id'] ?? null,
                'estudiante de la asignatura'
            );

            $gradoId = $this->validarIdentificador(
                $asignatura['grado_id'] ?? null,
                'grado de la asignatura'
            );

            $anio = $this->integridad->validarAnio(
                $asignatura['anio'] ?? null
            );

            if (!in_array(
                $estudianteId,
                $estudiantesIds,
                true
            )) {

                throw new DomainException(
                    'La asignatura pertenece a un estudiante '
                    . 'no confirmado en el documento.'
                );

            }

            if ($esActa) {

                if (
                    $gradoId !== (int) $academicos['grado_id']
                    || $anio !== (int) $documentales['anio']
                ) {

                    throw new DomainException(
                        'El grado o año de la asignatura '
                        . 'no coincide con el acta.'
                    );

                }

            } else {

                if (!in_array(
                    [
                        'grado_id' => $gradoId,
                        'anio' => $anio,
                    ],
                    $periodos,
                    true
                )) {

                    throw new DomainException(
                        'La asignatura no corresponde '
                        . 'a un periodo confirmado del certificado.'
                    );

                }

            }

            $this->compararTexto(
                $asignatura['asignatura_revisada'] ?? null,
                $revisada['asignatura'] ?? null,
                'nombre revisado de la asignatura'
            );

            foreach ([
                'calificacion',
                'resultado',
                'observacion',
            ] as $campo) {

                $this->compararTexto(
                    $asignatura[$campo] ?? null,
                    $revisada[$campo] ?? null,
                    $campo . ' de la asignatura'
                );

            }

            foreach ([
                'estudiante_indice',
                'periodo_indice',
            ] as $campo) {

                if (
                    ($asignatura[$campo] ?? null)
                    !== ($revisada[$campo] ?? null)
                ) {

                    throw new DomainException(
                        'La referencia académica de la asignatura '
                        . 'no coincide con la revisión.'
                    );

                }

            }

            if (
                ($asignatura['resultado_inferido'] ?? false)
                !== false
            ) {

                throw new DomainException(
                    'No se permite cerrar una asignatura '
                    . 'con un resultado inferido.'
                );

            }

            $clave = implode(':', [
                $estudianteId,
                $gradoId,
                $anio,
                $asignaturaId,
            ]);

            if (isset($combinaciones[$clave])) {

                throw new DomainException(
                    'Existen asignaturas académicas duplicadas.'
                );

            }

            $combinaciones[$clave] = true;

            $asignaturasIds[] = $asignaturaId;

            $esCursoDesaprobado =
                $tipoDocumento === 'acta_historica'
                && ($asignatura['resultado'] ?? null)
                    === 'desaprobado';

            $esSubsanacion =
                $tipoDocumento === 'acta_subsanacion';

            if (
                ($asignatura['es_curso_desaprobado'] ?? false)
                    !== $esCursoDesaprobado
                || ($asignatura['es_subsanacion'] ?? false)
                    !== $esSubsanacion
                || ($asignatura[
                    'requiere_vinculo_curso_desaprobado'
                ] ?? false) !== $esSubsanacion
            ) {

                throw new DomainException(
                    'La clasificación académica '
                    . 'de la asignatura es incorrecta.'
                );

            }

            if ($esCursoDesaprobado) {

                if (
                    !isset($cursosPorIndice[$indice])
                    || $cursosPorIndice[$indice]
                        !== $asignatura
                ) {

                    throw new DomainException(
                        'El curso desaprobado no coincide '
                        . 'con la asignatura confirmada.'
                    );

                }

                $indicesCursos[] = $indice;

            }

            if ($esSubsanacion) {

                if (
                    !isset($subsanacionesPorIndice[$indice])
                    || $subsanacionesPorIndice[$indice]
                        !== $asignatura
                ) {

                    throw new DomainException(
                        'La subsanación no coincide '
                        . 'con la asignatura confirmada.'
                    );

                }

                $indicesSubsanaciones[] = $indice;

            } elseif (
                ($asignatura['curso_desaprobado_id'] ?? null)
                    !== null
                || ($asignatura['origen_subsanacion'] ?? null)
                    !== null
            ) {

                throw new DomainException(
                    'La asignatura contiene una vinculación '
                    . 'de origen incompatible.'
                );

            }

        }

        if (
            count($indicesCursos) !== count($cursos)
            || count($indicesSubsanaciones)
                !== count($subsanaciones)
        ) {

            throw new DomainException(
                'La clasificación de registros académicos '
                . 'no coincide con las asignaturas confirmadas.'
            );

        }

        $this->verificarAsignaturasActivas(
            $asignaturasIds
        );

        if (
            $tipoDocumento === 'acta_subsanacion'
            && $subsanaciones === []
        ) {

            throw new DomainException(
                'El acta de subsanación no contiene '
                . 'subsanaciones confirmadas.'
            );

        }

        $cursosIds = [];

        $subsanacionesIds = [];

        if ($esActa) {

            $actaId = $this->validarIdentificador(
                $resultado['acta_id'] ?? null,
                'acta almacenada'
            );

            $acta = Acta::query()
                ->whereKey($actaId)
                ->lockForUpdate()
                ->first();

            if (!$acta || !$acta->activo) {

                throw new DomainException(
                    'El acta almacenada no está disponible.'
                );

            }

            $this->verificarTipoActa(
                $acta,
                $tipoDocumento === 'acta_subsanacion'
            );

            $cursosIds = $this->verificarCursosDesaprobados(
                $actaId,
                $cursosPorIndice,
                $cursosRegistrados
            );

            $subsanacionesIds =
                $this->verificarSubsanaciones(
                    $acta,
                    $subsanacionesPorIndice,
                    $subsanacionesRegistradas
                );

        } elseif (
            $cursos !== []
            || $subsanaciones !== []
        ) {

            throw new DomainException(
                'El certificado contiene registros '
                . 'académicos incompatibles.'
            );

        }

        $this->verificarIdsRegistrados(
            $resultado,
            'cursos_desaprobados_ids',
            $cursosIds
        );

        $this->verificarIdsRegistrados(
            $resultado,
            'subsanaciones_ids',
            $subsanacionesIds
        );

        return [

            'total_asignaturas' =>
                count($asignaturas),

            'total_cursos_desaprobados' =>
                count($cursosIds),

            'total_subsanaciones' =>
                count($subsanacionesIds),

            'cursos_desaprobados_ids' =>
                $cursosIds,

            'subsanaciones_ids' =>
                $subsanacionesIds,

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar cursos desaprobados almacenados
    |--------------------------------------------------------------------------
    */

    private function verificarCursosDesaprobados(
        int $actaId,
        array $esperados,
        array $registrados
    ): array {

        $relaciones = ActaEstudiante::query()
            ->where('acta_id', $actaId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $relacionesPorId = $relaciones->keyBy('id');

        $actuales = CursoDesaprobado::query()
            ->whereIn(
                'acta_estudiante_id',
                $relaciones->pluck('id')->all()
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($actuales->count() !== count($esperados)) {

            throw new DomainException(
                'La cantidad real de cursos desaprobados '
                . 'no coincide con la persistencia académica.'
            );

        }

        $registradosPorIndice =
            $this->indexarFilasAcademicas(
                $registrados,
                'cursos desaprobados registrados'
            );

        $identificadores = [];

        foreach ($esperados as $indice => $esperado) {

            $traza = $registradosPorIndice[$indice] ?? null;

            if (
                !is_array($traza)
                || ($traza['persistido'] ?? false) !== true
            ) {

                throw new DomainException(
                    'No existe una trazabilidad válida '
                    . 'del curso desaprobado.'
                );

            }

            $cursoId = $this->validarIdentificador(
                $traza['curso_desaprobado_id'] ?? null,
                'curso desaprobado'
            );

            if (isset($identificadores[$cursoId])) {

                throw new DomainException(
                    'Existen cursos desaprobados duplicados '
                    . 'en la trazabilidad.'
                );

            }

            $curso = $actuales->get($cursoId);

            if (!$curso || !$curso->activo) {

                throw new DomainException(
                    'El curso desaprobado almacenado '
                    . 'no existe o está inactivo.'
                );

            }

            $relacion = $relacionesPorId->get(
                $curso->acta_estudiante_id
            );

            if (!$relacion || !$relacion->activo) {

                throw new DomainException(
                    'La relación académica del curso '
                    . 'desaprobado no está disponible.'
                );

            }

            $estudianteId = $this->validarIdentificador(
                $esperado['estudiante_id'] ?? null,
                'estudiante del curso desaprobado'
            );

            $asignaturaId = $this->validarIdentificador(
                $esperado['asignatura_id'] ?? null,
                'asignatura del curso desaprobado'
            );

            if (
                (int) $relacion->estudiante_id
                    !== $estudianteId
                || (int) $curso->asignatura_id
                    !== $asignaturaId
                || (int) ($traza['estudiante_id'] ?? 0)
                    !== $estudianteId
                || (int) ($traza['asignatura_id'] ?? 0)
                    !== $asignaturaId
                || (int) ($traza['acta_estudiante_id'] ?? 0)
                    !== (int) $relacion->id
                || ($traza['resultado'] ?? null)
                    !== 'desaprobado'
            ) {

                throw new DomainException(
                    'El curso desaprobado no coincide '
                    . 'con la información académica confirmada.'
                );

            }

            $this->compararTexto(
                $curso->observacion,
                $esperado['observacion'] ?? null,
                'observación del curso desaprobado'
            );

            $this->compararTexto(
                $traza['observacion'] ?? null,
                $esperado['observacion'] ?? null,
                'observación registrada del curso desaprobado'
            );

            $this->compararTexto(
                $traza['calificacion'] ?? null,
                $esperado['calificacion'] ?? null,
                'calificación registrada del curso desaprobado'
            );

            $identificadores[$cursoId] = $cursoId;

        }

        $identificadores = array_values(
            $identificadores
        );

        sort($identificadores, SORT_NUMERIC);

        return $identificadores;

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar subsanaciones almacenadas
    |--------------------------------------------------------------------------
    */

    private function verificarSubsanaciones(
        Acta $acta,
        array $esperadas,
        array $registradas
    ): array {

        $actuales = Subsanacion::query()
            ->where(
                'acta_subsanacion_id',
                $acta->id
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($actuales->count() !== count($esperadas)) {

            throw new DomainException(
                'La cantidad real de subsanaciones '
                . 'no coincide con la persistencia académica.'
            );

        }

        $registradasPorIndice =
            $this->indexarFilasAcademicas(
                $registradas,
                'subsanaciones registradas'
            );

        $relaciones = ActaEstudiante::query()
            ->where('acta_id', $acta->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('estudiante_id');

        $identificadores = [];

        $cursosUtilizados = [];

        foreach ($esperadas as $indice => $esperada) {

            $traza =
                $registradasPorIndice[$indice] ?? null;

            if (
                !is_array($traza)
                || ($traza['persistido'] ?? false) !== true
            ) {

                throw new DomainException(
                    'No existe una trazabilidad válida '
                    . 'de la subsanación.'
                );

            }

            $subsanacionId = $this->validarIdentificador(
                $traza['subsanacion_id'] ?? null,
                'subsanación'
            );

            $cursoId = $this->validarIdentificador(
                $esperada['curso_desaprobado_id'] ?? null,
                'curso desaprobado de origen'
            );

            if (
                isset($identificadores[$subsanacionId])
                || isset($cursosUtilizados[$cursoId])
            ) {

                throw new DomainException(
                    'Existen subsanaciones o cursos '
                    . 'de origen duplicados.'
                );

            }

            $subsanacion = $actuales->get(
                $subsanacionId
            );

            if (!$subsanacion || !$subsanacion->activo) {

                throw new DomainException(
                    'La subsanación almacenada '
                    . 'no existe o está inactiva.'
                );

            }

            $estudianteId = $this->validarIdentificador(
                $esperada['estudiante_id'] ?? null,
                'estudiante de la subsanación'
            );

            $asignaturaId = $this->validarIdentificador(
                $esperada['asignatura_id'] ?? null,
                'asignatura subsanada'
            );

            $relacion = $relaciones->get(
                $estudianteId
            );

            if (!$relacion || !$relacion->activo) {

                throw new DomainException(
                    'El estudiante no pertenece '
                    . 'al acta de subsanación.'
                );

            }

            if (
                (int) $subsanacion->curso_desaprobado_id
                    !== $cursoId
                || (int) $subsanacion->acta_subsanacion_id
                    !== (int) $acta->id
                || (int) ($traza['curso_desaprobado_id'] ?? 0)
                    !== $cursoId
                || (int) ($traza['acta_subsanacion_id'] ?? 0)
                    !== (int) $acta->id
                || (int) ($traza[
                    'acta_estudiante_subsanacion_id'
                ] ?? 0) !== (int) $relacion->id
                || (int) ($traza['estudiante_id'] ?? 0)
                    !== $estudianteId
                || (int) ($traza['asignatura_id'] ?? 0)
                    !== $asignaturaId
            ) {

                throw new DomainException(
                    'La subsanación no coincide '
                    . 'con las relaciones académicas confirmadas.'
                );

            }

            $resultado = $esperada['resultado'] ?? null;

            if (
                !is_string($resultado)
                || !isset(
                    self::RESULTADOS_SUBSANACION[$resultado]
                )
            ) {

                throw new DomainException(
                    'El resultado de la subsanación no es válido.'
                );

            }

            $resultadoEsperado =
                self::RESULTADOS_SUBSANACION[$resultado];

            $this->compararTexto(
                $subsanacion->resultado,
                $resultadoEsperado,
                'resultado de la subsanación'
            );

            $this->compararTexto(
                $traza['resultado'] ?? null,
                $resultadoEsperado,
                'resultado registrado de la subsanación'
            );

            $this->compararTexto(
                $subsanacion->calificacion,
                $esperada['calificacion'] ?? null,
                'calificación de la subsanación'
            );

            $this->compararTexto(
                $traza['calificacion'] ?? null,
                $esperada['calificacion'] ?? null,
                'calificación registrada de la subsanación'
            );

            $this->compararTexto(
                $subsanacion->observacion,
                $esperada['observacion'] ?? null,
                'observación de la subsanación'
            );

            $this->compararTexto(
                $traza['observacion'] ?? null,
                $esperada['observacion'] ?? null,
                'observación registrada de la subsanación'
            );

            $this->compararFecha(
                $subsanacion->fecha_subsanacion,
                $acta->fecha_acta,
                'fecha de subsanación'
            );

            $this->compararFecha(
                $traza['fecha_subsanacion'] ?? null,
                $acta->fecha_acta,
                'fecha registrada de subsanación'
            );

            $this->verificarOrigenSubsanacion(
                $acta,
                $cursoId,
                $estudianteId,
                $asignaturaId,
                $esperada,
                $traza
            );

            $identificadores[$subsanacionId] =
                $subsanacionId;

            $cursosUtilizados[$cursoId] = true;

        }

        $identificadores = array_values(
            $identificadores
        );

        sort($identificadores, SORT_NUMERIC);

        return $identificadores;

    }

    /*
    |--------------------------------------------------------------------------
    | Verificación del origen de la subsanación
    |--------------------------------------------------------------------------
    */

    private function verificarOrigenSubsanacion(
        Acta $actaSubsanacion,
        int $cursoId,
        int $estudianteId,
        int $asignaturaId,
        array $esperada,
        array $traza
    ): void {

        $origen =
            $esperada['origen_subsanacion'] ?? null;

        if (
            !is_array($origen)
            || ($origen['integridad_verificada'] ?? false)
                !== true
            || ($origen['vinculo_explicito'] ?? false)
                !== true
            || ($traza['origen_subsanacion'] ?? null)
                !== $origen
        ) {

            throw new DomainException(
                'La trazabilidad del curso de origen '
                . 'no es válida.'
            );

        }

        $curso = CursoDesaprobado::query()
            ->whereKey($cursoId)
            ->lockForUpdate()
            ->first();

        if (
            !$curso
            || !$curso->activo
            || (int) $curso->asignatura_id !== $asignaturaId
        ) {

            throw new DomainException(
                'El curso desaprobado de origen '
                . 'no está disponible o no coincide.'
            );

        }

        $relacion = ActaEstudiante::query()
            ->whereKey($curso->acta_estudiante_id)
            ->lockForUpdate()
            ->first();

        if (
            !$relacion
            || !$relacion->activo
            || (int) $relacion->estudiante_id
                !== $estudianteId
        ) {

            throw new DomainException(
                'El curso de origen no corresponde '
                . 'al estudiante confirmado.'
            );

        }

        $actaOrigen = Acta::query()
            ->whereKey($relacion->acta_id)
            ->lockForUpdate()
            ->first();

        if (
            !$actaOrigen
            || !$actaOrigen->activo
            || (int) $actaOrigen->id
                === (int) $actaSubsanacion->id
        ) {

            throw new DomainException(
                'El acta histórica de origen no es válida.'
            );

        }

        $this->verificarTipoActa(
            $actaOrigen,
            false
        );

        $this->verificarTipoActa(
            $actaSubsanacion,
            true
        );

        foreach ([
            'institucion_educativa_id',
            'nivel_id',
            'grado_id',
        ] as $campo) {

            if (
                (int) $actaOrigen->{$campo}
                    !== (int) $actaSubsanacion->{$campo}
                || (int) ($origen[$campo] ?? 0)
                    !== (int) $actaOrigen->{$campo}
            ) {

                throw new DomainException(
                    'El acta de origen presenta '
                    . 'una discrepancia en: ' . $campo . '.'
                );

            }

        }

        $identificadoresEsperados = [

            'curso_desaprobado_id' => $cursoId,

            'acta_estudiante_id' => (int) $relacion->id,

            'acta_origen_id' => (int) $actaOrigen->id,

            'estudiante_id' => $estudianteId,

            'asignatura_id' => $asignaturaId,

        ];

        foreach (
            $identificadoresEsperados
            as $campo => $identificador
        ) {

            if (
                $this->validarIdentificador(
                    $origen[$campo] ?? null,
                    $campo
                ) !== $identificador
            ) {

                throw new DomainException(
                    'La trazabilidad del origen no coincide '
                    . 'en el campo: ' . $campo . '.'
                );

            }

        }

        if (
            (int) ($traza['acta_origen_id'] ?? 0)
            !== (int) $actaOrigen->id
        ) {

            throw new DomainException(
                'El acta de origen registrada no coincide.'
            );

        }

        $anioOrigen = $this->integridad->validarAnio(
            $actaOrigen->anio
        );

        $anioSubsanacion = $this->integridad->validarAnio(
            $actaSubsanacion->anio
        );

        if (
            $anioOrigen > $anioSubsanacion
            || (int) ($origen['anio_origen'] ?? 0)
                !== $anioOrigen
            || (int) ($origen['anio_subsanacion'] ?? 0)
                !== $anioSubsanacion
        ) {

            throw new DomainException(
                'Los años académicos del origen '
                . 'y la subsanación no son compatibles.'
            );

        }

        $this->compararTexto(
            $actaOrigen->numero_acta,
            $origen['numero_acta_origen'] ?? null,
            'número del acta de origen'
        );

        $this->compararFecha(
            $actaOrigen->fecha_acta,
            $origen['fecha_acta_origen'] ?? null,
            'fecha del acta de origen'
        );

        $this->compararFecha(
            $actaSubsanacion->fecha_acta,
            $origen['fecha_subsanacion'] ?? null,
            'fecha del acta de subsanación'
        );

        $fechaOrigen = $this->normalizarFecha(
            $actaOrigen->fecha_acta
        );

        $fechaSubsanacion = $this->normalizarFecha(
            $actaSubsanacion->fecha_acta
        );

        if (
            $fechaOrigen !== null
            && $fechaSubsanacion !== null
            && $fechaOrigen > $fechaSubsanacion
        ) {

            throw new DomainException(
                'La fecha de subsanación es anterior '
                . 'a la fecha del acta histórica de origen.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Verificación del tipo de acta
    |--------------------------------------------------------------------------
    */

    private function verificarTipoActa(
        Acta $acta,
        bool $debeSerSubsanacion
    ): void {

        $tipo = TipoActa::query()
            ->whereKey($acta->tipo_acta_id)
            ->lockForUpdate()
            ->first();

        if (!$tipo || !$tipo->activo) {

            throw new DomainException(
                'El tipo de acta no está disponible.'
            );

        }

        $nombre = mb_strtolower(
            trim((string) $tipo->nombre),
            'UTF-8'
        );

        $esSubsanacion =
            $nombre === 'acta de subsanación';

        if ($esSubsanacion !== $debeSerSubsanacion) {

            throw new DomainException(
                'El tipo de acta no coincide '
                . 'con la clasificación documental.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar asignaturas activas
    |--------------------------------------------------------------------------
    */

    private function verificarAsignaturasActivas(
        array $identificadores
    ): void {

        $identificadores = array_values(
            array_unique($identificadores)
        );

        if ($identificadores === []) {

            return;

        }

        sort($identificadores, SORT_NUMERIC);

        $asignaturas = Asignatura::query()
            ->whereIn('id', $identificadores)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if (
            $asignaturas->count()
            !== count($identificadores)
        ) {

            throw new DomainException(
                'Una o más asignaturas confirmadas '
                . 'ya no existen.'
            );

        }

        foreach ($asignaturas as $asignatura) {

            if (!$asignatura->activo) {

                throw new DomainException(
                    'Una o más asignaturas confirmadas '
                    . 'se encuentran inactivas.'
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Obtener listas académicas
    |--------------------------------------------------------------------------
    */

    private function obtenerListaAcademica(
        array $datos,
        string $campo
    ): array {

        $lista = array_key_exists($campo, $datos)
            ? $datos[$campo]
            : [];

        if (
            !is_array($lista)
            || !array_is_list($lista)
            || count($lista) > self::MAX_ASIGNATURAS
        ) {

            throw new DomainException(
                'La estructura académica no es válida: '
                . $campo . '.'
            );

        }

        return $lista;

    }

    /*
    |--------------------------------------------------------------------------
    | Indexar filas académicas
    |--------------------------------------------------------------------------
    */

    private function indexarFilasAcademicas(
        array $filas,
        string $campo
    ): array {

        $indexadas = [];

        foreach ($filas as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una fila inválida en: '
                    . $campo . '.'
                );

            }

            $valor = $fila['indice'] ?? null;

            if (!is_int($valor) && !is_string($valor)) {

                throw new DomainException(
                    'Existe un índice inválido en: '
                    . $campo . '.'
                );

            }

            $indice = filter_var(
                $valor,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' =>
                            self::MAX_ASIGNATURAS - 1,
                    ],
                ]
            );

            if (
                $indice === false
                || isset($indexadas[$indice])
            ) {

                throw new DomainException(
                    'Existe un índice duplicado o inválido en: '
                    . $campo . '.'
                );

            }

            $indexadas[$indice] = $fila;

        }

        ksort($indexadas, SORT_NUMERIC);

        return $indexadas;

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar cantidades registradas
    |--------------------------------------------------------------------------
    */

    private function verificarCantidad(
        array $resultado,
        string $campo,
        int $cantidad
    ): void {

        if (!array_key_exists($campo, $resultado)) {

            if ($cantidad === 0) {

                return;

            }

            throw new DomainException(
                'Falta la cantidad académica registrada: '
                . $campo . '.'
            );

        }

        if (
            !is_int($resultado[$campo])
            || $resultado[$campo] !== $cantidad
        ) {

            throw new DomainException(
                'La cantidad académica no coincide: '
                . $campo . '.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar identificadores registrados
    |--------------------------------------------------------------------------
    */

    private function verificarIdsRegistrados(
        array $resultado,
        string $campo,
        array $esperados
    ): void {

        $registrados = $this->obtenerListaAcademica(
            $resultado,
            $campo
        );

        $normalizados = [];

        foreach ($registrados as $identificador) {

            $normalizados[] =
                $this->validarIdentificador(
                    $identificador,
                    $campo
                );

        }

        if (
            count($normalizados)
            !== count(array_unique($normalizados))
        ) {

            throw new DomainException(
                'Existen identificadores duplicados en: '
                . $campo . '.'
            );

        }

        sort($normalizados, SORT_NUMERIC);

        sort($esperados, SORT_NUMERIC);

        if ($normalizados !== $esperados) {

            throw new DomainException(
                'Los identificadores registrados no coinciden: '
                . $campo . '.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Obtener identificadores de estudiantes
    |--------------------------------------------------------------------------
    */

    private function obtenerIdsEstudiantes(
        array $estudiantes
    ): array {

        if (
            count($estudiantes) < 1
            || count($estudiantes) > 500
        ) {

            throw new DomainException(
                'La cantidad de estudiantes no es válida.'
            );

        }

        $identificadores = [];

        foreach ($estudiantes as $estudiante) {

            if (!is_array($estudiante)) {

                throw new DomainException(
                    'La información de un estudiante no es válida.'
                );

            }

            $identificadores[] =
                $this->validarIdentificador(
                    $estudiante['estudiante_id'] ?? null,
                    'estudiante'
                );

        }

        if (
            count($identificadores)
            !== count(array_unique($identificadores))
        ) {

            throw new DomainException(
                'La persistencia contiene estudiantes duplicados.'
            );

        }

        sort($identificadores, SORT_NUMERIC);

        return $identificadores;

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar estudiantes activos
    |--------------------------------------------------------------------------
    */

    private function verificarEstudiantesActivos(
        array $identificadores
    ): void {

        $estudiantes = Estudiante::query()
            ->whereIn('id', $identificadores)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if (
            $estudiantes->count()
            !== count($identificadores)
        ) {

            throw new DomainException(
                'Uno o más estudiantes almacenados ya no existen.'
            );

        }

        foreach ($estudiantes as $estudiante) {

            if (!$estudiante->activo) {

                throw new DomainException(
                    'Uno o más estudiantes asociados '
                    . 'se encuentran inactivos.'
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de periodos académicos
    |--------------------------------------------------------------------------
    */

    private function normalizarPeriodos(
        array $periodos
    ): array {

        if (
            count($periodos) < 1
            || count($periodos) > 30
        ) {

            throw new DomainException(
                'La cantidad de periodos académicos no es válida.'
            );

        }

        $normalizados = [];

        foreach ($periodos as $periodo) {

            if (!is_array($periodo)) {

                throw new DomainException(
                    'La información de un periodo académico '
                    . 'no es válida.'
                );

            }

            $gradoId = $this->validarIdentificador(
                $periodo['grado_id'] ?? null,
                'grado académico'
            );

            $anio = $this->integridad->validarAnio(
                $periodo['anio'] ?? null
            );

            $clave = $gradoId . ':' . $anio;

            if (array_key_exists(
                $clave,
                $normalizados
            )) {

                throw new DomainException(
                    'Existen periodos académicos duplicados.'
                );

            }

            $normalizados[$clave] = [

                'grado_id' => $gradoId,

                'anio' => $anio,

            ];

        }

        $normalizados = array_values(
            $normalizados
        );

        usort(
            $normalizados,
            static function (
                array $primero,
                array $segundo
            ): int {

                return [
                    $primero['grado_id'],
                    $primero['anio'],
                ] <=> [
                    $segundo['grado_id'],
                    $segundo['anio'],
                ];

            }
        );

        return $normalizados;

    }

    /*
    |--------------------------------------------------------------------------
    | Validar identificadores
    |--------------------------------------------------------------------------
    */

    private function validarIdentificador(
        mixed $valor,
        string $campo
    ): int {

        if (!is_int($valor) && !is_string($valor)) {

            throw new DomainException(
                'Identificador inválido: ' . $campo . '.'
            );

        }

        $identificador = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($identificador === false) {

            throw new DomainException(
                'Identificador inválido: ' . $campo . '.'
            );

        }

        return (int) $identificador;

    }

    /*
    |--------------------------------------------------------------------------
    | Comparar información textual
    |--------------------------------------------------------------------------
    */

    private function compararTexto(
        mixed $actual,
        mixed $esperado,
        string $campo
    ): void {

        $actual = $this->normalizarTexto($actual);

        $esperado = $this->normalizarTexto($esperado);

        if ($actual !== $esperado) {

            throw new DomainException(
                'La información almacenada no coincide '
                . 'en el campo: ' . $campo . '.'
            );

        }

    }

    private function normalizarTexto(
        mixed $valor
    ): ?string {

        if ($valor === null) {

            return null;

        }

        if (!is_string($valor) && !is_int($valor)) {

            throw new DomainException(
                'Se encontró información textual inválida.'
            );

        }

        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;

    }

    /*
    |--------------------------------------------------------------------------
    | Comparar fechas documentales
    |--------------------------------------------------------------------------
    */

    private function compararFecha(
        mixed $actual,
        mixed $esperado,
        string $campo
    ): void {

        $actual = $this->normalizarFecha($actual);

        $esperado = $this->normalizarFecha($esperado);

        if ($actual !== $esperado) {

            throw new DomainException(
                'La fecha almacenada no coincide '
                . 'en el campo: ' . $campo . '.'
            );

        }

    }

    private function normalizarFecha(
        mixed $valor
    ): ?string {

        if ($valor === null || $valor === '') {

            return null;

        }

        if ($valor instanceof \DateTimeInterface) {

            return $valor->format('Y-m-d');

        }

        if (!is_string($valor)) {

            throw new DomainException(
                'La fecha documental no es válida.'
            );

        }

        $valor = trim($valor);

        if (!preg_match(
            '/^(\d{4})-(\d{2})-(\d{2})$/',
            $valor,
            $partes
        )) {

            throw new DomainException(
                'El formato de fecha documental no es válido.'
            );

        }

        if (!checkdate(
            (int) $partes[2],
            (int) $partes[3],
            (int) $partes[1]
        )) {

            throw new DomainException(
                'La fecha documental no existe.'
            );

        }

        return $valor;

    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de observaciones
    |--------------------------------------------------------------------------
    */

    private function normalizarObservacion(
        ?string $observacion
    ): ?string {

        if ($observacion === null) {

            return null;

        }

        $observacion = trim($observacion);

        if ($observacion === '') {

            return null;

        }

        if (mb_strlen($observacion) > 10000) {

            throw new DomainException(
                'La observación de cierre supera '
                . 'los 10000 caracteres permitidos.'
            );

        }

        return $observacion;

    }

}