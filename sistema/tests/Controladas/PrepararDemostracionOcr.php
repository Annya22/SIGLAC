<?php

use App\Models\Digitalizacion;
use App\Models\ProcesamientoOcr;
use App\Models\InstitucionEducativa;
use App\Models\InstitucionNivel;
use App\Models\Nivel;
use App\Models\Grado;
use App\Models\Estudiante;
use App\Models\Ubicacion;
use App\Models\TipoActa;
use App\Models\Certificado;
use App\Models\Acta;
use App\Models\User;
use App\Services\Ocr\OcrConfirmacionAcademicaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

function verificarDemo(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }

    echo '[CORRECTO] ' . $mensaje . PHP_EOL;
}

try {

    echo PHP_EOL;
    echo '============================================' . PHP_EOL;
    echo 'SIGLAC - PREPARACION DE DEMOSTRACION OCR' . PHP_EOL;
    echo '============================================' . PHP_EOL;

    verificarDemo(
        app()->environment('local'),
        'Entorno local'
    );

    verificarDemo(
        DB::connection()->getDriverName() === 'mysql',
        'Conexion MySQL'
    );

    verificarDemo(
        DB::connection()->getDatabaseName() === 'siglac',
        'Base de datos SIGLAC'
    );

    verificarDemo(
        config('ocr.driver') === 'disabled',
        'OCR externo deshabilitado'
    );

    $tablas = [
        'digitalizaciones',
        'estudiantes',
    ];

    foreach ($tablas as $tabla) {

        $motor = DB::selectOne(
            'SELECT ENGINE AS motor
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?',
            [$tabla]
        );

        verificarDemo(
            $motor !== null
                && strtoupper((string) $motor->motor) === 'INNODB',
            'Tabla transaccional: ' . $tabla
        );
    }

    $resultado = DB::transaction(function () {

        $documento = Digitalizacion::query()
            ->whereKey(13)
            ->lockForUpdate()
            ->firstOrFail();

        verificarDemo(
            $documento->nombre_original
                === 'SIGLAC_PRUEBA_FICTICIA.pdf',
            'Documento ficticio identificado'
        );

        verificarDemo(
            $documento->tipo_documento === 'acta_historica',
            'Tipo documental compatible'
        );

        verificarDemo(
            (bool) $documento->activo,
            'Documento activo'
        );

        verificarDemo(
            $documento->estado_ocr === 'pendiente'
                && $documento->estado_revision === 'pendiente',
            'Documento pendiente de procesamiento y revision'
        );

        verificarDemo(
            $documento->acta_id === null,
            'Documento sin acta vinculada'
        );

        verificarDemo(
            $documento->datos_extraidos === null
                || $documento->datos_extraidos === [],
            'Documento sin resultados OCR anteriores'
        );

        verificarDemo(
            !Certificado::query()
                ->where('digitalizacion_id', $documento->id)
                ->exists(),
            'Documento sin certificado vinculado'
        );

        verificarDemo(
            !ProcesamientoOcr::query()
                ->where('digitalizacion_id', $documento->id)
                ->exists(),
            'Documento sin procesamientos OCR anteriores'
        );

        verificarDemo(
            Storage::disk('local')->exists(
                $documento->ruta_archivo
            ),
            'Archivo PDF original disponible'
        );

        $usuario = User::query()
            ->whereKey($documento->created_by)
            ->where('activo', true)
            ->firstOrFail();

        $permisos = [
            'digitalizaciones.ver',
            'digitalizaciones.revisar',
            'estudiantes.ver',
            'actas.ver',
            'actas.crear',
        ];

        foreach ($permisos as $permiso) {

            verificarDemo(
                $usuario->hasPermission($permiso),
                'Permiso disponible: ' . $permiso
            );
        }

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

            if (!$institucionCandidata || !$nivelCandidato) {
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

        verificarDemo(
            $institucion instanceof InstitucionEducativa,
            'Institucion educativa compatible'
        );

        verificarDemo(
            $nivel instanceof Nivel,
            'Nivel educativo compatible'
        );

        verificarDemo(
            $grado instanceof Grado,
            'Grado academico compatible'
        );

        $ubicacion = Ubicacion::query()
            ->where('activo', true)
            ->orderBy('id')
            ->first();

        verificarDemo(
            $ubicacion instanceof Ubicacion,
            'Ubicacion documental disponible'
        );

        $tiposActa = TipoActa::query()
            ->where('activo', true)
            ->get()
            ->filter(function ($tipo) {

                return Str::lower(
                    Str::ascii(trim($tipo->nombre))
                ) === 'acta historica';
            });

        verificarDemo(
            $tiposActa->count() === 1,
            'Tipo de acta historica identificado'
        );

        $tipoActa = $tiposActa->first();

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

        verificarDemo(
            $estudiante->save(),
            'Estudiante ficticio creado'
        );

        $referencia = 'DEMO-OCR-13-'
            . strtoupper(Str::random(8));

        verificarDemo(
            !Acta::query()
                ->where('numero_acta', $referencia)
                ->exists(),
            'Referencia documental exclusiva'
        );

        $identidad = [
            'dni' => $dni,
            'apellido_paterno' => 'PRUEBA',
            'apellido_materno' => 'SIGLAC',
            'nombres' => 'ESTUDIANTE FICTICIO',
            'nombre_completo' =>
                'PRUEBA SIGLAC ESTUDIANTE FICTICIO',
            'codigo_estudiante' => null,
        ];

        $campos = [
            'codigo_modular' => $institucion->codigo_modular,
            'institucion_educativa' => $institucion->nombre,
            'nivel' => $nivel->nombre,
            'ciclo' => null,
            'modalidad' => null,
            'numero_acta' => $referencia,
            'anio_academico' => 2000,
            'grado' => $grado->nombre,
            'seccion' => 'P',
            'fecha_acta' => '2000-12-20',
        ];

        $revision = [
            'schema_version' => 1,
            'version' => (string) Str::uuid(),
            'fields' => $campos,
            'students' => [$identidad],
            'academic_periods' => [],
            'observaciones' =>
                'Demostracion SIGLAC. Datos ficticios sin validez oficial.',
            'updated_by' => (int) $usuario->id,
            'updated_at' => now()->toIso8601String(),
        ];

        $documento->forceFill([
            'motor_ocr' => 'simulado',
            'estado_ocr' => 'procesado',
            'estado_revision' => 'en_revision',
            'texto_ocr' =>
                'DOCUMENTO FICTICIO PARA DEMOSTRACION SIGLAC',
            'confianza_ocr' => 100,
            'datos_extraidos' => [
                'normalizado' => [],
                'extraccion' => [],
                'revision' => $revision,
                'demostracion_controlada' => [
                    'schema_version' => 1,
                    'documento_id' => $documento->id,
                    'estudiante_id' => $estudiante->id,
                    'referencia' => $referencia,
                    'origen' => 'PrepararDemostracionOcr',
                    'fecha' => now()->toIso8601String(),
                ],
            ],
            'updated_by' => $usuario->id,
        ]);

        verificarDemo(
            $documento->save(),
            'Resultados OCR simulados registrados'
        );

        $preparacion = app(
            OcrConfirmacionAcademicaService::class
        )->preparar($documento->fresh());

        verificarDemo(
            is_array($preparacion)
                && ($preparacion['revision_version'] ?? null)
                    === $revision['version'],
            'Compatibilidad con confirmacion academica'
        );

        return [
            'digitalizacion_id' => $documento->id,
            'estudiante_id' => $estudiante->id,
            'referencia' => $referencia,
            'institucion_id' => $institucion->id,
            'institucion' => $institucion->nombre,
            'nivel_id' => $nivel->id,
            'nivel' => $nivel->nombre,
            'grado_id' => $grado->id,
            'grado' => $grado->nombre,
            'ubicacion_id' => $ubicacion->id,
            'ubicacion' => $ubicacion->nombre,
            'tipo_acta_id' => $tipoActa->id,
            'estado_ocr' => 'procesado',
            'estado_revision' => 'en_revision',
        ];

    }, 3);

    echo PHP_EOL;
    echo 'DATOS DE LA DEMOSTRACION' . PHP_EOL;

    echo json_encode(
        $resultado,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    ) . PHP_EOL;

    echo PHP_EOL;
    echo 'SIMULACION OCR COMPLETADA' . PHP_EOL;
    echo 'OCR EXTERNO NO UTILIZADO' . PHP_EOL;
    echo 'DOCUMENTO PDF ORIGINAL CONSERVADO' . PHP_EOL;
    echo 'REGISTROS DE PRUEBA PERSISTENTES' . PHP_EOL;

    exit(0);

} catch (Throwable $exception) {

    echo PHP_EOL;
    echo '[ERROR] ' . $exception->getMessage() . PHP_EOL;
    echo 'SIMULACION NO COMPLETADA' . PHP_EOL;

    exit(1);
}