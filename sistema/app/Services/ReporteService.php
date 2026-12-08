<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReporteService
{
    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    public const ESTADOS_SOLICITUD = [
        'en_busqueda' => 'En búsqueda',
        'observada' => 'Observada',
        'atendida' => 'Atendida',
        'no_localizada' => 'No localizada',
    ];

    public const ESTADOS_ABIERTOS = [
        'en_busqueda',
        'observada',
    ];

    public const ESTADOS_CERRADOS = [
        'atendida',
        'no_localizada',
    ];

    /*
    |--------------------------------------------------------------------------
    | R01 - RESUMEN GENERAL
    |--------------------------------------------------------------------------
    */

    public function resumen(): array
    {
        $actas = $this->consultaActas();

        $totalActas = (clone $actas)->count('a.id');

        $actasConUbicacion = (clone $actas)
            ->where('u.activo', true)
            ->count('a.id');

        $actasSinUbicacion = (clone $actas)
            ->whereNull('a.ubicacion_id')
            ->count('a.id');

        $actasUbicacionInactiva = (clone $actas)
            ->where('u.activo', false)
            ->count('a.id');

        $actasDigitalizadas = $this->conDigitalizacion(
            clone $actas
        )->count('a.id');

        $solicitudes = DB::table('solicitudes');

        $totalSolicitudes = (clone $solicitudes)->count();

        $solicitudesAbiertas = (clone $solicitudes)
            ->whereIn('estado', self::ESTADOS_ABIERTOS)
            ->count();

        $solicitudesCerradas = (clone $solicitudes)
            ->whereIn('estado', self::ESTADOS_CERRADOS)
            ->count();

        $solicitudesAtendidas = (clone $solicitudes)
            ->where('estado', 'atendida')
            ->count();

        return [
            'indicadores' => [
                'instituciones' => DB::table('instituciones_educativas')
                    ->where('activo', true)
                    ->count(),

                'estudiantes' => DB::table('estudiantes')
                    ->where('activo', true)
                    ->count(),

                'actas' => $totalActas,

                'cursos_desaprobados' => DB::table('cursos_desaprobados')
                    ->where('activo', true)
                    ->count(),

                'subsanaciones' => DB::table('subsanaciones')
                    ->where('activo', true)
                    ->count(),

                'digitalizaciones' => DB::table('digitalizaciones')
                    ->where('activo', true)
                    ->count(),

                'solicitudes' => $totalSolicitudes,

                'solicitudes_abiertas' => $solicitudesAbiertas,

                'solicitudes_cerradas' => $solicitudesCerradas,

                'solicitudes_atendidas' => $solicitudesAtendidas,

                'actas_con_ubicacion' => $actasConUbicacion,

                'actas_sin_ubicacion' => $actasSinUbicacion,

                'actas_ubicacion_inactiva' => $actasUbicacionInactiva,

                'actas_digitalizadas' => $actasDigitalizadas,

                'actas_no_digitalizadas' =>
                    $totalActas - $actasDigitalizadas,

                'actas_vinculadas' => DB::table('solicitud_actas')
                    ->where('activo', true)
                    ->distinct()
                    ->count('acta_id'),

                'subsanaciones_vinculadas' =>
                    DB::table('solicitud_subsanaciones')
                        ->where('activo', true)
                        ->distinct()
                        ->count('subsanacion_id'),

                'porcentaje_ubicacion' => $this->porcentaje(
                    $actasConUbicacion,
                    $totalActas
                ),

                'porcentaje_digitalizacion' => $this->porcentaje(
                    $actasDigitalizadas,
                    $totalActas
                ),

                'porcentaje_cierre' => $this->porcentaje(
                    $solicitudesCerradas,
                    $totalSolicitudes
                ),

                'porcentaje_atencion' => $this->porcentaje(
                    $solicitudesAtendidas,
                    $solicitudesCerradas
                ),
            ],

            'grupos' => [
                'actas_por_anio' => (clone $actas)
                    ->selectRaw('a.anio AS etiqueta, COUNT(*) AS total')
                    ->groupBy('a.anio')
                    ->orderBy('a.anio')
                    ->get(),

                'actas_por_nivel' => $this->agrupar(
                    $actas,
                    'n.nombre',
                    'n.id'
                ),

                'solicitudes_por_estado' => $this->agrupar(
                    $solicitudes,
                    'estado'
                ),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R02 - REPORTE DE ACTAS HISTÓRICAS
    |--------------------------------------------------------------------------
    */

    public function actas(array $filtros = []): array
    {
        $consulta = $this->consultaActas($filtros);

        $total = (clone $consulta)->count('a.id');

        return [
            'indicadores' => [
                'total' => $total,

                'activas' => (clone $consulta)
                    ->where('a.activo', true)
                    ->count('a.id'),

                'inactivas' => (clone $consulta)
                    ->where('a.activo', false)
                    ->count('a.id'),

                'con_ubicacion_activa' => (clone $consulta)
                    ->where('u.activo', true)
                    ->count('a.id'),

                'sin_ubicacion' => (clone $consulta)
                    ->whereNull('a.ubicacion_id')
                    ->count('a.id'),

                'ubicacion_inactiva' => (clone $consulta)
                    ->where('u.activo', false)
                    ->count('a.id'),

                'con_digitalizacion' => $this->conDigitalizacion(
                    clone $consulta
                )->count('a.id'),
            ],

            'grupos' => [
                'instituciones' => $this->agrupar(
                    $consulta,
                    'ie.nombre',
                    'ie.id'
                ),

                'niveles' => $this->agrupar(
                    $consulta,
                    'n.nombre',
                    'n.id'
                ),

                'grados' => $this->agrupar(
                    $consulta,
                    'g.nombre',
                    'g.id'
                ),

                'tipos_acta' => $this->agrupar(
                    $consulta,
                    'ta.nombre',
                    'ta.id'
                ),

                'anios' => (clone $consulta)
                    ->selectRaw('a.anio AS etiqueta, COUNT(*) AS total')
                    ->groupBy('a.anio')
                    ->orderBy('a.anio')
                    ->get(),
            ],

            'consulta' => $this->detalleActas($consulta),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R03 - REPORTE DE SUBSANACIONES
    |--------------------------------------------------------------------------
    */

    public function subsanaciones(array $filtros = []): array
    {
        $cursos = DB::table('cursos_desaprobados AS cd')
            ->join(
                'acta_estudiantes AS ae',
                'ae.id',
                '=',
                'cd.acta_estudiante_id'
            )
            ->join('actas AS a', 'a.id', '=', 'ae.acta_id')
            ->join(
                'asignaturas AS asig',
                'asig.id',
                '=',
                'cd.asignatura_id'
            )
            ->join(
                'instituciones_educativas AS ie',
                'ie.id',
                '=',
                'a.institucion_educativa_id'
            )
            ->join('niveles AS n', 'n.id', '=', 'a.nivel_id')
            ->leftJoin('grados AS g', 'g.id', '=', 'a.grado_id');

        $this->aplicarFiltrosAcademicos($cursos, $filtros);

        $this->aplicarIgualdad(
            $cursos,
            $filtros,
            'asignatura_id',
            'cd.asignatura_id'
        );

        /*
        |--------------------------------------------------------------------------
        | Cobertura de subsanaciones por curso
        |--------------------------------------------------------------------------
        |
        | Estos indicadores consideran cursos activos y sus subsanaciones
        | activas, independientemente del filtro de fecha o resultado
        | de una subsanación particular.
        |
        */

        $cursosActivos = (clone $cursos)
            ->where('cd.activo', true);

        $totalCursos = (clone $cursosActivos)
            ->count('cd.id');

        $cursosConSubsanacion = (clone $cursosActivos)
            ->whereExists(function (Builder $subconsulta) {
                $subconsulta
                    ->selectRaw('1')
                    ->from('subsanaciones AS sub')
                    ->whereColumn(
                        'sub.curso_desaprobado_id',
                        'cd.id'
                    )
                    ->where('sub.activo', true);
            })
            ->count('cd.id');

        $consulta = (clone $cursos)
            ->join(
                'subsanaciones AS s',
                's.curso_desaprobado_id',
                '=',
                'cd.id'
            )
            ->join(
                'actas AS acta_sub',
                'acta_sub.id',
                '=',
                's.acta_subsanacion_id'
            );

        $this->aplicarEstadoRegistro(
            $consulta,
            $filtros,
            's.activo'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'resultado',
            's.resultado'
        );

        $this->aplicarFechas(
            $consulta,
            $filtros,
            's.fecha_subsanacion'
        );

        return [
            'indicadores' => [
                'cursos_desaprobados' => $totalCursos,

                'cursos_con_subsanacion' => $cursosConSubsanacion,

                'cursos_sin_subsanacion' =>
                    $totalCursos - $cursosConSubsanacion,

                'total_subsanaciones' => (clone $consulta)
                    ->count('s.id'),

                'subsanaciones_activas' => (clone $consulta)
                    ->where('s.activo', true)
                    ->count('s.id'),

                'subsanaciones_inactivas' => (clone $consulta)
                    ->where('s.activo', false)
                    ->count('s.id'),

                'porcentaje_cursos_con_subsanacion' =>
                    $this->porcentaje(
                        $cursosConSubsanacion,
                        $totalCursos
                    ),
            ],

            'grupos' => [
                'resultados' => $this->agrupar(
                    $consulta,
                    's.resultado'
                ),

                'asignaturas' => $this->agrupar(
                    $consulta,
                    'asig.nombre',
                    'asig.id'
                ),

                'instituciones' => $this->agrupar(
                    $consulta,
                    'ie.nombre',
                    'ie.id'
                ),

                'anios_subsanacion' => (clone $consulta)
                    ->selectRaw(
                        'YEAR(s.fecha_subsanacion) AS etiqueta,
                         COUNT(*) AS total'
                    )
                    ->groupByRaw('YEAR(s.fecha_subsanacion)')
                    ->orderByRaw('YEAR(s.fecha_subsanacion)')
                    ->get(),
            ],

            'consulta' => (clone $consulta)
                ->select([
                    's.id',
                    'cd.id AS curso_desaprobado_id',
                    'a.id AS acta_original_id',
                    'a.numero_acta AS acta_original',
                    'a.anio AS anio_original',
                    'ie.nombre AS institucion',
                    'n.nombre AS nivel',
                    'g.nombre AS grado',
                    'asig.nombre AS asignatura',
                    'acta_sub.id AS acta_subsanacion_id',
                    'acta_sub.numero_acta AS acta_subsanacion',
                    's.fecha_subsanacion',
                    's.resultado',
                    's.calificacion',
                    's.activo',
                ])
                ->orderByDesc('s.fecha_subsanacion')
                ->orderByDesc('s.id'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R04 - REPORTE DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    public function solicitudes(array $filtros = []): array
    {
        $consulta = $this->consultaSolicitudes($filtros);

        $total = (clone $consulta)->count('s.id');

        $enBusqueda = (clone $consulta)
            ->where('s.estado', 'en_busqueda')
            ->count('s.id');

        $observadas = (clone $consulta)
            ->where('s.estado', 'observada')
            ->count('s.id');

        $atendidas = (clone $consulta)
            ->where('s.estado', 'atendida')
            ->count('s.id');

        $noLocalizadas = (clone $consulta)
            ->where('s.estado', 'no_localizada')
            ->count('s.id');

        $abiertas = $enBusqueda + $observadas;

        $cerradas = $atendidas + $noLocalizadas;

        $idsSolicitudes = (clone $consulta)
            ->select('s.id');

        return [
            'indicadores' => [
                'total' => $total,

                'en_busqueda' => $enBusqueda,

                'observadas' => $observadas,

                'atendidas' => $atendidas,

                'no_localizadas' => $noLocalizadas,

                'abiertas' => $abiertas,

                'cerradas' => $cerradas,

                'otros_estados' =>
                    $total - $abiertas - $cerradas,

                'vinculos_actas' => DB::table('solicitud_actas')
                    ->where('activo', true)
                    ->whereIn(
                        'solicitud_id',
                        clone $idsSolicitudes
                    )
                    ->count(),

                'vinculos_subsanaciones' =>
                    DB::table('solicitud_subsanaciones')
                        ->where('activo', true)
                        ->whereIn(
                            'solicitud_id',
                            clone $idsSolicitudes
                        )
                        ->count(),

                'porcentaje_cierre' => $this->porcentaje(
                    $cerradas,
                    $total
                ),

                'porcentaje_atencion' => $this->porcentaje(
                    $atendidas,
                    $cerradas
                ),
            ],

            'grupos' => [
                'estados' => $this->agrupar(
                    $consulta,
                    's.estado'
                ),

                'instituciones' => $this->agrupar(
                    $consulta,
                    'ie.nombre',
                    'ie.id'
                ),

                'niveles' => $this->agrupar(
                    $consulta,
                    'n.nombre',
                    'n.id'
                ),

                'meses' => (clone $consulta)
                    ->selectRaw(
                        "DATE_FORMAT(s.fecha_ingreso, '%Y-%m')
                         AS etiqueta, COUNT(*) AS total"
                    )
                    ->groupByRaw(
                        "DATE_FORMAT(s.fecha_ingreso, '%Y-%m')"
                    )
                    ->orderBy('etiqueta')
                    ->get(),
            ],

            'consulta' => (clone $consulta)
                ->select([
                    's.id',
                    's.codigo',
                    's.fecha_ingreso',
                    's.fecha_cierre',
                    'ie.nombre AS institucion',
                    'n.nombre AS nivel',
                    's.estado',
                    's.declara_desaprobado',
                ])
                ->orderByDesc('s.fecha_ingreso')
                ->orderByDesc('s.id'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R05 - REPORTE DE TIEMPOS DE ATENCIÓN
    |--------------------------------------------------------------------------
    */

    public function tiempos(array $filtros = []): array
    {
        $consulta = $this->consultaSolicitudes($filtros);

        $cerradas = (clone $consulta)
            ->whereIn('s.estado', self::ESTADOS_CERRADOS);

        $cerradasValidas = (clone $cerradas)
            ->whereNotNull('s.fecha_cierre')
            ->whereColumn(
                's.fecha_cierre',
                '>=',
                's.fecha_ingreso'
            );

        $estadisticas = (clone $cerradasValidas)
            ->selectRaw(
                'COUNT(*) AS total,
                 AVG(
                    TIMESTAMPDIFF(
                        SECOND,
                        s.fecha_ingreso,
                        s.fecha_cierre
                    )
                 ) AS promedio_segundos,
                 MIN(
                    TIMESTAMPDIFF(
                        SECOND,
                        s.fecha_ingreso,
                        s.fecha_cierre
                    )
                 ) AS minimo_segundos,
                 MAX(
                    TIMESTAMPDIFF(
                        SECOND,
                        s.fecha_ingreso,
                        s.fecha_cierre
                    )
                 ) AS maximo_segundos'
            )
            ->first();

        $abiertas = (clone $consulta)
            ->whereIn('s.estado', self::ESTADOS_ABIERTOS);

        $antiguedad = (clone $abiertas)
            ->where(
                's.fecha_ingreso',
                '<=',
                DB::raw('CURRENT_TIMESTAMP')
            )
            ->selectRaw(
                'AVG(
                    TIMESTAMPDIFF(
                        SECOND,
                        s.fecha_ingreso,
                        CURRENT_TIMESTAMP
                    )
                ) AS promedio_segundos'
            )
            ->first();

        $reabiertas = (clone $consulta)
            ->whereExists(function (Builder $subconsulta) {
                $subconsulta
                    ->selectRaw('1')
                    ->from('eventos_solicitud AS e')
                    ->whereColumn(
                        'e.solicitud_id',
                        's.id'
                    )
                    ->where('e.tipo', 'cambio_estado')
                    ->whereIn(
                        'e.estado_anterior',
                        self::ESTADOS_CERRADOS
                    )
                    ->where(
                        'e.estado_nuevo',
                        'en_busqueda'
                    );
            })
            ->count('s.id');

        $totalCerradas = (clone $cerradas)
            ->count('s.id');

        $totalValidas = (int) $estadisticas->total;

        return [
            'indicadores' => [
                'solicitudes_cerradas' => $totalCerradas,

                'solicitudes_validas' => $totalValidas,

                'cierres_con_fechas_invalidas' =>
                    $totalCerradas - $totalValidas,

                'solicitudes_abiertas' => (clone $abiertas)
                    ->count('s.id'),

                'solicitudes_reabiertas' => $reabiertas,

                'promedio_horas' => $this->segundosAHoras(
                    $estadisticas->promedio_segundos
                ),

                'minimo_horas' => $this->segundosAHoras(
                    $estadisticas->minimo_segundos
                ),

                'maximo_horas' => $this->segundosAHoras(
                    $estadisticas->maximo_segundos
                ),

                'antiguedad_promedio_dias' =>
                    $antiguedad->promedio_segundos !== null
                        ? round(
                            (float) $antiguedad->promedio_segundos
                            / 86400,
                            2
                        )
                        : null,
            ],

            'grupos' => [
                'tiempos_por_estado' => (clone $cerradasValidas)
                    ->selectRaw(
                        's.estado AS etiqueta,
                         COUNT(*) AS total,
                         ROUND(
                            AVG(
                                TIMESTAMPDIFF(
                                    SECOND,
                                    s.fecha_ingreso,
                                    s.fecha_cierre
                                )
                            ) / 3600,
                            2
                         ) AS promedio_horas'
                    )
                    ->groupBy('s.estado')
                    ->get(),
            ],

            'consulta' => (clone $cerradasValidas)
                ->select([
                    's.id',
                    's.codigo',
                    'ie.nombre AS institucion',
                    'n.nombre AS nivel',
                    's.fecha_ingreso',
                    's.fecha_cierre',
                    's.estado',
                ])
                ->selectRaw(
                    'ROUND(
                        TIMESTAMPDIFF(
                            SECOND,
                            s.fecha_ingreso,
                            s.fecha_cierre
                        ) / 3600,
                        2
                    ) AS tiempo_horas'
                )
                ->orderByDesc('s.fecha_cierre')
                ->orderByDesc('s.id'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R06 - REPORTE DE UBICACIÓN FÍSICA
    |--------------------------------------------------------------------------
    */

    public function ubicaciones(array $filtros = []): array
    {
        /*
         * La cobertura de ubicación física se calcula
         * únicamente sobre actas activas.
         */

        $filtros['estado_registro'] = 'activo';

        $consulta = $this->consultaActas($filtros);

        $total = (clone $consulta)->count('a.id');

        $conUbicacion = (clone $consulta)
            ->where('u.activo', true)
            ->count('a.id');

        $sinUbicacion = (clone $consulta)
            ->whereNull('a.ubicacion_id')
            ->count('a.id');

        $ubicacionInactiva = (clone $consulta)
            ->where('u.activo', false)
            ->count('a.id');

        return [
            'indicadores' => [
                'total_actas' => $total,

                'con_ubicacion_activa' => $conUbicacion,

                'sin_ubicacion' => $sinUbicacion,

                'ubicacion_inactiva' => $ubicacionInactiva,

                'porcentaje_ubicacion' => $this->porcentaje(
                    $conUbicacion,
                    $total
                ),
            ],

            'grupos' => [
                'ambientes' => $this->agrupar(
                    (clone $consulta)->where('u.activo', true),
                    'u.ambiente'
                ),

                'estantes' => (clone $consulta)
                    ->where('u.activo', true)
                    ->select([
                        'u.ambiente',
                        'u.estante',
                    ])
                    ->selectRaw('COUNT(*) AS total')
                    ->groupBy(
                        'u.ambiente',
                        'u.estante'
                    )
                    ->orderBy('u.ambiente')
                    ->orderBy('u.estante')
                    ->get(),

                'cajas' => (clone $consulta)
                    ->where('u.activo', true)
                    ->select([
                        'u.ambiente',
                        'u.estante',
                        'u.caja',
                    ])
                    ->selectRaw('COUNT(*) AS total')
                    ->groupBy(
                        'u.ambiente',
                        'u.estante',
                        'u.caja'
                    )
                    ->orderBy('u.ambiente')
                    ->orderBy('u.estante')
                    ->orderBy('u.caja')
                    ->get(),
            ],

            'consulta' => $this->detalleActas($consulta),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R07 - REPORTE DE DIGITALIZACIÓN DOCUMENTAL
    |--------------------------------------------------------------------------
    */

    public function digitalizaciones(array $filtros = []): array
    {
        /*
        |--------------------------------------------------------------------------
        | Cobertura de digitalización de actas activas
        |--------------------------------------------------------------------------
        |
        | Los filtros académicos se aplican al conjunto de actas.
        | Los filtros de fecha de carga, tipo de archivo y estados
        | OCR o revisión se aplican únicamente a los archivos.
        |
        */

        $filtrosActas = $filtros;

        $filtrosActas['estado_registro'] = 'activo';

        $actas = $this->consultaActas($filtrosActas);

        $totalActas = (clone $actas)->count('a.id');

        $actasDigitalizadas = $this->conDigitalizacion(
            clone $actas
        )->count('a.id');

        $consulta = DB::table('digitalizaciones AS d')
            ->leftJoin(
                'actas AS a',
                'a.id',
                '=',
                'd.acta_id'
            )
            ->leftJoin(
                'instituciones_educativas AS ie',
                'ie.id',
                '=',
                'a.institucion_educativa_id'
            )
            ->leftJoin(
                'niveles AS n',
                'n.id',
                '=',
                'a.nivel_id'
            );

        $this->aplicarFiltrosAcademicos(
            $consulta,
            $filtros
        );

        $this->aplicarEstadoRegistro(
            $consulta,
            $filtros,
            'd.activo'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'tipo_documento',
            'd.tipo_documento'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'estado_ocr',
            'd.estado_ocr'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'estado_revision',
            'd.estado_revision'
        );

        $this->aplicarFechas(
            $consulta,
            $filtros,
            'd.created_at'
        );

        return [
            'indicadores' => [
                'total_archivos' => (clone $consulta)
                    ->count('d.id'),

                'archivos_activos' => (clone $consulta)
                    ->where('d.activo', true)
                    ->count('d.id'),

                'archivos_inactivos' => (clone $consulta)
                    ->where('d.activo', false)
                    ->count('d.id'),

                'archivos_asociados' => (clone $consulta)
                    ->whereNotNull('d.acta_id')
                    ->count('d.id'),

                'archivos_sin_asociacion' => (clone $consulta)
                    ->whereNull('d.acta_id')
                    ->count('d.id'),

                'archivos_con_acta_inactiva' => (clone $consulta)
                    ->where('a.activo', false)
                    ->count('d.id'),

                'total_actas_activas' => $totalActas,

                'actas_digitalizadas' => $actasDigitalizadas,

                'actas_no_digitalizadas' =>
                    $totalActas - $actasDigitalizadas,

                'porcentaje_digitalizacion' => $this->porcentaje(
                    $actasDigitalizadas,
                    $totalActas
                ),

                'almacenamiento_bytes' => (clone $consulta)
                    ->sum('d.tamanio_bytes'),
            ],

            'grupos' => [
                'estados_ocr' => $this->agrupar(
                    $consulta,
                    'd.estado_ocr'
                ),

                'estados_revision' => $this->agrupar(
                    $consulta,
                    'd.estado_revision'
                ),

                'tipos_documento' => $this->agrupar(
                    $consulta,
                    'd.tipo_documento'
                ),

                'formatos' => $this->agrupar(
                    $consulta,
                    'd.mime_type'
                ),

                'meses_carga' => (clone $consulta)
                    ->selectRaw(
                        "DATE_FORMAT(d.created_at, '%Y-%m')
                         AS etiqueta, COUNT(*) AS total"
                    )
                    ->groupByRaw(
                        "DATE_FORMAT(d.created_at, '%Y-%m')"
                    )
                    ->orderBy('etiqueta')
                    ->get(),
            ],

            'consulta' => (clone $consulta)
                ->select([
                    'd.id',
                    'd.acta_id',
                    'a.numero_acta',
                    'a.anio',
                    'ie.nombre AS institucion',
                    'n.nombre AS nivel',
                    'd.tipo_documento',
                    'd.mime_type',
                    'd.tamanio_bytes',
                    'd.numero_paginas',
                    'd.estado_ocr',
                    'd.estado_revision',
                    'd.activo',
                    'd.created_at',
                ])
                ->orderByDesc('d.created_at')
                ->orderByDesc('d.id'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | R08 - REPORTE DE CERTIFICADOS HISTÓRICOS
    |--------------------------------------------------------------------------
    */

    public function certificados(array $filtros = []): array
    {
        $consulta = DB::table('certificados AS c')
            ->leftJoin(
                'instituciones_educativas AS ie',
                'ie.id',
                '=',
                'c.institucion_educativa_id'
            )
            ->leftJoin(
                'niveles AS n',
                'n.id',
                '=',
                'c.nivel_id'
            )
            ->leftJoin(
                'ubicaciones AS u',
                'u.id',
                '=',
                'c.ubicacion_id'
            )
            ->leftJoin(
                'digitalizaciones AS d',
                'd.id',
                '=',
                'c.digitalizacion_id'
            );

        $this->aplicarEstadoRegistro(
            $consulta,
            $filtros,
            'c.activo'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'institucion_educativa_id',
            'c.institucion_educativa_id'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'nivel_id',
            'c.nivel_id'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'ubicacion_id',
            'c.ubicacion_id'
        );

        $this->aplicarFechas(
            $consulta,
            $filtros,
            'c.fecha_emision'
        );

        /*
        |--------------------------------------------------------------------------
        | Filtros por períodos académicos
        |--------------------------------------------------------------------------
        |
        | Se utiliza WHERE EXISTS para evitar duplicar certificados
        | que tengan varios períodos académicos registrados.
        |
        */

        if (
            $this->tieneFiltro($filtros, 'grado_id')
            || $this->tieneFiltro($filtros, 'anio_desde')
            || $this->tieneFiltro($filtros, 'anio_hasta')
        ) {
            $consulta->whereExists(
                function (Builder $subconsulta) use ($filtros) {
                    $subconsulta
                        ->selectRaw('1')
                        ->from('certificado_periodos AS cp')
                        ->whereColumn(
                            'cp.certificado_id',
                            'c.id'
                        )
                        ->where('cp.activo', true);

                    $this->aplicarIgualdad(
                        $subconsulta,
                        $filtros,
                        'grado_id',
                        'cp.grado_id'
                    );

                    if (
                        $this->tieneFiltro(
                            $filtros,
                            'anio_desde'
                        )
                    ) {
                        $subconsulta->where(
                            'cp.anio',
                            '>=',
                            $filtros['anio_desde']
                        );
                    }

                    if (
                        $this->tieneFiltro(
                            $filtros,
                            'anio_hasta'
                        )
                    ) {
                        $subconsulta->where(
                            'cp.anio',
                            '<=',
                            $filtros['anio_hasta']
                        );
                    }
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Filtros de ubicación física
        |--------------------------------------------------------------------------
        */

        $ubicacion = $filtros['ubicacion'] ?? null;

        if ($ubicacion === 'con_activa') {
            $consulta->where('u.activo', true);
        }

        if ($ubicacion === 'sin_ubicacion') {
            $consulta->whereNull('c.ubicacion_id');
        }

        if ($ubicacion === 'inactiva') {
            $consulta->where('u.activo', false);
        }

        /*
        |--------------------------------------------------------------------------
        | Indicadores generales
        |--------------------------------------------------------------------------
        */

        $total = (clone $consulta)->count('c.id');

        $activos = (clone $consulta)
            ->where('c.activo', true)
            ->count('c.id');

        $inactivos = (clone $consulta)
            ->where('c.activo', false)
            ->count('c.id');

        /*
        |--------------------------------------------------------------------------
        | Cobertura física y digital
        |--------------------------------------------------------------------------
        */

        $conUbicacion = (clone $consulta)
            ->where('u.activo', true)
            ->count('c.id');

        $sinUbicacion = (clone $consulta)
            ->whereNull('c.ubicacion_id')
            ->count('c.id');

        $ubicacionInactiva = (clone $consulta)
            ->where('u.activo', false)
            ->count('c.id');

        $digitalizados = (clone $consulta)
            ->where('d.activo', true)
            ->count('c.id');

        $sinArchivoDigital = (clone $consulta)
            ->whereNull('c.digitalizacion_id')
            ->count('c.id');

        $archivoDigitalInactivo = (clone $consulta)
            ->where('d.activo', false)
            ->count('c.id');

        $digitalizacionesValidadas = (clone $consulta)
            ->where('d.activo', true)
            ->where('d.estado_revision', 'validado')
            ->count('c.id');

        /*
        |--------------------------------------------------------------------------
        | Cobertura académica
        |--------------------------------------------------------------------------
        */

        $conPeriodos = (clone $consulta)
            ->whereExists(
                function (Builder $subconsulta) {
                    $subconsulta
                        ->selectRaw('1')
                        ->from('certificado_periodos AS cp')
                        ->whereColumn(
                            'cp.certificado_id',
                            'c.id'
                        )
                        ->where('cp.activo', true);
                }
            )
            ->count('c.id');

        $conActas = (clone $consulta)
            ->whereExists(
                function (Builder $subconsulta) {
                    $subconsulta
                        ->selectRaw('1')
                        ->from('certificado_actas AS ca')
                        ->join(
                            'actas AS acta_vinculada',
                            'acta_vinculada.id',
                            '=',
                            'ca.acta_id'
                        )
                        ->whereColumn(
                            'ca.certificado_id',
                            'c.id'
                        )
                        ->where('ca.activo', true)
                        ->where('acta_vinculada.activo', true);
                }
            )
            ->count('c.id');

        /*
        |--------------------------------------------------------------------------
        | Cobertura administrativa
        |--------------------------------------------------------------------------
        */

        $conSolicitudes = (clone $consulta)
            ->whereExists(
                function (Builder $subconsulta) {
                    $subconsulta
                        ->selectRaw('1')
                        ->from('solicitud_certificados AS sc')
                        ->whereColumn(
                            'sc.certificado_id',
                            'c.id'
                        )
                        ->where('sc.activo', true);
                }
            )
            ->count('c.id');

        $idsCertificados = (clone $consulta)
            ->select('c.id');

        $totalVinculosSolicitudes =
            DB::table('solicitud_certificados')
                ->where('activo', true)
                ->whereIn(
                    'certificado_id',
                    clone $idsCertificados
                )
                ->count();

        /*
        |--------------------------------------------------------------------------
        | Resultados del reporte
        |--------------------------------------------------------------------------
        */

        return [
            'indicadores' => [
                'total' => $total,

                'activos' => $activos,

                'inactivos' => $inactivos,

                'con_ubicacion_activa' => $conUbicacion,

                'sin_ubicacion' => $sinUbicacion,

                'ubicacion_inactiva' => $ubicacionInactiva,

                'digitalizados' => $digitalizados,

                'no_digitalizados' =>
                    $total - $digitalizados,

                'sin_archivo_digital' => $sinArchivoDigital,

                'archivo_digital_inactivo' =>
                    $archivoDigitalInactivo,

                'digitalizaciones_validadas' =>
                    $digitalizacionesValidadas,

                'con_periodos' => $conPeriodos,

                'sin_periodos' =>
                    $total - $conPeriodos,

                'con_actas' => $conActas,

                'sin_actas' =>
                    $total - $conActas,

                'con_solicitudes' => $conSolicitudes,

                'sin_solicitudes' =>
                    $total - $conSolicitudes,

                'vinculos_solicitudes' =>
                    $totalVinculosSolicitudes,

                'porcentaje_ubicacion' =>
                    $this->porcentaje(
                        $conUbicacion,
                        $total
                    ),

                'porcentaje_digitalizacion' =>
                    $this->porcentaje(
                        $digitalizados,
                        $total
                    ),

                'porcentaje_periodos' =>
                    $this->porcentaje(
                        $conPeriodos,
                        $total
                    ),

                'porcentaje_actas' =>
                    $this->porcentaje(
                        $conActas,
                        $total
                    ),

                'porcentaje_solicitudes' =>
                    $this->porcentaje(
                        $conSolicitudes,
                        $total
                    ),
            ],

            'grupos' => [
                'instituciones' => $this->agrupar(
                    $consulta,
                    'ie.nombre',
                    'ie.id'
                ),

                'niveles' => $this->agrupar(
                    $consulta,
                    'n.nombre',
                    'n.id'
                ),

                'anios_emision' => (clone $consulta)
                    ->selectRaw(
                        'YEAR(c.fecha_emision) AS etiqueta,
                         COUNT(*) AS total'
                    )
                    ->groupByRaw(
                        'YEAR(c.fecha_emision)'
                    )
                    ->orderByRaw(
                        'YEAR(c.fecha_emision)'
                    )
                    ->get(),

                'estados_ocr' => $this->agrupar(
                    (clone $consulta)
                        ->where('d.activo', true),
                    'd.estado_ocr'
                ),

                'estados_revision' => $this->agrupar(
                    (clone $consulta)
                        ->where('d.activo', true),
                    'd.estado_revision'
                ),
            ],

            'consulta' => (clone $consulta)
                ->select([
                    'c.id',
                    'c.numero_serie',
                    'c.fecha_emision',
                    'c.activo',
                    'c.ubicacion_id',
                    'c.digitalizacion_id',
                    'ie.nombre AS institucion',
                    'n.nombre AS nivel',
                    'u.ambiente',
                    'u.estante',
                    'u.caja',
                    'u.activo AS ubicacion_activa',
                    'd.activo AS digitalizacion_activa',
                    'd.estado_ocr',
                    'd.estado_revision',
                ])
                ->selectSub(
                    DB::table('certificado_periodos AS cp')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn(
                            'cp.certificado_id',
                            'c.id'
                        )
                        ->where('cp.activo', true),
                    'total_periodos'
                )
                ->selectSub(
                    DB::table('certificado_actas AS ca')
                        ->join(
                            'actas AS acta_vinculada',
                            'acta_vinculada.id',
                            '=',
                            'ca.acta_id'
                        )
                        ->selectRaw('COUNT(*)')
                        ->whereColumn(
                            'ca.certificado_id',
                            'c.id'
                        )
                        ->where('ca.activo', true)
                        ->where('acta_vinculada.activo', true),
                    'total_actas'
                )
                ->selectSub(
                    DB::table('solicitud_certificados AS sc')
                        ->selectRaw('COUNT(*)')
                        ->whereColumn(
                            'sc.certificado_id',
                            'c.id'
                        )
                        ->where('sc.activo', true),
                    'total_solicitudes'
                )
                ->orderByDesc('c.fecha_emision')
                ->orderByDesc('c.id'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTAS BASE REUTILIZABLES
    |--------------------------------------------------------------------------
    */

    private function consultaActas(array $filtros = []): Builder
    {
        $consulta = DB::table('actas AS a')
            ->join(
                'instituciones_educativas AS ie',
                'ie.id',
                '=',
                'a.institucion_educativa_id'
            )
            ->join(
                'niveles AS n',
                'n.id',
                '=',
                'a.nivel_id'
            )
            ->join(
                'tipos_acta AS ta',
                'ta.id',
                '=',
                'a.tipo_acta_id'
            )
            ->leftJoin(
                'grados AS g',
                'g.id',
                '=',
                'a.grado_id'
            )
            ->leftJoin(
                'ubicaciones AS u',
                'u.id',
                '=',
                'a.ubicacion_id'
            );

        $this->aplicarFiltrosAcademicos(
            $consulta,
            $filtros
        );

        $this->aplicarEstadoRegistro(
            $consulta,
            $filtros,
            'a.activo'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'ubicacion_id',
            'a.ubicacion_id'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'ambiente',
            'u.ambiente'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'estante',
            'u.estante'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'caja',
            'u.caja'
        );

        $ubicacion = $filtros['ubicacion'] ?? null;

        if ($ubicacion === 'con_activa') {
            $consulta->where('u.activo', true);
        }

        if ($ubicacion === 'sin_ubicacion') {
            $consulta->whereNull('a.ubicacion_id');
        }

        if ($ubicacion === 'inactiva') {
            $consulta->where('u.activo', false);
        }

        return $consulta;
    }

    private function consultaSolicitudes(
        array $filtros = []
    ): Builder {
        $consulta = DB::table('solicitudes AS s')
            ->leftJoin(
                'instituciones_educativas AS ie',
                'ie.id',
                '=',
                's.institucion_educativa_id'
            )
            ->leftJoin(
                'niveles AS n',
                'n.id',
                '=',
                's.nivel_id'
            );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'institucion_educativa_id',
            's.institucion_educativa_id'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'nivel_id',
            's.nivel_id'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'estado',
            's.estado'
        );

        $this->aplicarIgualdad(
            $consulta,
            $filtros,
            'declara_desaprobado',
            's.declara_desaprobado'
        );

        $this->aplicarFechas(
            $consulta,
            $filtros,
            's.fecha_ingreso'
        );

        return $consulta;
    }

    private function detalleActas(
        Builder $consulta
    ): Builder {
        return (clone $consulta)
            ->select([
                'a.id',
                'a.numero_acta',
                'a.anio',
                'a.fecha_acta',
                'a.seccion',
                'a.activo',
                'a.ubicacion_id',
                'ie.nombre AS institucion',
                'n.nombre AS nivel',
                'g.nombre AS grado',
                'ta.nombre AS tipo_acta',
                'u.ambiente',
                'u.estante',
                'u.caja',
                'u.activo AS ubicacion_activa',
            ])
            ->selectRaw(
                'EXISTS (
                    SELECT 1
                    FROM digitalizaciones AS dig
                    WHERE dig.acta_id = a.id
                    AND dig.activo = 1
                ) AS tiene_digitalizacion'
            )
            ->orderByDesc('a.anio')
            ->orderByDesc('a.id');
    }

    private function conDigitalizacion(
        Builder $consulta
    ): Builder {
        return $consulta->whereExists(
            function (Builder $subconsulta) {
                $subconsulta
                    ->selectRaw('1')
                    ->from('digitalizaciones AS dig')
                    ->whereColumn('dig.acta_id', 'a.id')
                    ->where('dig.activo', true);
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | APLICACIÓN DE FILTROS
    |--------------------------------------------------------------------------
    */

    private function aplicarFiltrosAcademicos(
        Builder $consulta,
        array $filtros
    ): void {
        $campos = [
            'institucion_educativa_id' =>
                'a.institucion_educativa_id',

            'nivel_id' => 'a.nivel_id',

            'grado_id' => 'a.grado_id',

            'tipo_acta_id' => 'a.tipo_acta_id',
        ];

        foreach ($campos as $filtro => $columna) {
            $this->aplicarIgualdad(
                $consulta,
                $filtros,
                $filtro,
                $columna
            );
        }

        if ($this->tieneFiltro($filtros, 'anio_desde')) {
            $consulta->where(
                'a.anio',
                '>=',
                $filtros['anio_desde']
            );
        }

        if ($this->tieneFiltro($filtros, 'anio_hasta')) {
            $consulta->where(
                'a.anio',
                '<=',
                $filtros['anio_hasta']
            );
        }
    }

    private function aplicarEstadoRegistro(
        Builder $consulta,
        array $filtros,
        string $columna
    ): void {
        $estado = $filtros['estado_registro'] ?? 'activo';

        if ($estado === 'activo') {
            $consulta->where($columna, true);
        } elseif ($estado === 'inactivo') {
            $consulta->where($columna, false);
        }

        /*
         * El estado "todos" no agrega condiciones.
         * El controlador validará los valores permitidos.
         */
    }

    private function aplicarFechas(
        Builder $consulta,
        array $filtros,
        string $columna
    ): void {
        if ($this->tieneFiltro($filtros, 'fecha_desde')) {
            $consulta->whereDate(
                $columna,
                '>=',
                $filtros['fecha_desde']
            );
        }

        if ($this->tieneFiltro($filtros, 'fecha_hasta')) {
            $consulta->whereDate(
                $columna,
                '<=',
                $filtros['fecha_hasta']
            );
        }
    }

    private function aplicarIgualdad(
        Builder $consulta,
        array $filtros,
        string $filtro,
        string $columna
    ): void {
        if ($this->tieneFiltro($filtros, $filtro)) {
            $consulta->where(
                $columna,
                $filtros[$filtro]
            );
        }
    }

    private function tieneFiltro(
        array $filtros,
        string $campo
    ): bool {
        return array_key_exists($campo, $filtros)
            && $filtros[$campo] !== null
            && $filtros[$campo] !== '';
    }

    /*
    |--------------------------------------------------------------------------
    | AGRUPACIONES ESTADÍSTICAS
    |--------------------------------------------------------------------------
    */

    private function agrupar(
        Builder $consulta,
        string $columna,
        ?string $identificador = null
    ) {
        $agrupacion = (clone $consulta)
            ->selectRaw(
                $columna . ' AS etiqueta, COUNT(*) AS total'
            )
            ->groupBy($columna);

        if ($identificador !== null) {
            $agrupacion
                ->addSelect($identificador . ' AS clave')
                ->groupBy($identificador);
        }

        return $agrupacion
            ->orderByDesc('total')
            ->orderBy('etiqueta')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | FUNCIONES DE CÁLCULO
    |--------------------------------------------------------------------------
    */

    private function porcentaje(
        int|float $numerador,
        int|float $denominador
    ): ?float {
        if ($denominador <= 0) {
            return null;
        }

        return round(
            ($numerador / $denominador) * 100,
            2
        );
    }

    private function segundosAHoras(
        mixed $segundos
    ): ?float {
        if ($segundos === null) {
            return null;
        }

        return round(
            (float) $segundos / 3600,
            2
        );
    }
}