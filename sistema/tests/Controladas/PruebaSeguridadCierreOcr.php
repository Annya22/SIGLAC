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
use App\Services\Ocr\OcrPersistenciaAcademicaService;
use App\Services\Ocr\OcrCierreDocumentalService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

function normalizarDenominacion(
    string $valor
): string {
    return trim(
        preg_replace(
            '/\s+/',
            ' ',
            Str::lower(Str::ascii($valor))
        )
    );
}

/*
|--------------------------------------------------------------------------
| Inventario de registros
|--------------------------------------------------------------------------
*/

function inventario(): array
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

/*
|--------------------------------------------------------------------------
| Capturar estado de los registros temporales
|--------------------------------------------------------------------------
*/

function capturarEstado(
    int $digitalizacionId,
    int $estudianteId
): array {

    $documento = Digitalizacion::findOrFail(
        $digitalizacionId
    );

    $estudiante = Estudiante::findOrFail(
        $estudianteId
    );

    $acta = $documento->acta_id
        ? Acta::find($documento->acta_id)
        : null;

    $relaciones = $acta
        ? ActaEstudiante::query()
            ->where('acta_id', $acta->id)
            ->orderBy('id')
            ->get()
            ->toArray()
        : [];

    $certificado = Certificado::query()
        ->where(
            'digitalizacion_id',
            $digitalizacionId
        )
        ->first();

    $periodos = $certificado
        ? CertificadoPeriodo::query()
            ->where(
                'certificado_id',
                $certificado->id
            )
            ->orderBy('id')
            ->get()
            ->toArray()
        : [];

    return [
        'inventario' => inventario(),
        'digitalizacion' => $documento->getAttributes(),
        'estudiante' => $estudiante->getAttributes(),
        'acta' => $acta?->getAttributes(),
        'acta_estudiantes' => $relaciones,
        'certificado' => $certificado?->getAttributes(),
        'periodos' => $periodos,
    ];
}

/*
|--------------------------------------------------------------------------
| Ejecutar una operacion que debe ser rechazada
|--------------------------------------------------------------------------
*/

function esperarRechazo(
    string $nombre,
    callable $operacion,
    int $digitalizacionId,
    int $estudianteId,
    array &$resultados
): void {

    echo PHP_EOL;
    echo 'PRUEBA: ' . $nombre . PHP_EOL;

    $estadoAnterior = capturarEstado(
        $digitalizacionId,
        $estudianteId
    );

    $nivelAnterior = DB::transactionLevel();

    $rechazado = false;

    try {

        $operacion();

    } catch (DomainException $excepcion) {

        $rechazado = true;

        echo '[RECHAZO ESPERADO] '
            . $excepcion->getMessage()
            . PHP_EOL;
    }

    verificar(
        $rechazado,
        'La operacion fue rechazada'
    );

    verificar(
        DB::transactionLevel() === $nivelAnterior,
        'Nivel de transaccion conservado'
    );

    $estadoPosterior = capturarEstado(
        $digitalizacionId,
        $estudianteId
    );

    verificar(
        $estadoAnterior === $estadoPosterior,
        'La operacion rechazada no altero los registros'
    );

    $resultados[$nombre] = true;

    echo '[APROBADO] ' . $nombre . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| Verificar entorno seguro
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
        'Base de datos SIGLAC'
    );

    verificar(
        config('ocr.driver') === 'disabled',
        'OCR externo deshabilitado'
    );

    verificar(
        DB::transactionLevel() === 0,
        'Sin transacciones previas'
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
        'Tablas identificadas'
    );

    verificar(
        $tablas->every(
            fn ($tabla) =>
                strtoupper((string) $tabla->ENGINE)
                    === 'INNODB'
        ),
        'Todas las tablas utilizan InnoDB'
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

$inventarioInicial = inventario();

print_r($inventarioInicial);

$identificador = 'PRUEBA_SIGLAC_'
    . now()->format('YmdHis')
    . '_'
    . strtoupper(Str::random(6));

$resultados = [];

$error = null;

$transaccionIniciada = false;

/*
|--------------------------------------------------------------------------
| Iniciar pruebas controladas
|--------------------------------------------------------------------------
*/

try {

    DB::beginTransaction();

    $transaccionIniciada = true;

    encabezado('3. PREPARACION DE REGISTROS TEMPORALES');

    /*
    |--------------------------------------------------------------------------
    | Usuario autorizado
    |--------------------------------------------------------------------------
    */

    $permisos = [
        'digitalizaciones.ver',
        'digitalizaciones.revisar',
        'estudiantes.ver',
        'actas.ver',
        'actas.crear',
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
        'Usuario autorizado disponible'
    );

    /*
    |--------------------------------------------------------------------------
    | Catalogos academicos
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
        'Institucion activa disponible'
    );

    verificar(
        $nivel instanceof Nivel,
        'Nivel compatible disponible'
    );

    verificar(
        $grado instanceof Grado,
        'Grado compatible disponible'
    );

    $ubicacion = Ubicacion::query()
        ->where('activo', true)
        ->orderBy('id')
        ->first();

    verificar(
        $ubicacion instanceof Ubicacion,
        'Ubicacion activa disponible'
    );

    $tiposActa = TipoActa::query()
        ->where('activo', true)
        ->get()
        ->filter(
            fn ($tipo) =>
                normalizarDenominacion(
                    (string) $tipo->nombre
                ) === 'acta historica'
        );

    verificar(
        $tiposActa->count() === 1,
        'Tipo de acta historica identificado'
    );

    $tipoActa = $tiposActa->first();

    /*
    |--------------------------------------------------------------------------
    | Estudiante ficticio
    |--------------------------------------------------------------------------
    */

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
        'nombres' => 'SEGURIDAD DOCUMENTAL',
        'activo' => true,
        'created_by' => $usuario->id,
        'updated_by' => $usuario->id,
    ]);

    verificar(
        $estudiante->save(),
        'Estudiante temporal creado'
    );

    /*
    |--------------------------------------------------------------------------
    | Usuarios ficticios para pruebas de autorizacion
    |--------------------------------------------------------------------------
    */

    $usuarioSinPermisos = new User();

    $usuarioSinPermisos->forceFill([
        'name' => $identificador . '_SIN_PERMISOS',
        'email' =>
            Str::lower($identificador)
            . '_sin_permisos@example.invalid',
        'password' => Hash::make(Str::random(40)),
        'activo' => true,
    ]);

    verificar(
        $usuarioSinPermisos->save(),
        'Usuario temporal sin permisos creado'
    );

    verificar(
        !$usuarioSinPermisos->hasPermission(
            'digitalizaciones.revisar'
        ),
        'Usuario temporal sin permiso de revision'
    );

    $usuarioInactivo = new User();

    $usuarioInactivo->forceFill([
        'name' => $identificador . '_INACTIVO',
        'email' =>
            Str::lower($identificador)
            . '_inactivo@example.invalid',
        'password' => Hash::make(Str::random(40)),
        'activo' => false,
    ]);

    verificar(
        $usuarioInactivo->save(),
        'Usuario temporal inactivo creado'
    );

    /*
    |--------------------------------------------------------------------------
    | Digitalizacion OCR simulada
    |--------------------------------------------------------------------------
    */

    $version = (string) Str::uuid();

    $anio = 2000;

    $revision = [
        'schema_version' => 1,
        'version' => $version,

        'fields' => [
            'codigo_modular' =>
                $institucion->codigo_modular,
            'institucion_educativa' =>
                $institucion->nombre,
            'nivel' => $nivel->nombre,
            'grado' => $grado->nombre,
            'ciclo' => null,
            'modalidad' => null,
            'numero_acta' => $identificador,
            'anio_academico' => $anio,
            'seccion' => 'P',
            'fecha_acta' => '2000-12-20',
        ],

        'students' => [
            [
                'dni' => $dni,
                'apellido_paterno' => 'PRUEBA',
                'apellido_materno' => 'SIGLAC',
                'nombres' => 'SEGURIDAD DOCUMENTAL',
                'nombre_completo' =>
                    'PRUEBA SIGLAC SEGURIDAD DOCUMENTAL',
                'codigo_estudiante' => null,
            ],
        ],

        'academic_periods' => [],

        'observaciones' =>
            'Prueba controlada de seguridad documental.',

        'updated_by' => (int) $usuario->id,

        'updated_at' => now()->toIso8601String(),
    ];

    $documento = new Digitalizacion();

    $documento->forceFill([
        'acta_id' => null,
        'tipo_documento' => 'acta_historica',
        'nombre_original' => $identificador . '.pdf',
        'nombre_archivo' => $identificador . '.pdf',
        'ruta_archivo' =>
            'pruebas_controladas/'
            . $identificador
            . '.pdf',
        'mime_type' => 'application/pdf',
        'tamanio_bytes' => 1,
        'numero_paginas' => 1,
        'hash_sha256' => hash('sha256', $identificador),
        'motor_ocr' => 'simulado',
        'estado_ocr' => 'procesado',
        'texto_ocr' => 'PRUEBA SIGLAC SEGURIDAD',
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

    $documentoId = (int) $documento->id;

    $estudianteId = (int) $estudiante->id;

    $justificacion =
        'Seleccion manual para pruebas controladas '
        . 'de seguridad documental SIGLAC.';

    $seleccion = [
        'institucion_educativa_id' =>
            (int) $institucion->id,
        'nivel_id' => (int) $nivel->id,
        'grado_id' => (int) $grado->id,
        'estudiante_id' => null,
        'ubicacion_id' => (int) $ubicacion->id,
        'tipo_acta_id' => (int) $tipoActa->id,
        'estudiantes' => [
            [
                'indice' => 0,
                'estudiante_id' => $estudianteId,
                'confirmado' => true,
                'justificacion' => $justificacion,
            ],
        ],
        'periodos_academicos' => [],
        'confirmado' => true,
        'justificacion' => $justificacion,
    ];

    $persistencia = app(
        OcrPersistenciaAcademicaService::class
    );

    $cierre = app(
        OcrCierreDocumentalService::class
    );

    /*
    |--------------------------------------------------------------------------
    | Pruebas anteriores al almacenamiento
    |--------------------------------------------------------------------------
    */

    encabezado('4. SEGURIDAD ANTES DEL ALMACENAMIENTO');

    esperarRechazo(
        '01_version_incorrecta',
        fn () => $persistencia->almacenar(
            $documento->fresh(),
            (string) Str::uuid(),
            $seleccion,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    $seleccionNoConfirmada = $seleccion;

    $seleccionNoConfirmada['confirmado'] = false;

    esperarRechazo(
        '02_seleccion_no_confirmada',
        fn () => $persistencia->almacenar(
            $documento->fresh(),
            $version,
            $seleccionNoConfirmada,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '03_cierre_sin_almacenamiento',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '04_almacenamiento_usuario_inactivo',
        fn () => $persistencia->almacenar(
            $documento->fresh(),
            $version,
            $seleccion,
            $usuarioInactivo
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '05_almacenamiento_sin_permisos',
        fn () => $persistencia->almacenar(
            $documento->fresh(),
            $version,
            $seleccion,
            $usuarioSinPermisos
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    /*
    |--------------------------------------------------------------------------
    | Almacenamiento autorizado
    |--------------------------------------------------------------------------
    */

    encabezado('5. ALMACENAMIENTO AUTORIZADO');

    $almacenado = $persistencia->almacenar(
        $documento->fresh(),
        $version,
        $seleccion,
        $usuario
    );

    verificar(
        ($almacenado['persistido'] ?? false) === true,
        'Almacenamiento autorizado correcto'
    );

    verificar(
        DB::transactionLevel() === 1,
        'Transaccion externa conservada'
    );

    $documento->refresh();

    $actaId = (int) $almacenado['acta_id'];

    $acta = Acta::findOrFail($actaId);

    /*
    |--------------------------------------------------------------------------
    | Pruebas posteriores al almacenamiento
    |--------------------------------------------------------------------------
    */

    encabezado('6. SEGURIDAD DESPUES DEL ALMACENAMIENTO');

    esperarRechazo(
        '06_almacenamiento_repetido',
        fn () => $persistencia->almacenar(
            $documento->fresh(),
            $version,
            $seleccion,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '07_cierre_version_incorrecta',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            (string) Str::uuid(),
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '08_cierre_usuario_inactivo',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuarioInactivo
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '09_cierre_sin_permisos',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuarioSinPermisos
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    /*
    |--------------------------------------------------------------------------
    | Estudiante temporal inactivo
    |--------------------------------------------------------------------------
    */

    $estudiante->refresh();

    $estudiante->activo = false;

    verificar(
        $estudiante->save(),
        'Estudiante temporal desactivado para prueba'
    );

    esperarRechazo(
        '10_cierre_estudiante_inactivo',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    $estudiante->activo = true;

    verificar(
        $estudiante->save(),
        'Estudiante temporal reactivado'
    );

    /*
    |--------------------------------------------------------------------------
    | Inconsistencia en acta temporal
    |--------------------------------------------------------------------------
    */

    $numeroActaOriginal = $acta->numero_acta;

    $acta->numero_acta = $identificador . '_X';

    verificar(
        $acta->save(),
        'Inconsistencia documental temporal generada'
    );

    esperarRechazo(
        '11_cierre_acta_inconsistente',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    $acta->numero_acta = $numeroActaOriginal;

    verificar(
        $acta->save(),
        'Informacion del acta temporal restaurada'
    );

    /*
    |--------------------------------------------------------------------------
    | Relacion acta-estudiante inactiva
    |--------------------------------------------------------------------------
    */

    $relacion = ActaEstudiante::query()
        ->where('acta_id', $actaId)
        ->where('estudiante_id', $estudianteId)
        ->firstOrFail();

    $relacion->activo = false;

    verificar(
        $relacion->save(),
        'Relacion temporal desactivada'
    );

    esperarRechazo(
        '12_cierre_relacion_inactiva',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    $relacion->activo = true;

    verificar(
        $relacion->save(),
        'Relacion temporal restaurada'
    );

    /*
    |--------------------------------------------------------------------------
    | Trazabilidad academica inconsistente
    |--------------------------------------------------------------------------
    */

    $documento->refresh();

    $datosOriginales = $documento->datos_extraidos;

    $datosAlterados = $datosOriginales;

    $datosAlterados['persistencia_academica']
        ['resultado']['total_estudiantes'] = 999;

    $documento->datos_extraidos = $datosAlterados;

    verificar(
        $documento->save(),
        'Trazabilidad temporal alterada'
    );

    esperarRechazo(
        '13_cierre_trazabilidad_inconsistente',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    $documento->refresh();

    $documento->datos_extraidos = $datosOriginales;

    verificar(
        $documento->save(),
        'Trazabilidad temporal restaurada'
    );

    /*
    |--------------------------------------------------------------------------
    | Cierre autorizado
    |--------------------------------------------------------------------------
    */

    encabezado('7. CIERRE DOCUMENTAL AUTORIZADO');

    $cerrado = $cierre->cerrar(
        $documento->fresh(),
        $version,
        $usuario,
        'Cierre autorizado de prueba de seguridad.'
    );

    verificar(
        ($cerrado['cierre_definitivo'] ?? false) === true,
        'Cierre definitivo correcto'
    );

    verificar(
        ($cerrado['integridad_verificada'] ?? false)
            === true,
        'Integridad academica verificada'
    );

    $documento->refresh();

    verificar(
        $documento->estado_revision === 'validado',
        'Documento en estado VALIDADO'
    );

    /*
    |--------------------------------------------------------------------------
    | Proteccion posterior al cierre
    |--------------------------------------------------------------------------
    */

    encabezado('8. PROTECCION DEL DOCUMENTO CERRADO');

    esperarRechazo(
        '14_almacenamiento_documento_cerrado',
        fn () => $persistencia->almacenar(
            $documento->fresh(),
            $version,
            $seleccion,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    esperarRechazo(
        '15_segundo_cierre_documental',
        fn () => $cierre->cerrar(
            $documento->fresh(),
            $version,
            $usuario
        ),
        $documentoId,
        $estudianteId,
        $resultados
    );

    verificar(
        DB::transactionLevel() === 1,
        'Transaccion externa conservada hasta el final'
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

    encabezado('9. REVERSION DE TRANSACCIONES');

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
| Verificar conservacion de registros
|--------------------------------------------------------------------------
*/

encabezado('10. INVENTARIO FINAL');

try {

    verificar(
        DB::transactionLevel() === 0,
        'Sin transacciones pendientes'
    );

    $inventarioFinal = inventario();

    print_r($inventarioFinal);

    verificar(
        $inventarioInicial === $inventarioFinal,
        'Inventario inicial y final identicos'
    );

    verificar(
        !Digitalizacion::query()
            ->where(
                'nombre_original',
                $identificador . '.pdf'
            )
            ->exists(),
        'Digitalizacion temporal eliminada por rollback'
    );

    verificar(
        !User::query()
            ->whereIn('name', [
                $identificador . '_SIN_PERMISOS',
                $identificador . '_INACTIVO',
            ])
            ->exists(),
        'Usuarios temporales revertidos'
    );

    if (isset($estudianteId)) {

        verificar(
            !Estudiante::query()
                ->whereKey($estudianteId)
                ->exists(),
            'Estudiante temporal revertido'
        );
    }

    if (isset($actaId)) {

        verificar(
            !Acta::query()
                ->whereKey($actaId)
                ->exists(),
            'Acta temporal revertida'
        );
    }

} catch (Throwable $excepcion) {

    $error = $excepcion;

    echo '[ERROR] '
        . $excepcion->getMessage()
        . PHP_EOL;
}

/*
|--------------------------------------------------------------------------
| Resultado final
|--------------------------------------------------------------------------
*/

encabezado('11. RESULTADO FINAL');

foreach ($resultados as $nombre => $resultado) {

    echo str_pad($nombre, 45)
        . ': '
        . ($resultado ? 'APROBADO' : 'FALLIDO')
        . PHP_EOL;
}

$totalAprobadas = count(
    array_filter($resultados)
);

echo PHP_EOL;

echo 'Pruebas de seguridad aprobadas: '
    . $totalAprobadas
    . ' de 15'
    . PHP_EOL;

if (
    $error !== null
    || $totalAprobadas !== 15
) {

    echo 'RESULTADO GENERAL: PRUEBAS NO SUPERADAS'
        . PHP_EOL;

    if ($error !== null) {

        echo 'CAUSA: '
            . $error->getMessage()
            . PHP_EOL;
    }

    exit(1);
}

echo 'RESULTADO GENERAL: TODAS LAS PRUEBAS SUPERADAS'
    . PHP_EOL;

echo 'OPERACIONES INCORRECTAS RECHAZADAS'
    . PHP_EOL;

echo 'REGISTROS TEMPORALES REVERTIDOS'
    . PHP_EOL;

echo 'OCR EXTERNO NO UTILIZADO'
    . PHP_EOL;

exit(0);