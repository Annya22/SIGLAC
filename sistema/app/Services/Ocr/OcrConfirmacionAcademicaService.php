<?php

namespace App\Services\Ocr;

use App\Models\Digitalizacion;
use App\Models\Estudiante;
use App\Models\ProcesamientoOcr;
use DomainException;

class OcrConfirmacionAcademicaService
{
    private const TIPOS_ACTA = [
        'acta_historica',
        'acta_subsanacion',
    ];

    private const CAMPOS_IDENTIDAD = [
        'dni',
        'apellido_paterno',
        'apellido_materno',
        'nombres',
        'nombre_completo',
        'codigo_estudiante',
    ];

    public function __construct(
        private OcrIntegridadAcademicaService $integridad,
        private OcrAutocompletadoService $autocompletado,
        private OcrCoincidenciasService $coincidencias
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Preparación de la confirmación académica
    |--------------------------------------------------------------------------
    */

    public function preparar(
        Digitalizacion $digitalizacion
    ): array {

        $this->validarProcesamientoInactivo(
            $digitalizacion
        );

        $propuesta = $this->autocompletado->preparar(
            $digitalizacion
        );

        $version = $propuesta['revision_version'];

        $revision = $this->integridad->validarDocumento(
            $digitalizacion,
            $version
        );

        return [
            'schema_version' => 1,

            'digitalizacion_id' =>
                (int) $digitalizacion->id,

            'tipo_documento' =>
                $digitalizacion->tipo_documento,

            'revision_version' => $version,

            'revision' => $revision,

            'propuesta' => $propuesta,

            'seleccion' => $this->prepararSeleccion(
                $propuesta
            ),

            'requiere_confirmacion' => true,

            'permite_almacenamiento' => false,
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de procesamiento OCR activo
    |--------------------------------------------------------------------------
    */

    public function validarProcesamientoInactivo(
        Digitalizacion $digitalizacion
    ): void {

        if (!$digitalizacion->exists) {

            throw new DomainException(
                'El documento digitalizado no existe.'
            );

        }

        $procesamientoActivo = ProcesamientoOcr::query()
            ->where(
                'digitalizacion_id',
                $digitalizacion->id
            )
            ->where(function ($query) {

                $query->whereIn(
                    'estado',
                    ProcesamientoOcr::ESTADOS_ACTIVOS
                )
                ->orWhere('bloqueo_activo', true);

            })
            ->exists();

        if ($procesamientoActivo) {

            throw new DomainException(
                'Existe un procesamiento OCR activo. '
                . 'No se puede confirmar el documento.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Preparación de selecciones iniciales
    |--------------------------------------------------------------------------
    */

    private function prepararSeleccion(
        array $propuesta
    ): array {

        $seleccion = [
            'institucion_educativa_id' =>
                $propuesta['institucion']['seleccionado_id']
                ?? null,

            'nivel_id' =>
                $propuesta['nivel']['seleccionado_id']
                ?? null,

            'grado_id' =>
                $propuesta['grado']['seleccionado_id']
                ?? null,

            'estudiante_id' => null,

            'estudiantes' => [],

            'periodos_academicos' => [],

            'asignaturas' => [],

            'confirmado' => false,

            'justificacion' => null,
        ];

        foreach (
            $propuesta['estudiantes'] ?? []
            as $fila
        ) {

            $coincidencia =
                $fila['coincidencia'] ?? [];

            $seleccion['estudiantes'][] = [
                'indice' => (int) $fila['indice'],

                'estudiante_id' =>
                    $coincidencia['seleccionado_id']
                    ?? null,

                'confirmado' => false,

                'justificacion' => null,
            ];

        }

        foreach (
            $propuesta['periodos_academicos'] ?? []
            as $periodo
        ) {

            $seleccion['periodos_academicos'][] = [
                'indice' => (int) $periodo['indice'],

                'grado_id' =>
                    $periodo['grado']['seleccionado_id']
                    ?? null,

                'anio' =>
                    $periodo['anio_revisado']
                    ?? null,

                'confirmado' => false,

                'justificacion' => null,
            ];

        }

        foreach (
            $propuesta['asignaturas'] ?? []
            as $asignatura
        ) {

            $seleccion['asignaturas'][] = [
                'indice' => (int) $asignatura['indice'],

                'asignatura_id' =>
                    $asignatura['coincidencia']['seleccionado_id']
                    ?? null,

                'curso_desaprobado_id' => null,

                'confirmado' => false,

                'justificacion' => null,
            ];

        }

        if (
            $propuesta['tipo_documento']
            === 'certificado_historico'
        ) {

            $seleccion['estudiante_id'] =
                $seleccion['estudiantes'][0]['estudiante_id']
                ?? null;

        }

        return $seleccion;

    }

    /*
    |--------------------------------------------------------------------------
    | Confirmación conjunta
    |--------------------------------------------------------------------------
    */

    public function confirmar(
        Digitalizacion $digitalizacion,
        string $version,
        array $seleccion
    ): array {

        $revision = $this->integridad->validarDocumento(
            $digitalizacion,
            $version
        );

        $this->validarProcesamientoInactivo(
            $digitalizacion
        );

        if (
            ($seleccion['confirmado'] ?? false)
            !== true
        ) {

            throw new DomainException(
                'Debe confirmar expresamente '
                . 'la seleccion academica.'
            );

        }

        $propuesta = $this->autocompletado->preparar(
            $digitalizacion
        );

        $resultado = $this->integridad->validarSeleccion(
            $digitalizacion,
            $version,
            $seleccion
        );

        $justificacionGeneral =
            $this->normalizarJustificacion(
                $seleccion['justificacion'] ?? null
            );

        $decisiones = [];

        /*
        |--------------------------------------------------------------------------
        | Confirmación de institución educativa
        |--------------------------------------------------------------------------
        */

        $decisiones['institucion'] =
            $this->confirmarCatalogo(
                'institucion educativa',

                $resultado['institucion_educativa_id'],

                $propuesta['institucion'],

                $justificacionGeneral
            );

        /*
        |--------------------------------------------------------------------------
        | Confirmación de nivel educativo
        |--------------------------------------------------------------------------
        */

        $decisiones['nivel'] =
            $this->confirmarCatalogo(
                'nivel educativo',

                $resultado['nivel_id'],

                $propuesta['nivel'],

                $justificacionGeneral
            );

        /*
        |--------------------------------------------------------------------------
        | Confirmación de documentos de tipo acta
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ACTA,
                true
            )
        ) {

            $decisiones['grado'] =
                $this->confirmarCatalogo(
                    'grado academico',

                    $resultado['grado_id'],

                    $propuesta['grado'],

                    $justificacionGeneral
                );

            $decisiones['estudiantes'] =
                $this->confirmarEstudiantes(
                    $revision['students'],

                    $propuesta['estudiantes'],

                    $seleccion['estudiantes']
                );

        }

        /*
        |--------------------------------------------------------------------------
        | Confirmación de documentos de tipo certificado
        |--------------------------------------------------------------------------
        */

        if (
            $digitalizacion->tipo_documento
            === 'certificado_historico'
        ) {

            $filasCertificado =
                $seleccion['estudiantes'] ?? [];

            if (
                !is_array($filasCertificado)
                || count($filasCertificado) !== 1
            ) {

                throw new DomainException(
                    'Debe confirmar exactamente '
                    . 'un estudiante para el certificado.'
                );

            }

            $filaCertificado =
                array_values($filasCertificado)[0];

            if (!is_array($filaCertificado)) {

                throw new DomainException(
                    'La seleccion del estudiante '
                    . 'del certificado no es valida.'
                );

            }

            $idFila = $this->validarId(
                $filaCertificado['estudiante_id']
                ?? null
            );

            if (
                $idFila !== $resultado['estudiante_id']
            ) {

                throw new DomainException(
                    'El estudiante confirmado no coincide '
                    . 'con el seleccionado para el certificado.'
                );

            }

            $decisiones['estudiantes'] =
                $this->confirmarEstudiantes(
                    [$revision['fields']],

                    $propuesta['estudiantes'],

                    $filasCertificado
                );

            $decisiones['periodos_academicos'] =
                $this->confirmarPeriodos(
                    $revision['academic_periods'],

                    $propuesta['periodos_academicos'],

                    $seleccion['periodos_academicos']
                );

        }

        /*
        |--------------------------------------------------------------------------
        | Confirmación de asignaturas y resultados académicos
        |--------------------------------------------------------------------------
        */

        $asignaturasConfirmadas =
            $this->integridad->validarAsignaturasSeleccionadas(
                $digitalizacion->tipo_documento,

                $revision,

                $seleccion,

                $resultado
            );

        /*
        | Reutilizar las propuestas generadas por el servicio
        | de autocompletado academico.
        |
        | La preparacion y la confirmacion deben utilizar
        | los mismos criterios de coincidencia.
        */

        $propuestasAsignaturas =
            $propuesta['asignaturas'];

        $decisiones['asignaturas'] =
            $this->confirmarAsignaturas(
                $asignaturasConfirmadas,

                $propuestasAsignaturas,

                $seleccion['asignaturas'] ?? []
            );

        $resultado['asignaturas'] =
            $asignaturasConfirmadas;

        /*
        |--------------------------------------------------------------------------
        | Clasificación de registros académicos
        |--------------------------------------------------------------------------
        |
        | Esta clasificación no realiza escrituras.
        |
        | Las calificaciones se conservan como texto.
        | No se deducen resultados a partir de las notas.
        |
        */

        $resultado['cursos_desaprobados'] =
            array_values(
                array_filter(
                    $asignaturasConfirmadas,

                    static fn (array $fila): bool =>
                        ($fila['es_curso_desaprobado'] ?? false)
                        === true
                )
            );

        $resultado['subsanaciones'] =
            array_values(
                array_filter(
                    $asignaturasConfirmadas,

                    static fn (array $fila): bool =>
                        ($fila['es_subsanacion'] ?? false)
                        === true
                )
            );

        return [
            'schema_version' => 1,

            'digitalizacion_id' =>
                (int) $digitalizacion->id,

            'tipo_documento' =>
                $digitalizacion->tipo_documento,

            'revision_version' => $version,

            'datos_academicos' => $resultado,

            'decisiones' => $decisiones,

            'justificacion' =>
                $justificacionGeneral,

            'confirmado' => true,

            'persistido' => false,
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Confirmación individual de asignaturas
    |--------------------------------------------------------------------------
    */

    private function confirmarAsignaturas(
        array $confirmadas,
        array $propuestas,
        array $seleccionadas
    ): array {

        $cantidad = count($confirmadas);

        $propuestas = $this->indexarFilas(
            $propuestas,
            $cantidad,
            'propuestas de asignaturas'
        );

        $seleccionadas = $this->indexarFilas(
            $seleccionadas,
            $cantidad,
            'asignaturas'
        );

        $decisiones = [];

        foreach ($confirmadas as $indice => $asignatura) {

            $fila = $seleccionadas[$indice];

            if (
                ($fila['confirmado'] ?? false)
                !== true
            ) {

                throw new DomainException(
                    'Debe confirmar la asignatura de la fila '
                    . ($indice + 1)
                    . '.'
                );

            }

            $asignaturaId = $this->validarId(
                $fila['asignatura_id'] ?? null
            );

            if (
                $asignaturaId
                !== $asignatura['asignatura_id']
            ) {

                throw new DomainException(
                    'La asignatura seleccionada no coincide '
                    . 'con la asignatura validada.'
                );

            }

            $justificacion =
                $this->normalizarJustificacion(
                    $fila['justificacion'] ?? null
                );

            $coincidencia =
                $propuestas[$indice]['coincidencia']
                ?? [];

            $decision = $this->confirmarCatalogo(
                'asignatura de la fila ' . ($indice + 1),

                $asignaturaId,

                $coincidencia,

                $justificacion
            );

            $decisiones[] = array_merge(
                $decision,
                [
                    'indice' => $indice,

                    'asignatura_id' =>
                        $asignaturaId,

                    'asignatura_revisada' =>
                        $asignatura['asignatura_revisada'],

                    'asignatura_registrada' =>
                        $asignatura['asignatura_registrada'],

                    'estudiante_id' =>
                        $asignatura['estudiante_id'],

                    'grado_id' =>
                        $asignatura['grado_id'],

                    'anio' =>
                        $asignatura['anio'],

                    'calificacion' =>
                        $asignatura['calificacion'],

                    'resultado' =>
                        $asignatura['resultado'],

                    'observacion' =>
                        $asignatura['observacion'],

                    'requiere_vinculo_curso_desaprobado' =>
                        $asignatura[
                            'requiere_vinculo_curso_desaprobado'
                        ],

                    'confirmado' => true,
                ]
            );

        }

        return $decisiones;

    }

    /*
    |--------------------------------------------------------------------------
    | Confirmación de registros de catálogo
    |--------------------------------------------------------------------------
    */

    private function confirmarCatalogo(
        string $campo,
        int $seleccionadoId,
        array $coincidencia,
        ?string $justificacion
    ): array {

        $idPropuesto =
            $coincidencia['seleccionado_id'] ?? null;

        $esExacta =
            ($coincidencia['estado'] ?? null)
            === OcrCoincidenciasService::EXACTA

            && $idPropuesto !== null

            && (int) $idPropuesto === $seleccionadoId;

        if (!$esExacta && $justificacion === null) {

            throw new DomainException(
                'Debe justificar la seleccion manual de '
                . $campo . '.'
            );

        }

        return [
            'campo' => $campo,

            'registro_id' => $seleccionadoId,

            'estado_coincidencia' =>
                $coincidencia['estado']
                ?? 'sin_coincidencia',

            'origen' =>
                $esExacta
                    ? 'coincidencia_exacta'
                    : 'seleccion_manual',

            'justificacion' =>
                $esExacta
                    ? null
                    : $justificacion,
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Confirmación individual de estudiantes
    |--------------------------------------------------------------------------
    */

    private function confirmarEstudiantes(
        array $revisados,
        array $propuestas,
        array $seleccionados
    ): array {

        $revisados = array_values($revisados);

        $seleccionados = $this->indexarFilas(
            $seleccionados,
            count($revisados),
            'estudiantes'
        );

        $propuestas = $this->indexarFilas(
            $propuestas,
            count($revisados),
            'propuestas de estudiantes'
        );

        $resultado = [];

        $idsUtilizados = [];

        $dniUtilizados = [];

        foreach ($revisados as $indice => $revisado) {

            if (!is_array($revisado)) {

                throw new DomainException(
                    'La fila revisada del estudiante '
                    . ($indice + 1)
                    . ' no tiene una estructura valida.'
                );

            }

            $fila = $seleccionados[$indice];

            if (
                ($fila['confirmado'] ?? false)
                !== true
            ) {

                throw new DomainException(
                    'Debe confirmar el estudiante de la fila '
                    . ($indice + 1) . '.'
                );

            }

            $estudianteId = $this->validarId(
                $fila['estudiante_id'] ?? null
            );

            if (isset($idsUtilizados[$estudianteId])) {

                throw new DomainException(
                    'El mismo estudiante fue seleccionado '
                    . 'en mas de una fila.'
                );

            }

            $idsUtilizados[$estudianteId] = true;

            $estudiante =
                $this->integridad->validarEstudiante(
                    $estudianteId
                );

            $dni = $this->texto(
                $revisado['dni'] ?? null
            );

            if ($dni !== null) {

                if (isset($dniUtilizados[$dni])) {

                    throw new DomainException(
                        'Existe un DNI duplicado en la revision. '
                        . 'Corrija el borrador antes de confirmar.'
                    );

                }

                $dniUtilizados[$dni] = true;

            }

            $this->validarDni(
                $revisado,
                $estudiante,
                $indice
            );

            $diferencias =
                $this->compararIdentidad(
                    $revisado,
                    $estudiante
                );

            $coincidencia =
                $propuestas[$indice]['coincidencia']
                ?? [];

            $idPropuesto =
                $coincidencia['seleccionado_id']
                ?? null;

            $esExacta =
                ($coincidencia['estado'] ?? null)
                === OcrCoincidenciasService::EXACTA

                && $idPropuesto !== null

                && (int) $idPropuesto === $estudianteId

                && $diferencias === [];

            $justificacion =
                $this->normalizarJustificacion(
                    $fila['justificacion'] ?? null
                );

            if (
                !$esExacta
                && $justificacion === null
            ) {

                throw new DomainException(
                    'Debe justificar la seleccion manual '
                    . 'del estudiante de la fila '
                    . ($indice + 1) . '.'
                );

            }

            $identidadRevisada = [];

            foreach (
                self::CAMPOS_IDENTIDAD as $campo
            ) {

                $identidadRevisada[$campo] =
                    $this->texto(
                        $revisado[$campo] ?? null
                    );

            }

            $resultado[] = [
                'indice' => $indice,

                'estudiante_id' => $estudianteId,

                'estado_coincidencia' =>
                    $coincidencia['estado']
                    ?? 'sin_coincidencia',

                'origen' =>
                    $esExacta
                        ? 'coincidencia_exacta'
                        : 'seleccion_manual',

                'identidad_revisada' =>
                    $identidadRevisada,

                'identidad_seleccionada' => [
                    'tipo_documento' =>
                        $estudiante->tipo_documento,

                    'numero_documento' =>
                        $estudiante->numero_documento,

                    'apellido_paterno' =>
                        $estudiante->apellido_paterno,

                    'apellido_materno' =>
                        $estudiante->apellido_materno,

                    'nombres' =>
                        $estudiante->nombres,
                ],

                'diferencias' => $diferencias,

                'justificacion' =>
                    $esExacta
                        ? null
                        : $justificacion,

                'confirmado' => true,
            ];

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Protección de identidad mediante DNI
    |--------------------------------------------------------------------------
    */

    private function validarDni(
        array $revisado,
        Estudiante $estudiante,
        int $indice
    ): void {

        $dni = $this->texto(
            $revisado['dni'] ?? null
        );

        if ($dni === null) {

            return;

        }

        if (!preg_match('/^\d{8}$/D', $dni)) {

            throw new DomainException(
                'El DNI de la fila '
                . ($indice + 1)
                . ' no tiene un formato valido.'
            );

        }

        $tipoDocumento =
            $this->coincidencias->normalizar(
                $estudiante->tipo_documento
            );

        $numeroDocumento = $this->texto(
            $estudiante->numero_documento
        );

        if (
            $tipoDocumento !== 'DNI'
            || $numeroDocumento !== $dni
        ) {

            throw new DomainException(
                'El DNI del estudiante seleccionado '
                . 'no coincide con la fila '
                . ($indice + 1)
                . '. Corrija la revision documental '
                . 'antes de continuar.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Comparación de nombres y apellidos
    |--------------------------------------------------------------------------
    */

    public function compararIdentidad(
        array $revisado,
        Estudiante $estudiante
    ): array {

        $diferencias = [];

        $campos = [
            'apellido_paterno',
            'apellido_materno',
            'nombres',
        ];

        foreach ($campos as $campo) {

            $valorRevisado = $this->texto(
                $revisado[$campo] ?? null
            );

            if ($valorRevisado === null) {

                continue;

            }

            $valorRegistrado = $this->texto(
                $estudiante->{$campo}
            );

            if (
                $this->coincidencias->normalizar(
                    $valorRevisado
                )

                !==

                $this->coincidencias->normalizar(
                    $valorRegistrado
                )
            ) {

                $diferencias[] = [
                    'campo' => $campo,

                    'revisado' => $valorRevisado,

                    'registrado' => $valorRegistrado,
                ];

            }

        }

        $nombreCompleto = $this->texto(
            $revisado['nombre_completo'] ?? null
        );

        if ($nombreCompleto !== null) {

            $apellidosPrimero = implode(
                ' ',
                [
                    $estudiante->apellido_paterno,
                    $estudiante->apellido_materno,
                    $estudiante->nombres,
                ]
            );

            $nombresPrimero = implode(
                ' ',
                [
                    $estudiante->nombres,
                    $estudiante->apellido_paterno,
                    $estudiante->apellido_materno,
                ]
            );

            $normalizado =
                $this->coincidencias->normalizar(
                    $nombreCompleto
                );

            $alternativas = [
                $this->coincidencias->normalizar(
                    $apellidosPrimero
                ),

                $this->coincidencias->normalizar(
                    $nombresPrimero
                ),
            ];

            if (
                !in_array(
                    $normalizado,
                    $alternativas,
                    true
                )
            ) {

                $diferencias[] = [
                    'campo' => 'nombre_completo',

                    'revisado' => $nombreCompleto,

                    'registrado' => trim(
                        $apellidosPrimero
                    ),
                ];

            }

        }

        return $diferencias;

    }

    /*
    |--------------------------------------------------------------------------
    | Confirmación individual de periodos académicos
    |--------------------------------------------------------------------------
    */

    private function confirmarPeriodos(
        array $revisados,
        array $propuestas,
        array $seleccionados
    ): array {

        $revisados = array_values($revisados);

        $seleccionados = $this->indexarFilas(
            $seleccionados,
            count($revisados),
            'periodos academicos'
        );

        $propuestas = $this->indexarFilas(
            $propuestas,
            count($revisados),
            'propuestas de periodos academicos'
        );

        $resultado = [];

        foreach ($revisados as $indice => $revisado) {

            if (!is_array($revisado)) {

                throw new DomainException(
                    'Existe un periodo revisado incorrecto.'
                );

            }

            $fila = $seleccionados[$indice];

            if (
                ($fila['confirmado'] ?? false)
                !== true
            ) {

                throw new DomainException(
                    'Debe confirmar el periodo academico '
                    . ($indice + 1) . '.'
                );

            }

            $gradoId = $this->validarId(
                $fila['grado_id'] ?? null
            );

            $anio = $this->integridad->validarAnio(
                $fila['anio'] ?? null
            );

            $anioRevisado =
                $this->integridad->validarAnio(
                    $revisado['anio'] ?? null
                );

            if ($anio !== $anioRevisado) {

                throw new DomainException(
                    'El anio seleccionado no coincide '
                    . 'con el periodo revisado '
                    . ($indice + 1)
                    . '. Corrija primero el borrador.'
                );

            }

            $justificacion =
                $this->normalizarJustificacion(
                    $fila['justificacion'] ?? null
                );

            $decision = $this->confirmarCatalogo(
                'grado del periodo '
                    . ($indice + 1),

                $gradoId,

                $propuestas[$indice]['grado'] ?? [],

                $justificacion
            );

            $resultado[] = [
                'indice' => $indice,

                'grado_id' => $gradoId,

                'grado_revisado' =>
                    $revisado['grado'] ?? null,

                'anio' => $anio,

                'decision' => $decision,

                'confirmado' => true,
            ];

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Correspondencia de filas
    |--------------------------------------------------------------------------
    |
    | Este método se utiliza para estudiantes, periodos
    | académicos y asignaturas.
    |
    | Los índices deben corresponder exactamente a las
    | filas existentes en la revisión documental.
    |
    */

    private function indexarFilas(
        array $filas,
        int $cantidadEsperada,
        string $nombre
    ): array {

        if (count($filas) !== $cantidadEsperada) {

            throw new DomainException(
                'La cantidad de filas de '
                . $nombre
                . ' no coincide con la revision.'
            );

        }

        $resultado = [];

        foreach ($filas as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una fila incorrecta en '
                    . $nombre . '.'
                );

            }

            $valor = $fila['indice'] ?? null;

            if (
                !is_int($valor)
                && !is_string($valor)
            ) {

                throw new DomainException(
                    'Existe un indice de fila incorrecto.'
                );

            }

            $indice = filter_var(
                $valor,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                    ],
                ]
            );

            if (
                $indice === false
                || $indice >= $cantidadEsperada
                || isset($resultado[$indice])
            ) {

                throw new DomainException(
                    'Existe un indice duplicado '
                    . 'o fuera de rango en '
                    . $nombre . '.'
                );

            }

            $resultado[$indice] = $fila;

        }

        ksort($resultado);

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de identificadores
    |--------------------------------------------------------------------------
    */

    private function validarId(
        mixed $valor
    ): int {

        if (
            !is_int($valor)
            && !is_string($valor)
        ) {

            throw new DomainException(
                'Debe seleccionar un registro valido.'
            );

        }

        $id = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        if ($id === false) {

            throw new DomainException(
                'El identificador seleccionado no es valido.'
            );

        }

        return $id;

    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de justificaciones
    |--------------------------------------------------------------------------
    */

    private function normalizarJustificacion(
        mixed $valor
    ): ?string {

        if ($valor === null) {

            return null;

        }

        if (!is_string($valor)) {

            throw new DomainException(
                'La justificacion debe ser un texto valido.'
            );

        }

        $valor = trim($valor);

        if ($valor === '') {

            return null;

        }

        if (
            mb_strlen($valor) < 10
            || mb_strlen($valor) > 2000
        ) {

            throw new DomainException(
                'La justificacion debe contener '
                . 'entre 10 y 2000 caracteres.'
            );

        }

        return $valor;

    }

    /*
    |--------------------------------------------------------------------------
    | Normalización básica de valores
    |--------------------------------------------------------------------------
    */

    private function texto(
        mixed $valor
    ): ?string {

        if (
            !is_string($valor)
            && !is_int($valor)
        ) {

            return null;

        }

        $valor = trim((string) $valor);

        return $valor === ''
            ? null
            : $valor;

    }
}