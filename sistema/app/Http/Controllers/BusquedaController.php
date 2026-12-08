<?php

namespace App\Http\Controllers;

use App\Models\Acta;
use App\Models\Certificado;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\Nivel;
use Illuminate\Http\Request;

class BusquedaController extends Controller
{
    /**
     * Mostrar la búsqueda integrada de documentos históricos.
     */
    public function index(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Validación de filtros
        |--------------------------------------------------------------------------
        */

        $filtros = $request->validate([
            'buscar' => 'nullable|string|max:250',
            'tipo' => 'nullable|in:todos,actas,certificados',
            'institucion_id' => 'nullable|integer|min:1',
            'nivel_id' => 'nullable|integer|min:1',
            'grado_id' => 'nullable|integer|min:1',
            'anio' => 'nullable|integer|min:1900|max:' . now()->year,
        ]);

        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $tipo = $filtros['tipo'] ?? 'todos';
        $institucionId = $filtros['institucion_id'] ?? null;
        $nivelId = $filtros['nivel_id'] ?? null;
        $gradoId = $filtros['grado_id'] ?? null;
        $anio = (string) ($filtros['anio'] ?? '');

        /*
        |--------------------------------------------------------------------------
        | Permisos de consulta
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        abort_unless($usuario, 403);

        $puedeVerActas = $usuario->hasPermission('actas.ver');

        $puedeVerCertificados = $usuario->hasPermission(
            'certificados.ver'
        );

        $puedeVerEstudiantes = $usuario->hasPermission(
            'estudiantes.ver'
        );

        $puedeVerDigitalizaciones = $usuario->hasPermission(
            'digitalizaciones.ver'
        );

        $puedeDescargar = $puedeVerDigitalizaciones
            && $usuario->hasPermission('digitalizaciones.descargar');

        $actas = null;
        $certificados = null;

        /*
        |--------------------------------------------------------------------------
        | Búsqueda por institución educativa
        |--------------------------------------------------------------------------
        */

        $buscarInstitucion = function ($query) use ($buscar) {

            $query->where(function ($subquery) use ($buscar) {

                $subquery
                    ->where(
                        'nombre',
                        'like',
                        "%{$buscar}%"
                    )
                    ->orWhere(
                        'codigo_modular',
                        'like',
                        "%{$buscar}%"
                    );
            });
        };

        /*
        |--------------------------------------------------------------------------
        | Búsqueda por estudiante
        |--------------------------------------------------------------------------
        */

        $buscarEstudiante = function ($query) use ($buscar) {

            $query
                ->where('estudiantes.activo', true)
                ->where(function ($subquery) use ($buscar) {

                    $subquery
                        ->where(
                            'estudiantes.nombres',
                            'like',
                            "%{$buscar}%"
                        )
                        ->orWhere(
                            'estudiantes.apellido_paterno',
                            'like',
                            "%{$buscar}%"
                        )
                        ->orWhere(
                            'estudiantes.apellido_materno',
                            'like',
                            "%{$buscar}%"
                        )
                        ->orWhere(
                            'estudiantes.numero_documento',
                            'like',
                            "%{$buscar}%"
                        )
                        ->orWhereRaw(
                            "CONCAT_WS(
                                ' ',
                                estudiantes.apellido_paterno,
                                estudiantes.apellido_materno,
                                estudiantes.nombres
                            ) LIKE ?",
                            ["%{$buscar}%"]
                        )
                        ->orWhereRaw(
                            "CONCAT_WS(
                                ' ',
                                estudiantes.nombres,
                                estudiantes.apellido_paterno,
                                estudiantes.apellido_materno
                            ) LIKE ?",
                            ["%{$buscar}%"]
                        );
                });
        };

        /*
        |--------------------------------------------------------------------------
        | Filtros comunes
        |--------------------------------------------------------------------------
        */

        $aplicarFiltros = function ($query) use (
            $institucionId,
            $nivelId
        ) {

            if ($institucionId !== null) {
                $query->where(
                    'institucion_educativa_id',
                    $institucionId
                );
            }

            if ($nivelId !== null) {
                $query->where('nivel_id', $nivelId);
            }
        };

        /*
        |--------------------------------------------------------------------------
        | Consulta de actas académicas
        |--------------------------------------------------------------------------
        */

        if (
            $puedeVerActas
            && in_array($tipo, ['todos', 'actas'], true)
        ) {

            $query = Acta::query()
                ->with([
                    'tipoActa',
                    'institucionEducativa',
                    'nivel',
                    'grado',
                    'ubicacion',
                ])
                ->where('actas.activo', true);

            /*
            |--------------------------------------------------------------------------
            | Estudiantes activos asociados
            |--------------------------------------------------------------------------
            */

            if ($puedeVerEstudiantes) {

                $query->with([
                    'estudiantes' => function ($estudianteQuery) {

                        $estudianteQuery
                            ->where('estudiantes.activo', true)
                            ->where('acta_estudiantes.activo', true);
                    },
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Documentos digitalizados activos
            |--------------------------------------------------------------------------
            */

            if ($puedeVerDigitalizaciones) {

                $query->with([
                    'digitalizaciones' => function ($documentoQuery) {

                        $documentoQuery
                            ->where('activo', true)
                            ->select([
                                'id',
                                'acta_id',
                                'nombre_original',
                                'estado_ocr',
                                'estado_revision',
                            ]);
                    },
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Búsqueda general de actas
            |--------------------------------------------------------------------------
            */

            if ($buscar !== '') {

                $query->where(function ($subquery) use (
                    $buscar,
                    $buscarInstitucion,
                    $buscarEstudiante,
                    $puedeVerEstudiantes
                ) {

                    $subquery
                        ->where(
                            'numero_acta',
                            'like',
                            "%{$buscar}%"
                        )
                        ->orWhereHas(
                            'institucionEducativa',
                            $buscarInstitucion
                        );

                    if ($puedeVerEstudiantes) {

                        $subquery->orWhereHas(
                            'estudiantes',
                            function ($estudianteQuery) use (
                                $buscarEstudiante
                            ) {

                                $estudianteQuery->where(
                                    'acta_estudiantes.activo',
                                    true
                                );

                                $buscarEstudiante($estudianteQuery);
                            }
                        );
                    }
                });
            }

            $aplicarFiltros($query);

            if ($gradoId !== null) {
                $query->where('grado_id', $gradoId);
            }

            if ($anio !== '') {
                $query->where('anio', $anio);
            }

            $actas = $query
                ->orderByDesc('anio')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'pagina_actas')
                ->withQueryString();
        }

        /*
        |--------------------------------------------------------------------------
        | Consulta de certificados históricos
        |--------------------------------------------------------------------------
        */

        if (
            $puedeVerCertificados
            && in_array($tipo, ['todos', 'certificados'], true)
        ) {

            $query = Certificado::query()
                ->where('certificados.activo', true)
                ->with([
                    'institucionEducativa',
                    'nivel',
                    'ubicacion',

                    'periodos' => function ($periodoQuery) {

                        $periodoQuery
                            ->where('activo', true)
                            ->with('grado')
                            ->orderBy('anio');
                    },
                ]);

            /*
            |--------------------------------------------------------------------------
            | Estudiante titular
            |--------------------------------------------------------------------------
            */

            if ($puedeVerEstudiantes) {

                $query->with([
                    'estudiante' => function ($estudianteQuery) {

                        $estudianteQuery->where('activo', true);
                    },
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Digitalización del certificado
            |--------------------------------------------------------------------------
            */

            if ($puedeVerDigitalizaciones) {

                $query->with([
                    'digitalizacion' => function ($documentoQuery) {

                        $documentoQuery
                            ->where('activo', true)
                            ->select([
                                'id',
                                'nombre_original',
                                'estado_ocr',
                                'estado_revision',
                            ]);
                    },
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Actas relacionadas con el certificado
            |--------------------------------------------------------------------------
            */

            if ($puedeVerActas) {

                $query->with([
                    'actas' => function ($actaQuery) {

                        $actaQuery
                            ->where('actas.activo', true)
                            ->where('certificado_actas.activo', true);
                    },
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Búsqueda general de certificados
            |--------------------------------------------------------------------------
            */

            if ($buscar !== '') {

                $query->where(function ($subquery) use (
                    $buscar,
                    $buscarInstitucion,
                    $buscarEstudiante,
                    $puedeVerEstudiantes,
                    $puedeVerActas
                ) {

                    $subquery
                        ->where(
                            'numero_serie',
                            'like',
                            "%{$buscar}%"
                        )
                        ->orWhereHas(
                            'institucionEducativa',
                            $buscarInstitucion
                        );

                    if ($puedeVerEstudiantes) {

                        $subquery->orWhereHas(
                            'estudiante',
                            $buscarEstudiante
                        );
                    }

                    if ($puedeVerActas) {

                        $subquery->orWhereHas(
                            'actas',
                            function ($actaQuery) use ($buscar) {

                                $actaQuery
                                    ->where('actas.activo', true)
                                    ->where(
                                        'certificado_actas.activo',
                                        true
                                    )
                                    ->where(
                                        'actas.numero_acta',
                                        'like',
                                        "%{$buscar}%"
                                    );
                            }
                        );
                    }
                });
            }

            $aplicarFiltros($query);

            /*
            |--------------------------------------------------------------------------
            | Filtros por periodos académicos
            |--------------------------------------------------------------------------
            */

            if ($gradoId !== null || $anio !== '') {

                $query->whereHas(
                    'periodos',
                    function ($periodoQuery) use (
                        $gradoId,
                        $anio
                    ) {

                        $periodoQuery->where('activo', true);

                        if ($gradoId !== null) {

                            $periodoQuery->where(
                                'grado_id',
                                $gradoId
                            );
                        }

                        if ($anio !== '') {

                            $periodoQuery->where('anio', $anio);
                        }
                    }
                );
            }

            $certificados = $query
                ->orderByDesc('fecha_emision')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'pagina_certificados')
                ->withQueryString();
        }

        /*
        |--------------------------------------------------------------------------
        | Catálogos para los filtros
        |--------------------------------------------------------------------------
        */

        $instituciones = InstitucionEducativa::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $niveles = Nivel::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $grados = Grado::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Total de resultados
        |--------------------------------------------------------------------------
        */

        $totalResultados =
            ($actas?->total() ?? 0)
            + ($certificados?->total() ?? 0);

        /*
        |--------------------------------------------------------------------------
        | Retornar interfaz de búsqueda
        |--------------------------------------------------------------------------
        */

        return view(
            'busqueda.index',
            compact(
                'actas',
                'certificados',
                'instituciones',
                'niveles',
                'grados',
                'buscar',
                'tipo',
                'institucionId',
                'nivelId',
                'gradoId',
                'anio',
                'totalResultados',
                'puedeVerActas',
                'puedeVerCertificados',
                'puedeVerEstudiantes',
                'puedeVerDigitalizaciones',
                'puedeDescargar'
            )
        );
    }
}