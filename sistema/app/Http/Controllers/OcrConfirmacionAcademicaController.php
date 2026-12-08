<?php

namespace App\Http\Controllers;

use App\Models\Asignatura;
use App\Models\Digitalizacion;
use App\Services\Ocr\OcrCatalogosService;
use App\Services\Ocr\OcrConfirmacionAcademicaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class OcrConfirmacionAcademicaController extends Controller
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

    private const MAX_ASIGNATURAS = 3000;

    private const MAX_SOLICITUD_BYTES = 2000000;

    private const REGISTROS_POR_PAGINA = 20;

    private const RESULTADOS_SUBSANACION = [
        'aprobado',
        'desaprobado',
        'pendiente',
    ];

    public function __construct(
        private OcrConfirmacionAcademicaService $confirmacion,
        private OcrCatalogosService $catalogos
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Interfaz de confirmación académica
    |--------------------------------------------------------------------------
    */

    public function show(
        Digitalizacion $digitalizacion
    ): Response {

        try {

            $this->validarContextoConsulta(
                $digitalizacion
            );

            $esActa = in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ACTA,
                true
            );

            $esCertificado =
                $digitalizacion->tipo_documento
                === 'certificado_historico';

            $esSubsanacion =
                $digitalizacion->tipo_documento
                === 'acta_subsanacion';

            $estadoDocumental =
                $this->obtenerEstadoDocumental(
                    $digitalizacion
                );

            $documentoAlmacenado =
                $estadoDocumental['almacenado'];

            $documentoCerrado =
                $estadoDocumental['cerrado'];

            $documentoProtegido =
                $documentoAlmacenado
                || $documentoCerrado;

            /*
             * Los documentos almacenados o cerrados
             * se consultan desde su trazabilidad.
             *
             * No se generan nuevas coincidencias
             * ni nuevas selecciones académicas.
             */

            if ($documentoProtegido) {

                $preparacion =
                    $this->prepararConsultaProtegida(
                        $digitalizacion,
                        $estadoDocumental
                    );

                $tiposActa = [];

            } else {

                $preparacion =
                    $this->confirmacion->preparar(
                        $digitalizacion
                    );

                $tiposActa = $esActa
                    ? $this->catalogos->obtenerTiposActa()
                    : [];

            }

            $puedeCerrar =
                $this->puedeCerrarDocumento(
                    $digitalizacion,
                    $estadoDocumental
                );

            $usuario = auth()->user();

            $puedeRegistrarCursosDesaprobados =
                !$documentoProtegido
                && $digitalizacion->tipo_documento
                    === 'acta_historica'
                && $usuario
                && $usuario->activo
                && $usuario->hasPermission(
                    'cursos_desaprobados.crear'
                );

            $puedeRegistrarSubsanaciones =
                !$documentoProtegido
                && $esSubsanacion
                && $usuario
                && $usuario->activo
                && $usuario->hasPermission(
                    'subsanaciones.crear'
                );

            $puedeConsultarCursosOrigen =
                !$documentoProtegido
                && $esSubsanacion
                && $usuario
                && $usuario->activo
                && $usuario->hasPermission(
                    'cursos_desaprobados.ver'
                )
                && $usuario->hasPermission(
                    'estudiantes.ver'
                )
                && $usuario->hasPermission(
                    'actas.ver'
                );

            return response()
                ->view(
                    'digitalizaciones.confirmacion',
                    [
                        'digitalizacion' =>
                            $digitalizacion,

                        'preparacion' =>
                            $preparacion,

                        'esActa' =>
                            $esActa,

                        'esCertificado' =>
                            $esCertificado,

                        'esSubsanacion' =>
                            $esSubsanacion,

                        'tiposActa' =>
                            $tiposActa,

                        'estadoDocumental' =>
                            $estadoDocumental,

                        'documentoAlmacenado' =>
                            $documentoAlmacenado,

                        'documentoCerrado' =>
                            $documentoCerrado,

                        'documentoProtegido' =>
                            $documentoProtegido,

                        'soloLectura' =>
                            $documentoProtegido,

                        'persistenciaAcademica' =>
                            $estadoDocumental['persistencia'],

                        'cierreDocumental' =>
                            $estadoDocumental['cierre'],

                        'cierreDocumentalPendiente' =>
                            $estadoDocumental['cierre_pendiente'],

                        'puedeCerrar' =>
                            $puedeCerrar,

                        'puedeRegistrarCursosDesaprobados' =>
                            $puedeRegistrarCursosDesaprobados,

                        'puedeRegistrarSubsanaciones' =>
                            $puedeRegistrarSubsanaciones,

                        'puedeConsultarCursosOrigen' =>
                            $puedeConsultarCursosOrigen,

                        'maxAsignaturas' =>
                            self::MAX_ASIGNATURAS,

                        'resultadosSubsanacion' =>
                            self::RESULTADOS_SUBSANACION,
                    ]
                )
                ->header(
                    'Cache-Control',
                    'no-store, private'
                );

        } catch (DomainException $e) {

            abort(
                409,
                $e->getMessage()
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Consulta de catálogos académicos
    |--------------------------------------------------------------------------
    */

    public function catalogo(
        Request $request,
        Digitalizacion $digitalizacion,
        string $catalogo
    ): JsonResponse {

        try {

            $this->validarContexto(
                $digitalizacion
            );

            $datos = $request->validate([
                'q' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'pagina' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:1000',
                ],

                'institucion_educativa_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'nivel_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'grado_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'estudiante_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'asignatura_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],
            ]);

            $busqueda = $datos['q'] ?? null;

            $pagina = (int) (
                $datos['pagina'] ?? 1
            );

            $institucionId = (int) (
                $datos['institucion_educativa_id']
                ?? 0
            );

            $nivelId = (int) (
                $datos['nivel_id'] ?? 0
            );

            $resultado = match ($catalogo) {

                'instituciones' =>
                    $this->catalogos
                        ->buscarInstituciones(
                            $busqueda,
                            $pagina
                        ),

                'niveles' => [
                    'registros' =>
                        $this->catalogos
                            ->obtenerNiveles(
                                $institucionId
                            ),
                ],

                'grados' => [
                    'registros' =>
                        $this->catalogos
                            ->obtenerGrados(
                                $institucionId,
                                $nivelId
                            ),
                ],

                'estudiantes' =>
                    $this->catalogos
                        ->buscarEstudiantes(
                            $busqueda,
                            $pagina
                        ),

                'ubicaciones' =>
                    $this->catalogos
                        ->buscarUbicaciones(
                            $busqueda,
                            $pagina
                        ),

                'tipos-acta' =>
                    $this->obtenerTiposActa(
                        $digitalizacion
                    ),

                'asignaturas' =>
                    $this->buscarAsignaturas(
                        $busqueda,
                        $pagina
                    ),

                'cursos-desaprobados' =>
                    $this->buscarCursosDesaprobadosOrigen(
                        $digitalizacion,
                        $datos,
                        $pagina
                    ),

                default =>
                    throw new DomainException(
                        'El catalogo solicitado no existe.'
                    ),
            };

            return $this->respuestaJson([
                'correcto' => true,

                'catalogo' => $catalogo,

                'datos' => $resultado,
            ]);

        } catch (DomainException $e) {

            return $this->respuestaJson(
                [
                    'correcto' => false,

                    'mensaje' =>
                        $e->getMessage(),
                ],

                422
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Catálogo de asignaturas activas
    |--------------------------------------------------------------------------
    */

    private function buscarAsignaturas(
        ?string $busqueda,
        int $pagina
    ): array {

        $this->exigirPermisos([
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'asignaturas.ver',
        ]);

        $consulta = Asignatura::query()
            ->where('activo', true);

        $busqueda = trim(
            (string) $busqueda
        );

        if ($busqueda !== '') {

            $consulta->where(
                'nombre',
                'like',
                '%' . $busqueda . '%'
            );

        }

        $paginador = $consulta
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(
                self::REGISTROS_POR_PAGINA,
                [
                    'id',
                    'nombre',
                ],
                'pagina',
                $pagina
            );

        $registros = $paginador
            ->getCollection()
            ->map(
                static function (
                    Asignatura $asignatura
                ): array {

                    return [
                        'id' =>
                            (int) $asignatura->id,

                        'nombre' =>
                            $asignatura->nombre,

                        'etiqueta' =>
                            $asignatura->nombre,
                    ];

                }
            )
            ->values()
            ->all();

        return $this->prepararCatalogoPaginado(
            $registros,
            $paginador
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Consulta base de cursos desaprobados de origen
    |--------------------------------------------------------------------------
    */

    private function consultaCursosDesaprobadosOrigen(
        int $estudianteId,
        int $asignaturaId,
        int $institucionId,
        int $nivelId,
        int $gradoId,
        int $anioSubsanacion
    ) {

        return DB::table(
            'cursos_desaprobados as cd'
        )
            ->join(
                'acta_estudiantes as ae',
                'ae.id',
                '=',
                'cd.acta_estudiante_id'
            )
            ->join(
                'actas as a',
                'a.id',
                '=',
                'ae.acta_id'
            )
            ->join(
                'estudiantes as e',
                'e.id',
                '=',
                'ae.estudiante_id'
            )
            ->join(
                'asignaturas as asi',
                'asi.id',
                '=',
                'cd.asignatura_id'
            )
            ->join(
                'tipos_acta as ta',
                'ta.id',
                '=',
                'a.tipo_acta_id'
            )
            ->join(
                'instituciones_educativas as ie',
                'ie.id',
                '=',
                'a.institucion_educativa_id'
            )
            ->join(
                'niveles as n',
                'n.id',
                '=',
                'a.nivel_id'
            )
            ->join(
                'grados as g',
                'g.id',
                '=',
                'a.grado_id'
            )
            ->where('cd.activo', true)
            ->where('ae.activo', true)
            ->where('a.activo', true)
            ->where('e.activo', true)
            ->where('asi.activo', true)
            ->where('ta.activo', true)
            ->where('ie.activo', true)
            ->where('n.activo', true)
            ->where('g.activo', true)
            ->where(
                'ae.estudiante_id',
                $estudianteId
            )
            ->where(
                'cd.asignatura_id',
                $asignaturaId
            )
            ->where(
                'a.institucion_educativa_id',
                $institucionId
            )
            ->where(
                'a.nivel_id',
                $nivelId
            )
            ->where(
                'a.grado_id',
                $gradoId
            )
            ->where(
                'a.anio',
                '<=',
                $anioSubsanacion
            )
            ->where(
                'a.anio',
                '>=',
                1800
            )
            ->whereRaw(
                'LOWER(TRIM(ta.nombre)) <> ?',
                ['acta de subsanación']
            );

    }

    /*
    |--------------------------------------------------------------------------
    | Búsqueda de cursos desaprobados compatibles
    |--------------------------------------------------------------------------
    */

    private function buscarCursosDesaprobadosOrigen(
        Digitalizacion $digitalizacion,
        array $datos,
        int $pagina
    ): array {

        if (
            $digitalizacion->tipo_documento
            !== 'acta_subsanacion'
        ) {

            throw new DomainException(
                'La consulta de cursos desaprobados de origen '
                . 'solo esta disponible para actas de subsanacion.'
            );

        }

        $this->exigirPermisos([
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'cursos_desaprobados.ver',
            'estudiantes.ver',
            'actas.ver',
        ]);

        $camposRequeridos = [
            'estudiante_id',
            'asignatura_id',
            'institucion_educativa_id',
            'nivel_id',
            'grado_id',
        ];

        $identificadores = [];

        foreach ($camposRequeridos as $campo) {

            $identificadores[$campo] =
                $this->validarIdentificador(
                    $datos[$campo] ?? null,
                    $campo
                );

        }

        $anioSubsanacion =
            $this->obtenerAnioSubsanacion(
                $digitalizacion
            );

        $consulta =
            $this->consultaCursosDesaprobadosOrigen(
                $identificadores['estudiante_id'],
                $identificadores['asignatura_id'],
                $identificadores['institucion_educativa_id'],
                $identificadores['nivel_id'],
                $identificadores['grado_id'],
                $anioSubsanacion
            );

        $fechaSubsanacion =
            $this->obtenerFechaSubsanacion(
                $digitalizacion
            );

        if ($fechaSubsanacion !== null) {

            $consulta->where(
                function ($query) use (
                    $fechaSubsanacion
                ) {

                    $query
                        ->whereNull('a.fecha_acta')
                        ->orWhereDate(
                            'a.fecha_acta',
                            '<=',
                            $fechaSubsanacion
                        );

                }
            );

        }

        $busqueda = trim(
            (string) ($datos['q'] ?? '')
        );

        if ($busqueda !== '') {

            $consulta->where(
                function ($query) use (
                    $busqueda
                ) {

                    $query->where(
                        'a.numero_acta',
                        'like',
                        '%' . $busqueda . '%'
                    );

                    if (
                        preg_match(
                            '/^\d{4}$/D',
                            $busqueda
                        )
                    ) {

                        $query->orWhere(
                            'a.anio',
                            (int) $busqueda
                        );

                    }

                }
            );

        }

        $paginador = $consulta
            ->orderByDesc('a.anio')
            ->orderBy('a.numero_acta')
            ->orderBy('cd.id')
            ->paginate(
                self::REGISTROS_POR_PAGINA,
                [
                    'cd.id',
                    'cd.asignatura_id',
                    'cd.acta_estudiante_id',
                    'ae.estudiante_id',
                    'a.id as acta_origen_id',
                    'a.numero_acta',
                    'a.anio',
                    'a.fecha_acta',
                    'a.seccion',
                    'a.institucion_educativa_id',
                    'a.nivel_id',
                    'a.grado_id',
                    'asi.nombre as asignatura',
                ],
                'pagina',
                $pagina
            );

        $registros = $paginador
            ->getCollection()
            ->map(
                static function ($curso): array {

                    $numeroActa =
                        $curso->numero_acta
                        ?? 'Sin numero';

                    $etiqueta =
                        $curso->asignatura
                        . ' | Anio: '
                        . $curso->anio
                        . ' | Acta: '
                        . $numeroActa;

                    if (
                        $curso->seccion !== null
                        && $curso->seccion !== ''
                    ) {

                        $etiqueta .=
                            ' | Seccion: '
                            . $curso->seccion;

                    }

                    $etiqueta .=
                        ' | Registro ID: '
                        . $curso->id;

                    return [
                        'id' =>
                            (int) $curso->id,

                        'curso_desaprobado_id' =>
                            (int) $curso->id,

                        'acta_estudiante_id' =>
                            (int) $curso->acta_estudiante_id,

                        'acta_origen_id' =>
                            (int) $curso->acta_origen_id,

                        'estudiante_id' =>
                            (int) $curso->estudiante_id,

                        'asignatura_id' =>
                            (int) $curso->asignatura_id,

                        'asignatura' =>
                            $curso->asignatura,

                        'institucion_educativa_id' =>
                            (int) $curso->institucion_educativa_id,

                        'nivel_id' =>
                            (int) $curso->nivel_id,

                        'grado_id' =>
                            (int) $curso->grado_id,

                        'numero_acta' =>
                            $curso->numero_acta,

                        'anio' =>
                            (int) $curso->anio,

                        'fecha_acta' =>
                            $curso->fecha_acta,

                        'seccion' =>
                            $curso->seccion,

                        'etiqueta' =>
                            $etiqueta,
                    ];

                }
            )
            ->values()
            ->all();

        return $this->prepararCatalogoPaginado(
            $registros,
            $paginador
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Formato de catálogos paginados
    |--------------------------------------------------------------------------
    */

    private function prepararCatalogoPaginado(
        array $registros,
        \Illuminate\Pagination\LengthAwarePaginator $paginador
    ): array {

        return [
            'registros' =>
                $registros,

            'pagina' =>
                $paginador->currentPage(),

            'ultima_pagina' =>
                $paginador->lastPage(),

            'por_pagina' =>
                $paginador->perPage(),

            'total' =>
                $paginador->total(),

            'hay_mas' =>
                $paginador->hasMorePages(),
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de una selección académica
    |--------------------------------------------------------------------------
    */

    public function validar(
        Request $request,
        Digitalizacion $digitalizacion
    ): JsonResponse {

        if (
            strlen($request->getContent())
            > self::MAX_SOLICITUD_BYTES
        ) {

            return $this->respuestaJson(
                [
                    'correcto' => false,

                    'mensaje' =>
                        'La solicitud supera el tamano permitido.',
                ],

                413
            );

        }

        $esActa = in_array(
            $digitalizacion->tipo_documento,
            self::TIPOS_ACTA,
            true
        );

        $esCertificado =
            $digitalizacion->tipo_documento
            === 'certificado_historico';

        $esSubsanacion =
            $digitalizacion->tipo_documento
            === 'acta_subsanacion';

        if (!$esActa && !$esCertificado) {

            return $this->respuestaJson(
                [
                    'correcto' => false,

                    'mensaje' =>
                        'El tipo de documento no admite '
                        . 'confirmacion academica.',
                ],

                422
            );

        }

        try {

            $this->validarContexto(
                $digitalizacion
            );

        } catch (DomainException $e) {

            return $this->respuestaJson(
                [
                    'correcto' => false,

                    'mensaje' =>
                        $e->getMessage(),
                ],

                409
            );

        }

        $reglas = [
            'revision_version' => [
                'required',
                'string',
                'max:100',
            ],

            'seleccion' => [
                'required',
                'array:institucion_educativa_id,nivel_id,grado_id,estudiante_id,estudiantes,periodos_academicos,asignaturas,confirmado,justificacion,ubicacion_id,tipo_acta_id',
            ],

            'seleccion.institucion_educativa_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.nivel_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.confirmado' => [
                'required',
                'accepted',
            ],

            'seleccion.justificacion' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'seleccion.ubicacion_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.estudiantes' => [
                'required',
                'array',
                'min:1',
                $esActa ? 'max:500' : 'size:1',
            ],

            'seleccion.estudiantes.*' => [
                'required',
                'array:indice,estudiante_id,confirmado,justificacion',
            ],

            'seleccion.estudiantes.*.indice' => [
                'required',
                'integer',
                'min:0',
                'max:499',
            ],

            'seleccion.estudiantes.*.estudiante_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.estudiantes.*.confirmado' => [
                'required',
                'accepted',
            ],

            'seleccion.estudiantes.*.justificacion' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'seleccion.asignaturas' => [
                $esSubsanacion
                    ? 'required'
                    : 'sometimes',

                'array',

                'max:' . self::MAX_ASIGNATURAS,
            ],

            'seleccion.asignaturas.*' => [
                'required',
                'array:indice,asignatura_id,curso_desaprobado_id,confirmado,justificacion',
            ],

            'seleccion.asignaturas.*.indice' => [
                'required',
                'integer',
                'min:0',
                'max:' . (
                    self::MAX_ASIGNATURAS - 1
                ),
                'distinct',
            ],

            'seleccion.asignaturas.*.asignatura_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'seleccion.asignaturas.*.confirmado' => [
                'required',
                'accepted',
            ],

            'seleccion.asignaturas.*.justificacion' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];

        if ($esSubsanacion) {

            $reglas[
                'seleccion.asignaturas'
            ][] = 'min:1';

            $reglas[
                'seleccion.asignaturas.*.curso_desaprobado_id'
            ] = [
                'required',
                'integer',
                'min:1',
                'distinct',
            ];

        } else {

            $reglas[
                'seleccion.asignaturas.*.curso_desaprobado_id'
            ] = [
                'nullable',
                'prohibited',
            ];

        }

        if ($esActa) {

            $reglas['seleccion.grado_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.tipo_acta_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.estudiante_id'] = [
                'nullable',
                'prohibited',
            ];

            $reglas['seleccion.periodos_academicos'] = [
                'nullable',
                'array',
                'max:0',
            ];

        }

        if ($esCertificado) {

            $reglas['seleccion.grado_id'] = [
                'nullable',
                'prohibited',
            ];

            $reglas['seleccion.tipo_acta_id'] = [
                'nullable',
                'prohibited',
            ];

            $reglas['seleccion.estudiante_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.periodos_academicos'] = [
                'required',
                'array',
                'min:1',
                'max:30',
            ];

            $reglas['seleccion.periodos_academicos.*'] = [
                'required',
                'array:indice,grado_id,anio,confirmado,justificacion',
            ];

            $reglas['seleccion.periodos_academicos.*.indice'] = [
                'required',
                'integer',
                'min:0',
                'max:29',
            ];

            $reglas['seleccion.periodos_academicos.*.grado_id'] = [
                'required',
                'integer',
                'min:1',
            ];

            $reglas['seleccion.periodos_academicos.*.anio'] = [
                'required',
                'integer',
                'min:1800',
                'max:' . date('Y'),
            ];

            $reglas['seleccion.periodos_academicos.*.confirmado'] = [
                'required',
                'accepted',
            ];

            $reglas['seleccion.periodos_academicos.*.justificacion'] = [
                'nullable',
                'string',
                'max:2000',
            ];

        }

        $datos = $request->validate(
            $reglas
        );

        try {

            $seleccion = $this->normalizarSeleccion(
                $datos['seleccion']
            );

            $resultado =
                $this->confirmacion->confirmar(
                    $digitalizacion,
                    $datos['revision_version'],
                    $seleccion
                );

            /*
             * Validación de la ubicación física.
             */

            $ubicacion =
                $this->catalogos->validarUbicacion(
                    $seleccion['ubicacion_id']
                );

            $resultado['datos_academicos']['ubicacion_id'] =
                (int) $ubicacion->id;

            $resultado['ubicacion'] = [
                'id' =>
                    (int) $ubicacion->id,

                'etiqueta' =>
                    $ubicacion->codigo_ubicacion,
            ];

            /*
             * Validación del tipo de acta.
             */

            if ($esActa) {

                $tipoActa =
                    $this->catalogos->validarTipoActa(
                        $seleccion['tipo_acta_id']
                    );

                $this->validarTipoActaDocumental(
                    $digitalizacion->tipo_documento,
                    (string) $tipoActa->nombre
                );

                $resultado['datos_academicos']['tipo_acta_id'] =
                    (int) $tipoActa->id;

                $resultado['tipo_acta'] = [
                    'id' =>
                        (int) $tipoActa->id,

                    'nombre' =>
                        $tipoActa->nombre,
                ];

            }

            /*
             * Validación complementaria de asignaturas
             * y cursos desaprobados de origen.
             */

            $resultado =
                $this->validarSeleccionAsignaturas(
                    $digitalizacion,
                    $seleccion,
                    $resultado
                );

            /*
             * La validación todavía no almacena
             * información académica en MySQL.
             */

            $resultado['persistido'] = false;

            $resultado['permite_almacenamiento'] = false;

            return $this->respuestaJson([
                'correcto' => true,

                'mensaje' =>
                    'La seleccion academica ha superado '
                    . 'las comprobaciones preliminares. '
                    . 'Todavia no se han almacenado '
                    . 'registros definitivos.',

                'resultado' =>
                    $resultado,
            ]);

        } catch (DomainException $e) {

            return $this->respuestaJson(
                [
                    'correcto' => false,

                    'mensaje' =>
                        $e->getMessage(),
                ],

                422
            );

        }

    }
        /*
    |--------------------------------------------------------------------------
    | Validación complementaria de asignaturas
    |--------------------------------------------------------------------------
    */

    private function validarSeleccionAsignaturas(
        Digitalizacion $digitalizacion,
        array $seleccion,
        array $resultado
    ): array {

        $academicos = $resultado['datos_academicos'] ?? null;

        if (
            !is_array($academicos)
            || ($resultado['confirmado'] ?? false) !== true
        ) {

            throw new DomainException(
                'No existe una confirmacion academica valida.'
            );

        }

        $asignaturas = $academicos['asignaturas'] ?? [];

        $seleccionadas = $seleccion['asignaturas'] ?? [];

        if (
            !is_array($asignaturas)
            || !array_is_list($asignaturas)
            || !is_array($seleccionadas)
            || !array_is_list($seleccionadas)
            || count($asignaturas) !== count($seleccionadas)
            || count($asignaturas) > self::MAX_ASIGNATURAS
        ) {

            throw new DomainException(
                'La seleccion de asignaturas no coincide '
                . 'con la confirmacion academica.'
            );

        }

        $esSubsanacion =
            $digitalizacion->tipo_documento
            === 'acta_subsanacion';

        if ($esSubsanacion && $asignaturas === []) {

            throw new DomainException(
                'Debe confirmar las asignaturas '
                . 'del acta de subsanacion.'
            );

        }

        if ($asignaturas === []) {

            return $resultado;

        }

        $this->exigirPermisos([
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'asignaturas.ver',
        ]);

        $seleccionPorIndice = [];

        foreach ($seleccionadas as $fila) {

            if (!is_array($fila)) {

                throw new DomainException(
                    'Existe una seleccion de asignatura invalida.'
                );

            }

            $indice = $fila['indice'] ?? null;

            if (
                !is_int($indice)
                || $indice < 0
                || $indice >= count($asignaturas)
                || isset($seleccionPorIndice[$indice])
            ) {

                throw new DomainException(
                    'Existe un indice de asignatura '
                    . 'incorrecto o duplicado.'
                );

            }

            $seleccionPorIndice[$indice] = $fila;

        }

        $confirmadas = [];

        $cursosDesaprobados = [];

        $subsanaciones = [];

        $indicesUtilizados = [];

        $cursosUtilizados = [];

        $decisionesOrigen = [];

        if ($esSubsanacion) {

            $this->exigirPermisos([
                'subsanaciones.crear',
                'cursos_desaprobados.ver',
                'estudiantes.ver',
                'actas.ver',
            ]);

        }

        foreach ($asignaturas as $asignatura) {

            if (!is_array($asignatura)) {

                throw new DomainException(
                    'Existe una asignatura confirmada invalida.'
                );

            }

            $indice = $asignatura['indice'] ?? null;

            if (
                !is_int($indice)
                || !isset($seleccionPorIndice[$indice])
                || isset($indicesUtilizados[$indice])
            ) {

                throw new DomainException(
                    'No existe correspondencia entre '
                    . 'la asignatura y su seleccion.'
                );

            }

            $indicesUtilizados[$indice] = true;

            $fila = $seleccionPorIndice[$indice];

            if (
                ($asignatura['confirmado'] ?? false) !== true
                || ($fila['confirmado'] ?? false) !== true
            ) {

                throw new DomainException(
                    'Debe confirmar todas las asignaturas.'
                );

            }

            $asignaturaId = $this->validarIdentificador(
                $asignatura['asignatura_id'] ?? null,
                'asignatura confirmada'
            );

            if (
                $asignaturaId !==
                $this->validarIdentificador(
                    $fila['asignatura_id'] ?? null,
                    'asignatura seleccionada'
                )
            ) {

                throw new DomainException(
                    'La asignatura seleccionada no coincide '
                    . 'con la asignatura confirmada.'
                );

            }

            $asignatura['curso_desaprobado_id'] = null;

            $asignatura['origen_subsanacion'] = null;

            $esCursoDesaprobado =
                ($asignatura['es_curso_desaprobado'] ?? false)
                === true;

            $esFilaSubsanacion =
                ($asignatura['es_subsanacion'] ?? false)
                === true;

            $requiereOrigen =
                ($asignatura[
                    'requiere_vinculo_curso_desaprobado'
                ] ?? false) === true;

            if ($esCursoDesaprobado) {

                if (
                    $digitalizacion->tipo_documento
                        !== 'acta_historica'
                    || ($asignatura['resultado'] ?? null)
                        !== 'desaprobado'
                    || $esFilaSubsanacion
                    || $requiereOrigen
                ) {

                    throw new DomainException(
                        'La clasificacion del curso '
                        . 'desaprobado no es valida.'
                    );

                }

                $this->exigirPermisos([
                    'cursos_desaprobados.crear',
                ]);

                $this->validarLongitudTexto(
                    $asignatura['observacion'] ?? null,
                    255,
                    'observacion del curso desaprobado '
                    . 'de la fila ' . ($indice + 1)
                );

                $cursosDesaprobados[] = $asignatura;

            }

            if ($esSubsanacion) {

                if (
                    !$esFilaSubsanacion
                    || !$requiereOrigen
                    || $esCursoDesaprobado
                ) {

                    throw new DomainException(
                        'La clasificacion de la subsanacion '
                        . 'no es valida.'
                    );

                }

                if (
                    !in_array(
                        $asignatura['resultado'] ?? null,
                        self::RESULTADOS_SUBSANACION,
                        true
                    )
                ) {

                    throw new DomainException(
                        'La subsanacion de la fila '
                        . ($indice + 1)
                        . ' debe contener un resultado expreso: '
                        . 'Aprobado, Desaprobado o Pendiente.'
                    );

                }

                $cursoId = $this->validarIdentificador(
                    $fila['curso_desaprobado_id'] ?? null,
                    'curso desaprobado de origen '
                    . 'de la fila ' . ($indice + 1)
                );

                if (isset($cursosUtilizados[$cursoId])) {

                    throw new DomainException(
                        'El mismo curso desaprobado de origen '
                        . 'no puede seleccionarse mas de una vez.'
                    );

                }

                $cursosUtilizados[$cursoId] = true;

                $this->validarLongitudTexto(
                    $asignatura['calificacion'] ?? null,
                    20,
                    'calificacion de la subsanacion '
                    . 'de la fila ' . ($indice + 1)
                );

                $this->validarLongitudTexto(
                    $asignatura['observacion'] ?? null,
                    255,
                    'observacion de la subsanacion '
                    . 'de la fila ' . ($indice + 1)
                );

                $origen = $this->validarCursoOrigen(
                    $digitalizacion,
                    $cursoId,
                    $asignatura,
                    $academicos
                );

                $asignatura['curso_desaprobado_id'] =
                    $cursoId;

                $asignatura['origen_subsanacion'] =
                    $origen;

                $subsanaciones[] = $asignatura;

                $decisionesOrigen[] = [
                    'indice' => $indice,

                    'curso_desaprobado_id' =>
                        $cursoId,

                    'origen' =>
                        $origen,

                    'confirmado' => true,

                    'validacion_preliminar' => true,
                ];

            } else {

                if (
                    $esFilaSubsanacion
                    || $requiereOrigen
                    || ($fila['curso_desaprobado_id'] ?? null)
                        !== null
                ) {

                    throw new DomainException(
                        'El documento no admite vinculaciones '
                        . 'con cursos desaprobados de origen.'
                    );

                }

            }

            $confirmadas[] = $asignatura;

        }

        $resultado['datos_academicos']['asignaturas'] =
            $confirmadas;

        $resultado['datos_academicos']['cursos_desaprobados'] =
            $cursosDesaprobados;

        $resultado['datos_academicos']['subsanaciones'] =
            $subsanaciones;

        if (!is_array($resultado['decisiones'] ?? null)) {

            throw new DomainException(
                'La trazabilidad de las decisiones '
                . 'academicas no es valida.'
            );

        }

        $resultado['decisiones']['cursos_origen'] =
            $decisionesOrigen;

        $resultado['resumen_asignaturas'] = [

            'total_asignaturas' =>
                count($confirmadas),

            'total_cursos_desaprobados' =>
                count($cursosDesaprobados),

            'total_subsanaciones' =>
                count($subsanaciones),

            'total_cursos_origen_verificados' =>
                count($decisionesOrigen),

            'validacion_preliminar' => true,

            'persistido' => false,

        ];

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación preliminar del curso desaprobado de origen
    |--------------------------------------------------------------------------
    */

    private function validarCursoOrigen(
        Digitalizacion $digitalizacion,
        int $cursoId,
        array $asignatura,
        array $academicos
    ): array {

        if (
            $digitalizacion->tipo_documento
            !== 'acta_subsanacion'
        ) {

            throw new DomainException(
                'El documento no admite cursos de origen.'
            );

        }

        $estudianteId = $this->validarIdentificador(
            $asignatura['estudiante_id'] ?? null,
            'estudiante'
        );

        $asignaturaId = $this->validarIdentificador(
            $asignatura['asignatura_id'] ?? null,
            'asignatura'
        );

        $institucionId = $this->validarIdentificador(
            $academicos['institucion_educativa_id'] ?? null,
            'institucion educativa'
        );

        $nivelId = $this->validarIdentificador(
            $academicos['nivel_id'] ?? null,
            'nivel educativo'
        );

        $gradoId = $this->validarIdentificador(
            $asignatura['grado_id'] ?? null,
            'grado academico'
        );

        $anioSubsanacion =
            $this->obtenerAnioSubsanacion(
                $digitalizacion
            );

        $fechaSubsanacion =
            $this->obtenerFechaSubsanacion(
                $digitalizacion
            );

        $consulta = $this->consultaCursosDesaprobadosOrigen(
            $estudianteId,
            $asignaturaId,
            $institucionId,
            $nivelId,
            $gradoId,
            $anioSubsanacion
        );

        $curso = $consulta
            ->where('cd.id', $cursoId)
            ->first([
                'cd.id',
                'cd.acta_estudiante_id',
                'cd.asignatura_id',
                'ae.estudiante_id',
                'a.id as acta_origen_id',
                'a.numero_acta',
                'a.anio',
                'a.fecha_acta',
                'a.institucion_educativa_id',
                'a.nivel_id',
                'a.grado_id',
                'asi.nombre as asignatura',
            ]);

        if (!$curso) {

            throw new DomainException(
                'El curso desaprobado de origen seleccionado '
                . 'no se encuentra activo o no coincide con '
                . 'el estudiante, asignatura, institucion, '
                . 'nivel, grado o anio academico.'
            );

        }

        $fechaOrigen = $this->validarFechaDocumental(
            $curso->fecha_acta,
            'fecha del acta de origen'
        );

        if (
            $fechaOrigen !== null
            && $fechaSubsanacion !== null
            && $fechaSubsanacion < $fechaOrigen
        ) {

            throw new DomainException(
                'La fecha de subsanacion no puede ser '
                . 'anterior a la fecha del acta de origen.'
            );

        }

        return [

            'curso_desaprobado_id' =>
                (int) $curso->id,

            'acta_estudiante_id' =>
                (int) $curso->acta_estudiante_id,

            'acta_origen_id' =>
                (int) $curso->acta_origen_id,

            'numero_acta_origen' =>
                $curso->numero_acta,

            'estudiante_id' =>
                (int) $curso->estudiante_id,

            'asignatura_id' =>
                (int) $curso->asignatura_id,

            'asignatura' =>
                $curso->asignatura,

            'institucion_educativa_id' =>
                (int) $curso->institucion_educativa_id,

            'nivel_id' =>
                (int) $curso->nivel_id,

            'grado_id' =>
                (int) $curso->grado_id,

            'anio_origen' =>
                (int) $curso->anio,

            'anio_subsanacion' =>
                $anioSubsanacion,

            'fecha_acta_origen' =>
                $fechaOrigen,

            'fecha_subsanacion' =>
                $fechaSubsanacion,

            'vinculo_explicito' => true,

            'validacion_preliminar' => true,

            'persistido' => false,

        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Año académico de la subsanación
    |--------------------------------------------------------------------------
    */

    private function obtenerAnioSubsanacion(
        Digitalizacion $digitalizacion
    ): int {

        $datos = $digitalizacion->datos_extraidos;

        $valor =
            $datos['revision']['fields']['anio_academico']
            ?? null;

        if (!is_int($valor) && !is_string($valor)) {

            throw new DomainException(
                'Debe registrar un anio academico valido '
                . 'en la revision documental.'
            );

        }

        $anio = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1800,
                    'max_range' => (int) now()->format('Y'),
                ],
            ]
        );

        if ($anio === false) {

            throw new DomainException(
                'El anio academico de la subsanacion '
                . 'no se encuentra dentro del rango permitido.'
            );

        }

        return (int) $anio;

    }

    /*
    |--------------------------------------------------------------------------
    | Fecha documental de la subsanación
    |--------------------------------------------------------------------------
    */

    private function obtenerFechaSubsanacion(
        Digitalizacion $digitalizacion
    ): ?string {

        $datos = $digitalizacion->datos_extraidos;

        return $this->validarFechaDocumental(
            $datos['revision']['fields']['fecha_acta']
                ?? null,
            'fecha del acta de subsanacion'
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de fechas documentales
    |--------------------------------------------------------------------------
    */

    private function validarFechaDocumental(
        mixed $valor,
        string $campo
    ): ?string {

        if ($valor === null) {

            return null;

        }

        if ($valor instanceof \DateTimeInterface) {

            $valor = $valor->format('Y-m-d');

        }

        if (!is_string($valor)) {

            throw new DomainException(
                'El campo ' . $campo
                . ' no contiene una fecha valida.'
            );

        }

        $fecha = trim($valor);

        if ($fecha === '') {

            return null;

        }

        if (!preg_match(
            '/^\d{4}-\d{2}-\d{2}$/D',
            $fecha
        )) {

            throw new DomainException(
                'El campo ' . $campo
                . ' debe utilizar el formato AAAA-MM-DD.'
            );

        }

        $partes = explode('-', $fecha);

        $anio = (int) $partes[0];

        $mes = (int) $partes[1];

        $dia = (int) $partes[2];

        if (
            !checkdate($mes, $dia, $anio)
            || $anio < 1800
            || $fecha > now()->toDateString()
        ) {

            throw new DomainException(
                'El campo ' . $campo
                . ' contiene una fecha fuera del rango permitido.'
            );

        }

        return $fecha;

    }

    /*
    |--------------------------------------------------------------------------
    | Compatibilidad del tipo de acta
    |--------------------------------------------------------------------------
    */

    private function validarTipoActaDocumental(
        string $tipoDocumento,
        string $nombreTipoActa
    ): void {

        $nombre = mb_strtolower(
            trim($nombreTipoActa),
            'UTF-8'
        );

        $esSubsanacion =
            $nombre === 'acta de subsanación';

        if (
            $tipoDocumento === 'acta_subsanacion'
            && !$esSubsanacion
        ) {

            throw new DomainException(
                'Debe seleccionar el tipo Acta de subsanacion.'
            );

        }

        if (
            $tipoDocumento === 'acta_historica'
            && $esSubsanacion
        ) {

            throw new DomainException(
                'Un acta historica no puede confirmarse '
                . 'como acta de subsanacion.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Verificación complementaria de permisos
    |--------------------------------------------------------------------------
    */

    private function exigirPermisos(
        array $permisos
    ): void {

        $usuario = auth()->user();

        if (!$usuario || !$usuario->activo) {

            abort(
                403,
                'El usuario no se encuentra autorizado.'
            );

        }

        foreach ($permisos as $permiso) {

            if (!$usuario->hasPermission($permiso)) {

                abort(
                    403,
                    'El usuario no dispone del permiso requerido: '
                    . $permiso
                );

            }

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de identificadores
    |--------------------------------------------------------------------------
    */

    private function validarIdentificador(
        mixed $valor,
        string $campo
    ): int {

        if (!is_int($valor) && !is_string($valor)) {

            throw new DomainException(
                'El identificador de ' . $campo
                . ' no es valido.'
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

        return (int) $identificador;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de longitud de textos académicos
    |--------------------------------------------------------------------------
    */

    private function validarLongitudTexto(
        mixed $valor,
        int $maximo,
        string $campo
    ): void {

        if ($valor === null) {

            return;

        }

        if (!is_string($valor) && !is_int($valor)) {

            throw new DomainException(
                'El campo ' . $campo
                . ' no contiene un texto valido.'
            );

        }

        $texto = trim((string) $valor);

        if (!mb_check_encoding($texto, 'UTF-8')) {

            throw new DomainException(
                'El campo ' . $campo
                . ' contiene caracteres invalidos.'
            );

        }

        if (mb_strlen($texto, 'UTF-8') > $maximo) {

            throw new DomainException(
                'El campo ' . $campo
                . ' supera la longitud maxima de '
                . $maximo . ' caracteres.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Validación del contexto de consulta
    |--------------------------------------------------------------------------
    |
    | Permite consultar documentos en revisión
    | y documentos validados definitivamente.
    |
    */

    private function validarContextoConsulta(
        Digitalizacion $digitalizacion
    ): void {

        if (!$digitalizacion->activo) {

            throw new DomainException(
                'El documento digitalizado esta inactivo.'
            );

        }

        if (
            $digitalizacion->estado_ocr
            !== 'procesado'
        ) {

            throw new DomainException(
                'El documento no tiene un OCR finalizado.'
            );

        }

        if (
            !in_array(
                $digitalizacion->estado_revision,
                [
                    'en_revision',
                    'validado',
                ],
                true
            )
        ) {

            throw new DomainException(
                'El documento no se encuentra disponible '
                . 'para la consulta academica.'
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
                'El tipo de documento no es compatible.'
            );

        }

        $datos = $digitalizacion->datos_extraidos;

        if (
            !is_array($datos)
            || !is_array($datos['revision'] ?? null)
            || ($datos['revision']['schema_version'] ?? null) !== 1
            || !is_string($datos['revision']['version'] ?? null)
            || trim($datos['revision']['version']) === ''
            || !is_array($datos['revision']['fields'] ?? null)
            || !is_array($datos['revision']['students'] ?? null)
            || !is_array($datos['revision']['academic_periods'] ?? null)
        ) {

            throw new DomainException(
                'Debe guardar una revision documental valida.'
            );

        }

        if (
            array_key_exists(
                'subjects',
                $datos['revision']
            )
            && (
                !is_array($datos['revision']['subjects'])
                || !array_is_list($datos['revision']['subjects'])
                || count($datos['revision']['subjects'])
                    > self::MAX_ASIGNATURAS
            )
        ) {

            throw new DomainException(
                'La informacion de asignaturas '
                . 'de la revision documental no es valida.'
            );

        }

        $this->confirmacion
            ->validarProcesamientoInactivo(
                $digitalizacion
            );

    }

    /*
    |--------------------------------------------------------------------------
    | Identificación del estado documental
    |--------------------------------------------------------------------------
    */

    private function obtenerEstadoDocumental(
        Digitalizacion $digitalizacion
    ): array {

        $datos = $digitalizacion->datos_extraidos;

        if (!is_array($datos)) {

            throw new DomainException(
                'La informacion documental no es valida.'
            );

        }

        $existePersistencia = array_key_exists(
            'persistencia_academica',
            $datos
        );

        $existeCierre = array_key_exists(
            'cierre_documental',
            $datos
        );

        $persistencia =
            $datos['persistencia_academica'] ?? null;

        $cierre =
            $datos['cierre_documental'] ?? null;

        $estadoValidado =
            $digitalizacion->estado_revision
            === 'validado';

        $version =
            $datos['revision']['version'] ?? null;

        /*
         * La existencia de una marca de persistencia
         * exige una estructura válida.
         */

        if ($existePersistencia) {

            if (
                !is_array($persistencia)
                || ($persistencia['schema_version'] ?? null) !== 1
                || ($persistencia['persistido'] ?? null) !== true
                || !is_bool(
                    $persistencia['cierre_documental_pendiente']
                    ?? null
                )
                || (int) ($persistencia['digitalizacion_id'] ?? 0)
                    !== (int) $digitalizacion->id
                || ($persistencia['tipo_documento'] ?? null)
                    !== $digitalizacion->tipo_documento
                || !is_string(
                    $persistencia['revision_version'] ?? null
                )
                || !is_string($version)
                || !hash_equals(
                    $version,
                    $persistencia['revision_version']
                )
                || !is_array(
                    $persistencia['datos_academicos'] ?? null
                )
                || !is_array(
                    $persistencia['datos_documentales'] ?? null
                )
                || !is_array(
                    $persistencia['decisiones'] ?? null
                )
                || !is_array(
                    $persistencia['resultado'] ?? null
                )
            ) {

                throw new DomainException(
                    'La trazabilidad del almacenamiento '
                    . 'academico presenta inconsistencias.'
                );

            }

            $academicos =
                $persistencia['datos_academicos'];

            foreach ([
                'asignaturas',
                'cursos_desaprobados',
                'subsanaciones',
            ] as $campo) {

                if (
                    array_key_exists($campo, $academicos)
                    && (
                        !is_array($academicos[$campo])
                        || !array_is_list($academicos[$campo])
                        || count($academicos[$campo])
                            > self::MAX_ASIGNATURAS
                    )
                ) {

                    throw new DomainException(
                        'La trazabilidad academica contiene '
                        . 'informacion inconsistente en '
                        . $campo . '.'
                    );

                }

            }

        }

        /*
         * Verificar coherencia de la marca de cierre.
         */

        if ($existeCierre) {

            if (
                !$existePersistencia
                || !is_array($cierre)
                || ($cierre['schema_version'] ?? null) !== 1
                || ($cierre['cierre_definitivo'] ?? null) !== true
                || ($cierre['integridad_verificada'] ?? null) !== true
                || (int) ($cierre['digitalizacion_id'] ?? 0)
                    !== (int) $digitalizacion->id
                || ($cierre['tipo_documento'] ?? null)
                    !== $digitalizacion->tipo_documento
                || ($cierre['estado_final'] ?? null)
                    !== 'validado'
                || !is_string(
                    $cierre['revision_version'] ?? null
                )
                || !is_string($version)
                || !hash_equals(
                    $version,
                    $cierre['revision_version']
                )
                || !$estadoValidado
                || ($persistencia['cierre_documental_pendiente']
                    ?? null) !== false
            ) {

                throw new DomainException(
                    'La trazabilidad del cierre documental '
                    . 'presenta inconsistencias.'
                );

            }

        }

        /*
         * No permitir un estado validado sin cierre
         * documental registrado.
         */

        if (
            $estadoValidado
            && !$existeCierre
        ) {

            throw new DomainException(
                'El documento figura como validado, '
                . 'pero no contiene un cierre documental valido.'
            );

        }

        /*
         * Un almacenamiento todavía no cerrado debe
         * conservar el estado pendiente de cierre.
         */

        if (
            $existePersistencia
            && !$existeCierre
            && (
                $digitalizacion->estado_revision
                    !== 'en_revision'
                || ($persistencia['cierre_documental_pendiente']
                    ?? null) !== true
            )
        ) {

            throw new DomainException(
                'El estado del almacenamiento academico '
                . 'no coincide con el estado documental.'
            );

        }

        $almacenado = $existePersistencia;

        $cerrado =
            $estadoValidado
            && $existeCierre;

        $cierrePendiente =
            $almacenado
            && !$cerrado
            && ($persistencia['cierre_documental_pendiente']
                ?? false) === true;

        return [
            'estado' => $cerrado
                ? 'validado'
                : (
                    $almacenado
                        ? 'almacenado'
                        : 'en_revision'
                ),

            'almacenado' =>
                $almacenado,

            'cerrado' =>
                $cerrado,

            'protegido' =>
                $almacenado || $cerrado,

            'cierre_pendiente' =>
                $cierrePendiente,

            'persistencia' =>
                $persistencia,

            'cierre' =>
                $cierre,
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Preparar consulta de documentos protegidos
    |--------------------------------------------------------------------------
    |
    | Utiliza exclusivamente la revisión y la
    | trazabilidad académica ya almacenadas.
    |
    */

    private function prepararConsultaProtegida(
        Digitalizacion $digitalizacion,
        array $estadoDocumental
    ): array {

        $datos = $digitalizacion->datos_extraidos;

        $revision = $datos['revision'];

        $persistencia =
            $estadoDocumental['persistencia'];

        $academicos =
            $persistencia['datos_academicos'];

        $documentales =
            $persistencia['datos_documentales'];

        $resultado =
            $persistencia['resultado'];

        $decisiones =
            $persistencia['decisiones'];

        $esActa = in_array(
            $digitalizacion->tipo_documento,
            self::TIPOS_ACTA,
            true
        );

        $asignaturas =
            $academicos['asignaturas'] ?? [];

        $cursosDesaprobados =
            $academicos['cursos_desaprobados'] ?? [];

        $subsanaciones =
            $academicos['subsanaciones'] ?? [];

        $seleccion = [
            'institucion_educativa_id' =>
                $academicos['institucion_educativa_id']
                ?? null,

            'nivel_id' =>
                $academicos['nivel_id'] ?? null,

            'grado_id' =>
                $academicos['grado_id'] ?? null,

            'estudiante_id' =>
                $academicos['estudiante_id'] ?? null,

            'ubicacion_id' =>
                $academicos['ubicacion_id'] ?? null,

            'tipo_acta_id' =>
                $academicos['tipo_acta_id'] ?? null,

            'estudiantes' =>
                $decisiones['estudiantes'] ?? [],

            'periodos_academicos' =>
                $decisiones['periodos_academicos'] ?? [],

            'asignaturas' =>
                $asignaturas,

            'confirmado' => true,

            'justificacion' =>
                $persistencia['justificacion'] ?? null,
        ];

        /*
         * Mantener las claves generales utilizadas
         * por la vista de confirmación existente.
         */

        $propuesta = [
            'schema_version' => 1,

            'digitalizacion_id' =>
                (int) $digitalizacion->id,

            'tipo_documento' =>
                $digitalizacion->tipo_documento,

            'revision_version' =>
                $revision['version'],

            'campos_revisados' =>
                $revision['fields'],

            'institucion' => [],

            'nivel' => [],

            'grado' => [],

            'estudiantes' => [],

            'periodos_academicos' => [],

            'asignaturas' => [],

            'advertencias' => [],

            'resumen' => [
                'total_estudiantes' =>
                    (int) (
                        $resultado['total_estudiantes']
                        ?? 0
                    ),

                'total_periodos' =>
                    (int) (
                        $resultado['total_periodos']
                        ?? 0
                    ),

                'total_asignaturas' =>
                    count($asignaturas),

                'total_cursos_desaprobados' =>
                    count($cursosDesaprobados),

                'total_subsanaciones' =>
                    count($subsanaciones),
            ],

            'datos_acta' =>
                $esActa
                    ? $documentales
                    : [],

            'datos_certificado' =>
                $esActa
                    ? []
                    : $documentales,
        ];

        return [
            'schema_version' => 1,

            'digitalizacion_id' =>
                (int) $digitalizacion->id,

            'tipo_documento' =>
                $digitalizacion->tipo_documento,

            'revision_version' =>
                $revision['version'],

            'revision' =>
                $revision,

            'propuesta' =>
                $propuesta,

            'seleccion' =>
                $seleccion,

            'asignaturas_confirmadas' =>
                $asignaturas,

            'cursos_desaprobados_confirmados' =>
                $cursosDesaprobados,

            'subsanaciones_confirmadas' =>
                $subsanaciones,

            'cursos_desaprobados_registrados' =>
                $resultado['cursos_desaprobados_registrados']
                ?? [],

            'subsanaciones_registradas' =>
                $resultado['subsanaciones_registradas']
                ?? [],

            'requiere_confirmacion' =>
                false,

            'permite_almacenamiento' =>
                false,

            'persistido' =>
                true,

            'solo_lectura' =>
                true,

            'estado_documental' =>
                $estadoDocumental['estado'],

            'cierre_documental_pendiente' =>
                $estadoDocumental['cierre_pendiente'],

            'cierre_definitivo' =>
                $estadoDocumental['cerrado'],

            'persistencia_academica' =>
                $persistencia,

            'cierre_documental' =>
                $estadoDocumental['cierre'],
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Determinar disponibilidad de cierre documental
    |--------------------------------------------------------------------------
    |
    | Esta comprobación controla la interfaz.
    | La autorización definitiva permanece en
    | el Form Request y en el servicio de cierre.
    |
    */

    private function puedeCerrarDocumento(
        Digitalizacion $digitalizacion,
        array $estadoDocumental
    ): bool {

        if (
            !$digitalizacion->activo
            || $digitalizacion->estado_ocr !== 'procesado'
            || $digitalizacion->estado_revision !== 'en_revision'
            || !$estadoDocumental['almacenado']
            || $estadoDocumental['cerrado']
            || !$estadoDocumental['cierre_pendiente']
        ) {

            return false;

        }

        $usuario = auth()->user();

        if (
            !$usuario
            || !$usuario->activo
        ) {

            return false;

        }

        $permisos = [
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'estudiantes.ver',
        ];

        if (
            in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ACTA,
                true
            )
        ) {

            $permisos[] = 'actas.ver';

        } elseif (
            $digitalizacion->tipo_documento
            === 'certificado_historico'
        ) {

            $permisos[] = 'certificados.ver';

        } else {

            return false;

        }

        foreach ($permisos as $permiso) {

            if (!$usuario->hasPermission($permiso)) {

                return false;

            }

        }

        return true;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación del contexto documental editable
    |--------------------------------------------------------------------------
    */

    private function validarContexto(
        Digitalizacion $digitalizacion
    ): void {

        $this->validarContextoConsulta(
            $digitalizacion
        );

        $estadoDocumental =
            $this->obtenerEstadoDocumental(
                $digitalizacion
            );

        if ($estadoDocumental['cerrado']) {

            throw new DomainException(
                'El documento ya fue validado definitivamente. '
                . 'Solo se permite su consulta.'
            );

        }

        if ($estadoDocumental['almacenado']) {

            throw new DomainException(
                'El documento ya contiene almacenamiento '
                . 'academico. No se permiten nuevas selecciones.'
            );

        }

        if (
            $digitalizacion->estado_revision
            !== 'en_revision'
        ) {

            throw new DomainException(
                'El documento no se encuentra '
                . 'en revision academica.'
            );

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Tipos de acta según contexto documental
    |--------------------------------------------------------------------------
    */

    private function obtenerTiposActa(
        Digitalizacion $digitalizacion
    ): array {

        if (
            !in_array(
                $digitalizacion->tipo_documento,
                self::TIPOS_ACTA,
                true
            )
        ) {

            throw new DomainException(
                'El documento no requiere un tipo de acta.'
            );

        }

        return [
            'registros' =>
                $this->catalogos->obtenerTiposActa(),
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de la selección validada
    |--------------------------------------------------------------------------
    */

    private function normalizarSeleccion(
        array $seleccion
    ): array {

        $resultado = [
            'institucion_educativa_id' =>
                (int) $seleccion['institucion_educativa_id'],

            'nivel_id' =>
                (int) $seleccion['nivel_id'],

            'grado_id' =>
                isset($seleccion['grado_id'])
                    ? (int) $seleccion['grado_id']
                    : null,

            'estudiante_id' =>
                isset($seleccion['estudiante_id'])
                    ? (int) $seleccion['estudiante_id']
                    : null,

            'ubicacion_id' =>
                (int) $seleccion['ubicacion_id'],

            'tipo_acta_id' =>
                isset($seleccion['tipo_acta_id'])
                    ? (int) $seleccion['tipo_acta_id']
                    : null,

            'confirmado' => true,

            'justificacion' =>
                $seleccion['justificacion'] ?? null,

            'estudiantes' => [],

            'periodos_academicos' => [],

            'asignaturas' => [],
        ];

        foreach (
            $seleccion['estudiantes'] ?? []
            as $fila
        ) {

            $resultado['estudiantes'][] = [
                'indice' =>
                    (int) $fila['indice'],

                'estudiante_id' =>
                    (int) $fila['estudiante_id'],

                'confirmado' => true,

                'justificacion' =>
                    $fila['justificacion'] ?? null,
            ];

        }

        foreach (
            $seleccion['periodos_academicos'] ?? []
            as $fila
        ) {

            $resultado['periodos_academicos'][] = [
                'indice' =>
                    (int) $fila['indice'],

                'grado_id' =>
                    (int) $fila['grado_id'],

                'anio' =>
                    (int) $fila['anio'],

                'confirmado' => true,

                'justificacion' =>
                    $fila['justificacion'] ?? null,
            ];

        }

        $asignaturas =
            $seleccion['asignaturas'] ?? [];

        if (
            !is_array($asignaturas)
            || !array_is_list($asignaturas)
            || count($asignaturas) > self::MAX_ASIGNATURAS
        ) {

            throw new DomainException(
                'La estructura de asignaturas seleccionadas '
                . 'no es valida.'
            );

        }

        foreach ($asignaturas as $fila) {

            $resultado['asignaturas'][] = [
                'indice' =>
                    (int) $fila['indice'],

                'asignatura_id' =>
                    (int) $fila['asignatura_id'],

                'curso_desaprobado_id' =>
                    isset($fila['curso_desaprobado_id'])
                        ? (int) $fila['curso_desaprobado_id']
                        : null,

                'confirmado' => true,

                'justificacion' =>
                    $fila['justificacion'] ?? null,
            ];

        }

        return $resultado;

    }

    /*
    |--------------------------------------------------------------------------
    | Respuesta JSON sin almacenamiento en caché
    |--------------------------------------------------------------------------
    */

    private function respuestaJson(
        array $datos,
        int $estado = 200
    ): JsonResponse {

        return response()
            ->json(
                $datos,
                $estado
            )
            ->header(
                'Cache-Control',
                'no-store, private'
            );

    }
}