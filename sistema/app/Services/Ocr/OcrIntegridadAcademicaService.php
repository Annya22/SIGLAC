<?php

namespace App\Services\Ocr;

use App\Models\Asignatura;
use App\Models\Digitalizacion;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\InstitucionNivel;
use App\Models\Nivel;
use DomainException;

class OcrIntegridadAcademicaService
{
    private const TIPOS_ACTA = [
        'acta_historica',
        'acta_subsanacion',
    ];

    private const TIPOS_ADMITIDOS = [
        'acta_historica',
        'acta_subsanacion',
        'certificado_historico',
    ];

    private const MAX_ESTUDIANTES = 500;

    private const MAX_PERIODOS = 30;

    private const MAX_ASIGNATURAS = 3000;

    private const ANIO_MINIMO = 1800;

    private const RESULTADOS_ACADEMICOS = [
        'aprobado',
        'desaprobado',
        'promovido',
        'no_promovido',
        'retirado',
        'trasladado',
        'ausente',
        'no_presentado',
        'pendiente',
        'recuperacion',
        'subsanacion',
    ];

    private const CAMPOS_ASIGNATURA = [
        'estudiante_indice',
        'periodo_indice',
        'asignatura',
        'calificacion',
        'resultado',
        'observacion',
    ];

    /*
    |--------------------------------------------------------------------------
    | Validación del documento y de la revisión
    |--------------------------------------------------------------------------
    */

    public function validarDocumento(
        Digitalizacion $digitalizacion,
        string $version
    ): array {

        if (!$digitalizacion->exists) {

            throw new DomainException(
                'El documento digitalizado no existe.'
            );

        }

        if (!$digitalizacion->activo) {

            throw new DomainException(
                'El documento digitalizado se encuentra inactivo.'
            );

        }

        if (
            $digitalizacion->estado_ocr !== 'procesado'
        ) {

            throw new DomainException(
                'El procesamiento OCR debe finalizar correctamente.'
            );

        }

        if (
            $digitalizacion->estado_revision !== 'en_revision'
        ) {

            throw new DomainException(
                'El documento no se encuentra disponible '
                . 'para la confirmacion academica.'
            );

        }

        if (
            !in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ADMITIDOS,
                true
            )
        ) {

            throw new DomainException(
                'El tipo de documento no admite '
                . 'confirmacion academica.'
            );

        }

        $datos = $digitalizacion->datos_extraidos;

        if (!is_array($datos)) {

            throw new DomainException(
                'No existen resultados OCR disponibles.'
            );

        }

        if (
            !is_array($datos['normalizado'] ?? null)
            || !is_array($datos['extraccion'] ?? null)
        ) {

            throw new DomainException(
                'Los resultados originales del OCR '
                . 'no tienen una estructura valida.'
            );

        }

        $revision = $datos['revision'] ?? null;

        if (!is_array($revision)) {

            throw new DomainException(
                'Debe guardar la revision documental '
                . 'antes de continuar.'
            );

        }

        if (
            ($revision['schema_version'] ?? null) !== 1
        ) {

            throw new DomainException(
                'La estructura de la revision '
                . 'no es compatible.'
            );

        }

        $versionGuardada = $revision['version'] ?? null;

        if (
            !is_string($versionGuardada)
            || trim($versionGuardada) === ''
            || trim($version) === ''
            || !hash_equals($versionGuardada, $version)
        ) {

            throw new DomainException(
                'La revision documental ha cambiado. '
                . 'Actualice la informacion antes de confirmar.'
            );

        }

        if (
            !is_array($revision['fields'] ?? null)
            || !is_array($revision['students'] ?? null)
            || !is_array($revision['academic_periods'] ?? null)
        ) {

            throw new DomainException(
                'La revision documental contiene '
                . 'una estructura academica incorrecta.'
            );

        }

        if (
            !array_is_list($revision['students'])
            || !array_is_list($revision['academic_periods'])
        ) {

            throw new DomainException(
                'Los indices de la revision academica '
                . 'no tienen una estructura valida.'
            );

        }

        if (
            count($revision['students'])
            > self::MAX_ESTUDIANTES
        ) {

            throw new DomainException(
                'La revision supera el limite '
                . 'de estudiantes permitido.'
            );

        }

        if (
            count($revision['academic_periods'])
            > self::MAX_PERIODOS
        ) {

            throw new DomainException(
                'La revision supera el limite '
                . 'de periodos academicos permitido.'
            );

        }

        foreach ($revision['students'] as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una fila de estudiante incorrecta.'
                );

            }

        }

        foreach ($revision['academic_periods'] as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una fila de periodo incorrecta.'
                );

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Compatibilidad con revisiones anteriores
        |--------------------------------------------------------------------------
        */

        if (!array_key_exists('subjects', $revision)) {

            $revision['subjects'] = [];

        }

        $revision['subjects'] =
            $this->validarAsignaturasRevisadas(
                $digitalizacion->tipo_documento,
                $revision
            );

        return $revision;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de institución educativa
    |--------------------------------------------------------------------------
    */

    public function validarInstitucion(
        int $institucionId
    ): InstitucionEducativa {

        if ($institucionId <= 0) {

            throw new DomainException(
                'Debe seleccionar una institucion educativa valida.'
            );

        }

        $institucion = InstitucionEducativa::query()
            ->whereKey($institucionId)
            ->where('activo', true)
            ->first();

        if (!$institucion) {

            throw new DomainException(
                'La institucion educativa seleccionada '
                . 'no existe o se encuentra inactiva.'
            );

        }

        return $institucion;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de nivel educativo
    |--------------------------------------------------------------------------
    */

    public function validarNivel(
        int $institucionId,
        int $nivelId
    ): Nivel {

        $this->validarInstitucion($institucionId);

        if ($nivelId <= 0) {

            throw new DomainException(
                'Debe seleccionar un nivel educativo valido.'
            );

        }

        $nivel = Nivel::query()
            ->whereKey($nivelId)
            ->where('activo', true)
            ->first();

        if (!$nivel) {

            throw new DomainException(
                'El nivel educativo seleccionado '
                . 'no existe o se encuentra inactivo.'
            );

        }

        $relacionActiva = InstitucionNivel::query()
            ->where(
                'institucion_educativa_id',
                $institucionId
            )
            ->where('nivel_id', $nivelId)
            ->where('activo', true)
            ->exists();

        if (!$relacionActiva) {

            throw new DomainException(
                'El nivel educativo seleccionado '
                . 'no pertenece a la institucion educativa.'
            );

        }

        return $nivel;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de grado académico
    |--------------------------------------------------------------------------
    */

    public function validarGrado(
        int $nivelId,
        int $gradoId
    ): Grado {

        if ($nivelId <= 0 || $gradoId <= 0) {

            throw new DomainException(
                'Debe seleccionar un nivel y un grado validos.'
            );

        }

        $grado = Grado::query()
            ->whereKey($gradoId)
            ->where('nivel_id', $nivelId)
            ->where('activo', true)
            ->whereHas(
                'nivel',
                function ($query) {

                    $query->where('activo', true);

                }
            )
            ->first();

        if (!$grado) {

            throw new DomainException(
                'El grado seleccionado no existe, '
                . 'se encuentra inactivo o no corresponde '
                . 'al nivel educativo.'
            );

        }

        return $grado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de estudiante existente
    |--------------------------------------------------------------------------
    */

    public function validarEstudiante(
        int $estudianteId
    ): Estudiante {

        if ($estudianteId <= 0) {

            throw new DomainException(
                'Debe seleccionar un estudiante valido.'
            );

        }

        $estudiante = Estudiante::query()
            ->whereKey($estudianteId)
            ->where('activo', true)
            ->first();

        if (!$estudiante) {

            throw new DomainException(
                'El estudiante seleccionado no existe '
                . 'o se encuentra inactivo.'
            );

        }

        return $estudiante;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de asignatura existente
    |--------------------------------------------------------------------------
    */

    public function validarAsignatura(
        int $asignaturaId
    ): Asignatura {

        if ($asignaturaId <= 0) {

            throw new DomainException(
                'Debe seleccionar una asignatura valida.'
            );

        }

        $asignatura = Asignatura::query()
            ->whereKey($asignaturaId)
            ->where('activo', true)
            ->first();

        if (!$asignatura) {

            throw new DomainException(
                'La asignatura seleccionada no existe '
                . 'o se encuentra inactiva.'
            );

        }

        return $asignatura;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación del año académico
    |--------------------------------------------------------------------------
    */

    public function validarAnio(
        mixed $anio
    ): int {

        if (
            !is_int($anio)
            && !is_string($anio)
        ) {

            throw new DomainException(
                'El anio academico no es valido.'
            );

        }

        $valor = trim((string) $anio);

        if (!preg_match('/^\d{4}$/D', $valor)) {

            throw new DomainException(
                'El anio academico debe contener cuatro digitos.'
            );

        }

        $anioValidado = (int) $valor;

        if (
            $anioValidado < self::ANIO_MINIMO
            || $anioValidado > (int) date('Y')
        ) {

            throw new DomainException(
                'El anio academico se encuentra '
                . 'fuera del rango permitido.'
            );

        }

        return $anioValidado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de estudiantes seleccionados
    |--------------------------------------------------------------------------
    */

    public function validarEstudiantes(
        array $estudiantes
    ): array {

        if ($estudiantes === []) {

            throw new DomainException(
                'Debe seleccionar al menos un estudiante.'
            );

        }

        if (
            count($estudiantes) > self::MAX_ESTUDIANTES
        ) {

            throw new DomainException(
                'Se ha superado el limite de estudiantes.'
            );

        }

        $ids = [];

        foreach ($estudiantes as $indice => $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'La seleccion de estudiantes '
                    . 'contiene una fila incorrecta.'
                );

            }

            $estudianteId = $this->validarIdentificador(
                $fila['estudiante_id'] ?? null,
                'estudiante'
            );

            if (isset($ids[$estudianteId])) {

                throw new DomainException(
                    'Existe un estudiante duplicado '
                    . 'en la seleccion academica.'
                );

            }

            $ids[$estudianteId] = true;

        }

        $identificadores = array_keys($ids);

        $estudiantesEncontrados = Estudiante::query()
            ->whereIn('id', $identificadores)
            ->where('activo', true)
            ->get()
            ->keyBy('id');

        $resultado = [];

        foreach ($identificadores as $estudianteId) {

            $estudiante = $estudiantesEncontrados
                ->get($estudianteId);

            if (!$estudiante) {

                throw new DomainException(
                    'Uno de los estudiantes seleccionados '
                    . 'no existe o se encuentra inactivo.'
                );

            }

            $resultado[] = [
                'estudiante_id' => (int) $estudiante->id,
                'tipo_documento' => $estudiante->tipo_documento,
                'numero_documento' => $estudiante->numero_documento,
                'apellido_paterno' => $estudiante->apellido_paterno,
                'apellido_materno' => $estudiante->apellido_materno,
                'nombres' => $estudiante->nombres,
            ];

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de periodos académicos
    |--------------------------------------------------------------------------
    */

    public function validarPeriodos(
        int $nivelId,
        array $periodos
    ): array {

        if ($periodos === []) {

            throw new DomainException(
                'Debe seleccionar al menos un periodo academico.'
            );

        }

        if (
            count($periodos) > self::MAX_PERIODOS
        ) {

            throw new DomainException(
                'Se ha superado el limite '
                . 'de periodos academicos.'
            );

        }

        $resultado = [];

        $registrados = [];

        foreach ($periodos as $indice => $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe un periodo academico incorrecto.'
                );

            }

            $gradoId = $this->validarIdentificador(
                $fila['grado_id'] ?? null,
                'grado'
            );

            $anio = $this->validarAnio(
                $fila['anio'] ?? null
            );

            $grado = $this->validarGrado(
                $nivelId,
                $gradoId
            );

            $clave = $gradoId . ':' . $anio;

            if (isset($registrados[$clave])) {

                throw new DomainException(
                    'Existe un periodo academico duplicado '
                    . 'para el mismo grado y anio.'
                );

            }

            $registrados[$clave] = true;

            $resultado[] = [
                'grado_id' => (int) $grado->id,
                'grado' => $grado->nombre,
                'orden' => (int) $grado->orden,
                'anio' => $anio,
            ];

        }

        usort(
            $resultado,
            function (array $a, array $b): int {

                return [
                    $a['anio'],
                    $a['orden'],
                    $a['grado_id'],
                ] <=> [
                    $b['anio'],
                    $b['orden'],
                    $b['grado_id'],
                ];

            }
        );

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de asignaturas del borrador OCR
    |--------------------------------------------------------------------------
    |
    | Se conserva la correspondencia original de los índices.
    |
    | No se generan identificadores académicos automáticamente.
    | Las relaciones pendientes pueden consultarse durante
    | la preparación de la confirmación.
    |
    */

    public function validarAsignaturasRevisadas(
        string $tipoDocumento,
        array $revision
    ): array {

        if (
            !in_array(
                $tipoDocumento,
                self::TIPOS_ADMITIDOS,
                true
            )
        ) {

            throw new DomainException(
                'El tipo documental no admite asignaturas.'
            );

        }

        $asignaturas = array_key_exists(
            'subjects',
            $revision
        )
            ? $revision['subjects']
            : [];

        if (
            !is_array($asignaturas)
            || !array_is_list($asignaturas)
        ) {

            throw new DomainException(
                'Las asignaturas revisadas '
                . 'no tienen una estructura valida.'
            );

        }

        if (
            count($asignaturas)
            > self::MAX_ASIGNATURAS
        ) {

            throw new DomainException(
                'La revision supera el limite '
                . 'de asignaturas permitido.'
            );

        }

        $esActa = in_array(
            $tipoDocumento,
            self::TIPOS_ACTA,
            true
        );

        $esCertificado =
            $tipoDocumento === 'certificado_historico';

        $estudiantes = $revision['students'] ?? [];

        $periodos = $revision['academic_periods'] ?? [];

        if (
            !is_array($estudiantes)
            || !array_is_list($estudiantes)
            || !is_array($periodos)
            || !array_is_list($periodos)
        ) {

            throw new DomainException(
                'Las referencias academicas '
                . 'no tienen una estructura valida.'
            );

        }

        $resultado = [];

        foreach ($asignaturas as $indice => $fila) {

            $numeroFila = $indice + 1;

            if (!is_array($fila)) {

                throw new DomainException(
                    'La asignatura de la fila '
                    . $numeroFila
                    . ' no tiene una estructura valida.'
                );

            }

            $camposDesconocidos = array_diff(
                array_keys($fila),
                self::CAMPOS_ASIGNATURA
            );

            if ($camposDesconocidos !== []) {

                throw new DomainException(
                    'La asignatura de la fila '
                    . $numeroFila
                    . ' contiene campos no admitidos.'
                );

            }

            $nombre = $this->validarTextoAcademico(
                $fila['asignatura'] ?? null,
                255,
                'asignatura de la fila ' . $numeroFila
            );

            if (
                $nombre === null
                || !preg_match('/\p{L}/u', $nombre)
            ) {

                throw new DomainException(
                    'La asignatura de la fila '
                    . $numeroFila
                    . ' no tiene un nombre valido.'
                );

            }

            $calificacion = $this->validarTextoAcademico(
                $fila['calificacion'] ?? null,
                50,
                'calificacion de la fila ' . $numeroFila
            );

            if (
                $calificacion !== null
                && !preg_match(
                    '/[\p{L}\p{N}]/u',
                    $calificacion
                )
            ) {

                throw new DomainException(
                    'La calificacion de la fila '
                    . $numeroFila
                    . ' no tiene un formato valido.'
                );

            }

            $resultadoAcademico =
                $this->validarResultadoAcademico(
                    $fila['resultado'] ?? null
                );

            $observacion = $this->validarTextoAcademico(
                $fila['observacion'] ?? null,
                1000,
                'observacion de la fila ' . $numeroFila
            );

            $estudianteIndice =
                $this->validarIndiceOpcional(
                    $fila['estudiante_indice'] ?? null,
                    count($estudiantes),
                    'estudiante de la asignatura '
                        . $numeroFila
                );

            $periodoIndice =
                $this->validarIndiceOpcional(
                    $fila['periodo_indice'] ?? null,
                    count($periodos),
                    'periodo de la asignatura '
                        . $numeroFila
                );

            if (
                !$esActa
                && $estudianteIndice !== null
            ) {

                throw new DomainException(
                    'La asignatura contiene una referencia '
                    . 'de estudiante incompatible '
                    . 'con el tipo documental.'
                );

            }

            if (
                !$esCertificado
                && $periodoIndice !== null
            ) {

                throw new DomainException(
                    'La asignatura contiene una referencia '
                    . 'de periodo incompatible '
                    . 'con el tipo documental.'
                );

            }

            if (
                $estudianteIndice !== null
                && !$this->filaContieneDatos(
                    $estudiantes[$estudianteIndice]
                )
            ) {

                throw new DomainException(
                    'La asignatura de la fila '
                    . $numeroFila
                    . ' hace referencia a un estudiante vacio.'
                );

            }

            if (
                $periodoIndice !== null
                && !$this->filaContieneDatos(
                    $periodos[$periodoIndice]
                )
            ) {

                throw new DomainException(
                    'La asignatura de la fila '
                    . $numeroFila
                    . ' hace referencia a un periodo vacio.'
                );

            }

            $resultado[] = [
                'estudiante_indice' => $estudianteIndice,

                'periodo_indice' => $periodoIndice,

                'asignatura' => $nombre,

                'calificacion' => $calificacion,

                'resultado' => $resultadoAcademico,

                'observacion' => $observacion,
            ];

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de asignaturas seleccionadas
    |--------------------------------------------------------------------------
    |
    | Las asignaturas deben proceder de la revisión guardada.
    |
    | El navegador únicamente selecciona los identificadores
    | del catálogo y confirma las filas correspondientes.
    |
    | Los nombres, calificaciones, resultados y observaciones
    | se recuperan de la revisión documental.
    |
    */

    public function validarAsignaturasSeleccionadas(
        string $tipoDocumento,
        array $revision,
        array $seleccion,
        array $datosAcademicos
    ): array {

        $revisadas =
            $this->validarAsignaturasRevisadas(
                $tipoDocumento,
                $revision
            );

        $seleccionadas =
            $seleccion['asignaturas'] ?? [];

        if (!is_array($seleccionadas)) {

            throw new DomainException(
                'La seleccion de asignaturas '
                . 'no tiene una estructura valida.'
            );

        }

        $seleccionadas =
            $this->indexarFilasSeleccionadas(
                $seleccionadas,
                count($revisadas),
                'asignaturas'
            );

        if ($revisadas === []) {

            return [];

        }

        $esActa = in_array(
            $tipoDocumento,
            self::TIPOS_ACTA,
            true
        );

        $estudiantes = [];

        $periodos = [];

        $estudiantesValidados = [];

        $periodosValidados = [];

        /*
        |--------------------------------------------------------------------------
        | Recuperar relaciones académicas ya validadas
        |--------------------------------------------------------------------------
        */

        if ($esActa) {

            $filasEstudiantes =
                $seleccion['estudiantes'] ?? [];

            if (!is_array($filasEstudiantes)) {

                throw new DomainException(
                    'No existe una seleccion valida '
                    . 'de estudiantes.'
                );

            }

            $estudiantes =
                $this->indexarFilasSeleccionadas(
                    $filasEstudiantes,
                    count($revision['students']),
                    'estudiantes'
                );

            foreach (
                $datosAcademicos['estudiantes'] ?? []
                as $estudiante
            ) {

                $id = $this->validarIdentificador(
                    $estudiante['estudiante_id'] ?? null,
                    'estudiante validado'
                );

                $estudiantesValidados[$id] = true;

            }

        } else {

            $filasPeriodos =
                $seleccion['periodos_academicos'] ?? [];

            if (!is_array($filasPeriodos)) {

                throw new DomainException(
                    'No existe una seleccion valida '
                    . 'de periodos academicos.'
                );

            }

            $periodos =
                $this->indexarFilasSeleccionadas(
                    $filasPeriodos,
                    count($revision['academic_periods']),
                    'periodos academicos'
                );

            foreach (
                $datosAcademicos['periodos_academicos'] ?? []
                as $periodo
            ) {

                $gradoId = $this->validarIdentificador(
                    $periodo['grado_id'] ?? null,
                    'grado validado'
                );

                $anio = $this->validarAnio(
                    $periodo['anio'] ?? null
                );

                $periodosValidados[
                    $gradoId . ':' . $anio
                ] = true;

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Validar catálogo de asignaturas
        |--------------------------------------------------------------------------
        */

        $idsAsignaturas = [];

        foreach ($seleccionadas as $indice => $fila) {

            if (
                ($fila['confirmado'] ?? false)
                !== true
            ) {

                throw new DomainException(
                    'Debe confirmar la asignatura '
                    . ($indice + 1)
                    . '.'
                );

            }

            $asignaturaId =
                $this->validarIdentificador(
                    $fila['asignatura_id'] ?? null,
                    'asignatura'
                );

            $idsAsignaturas[$asignaturaId] = true;

        }

        $catalogo = Asignatura::query()
            ->whereIn(
                'id',
                array_keys($idsAsignaturas)
            )
            ->where('activo', true)
            ->get()
            ->keyBy('id');

        $resultado = [];

        $relacionesRegistradas = [];

        /*
        |--------------------------------------------------------------------------
        | Confirmar correspondencia de cada asignatura
        |--------------------------------------------------------------------------
        */

        foreach ($revisadas as $indice => $revisada) {

            $numeroFila = $indice + 1;

            $fila = $seleccionadas[$indice];

            $asignaturaId =
                $this->validarIdentificador(
                    $fila['asignatura_id'] ?? null,
                    'asignatura'
                );

            $asignatura = $catalogo->get(
                $asignaturaId
            );

            if (!$asignatura) {

                throw new DomainException(
                    'La asignatura seleccionada en la fila '
                    . $numeroFila
                    . ' no existe o se encuentra inactiva.'
                );

            }

            $estudianteId = null;

            $gradoId = null;

            $anio = null;

            /*
            |--------------------------------------------------------------------------
            | Relaciones correspondientes a actas
            |--------------------------------------------------------------------------
            */

            if ($esActa) {

                $estudianteIndice =
                    $revisada['estudiante_indice'];

                if (
                    $estudianteIndice === null
                    || !isset(
                        $estudiantes[$estudianteIndice]
                    )
                ) {

                    throw new DomainException(
                        'Debe relacionar la asignatura '
                        . $numeroFila
                        . ' con un estudiante en el borrador.'
                    );

                }

                $estudianteSeleccionado =
                    $estudiantes[$estudianteIndice];

                if (
                    ($estudianteSeleccionado['confirmado'] ?? false)
                    !== true
                ) {

                    throw new DomainException(
                        'El estudiante de la asignatura '
                        . $numeroFila
                        . ' no ha sido confirmado.'
                    );

                }

                $estudianteId =
                    $this->validarIdentificador(
                        $estudianteSeleccionado[
                            'estudiante_id'
                        ] ?? null,
                        'estudiante de la asignatura'
                    );

                if (
                    !isset(
                        $estudiantesValidados[$estudianteId]
                    )
                ) {

                    throw new DomainException(
                        'El estudiante de la asignatura '
                        . $numeroFila
                        . ' no pertenece a la seleccion validada.'
                    );

                }

                $gradoId =
                    $this->validarIdentificador(
                        $datosAcademicos['grado_id'] ?? null,
                        'grado del acta'
                    );

                $anio = $this->validarAnio(
                    $datosAcademicos['anio'] ?? null
                );

            } else {

                /*
                |--------------------------------------------------------------------------
                | Relaciones correspondientes a certificados
                |--------------------------------------------------------------------------
                */

                $periodoIndice =
                    $revisada['periodo_indice'];

                if (
                    $periodoIndice === null
                    || !isset($periodos[$periodoIndice])
                ) {

                    throw new DomainException(
                        'Debe relacionar la asignatura '
                        . $numeroFila
                        . ' con un periodo en el borrador.'
                    );

                }

                $periodoSeleccionado =
                    $periodos[$periodoIndice];

                if (
                    ($periodoSeleccionado['confirmado'] ?? false)
                    !== true
                ) {

                    throw new DomainException(
                        'El periodo de la asignatura '
                        . $numeroFila
                        . ' no ha sido confirmado.'
                    );

                }

                $estudianteId =
                    $this->validarIdentificador(
                        $datosAcademicos[
                            'estudiante_id'
                        ] ?? null,
                        'estudiante del certificado'
                    );

                $gradoId =
                    $this->validarIdentificador(
                        $periodoSeleccionado[
                            'grado_id'
                        ] ?? null,
                        'grado del periodo'
                    );

                $anio = $this->validarAnio(
                    $periodoSeleccionado['anio'] ?? null
                );

                $anioRevisado =
                    $this->validarAnio(
                        $revision['academic_periods'][
                            $periodoIndice
                        ]['anio'] ?? null
                    );

                if ($anio !== $anioRevisado) {

                    throw new DomainException(
                        'El anio del periodo seleccionado '
                        . 'no coincide con el borrador.'
                    );

                }

                if (
                    !isset(
                        $periodosValidados[
                            $gradoId . ':' . $anio
                        ]
                    )
                ) {

                    throw new DomainException(
                        'El periodo de la asignatura '
                        . $numeroFila
                        . ' no pertenece a la seleccion validada.'
                    );

                }

            }

            /*
            |--------------------------------------------------------------------------
            | Protección contra registros duplicados
            |--------------------------------------------------------------------------
            */

            $clave = implode(
                ':',
                [
                    $estudianteId,
                    $gradoId,
                    $anio,
                    $asignaturaId,
                ]
            );

            if (
                isset($relacionesRegistradas[$clave])
            ) {

                throw new DomainException(
                    'Existe una asignatura duplicada '
                    . 'para el mismo estudiante, grado y anio. '
                    . 'Revise la fila '
                    . $numeroFila
                    . '.'
                );

            }

            $relacionesRegistradas[$clave] = true;

            /*
            |--------------------------------------------------------------------------
            | Clasificación académica explícita
            |--------------------------------------------------------------------------
            |
            | No se interpreta la escala de calificación.
            | No se deduce aprobación o desaprobación.
            |
            */

            $esCursoDesaprobado =

                $tipoDocumento === 'acta_historica'

                && $revisada['resultado']
                    === 'desaprobado';

            $esSubsanacion =

                $tipoDocumento === 'acta_subsanacion';

            $resultado[] = [
                'indice' => $indice,

                'asignatura_id' =>
                    (int) $asignatura->id,

                'asignatura_registrada' =>
                    $asignatura->nombre,

                'asignatura_revisada' =>
                    $revisada['asignatura'],

                'estudiante_indice' =>
                    $revisada['estudiante_indice'],

                'periodo_indice' =>
                    $revisada['periodo_indice'],

                'estudiante_id' =>
                    $estudianteId,

                'grado_id' =>
                    $gradoId,

                'anio' =>
                    $anio,

                'calificacion' =>
                    $revisada['calificacion'],

                'resultado' =>
                    $revisada['resultado'],

                'observacion' =>
                    $revisada['observacion'],

                'es_curso_desaprobado' =>
                    $esCursoDesaprobado,

                'es_subsanacion' =>
                    $esSubsanacion,

                'requiere_vinculo_curso_desaprobado' =>
                    $esSubsanacion,

                'resultado_inferido' => false,

                'confirmado' => true,
            ];

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación conjunta de una selección académica
    |--------------------------------------------------------------------------
    */

    public function validarSeleccion(
        Digitalizacion $digitalizacion,
        string $version,
        array $seleccion
    ): array {

        $revision = $this->validarDocumento(
            $digitalizacion,
            $version
        );

        $institucionId = $this->validarIdentificador(
            $seleccion['institucion_educativa_id'] ?? null,
            'institucion educativa'
        );

        $nivelId = $this->validarIdentificador(
            $seleccion['nivel_id'] ?? null,
            'nivel educativo'
        );

        $institucion = $this->validarInstitucion(
            $institucionId
        );

        $nivel = $this->validarNivel(
            $institucionId,
            $nivelId
        );

        $resultado = [
            'digitalizacion_id' => (int) $digitalizacion->id,
            'tipo_documento' => $digitalizacion->tipo_documento,
            'revision_version' => $version,
            'institucion_educativa_id' => (int) $institucion->id,
            'nivel_id' => (int) $nivel->id,
            'grado_id' => null,
            'estudiantes' => [],
            'periodos_academicos' => [],
        ];

        /*
        |--------------------------------------------------------------------------
        | Documentos de tipo acta
        |--------------------------------------------------------------------------
        */

        if (
            in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ACTA,
                true
            )
        ) {

            $gradoId = $this->validarIdentificador(
                $seleccion['grado_id'] ?? null,
                'grado'
            );

            $grado = $this->validarGrado(
                $nivelId,
                $gradoId
            );

            $estudiantes = $seleccion['estudiantes'] ?? null;

            if (!is_array($estudiantes)) {

                throw new DomainException(
                    'Debe proporcionar la seleccion de estudiantes.'
                );

            }

            if (
                count($estudiantes)
                !== count($revision['students'])
            ) {

                throw new DomainException(
                    'La cantidad de estudiantes seleccionados '
                    . 'no coincide con la revision documental. '
                    . 'Corrija primero el borrador.'
                );

            }

            $resultado['grado_id'] = (int) $grado->id;

            $resultado['anio'] = $this->validarAnio(
                $revision['fields']['anio_academico'] ?? null
            );

            $resultado['estudiantes'] =
                $this->validarEstudiantes($estudiantes);

            return $resultado;

        }

        /*
        |--------------------------------------------------------------------------
        | Documentos de tipo certificado
        |--------------------------------------------------------------------------
        */

        if (
            $digitalizacion->tipo_documento
            === 'certificado_historico'
        ) {

            $estudianteId = $this->validarIdentificador(
                $seleccion['estudiante_id'] ?? null,
                'estudiante'
            );

            $estudiante = $this->validarEstudiante(
                $estudianteId
            );

            $periodos =
                $seleccion['periodos_academicos'] ?? null;

            if (!is_array($periodos)) {

                throw new DomainException(
                    'Debe proporcionar los periodos academicos.'
                );

            }

            if (
                count($periodos)
                !== count($revision['academic_periods'])
            ) {

                throw new DomainException(
                    'La cantidad de periodos seleccionados '
                    . 'no coincide con la revision documental.'
                );

            }

            $resultado['estudiante_id'] =
                (int) $estudiante->id;

            $resultado['periodos_academicos'] =
                $this->validarPeriodos(
                    $nivelId,
                    $periodos
                );

            return $resultado;

        }

        throw new DomainException(
            'El tipo de documento no es compatible.'
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de resultados académicos
    |--------------------------------------------------------------------------
    */

    public function validarResultadoAcademico(
        mixed $resultado
    ): ?string {

        if ($resultado === null) {

            return null;

        }

        if (!is_string($resultado)) {

            throw new DomainException(
                'El resultado academico no es valido.'
            );

        }

        $resultado = trim($resultado);

        if ($resultado === '') {

            return null;

        }

        if (
            !in_array(
                $resultado,
                self::RESULTADOS_ACADEMICOS,
                true
            )
        ) {

            throw new DomainException(
                'El resultado academico seleccionado '
                . 'no se encuentra admitido.'
            );

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Resultados académicos disponibles
    |--------------------------------------------------------------------------
    */

    public function resultadosAcademicosPermitidos(): array
    {

        return self::RESULTADOS_ACADEMICOS;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de textos académicos
    |--------------------------------------------------------------------------
    */

    private function validarTextoAcademico(
        mixed $valor,
        int $longitudMaxima,
        string $campo
    ): ?string {

        if ($valor === null) {

            return null;

        }

        if (!is_string($valor)) {

            throw new DomainException(
                'El campo '
                . $campo
                . ' debe contener un texto valido.'
            );

        }

        if (!mb_check_encoding($valor, 'UTF-8')) {

            throw new DomainException(
                'El campo '
                . $campo
                . ' contiene caracteres incorrectos.'
            );

        }

        $valor = trim($valor);

        if ($valor === '') {

            return null;

        }

        if (
            mb_strlen($valor)
            > $longitudMaxima
        ) {

            throw new DomainException(
                'El campo '
                . $campo
                . ' supera la longitud permitida.'
            );

        }

        return $valor;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de referencias opcionales
    |--------------------------------------------------------------------------
    */

    private function validarIndiceOpcional(
        mixed $valor,
        int $cantidad,
        string $campo
    ): ?int {

        if ($valor === null) {

            return null;

        }

        if (
            !is_int($valor)
            && !is_string($valor)
        ) {

            throw new DomainException(
                'La referencia de '
                . $campo
                . ' no es valida.'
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
            || $indice >= $cantidad
        ) {

            throw new DomainException(
                'La referencia de '
                . $campo
                . ' se encuentra fuera de rango.'
            );

        }

        return $indice;

    }

    /*
    |--------------------------------------------------------------------------
    | Correspondencia de filas seleccionadas
    |--------------------------------------------------------------------------
    */

    private function indexarFilasSeleccionadas(
        array $filas,
        int $cantidadEsperada,
        string $nombre
    ): array {

        if (
            count($filas) !== $cantidadEsperada
        ) {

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
                    . $nombre
                    . '.'
                );

            }

            $indice = $this->validarIndiceOpcional(
                $fila['indice'] ?? null,
                $cantidadEsperada,
                $nombre
            );

            if (
                $indice === null
                || isset($resultado[$indice])
            ) {

                throw new DomainException(
                    'Existe un indice ausente o duplicado '
                    . 'en la seleccion de '
                    . $nombre
                    . '.'
                );

            }

            $resultado[$indice] = $fila;

        }

        ksort($resultado);

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Verificar contenido de una fila académica
    |--------------------------------------------------------------------------
    */

    private function filaContieneDatos(
        mixed $fila
    ): bool {

        if (!is_array($fila)) {

            return false;

        }

        foreach ($fila as $valor) {

            if (
                is_string($valor)
                && trim($valor) !== ''
            ) {

                return true;

            }

            if (is_int($valor)) {

                return true;

            }

        }

        return false;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de identificadores internos
    |--------------------------------------------------------------------------
    */

    private function validarIdentificador(
        mixed $valor,
        string $campo
    ): int {

        if (
            !is_int($valor)
            && !is_string($valor)
        ) {

            throw new DomainException(
                'Debe seleccionar un identificador valido '
                . 'para ' . $campo . '.'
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
                'El identificador de ' . $campo
                . ' no es valido.'
            );

        }

        return $identificador;

    }
}