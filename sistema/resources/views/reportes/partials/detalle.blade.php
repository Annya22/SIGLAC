@php
    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE REPORTES ESPECIALIZADOS
    |--------------------------------------------------------------------------
    */

    $configuraciones = [

        'actas' => [
            'codigo' => 'R02',
            'descripcion' => 'Consulta y analiza las actas históricas registradas según su clasificación académica y documental.',

            'nota' => 'Los indicadores consideran los filtros aplicados. El año corresponde al periodo académico del acta.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'grado_id',
                'tipo_acta_id',
                'anio_desde',
                'anio_hasta',
                'estado_registro',
                'ubicacion_id',
                'ubicacion',
            ],

            'indicadores' => [
                'total' => ['Total de actas', 'numero'],
                'activas' => ['Actas activas', 'numero'],
                'inactivas' => ['Actas inactivas', 'numero'],
                'con_ubicacion_activa' => ['Con ubicación activa', 'numero'],
                'sin_ubicacion' => ['Sin ubicación asignada', 'numero'],
                'ubicacion_inactiva' => ['Con ubicación inactiva', 'numero'],
                'con_digitalizacion' => ['Con digitalización activa', 'numero'],
            ],

            'grupos' => [
                'instituciones' => 'Actas por institución educativa',
                'niveles' => 'Actas por nivel educativo',
                'grados' => 'Actas por grado',
                'tipos_acta' => 'Actas por tipo documental',
                'anios' => 'Actas por año académico',
            ],

            'columnas' => [
                'id' => ['ID', 'numero'],
                'numero_acta' => ['N.° de acta', 'texto'],
                'institucion' => ['Institución educativa', 'texto'],
                'nivel' => ['Nivel', 'texto'],
                'grado' => ['Grado', 'texto'],
                'tipo_acta' => ['Tipo de acta', 'texto'],
                'anio' => ['Año', 'texto'],
                'seccion' => ['Sección', 'texto'],
                'fecha_acta' => ['Fecha del acta', 'fecha'],
                'ubicacion_fisica' => ['Ubicación física', 'ubicacion'],
                'tiene_digitalizacion' => ['Digitalización', 'digitalizacion'],
                'activo' => ['Estado', 'activo'],
            ],
        ],

        'subsanaciones' => [
            'codigo' => 'R03',
            'descripcion' => 'Analiza los cursos desaprobados, las subsanaciones registradas y sus resultados académicos.',

            'nota' => 'Los filtros académicos corresponden al acta original. Los indicadores de cobertura de cursos consideran cursos y subsanaciones activos, independientemente de los filtros particulares de fecha, resultado y estado de la subsanación. Tener una subsanación registrada no significa necesariamente haber aprobado el curso.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'grado_id',
                'tipo_acta_id',
                'anio_desde',
                'anio_hasta',
                'asignatura_id',
                'resultado',
                'fecha_desde',
                'fecha_hasta',
                'estado_registro',
            ],

            'indicadores' => [
                'cursos_desaprobados' => ['Cursos desaprobados activos', 'numero'],
                'cursos_con_subsanacion' => ['Cursos con subsanación activa', 'numero'],
                'cursos_sin_subsanacion' => ['Cursos sin subsanación activa', 'numero'],
                'total_subsanaciones' => ['Total de subsanaciones', 'numero'],
                'subsanaciones_activas' => ['Subsanaciones activas', 'numero'],
                'subsanaciones_inactivas' => ['Subsanaciones inactivas', 'numero'],
                'porcentaje_cursos_con_subsanacion' => ['Cobertura de subsanaciones', 'porcentaje'],
            ],

            'grupos' => [
                'resultados' => 'Subsanaciones por resultado',
                'asignaturas' => 'Subsanaciones por asignatura',
                'instituciones' => 'Subsanaciones por institución',
                'anios_subsanacion' => 'Subsanaciones por año',
            ],

            'columnas' => [
                'id' => ['ID', 'numero'],
                'curso_desaprobado_id' => ['ID curso desaprobado', 'numero'],
                'institucion' => ['Institución educativa', 'texto'],
                'nivel' => ['Nivel', 'texto'],
                'grado' => ['Grado', 'texto'],
                'asignatura' => ['Asignatura', 'texto'],
                'acta_original' => ['Acta original', 'texto'],
                'anio_original' => ['Año original', 'texto'],
                'acta_subsanacion' => ['Acta de subsanación', 'texto'],
                'fecha_subsanacion' => ['Fecha de subsanación', 'fecha'],
                'resultado' => ['Resultado', 'resultado'],
                'calificacion' => ['Calificación', 'texto'],
                'activo' => ['Estado', 'activo'],
            ],
        ],

        'solicitudes' => [
            'codigo' => 'R04',
            'descripcion' => 'Consulta el comportamiento de las solicitudes de búsqueda documental y sus estados de atención.',

            'nota' => 'Los filtros de fecha corresponden al ingreso de la solicitud. Los estados representan su situación actual. Los vínculos activos se contabilizan como relaciones documentales, no como documentos únicos.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'estado',
                'declara_desaprobado',
                'fecha_desde',
                'fecha_hasta',
            ],

            'indicadores' => [
                'total' => ['Total de solicitudes', 'numero'],
                'en_busqueda' => ['En búsqueda', 'numero'],
                'observadas' => ['Observadas', 'numero'],
                'atendidas' => ['Atendidas', 'numero'],
                'no_localizadas' => ['No localizadas', 'numero'],
                'abiertas' => ['Solicitudes abiertas', 'numero'],
                'cerradas' => ['Solicitudes cerradas', 'numero'],
                'otros_estados' => ['Otros estados', 'numero'],
                'vinculos_actas' => ['Vínculos activos de actas', 'numero'],
                'vinculos_subsanaciones' => ['Vínculos activos de subsanaciones', 'numero'],
                'porcentaje_cierre' => ['Porcentaje de cierre', 'porcentaje'],
                'porcentaje_atencion' => ['Atendidas entre las cerradas', 'porcentaje'],
            ],

            'grupos' => [
                'estados' => 'Solicitudes por estado',
                'instituciones' => 'Solicitudes por institución',
                'niveles' => 'Solicitudes por nivel educativo',
                'meses' => 'Solicitudes por mes de ingreso',
            ],

            'columnas' => [
                'codigo' => ['Código de solicitud', 'texto'],
                'institucion' => ['Institución identificada', 'texto'],
                'nivel' => ['Nivel identificado', 'texto'],
                'fecha_ingreso' => ['Fecha de ingreso', 'fecha_hora'],
                'fecha_cierre' => ['Fecha de cierre', 'fecha_hora'],
                'declara_desaprobado' => ['Declara desaprobados', 'declaracion'],
                'estado' => ['Estado', 'estado_solicitud'],
            ],
        ],

        'tiempos' => [
            'codigo' => 'R05',
            'descripcion' => 'Evalúa los tiempos transcurridos hasta el cierre de solicitudes y la antigüedad de las solicitudes abiertas.',

            'nota' => 'Los filtros de fecha corresponden al ingreso original de la solicitud. Los tiempos representan horas calendario transcurridas hasta el cierre vigente, incluyendo periodos anteriores a una reapertura. No representan horas efectivas de trabajo ni tiempos de localización física. La tabla incluye únicamente solicitudes cerradas con fechas válidas.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'estado',
                'declara_desaprobado',
                'fecha_desde',
                'fecha_hasta',
            ],

            'indicadores' => [
                'solicitudes_cerradas' => ['Solicitudes cerradas', 'numero'],
                'solicitudes_validas' => ['Cierres con fechas válidas', 'numero'],
                'cierres_con_fechas_invalidas' => ['Cierres sin fechas válidas', 'numero'],
                'solicitudes_abiertas' => ['Solicitudes abiertas', 'numero'],
                'solicitudes_reabiertas' => ['Solicitudes reabiertas', 'numero'],
                'promedio_horas' => ['Tiempo promedio de cierre', 'horas'],
                'minimo_horas' => ['Tiempo mínimo de cierre', 'horas'],
                'maximo_horas' => ['Tiempo máximo de cierre', 'horas'],
                'antiguedad_promedio_dias' => ['Antigüedad promedio de abiertas', 'dias'],
            ],

            'grupos' => [
                'tiempos_por_estado' => 'Tiempo promedio de cierre por estado',
            ],

            'columnas' => [
                'codigo' => ['Código de solicitud', 'texto'],
                'institucion' => ['Institución identificada', 'texto'],
                'nivel' => ['Nivel identificado', 'texto'],
                'fecha_ingreso' => ['Fecha de ingreso', 'fecha_hora'],
                'fecha_cierre' => ['Fecha de cierre', 'fecha_hora'],
                'estado' => ['Estado', 'estado_solicitud'],
                'tiempo_horas' => ['Tiempo transcurrido', 'horas'],
            ],
        ],

        'ubicaciones' => [
            'codigo' => 'R06',
            'descripcion' => 'Consulta la distribución de las actas históricas por ambiente, estante y caja.',

            'nota' => 'El reporte considera únicamente actas activas. La existencia de una ubicación registrada no garantiza que el documento haya sido verificado físicamente. La cobertura se calcula sobre el conjunto de actas seleccionado mediante los filtros.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'grado_id',
                'tipo_acta_id',
                'anio_desde',
                'anio_hasta',
                'ubicacion_id',
                'ambiente',
                'estante',
                'caja',
                'ubicacion',
            ],

            'indicadores' => [
                'total_actas' => ['Total de actas activas', 'numero'],
                'con_ubicacion_activa' => ['Con ubicación activa', 'numero'],
                'sin_ubicacion' => ['Sin ubicación asignada', 'numero'],
                'ubicacion_inactiva' => ['Con ubicación inactiva', 'numero'],
                'porcentaje_ubicacion' => ['Cobertura de ubicación física', 'porcentaje'],
            ],

            'grupos' => [
                'ambientes' => 'Actas por ambiente',
                'estantes' => 'Actas por ambiente y estante',
                'cajas' => 'Actas por ambiente, estante y caja',
            ],

            'columnas' => [
                'id' => ['ID', 'numero'],
                'numero_acta' => ['N.° de acta', 'texto'],
                'institucion' => ['Institución educativa', 'texto'],
                'nivel' => ['Nivel', 'texto'],
                'grado' => ['Grado', 'texto'],
                'tipo_acta' => ['Tipo de acta', 'texto'],
                'anio' => ['Año académico', 'texto'],
                'ambiente' => ['Ambiente', 'texto'],
                'estante' => ['Estante', 'texto'],
                'caja' => ['Caja', 'texto'],
                'ubicacion_fisica' => ['Condición de ubicación', 'condicion_ubicacion'],
            ],
        ],

        'digitalizaciones' => [
            'codigo' => 'R07',
            'descripcion' => 'Consulta la cobertura de digitalización documental, los archivos registrados y sus estados de procesamiento y revisión.',

            'nota' => 'La cobertura se calcula sobre actas activas y archivos digitales activos asociados. Los filtros académicos afectan a la cobertura; los filtros de fecha de carga, tipo documental, estado del archivo, OCR y revisión afectan únicamente a los indicadores de archivos. Una digitalización registrada no implica que el OCR haya sido completado.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'grado_id',
                'tipo_acta_id',
                'anio_desde',
                'anio_hasta',
                'tipo_documento',
                'estado_ocr',
                'estado_revision',
                'fecha_desde',
                'fecha_hasta',
                'estado_registro',
            ],

            'indicadores' => [
                'total_archivos' => ['Total de archivos', 'numero'],
                'archivos_activos' => ['Archivos activos', 'numero'],
                'archivos_inactivos' => ['Archivos inactivos', 'numero'],
                'archivos_asociados' => ['Archivos asociados a actas', 'numero'],
                'archivos_sin_asociacion' => ['Archivos sin asociación', 'numero'],
                'archivos_con_acta_inactiva' => ['Archivos con acta inactiva', 'numero'],
                'total_actas_activas' => ['Total de actas activas', 'numero'],
                'actas_digitalizadas' => ['Actas con digitalización activa', 'numero'],
                'actas_no_digitalizadas' => ['Actas sin digitalización activa', 'numero'],
                'porcentaje_digitalizacion' => ['Cobertura de digitalización', 'porcentaje'],
                'almacenamiento_bytes' => ['Tamaño acumulado registrado', 'bytes'],
            ],

            'grupos' => [
                'estados_ocr' => 'Archivos por estado OCR',
                'estados_revision' => 'Archivos por estado de revisión',
                'tipos_documento' => 'Archivos por tipo documental',
                'formatos' => 'Archivos por formato',
                'meses_carga' => 'Archivos por mes de carga',
            ],

            'columnas' => [
                'id' => ['ID archivo', 'numero'],
                'acta_id' => ['ID acta asociada', 'numero'],
                'numero_acta' => ['N.° de acta', 'texto'],
                'institucion' => ['Institución educativa', 'texto'],
                'nivel' => ['Nivel', 'texto'],
                'anio' => ['Año académico', 'texto'],
                'tipo_documento' => ['Tipo documental', 'resultado'],
                'mime_type' => ['Formato', 'texto'],
                'tamanio_bytes' => ['Tamaño', 'bytes'],
                'numero_paginas' => ['Páginas', 'numero'],
                'estado_ocr' => ['Estado OCR', 'resultado'],
                'estado_revision' => ['Estado de revisión', 'resultado'],
                'created_at' => ['Fecha de carga', 'fecha_hora'],
                'activo' => ['Estado', 'activo'],
            ],
        ],

        'certificados' => [
            'codigo' => 'R08',
            'descripcion' => 'Consulta y analiza los certificados históricos registrados, sus períodos académicos, ubicación física, digitalización y vinculación documental y administrativa.',

            'nota' => 'Los indicadores consideran los certificados seleccionados mediante los filtros aplicados. Los años corresponden a períodos académicos activos y las fechas corresponden a la emisión del certificado. La cobertura documental considera las relaciones activas registradas en SIGLAC. La existencia de una ubicación o digitalización no garantiza por sí sola la verificación física del documento ni su validez académica.',

            'filtros' => [
                'institucion_educativa_id',
                'nivel_id',
                'grado_id',
                'anio_desde',
                'anio_hasta',
                'fecha_desde',
                'fecha_hasta',
                'estado_registro',
                'ubicacion_id',
                'ubicacion',
            ],

            'indicadores' => [
                'total' => ['Total de certificados', 'numero'],
                'activos' => ['Certificados activos', 'numero'],
                'inactivos' => ['Certificados inactivos', 'numero'],
                'con_ubicacion_activa' => ['Con ubicación activa', 'numero'],
                'sin_ubicacion' => ['Sin ubicación asignada', 'numero'],
                'ubicacion_inactiva' => ['Con ubicación inactiva', 'numero'],
                'porcentaje_ubicacion' => ['Cobertura de ubicación física', 'porcentaje'],
                'digitalizados' => ['Con digitalización activa', 'numero'],
                'no_digitalizados' => ['Sin digitalización activa', 'numero'],
                'sin_archivo_digital' => ['Sin archivo digital asociado', 'numero'],
                'archivo_digital_inactivo' => ['Con archivo digital inactivo', 'numero'],
                'digitalizaciones_validadas' => ['Con digitalización validada', 'numero'],
                'porcentaje_digitalizacion' => ['Cobertura de digitalización', 'porcentaje'],
                'con_periodos' => ['Con períodos académicos activos', 'numero'],
                'sin_periodos' => ['Sin períodos académicos activos', 'numero'],
                'porcentaje_periodos' => ['Cobertura de períodos académicos', 'porcentaje'],
                'con_actas' => ['Con actas activas vinculadas', 'numero'],
                'sin_actas' => ['Sin actas activas vinculadas', 'numero'],
                'porcentaje_actas' => ['Cobertura de vinculación con actas', 'porcentaje'],
                'con_solicitudes' => ['Con vínculos activos a solicitudes', 'numero'],
                'sin_solicitudes' => ['Sin vínculos activos a solicitudes', 'numero'],
                'vinculos_solicitudes' => ['Total de vínculos activos a solicitudes', 'numero'],
                'porcentaje_solicitudes' => ['Cobertura de vinculación con solicitudes', 'porcentaje'],
            ],

            'grupos' => [
                'instituciones' => 'Certificados por institución educativa',
                'niveles' => 'Certificados por nivel educativo',
                'anios_emision' => 'Certificados por año de emisión',
                'estados_ocr' => 'Certificados por estado OCR',
                'estados_revision' => 'Certificados por estado de revisión documental',
            ],

            'columnas' => [
                'id' => ['ID certificado', 'numero'],
                'numero_serie' => ['N.° de serie', 'texto'],
                'institucion' => ['Institución educativa', 'texto'],
                'nivel' => ['Nivel educativo', 'texto'],
                'fecha_emision' => ['Fecha de emisión', 'fecha'],
                'total_periodos' => ['Períodos académicos', 'numero'],
                'total_actas' => ['Actas vinculadas', 'numero'],
                'total_solicitudes' => ['Solicitudes vinculadas', 'numero'],
                'ubicacion_fisica' => ['Ubicación física', 'ubicacion'],
                'digitalizacion_id' => ['ID archivo digital', 'numero'],
                'digitalizacion_activa' => ['Digitalización', 'digitalizacion_certificado'],
                'estado_ocr' => ['Estado OCR', 'resultado'],
                'estado_revision' => ['Estado de revisión', 'resultado'],
                'activo' => ['Estado del certificado', 'activo'],
            ],
        ],
    ];

    $configuracion = $configuraciones[$tipoReporte];

    $rutaActual = 'reportes.' . $tipoReporte;

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE FILTROS
    |--------------------------------------------------------------------------
    */

    $definicionesFiltros = [

        'institucion_educativa_id' => [
            'label' => 'Institución educativa',
            'tipo' => 'select',
            'catalogo' => 'instituciones',
            'modo' => 'objeto',
        ],

        'nivel_id' => [
            'label' => 'Nivel educativo',
            'tipo' => 'select',
            'catalogo' => 'niveles',
            'modo' => 'objeto',
        ],

        'grado_id' => [
            'label' => 'Grado académico',
            'tipo' => 'select',
            'catalogo' => 'grados',
            'modo' => 'objeto',
        ],

        'tipo_acta_id' => [
            'label' => 'Tipo de acta',
            'tipo' => 'select',
            'catalogo' => 'tipos_acta',
            'modo' => 'objeto',
        ],

        'anio_desde' => [
            'label' => 'Año académico inicial',
            'tipo' => 'number',
        ],

        'anio_hasta' => [
            'label' => 'Año académico final',
            'tipo' => 'number',
        ],

        'asignatura_id' => [
            'label' => 'Asignatura',
            'tipo' => 'select',
            'catalogo' => 'asignaturas',
            'modo' => 'objeto',
        ],

        'resultado' => [
            'label' => 'Resultado académico',
            'tipo' => 'select',
            'catalogo' => 'resultados',
            'modo' => 'valor',
        ],

        'estado_registro' => [
            'label' => 'Estado del registro',
            'tipo' => 'select',
            'catalogo' => 'estados_registro',
            'modo' => 'asociativo',
        ],

        'ubicacion_id' => [
            'label' => 'Ubicación física',
            'tipo' => 'select',
            'catalogo' => 'ubicaciones',
            'modo' => 'ubicacion',
        ],

        'ubicacion' => [
            'label' => 'Condición de ubicación',
            'tipo' => 'select',
            'catalogo' => 'condiciones_ubicacion',
            'modo' => 'asociativo',
        ],

        'ambiente' => [
            'label' => 'Ambiente',
            'tipo' => 'select',
            'catalogo' => 'ambientes',
            'modo' => 'valor',
        ],

        'estante' => [
            'label' => 'Estante',
            'tipo' => 'select',
            'catalogo' => 'estantes',
            'modo' => 'valor',
        ],

        'caja' => [
            'label' => 'Caja',
            'tipo' => 'select',
            'catalogo' => 'cajas',
            'modo' => 'valor',
        ],

        'estado' => [
            'label' => 'Estado de solicitud',
            'tipo' => 'select',
            'catalogo' => 'estados',
            'modo' => 'asociativo',
        ],

        'declara_desaprobado' => [
            'label' => 'Declaración de desaprobados',
            'tipo' => 'select',
            'catalogo' => 'declaraciones',
            'modo' => 'asociativo',
        ],

        'tipo_documento' => [
            'label' => 'Tipo de documento digital',
            'tipo' => 'select',
            'catalogo' => 'tipos_documento',
            'modo' => 'valor',
        ],

        'estado_ocr' => [
            'label' => 'Estado OCR',
            'tipo' => 'select',
            'catalogo' => 'estados_ocr',
            'modo' => 'valor',
        ],

        'estado_revision' => [
            'label' => 'Estado de revisión',
            'tipo' => 'select',
            'catalogo' => 'estados_revision',
            'modo' => 'valor',
        ],

        'fecha_desde' => [
            'label' => $tipoReporte === 'certificados'
                ? 'Fecha de emisión inicial'
                : 'Fecha inicial',
            'tipo' => 'date',
        ],

        'fecha_hasta' => [
            'label' => $tipoReporte === 'certificados'
                ? 'Fecha de emisión final'
                : 'Fecha final',
            'tipo' => 'date',
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | FUNCIONES DE PRESENTACIÓN
    |--------------------------------------------------------------------------
    */

    $humanizar = static function ($valor): string {
        if ($valor === null || $valor === '') {
            return 'Sin especificar';
        }

        return mb_convert_case(
            str_replace('_', ' ', (string) $valor),
            MB_CASE_TITLE,
            'UTF-8'
        );
    };

    $formatear = static function ($valor, string $tipo = 'texto') use ($humanizar): string {

        if ($valor === null || $valor === '') {
            return 'Sin datos';
        }

        return match ($tipo) {

            'numero' => number_format(
                (int) $valor,
                0,
                '.',
                ','
            ),

            'porcentaje' => number_format(
                (float) $valor,
                2,
                '.',
                ''
            ) . ' %',

            'horas' => number_format(
                (float) $valor,
                2,
                '.',
                ''
            ) . ' h',

            'dias' => number_format(
                (float) $valor,
                2,
                '.',
                ''
            ) . ' días',

            'bytes' => (float) $valor >= 1073741824
                ? number_format(
                    (float) $valor / 1073741824,
                    2,
                    '.',
                    ''
                ) . ' GB'
                : number_format(
                    (float) $valor / 1048576,
                    2,
                    '.',
                    ''
                ) . ' MB',

            'fecha' => \Illuminate\Support\Carbon::parse(
                $valor
            )->format('d/m/Y'),

            'fecha_hora' => \Illuminate\Support\Carbon::parse(
                $valor
            )->format('d/m/Y H:i'),

            'activo' => (bool) $valor
                ? 'Activo'
                : 'Inactivo',

            'digitalizacion' => (bool) $valor
                ? 'Disponible'
                : 'Sin digitalización activa',

            'resultado' => $humanizar($valor),

            default => (string) $valor,
        };
    };

    $nivelesCatalogo = collect(
        $catalogos['niveles'] ?? []
    )->keyBy('id');

    $etiquetaUbicacion = static function ($registro): string {

        $partes = [];

        if (!empty($registro->ambiente)) {
            $partes[] = 'Ambiente: ' . $registro->ambiente;
        }

        if (!empty($registro->estante)) {
            $partes[] = 'Estante: ' . $registro->estante;
        }

        if (!empty($registro->caja)) {
            $partes[] = 'Caja: ' . $registro->caja;
        }

        return count($partes) > 0
            ? implode(' | ', $partes)
            : 'Sin detalle registrado';
    };

    $obtenerOpciones = static function (
        string $campo,
        array $definicion
    ) use (
        $catalogos,
        $nivelesCatalogo,
        $etiquetaUbicacion,
        $humanizar
    ): array {

        $opciones = [];

        $datos = $catalogos[
            $definicion['catalogo']
        ] ?? [];

        foreach ($datos as $clave => $elemento) {

            $modo = $definicion['modo'];

            if ($modo === 'objeto') {

                $valor = $elemento->id;

                $texto = $elemento->nombre;

                if ($campo === 'grado_id') {

                    $nivel = $nivelesCatalogo->get(
                        $elemento->nivel_id
                    );

                    if ($nivel) {
                        $texto = $nivel->nombre . ' - ' . $texto;
                    }
                }

                if (
                    $campo === 'institucion_educativa_id'
                    && !empty($elemento->codigo_modular)
                ) {
                    $texto = $elemento->codigo_modular
                        . ' - '
                        . $texto;
                }

                if (
                    isset($elemento->activo)
                    && !(bool) $elemento->activo
                ) {
                    $texto .= ' (Inactivo)';
                }

            } elseif ($modo === 'ubicacion') {

                $valor = $elemento->id;

                $texto = $etiquetaUbicacion($elemento);

                if (!(bool) $elemento->activo) {
                    $texto .= ' (Inactiva)';
                }

            } elseif ($modo === 'asociativo') {

                $valor = $clave;

                $texto = $elemento;

            } else {

                $valor = $elemento;

                $texto = in_array(
                    $campo,
                    [
                        'resultado',
                        'tipo_documento',
                        'estado_ocr',
                        'estado_revision',
                    ],
                    true
                )
                    ? $humanizar($elemento)
                    : (string) $elemento;
            }

            $opciones[] = [
                'valor' => $valor,
                'texto' => $texto,
            ];
        }

        return $opciones;
    };

    $estadoSolicitud = static function ($valor) use (
        $estadosSolicitud,
        $humanizar
    ): string {

        return $estadosSolicitud[$valor]
            ?? $humanizar($valor);
    };

    $claseEstado = static function ($valor): string {

        $normalizado = mb_strtolower(
            trim((string) $valor)
        );

        return match ($normalizado) {

            'atendida',
            'aprobado',
            'aprobada',
            'activo',
            'validado',
            'validada',
            'completado',
            'procesado' => 'verde',

            'en_busqueda' => 'azul',

            'observada',
            'pendiente' => 'naranja',

            'no_localizada',
            'desaprobado',
            'desaprobada',
            'rechazado',
            'error' => 'rojo',

            default => 'gris',
        };
    };

    /*
    |--------------------------------------------------------------------------
    | NAVEGACIÓN ENTRE REPORTES
    |--------------------------------------------------------------------------
    */

    $navegacion = [
        'reportes.index' => 'Resumen general',
        'reportes.actas' => 'Actas históricas',
        'reportes.subsanaciones' => 'Subsanaciones',
        'reportes.solicitudes' => 'Solicitudes',
        'reportes.tiempos' => 'Tiempos de atención',
        'reportes.ubicaciones' => 'Ubicación física',
        'reportes.digitalizaciones' => 'Digitalización',
    ];

    if (
        ($puedeConsultarCertificados ?? false)
        && \Illuminate\Support\Facades\Route::has('reportes.certificados')
    ) {
        $navegacion['reportes.certificados'] =
            'Certificados históricos';
    }

    $colores = [
        'azul',
        'verde',
        'violeta',
        'naranja',
    ];
@endphp
<style>
    .rep-detalle {
        --rep-primary: #17365d;
        --rep-dark: #112b4c;
        --rep-text: #26364a;
        --rep-muted: #64748b;
        --rep-border: #e2e8f0;
        width: 100%;
        min-width: 0;
        color: var(--rep-text);
    }

    .rep-detalle *,
    .rep-detalle *::before,
    .rep-detalle *::after {
        box-sizing: border-box;
    }

    .rep-detalle .rd-header {
        background: linear-gradient(
            125deg,
            #17365d,
            #315d88
        );
        border-radius: 15px;
        color: #fff;
        padding: 27px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 18px;
    }

    .rep-detalle .rd-header-content {
        flex: 1;
        min-width: 220px;
    }

    .rep-detalle .rd-header h1 {
        color: #fff;
        font-size: 26px;
        line-height: 1.3;
        font-weight: 750;
        margin: 9px 0;
    }

    .rep-detalle .rd-header p {
        color: #e0ebf7;
        font-size: 13px;
        line-height: 1.65;
        margin: 0;
    }

    .rep-detalle .rd-eyebrow {
        display: inline-block;
        font-size: 11px;
        font-weight: 750;
        letter-spacing: .7px;
        background: rgba(255, 255, 255, .15);
        padding: 6px 10px;
        border-radius: 6px;
    }

    .rep-detalle .rd-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 22px;
    }

    .rep-detalle .rd-nav a {
        padding: 9px 12px;
        border: 1px solid var(--rep-border);
        border-radius: 7px;
        background: #fff;
        color: var(--rep-primary);
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .rep-detalle .rd-nav a:hover {
        border-color: #9db4d0;
        background: #eff6ff;
    }

    .rep-detalle .rd-nav a.actual {
        background: var(--rep-primary);
        border-color: var(--rep-primary);
        color: #fff;
    }

    .rep-detalle .rd-section {
        margin-bottom: 23px;
    }

    .rep-detalle .rd-card {
        min-width: 0;
        border: 1px solid var(--rep-border);
        border-radius: 12px;
        padding: 20px;
        background: #fff;
        box-shadow: 0 3px 11px rgba(15, 23, 42, .035);
    }

    .rep-detalle .rd-title {
        color: var(--rep-primary);
        font-size: 17px;
        font-weight: 750;
        margin: 0 0 8px;
    }

    .rep-detalle .rd-subtitle {
        color: var(--rep-muted);
        font-size: 12px;
        line-height: 1.65;
        margin: 0 0 17px;
    }

    .rep-detalle .rd-filter-grid {
        display: grid;
        grid-template-columns: repeat(
            4,
            minmax(0, 1fr)
        );
        gap: 14px;
    }

    .rep-detalle .rd-field {
        min-width: 0;
    }

    .rep-detalle .rd-field label {
        display: block;
        color: var(--rep-text);
        font-size: 12px;
        font-weight: 650;
        margin-bottom: 7px;
    }

    .rep-detalle .rd-field select,
    .rep-detalle .rd-field input {
        width: 100%;
        min-width: 0;
        min-height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #fff;
        padding: 9px 10px;
        color: var(--rep-text);
        font-size: 13px;
    }

    .rep-detalle .rd-field select:focus,
    .rep-detalle .rd-field input:focus {
        outline: 2px solid #93c5fd;
        outline-offset: 1px;
        border-color: #2563eb;
    }

    .rep-detalle .rd-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 9px;
        margin-top: 17px;
    }

    .rep-detalle .rd-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        min-height: 39px;
        padding: 9px 15px;
        border: 1px solid var(--rep-primary);
        border-radius: 7px;
        background: var(--rep-primary);
        color: #fff;
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        cursor: pointer;
    }

    .rep-detalle .rd-btn:hover {
        background: var(--rep-dark);
        color: #fff;
        text-decoration: none;
    }

    .rep-detalle .rd-btn-secondary {
        background: #fff;
        color: var(--rep-primary);
        border-color: #cbd5e1;
    }

    .rep-detalle .rd-btn-secondary:hover {
        background: #eff6ff;
        color: var(--rep-primary);
    }

    .rep-detalle .rd-btn-light {
        background: #fff;
        border-color: #fff;
        color: var(--rep-primary);
    }

    .rep-detalle .rd-btn-light:hover {
        background: #eaf2ff;
        color: var(--rep-primary);
    }

    .rep-detalle a:focus-visible,
    .rep-detalle button:focus-visible {
        outline: 3px solid #60a5fa;
        outline-offset: 3px;
    }

    .rep-detalle .rd-error {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        border-radius: 8px;
        color: #9f1239;
        font-size: 13px;
        padding: 14px;
        margin-bottom: 15px;
    }

    .rep-detalle .rd-error ul {
        margin: 8px 0 0;
        padding-left: 20px;
    }

    .rep-detalle .rd-error-field {
        display: block;
        margin-top: 5px;
        color: #b42318;
        font-size: 11px;
    }

    .rep-detalle .rd-metrics {
        display: grid;
        grid-template-columns: repeat(
            4,
            minmax(0, 1fr)
        );
        gap: 14px;
    }

    .rep-detalle .rd-metric {
        border-left: 4px solid #2563eb;
    }

    .rep-detalle .rd-metric.verde {
        border-left-color: #16a34a;
    }

    .rep-detalle .rd-metric.violeta {
        border-left-color: #7c3aed;
    }

    .rep-detalle .rd-metric.naranja {
        border-left-color: #d97706;
    }

    .rep-detalle .rd-metric-label {
        color: var(--rep-muted);
        font-size: 12px;
        font-weight: 650;
        margin: 0 0 10px;
        line-height: 1.5;
    }

    .rep-detalle .rd-metric-value {
        color: var(--rep-primary);
        font-size: 25px;
        font-weight: 800;
        overflow-wrap: anywhere;
        line-height: 1.3;
        font-variant-numeric: tabular-nums;
    }

    .rep-detalle .rd-metric-value.sin-datos {
        font-size: 18px;
        color: var(--rep-muted);
    }

    .rep-detalle .rd-charts {
        display: grid;
        grid-template-columns: repeat(
            2,
            minmax(0, 1fr)
        );
        gap: 16px;
    }

    .rep-detalle .rd-chart-items {
        display: flex;
        flex-direction: column;
        gap: 14px;
        max-height: 340px;
        overflow: auto;
        padding: 4px;
    }

    .rep-detalle .rd-chart-label {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 12px;
        line-height: 1.5;
        margin-bottom: 6px;
    }

    .rep-detalle .rd-chart-label span:first-child {
        overflow-wrap: anywhere;
    }

    .rep-detalle .rd-chart-label strong {
        color: var(--rep-primary);
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }

    .rep-detalle .rd-track {
        width: 100%;
        height: 9px;
        border-radius: 12px;
        background: #edf2f7;
        overflow: hidden;
    }

    .rep-detalle .rd-bar {
        display: block;
        height: 100%;
        background: #2563eb;
        border-radius: 12px;
    }

    .rep-detalle .rd-bar.verde {
        background: #16a34a;
    }

    .rep-detalle .rd-bar.violeta {
        background: #7c3aed;
    }

    .rep-detalle .rd-bar.naranja {
        background: #d97706;
    }

    .rep-detalle .rd-empty {
        text-align: center;
        color: var(--rep-muted);
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        padding: 23px 14px;
        background: #f8fafc;
        font-size: 13px;
        line-height: 1.65;
    }

    .rep-detalle .rd-empty strong {
        display: block;
        margin-bottom: 5px;
        color: var(--rep-primary);
    }

    .rep-detalle .rd-table-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 15px;
    }

    .rep-detalle .rd-table-wrapper {
        width: 100%;
        overflow-x: auto;
        border: 1px solid var(--rep-border);
        border-radius: 8px;
    }

    .rep-detalle .rd-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 900px;
        font-size: 12px;
    }

    .rep-detalle .rd-table th {
        color: #fff;
        background: var(--rep-primary);
        font-weight: 650;
        text-align: left;
        padding: 12px 13px;
        white-space: nowrap;
        vertical-align: middle;
    }

    .rep-detalle .rd-table td {
        padding: 12px 13px;
        border-bottom: 1px solid #e8eef5;
        vertical-align: middle;
        line-height: 1.5;
        min-width: 85px;
        max-width: 270px;
        overflow-wrap: anywhere;
    }

    .rep-detalle .rd-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }

    .rep-detalle .rd-table tbody tr:hover {
        background: #eff6ff;
    }

    .rep-detalle .rd-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .rep-detalle .rd-badge {
        display: inline-block;
        border-radius: 5px;
        padding: 5px 8px;
        font-size: 11px;
        line-height: 1.4;
        font-weight: 650;
    }

    .rep-detalle .rd-badge.verde {
        background: #e7f8ef;
        color: #027a48;
    }

    .rep-detalle .rd-badge.rojo {
        background: #fff1f2;
        color: #b42318;
    }

    .rep-detalle .rd-badge.azul {
        background: #eaf2ff;
        color: #175cd3;
    }

    .rep-detalle .rd-badge.naranja {
        background: #fff4e5;
        color: #b54708;
    }

    .rep-detalle .rd-badge.gris {
        background: #f1f5f9;
        color: #475569;
    }

    .rep-detalle .rd-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 17px;
    }

    .rep-detalle .rd-pagination-info {
        color: var(--rep-muted);
        font-size: 12px;
    }

    .rep-detalle .rd-pagination-links {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .rep-detalle .rd-disabled {
        opacity: .5;
        cursor: default;
    }

    .rep-detalle .rd-page-number {
        font-size: 12px;
        color: var(--rep-primary);
        font-weight: 650;
        padding: 0 5px;
    }

    .rep-detalle .rd-note {
        background: #eff6ff;
        border: 1px solid #cfe0f4;
        border-left: 4px solid #2563eb;
        color: #234b77;
        border-radius: 8px;
        padding: 15px 17px;
        font-size: 12px;
        line-height: 1.75;
        margin-bottom: 23px;
    }

    .rep-detalle .rd-note strong {
        display: block;
        margin-bottom: 4px;
    }

    .rep-detalle .rd-footer {
        color: var(--rep-muted);
        text-align: center;
        border-top: 1px solid var(--rep-border);
        padding: 17px 0 7px;
        font-size: 11px;
        line-height: 1.7;
    }

    @media (max-width: 1150px) {
        .rep-detalle .rd-filter-grid,
        .rep-detalle .rd-metrics {
            grid-template-columns: repeat(
                2,
                minmax(0, 1fr)
            );
        }
    }

    @media (max-width: 650px) {
        .rep-detalle .rd-filter-grid,
        .rep-detalle .rd-metrics,
        .rep-detalle .rd-charts {
            grid-template-columns: minmax(0, 1fr);
        }

        .rep-detalle .rd-header {
            padding: 20px;
        }

        .rep-detalle .rd-header h1 {
            font-size: 22px;
        }

        .rep-detalle .rd-card {
            padding: 15px;
        }

        .rep-detalle .rd-pagination {
            justify-content: center;
        }
    }
</style>

<div class="rep-detalle">

    {{-- ENCABEZADO --}}

    <header class="rd-header">

        <div class="rd-header-content">

            <span class="rd-eyebrow">
                MÓDULO 8 · {{ $configuracion['codigo'] }}
            </span>

            <h1>{{ $titulo }}</h1>

            <p>
                {{ $configuracion['descripcion'] }}
            </p>

        </div>

        <a
            href="{{ route('reportes.index') }}"
            class="rd-btn rd-btn-light"
        >
            &larr; Resumen general
        </a>

    </header>

    {{-- NAVEGACIÓN --}}

    <nav
        class="rd-nav"
        aria-label="Navegación de reportes"
    >

        @foreach ($navegacion as $ruta => $nombre)

            <a
                href="{{ route($ruta) }}"
                class="{{ $ruta === $rutaActual ? 'actual' : '' }}"
                @if ($ruta === $rutaActual)
                    aria-current="page"
                @endif
            >
                {{ $nombre }}
            </a>

        @endforeach

    </nav>

    {{-- FILTROS --}}

    <section class="rd-section rd-card">

        <h2 class="rd-title">
            Filtros de consulta
        </h2>

        <p class="rd-subtitle">
            Selecciona los criterios necesarios para
            delimitar los resultados del reporte.
        </p>

        @if ($errors->any())

            <div
                class="rd-error"
                role="alert"
            >

                <strong>
                    Revisa los filtros ingresados.
                </strong>

                <ul>

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        <form
            action="{{ route($rutaActual) }}"
            method="GET"
        >

            <div class="rd-filter-grid">

                @foreach ($configuracion['filtros'] as $campo)

                    @php
                        $definicion = $definicionesFiltros[$campo];

                        $seleccionado = old(
                            $campo,
                            $filtros[$campo] ?? ''
                        );

                        $seleccionado = is_scalar($seleccionado)
                            ? (string) $seleccionado
                            : '';
                    @endphp

                    <div class="rd-field">

                        <label for="rd-{{ $campo }}">
                            {{ $definicion['label'] }}
                        </label>

                        @if ($definicion['tipo'] === 'select')

                            <select
                                name="{{ $campo }}"
                                id="rd-{{ $campo }}"
                            >

                                @unless ($campo === 'estado_registro')

                                    <option value="">
                                        Todos / Sin filtro
                                    </option>

                                @endunless

                                @foreach (
                                    $obtenerOpciones(
                                        $campo,
                                        $definicion
                                    ) as $opcion
                                )

                                    <option
                                        value="{{ $opcion['valor'] }}"
                                        @selected(
                                            $seleccionado
                                            === (string) $opcion['valor']
                                        )
                                    >
                                        {{ $opcion['texto'] }}
                                    </option>

                                @endforeach

                            </select>

                        @else

                            <input
                                type="{{ $definicion['tipo'] }}"
                                name="{{ $campo }}"
                                id="rd-{{ $campo }}"
                                value="{{ $seleccionado }}"
                                @if ($definicion['tipo'] === 'number')
                                    min="1"
                                    max="9999"
                                    step="1"
                                    placeholder="AAAA"
                                @endif
                            >

                        @endif

                        @error($campo)

                            <span class="rd-error-field">
                                {{ $message }}
                            </span>

                        @enderror

                    </div>

                @endforeach

            </div>

            <div class="rd-actions">

                <button
                    type="submit"
                    class="rd-btn"
                >
                    Aplicar filtros
                </button>

                <a
                    href="{{ route($rutaActual) }}"
                    class="rd-btn rd-btn-secondary"
                >
                    Limpiar filtros
                </a>

            </div>

        </form>

    </section>

    {{-- ALCANCE DE LOS INDICADORES --}}

    <aside class="rd-note">

        <strong>
            Criterios de interpretación
        </strong>

        {{ $configuracion['nota'] }}

    </aside>

    {{-- INDICADORES --}}

    <section class="rd-section">

        <h2 class="rd-title">
            Indicadores del reporte
        </h2>

        <p class="rd-subtitle">
            Resultados calculados a partir de la
            información registrada en SIGLAC.
        </p>

        <div class="rd-metrics">

            @foreach (
                $configuracion['indicadores']
                as $clave => $definicion
            )

                @php
                    $valor = $indicadores[$clave] ?? null;

                    $color = $colores[
                        $loop->index % count($colores)
                    ];
                @endphp

                <article class="rd-card rd-metric {{ $color }}">

                    <h3 class="rd-metric-label">
                        {{ $definicion[0] }}
                    </h3>

                    <div
                        class="rd-metric-value {{ $valor === null ? 'sin-datos' : '' }}"
                    >
                        {{ $formatear(
                            $valor,
                            $definicion[1]
                        ) }}
                    </div>

                </article>

            @endforeach

        </div>

    </section>

    {{-- GRÁFICOS ESTADÍSTICOS --}}

    <section class="rd-section">

        <h2 class="rd-title">
            Distribución estadística
        </h2>

        <p class="rd-subtitle">
            Agrupaciones correspondientes al reporte.
        </p>

        <div class="rd-charts">

            @foreach (
                $configuracion['grupos']
                as $claveGrupo => $nombreGrupo
            )

                @php
                    $elementos = collect(
                        $grupos[$claveGrupo] ?? []
                    );

                    $esTiempo = $claveGrupo
                        === 'tiempos_por_estado';

                    $campoGrafico = $esTiempo
                        ? 'promedio_horas'
                        : 'total';

                    $maximo = max(
                        0.00001,
                        (float) $elementos->max(
                            $campoGrafico
                        )
                    );

                    $color = $colores[
                        $loop->index % count($colores)
                    ];

                    $frecuencias = $elementos->countBy(
                        fn ($elemento) =>
                            (string) ($elemento->etiqueta ?? '')
                    );
                @endphp

                <article class="rd-card">

                    <h3 class="rd-title">
                        {{ $nombreGrupo }}
                    </h3>

                    <p class="rd-subtitle">
                        {{ $esTiempo
                            ? 'Promedio en horas calendario.'
                            : 'Cantidad de registros por categoría.' }}
                    </p>

                    @if ($elementos->isEmpty())

                        <div class="rd-empty">

                            <strong>
                                Sin registros disponibles
                            </strong>

                            No existen datos para esta
                            agrupación con los criterios actuales.

                        </div>

                    @else

                        <div class="rd-chart-items">

                            @foreach ($elementos as $elemento)

                                @php
                                    if ($claveGrupo === 'estantes') {

                                        $etiqueta =
                                            ($elemento->ambiente ?? 'Sin ambiente')
                                            . ' / '
                                            . ($elemento->estante ?? 'Sin estante');

                                    } elseif ($claveGrupo === 'cajas') {

                                        $etiqueta =
                                            ($elemento->ambiente ?? 'Sin ambiente')
                                            . ' / '
                                            . ($elemento->estante ?? 'Sin estante')
                                            . ' / '
                                            . ($elemento->caja ?? 'Sin caja');

                                    } elseif (
                                        in_array(
                                            $claveGrupo,
                                            [
                                                'estados',
                                                'tiempos_por_estado',
                                            ],
                                            true
                                        )
                                    ) {

                                        $etiqueta = $estadoSolicitud(
                                            $elemento->etiqueta
                                        );

                                    } elseif (
                                        in_array(
                                            $claveGrupo,
                                            [
                                                'resultados',
                                                'estados_ocr',
                                                'estados_revision',
                                                'tipos_documento',
                                            ],
                                            true
                                        )
                                    ) {

                                        $etiqueta = $humanizar(
                                            $elemento->etiqueta
                                        );

                                    } else {

                                        $etiqueta = $elemento->etiqueta
                                            ?? 'Sin especificar';

                                        if (
                                            isset($elemento->clave)
                                            && $frecuencias->get(
                                                (string) $etiqueta,
                                                0
                                            ) > 1
                                        ) {
                                            $etiqueta .= ' (ID: '
                                                . $elemento->clave
                                                . ')';
                                        }
                                    }

                                    $valorGrafico = (float) (
                                        $elemento->{$campoGrafico} ?? 0
                                    );

                                    $ancho = min(
                                        100,
                                        max(
                                            0,
                                            ($valorGrafico / $maximo)
                                                * 100
                                        )
                                    );
                                @endphp

                                <div>

                                    <div class="rd-chart-label">

                                        <span>
                                            {{ $etiqueta }}
                                        </span>

                                        <strong>

                                            {{ $formatear(
                                                $valorGrafico,
                                                $esTiempo
                                                    ? 'horas'
                                                    : 'numero'
                                            ) }}

                                        </strong>

                                    </div>

                                    <div
                                        class="rd-track"
                                        aria-hidden="true"
                                    >

                                        <span
                                            class="rd-bar {{ $color }}"
                                            style="width: {{ $ancho }}%;"
                                        ></span>

                                    </div>

                                    @if ($esTiempo)

                                        <p
                                            class="rd-subtitle"
                                            style="margin: 5px 0 0;"
                                        >
                                            {{ $formatear(
                                                $elemento->total,
                                                'numero'
                                            ) }}
                                            solicitudes
                                        </p>

                                    @endif

                                </div>

                            @endforeach

                        </div>

                    @endif

                </article>

            @endforeach

        </div>

    </section>

    {{-- TABLA DETALLADA --}}

    <section class="rd-section rd-card">

        <div class="rd-table-header">

            <div>

                <h2 class="rd-title">
                    Detalle de registros
                </h2>

                <p class="rd-subtitle">
                    {{ $formatear(
                        $registros->total(),
                        'numero'
                    ) }}
                    registros encontrados.
                </p>

            </div>

        </div>

        @if ($registros->isEmpty())

            <div class="rd-empty">

                <strong>
                    No se encontraron registros
                </strong>

                Modifica los filtros de consulta o
                espera a que se incorpore información
                al sistema.

            </div>

        @else

            <div class="rd-table-wrapper">

                <table class="rd-table">

                    <thead>

                        <tr>

                            @foreach (
                                $configuracion['columnas']
                                as $columna
                            )

                                <th scope="col">
                                    {{ $columna[0] }}
                                </th>

                            @endforeach

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($registros as $registro)

                            <tr>

                                @foreach (
                                    $configuracion['columnas']
                                    as $campo => $columna
                                )

                                    @php
                                        $tipo = $columna[1];

                                        $valor = $registro->{$campo}
                                            ?? null;
                                    @endphp

                                    <td>

                                        @if ($tipo === 'activo')

                                            <span
                                                class="rd-badge {{ (bool) $valor ? 'verde' : 'gris' }}"
                                            >
                                                {{ $formatear(
                                                    $valor,
                                                    'activo'
                                                ) }}
                                            </span>

                                        @elseif ($tipo === 'digitalizacion')

                                            <span
                                                class="rd-badge {{ (bool) $valor ? 'verde' : 'naranja' }}"
                                            >
                                                {{ $formatear(
                                                    $valor,
                                                    'digitalizacion'
                                                ) }}
                                            </span>

                                        @elseif ($tipo === 'digitalizacion_certificado')

                                            @if ($registro->digitalizacion_id === null)

                                                <span class="rd-badge naranja">
                                                    Sin archivo digital
                                                </span>

                                            @elseif ((bool) $registro->digitalizacion_activa)

                                                <span class="rd-badge verde">
                                                    Digitalización activa
                                                </span>

                                            @else

                                                <span class="rd-badge rojo">
                                                    Archivo digital inactivo
                                                </span>

                                            @endif

                                        @elseif ($tipo === 'estado_solicitud')

                                            <span
                                                class="rd-badge {{ $claseEstado($valor) }}"
                                            >
                                                {{ $estadoSolicitud(
                                                    $valor
                                                ) }}
                                            </span>

                                        @elseif ($tipo === 'resultado')

                                            <span
                                                class="rd-badge {{ $claseEstado($valor) }}"
                                            >
                                                {{ $formatear(
                                                    $valor,
                                                    'resultado'
                                                ) }}
                                            </span>

                                        @elseif ($tipo === 'declaracion')

                                            {{ match ($valor) {
                                                'si' => 'Sí declara',
                                                'no' => 'No declara',
                                                'no_precisa' => 'No precisa',
                                                default => $humanizar($valor),
                                            } }}

                                        @elseif ($tipo === 'ubicacion')

                                            @if ($registro->ubicacion_id === null)

                                                <span class="rd-badge naranja">
                                                    Sin ubicación asignada
                                                </span>

                                            @else

                                                {{ $etiquetaUbicacion(
                                                    $registro
                                                ) }}

                                                @unless (
                                                    (bool) $registro->ubicacion_activa
                                                )

                                                    <span class="rd-badge rojo">
                                                        Ubicación inactiva
                                                    </span>

                                                @endunless

                                            @endif

                                        @elseif (
                                            $tipo === 'condicion_ubicacion'
                                        )

                                            @if ($registro->ubicacion_id === null)

                                                <span class="rd-badge naranja">
                                                    Sin ubicación
                                                </span>

                                            @elseif (
                                                (bool) $registro->ubicacion_activa
                                            )

                                                <span class="rd-badge verde">
                                                    Ubicación activa
                                                </span>

                                            @else

                                                <span class="rd-badge rojo">
                                                    Ubicación inactiva
                                                </span>

                                            @endif

                                        @else

                                            {{ $formatear(
                                                $valor,
                                                $tipo
                                            ) }}

                                        @endif

                                    </td>

                                @endforeach

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

        {{-- PAGINACIÓN --}}

        <div class="rd-pagination">

            <div class="rd-pagination-info">

                @if ($registros->count() > 0)

                    Mostrando

                    {{ $registros->firstItem() }}

                    -

                    {{ $registros->lastItem() }}

                    de

                    {{ $registros->total() }}

                    registros.

                @else

                    No hay registros en esta página.

                @endif

            </div>

            @if ($registros->hasPages())

                <nav
                    class="rd-pagination-links"
                    aria-label="Paginación del reporte"
                >

                    @if ($registros->onFirstPage())

                        <span
                            class="rd-btn rd-btn-secondary rd-disabled"
                            aria-disabled="true"
                        >
                            &larr; Anterior
                        </span>

                    @else

                        <a
                            href="{{ $registros->previousPageUrl() }}"
                            class="rd-btn rd-btn-secondary"
                            rel="prev"
                        >
                            &larr; Anterior
                        </a>

                    @endif

                    <span class="rd-page-number">

                        Página

                        {{ $registros->currentPage() }}

                        de

                        {{ $registros->lastPage() }}

                    </span>

                    @if ($registros->hasMorePages())

                        <a
                            href="{{ $registros->nextPageUrl() }}"
                            class="rd-btn rd-btn-secondary"
                            rel="next"
                        >
                            Siguiente &rarr;
                        </a>

                    @else

                        <span
                            class="rd-btn rd-btn-secondary rd-disabled"
                            aria-disabled="true"
                        >
                            Siguiente &rarr;
                        </span>

                    @endif

                </nav>

            @endif

        </div>

    </section>

    <footer class="rd-footer">

        Sistema Web de Gestión y Localización de Actas
        y Certificados Históricos — SIGLAC.

        <br>

        UGEL N.° 08 – Cañete |
        {{ $configuracion['codigo'] }} — {{ $titulo }}

        <br>

        Consulta generada:
        {{ now()->format('d/m/Y H:i') }}

    </footer>

</div>