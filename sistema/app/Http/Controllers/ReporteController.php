<?php

namespace App\Http\Controllers;

use App\Services\ReporteService;
use App\Services\ReporteExportacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReporteController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE REPORTES
    |--------------------------------------------------------------------------
    */

    private const TITULOS = [
        'index' => 'Reportes y estadísticas',
        'actas' => 'Reporte de actas históricas',
        'subsanaciones' => 'Reporte de subsanaciones académicas',
        'solicitudes' => 'Reporte de solicitudes',
        'tiempos' => 'Reporte de tiempos de atención',
        'ubicaciones' => 'Reporte de ubicación física documental',
        'digitalizaciones' => 'Reporte de digitalización documental',
        'certificados' => 'Reporte de certificados históricos',
    ];

    private const FORMATOS_EXPORTACION = [
        'csv',
        'pdf',
    ];

    /*
    |--------------------------------------------------------------------------
    | INYECCIÓN DEL SERVICIO DE REPORTES
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private ReporteService $reporteService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | R01 - RESUMEN GENERAL
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $this->autorizarConsulta();

        $reporte = $this->reporteService->resumen();

        return view('reportes.index', [
            'titulo' => self::TITULOS['index'],

            'indicadores' => $reporte['indicadores'],

            'grupos' => $reporte['grupos'],

            'filtros' => [],

            'estadosSolicitud' =>
                ReporteService::ESTADOS_SOLICITUD,

            'puedeExportar' => $this->puedeExportar(),

            'puedeConsultarCertificados' =>
                $this->puedeConsultarCertificados(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | R02 - REPORTE DE ACTAS HISTÓRICAS
    |--------------------------------------------------------------------------
    */

    public function actas(Request $request): View
    {
        return $this->consultarReporte(
            $request,
            'actas'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R03 - REPORTE DE SUBSANACIONES
    |--------------------------------------------------------------------------
    */

    public function subsanaciones(
        Request $request
    ): View {
        return $this->consultarReporte(
            $request,
            'subsanaciones'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R04 - REPORTE DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    public function solicitudes(
        Request $request
    ): View {
        return $this->consultarReporte(
            $request,
            'solicitudes'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R05 - REPORTE DE TIEMPOS DE ATENCIÓN
    |--------------------------------------------------------------------------
    */

    public function tiempos(
        Request $request
    ): View {
        return $this->consultarReporte(
            $request,
            'tiempos'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R06 - REPORTE DE UBICACIÓN FÍSICA
    |--------------------------------------------------------------------------
    */

    public function ubicaciones(
        Request $request
    ): View {
        return $this->consultarReporte(
            $request,
            'ubicaciones'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R07 - REPORTE DE DIGITALIZACIÓN DOCUMENTAL
    |--------------------------------------------------------------------------
    */

    public function digitalizaciones(
        Request $request
    ): View {
        return $this->consultarReporte(
            $request,
            'digitalizaciones'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | R08 - REPORTE DE CERTIFICADOS HISTÓRICOS
    |--------------------------------------------------------------------------
    */

    public function certificados(
        Request $request
    ): View {
        return $this->consultarReporte(
            $request,
            'certificados'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORTACIÓN DE REPORTES CSV Y PDF
    |--------------------------------------------------------------------------
    */

    public function exportar(
        Request $request,
        ReporteExportacionService $exportacionService,
        string $tipo,
        string $formato
    ): Response {

        $this->autorizarExportacion();

        abort_unless(
            array_key_exists(
                $tipo,
                self::TITULOS
            ),
            404,
            'El reporte solicitado no existe.'
        );

        abort_unless(
            in_array(
                $formato,
                self::FORMATOS_EXPORTACION,
                true
            ),
            404,
            'El formato de exportación no está disponible.'
        );

        $this->autorizarTipoReporte($tipo);

        /*
         * La exportación de certificados permanecerá
         * deshabilitada hasta completar su integración
         * en el servicio de exportación y las vistas PDF.
         */

        abort_if(
            $tipo === 'certificados',
            403,
            'La exportación de certificados históricos todavía no está habilitada.'
        );

        /*
         * Se reutilizan los mismos filtros y las mismas
         * consultas de los reportes visualizados.
         *
         * La exportación no utiliza la paginación
         * de las interfaces.
         */

        $datos = $this->prepararReporte(
            $request,
            $tipo
        );

        return $exportacionService->exportar(
            $tipo,
            $formato,
            self::TITULOS[$tipo],
            $datos['reporte'],
            $datos['filtros']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTA CENTRALIZADA DE REPORTES
    |--------------------------------------------------------------------------
    */

    private function consultarReporte(
        Request $request,
        string $tipo
    ): View {

        $this->autorizarConsulta();

        $this->autorizarTipoReporte($tipo);

        $datos = $this->prepararReporte(
            $request,
            $tipo
        );

        $catalogos = $this->obtenerCatalogos(
            $tipo
        );

        return $this->presentarReporte(
            'reportes.' . $tipo,
            self::TITULOS[$tipo],
            $datos['reporte'],
            $datos['filtros'],
            $catalogos,
            $tipo
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARACIÓN DE CONSULTAS Y EXPORTACIONES
    |--------------------------------------------------------------------------
    */

    private function prepararReporte(
        Request $request,
        string $tipo
    ): array {

        abort_unless(
            array_key_exists(
                $tipo,
                self::TITULOS
            ),
            404
        );

        /*
         * El resumen general no utiliza filtros.
         */

        if ($tipo === 'index') {
            return [
                'reporte' =>
                    $this->reporteService->resumen(),

                'filtros' => [],
            ];
        }

        /*
         * Validación de filtros según el tipo
         * de reporte solicitado.
         */

        $reglas = $this->obtenerReglas(
            $tipo
        );

        $filtros = $this->validarFiltros(
            $request,
            $reglas
        );

        /*
         * Los reportes documentales utilizan
         * registros activos por defecto.
         */

        if (
            in_array(
                $tipo,
                [
                    'actas',
                    'subsanaciones',
                    'digitalizaciones',
                    'certificados',
                ],
                true
            )
        ) {
            $filtros['estado_registro'] =
                $filtros['estado_registro'] ?? 'activo';
        }

        /*
         * La cobertura de ubicación física
         * se calcula exclusivamente sobre actas activas.
         */

        if ($tipo === 'ubicaciones') {
            $filtros['estado_registro'] = 'activo';
        }

        /*
         * Selección explícita del método de servicio.
         * No se permite ejecutar métodos arbitrarios.
         */

        $reporte = match ($tipo) {

            'actas' =>
                $this->reporteService->actas(
                    $filtros
                ),

            'subsanaciones' =>
                $this->reporteService->subsanaciones(
                    $filtros
                ),

            'solicitudes' =>
                $this->reporteService->solicitudes(
                    $filtros
                ),

            'tiempos' =>
                $this->reporteService->tiempos(
                    $filtros
                ),

            'ubicaciones' =>
                $this->reporteService->ubicaciones(
                    $filtros
                ),

            'digitalizaciones' =>
                $this->reporteService->digitalizaciones(
                    $filtros
                ),

            'certificados' =>
                $this->reporteService->certificados(
                    $filtros
                ),

            default => abort(404),
        };

        return [
            'reporte' => $reporte,
            'filtros' => $filtros,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PRESENTACIÓN CENTRALIZADA DE REPORTES
    |--------------------------------------------------------------------------
    */

    private function presentarReporte(
        string $vista,
        string $titulo,
        array $reporte,
        array $filtros,
        array $catalogos = [],
        ?string $tipo = null
    ): View {

        $registros = $reporte['consulta']
            ->paginate(20)
            ->appends($filtros);

        return view($vista, [
            'titulo' => $titulo,

            'indicadores' => $reporte['indicadores'],

            'grupos' => $reporte['grupos'],

            'registros' => $registros,

            'filtros' => $filtros,

            'catalogos' => $catalogos,

            'estadosSolicitud' =>
                ReporteService::ESTADOS_SOLICITUD,

            'puedeExportar' =>
                $this->puedeExportar()
                && $tipo !== 'certificados',

            'puedeConsultarCertificados' =>
                $this->puedeConsultarCertificados(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SEGURIDAD Y CONTROL DE ACCESO
    |--------------------------------------------------------------------------
    */

    private function autorizarConsulta(): void
    {
        abort_unless(
            auth()->user()?->hasPermission(
                'reportes.ver'
            ),
            403,
            'No tiene permisos para consultar los reportes de SIGLAC.'
        );
    }

    private function puedeConsultarCertificados(): bool
    {
        $usuario = auth()->user();

        return $usuario !== null
            && $usuario->hasPermission('reportes.ver')
            && $usuario->hasPermission('certificados.ver');
    }

    private function autorizarTipoReporte(
        string $tipo
    ): void {
        if ($tipo === 'certificados') {
            abort_unless(
                $this->puedeConsultarCertificados(),
                403,
                'No tiene permisos para consultar los reportes de certificados históricos.'
            );
        }
    }

    private function puedeExportar(): bool
    {
        $usuario = auth()->user();

        return $usuario !== null
            && $usuario->hasPermission('reportes.ver')
            && $usuario->hasPermission('reportes.exportar');
    }

    private function autorizarExportacion(): void
    {
        $this->autorizarConsulta();

        abort_unless(
            $this->puedeExportar(),
            403,
            'No tiene permisos para exportar los reportes de SIGLAC.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SELECCIÓN DE REGLAS POR REPORTE
    |--------------------------------------------------------------------------
    */

    private function obtenerReglas(
        string $tipo
    ): array {

        return match ($tipo) {

            'actas' => array_merge(
                $this->reglasAcademicas(),
                $this->reglasEstadoRegistro(),
                $this->reglasUbicacion()
            ),

            'subsanaciones' => array_merge(
                $this->reglasAcademicas(),
                $this->reglasEstadoRegistro(),
                $this->reglasFechas(),
                $this->reglasSubsanaciones()
            ),

            'solicitudes',
            'tiempos' =>
                $this->reglasSolicitudes(),

            'ubicaciones' => array_merge(
                $this->reglasAcademicas(),
                $this->reglasUbicacion()
            ),

            'digitalizaciones' => array_merge(
                $this->reglasAcademicas(),
                $this->reglasEstadoRegistro(),
                $this->reglasFechas(),
                $this->reglasDigitalizaciones()
            ),

            'certificados' => array_merge(
                $this->reglasCertificados(),
                $this->reglasEstadoRegistro(),
                $this->reglasFechas()
            ),

            default => [],
        };
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN Y NORMALIZACIÓN DE FILTROS
    |--------------------------------------------------------------------------
    */

    private function validarFiltros(
        Request $request,
        array $reglas
    ): array {

        /*
         * Los extremos de los intervalos pueden
         * proporcionarse de manera independiente.
         */

        if (
            isset($reglas['anio_desde'])
            && isset($reglas['anio_hasta'])
            && $request->filled('anio_desde')
            && $request->filled('anio_hasta')
        ) {
            $reglas['anio_hasta'][] =
                'gte:anio_desde';
        }

        if (
            isset($reglas['fecha_desde'])
            && isset($reglas['fecha_hasta'])
            && $request->filled('fecha_desde')
            && $request->filled('fecha_hasta')
        ) {
            $reglas['fecha_hasta'][] =
                'after_or_equal:fecha_desde';
        }

        $validados = $request->validate(
            $reglas,
            [
                'integer' =>
                    'El campo :attribute debe contener un número entero.',

                'exists' =>
                    'La opción seleccionada en :attribute no existe.',

                'in' =>
                    'La opción seleccionada en :attribute no es válida.',

                'string' =>
                    'El campo :attribute debe contener texto.',

                'max.string' =>
                    'El campo :attribute no puede superar los :max caracteres.',

                'date_format' =>
                    'El campo :attribute debe tener el formato AAAA-MM-DD.',

                'anio_hasta.gte' =>
                    'El año académico final debe ser igual o posterior al año inicial.',

                'fecha_hasta.after_or_equal' =>
                    'La fecha final debe ser igual o posterior a la fecha inicial.',

                'anio_desde.min' =>
                    'El año académico inicial debe ser mayor o igual a 1.',

                'anio_hasta.min' =>
                    'El año académico final debe ser mayor o igual a 1.',

                'anio_desde.max' =>
                    'El año académico inicial no puede superar 9999.',

                'anio_hasta.max' =>
                    'El año académico final no puede superar 9999.',
            ],
            [
                'institucion_educativa_id' =>
                    'institución educativa',

                'nivel_id' => 'nivel educativo',

                'grado_id' => 'grado académico',

                'tipo_acta_id' => 'tipo de acta',

                'asignatura_id' => 'asignatura',

                'ubicacion_id' => 'ubicación física',

                'anio_desde' => 'año académico inicial',

                'anio_hasta' => 'año académico final',

                'fecha_desde' => 'fecha inicial',

                'fecha_hasta' => 'fecha final',

                'estado_registro' => 'estado del registro',

                'estado' => 'estado de la solicitud',

                'declara_desaprobado' =>
                    'declaración de cursos desaprobados',

                'resultado' => 'resultado académico',

                'ambiente' => 'ambiente',

                'estante' => 'estante',

                'caja' => 'caja',

                'ubicacion' => 'condición de ubicación',

                'tipo_documento' => 'tipo de documento',

                'estado_ocr' => 'estado OCR',

                'estado_revision' => 'estado de revisión',
            ]
        );

        /*
         * Únicamente se conservan los filtros validados.
         */

        $filtros = [];

        foreach (array_keys($reglas) as $campo) {

            $valor = $validados[$campo] ?? null;

            if (is_string($valor)) {
                $valor = trim($valor);
            }

            if ($valor === null || $valor === '') {
                continue;
            }

            $filtros[$campo] = $valor;
        }

        return $filtros;
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE VALIDACIÓN ACADÉMICA
    |--------------------------------------------------------------------------
    */

    private function reglasAcademicas(): array
    {
        return [
            'institucion_educativa_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists(
                    'instituciones_educativas',
                    'id'
                ),
            ],

            'nivel_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('niveles', 'id'),
            ],

            'grado_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('grados', 'id'),
            ],

            'tipo_acta_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('tipos_acta', 'id'),
            ],

            'anio_desde' => [
                'nullable',
                'integer',
                'min:1',
                'max:9999',
            ],

            'anio_hasta' => [
                'nullable',
                'integer',
                'min:1',
                'max:9999',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE ESTADO DEL REGISTRO
    |--------------------------------------------------------------------------
    */

    private function reglasEstadoRegistro(): array
    {
        return [
            'estado_registro' => [
                'nullable',
                'string',
                Rule::in([
                    'activo',
                    'inactivo',
                    'todos',
                ]),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE FECHAS
    |--------------------------------------------------------------------------
    */

    private function reglasFechas(): array
    {
        return [
            'fecha_desde' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'fecha_hasta' => [
                'nullable',
                'date_format:Y-m-d',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE UBICACIÓN FÍSICA
    |--------------------------------------------------------------------------
    */

    private function reglasUbicacion(): array
    {
        return [
            'ubicacion_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('ubicaciones', 'id'),
            ],

            'ambiente' => [
                'nullable',
                'string',
                'max:100',
            ],

            'estante' => [
                'nullable',
                'string',
                'max:50',
            ],

            'caja' => [
                'nullable',
                'string',
                'max:50',
            ],

            'ubicacion' => [
                'nullable',
                'string',
                Rule::in([
                    'con_activa',
                    'sin_ubicacion',
                    'inactiva',
                ]),
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE SUBSANACIONES
    |--------------------------------------------------------------------------
    */

    private function reglasSubsanaciones(): array
    {
        return [
            'asignatura_id' => [
                'nullable',
                'integer',
                'min:1',
                Rule::exists('asignaturas', 'id'),
            ],

            'resultado' => [
                'nullable',
                'string',
                'max:30',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS PARA SOLICITUDES Y TIEMPOS
    |--------------------------------------------------------------------------
    */

    private function reglasSolicitudes(): array
    {
        return array_merge(
            $this->reglasFechas(),
            [
                'institucion_educativa_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                    Rule::exists(
                        'instituciones_educativas',
                        'id'
                    ),
                ],

                'nivel_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                    Rule::exists('niveles', 'id'),
                ],

                'estado' => [
                    'nullable',
                    'string',
                    Rule::in(
                        array_keys(
                            ReporteService::ESTADOS_SOLICITUD
                        )
                    ),
                ],

                'declara_desaprobado' => [
                    'nullable',
                    'string',
                    Rule::in([
                        'si',
                        'no',
                        'no_precisa',
                    ]),
                ],
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE DIGITALIZACIÓN DOCUMENTAL
    |--------------------------------------------------------------------------
    */

    private function reglasDigitalizaciones(): array
    {
        return [
            'tipo_documento' => [
                'nullable',
                'string',
                'max:50',
            ],

            'estado_ocr' => [
                'nullable',
                'string',
                'max:30',
            ],

            'estado_revision' => [
                'nullable',
                'string',
                'max:30',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGLAS DE CERTIFICADOS HISTÓRICOS
    |--------------------------------------------------------------------------
    |
    | Se conservan únicamente los filtros implementados
    | en el método certificados() de ReporteService.
    |
    | Los años corresponden a períodos académicos.
    | Las fechas corresponden a la emisión del certificado.
    |
    */

    private function reglasCertificados(): array
    {
        $academicas = $this->reglasAcademicas();

        unset(
            $academicas['tipo_acta_id']
        );

        $ubicacion = $this->reglasUbicacion();

        unset(
            $ubicacion['ambiente'],
            $ubicacion['estante'],
            $ubicacion['caja']
        );

        return array_merge(
            $academicas,
            $ubicacion
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SELECCIÓN DE CATÁLOGOS POR REPORTE
    |--------------------------------------------------------------------------
    */

    private function obtenerCatalogos(
        string $tipo
    ): array {

        return match ($tipo) {

            'actas' => array_merge(
                $this->catalogosAcademicos(),
                $this->catalogosUbicacion(),
                $this->catalogoEstadosRegistro()
            ),

            'subsanaciones' => array_merge(
                $this->catalogosAcademicos(),
                $this->catalogoEstadosRegistro(),
                $this->catalogosSubsanaciones()
            ),

            'solicitudes',
            'tiempos' =>
                $this->catalogosSolicitudes(),

            'ubicaciones' => array_merge(
                $this->catalogosAcademicos(),
                $this->catalogosUbicacion()
            ),

            'digitalizaciones' => array_merge(
                $this->catalogosAcademicos(),
                $this->catalogoEstadosRegistro(),
                $this->catalogosDigitalizaciones()
            ),

            'certificados' => array_merge(
                $this->catalogosCertificados(),
                $this->catalogoEstadosRegistro()
            ),

            default => [],
        };
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGOS ACADÉMICOS
    |--------------------------------------------------------------------------
    */

    private function catalogosAcademicos(): array
    {
        /*
         * Se incluyen catálogos activos e inactivos
         * para permitir consultar información histórica.
         */

        return [
            'instituciones' =>
                DB::table('instituciones_educativas')
                    ->select([
                        'id',
                        'codigo_modular',
                        'nombre',
                        'activo',
                    ])
                    ->orderBy('nombre')
                    ->get(),

            'niveles' => DB::table('niveles')
                ->select([
                    'id',
                    'nombre',
                    'orden',
                    'activo',
                ])
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get(),

            'grados' => DB::table('grados')
                ->select([
                    'id',
                    'nivel_id',
                    'nombre',
                    'orden',
                    'activo',
                ])
                ->orderBy('nivel_id')
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get(),

            'tipos_acta' => DB::table('tipos_acta')
                ->select([
                    'id',
                    'nombre',
                    'activo',
                ])
                ->orderBy('nombre')
                ->get(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGOS DE UBICACIÓN FÍSICA
    |--------------------------------------------------------------------------
    */

    private function catalogosUbicacion(): array
    {
        return [
            'ubicaciones' => DB::table('ubicaciones')
                ->select([
                    'id',
                    'ambiente',
                    'estante',
                    'caja',
                    'activo',
                ])
                ->orderBy('ambiente')
                ->orderBy('estante')
                ->orderBy('caja')
                ->orderBy('id')
                ->get(),

            'ambientes' => $this->valoresDistintos(
                'ubicaciones',
                'ambiente'
            ),

            'estantes' => $this->valoresDistintos(
                'ubicaciones',
                'estante'
            ),

            'cajas' => $this->valoresDistintos(
                'ubicaciones',
                'caja'
            ),

            'condiciones_ubicacion' => [
                'con_activa' =>
                    'Con ubicación activa',

                'sin_ubicacion' =>
                    'Sin ubicación asignada',

                'inactiva' =>
                    'Con ubicación inactiva',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGOS DE SUBSANACIONES
    |--------------------------------------------------------------------------
    */

    private function catalogosSubsanaciones(): array
    {
        return [
            'asignaturas' => DB::table('asignaturas')
                ->select([
                    'id',
                    'nombre',
                    'activo',
                ])
                ->orderBy('nombre')
                ->get(),

            'resultados' => $this->valoresDistintos(
                'subsanaciones',
                'resultado'
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGOS DE SOLICITUDES
    |--------------------------------------------------------------------------
    */

    private function catalogosSolicitudes(): array
    {
        return [
            'instituciones' =>
                DB::table('instituciones_educativas')
                    ->select([
                        'id',
                        'codigo_modular',
                        'nombre',
                        'activo',
                    ])
                    ->orderBy('nombre')
                    ->get(),

            'niveles' => DB::table('niveles')
                ->select([
                    'id',
                    'nombre',
                    'orden',
                    'activo',
                ])
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get(),

            'estados' =>
                ReporteService::ESTADOS_SOLICITUD,

            'declaraciones' => [
                'si' => 'Sí declara',

                'no' => 'No declara',

                'no_precisa' => 'No precisa',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGOS DE DIGITALIZACIÓN
    |--------------------------------------------------------------------------
    */

    private function catalogosDigitalizaciones(): array
    {
        return [
            'tipos_documento' =>
                $this->valoresDistintos(
                    'digitalizaciones',
                    'tipo_documento'
                ),

            'estados_ocr' =>
                $this->valoresDistintos(
                    'digitalizaciones',
                    'estado_ocr'
                ),

            'estados_revision' =>
                $this->valoresDistintos(
                    'digitalizaciones',
                    'estado_revision'
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGOS DE CERTIFICADOS HISTÓRICOS
    |--------------------------------------------------------------------------
    */

    private function catalogosCertificados(): array
    {
        $academicos = $this->catalogosAcademicos();

        $ubicaciones = $this->catalogosUbicacion();

        return [
            'instituciones' =>
                $academicos['instituciones'],

            'niveles' =>
                $academicos['niveles'],

            'grados' =>
                $academicos['grados'],

            'ubicaciones' =>
                $ubicaciones['ubicaciones'],

            'condiciones_ubicacion' =>
                $ubicaciones['condiciones_ubicacion'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CATÁLOGO DE ESTADOS DE REGISTROS
    |--------------------------------------------------------------------------
    */

    private function catalogoEstadosRegistro(): array
    {
        return [
            'estados_registro' => [
                'activo' => 'Activos',

                'inactivo' => 'Inactivos',

                'todos' => 'Todos los registros',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | RECUPERACIÓN DE VALORES DISTINTOS
    |--------------------------------------------------------------------------
    */

    private function valoresDistintos(
        string $tabla,
        string $columna
    ) {
        return DB::table($tabla)
            ->whereNotNull($columna)
            ->where($columna, '<>', '')
            ->select($columna)
            ->distinct()
            ->orderBy($columna)
            ->pluck($columna);
    }
}