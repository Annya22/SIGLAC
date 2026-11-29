<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

class ReporteExportacionService
{
    private const LIMITE_PDF = 200;

    private const LIMITE_GRUPOS_PDF = 30;

    private const CODIGOS = [
        'index' => 'R01',
        'actas' => 'R02',
        'subsanaciones' => 'R03',
        'solicitudes' => 'R04',
        'tiempos' => 'R05',
        'ubicaciones' => 'R06',
        'digitalizaciones' => 'R07',
    ];

    /*
    |--------------------------------------------------------------------------
    | COLUMNAS AUTORIZADAS PARA EXPORTACIÓN
    |--------------------------------------------------------------------------
    */

    private const COLUMNAS = [

        'index' => [],

        'actas' => [
            'id' => 'ID',
            'numero_acta' => 'Número de acta',
            'institucion' => 'Institución educativa',
            'nivel' => 'Nivel',
            'grado' => 'Grado',
            'tipo_acta' => 'Tipo de acta',
            'anio' => 'Año académico',
            'seccion' => 'Sección',
            'fecha_acta' => 'Fecha del acta',
            'ubicacion_fisica' => 'Ubicación física',
            'tiene_digitalizacion' => 'Digitalización',
            'activo' => 'Estado',
        ],

        'subsanaciones' => [
            'id' => 'ID',
            'curso_desaprobado_id' => 'ID curso desaprobado',
            'institucion' => 'Institución educativa',
            'nivel' => 'Nivel',
            'grado' => 'Grado',
            'asignatura' => 'Asignatura',
            'acta_original' => 'Acta original',
            'anio_original' => 'Año original',
            'acta_subsanacion' => 'Acta de subsanación',
            'fecha_subsanacion' => 'Fecha de subsanación',
            'resultado' => 'Resultado',
            'calificacion' => 'Calificación',
            'activo' => 'Estado',
        ],

        'solicitudes' => [
            'codigo' => 'Código de solicitud',
            'institucion' => 'Institución identificada',
            'nivel' => 'Nivel identificado',
            'fecha_ingreso' => 'Fecha de ingreso',
            'fecha_cierre' => 'Fecha de cierre',
            'declara_desaprobado' => 'Declara desaprobados',
            'estado' => 'Estado',
        ],

        'tiempos' => [
            'codigo' => 'Código de solicitud',
            'institucion' => 'Institución identificada',
            'nivel' => 'Nivel identificado',
            'fecha_ingreso' => 'Fecha de ingreso',
            'fecha_cierre' => 'Fecha de cierre',
            'estado' => 'Estado',
            'tiempo_horas' => 'Tiempo transcurrido (horas)',
        ],

        'ubicaciones' => [
            'id' => 'ID',
            'numero_acta' => 'Número de acta',
            'institucion' => 'Institución educativa',
            'nivel' => 'Nivel',
            'grado' => 'Grado',
            'tipo_acta' => 'Tipo de acta',
            'anio' => 'Año académico',
            'ambiente' => 'Ambiente',
            'estante' => 'Estante',
            'caja' => 'Caja',
            'ubicacion_fisica' => 'Condición de ubicación',
        ],

        'digitalizaciones' => [
            'id' => 'ID archivo',
            'acta_id' => 'ID acta asociada',
            'numero_acta' => 'Número de acta',
            'institucion' => 'Institución educativa',
            'nivel' => 'Nivel',
            'anio' => 'Año académico',
            'tipo_documento' => 'Tipo documental',
            'mime_type' => 'Formato',
            'tamanio_bytes' => 'Tamaño (bytes)',
            'numero_paginas' => 'Páginas',
            'estado_ocr' => 'Estado OCR',
            'estado_revision' => 'Estado de revisión',
            'created_at' => 'Fecha de carga',
            'activo' => 'Estado',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | ETIQUETAS DE INDICADORES
    |--------------------------------------------------------------------------
    */

    private const INDICADORES = [

        'instituciones' => 'Instituciones educativas activas',
        'estudiantes' => 'Estudiantes activos',
        'actas' => 'Actas históricas activas',
        'cursos_desaprobados' => 'Cursos desaprobados activos',
        'subsanaciones' => 'Subsanaciones activas',
        'digitalizaciones' => 'Archivos digitales activos',
        'solicitudes' => 'Total de solicitudes',
        'solicitudes_abiertas' => 'Solicitudes abiertas',
        'solicitudes_cerradas' => 'Solicitudes cerradas',
        'solicitudes_atendidas' => 'Solicitudes atendidas',

        'actas_con_ubicacion' => 'Actas con ubicación activa',
        'actas_sin_ubicacion' => 'Actas sin ubicación asignada',
        'actas_ubicacion_inactiva' => 'Actas con ubicación inactiva',

        'actas_digitalizadas' => 'Actas con digitalización activa',
        'actas_no_digitalizadas' => 'Actas sin digitalización activa',
        'actas_vinculadas' => 'Actas distintas vinculadas',
        'subsanaciones_vinculadas' => 'Subsanaciones distintas vinculadas',

        'porcentaje_ubicacion' => 'Cobertura de ubicación física',
        'porcentaje_digitalizacion' => 'Cobertura de digitalización',
        'porcentaje_cierre' => 'Porcentaje de solicitudes cerradas',
        'porcentaje_atencion' => 'Solicitudes atendidas entre las cerradas',

        'activas' => 'Actas activas',
        'inactivas' => 'Actas inactivas',
        'con_ubicacion_activa' => 'Con ubicación activa',
        'sin_ubicacion' => 'Sin ubicación asignada',
        'ubicacion_inactiva' => 'Con ubicación inactiva',
        'con_digitalizacion' => 'Con digitalización activa',

        'cursos_con_subsanacion' => 'Cursos con subsanación activa',
        'cursos_sin_subsanacion' => 'Cursos sin subsanación activa',
        'total_subsanaciones' => 'Total de subsanaciones',
        'subsanaciones_activas' => 'Subsanaciones activas',
        'subsanaciones_inactivas' => 'Subsanaciones inactivas',
        'porcentaje_cursos_con_subsanacion' => 'Cobertura de subsanaciones',

        'en_busqueda' => 'En búsqueda',
        'observadas' => 'Observadas',
        'atendidas' => 'Atendidas',
        'no_localizadas' => 'No localizadas',
        'abiertas' => 'Solicitudes abiertas',
        'cerradas' => 'Solicitudes cerradas',
        'otros_estados' => 'Otros estados',
        'vinculos_actas' => 'Vínculos activos de actas',
        'vinculos_subsanaciones' => 'Vínculos activos de subsanaciones',

        'solicitudes_validas' => 'Cierres con fechas válidas',
        'cierres_con_fechas_invalidas' => 'Cierres sin fechas válidas',
        'solicitudes_reabiertas' => 'Solicitudes reabiertas',

        'promedio_horas' => 'Tiempo promedio de cierre',
        'minimo_horas' => 'Tiempo mínimo de cierre',
        'maximo_horas' => 'Tiempo máximo de cierre',
        'antiguedad_promedio_dias' => 'Antigüedad promedio de solicitudes abiertas',

        'total_actas' => 'Total de actas activas',

        'total_archivos' => 'Total de archivos',
        'archivos_activos' => 'Archivos activos',
        'archivos_inactivos' => 'Archivos inactivos',
        'archivos_asociados' => 'Archivos asociados a actas',
        'archivos_sin_asociacion' => 'Archivos sin asociación',
        'archivos_con_acta_inactiva' => 'Archivos con acta inactiva',
        'total_actas_activas' => 'Total de actas activas',
        'almacenamiento_bytes' => 'Tamaño acumulado registrado',
    ];

    /*
    |--------------------------------------------------------------------------
    | ETIQUETAS DE AGRUPACIONES
    |--------------------------------------------------------------------------
    */

    private const GRUPOS = [
        'actas_por_anio' => 'Actas por año académico',
        'actas_por_nivel' => 'Actas por nivel educativo',
        'solicitudes_por_estado' => 'Solicitudes por estado',

        'instituciones' => 'Distribución por institución educativa',
        'niveles' => 'Distribución por nivel educativo',
        'grados' => 'Distribución por grado',
        'tipos_acta' => 'Distribución por tipo de acta',
        'anios' => 'Distribución por año académico',

        'resultados' => 'Subsanaciones por resultado',
        'asignaturas' => 'Subsanaciones por asignatura',
        'anios_subsanacion' => 'Subsanaciones por año',

        'estados' => 'Solicitudes por estado',
        'meses' => 'Solicitudes por mes de ingreso',
        'tiempos_por_estado' => 'Tiempo promedio de cierre por estado',

        'ambientes' => 'Actas por ambiente',
        'estantes' => 'Actas por ambiente y estante',
        'cajas' => 'Actas por ambiente, estante y caja',

        'estados_ocr' => 'Archivos por estado OCR',
        'estados_revision' => 'Archivos por estado de revisión',
        'tipos_documento' => 'Archivos por tipo documental',
        'formatos' => 'Archivos por formato',
        'meses_carga' => 'Archivos por mes de carga',
    ];

    /*
    |--------------------------------------------------------------------------
    | ETIQUETAS DE FILTROS
    |--------------------------------------------------------------------------
    */

    private const FILTROS = [
        'institucion_educativa_id' => 'ID de institución educativa',
        'nivel_id' => 'ID de nivel educativo',
        'grado_id' => 'ID de grado académico',
        'tipo_acta_id' => 'ID de tipo de acta',
        'asignatura_id' => 'ID de asignatura',
        'ubicacion_id' => 'ID de ubicación física',
        'anio_desde' => 'Año académico inicial',
        'anio_hasta' => 'Año académico final',
        'fecha_desde' => 'Fecha inicial',
        'fecha_hasta' => 'Fecha final',
        'estado_registro' => 'Estado del registro',
        'estado' => 'Estado de solicitud',
        'declara_desaprobado' => 'Declaración de desaprobados',
        'resultado' => 'Resultado académico',
        'ambiente' => 'Ambiente',
        'estante' => 'Estante',
        'caja' => 'Caja',
        'ubicacion' => 'Condición de ubicación',
        'tipo_documento' => 'Tipo de documento',
        'estado_ocr' => 'Estado OCR',
        'estado_revision' => 'Estado de revisión',
    ];

    /*
    |--------------------------------------------------------------------------
    | CRITERIOS DE INTERPRETACIÓN
    |--------------------------------------------------------------------------
    */

    private const NOTAS = [

        'index' =>
            'Los indicadores de cobertura se calculan sobre actas activas. Una ubicación registrada no garantiza la verificación física del documento. La existencia de archivos digitales no implica que hayan sido procesados mediante OCR o validados.',

        'actas' =>
            'Los indicadores consideran los filtros aplicados. El año corresponde al periodo académico del acta.',

        'subsanaciones' =>
            'Los filtros académicos corresponden al acta original. La cobertura considera cursos y subsanaciones activos, independientemente de los filtros de fecha, resultado y estado de la subsanación. Una subsanación registrada no significa necesariamente que el curso haya sido aprobado.',

        'solicitudes' =>
            'Los filtros de fecha corresponden al ingreso original de la solicitud. Los estados representan su situación actual. Los vínculos se contabilizan como relaciones documentales activas.',

        'tiempos' =>
            'Los tiempos representan horas calendario desde el ingreso original hasta el cierre vigente, incluyendo periodos anteriores a una reapertura. No representan horas efectivas de trabajo ni tiempos de localización física. El detalle incluye únicamente cierres con fechas válidas.',

        'ubicaciones' =>
            'Se consideran únicamente actas activas. La cobertura corresponde al conjunto seleccionado mediante los filtros. Una ubicación registrada no garantiza que el documento haya sido verificado físicamente.',

        'digitalizaciones' =>
            'La cobertura considera actas activas y archivos digitales activos asociados. Los filtros de fecha de carga, tipo documental, estado del archivo, OCR y revisión afectan únicamente a los indicadores de archivos. Una digitalización registrada no implica que el OCR haya sido completado.',
    ];

    /*
    |--------------------------------------------------------------------------
    | MÉTODO PRINCIPAL
    |--------------------------------------------------------------------------
    */

    public function exportar(
        string $tipo,
        string $formato,
        string $titulo,
        array $reporte,
        array $filtros
    ): Response {

        abort_unless(
            array_key_exists($tipo, self::CODIGOS),
            404
        );

        abort_unless(
            in_array($formato, ['csv', 'pdf'], true),
            404
        );

        $nombreArchivo = 'SIGLAC_'
            . self::CODIGOS[$tipo]
            . '_'
            . $tipo
            . '_'
            . now()->format('Ymd_His')
            . '.'
            . $formato;

        return match ($formato) {

            'csv' => $this->exportarCsv(
                $tipo,
                $reporte,
                $nombreArchivo
            ),

            'pdf' => $this->exportarPdf(
                $tipo,
                $titulo,
                $reporte,
                $filtros,
                $nombreArchivo
            ),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORTACIÓN CSV
    |--------------------------------------------------------------------------
    */

    private function exportarCsv(
        string $tipo,
        array $reporte,
        string $nombreArchivo
    ): Response {

        return response()->streamDownload(

            function () use ($tipo, $reporte) {

                $archivo = fopen(
                    'php://output',
                    'wb'
                );

                if ($archivo === false) {
                    throw new \RuntimeException(
                        'No fue posible generar el archivo CSV.'
                    );
                }

                try {

                    /*
                     * BOM UTF-8 para facilitar la lectura
                     * de tildes y caracteres españoles.
                     */

                    fwrite(
                        $archivo,
                        "\xEF\xBB\xBF"
                    );

                    if ($tipo === 'index') {

                        $this->escribirResumenCsv(
                            $archivo,
                            $reporte
                        );

                        return;
                    }

                    $columnas = self::COLUMNAS[$tipo];

                    $this->escribirFilaCsv(
                        $archivo,
                        array_values($columnas)
                    );

                    /*
                     * Recuperación progresiva por bloques.
                     * No se aplica el límite de 20 registros
                     * utilizado por las interfaces.
                     */

                    $consulta = clone $reporte['consulta'];

                    foreach (
                        $consulta->lazy(500) as $registro
                    ) {

                        $fila = $this->prepararFila(
                            $tipo,
                            $registro
                        );

                        $this->escribirFilaCsv(
                            $archivo,
                            $fila
                        );
                    }

                } finally {

                    fclose($archivo);
                }
            },

            $nombreArchivo,

            [
                'Content-Type' =>
                    'text/csv; charset=UTF-8',

                'Cache-Control' =>
                    'private, no-store, max-age=0',

                'X-Content-Type-Options' =>
                    'nosniff',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORTACIÓN DEL RESUMEN GENERAL
    |--------------------------------------------------------------------------
    */

    private function escribirResumenCsv(
        $archivo,
        array $reporte
    ): void {

        $this->escribirFilaCsv(
            $archivo,
            [
                'Sección',
                'Indicador o agrupación',
                'Categoría',
                'Valor',
                'Unidad',
            ]
        );

        foreach (
            $reporte['indicadores'] ?? []
            as $clave => $valor
        ) {

            $this->escribirFilaCsv(
                $archivo,
                [
                    'Indicadores',
                    $this->etiquetaIndicador(
                        'index',
                        $clave
                    ),
                    '',
                    $valor,
                    $this->unidadIndicador($clave),
                ]
            );
        }

        foreach (
            $reporte['grupos'] ?? []
            as $claveGrupo => $elementos
        ) {

            foreach ($elementos as $elemento) {

                $this->escribirFilaCsv(
                    $archivo,
                    [
                        'Distribución estadística',

                        self::GRUPOS[$claveGrupo]
                            ?? $this->humanizar($claveGrupo),

                        $this->etiquetaGrupo(
                            $claveGrupo,
                            $elemento
                        ),

                        $elemento->total ?? null,

                        'Registros',
                    ]
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ESCRITURA SEGURA DEL CSV
    |--------------------------------------------------------------------------
    */

    private function escribirFilaCsv(
        $archivo,
        array $fila
    ): void {

        $filaSegura = array_map(

            fn ($valor) =>
                $this->protegerCeldaCsv($valor),

            $fila
        );

        fputcsv(
            $archivo,
            $filaSegura,
            ';',
            '"',
            '',
            "\r\n"
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN CONTRA INYECCIÓN DE FÓRMULAS
    |--------------------------------------------------------------------------
    */

    private function protegerCeldaCsv(
        $valor
    ): string {

        if ($valor === null) {
            return '';
        }

        if (is_int($valor) || is_float($valor)) {
            return (string) $valor;
        }

        if (is_bool($valor)) {
            return $valor ? '1' : '0';
        }

        $texto = (string) $valor;

        /*
         * Evita que Excel interprete información
         * registrada por usuarios como fórmulas.
         */

        if (
            preg_match(
                '/^[\s\p{Z}\x{FEFF}]*[=+\-@＝＋－＠]/u',
                $texto
            ) === 1
            || preg_match(
                '/^[\t\r\n]/',
                $texto
            ) === 1
        ) {
            return "'" . $texto;
        }

        return $texto;
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORTACIÓN PDF
    |--------------------------------------------------------------------------
    */

    private function exportarPdf(
        string $tipo,
        string $titulo,
        array $reporte,
        array $filtros,
        string $nombreArchivo
    ): Response {

        $columnas = self::COLUMNAS[$tipo];

        $filas = [];

        $detalleTruncado = false;

        $totalRegistros = null;

        if (isset($reporte['consulta'])) {

            $consulta = clone $reporte['consulta'];

            $totalRegistros = (clone $consulta)
                ->getCountForPagination();

            /*
             * Se recupera un registro adicional
             * para comprobar si se supera el límite.
             */

            $registros = $consulta
                ->limit(self::LIMITE_PDF + 1)
                ->get();

            $detalleTruncado =
                $registros->count() > self::LIMITE_PDF;

            foreach (
                $registros->take(self::LIMITE_PDF)
                as $registro
            ) {

                $filas[] = $this->prepararFila(
                    $tipo,
                    $registro
                );
            }

            $detalleTruncado = $detalleTruncado
                || $totalRegistros > count($filas);
        }

        /*
         * Preparación de indicadores y agrupaciones.
         */

        $indicadores = $this->prepararIndicadores(
            $tipo,
            $reporte['indicadores'] ?? []
        );

        $grupos = $this->prepararGrupos(
            $reporte['grupos'] ?? []
        );

        $filtrosPresentados = $this->prepararFiltros(
            $filtros
        );

        $html = view('reportes.pdf', [
            'codigo' => self::CODIGOS[$tipo],

            'tipo' => $tipo,

            'titulo' => $titulo,

            'indicadores' => $indicadores,

            'grupos' => $grupos,

            'filtros' => $filtrosPresentados,

            'columnas' => array_values($columnas),

            'filas' => $filas,

            'totalRegistros' => $totalRegistros,

            'detalleTruncado' => $detalleTruncado,

            'limitePdf' => self::LIMITE_PDF,

            'nota' => self::NOTAS[$tipo],

            'fechaGeneracion' =>
                now()->format('d/m/Y H:i:s'),
        ])->render();

        /*
         * Configuración segura de Dompdf.
         *
         * No se permiten recursos remotos,
         * ejecución PHP ni JavaScript.
         */

        $opciones = new Options();

        $opciones->set(
            'defaultFont',
            'DejaVu Sans'
        );

        $opciones->set(
            'isRemoteEnabled',
            false
        );

        $opciones->set(
            'isPhpEnabled',
            false
        );

        $opciones->set(
            'isJavascriptEnabled',
            false
        );

        $opciones->set(
            'isFontSubsettingEnabled',
            true
        );

        $dompdf = new Dompdf(
            $opciones
        );

        /*
         * Los reportes con muchas columnas utilizan
         * un formato horizontal A3 para facilitar
         * su lectura.
         */

        $papel = count($columnas) > 10
            ? 'A3'
            : 'A4';

        $orientacion = $tipo === 'index'
            ? 'portrait'
            : 'landscape';

        $dompdf->setPaper(
            $papel,
            $orientacion
        );

        $dompdf->loadHtml(
            $html,
            'UTF-8'
        );

        $dompdf->render();

        /*
         * Numeración de páginas.
         */

        $canvas = $dompdf->getCanvas();

        $fuente = $dompdf
            ->getFontMetrics()
            ->getFont('DejaVu Sans');

        $canvas->page_text(
            32,
            $canvas->get_height() - 28,
            'SIGLAC | UGEL N.° 08 - Cañete | Uso institucional',
            $fuente,
            8,
            [0.35, 0.40, 0.47]
        );

        $canvas->page_text(
            $canvas->get_width() - 125,
            $canvas->get_height() - 28,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $fuente,
            8,
            [0.35, 0.40, 0.47]
        );

        return response(
            $dompdf->output(),
            200,
            [
                'Content-Type' =>
                    'application/pdf',

                'Content-Disposition' =>
                    'attachment; filename="'
                    . $nombreArchivo
                    . '"',

                'Cache-Control' =>
                    'private, no-store, max-age=0',

                'X-Content-Type-Options' =>
                    'nosniff',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARACIÓN DE FILAS DEL REPORTE
    |--------------------------------------------------------------------------
    */

    private function prepararFila(
        string $tipo,
        object $registro
    ): array {

        $fila = [];

        foreach (
            self::COLUMNAS[$tipo] as $campo => $titulo
        ) {

            $valor = $registro->{$campo} ?? null;

            if ($campo === 'ubicacion_fisica') {

                $fila[] = $this->formatearUbicacion(
                    $registro,
                    $tipo === 'ubicaciones'
                );

                continue;
            }

            if ($valor === null || $valor === '') {

                $fila[] = null;

                continue;
            }

            $fila[] = match ($campo) {

                'activo' =>
                    (bool) $valor
                        ? 'Activo'
                        : 'Inactivo',

                'tiene_digitalizacion' =>
                    (bool) $valor
                        ? 'Disponible'
                        : 'Sin digitalización activa',

                'estado' =>
                    ReporteService::ESTADOS_SOLICITUD[$valor]
                        ?? $this->humanizar($valor),

                'declara_desaprobado' =>
                    match ($valor) {
                        'si' => 'Sí declara',
                        'no' => 'No declara',
                        'no_precisa' => 'No precisa',
                        default => $this->humanizar($valor),
                    },

                'resultado',
                'estado_ocr',
                'estado_revision',
                'tipo_documento' =>
                    $this->humanizar($valor),

                'id',
                'acta_id',
                'curso_desaprobado_id',
                'anio',
                'anio_original',
                'numero_paginas',
                'tamanio_bytes' =>
                    (int) $valor,

                'tiempo_horas' =>
                    (float) $valor,

                default => $valor,
            };
        }

        return $fila;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATO DE UBICACIÓN FÍSICA
    |--------------------------------------------------------------------------
    */

    private function formatearUbicacion(
        object $registro,
        bool $soloCondicion = false
    ): string {

        if (($registro->ubicacion_id ?? null) === null) {

            return 'Sin ubicación asignada';
        }

        $activa = (bool) (
            $registro->ubicacion_activa ?? false
        );

        $condicion = $activa
            ? 'Ubicación activa'
            : 'Ubicación inactiva';

        if ($soloCondicion) {
            return $condicion;
        }

        $partes = [];

        if (!empty($registro->ambiente)) {
            $partes[] =
                'Ambiente: ' . $registro->ambiente;
        }

        if (!empty($registro->estante)) {
            $partes[] =
                'Estante: ' . $registro->estante;
        }

        if (!empty($registro->caja)) {
            $partes[] =
                'Caja: ' . $registro->caja;
        }

        $partes[] = $condicion;

        return implode(' | ', $partes);
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARACIÓN DE INDICADORES
    |--------------------------------------------------------------------------
    */

    private function prepararIndicadores(
        string $tipo,
        array $indicadores
    ): array {

        $resultado = [];

        foreach (
            $indicadores as $clave => $valor
        ) {

            $resultado[] = [

                'etiqueta' =>
                    $this->etiquetaIndicador(
                        $tipo,
                        $clave
                    ),

                'valor' =>
                    $this->formatearIndicador(
                        $clave,
                        $valor
                    ),
            ];
        }

        return $resultado;
    }

    private function etiquetaIndicador(
        string $tipo,
        string $clave
    ): string {

        if ($clave === 'total') {

            return match ($tipo) {

                'actas' => 'Total de actas',

                'solicitudes' => 'Total de solicitudes',

                default => 'Total de registros',
            };
        }

        return self::INDICADORES[$clave]
            ?? $this->humanizar($clave);
    }

    private function unidadIndicador(
        string $clave
    ): string {

        if (str_starts_with($clave, 'porcentaje_')) {
            return '%';
        }

        if (str_ends_with($clave, '_horas')) {
            return 'Horas';
        }

        if (str_ends_with($clave, '_dias')) {
            return 'Días';
        }

        if (str_ends_with($clave, '_bytes')) {
            return 'Bytes';
        }

        return 'Registros';
    }

    private function formatearIndicador(
        string $clave,
        $valor
    ): string {

        if ($valor === null) {
            return 'Sin datos';
        }

        $unidad = $this->unidadIndicador(
            $clave
        );

        return match ($unidad) {

            '%' => number_format(
                (float) $valor,
                2,
                '.',
                ''
            ) . ' %',

            'Horas' => number_format(
                (float) $valor,
                2,
                '.',
                ''
            ) . ' h',

            'Días' => number_format(
                (float) $valor,
                2,
                '.',
                ''
            ) . ' días',

            'Bytes' => number_format(
                (float) $valor / 1048576,
                2,
                '.',
                ''
            ) . ' MB',

            default => number_format(
                (int) $valor,
                0,
                '.',
                ','
            ),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARACIÓN DE AGRUPACIONES ESTADÍSTICAS
    |--------------------------------------------------------------------------
    */

    private function prepararGrupos(
        array $grupos
    ): array {

        $resultado = [];

        foreach (
            $grupos as $clave => $elementos
        ) {

            $coleccion = collect(
                $elementos
            );

            $filas = [];

            $esTiempo =
                $clave === 'tiempos_por_estado';

            foreach (
                $coleccion->take(
                    self::LIMITE_GRUPOS_PDF
                ) as $elemento
            ) {

                $filas[] = [

                    'categoria' =>
                        $this->etiquetaGrupo(
                            $clave,
                            $elemento
                        ),

                    'total' =>
                        (int) ($elemento->total ?? 0),

                    'promedio' =>
                        isset($elemento->promedio_horas)
                            ? number_format(
                                (float) $elemento->promedio_horas,
                                2,
                                '.',
                                ''
                            ) . ' h'
                            : 'Sin datos',
                ];
            }

            $resultado[] = [

                'titulo' =>
                    self::GRUPOS[$clave]
                        ?? $this->humanizar($clave),

                'filas' => $filas,

                'esTiempo' => $esTiempo,

                'totalCategorias' =>
                    $coleccion->count(),

                'truncado' =>
                    $coleccion->count()
                        > self::LIMITE_GRUPOS_PDF,
            ];
        }

        return $resultado;
    }

    /*
    |--------------------------------------------------------------------------
    | ETIQUETAS DE CATEGORÍAS
    |--------------------------------------------------------------------------
    */

    private function etiquetaGrupo(
        string $clave,
        object $elemento
    ): string {

        if ($clave === 'estantes') {

            return ($elemento->ambiente ?? 'Sin ambiente')
                . ' / '
                . ($elemento->estante ?? 'Sin estante');
        }

        if ($clave === 'cajas') {

            return ($elemento->ambiente ?? 'Sin ambiente')
                . ' / '
                . ($elemento->estante ?? 'Sin estante')
                . ' / '
                . ($elemento->caja ?? 'Sin caja');
        }

        $etiqueta = $elemento->etiqueta ?? null;

        if ($etiqueta === null || $etiqueta === '') {
            return 'Sin especificar';
        }

        if (
            in_array(
                $clave,
                [
                    'estados',
                    'solicitudes_por_estado',
                    'tiempos_por_estado',
                ],
                true
            )
        ) {

            return ReporteService::ESTADOS_SOLICITUD[$etiqueta]
                ?? $this->humanizar($etiqueta);
        }

        if (
            in_array(
                $clave,
                [
                    'resultados',
                    'estados_ocr',
                    'estados_revision',
                    'tipos_documento',
                ],
                true
            )
        ) {
            return $this->humanizar($etiqueta);
        }

        if (isset($elemento->clave)) {

            return (string) $etiqueta
                . ' (ID: '
                . $elemento->clave
                . ')';
        }

        return (string) $etiqueta;
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARACIÓN DE FILTROS APLICADOS
    |--------------------------------------------------------------------------
    */

    private function prepararFiltros(
        array $filtros
    ): array {

        $resultado = [];

        foreach (
            $filtros as $clave => $valor
        ) {

            $valorPresentado = match ($clave) {

                'estado' =>
                    ReporteService::ESTADOS_SOLICITUD[$valor]
                        ?? $this->humanizar($valor),

                'estado_registro' =>
                    match ($valor) {
                        'activo' => 'Activos',
                        'inactivo' => 'Inactivos',
                        'todos' => 'Todos los registros',
                        default => $this->humanizar($valor),
                    },

                'declara_desaprobado' =>
                    match ($valor) {
                        'si' => 'Sí declara',
                        'no' => 'No declara',
                        'no_precisa' => 'No precisa',
                        default => $this->humanizar($valor),
                    },

                'ubicacion' =>
                    match ($valor) {
                        'con_activa' => 'Con ubicación activa',
                        'sin_ubicacion' => 'Sin ubicación asignada',
                        'inactiva' => 'Con ubicación inactiva',
                        default => $this->humanizar($valor),
                    },

                'resultado',
                'tipo_documento',
                'estado_ocr',
                'estado_revision' =>
                    $this->humanizar($valor),

                default => (string) $valor,
            };

            $resultado[] = [

                'etiqueta' =>
                    self::FILTROS[$clave]
                        ?? $this->humanizar($clave),

                'valor' => $valorPresentado,
            ];
        }

        return $resultado;
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATO DE ETIQUETAS
    |--------------------------------------------------------------------------
    */

    private function humanizar(
        $valor
    ): string {

        if ($valor === null || $valor === '') {
            return 'Sin especificar';
        }

        return mb_convert_case(
            str_replace(
                '_',
                ' ',
                (string) $valor
            ),
            MB_CASE_TITLE,
            'UTF-8'
        );
    }
}