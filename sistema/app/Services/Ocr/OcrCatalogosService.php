<?php

namespace App\Services\Ocr;

use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\Nivel;
use App\Models\TipoActa;
use App\Models\Ubicacion;
use Illuminate\Database\Eloquent\Builder;
use DomainException;

class OcrCatalogosService
{
    private const REGISTROS_POR_PAGINA = 20;

    private const LONGITUD_MAXIMA_BUSQUEDA = 100;

    public function __construct(
        private OcrIntegridadAcademicaService $integridad
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Búsqueda de instituciones educativas
    |--------------------------------------------------------------------------
    */

    public function buscarInstituciones(
        ?string $busqueda = null,
        int $pagina = 1
    ): array {

        $busqueda = $this->normalizarBusqueda(
            $busqueda
        );

        $pagina = $this->validarPagina(
            $pagina
        );

        $query = InstitucionEducativa::query()
            ->where('activo', true);

        if ($busqueda !== '') {

            $terminos = $this->obtenerTerminos(
                $busqueda
            );

            foreach ($terminos as $termino) {

                $query->where(
                    function ($consulta) use ($termino) {

                        $patron = '%' . $termino . '%';

                        $consulta
                            ->where(
                                'codigo_modular',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'nombre',
                                'like',
                                $patron
                            );

                    }
                );

            }

        }

        $query
            ->orderBy('nombre')
            ->orderBy('id');

        return $this->paginar(
            $query,

            $pagina,

            [
                'id',
                'codigo_modular',
                'nombre',
            ],

            function (
                InstitucionEducativa $institucion
            ): array {

                return [
                    'id' => (int) $institucion->id,

                    'codigo_modular' =>
                        $institucion->codigo_modular,

                    'nombre' =>
                        $institucion->nombre,

                    'etiqueta' =>
                        $institucion->codigo_modular
                        . ' - '
                        . $institucion->nombre,
                ];

            }
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Niveles asociados a una institución educativa
    |--------------------------------------------------------------------------
    */

    public function obtenerNiveles(
        int $institucionId
    ): array {

        $institucion =
            $this->integridad->validarInstitucion(
                $institucionId
            );

        $niveles = $institucion
            ->niveles()
            ->where('niveles.activo', true)
            ->wherePivot('activo', true)
            ->orderBy('niveles.orden')
            ->orderBy('niveles.nombre')
            ->orderBy('niveles.id')
            ->get([
                'niveles.id',
                'niveles.nombre',
                'niveles.orden',
            ]);

        return $niveles
            ->unique('id')
            ->map(
                function (Nivel $nivel): array {

                    return [
                        'id' => (int) $nivel->id,

                        'nombre' => $nivel->nombre,

                        'orden' => (int) $nivel->orden,

                        'etiqueta' => $nivel->nombre,
                    ];

                }
            )
            ->values()
            ->all();

    }

    /*
    |--------------------------------------------------------------------------
    | Grados asociados a un nivel educativo
    |--------------------------------------------------------------------------
    */

    public function obtenerGrados(
        int $institucionId,
        int $nivelId
    ): array {

        $this->integridad->validarNivel(
            $institucionId,
            $nivelId
        );

        $grados = Grado::query()
            ->where('nivel_id', $nivelId)
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->orderBy('id')
            ->get([
                'id',
                'nivel_id',
                'nombre',
                'orden',
            ]);

        return $grados
            ->map(
                function (Grado $grado): array {

                    return [
                        'id' => (int) $grado->id,

                        'nivel_id' =>
                            (int) $grado->nivel_id,

                        'nombre' => $grado->nombre,

                        'orden' => (int) $grado->orden,

                        'etiqueta' => $grado->nombre,
                    ];

                }
            )
            ->values()
            ->all();

    }

    /*
    |--------------------------------------------------------------------------
    | Búsqueda de estudiantes existentes
    |--------------------------------------------------------------------------
    */

    public function buscarEstudiantes(
        ?string $busqueda = null,
        int $pagina = 1
    ): array {

        $busqueda = $this->normalizarBusqueda(
            $busqueda
        );

        $pagina = $this->validarPagina(
            $pagina
        );

        /*
         * Evitar la exposición innecesaria del padrón
         * completo de estudiantes.
         */

        if (mb_strlen($busqueda) < 3) {

            return $this->resultadoVacio(
                $pagina,
                'Ingrese al menos tres caracteres.'
            );

        }

        $query = Estudiante::query()
            ->where('activo', true);

        /*
         * Si se ingresa un DNI completo,
         * realizar una búsqueda exacta.
         */

        if (
            preg_match(
                '/^\d{8}$/D',
                $busqueda
            )
        ) {

            $query
                ->where('tipo_documento', 'DNI')
                ->where(
                    'numero_documento',
                    $busqueda
                );

        } else {

            $terminos = $this->obtenerTerminos(
                $busqueda
            );

            foreach ($terminos as $termino) {

                $query->where(
                    function ($consulta) use ($termino) {

                        $patron = '%' . $termino . '%';

                        $consulta
                            ->where(
                                'numero_documento',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'apellido_paterno',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'apellido_materno',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'nombres',
                                'like',
                                $patron
                            );

                    }
                );

            }

        }

        $query
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->orderBy('id');

        return $this->paginar(
            $query,

            $pagina,

            [
                'id',
                'tipo_documento',
                'numero_documento',
                'apellido_paterno',
                'apellido_materno',
                'nombres',
            ],

            function (Estudiante $estudiante): array {

                $nombreCompleto = trim(
                    implode(
                        ' ',
                        array_filter(
                            [
                                $estudiante->apellido_paterno,

                                $estudiante->apellido_materno,

                                $estudiante->nombres,
                            ],

                            fn ($valor) =>
                                $valor !== null
                                && trim((string) $valor) !== ''
                        )
                    )
                );

                $documento = trim(
                    (string) $estudiante->tipo_documento
                    . ' '
                    . (string) $estudiante->numero_documento
                );

                return [
                    'id' => (int) $estudiante->id,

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

                    'nombre_completo' =>
                        $nombreCompleto,

                    'etiqueta' =>
                        $nombreCompleto
                        . (
                            $documento !== ''
                                ? ' - ' . $documento
                                : ''
                        ),
                ];

            }
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Búsqueda de ubicaciones físicas
    |--------------------------------------------------------------------------
    */

    public function buscarUbicaciones(
        ?string $busqueda = null,
        int $pagina = 1
    ): array {

        $busqueda = $this->normalizarBusqueda(
            $busqueda
        );

        $pagina = $this->validarPagina(
            $pagina
        );

        $query = Ubicacion::query()
            ->where('activo', true);

        if ($busqueda !== '') {

            $terminos = $this->obtenerTerminos(
                $busqueda
            );

            foreach ($terminos as $termino) {

                $query->where(
                    function ($consulta) use ($termino) {

                        $patron = '%' . $termino . '%';

                        $consulta
                            ->where(
                                'ambiente',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'estante',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'caja',
                                'like',
                                $patron
                            )
                            ->orWhere(
                                'descripcion',
                                'like',
                                $patron
                            );

                    }
                );

            }

        }

        $query
            ->orderBy('ambiente')
            ->orderBy('estante')
            ->orderBy('caja')
            ->orderBy('id');

        return $this->paginar(
            $query,

            $pagina,

            [
                'id',
                'ambiente',
                'estante',
                'caja',
                'descripcion',
            ],

            function (Ubicacion $ubicacion): array {

                return [
                    'id' => (int) $ubicacion->id,

                    'ambiente' =>
                        $ubicacion->ambiente,

                    'estante' =>
                        $ubicacion->estante,

                    'caja' =>
                        $ubicacion->caja,

                    'descripcion' =>
                        $ubicacion->descripcion,

                    'etiqueta' =>
                        $ubicacion->codigo_ubicacion,
                ];

            }
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Catálogo de tipos de acta
    |--------------------------------------------------------------------------
    */

    public function obtenerTiposActa(): array
    {

        return TipoActa::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->orderBy('id')
            ->get([
                'id',
                'nombre',
                'descripcion',
            ])
            ->map(
                function (TipoActa $tipo): array {

                    return [
                        'id' => (int) $tipo->id,

                        'nombre' => $tipo->nombre,

                        'descripcion' =>
                            $tipo->descripcion,

                        'etiqueta' => $tipo->nombre,
                    ];

                }
            )
            ->values()
            ->all();

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de ubicación seleccionada
    |--------------------------------------------------------------------------
    */

    public function validarUbicacion(
        int $ubicacionId
    ): Ubicacion {

        if ($ubicacionId <= 0) {

            throw new DomainException(
                'Debe seleccionar una ubicacion fisica valida.'
            );

        }

        $ubicacion = Ubicacion::query()
            ->whereKey($ubicacionId)
            ->where('activo', true)
            ->first();

        if (!$ubicacion) {

            throw new DomainException(
                'La ubicacion seleccionada no existe '
                . 'o se encuentra inactiva.'
            );

        }

        return $ubicacion;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de tipo de acta seleccionado
    |--------------------------------------------------------------------------
    */

    public function validarTipoActa(
        int $tipoActaId
    ): TipoActa {

        if ($tipoActaId <= 0) {

            throw new DomainException(
                'Debe seleccionar un tipo de acta valido.'
            );

        }

        $tipo = TipoActa::query()
            ->whereKey($tipoActaId)
            ->where('activo', true)
            ->first();

        if (!$tipo) {

            throw new DomainException(
                'El tipo de acta seleccionado no existe '
                . 'o se encuentra inactivo.'
            );

        }

        return $tipo;

    }

    /*
    |--------------------------------------------------------------------------
    | Paginación común de catálogos
    |--------------------------------------------------------------------------
    */

    private function paginar(
        Builder $query,
        int $pagina,
        array $columnas,
        callable $transformar
    ): array {

        $paginador = $query->simplePaginate(
            self::REGISTROS_POR_PAGINA,
            $columnas,
            'pagina',
            $pagina
        );

        $registros = collect(
            $paginador->items()
        )
            ->map($transformar)
            ->values()
            ->all();

        return [
            'registros' => $registros,

            'pagina' =>
                $paginador->currentPage(),

            'por_pagina' =>
                self::REGISTROS_POR_PAGINA,

            'cantidad' =>
                count($registros),

            'tiene_mas' =>
                $paginador->hasMorePages(),

            'mensaje' =>
                $registros === []
                    ? 'No se encontraron registros.'
                    : null,
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Resultado vacío
    |--------------------------------------------------------------------------
    */

    private function resultadoVacio(
        int $pagina,
        string $mensaje
    ): array {

        return [
            'registros' => [],

            'pagina' => $pagina,

            'por_pagina' =>
                self::REGISTROS_POR_PAGINA,

            'cantidad' => 0,

            'tiene_mas' => false,

            'mensaje' => $mensaje,
        ];

    }

    /*
    |--------------------------------------------------------------------------
    | Normalización de búsqueda
    |--------------------------------------------------------------------------
    */

    private function normalizarBusqueda(
        ?string $busqueda
    ): string {

        $busqueda = trim(
            $busqueda ?? ''
        );

        if (
            mb_strlen($busqueda)
            > self::LONGITUD_MAXIMA_BUSQUEDA
        ) {

            throw new DomainException(
                'La busqueda supera la longitud permitida.'
            );

        }

        $busqueda = preg_replace(
            '/\s+/u',
            ' ',
            $busqueda
        ) ?? '';

        /*
         * Impedir que los comodines de LIKE
         * amplíen artificialmente las búsquedas.
         */

        $busqueda = str_replace(
            ['%', '_', '\\'],
            ' ',
            $busqueda
        );

        $busqueda = preg_replace(
            '/\s+/u',
            ' ',
            $busqueda
        ) ?? '';

        return trim($busqueda);

    }

    /*
    |--------------------------------------------------------------------------
    | Separación de términos de búsqueda
    |--------------------------------------------------------------------------
    */

    private function obtenerTerminos(
        string $busqueda
    ): array {

        if ($busqueda === '') {

            return [];

        }

        $terminos = preg_split(
            '/\s+/u',
            $busqueda,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if ($terminos === false) {

            return [];

        }

        if (count($terminos) > 10) {

            throw new DomainException(
                'La busqueda contiene demasiados terminos.'
            );

        }

        return $terminos;

    }

    /*
    |--------------------------------------------------------------------------
    | Validación de página
    |--------------------------------------------------------------------------
    */

    private function validarPagina(
        int $pagina
    ): int {

        if ($pagina < 1 || $pagina > 1000) {

            throw new DomainException(
                'La pagina solicitada no es valida.'
            );

        }

        return $pagina;

    }
}