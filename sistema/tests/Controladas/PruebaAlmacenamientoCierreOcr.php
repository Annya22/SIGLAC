<?php

use App\Models\Acta;
use App\Models\ActaEstudiante;
use App\Models\Certificado;
use App\Models\CertificadoPeriodo;
use App\Models\CertificadoActa;
use App\Models\Digitalizacion;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\InstitucionEducativa;
use App\Models\InstitucionNivel;
use App\Models\Nivel;
use App\Models\ProcesamientoOcr;
use App\Models\TipoActa;
use App\Models\Ubicacion;
use App\Models\User;
use App\Services\Ocr\OcrConfirmacionAcademicaService;
use App\Services\Ocr\OcrPersistenciaAcademicaService;
use App\Services\Ocr\OcrCierreDocumentalService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Inicializar Laravel
|--------------------------------------------------------------------------
*/

$raiz = dirname(__DIR__, 2);

require $raiz . '/vendor/autoload.php';

$app = require $raiz . '/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

/*
|--------------------------------------------------------------------------
| Funciones auxiliares
|--------------------------------------------------------------------------
*/

function encabezado(string $titulo): void
{
    echo PHP_EOL;
    echo str_repeat('=', 70) . PHP_EOL;
    echo $titulo . PHP_EOL;
    echo str_repeat('=', 70) . PHP_EOL;
}

function verificar(
    bool $condicion,
    string $mensaje
): void {
    if (!$condicion) {
        throw new RuntimeException(
            'PRUEBA FALLIDA: ' . $mensaje
        );
    }

    echo '[CORRECTO] ' . $mensaje . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| Normalizar denominaciones de catalogos
|--------------------------------------------------------------------------
*/

function normalizarDenominacion(
    string $valor
): string {
    $valor = Str::ascii($valor);

    $valor = Str::lower($valor);

    $valor = preg_replace(
        '/\s+/',
        ' ',
        $valor
    );

    return trim($valor);
}

/*
|--------------------------------------------------------------------------
| Inventario academico
|--------------------------------------------------------------------------
*/

function inventarioAcademico(): array
{
    return [
        'usuarios' => User::count(),
        'instituciones' => InstitucionEducativa::count(),
        'institucion_niveles' => InstitucionNivel::count(),
        'niveles' => Nivel::count(),
        'grados' => Grado::count(),
        'estudiantes' => Estudiante::count(),
        'ubicaciones' => Ubicacion::count(),
        'tipos_acta' => TipoActa::count(),
        'actas' => Acta::count(),
        'acta_estudiantes' => ActaEstudiante::count(),
        'certificados' => Certificado::count(),
        'certificado_periodos' => CertificadoPeriodo::count(),
        'certificado_actas' => CertificadoActa::count(),
        'digitalizaciones' => Digitalizacion::count(),
        'procesamientos_ocr' => ProcesamientoOcr::count(),
    ];
}

function mostrarInventario(array $inventario): void
{
    foreach ($inventario as $tabla => $cantidad) {
        echo str_pad($tabla, 30)
            . ': '
            . $cantidad
            . PHP_EOL;
    }

    echo str_repeat('-', 45) . PHP_EOL;

    echo 'Total de registros: '
        . array_sum($inventario)
        . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| Verificar condiciones de seguridad
|--------------------------------------------------------------------------
*/

encabezado('1. VERIFICACION DEL ENTORNO');

try {

    verificar(
        app()->environment('local'),
        'Entorno local'
    );

    verificar(
        config('database.default') === 'mysql',
        'Conexion MySQL'
    );

    verificar(
        DB::connection()->getDatabaseName() === 'siglac',
        'Base de datos habitual SIGLAC'
    );

    verificar(
        config('ocr.driver') === 'disabled',
        'Motor OCR externo deshabilitado'
    );

    verificar(
        DB::transactionLevel() === 0,
        'No existen transacciones previas abiertas'
    );

    $tablas = DB::table('information_schema.TABLES')
        ->where(
            'TABLE_SCHEMA',
            DB::connection()->getDatabaseName()
        )
        ->where('TABLE_TYPE', 'BASE TABLE')
        ->get(['TABLE_NAME', 'ENGINE']);

    verificar(
        $tablas->isNotEmpty(),
        'Tablas MySQL identificadas'
    );

    verificar(
        $tablas->every(
            fn ($tabla) =>
                strtoupper((string) $tabla->ENGINE)
                === 'INNODB'
        ),
        'Todas las tablas utilizan InnoDB'
    );

    verificar(
        normalizarDenominacion('Acta histórica')
            === 'acta historica',
        'Normalizacion de acta historica correcta'
    );

    verificar(
        normalizarDenominacion('Acta de subsanación')
            === 'acta de subsanacion',
        'Normalizacion de acta de subsanacion correcta'
    );

} catch (Throwable $excepcion) {

    echo '[ERROR] '
        . $excepcion->getMessage()
        . PHP_EOL;

    exit(1);
}

/*
|--------------------------------------------------------------------------
| Inventario inicial
|--------------------------------------------------------------------------
*/

encabezado('2. INVENTARIO INICIAL');

$inventarioInicial = inventarioAcademico();

mostrarInventario($inventarioInicial);

/*
|--------------------------------------------------------------------------
| Identificador unico de la ejecucion
|--------------------------------------------------------------------------
*/

$identificador = 'PRUEBA_SIGLAC_'
    . now()->format('YmdHis')
    . '_'
    . strtoupper(Str::random(6));

echo PHP_EOL;

echo 'Identificador: '
    . $identificador
    . PHP_EOL;

$resultados = [];

$error = null;

$transaccionIniciada = false;

/*
|--------------------------------------------------------------------------
| Ejecutar pruebas dentro de una transaccion reversible
|--------------------------------------------------------------------------
*/

try {

    DB::beginTransaction();

    $transaccionIniciada = true;

    /*
    |--------------------------------------------------------------------------
    | Seleccionar usuario autorizado
    |--------------------------------------------------------------------------
    */

    encabezado('3. USUARIO Y CATALOGOS ACADEMICOS');

    $permisos = [
        'digitalizaciones.ver',
        'digitalizaciones.revisar',
        'estudiantes.ver',
        'actas.ver',
        'actas.crear',
        'certificados.ver',
        'certificados.crear',
    ];

    $usuario = User::query()
        ->where('activo', true)
        ->orderBy('id')
        ->get()
        ->first(
            function (User $usuario) use ($permisos) {
                foreach ($permisos as $permiso) {
                    if (!$usuario->hasPermission($permiso)) {
                        return false;
                    }
                }

                return true;
            }
        );

    verificar(
        $usuario instanceof User,
        'Usuario activo con permisos suficientes'
    );

    /*
    |--------------------------------------------------------------------------
    | Seleccionar catalogos existentes
    |--------------------------------------------------------------------------
    */

    $institucion = null;

    $nivel = null;

    $grado = null;

    $relaciones = InstitucionNivel::query()
        ->where('activo', true)
        ->orderBy('id')
        ->get();

    foreach ($relaciones as $relacion) {

        $institucionCandidata =
            InstitucionEducativa::query()
                ->whereKey(
                    $relacion->institucion_educativa_id
                )
                ->where('activo', true)
                ->first();

        $nivelCandidato = Nivel::query()
            ->whereKey($relacion->nivel_id)
            ->where('activo', true)
            ->first();

        if (
            !$institucionCandidata
            || !$nivelCandidato
        ) {
            continue;
        }

        $gradoCandidato = Grado::query()
            ->where('nivel_id', $nivelCandidato->id)
            ->where('activo', true)
            ->orderBy('id')
            ->first();

        if (!$gradoCandidato) {
            continue;
        }

        $institucion = $institucionCandidata;

        $nivel = $nivelCandidato;

        $grado = $gradoCandidato;

        break;
    }

    verificar(
        $institucion instanceof InstitucionEducativa,
        'Institucion educativa activa'
    );

    verificar(
        $nivel instanceof Nivel,
        'Nivel educativo compatible'
    );

    verificar(
        $grado instanceof Grado,
        'Grado academico compatible'
    );

    $ubicacion = Ubicacion::query()
        ->where('activo', true)
        ->orderBy('id')
        ->first();

    verificar(
        $ubicacion instanceof Ubicacion,
        'Ubicacion documental activa'
    );

    /*
    |--------------------------------------------------------------------------
    | Identificar tipos de acta mediante nombres normalizados
    |--------------------------------------------------------------------------
    |
    | Los nombres reales registrados en SIGLAC son:
    |
    | Acta histórica
    | Acta de subsanación
    |
    | Se eliminan las tildes antes de realizar la comparacion.
    |
    */

    $tiposActa = TipoActa::query()
        ->where('activo', true)
        ->orderBy('id')
        ->get();

    echo PHP_EOL;
    echo 'Tipos de acta activos:' . PHP_EOL;

    foreach ($tiposActa as $tipoActa) {

        echo 'ID: '
            . $tipoActa->id
            . ' | Nombre: '
            . $tipoActa->nombre
            . ' | Normalizado: '
            . normalizarDenominacion(
                (string) $tipoActa->nombre
            )
            . PHP_EOL;
    }

    $coincidenciasHistoricas = $tiposActa->filter(
        fn ($tipo) =>
            normalizarDenominacion(
                (string) $tipo->nombre
            ) === 'acta historica'
    );

    $coincidenciasSubsanacion = $tiposActa->filter(
        fn ($tipo) =>
            normalizarDenominacion(
                (string) $tipo->nombre
            ) === 'acta de subsanacion'
    );

    verificar(
        $coincidenciasHistoricas->count() === 1,
        'Tipo de acta historica identificado sin ambiguedad'
    );

    verificar(
        $coincidenciasSubsanacion->count() === 1,
        'Tipo de acta de subsanacion identificado sin ambiguedad'
    );

    $tipoActaHistorica =
        $coincidenciasHistoricas->first();

    $tipoActaSubsanacion =
        $coincidenciasSubsanacion->first();

    verificar(
        $tipoActaHistorica instanceof TipoActa,
        'Tipo de acta historica valido'
    );

    verificar(
        $tipoActaSubsanacion instanceof TipoActa,
        'Tipo de acta de subsanacion valido'
    );

    verificar(
        (int) $tipoActaHistorica->id
            !== (int) $tipoActaSubsanacion->id,
        'Tipos de acta diferenciados'
    );

    /*
    |--------------------------------------------------------------------------
    | Mostrar catalogos seleccionados
    |--------------------------------------------------------------------------
    */

    echo PHP_EOL;

    echo 'Institucion ID: '
        . $institucion->id
        . PHP_EOL;

    echo 'Nivel ID: '
        . $nivel->id
        . PHP_EOL;

    echo 'Grado ID: '
        . $grado->id
        . PHP_EOL;

    echo 'Ubicacion ID: '
        . $ubicacion->id
        . PHP_EOL;

    echo 'Acta historica ID: '
        . $tipoActaHistorica->id
        . PHP_EOL;

    echo 'Acta subsanacion ID: '
        . $tipoActaSubsanacion->id
        . PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | Crear estudiante ficticio
    |--------------------------------------------------------------------------
    */

    encabezado('4. ESTUDIANTE FICTICIO');

    do {

        $dni = (string) random_int(
            90000000,
            99999999
        );

    } while (
        Estudiante::query()
            ->where('numero_documento', $dni)
            ->exists()
    );

    $estudiante = new Estudiante();

    $estudiante->forceFill([
        'tipo_documento' => 'DNI',
        'numero_documento' => $dni,
        'apellido_paterno' => 'PRUEBA',
        'apellido_materno' => 'SIGLAC',
        'nombres' => 'ESTUDIANTE FICTICIO',
        'activo' => true,
        'created_by' => $usuario->id,
        'updated_by' => $usuario->id,
    ]);

    verificar(
        $estudiante->save(),
        'Estudiante ficticio creado'
    );

    echo 'ID temporal del estudiante: '
        . $estudiante->id
        . PHP_EOL;

    /*
    |--------------------------------------------------------------------------
    | Resolver servicios reales
    |--------------------------------------------------------------------------
    */

    encabezado('5. SERVICIOS ACADEMICOS');

    $confirmacion = app(
        OcrConfirmacionAcademicaService::class
    );

    $persistencia = app(
        OcrPersistenciaAcademicaService::class
    );

    $cierre = app(
        OcrCierreDocumentalService::class
    );

    verificar(
        $confirmacion instanceof
            OcrConfirmacionAcademicaService,
        'Servicio de confirmacion disponible'
    );

    verificar(
        $persistencia instanceof
            OcrPersistenciaAcademicaService,
        'Servicio de persistencia disponible'
    );

    verificar(
        $cierre instanceof
            OcrCierreDocumentalService,
        'Servicio de cierre disponible'
    );

    /*
    |--------------------------------------------------------------------------
    | Preparar documentos OCR simulados
    |--------------------------------------------------------------------------
    */

    $documentos = [
        [
            'tipo' => 'acta_historica',
            'tipo_acta_id' => $tipoActaHistorica->id,
            'sufijo' => 'AH',
        ],
        [
            'tipo' => 'acta_subsanacion',
            'tipo_acta_id' => $tipoActaSubsanacion->id,
            'sufijo' => 'AS',
        ],
        [
            'tipo' => 'certificado_historico',
            'tipo_acta_id' => null,
            'sufijo' => 'CH',
        ],
    ];

    $anio = 2000;

    $justificacion =
        'Seleccion manual controlada para pruebas '
        . 'funcionales de SIGLAC con datos ficticios.';

    foreach ($documentos as $configuracion) {

        $tipo = $configuracion['tipo'];

        $esCertificado =
            $tipo === 'certificado_historico';

        $referencia = $identificador
            . '_'
            . $configuracion['sufijo'];

        encabezado(
            '6. PRUEBA DOCUMENTAL: '
            . strtoupper($tipo)
        );

        /*
        |--------------------------------------------------------------------------
        | Datos academicos simulados
        |--------------------------------------------------------------------------
        */

        $identidad = [
            'dni' => $dni,
            'apellido_paterno' =>
                $estudiante->apellido_paterno,
            'apellido_materno' =>
                $estudiante->apellido_materno,
            'nombres' =>
                $estudiante->nombres,
            'nombre_completo' =>
                'PRUEBA SIGLAC ESTUDIANTE FICTICIO',
            'codigo_estudiante' => null,
        ];

        $campos = [
            'codigo_modular' =>
                $institucion->codigo_modular,
            'institucion_educativa' =>
                $institucion->nombre,
            'nivel' =>
                $nivel->nombre,
            'ciclo' => null,
            'modalidad' => null,
        ];

        $estudiantesRevision = [];

        $periodosRevision = [];

        if ($esCertificado) {

            $campos = array_merge(
                $campos,
                $identidad,
                [
                    'numero_serie' => $referencia,
                    'fecha_emision' => '2005-01-15',
                ]
            );

            $periodosRevision[] = [
                'grado' => $grado->nombre,
                'anio' => $anio,
            ];

        } else {

            $campos = array_merge(
                $campos,
                [
                    'numero_acta' => $referencia,
                    'anio_academico' => $anio,
                    'grado' => $grado->nombre,
                    'seccion' => 'P',
                    'fecha_acta' => '2000-12-20',
                ]
            );

            $estudiantesRevision[] = $identidad;
        }

        /*
        |--------------------------------------------------------------------------
        | Revision OCR ficticia
        |--------------------------------------------------------------------------
        */

        $version = (string) Str::uuid();

        $revision = [
            'schema_version' => 1,
            'version' => $version,
            'fields' => $campos,
            'students' => $estudiantesRevision,
            'academic_periods' => $periodosRevision,
            'observaciones' =>
                'Documento ficticio de prueba controlada.',
            'updated_by' => (int) $usuario->id,
            'updated_at' => now()->toIso8601String(),
        ];

        /*
        |--------------------------------------------------------------------------
        | Crear digitalizacion temporal
        |--------------------------------------------------------------------------
        |
        | No se crean archivos fisicos.
        | No se ejecutan proveedores OCR externos.
        |
        */

        $documento = new Digitalizacion();

        $documento->forceFill([
            'acta_id' => null,
            'tipo_documento' => $tipo,
            'nombre_original' =>
                $referencia . '.pdf',
            'nombre_archivo' =>
                $referencia . '.pdf',
            'ruta_archivo' =>
                'pruebas_controladas/'
                . $referencia
                . '.pdf',
            'mime_type' => 'application/pdf',
            'tamanio_bytes' => 1,
            'numero_paginas' => 1,
            'hash_sha256' =>
                hash('sha256', $referencia),
            'motor_ocr' => 'simulado',
            'estado_ocr' => 'procesado',
            'texto_ocr' =>
                'DOCUMENTO FICTICIO PRUEBA SIGLAC',
            'confianza_ocr' => 100,
            'estado_revision' => 'en_revision',
            'datos_extraidos' => [
                'normalizado' => [],
                'extraccion' => [],
                'revision' => $revision,
            ],
            'activo' => true,
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ]);

        verificar(
            $documento->save(),
            'Digitalizacion temporal creada'
        );

        echo 'Digitalizacion temporal ID: '
            . $documento->id
            . PHP_EOL;

        /*
        |--------------------------------------------------------------------------
        | Seleccion academica confirmada
        |--------------------------------------------------------------------------
        */

        $seleccion = [
            'institucion_educativa_id' =>
                (int) $institucion->id,

            'nivel_id' =>
                (int) $nivel->id,

            'grado_id' =>
                $esCertificado
                    ? null
                    : (int) $grado->id,

            'estudiante_id' =>
                $esCertificado
                    ? (int) $estudiante->id
                    : null,

            'ubicacion_id' =>
                (int) $ubicacion->id,

            'tipo_acta_id' =>
                $esCertificado
                    ? null
                    : (int) $configuracion['tipo_acta_id'],

            'estudiantes' => [
                [
                    'indice' => 0,
                    'estudiante_id' =>
                        (int) $estudiante->id,
                    'confirmado' => true,
                    'justificacion' =>
                        $justificacion,
                ],
            ],

            'periodos_academicos' =>
                $esCertificado
                    ? [
                        [
                            'indice' => 0,
                            'grado_id' =>
                                (int) $grado->id,
                            'anio' => $anio,
                            'confirmado' => true,
                            'justificacion' =>
                                $justificacion,
                        ],
                    ]
                    : [],

            'confirmado' => true,

            'justificacion' => $justificacion,
        ];

        /*
        |--------------------------------------------------------------------------
        | Confirmacion academica real
        |--------------------------------------------------------------------------
        */

        $confirmado = $confirmacion->confirmar(
            $documento->fresh(),
            $version,
            $seleccion
        );

        verificar(
            ($confirmado['confirmado'] ?? false)
                === true,
            'Confirmacion academica correcta'
        );

        verificar(
            ($confirmado['persistido'] ?? null)
                === false,
            'La confirmacion no realiza almacenamiento'
        );

        /*
        |--------------------------------------------------------------------------
        | Almacenamiento academico real
        |--------------------------------------------------------------------------
        */

        $almacenado = $persistencia->almacenar(
            $documento->fresh(),
            $version,
            $seleccion,
            $usuario
        );

        verificar(
            ($almacenado['persistido'] ?? false)
                === true,
            'Almacenamiento academico correcto'
        );

        verificar(
            ($almacenado['cierre_documental_pendiente']
                ?? false) === true,
            'Cierre documental pendiente'
        );

        verificar(
            DB::transactionLevel() === 1,
            'Transaccion externa conservada despues del almacenamiento'
        );

        $documento->refresh();

        verificar(
            $documento->estado_revision
                === 'en_revision',
            'Estado de revision conservado'
        );

        $datos = $documento->datos_extraidos;

        verificar(
            is_array(
                $datos['persistencia_academica']
                    ?? null
            ),
            'Trazabilidad de almacenamiento registrada'
        );

        /*
        |--------------------------------------------------------------------------
        | Verificar registros academicos almacenados
        |--------------------------------------------------------------------------
        */

        if ($esCertificado) {

            $certificado = Certificado::find(
                $almacenado['certificado_id']
            );

            verificar(
                $certificado instanceof Certificado,
                'Certificado creado correctamente'
            );

            verificar(
                (int) $certificado->estudiante_id
                    === (int) $estudiante->id,
                'Titular del certificado correcto'
            );

            verificar(
                (int) $certificado->digitalizacion_id
                    === (int) $documento->id,
                'Certificado vinculado a la digitalizacion'
            );

            $periodos = CertificadoPeriodo::query()
                ->where(
                    'certificado_id',
                    $certificado->id
                )
                ->get();

            verificar(
                $periodos->count() === 1,
                'Periodo academico almacenado'
            );

            verificar(
                (int) $periodos->first()->grado_id
                    === (int) $grado->id,
                'Grado del periodo correcto'
            );

            verificar(
                (int) $periodos->first()->anio
                    === $anio,
                'Anio del periodo correcto'
            );

            /*
            |--------------------------------------------------------------------------
            | Verificar estructura corregida del titular
            |--------------------------------------------------------------------------
            */

            $trazabilidad =
                $datos['persistencia_academica'];

            verificar(
                (int) (
                    $trazabilidad['datos_academicos']
                    ['estudiante_id'] ?? 0
                ) === (int) $estudiante->id,
                'Titular academico registrado en trazabilidad'
            );

            verificar(
                ($trazabilidad['datos_academicos']
                    ['estudiantes'] ?? null) === [],
                'Arreglo academico complementario vacio'
            );

            $decisiones =
                $trazabilidad['decisiones']
                ['estudiantes'] ?? null;

            verificar(
                is_array($decisiones)
                    && count($decisiones) === 1,
                'Una decision de confirmacion del titular'
            );

            $decision = array_values($decisiones)[0];

            verificar(
                ($decision['confirmado'] ?? false)
                    === true,
                'Titular expresamente confirmado'
            );

            verificar(
                (int) ($decision['estudiante_id'] ?? 0)
                    === (int) $estudiante->id,
                'Decision de confirmacion compatible con el titular'
            );

        } else {

            $acta = Acta::find(
                $almacenado['acta_id']
            );

            verificar(
                $acta instanceof Acta,
                'Acta creada correctamente'
            );

            verificar(
                (int) $documento->acta_id
                    === (int) $acta->id,
                'Acta vinculada a la digitalizacion'
            );

            verificar(
                (int) $acta->tipo_acta_id
                    === (int) $configuracion['tipo_acta_id'],
                'Tipo de acta correcto'
            );

            $asociaciones = ActaEstudiante::query()
                ->where('acta_id', $acta->id)
                ->get();

            verificar(
                $asociaciones->count() === 1,
                'Relacion acta-estudiante almacenada'
            );

            verificar(
                (int) $asociaciones->first()->estudiante_id
                    === (int) $estudiante->id,
                'Estudiante asociado correctamente'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Cierre documental real
        |--------------------------------------------------------------------------
        */

        $cerrado = $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario,
            'Cierre documental de prueba controlada.'
        );

        verificar(
            ($cerrado['cierre_definitivo'] ?? false)
                === true,
            'Cierre documental definitivo correcto'
        );

        verificar(
            ($cerrado['integridad_verificada'] ?? false)
                === true,
            'Integridad academica verificada'
        );

        verificar(
            DB::transactionLevel() === 1,
            'Transaccion externa conservada despues del cierre'
        );

        $documento->refresh();

        verificar(
            $documento->estado_revision === 'validado',
            'Estado documental VALIDADO'
        );

        verificar(
            (int) $documento->revisado_por
                === (int) $usuario->id,
            'Usuario responsable registrado'
        );

        verificar(
            $documento->fecha_revision !== null,
            'Fecha de revision registrada'
        );

        $datos = $documento->datos_extraidos;

        verificar(
            ($datos['persistencia_academica']
                ['cierre_documental_pendiente']
                ?? null) === false,
            'Cierre pendiente desactivado'
        );

        verificar(
            ($datos['cierre_documental']
                ['cierre_definitivo']
                ?? false) === true,
            'Trazabilidad del cierre registrada'
        );

        verificar(
            ($datos['revision']['version'] ?? null)
                === $version,
            'Revision original conservada'
        );

        $resultados[$tipo] = true;

        echo PHP_EOL;

        echo '[APROBADO] '
            . strtoupper($tipo)
            . PHP_EOL;
    }

    /*
    |--------------------------------------------------------------------------
    | Verificar cantidades temporales
    |--------------------------------------------------------------------------
    */

    encabezado('7. INVENTARIO TEMPORAL');

    $inventarioTemporal = inventarioAcademico();

    mostrarInventario($inventarioTemporal);

    $incrementosEsperados = [
        'estudiantes' => 1,
        'actas' => 2,
        'acta_estudiantes' => 2,
        'certificados' => 1,
        'certificado_periodos' => 1,
        'digitalizaciones' => 3,
    ];

    foreach (
        $inventarioInicial
        as $tabla => $cantidadInicial
    ) {

        $cantidadEsperada =
            $cantidadInicial
            + ($incrementosEsperados[$tabla] ?? 0);

        verificar(
            $inventarioTemporal[$tabla]
                === $cantidadEsperada,
            'Cantidad temporal correcta: ' . $tabla
        );
    }

    verificar(
        array_sum($inventarioTemporal)
            === array_sum($inventarioInicial) + 10,
        'Diez registros temporales creados'
    );

} catch (Throwable $excepcion) {

    $error = $excepcion;

    encabezado('ERROR DURANTE LAS PRUEBAS');

    echo 'Tipo: '
        . get_class($excepcion)
        . PHP_EOL;

    echo 'Mensaje: '
        . $excepcion->getMessage()
        . PHP_EOL;

    echo 'Archivo: '
        . $excepcion->getFile()
        . PHP_EOL;

    echo 'Linea: '
        . $excepcion->getLine()
        . PHP_EOL;

} finally {

    /*
    |--------------------------------------------------------------------------
    | Revertir todas las escrituras temporales
    |--------------------------------------------------------------------------
    */

    encabezado('8. REVERSION DE TRANSACCIONES');

    if ($transaccionIniciada) {

        try {

            if (DB::transactionLevel() === 0) {

                throw new RuntimeException(
                    'La transaccion externa ya no esta activa.'
                );
            }

            DB::rollBack(0);

            echo '[CORRECTO] ROLLBACK ejecutado'
                . PHP_EOL;

        } catch (Throwable $excepcionRollback) {

            $error = $excepcionRollback;

            echo '[ERROR CRITICO] '
                . $excepcionRollback->getMessage()
                . PHP_EOL;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Verificar conservacion de registros originales
|--------------------------------------------------------------------------
*/

encabezado('9. INVENTARIO FINAL');

try {

    verificar(
        DB::transactionLevel() === 0,
        'No quedan transacciones abiertas'
    );

    $inventarioFinal = inventarioAcademico();

    mostrarInventario($inventarioFinal);

    verificar(
        $inventarioInicial === $inventarioFinal,
        'Inventario inicial y final identicos'
    );

    verificar(
        !Digitalizacion::query()
            ->where(
                'nombre_original',
                'like',
                $identificador . '%'
            )
            ->exists(),
        'No permanecen digitalizaciones de esta ejecucion'
    );

} catch (Throwable $excepcion) {

    $error = $excepcion;

    echo '[ERROR] '
        . $excepcion->getMessage()
        . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| Resumen definitivo
|--------------------------------------------------------------------------
*/

encabezado('10. RESULTADO FINAL');

foreach (
    [
        'acta_historica',
        'acta_subsanacion',
        'certificado_historico',
    ]
    as $tipo
) {

    echo str_pad($tipo, 30)
        . ': '
        . (
            ($resultados[$tipo] ?? false)
                ? 'APROBADO'
                : 'NO COMPLETADO'
        )
        . PHP_EOL;
}

echo PHP_EOL;

echo 'Documentos aprobados: '
    . count(array_filter($resultados))
    . ' de 3'
    . PHP_EOL;

if (
    $error !== null
    || count(array_filter($resultados)) !== 3
) {

    echo PHP_EOL;

    echo 'RESULTADO GENERAL: PRUEBAS NO SUPERADAS'
        . PHP_EOL;

    if ($error !== null) {

        echo 'CAUSA: '
            . $error->getMessage()
            . PHP_EOL;
    }

    exit(1);
}

echo PHP_EOL;

echo 'RESULTADO GENERAL: TODAS LAS PRUEBAS SUPERADAS'
    . PHP_EOL;

echo 'REGISTROS TEMPORALES REVERTIDOS'
    . PHP_EOL;

echo 'OCR EXTERNO NO UTILIZADO'
    . PHP_EOL;

exit(0);