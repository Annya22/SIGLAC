<?php

namespace App\Services\Ocr;

use App\Models\Digitalizacion;
use App\Models\ProcesamientoOcr;
use DomainException;

class OcrAutocompletadoService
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

    public function __construct(
        private OcrCoincidenciasService $coincidencias
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar propuesta academica
    |--------------------------------------------------------------------------
    */

    public function preparar(
        Digitalizacion $digitalizacion
    ): array {
        $revision = $this->obtenerRevision(
            $digitalizacion
        );

        $this->verificarPermisosConsulta(
            $revision
        );

        $tipo = $digitalizacion->tipo_documento;

        $campos = $revision['fields'];

        $institucion = $this->coincidencias
            ->buscarInstitucion(
                $this->texto($campos['codigo_modular'] ?? null),
                $this->texto($campos['institucion_educativa'] ?? null)
            );

        $nivel = $this->coincidencias
            ->buscarNivel(
                $this->texto($campos['nivel'] ?? null),
                $institucion['seleccionado_id']
            );

        $propuesta = [
            'schema_version' => 1,

            'digitalizacion_id' =>
                (int) $digitalizacion->getKey(),

            'tipo_documento' => $tipo,

            'revision_version' =>
                $revision['version'],

            'campos_revisados' => $campos,

            'institucion' => $institucion,

            'nivel' => $nivel,

            'grado' => null,

            'estudiantes' => [],

            'periodos_academicos' => [],

            'asignaturas' => [],

            'advertencias' => [],

            'resumen' => [],
        ];

        if (in_array($tipo, self::TIPOS_ACTA, true)) {

            $propuesta = $this->prepararActa(
                $propuesta,
                $revision
            );

        } elseif ($tipo === 'certificado_historico') {

            $propuesta = $this->prepararCertificado(
                $propuesta,
                $revision
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Preparar asignaturas revisadas
        |--------------------------------------------------------------------------
        */

        $propuesta['asignaturas'] =
            $this->prepararAsignaturas(
                $propuesta,
                $revision
            );

        /*
        |--------------------------------------------------------------------------
        | Generar advertencias de integridad
        |--------------------------------------------------------------------------
        */

        $propuesta['advertencias'] = array_values(
            array_unique(
                array_merge(
                    $propuesta['advertencias'],
                    $this->generarAdvertencias($propuesta),
                    $this->generarAdvertenciasAsignaturas(
                        $propuesta
                    )
                )
            )
        );

        $propuesta['resumen'] = $this->generarResumen(
            $propuesta
        );

        return $propuesta;
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar permisos de consulta academica
    |--------------------------------------------------------------------------
    |
    | Las coincidencias pueden contener datos de estudiantes
    | y registros del catalogo de asignaturas.
    |
    | No deben generarse consultas cuando el usuario
    | autenticado carezca de los permisos correspondientes.
    |
    */

    private function verificarPermisosConsulta(
        array $revision
    ): void {
        $usuario = auth()->user();

        abort_unless(
            $usuario
            && $usuario->activo
            && $usuario->hasPermission(
                'digitalizaciones.ver'
            )
            && $usuario->hasPermission(
                'digitalizaciones.revisar'
            )
            && $usuario->hasPermission(
                'estudiantes.ver'
            ),
            403,
            'No dispone de autorizacion para consultar coincidencias academicas.'
        );

        if ($revision['subjects'] !== []) {

            abort_unless(
                $usuario->hasPermission(
                    'asignaturas.ver'
                ),
                403,
                'No dispone de autorizacion para consultar asignaturas.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | Recuperar revision humana
    |--------------------------------------------------------------------------
    */

    private function obtenerRevision(
        Digitalizacion $digitalizacion
    ): array {
        if (!$digitalizacion->activo) {
            throw new DomainException(
                'La digitalizacion se encuentra inactiva.'
            );
        }

        if ($digitalizacion->estado_ocr !== 'procesado') {
            throw new DomainException(
                'El documento no tiene un procesamiento OCR completado.'
            );
        }

        if ($digitalizacion->estado_revision !== 'en_revision') {
            throw new DomainException(
                'El documento no se encuentra en revision.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Verificar procesamiento OCR activo
        |--------------------------------------------------------------------------
        |
        | Consultar directamente los registros de procesamiento.
        | No depender de atributos calculados del listado documental.
        |
        | Impedir la operacion cuando exista un estado activo
        | o un bloqueo activo, incluso si ambos son inconsistentes.
        |
        */

        $procesamientoActivo = ProcesamientoOcr::query()
            ->where(
                'digitalizacion_id',
                $digitalizacion->getKey()
            )
            ->where(function ($query) {
                $query
                    ->whereIn(
                        'estado',
                        ProcesamientoOcr::ESTADOS_ACTIVOS
                    )
                    ->orWhere(
                        'bloqueo_activo',
                        true
                    );
            })
            ->exists();

        if ($procesamientoActivo) {
            throw new DomainException(
                'Existe un procesamiento OCR activo.'
            );
        }

        if (!in_array(
            $digitalizacion->tipo_documento,
            self::TIPOS_ADMITIDOS,
            true
        )) {
            throw new DomainException(
                'El tipo de documento no admite autocompletado academico.'
            );
        }

        $datos = $digitalizacion->datos_extraidos;

        if (!is_array($datos)) {
            throw new DomainException(
                'No se encontraron datos OCR disponibles.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Proteccion de documentos almacenados o cerrados
        |--------------------------------------------------------------------------
        */

        if (
            array_key_exists(
                'persistencia_academica',
                $datos
            )
            || array_key_exists(
                'cierre_documental',
                $datos
            )
        ) {
            throw new DomainException(
                'El documento se encuentra protegido. '
                . 'No se permite generar nuevas coincidencias academicas.'
            );
        }

        $revision = $datos['revision'] ?? null;

        if (
            !is_array($revision)
            || ($revision['schema_version'] ?? null) !== 1
            || !is_string($revision['version'] ?? null)
            || trim($revision['version']) === ''
            || !is_array($revision['fields'] ?? null)
            || !is_array($revision['students'] ?? null)
            || !is_array($revision['academic_periods'] ?? null)
        ) {
            throw new DomainException(
                'Debe guardar una revision documental valida.'
            );
        }

        if (
            !array_is_list($revision['students'])
            || !array_is_list($revision['academic_periods'])
        ) {
            throw new DomainException(
                'La estructura de estudiantes o periodos academicos es incorrecta.'
            );
        }

        if (
            count($revision['students'])
            > self::MAX_ESTUDIANTES
        ) {
            throw new DomainException(
                'La revision supera el limite de estudiantes.'
            );
        }

        if (
            count($revision['academic_periods'])
            > self::MAX_PERIODOS
        ) {
            throw new DomainException(
                'La revision supera el limite de periodos academicos.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Compatibilidad con revisiones anteriores
        |--------------------------------------------------------------------------
        |
        | Las revisiones guardadas antes de la incorporacion
        | de asignaturas pueden no contener la clave subjects.
        |
        | Una clave existente con estructura incorrecta
        | no debe interpretarse como una lista vacia.
        |
        */

        if (!array_key_exists('subjects', $revision)) {

            $revision['subjects'] = [];

        }

        if (
            !is_array($revision['subjects'])
            || !array_is_list($revision['subjects'])
        ) {
            throw new DomainException(
                'La estructura de asignaturas revisadas es incorrecta.'
            );
        }

        if (
            count($revision['subjects'])
            > self::MAX_ASIGNATURAS
        ) {
            throw new DomainException(
                'La revision supera el limite de asignaturas.'
            );
        }

        return $revision;
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar actas historicas
    |--------------------------------------------------------------------------
    */

    private function prepararActa(
        array $propuesta,
        array $revision
    ): array {
        $campos = $revision['fields'];

        $propuesta['grado'] = $this->coincidencias
            ->buscarGrado(
                $this->texto($campos['grado'] ?? null),
                $propuesta['nivel']['seleccionado_id']
            );

        $propuesta['datos_acta'] = [
            'numero_acta' =>
                $campos['numero_acta'] ?? null,

            'anio_academico' =>
                $campos['anio_academico'] ?? null,

            'seccion' =>
                $campos['seccion'] ?? null,

            'fecha_acta' =>
                $campos['fecha_acta'] ?? null,

            'modalidad' =>
                $campos['modalidad'] ?? null,

            'ciclo' =>
                $campos['ciclo'] ?? null,
        ];

        $cache = [];

        foreach ($revision['students'] as $indice => $estudiante) {

            if (!is_array($estudiante)) {
                throw new DomainException(
                    'Se encontro una fila de estudiante incorrecta.'
                );
            }

            $propuesta['estudiantes'][] =
                $this->prepararEstudiante(
                    $estudiante,
                    (int) $indice,
                    $cache
                );
        }

        return $propuesta;
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar certificados historicos
    |--------------------------------------------------------------------------
    */

    private function prepararCertificado(
        array $propuesta,
        array $revision
    ): array {
        $campos = $revision['fields'];

        $propuesta['datos_certificado'] = [
            'numero_serie' =>
                $campos['numero_serie'] ?? null,

            'fecha_emision' =>
                $campos['fecha_emision'] ?? null,

            'modalidad' =>
                $campos['modalidad'] ?? null,

            'ciclo' =>
                $campos['ciclo'] ?? null,
        ];

        $cache = [];

        $propuesta['estudiantes'][] =
            $this->prepararEstudiante(
                $campos,
                0,
                $cache
            );

        foreach (
            $revision['academic_periods']
            as $indice => $periodo
        ) {

            if (!is_array($periodo)) {
                throw new DomainException(
                    'Se encontro un periodo academico incorrecto.'
                );
            }

            $propuesta['periodos_academicos'][] = [
                'indice' => (int) $indice,

                'grado_revisado' =>
                    $periodo['grado'] ?? null,

                'anio_revisado' =>
                    $periodo['anio'] ?? null,

                'grado' =>
                    $this->coincidencias->buscarGrado(
                        $this->texto($periodo['grado'] ?? null),
                        $propuesta['nivel']['seleccionado_id']
                    ),
            ];
        }

        return $propuesta;
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar estudiante individual
    |--------------------------------------------------------------------------
    */

    private function prepararEstudiante(
        array $estudiante,
        int $indice,
        array &$cache
    ): array {
        $datos = [
            'dni' =>
                $this->texto($estudiante['dni'] ?? null),

            'apellido_paterno' =>
                $this->texto($estudiante['apellido_paterno'] ?? null),

            'apellido_materno' =>
                $this->texto($estudiante['apellido_materno'] ?? null),

            'nombres' =>
                $this->texto($estudiante['nombres'] ?? null),

            'nombre_completo' =>
                $this->texto($estudiante['nombre_completo'] ?? null),

            'codigo_estudiante' =>
                $this->texto($estudiante['codigo_estudiante'] ?? null),
        ];

        $clave = hash(
            'sha256',
            json_encode(
                $datos,
                JSON_THROW_ON_ERROR
            )
        );

        if (!array_key_exists($clave, $cache)) {

            $cache[$clave] = $this->coincidencias
                ->buscarEstudiante($datos);
        }

        $coincidencia = $cache[$clave];

        /*
        | Un DNI sin nombres que permitan contrastar
        | la identidad requiere confirmacion humana.
        */

        $tieneIdentidad =
            $datos['nombre_completo'] !== null
            || (
                $datos['apellido_paterno'] !== null
                && $datos['nombres'] !== null
            );

        if (
            !$tieneIdentidad
            && $coincidencia['estado']
                === OcrCoincidenciasService::EXACTA
        ) {
            $coincidencia['estado'] =
                OcrCoincidenciasService::PROBABLE;

            $coincidencia['seleccionado_id'] = null;

            $coincidencia['requiere_confirmacion'] = true;

            $coincidencia['mensaje'] =
                'Debe contrastarse la identidad del estudiante.';
        }

        return [
            'indice' => $indice,

            'datos_revisados' => $datos,

            'coincidencia' => $coincidencia,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Preparar asignaturas revisadas
    |--------------------------------------------------------------------------
    |
    | Las asignaturas proceden exclusivamente de la revision
    | humana guardada.
    |
    | Las referencias corresponden a indices documentales,
    | no a identificadores definitivos de la base de datos.
    |
    | No se infieren resultados a partir de calificaciones.
    | No se seleccionan cursos desaprobados de origen.
    |
    */

    private function prepararAsignaturas(
        array $propuesta,
        array $revision
    ): array {
        $asignaturas = $revision['subjects'];

        if ($asignaturas === []) {

            return [];

        }

        $tipo = $propuesta['tipo_documento'];

        $esActa = in_array(
            $tipo,
            self::TIPOS_ACTA,
            true
        );

        $esCertificado =
            $tipo === 'certificado_historico';

        $esSubsanacion =
            $tipo === 'acta_subsanacion';

        $nombres = [];

        $filas = [];

        /*
        |--------------------------------------------------------------------------
        | Validar y preparar filas documentales
        |--------------------------------------------------------------------------
        */

        foreach ($asignaturas as $indice => $asignatura) {

            if (!is_array($asignatura)) {

                throw new DomainException(
                    'Se encontro una fila de asignatura incorrecta.'
                );

            }

            $clavesPermitidas = [
                'estudiante_indice',
                'periodo_indice',
                'asignatura',
                'calificacion',
                'resultado',
                'observacion',
            ];

            if (
                array_diff(
                    array_keys($asignatura),
                    $clavesPermitidas
                ) !== []
            ) {

                throw new DomainException(
                    'Una asignatura contiene campos no admitidos.'
                );

            }

            $nombre = $this->textoAsignatura(
                $asignatura['asignatura'] ?? null,
                255,
                'nombre de asignatura'
            );

            $calificacion = $this->textoAsignatura(
                $asignatura['calificacion'] ?? null,
                50,
                'calificacion'
            );

            $resultado = $this->textoAsignatura(
                $asignatura['resultado'] ?? null,
                50,
                'resultado academico'
            );

            $observacion = $this->textoAsignatura(
                $asignatura['observacion'] ?? null,
                1000,
                'observacion academica'
            );

            $estudianteIndice =
                $asignatura['estudiante_indice']
                ?? null;

            $periodoIndice =
                $asignatura['periodo_indice']
                ?? null;

            $referenciaValida = false;

            $referenciaEstudiante = null;

            $referenciaPeriodo = null;

            /*
            |--------------------------------------------------------------------------
            | Referencia de estudiante para actas
            |--------------------------------------------------------------------------
            */

            if ($esActa) {

                $referenciaValida =
                    is_int($estudianteIndice)
                    && $estudianteIndice >= 0
                    && array_key_exists(
                        $estudianteIndice,
                        $revision['students']
                    )
                    && $periodoIndice === null;

                if ($referenciaValida) {

                    $referenciaEstudiante =
                        $propuesta['estudiantes']
                        [$estudianteIndice]
                        ['datos_revisados']
                        ?? null;

                    $referenciaValida =
                        is_array(
                            $referenciaEstudiante
                        );

                }

            }

            /*
            |--------------------------------------------------------------------------
            | Referencia de periodo para certificados
            |--------------------------------------------------------------------------
            */

            if ($esCertificado) {

                $referenciaValida =
                    is_int($periodoIndice)
                    && $periodoIndice >= 0
                    && array_key_exists(
                        $periodoIndice,
                        $revision['academic_periods']
                    )
                    && $estudianteIndice === null;

                if ($referenciaValida) {

                    $periodo =
                        $revision['academic_periods']
                        [$periodoIndice];

                    $referenciaPeriodo = [
                        'grado' =>
                            $periodo['grado'] ?? null,

                        'anio' =>
                            $periodo['anio'] ?? null,
                    ];

                }

            }

            /*
            |--------------------------------------------------------------------------
            | Identificar resultados academicos explicitos
            |--------------------------------------------------------------------------
            */

            $resultadoValido =
                $resultado === null
                || in_array(
                    $resultado,
                    [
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
                    ],
                    true
                );

            if ($esSubsanacion) {

                $resultadoValido = in_array(
                    $resultado,
                    [
                        'aprobado',
                        'desaprobado',
                        'pendiente',
                    ],
                    true
                );

            }

            $esCursoDesaprobado =
                $tipo === 'acta_historica'
                && $resultado === 'desaprobado';

            $nombres[$indice] = $nombre;

            $filas[$indice] = [
                'indice' => (int) $indice,

                'datos_revisados' => [
                    'estudiante_indice' =>
                        $estudianteIndice,

                    'periodo_indice' =>
                        $periodoIndice,

                    'asignatura' =>
                        $nombre,

                    'calificacion' =>
                        $calificacion,

                    'resultado' =>
                        $resultado,

                    'observacion' =>
                        $observacion,
                ],

                'referencia_valida' =>
                    $referenciaValida,

                'referencia_estudiante' =>
                    $referenciaEstudiante,

                'referencia_periodo' =>
                    $referenciaPeriodo,

                'resultado_valido' =>
                    $resultadoValido,

                'resultado_inferido' => false,

                'es_curso_desaprobado' =>
                    $esCursoDesaprobado,

                'es_subsanacion' =>
                    $esSubsanacion,

                'requiere_vinculo_curso_desaprobado' =>
                    $esSubsanacion,

                'curso_desaprobado_id' => null,

                'confirmado' => false,
            ];

        }

        /*
        |--------------------------------------------------------------------------
        | Consultar coincidencias agrupadas
        |--------------------------------------------------------------------------
        */

        $coincidencias = $this->coincidencias
            ->buscarAsignaturas(
                $nombres
            );

        foreach ($filas as $indice => &$fila) {

            if (
                !isset($coincidencias[$indice])
                || !is_array(
                    $coincidencias[$indice]
                )
            ) {

                throw new DomainException(
                    'No fue posible preparar las coincidencias de asignaturas.'
                );

            }

            $fila['coincidencia'] =
                $coincidencias[$indice];

        }

        unset($fila);

        return array_values($filas);
    }

    /*
    |--------------------------------------------------------------------------
    | Advertencias de integridad
    |--------------------------------------------------------------------------
    */

    private function generarAdvertencias(
        array &$propuesta
    ): array {
        $advertencias = [];

        if ($propuesta['institucion']['seleccionado_id'] === null) {
            $advertencias[] =
                'Debe confirmarse la institucion educativa.';
        }

        if ($propuesta['nivel']['seleccionado_id'] === null) {
            $advertencias[] =
                'Debe confirmarse el nivel educativo.';
        }

        if (
            $propuesta['grado'] !== null
            && $propuesta['grado']['seleccionado_id'] === null
        ) {
            $advertencias[] =
                'Debe confirmarse el grado academico.';
        }

        if ($propuesta['estudiantes'] === []) {
            $advertencias[] =
                'No se encontraron estudiantes en la revision.';
        }

        $dniEncontrados = [];

        $estudiantesEncontrados = [];

        foreach ($propuesta['estudiantes'] as $posicion => $fila) {

            $dni = $fila['datos_revisados']['dni'];

            $estudianteId =
                $fila['coincidencia']['seleccionado_id'];

            if ($dni !== null) {
                $dniEncontrados[$dni][] = $posicion;
            }

            if ($estudianteId !== null) {
                $estudiantesEncontrados[$estudianteId][] =
                    $posicion;
            }
        }

        $duplicados = [];

        foreach ($dniEncontrados as $posiciones) {

            if (count($posiciones) > 1) {

                $advertencias[] =
                    'Se detectaron filas con DNI repetido.';

                $duplicados = array_merge(
                    $duplicados,
                    $posiciones
                );
            }
        }

        foreach ($estudiantesEncontrados as $posiciones) {

            if (count($posiciones) > 1) {

                $advertencias[] =
                    'Varias filas coinciden con un mismo estudiante.';

                $duplicados = array_merge(
                    $duplicados,
                    $posiciones
                );
            }
        }

        foreach (array_unique($duplicados) as $posicion) {

            $coincidencia = &$propuesta['estudiantes']
                [$posicion]['coincidencia'];

            $coincidencia['estado'] =
                OcrCoincidenciasService::AMBIGUA;

            $coincidencia['seleccionado_id'] = null;

            $coincidencia['requiere_confirmacion'] = true;

            $coincidencia['mensaje'] =
                'Posible duplicidad dentro del documento.';

            unset($coincidencia);
        }

        if (
            $propuesta['tipo_documento']
                === 'certificado_historico'
            && $propuesta['periodos_academicos'] === []
        ) {
            $advertencias[] =
                'El certificado no contiene periodos academicos.';
        }

        $periodosEncontrados = [];

        foreach ($propuesta['periodos_academicos'] as $periodo) {

            if ($periodo['grado']['seleccionado_id'] === null) {

                $advertencias[] =
                    'Existen periodos con grados pendientes de confirmar.';
            }

            $grado = $periodo['grado_revisado'];

            $anio = $periodo['anio_revisado'];

            if ($grado !== null && $anio !== null) {

                $clave = $grado . '|' . $anio;

                if (isset($periodosEncontrados[$clave])) {

                    $advertencias[] =
                        'Se detectaron periodos academicos repetidos.';
                }

                $periodosEncontrados[$clave] = true;
            }
        }

        return array_values(
            array_unique($advertencias)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Advertencias de asignaturas academicas
    |--------------------------------------------------------------------------
    */

    private function generarAdvertenciasAsignaturas(
        array $propuesta
    ): array {
        $advertencias = [];

        $asignaturas = $propuesta['asignaturas'];

        $esSubsanacion =
            $propuesta['tipo_documento']
            === 'acta_subsanacion';

        if ($asignaturas === []) {

            if ($esSubsanacion) {

                $advertencias[] =
                    'El acta de subsanacion no contiene asignaturas revisadas. '
                    . 'Debe completar la revision documental.';

            }

            return $advertencias;

        }

        $sinNombre = 0;

        $sinReferencia = 0;

        $resultadosIncorrectos = 0;

        $pendientesCoincidencia = 0;

        $cursosDesaprobados = 0;

        $duplicados = 0;

        $referenciasEncontradas = [];

        foreach ($asignaturas as $fila) {

            $datos = $fila['datos_revisados'];

            $coincidencia = $fila['coincidencia'];

            if ($datos['asignatura'] === null) {

                $sinNombre++;

            }

            if (!$fila['referencia_valida']) {

                $sinReferencia++;

            }

            if (!$fila['resultado_valido']) {

                $resultadosIncorrectos++;

            }

            if (
                $coincidencia['estado']
                !== OcrCoincidenciasService::EXACTA
            ) {

                $pendientesCoincidencia++;

            }

            if ($fila['es_curso_desaprobado']) {

                $cursosDesaprobados++;

            }

            /*
            |--------------------------------------------------------------------------
            | Detectar posibles asignaturas repetidas
            |--------------------------------------------------------------------------
            |
            | La advertencia no elimina filas ni modifica
            | los resultados academicos revisados.
            |
            */

            if (
                $fila['referencia_valida']
                && $datos['asignatura'] !== null
            ) {

                $nombreNormalizado =
                    $this->coincidencias
                        ->normalizar(
                            $datos['asignatura']
                        );

                $clave = json_encode(
                    [
                        $datos['estudiante_indice'],
                        $datos['periodo_indice'],
                        $nombreNormalizado,
                    ],
                    JSON_THROW_ON_ERROR
                );

                if (
                    isset(
                        $referenciasEncontradas[$clave]
                    )
                ) {

                    $duplicados++;

                }

                $referenciasEncontradas[$clave] =
                    true;

            }

        }

        if ($sinNombre > 0) {

            $advertencias[] =
                'Existen '
                . $sinNombre
                . ' filas sin nombre de asignatura identificado.';

        }

        if ($sinReferencia > 0) {

            $advertencias[] =
                'Existen '
                . $sinReferencia
                . ' asignaturas sin una referencia valida '
                . 'de estudiante o periodo academico. '
                . 'Debe corregirlas en la revision documental.';

        }

        if ($resultadosIncorrectos > 0) {

            $advertencias[] =
                'Existen '
                . $resultadosIncorrectos
                . ' asignaturas con resultados academicos '
                . 'pendientes o no admitidos para el tipo documental.';

        }

        if ($pendientesCoincidencia > 0) {

            $advertencias[] =
                'Existen '
                . $pendientesCoincidencia
                . ' asignaturas que requieren resolver '
                . 'sus coincidencias con el catalogo academico.';

        }

        if ($duplicados > 0) {

            $advertencias[] =
                'Se detectaron '
                . $duplicados
                . ' posibles repeticiones de asignaturas '
                . 'dentro de una misma referencia academica.';

        }

        if ($cursosDesaprobados > 0) {

            $advertencias[] =
                'Se identificaron '
                . $cursosDesaprobados
                . ' cursos con resultado explicito desaprobado. '
                . 'Su registro requiere confirmacion academica '
                . 'y autorizacion de almacenamiento.';

        }

        if ($esSubsanacion) {

            $advertencias[] =
                'Cada asignatura del acta de subsanacion '
                . 'debe vincularse expresamente con su curso '
                . 'desaprobado de origen durante la confirmacion academica.';

        }

        return $advertencias;
    }

    /*
    |--------------------------------------------------------------------------
    | Resumen de coincidencias
    |--------------------------------------------------------------------------
    */

    private function generarResumen(
        array $propuesta
    ): array {
        $resumen = [
            'total_estudiantes' =>
                count($propuesta['estudiantes']),

            'total_periodos' =>
                count($propuesta['periodos_academicos']),

            'exactas' => 0,

            'probables' => 0,

            'ambiguas' => 0,

            'sin_coincidencia' => 0,

            'total_advertencias' =>
                count($propuesta['advertencias']),

            /*
            |--------------------------------------------------------------------------
            | Indicadores independientes de asignaturas
            |--------------------------------------------------------------------------
            */

            'total_asignaturas' =>
                count($propuesta['asignaturas']),

            'asignaturas_exactas' => 0,

            'asignaturas_probables' => 0,

            'asignaturas_ambiguas' => 0,

            'asignaturas_sin_coincidencia' => 0,

            'asignaturas_sin_referencia' => 0,

            'asignaturas_resultado_invalido' => 0,

            'total_cursos_desaprobados' => 0,

            'total_subsanaciones' => 0,

            'total_cursos_origen_pendientes' => 0,
        ];

        $equivalencias = [
            OcrCoincidenciasService::EXACTA => 'exactas',

            OcrCoincidenciasService::PROBABLE => 'probables',

            OcrCoincidenciasService::AMBIGUA => 'ambiguas',

            OcrCoincidenciasService::SIN_COINCIDENCIA =>
                'sin_coincidencia',
        ];

        foreach ($propuesta['estudiantes'] as $estudiante) {

            $estado = $estudiante['coincidencia']['estado'];

            if (isset($equivalencias[$estado])) {

                $resumen[$equivalencias[$estado]]++;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Contabilizar coincidencias de asignaturas
        |--------------------------------------------------------------------------
        */

        foreach ($propuesta['asignaturas'] as $asignatura) {

            $estado =
                $asignatura['coincidencia']['estado'];

            if (isset($equivalencias[$estado])) {

                $clave =
                    'asignaturas_'
                    . $equivalencias[$estado];

                $resumen[$clave]++;

            }

            if (!$asignatura['referencia_valida']) {

                $resumen[
                    'asignaturas_sin_referencia'
                ]++;

            }

            if (!$asignatura['resultado_valido']) {

                $resumen[
                    'asignaturas_resultado_invalido'
                ]++;

            }

            if ($asignatura['es_curso_desaprobado']) {

                $resumen[
                    'total_cursos_desaprobados'
                ]++;

            }

            if ($asignatura['es_subsanacion']) {

                $resumen[
                    'total_subsanaciones'
                ]++;

            }

            if (
                $asignatura[
                    'requiere_vinculo_curso_desaprobado'
                ]
            ) {

                $resumen[
                    'total_cursos_origen_pendientes'
                ]++;

            }

        }

        return $resumen;
    }

    /*
    |--------------------------------------------------------------------------
    | Validacion de valores de asignaturas
    |--------------------------------------------------------------------------
    */

    private function textoAsignatura(
        mixed $valor,
        int $longitudMaxima,
        string $campo
    ): ?string {
        if ($valor === null) {

            return null;

        }

        if (!is_string($valor) && !is_int($valor)) {

            throw new DomainException(
                'El campo '
                . $campo
                . ' contiene un valor incorrecto.'
            );

        }

        $valor = trim((string) $valor);

        if ($valor === '') {

            return null;

        }

        if (mb_strlen($valor) > $longitudMaxima) {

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
    | Conversion segura de valores
    |--------------------------------------------------------------------------
    */

    private function texto(
        mixed $valor
    ): ?string {
        if (!is_string($valor) && !is_int($valor)) {
            return null;
        }

        $valor = trim((string) $valor);

        return $valor !== '' ? $valor : null;
    }
}