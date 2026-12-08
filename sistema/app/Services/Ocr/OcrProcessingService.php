<?php

namespace App\Services\Ocr;

use App\Jobs\ConsultarProcesamientoOcr;
use App\Jobs\IniciarProcesamientoOcr;
use App\Models\Digitalizacion;
use App\Models\ProcesamientoOcr;
use App\Services\Ocr\Support\AcademicTableExtractor;
use App\Services\Ocr\Support\DocumentDataExtractor;
use App\Services\Ocr\Support\LocalTableReconstructor;
use App\Services\Ocr\Support\TextractResultNormalizer;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class OcrProcessingService
{
    private const INTERVALO_CONSULTA = 30;

    private const INTERVALO_ERROR = 60;

    private const MAX_CONSULTAS = 240;

    private const MAX_MINUTOS = 120;

    private const MAX_RESULTADO_BYTES = 8 * 1024 * 1024;

    public function __construct(
        private OcrService $ocr,
        private TextractResultNormalizer $normalizer,
        private DocumentDataExtractor $extractor,
        private AcademicTableExtractor $academicExtractor,
        private LocalTableReconstructor $tableReconstructor
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar una solicitud de procesamiento OCR
    |--------------------------------------------------------------------------
    */

    public function solicitar(
        Digitalizacion $digitalizacion,
        int $usuarioId
    ): ProcesamientoOcr {

        if (! $this->ocr->isEnabled()) {
            throw ValidationException::withMessages([
                'ocr' => 'El servicio OCR está deshabilitado. '
                    . 'Puede continuar con el registro manual.',
            ]);
        }

        $this->validarConfiguracionCola();

        return DB::transaction(function () use (
            $digitalizacion,
            $usuarioId
        ) {

            $documento = Digitalizacion::query()
                ->lockForUpdate()
                ->findOrFail($digitalizacion->id);

            if (! $documento->activo) {
                throw ValidationException::withMessages([
                    'ocr' => 'El documento está inactivo.',
                ]);
            }

            if (
                in_array(
                    $documento->estado_revision,
                    ['validado', 'en_revision'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'ocr' => 'El documento se encuentra validado '
                        . 'o en revisión y no puede reprocesarse.',
                ]);
            }

            if (
                ProcesamientoOcr::query()
                    ->where('digitalizacion_id', $documento->id)
                    ->where('bloqueo_activo', true)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'ocr' => 'El documento ya tiene un '
                        . 'procesamiento OCR activo.',
                ]);
            }

            if (
                ! Storage::disk('local')
                    ->exists($documento->ruta_archivo)
            ) {
                throw ValidationException::withMessages([
                    'ocr' => 'No se encuentra el archivo original.',
                ]);
            }

            $procesamiento = ProcesamientoOcr::create([
                'digitalizacion_id' => $documento->id,
                'request_id' => (string) Str::uuid(),
                'proveedor' => $this->ocr->driver(),
                'estado' => ProcesamientoOcr::ESTADO_PENDIENTE,
                'bloqueo_activo' => true,
                'created_by' => $usuarioId,
            ]);

            $documento->update([
                'motor_ocr' => $this->ocr->driver(),
                'estado_ocr' => 'procesando',
                'error_ocr' => null,
                'texto_ocr' => null,
                'datos_extraidos' => null,
                'confianza_ocr' => null,
                'numero_paginas' => null,
                'estado_revision' => 'pendiente',
                'revisado_por' => null,
                'fecha_revision' => null,
                'observacion_revision' => null,
                'updated_by' => $usuarioId,
            ]);

            /*
            | La cola y el procesamiento se registran
            | en la misma conexión de base de datos.
            */

            Bus::dispatch(
                (new IniciarProcesamientoOcr(
                    $procesamiento->id
                ))
                    ->onConnection('database')
                    ->onQueue('ocr')
                    ->beforeCommit()
            );

            return $procesamiento;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Iniciar reconocimiento documental
    |--------------------------------------------------------------------------
    */

    public function iniciar(int $procesamientoId): void
    {
        $operacion = null;

        $respuesta = null;

        try {

            $contexto = $this->conBloqueo(
                $procesamientoId,
                function (
                    ProcesamientoOcr $proceso,
                    Digitalizacion $documento
                ) {

                    if (! $proceso->estaEnCurso()) {
                        return null;
                    }

                    if (
                        $proceso->estado
                        === ProcesamientoOcr::ESTADO_INICIANDO
                    ) {
                        return ['interrumpido' => true];
                    }

                    if (
                        $proceso->estado
                        !== ProcesamientoOcr::ESTADO_PENDIENTE
                    ) {
                        return null;
                    }

                    $this->validarDocumento(
                        $proceso,
                        $documento
                    );

                    $proceso->update([
                        'estado' =>
                            ProcesamientoOcr::ESTADO_INICIANDO,

                        'intentos' => $proceso->intentos + 1,

                        'fecha_inicio' => now(),

                        'error' => null,
                    ]);

                    return [
                        'interrumpido' => false,

                        'ruta' => Storage::disk('local')
                            ->path($documento->ruta_archivo),

                        'mime' => $documento->mime_type,

                        'request_id' => $proceso->request_id,
                    ];
                }
            );

            if ($contexto === null) {
                return;
            }

            if ($contexto['interrumpido']) {

                $this->fallar(
                    $procesamientoId,
                    'El inicio anterior fue interrumpido. '
                    . 'Revise el procesamiento antes de repetirlo.'
                );

                return;
            }

            /*
            | El reconocimiento local o externo se realiza
            | fuera de las transacciones de MySQL.
            */

            $respuesta = $this->ocr->start(
                $contexto['ruta'],
                $contexto['mime'],
                $contexto['request_id']
            );

            $operacion = $respuesta['operation'] ?? null;

            $status = $respuesta['status'] ?? '';

            if ($status === 'completed') {

                $this->guardarResultado(
                    $procesamientoId,
                    $respuesta['result'] ?? [],
                    $operacion
                );

                return;
            }

            if (
                $status === 'processing'
                && is_array($operacion)
                && $operacion !== []
            ) {

                $this->registrarOperacion(
                    $procesamientoId,
                    $operacion
                );

                return;
            }

            $this->fallar(
                $procesamientoId,
                'El proveedor no pudo iniciar '
                . 'el reconocimiento documental.',
                $operacion,
                $status === 'failed'
            );

        } catch (Throwable $exception) {

            /*
            | No registrar mensajes externos completos:
            | podrían contener información sensible.
            */

            $this->fallar(
                $procesamientoId,
                ($respuesta['status'] ?? null) === 'completed'
                    ? 'El reconocimiento finalizó, pero no '
                        . 'se pudieron organizar o guardar sus resultados.'
                    : 'No se pudo completar el inicio del OCR. '
                        . 'Verifique la disponibilidad del servicio.',
                $operacion,
                in_array(
                    $respuesta['status'] ?? null,
                    ['completed', 'failed'],
                    true
                ),
                [
                    ProcesamientoOcr::ESTADO_PENDIENTE,
                    ProcesamientoOcr::ESTADO_INICIANDO,
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar operación asíncrona
    |--------------------------------------------------------------------------
    */

    private function registrarOperacion(
        int $procesamientoId,
        array $operacion
    ): void {

        $this->conBloqueo(
            $procesamientoId,
            function (
                ProcesamientoOcr $proceso,
                Digitalizacion $documento
            ) use ($operacion) {

                if (
                    $proceso->estado
                    !== ProcesamientoOcr::ESTADO_INICIANDO
                    || ! $proceso->estaEnCurso()
                ) {
                    return;
                }

                $this->validarConfiguracionCola();

                $proxima = now()->addSeconds(
                    self::INTERVALO_CONSULTA
                );

                $proceso->update([
                    'estado' =>
                        ProcesamientoOcr::ESTADO_PROCESANDO,

                    'operacion' => $operacion,

                    'proxima_consulta' => $proxima,

                    'limpieza_pendiente' => true,
                ]);

                Bus::dispatch(
                    (new ConsultarProcesamientoOcr(
                        $proceso->id
                    ))
                        ->onConnection('database')
                        ->onQueue('ocr')
                        ->delay($proxima)
                        ->beforeCommit()
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultar procesamiento asíncrono
    |--------------------------------------------------------------------------
    */

    public function consultar(
        int $procesamientoId
    ): ?int {

        $contexto = $this->conBloqueo(
            $procesamientoId,
            function (
                ProcesamientoOcr $proceso,
                Digitalizacion $documento
            ) {

                if (
                    ! $proceso->estaEnCurso()
                    || $proceso->estado
                        !== ProcesamientoOcr::ESTADO_PROCESANDO
                ) {
                    return null;
                }

                if (
                    ! $documento->activo
                    || ! $this->ocr->isEnabled()
                    || $proceso->proveedor !== $this->ocr->driver()
                ) {
                    return [
                        'error' => 'El documento o el proveedor '
                            . 'OCR ya no está disponible.',
                    ];
                }

                $inicio = $proceso->fecha_inicio
                    ?? $proceso->created_at;

                if (
                    $proceso->consultas >= self::MAX_CONSULTAS
                    || $inicio->copy()
                        ->addMinutes(self::MAX_MINUTOS)
                        ->isPast()
                ) {
                    return [
                        'error' => 'Se alcanzó el tiempo máximo '
                            . 'de seguimiento del procesamiento OCR.',
                    ];
                }

                if (
                    ! is_array($proceso->operacion)
                    || $proceso->operacion === []
                ) {
                    return [
                        'error' => 'No se encontraron los datos '
                            . 'de la operación externa.',
                    ];
                }

                if (
                    $proceso->proxima_consulta
                    && $proceso->proxima_consulta->isFuture()
                ) {
                    return [
                        'delay' => max(
                            1,
                            $proceso->proxima_consulta->timestamp
                                - now()->timestamp
                        ),
                    ];
                }

                $proceso->update([
                    'consultas' => $proceso->consultas + 1,

                    'fecha_ultima_consulta' => now(),
                ]);

                return [
                    'operacion' => $proceso->operacion,
                ];
            }
        );

        if ($contexto === null) {
            return null;
        }

        if (isset($contexto['error'])) {

            $this->fallar(
                $procesamientoId,
                $contexto['error']
            );

            return null;
        }

        if (isset($contexto['delay'])) {
            return $contexto['delay'];
        }

        $operacion = $contexto['operacion'];

        try {

            $respuesta = $this->ocr->poll($operacion);

        } catch (Throwable $exception) {

            return $this->reprogramarConsulta(
                $procesamientoId,
                self::INTERVALO_ERROR,
                'No se pudo consultar temporalmente '
                . 'el proveedor OCR.'
            );
        }

        $status = $respuesta['status'] ?? '';

        if ($status === 'processing') {

            return $this->reprogramarConsulta(
                $procesamientoId,
                self::INTERVALO_CONSULTA
            );
        }

        if ($status === 'completed') {

            try {

                $this->guardarResultado(
                    $procesamientoId,
                    $respuesta['result'] ?? [],
                    $operacion
                );

            } catch (Throwable $exception) {

                $this->fallar(
                    $procesamientoId,
                    'El reconocimiento finalizó, pero no '
                    . 'se pudieron organizar o guardar sus resultados.',
                    $operacion,
                    true
                );
            }

            return null;
        }

        $this->fallar(
            $procesamientoId,
            'El proveedor devolvió un procesamiento '
            . 'fallido, parcial o no reconocido.',
            $operacion,
            $status === 'failed'
        );

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Programar la siguiente consulta
    |--------------------------------------------------------------------------
    */

    private function reprogramarConsulta(
        int $procesamientoId,
        int $segundos,
        ?string $error = null
    ): ?int {

        return $this->conBloqueo(
            $procesamientoId,
            function (
                ProcesamientoOcr $proceso,
                Digitalizacion $documento
            ) use ($segundos, $error) {

                if (
                    ! $proceso->estaEnCurso()
                    || $proceso->estado
                        !== ProcesamientoOcr::ESTADO_PROCESANDO
                ) {
                    return null;
                }

                $proceso->update([
                    'proxima_consulta' =>
                        now()->addSeconds($segundos),

                    'error' => $error,
                ]);

                return $segundos;
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Normalizar y almacenar resultados del OCR
    |--------------------------------------------------------------------------
    */

    private function guardarResultado(
        int $procesamientoId,
        array $resultado,
        ?array $operacion
    ): void {

        $proceso = ProcesamientoOcr::query()
            ->with('digitalizacion')
            ->findOrFail($procesamientoId);

        if (! $proceso->estaEnCurso()) {
            return;
        }

        if (
            ! in_array(
                $proceso->proveedor,
                ['textract', 'tesseract'],
                true
            )
        ) {
            throw new RuntimeException(
                'No existe un normalizador para este proveedor.'
            );
        }

        /*
        | Etapa 1: normalización de bloques.
        */

        $normalizado = $this->normalizer->normalize(
            $resultado
        );

        /*
        | Verificar que el resultado corresponda
        | al proveedor registrado en el procesamiento.
        */

        if (
            ($normalizado['provider'] ?? null)
            !== $proceso->proveedor
        ) {
            throw new RuntimeException(
                'El proveedor del resultado OCR no coincide '
                . 'con el proveedor registrado.'
            );
        }

        /*
        | Etapa 1.1: reconstrucción local de tablas.
        |
        | Solo se aplica a resultados de Tesseract.
        | Las tablas reconstruidas requieren revisión humana.
        | Los resultados de Amazon Textract se conservan
        | sin modificaciones.
        */

        if ($proceso->proveedor === 'tesseract') {

            $normalizado = $this->tableReconstructor->reconstruct(
                $normalizado
            );
        }

        /*
        | Etapa 2: extracción de campos documentales.
        */

        $extraccion = $this->extractor->extract(
            $normalizado,
            $proceso->digitalizacion->tipo_documento
        );

        /*
        | Etapa 3: interpretación de tablas académicas.
        |
        | Se interpretan las tablas originales de Textract
        | o las reconstruidas mediante geometría local.
        |
        | Si no existen tablas suficientemente claras,
        | se conserva la extracción documental y se solicita
        | la revisión manual correspondiente.
        */

        $extraccion = $this->academicExtractor->enrich(
            $normalizado,
            $extraccion
        );

        $texto = $normalizado['text'] ?? '';

        /*
        | El texto completo se conserva en texto_ocr.
        | Evitamos almacenarlo nuevamente dentro del JSON.
        */

        unset($normalizado['text']);

        $datos = [
            'schema_version' => 1,

            'proveedor' => $proceso->proveedor,

            'procesamiento_id' => $proceso->id,

            'normalizado' => $normalizado,

            'extraccion' => $extraccion,
        ];

        $json = json_encode(
            $datos,
            JSON_THROW_ON_ERROR
            | JSON_UNESCAPED_UNICODE
        );

        if (
            strlen($json) + strlen($texto)
            > self::MAX_RESULTADO_BYTES
        ) {
            throw new RuntimeException(
                'Los resultados superan el tamaño '
                . 'máximo admitido por SIGLAC.'
            );
        }

        /*
        | Etapa 4: persistencia mediante transacción.
        */

        $guardado = $this->conBloqueo(
            $procesamientoId,
            function (
                ProcesamientoOcr $actual,
                Digitalizacion $documento
            ) use (
                $datos,
                $texto,
                $normalizado,
                $operacion
            ) {

                if (! $actual->estaEnCurso()) {
                    return false;
                }

                $this->validarDocumento(
                    $actual,
                    $documento
                );

                if (
                    ($normalizado['provider'] ?? null)
                    !== $actual->proveedor
                ) {
                    throw new RuntimeException(
                        'El proveedor OCR cambió durante '
                        . 'el procesamiento documental.'
                    );
                }

                $documento->update([
                    'motor_ocr' => $actual->proveedor,

                    'estado_ocr' => 'procesado',

                    'texto_ocr' => $texto,

                    'datos_extraidos' => $datos,

                    'confianza_ocr' =>
                        $normalizado['confidence'] ?? null,

                    'numero_paginas' =>
                        $normalizado['page_count'] ?? null,

                    'error_ocr' => null,

                    'estado_revision' => 'pendiente',

                    'revisado_por' => null,

                    'fecha_revision' => null,

                    'observacion_revision' => null,

                    'updated_by' => $actual->created_by,
                ]);

                $actual->update([
                    'estado' =>
                        ProcesamientoOcr::ESTADO_COMPLETADO,

                    'bloqueo_activo' => null,

                    'operacion' => $operacion,

                    'error' => null,

                    'proxima_consulta' => null,

                    'fecha_fin' => now(),

                    'limpieza_pendiente' =>
                        ! empty($operacion),
                ]);

                return true;
            }
        );

        /*
        | Los archivos externos solo se eliminan
        | después de confirmar la persistencia.
        |
        | Tesseract elimina sus archivos temporales
        | al finalizar el reconocimiento local.
        */

        if ($guardado === true) {
            $this->limpiarConfirmado($procesamientoId);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar errores definitivos
    |--------------------------------------------------------------------------
    */

    public function fallar(
        int $procesamientoId,
        string $mensaje,
        ?array $operacion = null,
        bool $proveedorFinalizado = false,
        ?array $estadosPermitidos = null
    ): void {

        $finalizado = $this->conBloqueo(
            $procesamientoId,
            function (
                ProcesamientoOcr $proceso,
                Digitalizacion $documento
            ) use (
                $mensaje,
                $operacion,
                $estadosPermitidos
            ) {

                if (! $proceso->estaEnCurso()) {
                    return false;
                }

                if (
                    $estadosPermitidos !== null
                    && ! in_array(
                        $proceso->estado,
                        $estadosPermitidos,
                        true
                    )
                ) {
                    return false;
                }

                $referencia = $operacion
                    ?? $proceso->operacion;

                $proceso->update([
                    'estado' => ProcesamientoOcr::ESTADO_ERROR,

                    'bloqueo_activo' => null,

                    'operacion' => $referencia,

                    'error' => $mensaje,

                    'fecha_fin' => now(),

                    'proxima_consulta' => null,

                    'limpieza_pendiente' =>
                        ! empty($referencia),
                ]);

                if (
                    $documento->estado_revision !== 'validado'
                ) {
                    $documento->update([
                        'estado_ocr' => 'error',
                        'error_ocr' => $mensaje,
                        'updated_by' => $proceso->created_by,
                    ]);
                }

                return true;
            }
        );

        if (
            $finalizado === true
            && $proveedorFinalizado
        ) {
            $this->limpiarConfirmado($procesamientoId);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Limpieza de recursos temporales
    |--------------------------------------------------------------------------
    */

    private function limpiarConfirmado(
        int $procesamientoId
    ): void {

        try {

            $proceso = ProcesamientoOcr::find(
                $procesamientoId
            );

            if (
                $proceso === null
                || ! $proceso->estaFinalizado()
                || ! $proceso->limpieza_pendiente
                || empty($proceso->operacion)
            ) {
                return;
            }

            if (
                ! $this->ocr->isEnabled()
                || $proceso->proveedor !== $this->ocr->driver()
            ) {
                return;
            }

            if (
                $proceso->proveedor === 'textract'
                && ! config(
                    'ocr.textract.delete_after_processing',
                    true
                )
            ) {
                return;
            }

            $this->ocr->cleanup(
                $proceso->operacion
            );

            $proceso->update([
                'limpieza_pendiente' => false,
            ]);

        } catch (Throwable $exception) {

            /*
            | La limpieza continuará pendiente.
            | No se invalidan los resultados ya guardados.
            */
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validaciones
    |--------------------------------------------------------------------------
    */

    private function validarDocumento(
        ProcesamientoOcr $proceso,
        Digitalizacion $documento
    ): void {

        if (
            ! $this->ocr->isEnabled()
            || $proceso->proveedor !== $this->ocr->driver()
        ) {
            throw new RuntimeException(
                'El proveedor OCR no está disponible.'
            );
        }

        if (! $documento->activo) {
            throw new RuntimeException(
                'El documento se encuentra inactivo.'
            );
        }

        if (
            in_array(
                $documento->estado_revision,
                ['validado', 'en_revision'],
                true
            )
        ) {
            throw new RuntimeException(
                'El documento está protegido por su estado de revisión.'
            );
        }
    }

    private function validarConfiguracionCola(): void
    {
        $conexionCola = config(
            'queue.connections.database.connection'
        ) ?: config('database.default');

        if (
            config('queue.default') !== 'database'
            || config('queue.connections.database.driver')
                !== 'database'
            || $conexionCola !== DB::connection()->getName()
            || (int) config(
                'queue.connections.database.retry_after'
            ) < 3900
            || config('cache.default') !== 'database'
        ) {
            throw new RuntimeException(
                'La configuración de colas o caché '
                . 'no cumple los requisitos del OCR.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Bloqueo transaccional de registros
    |--------------------------------------------------------------------------
    */

    private function conBloqueo(
        int $procesamientoId,
        callable $callback
    ): mixed {

        $referencia = ProcesamientoOcr::query()
            ->find($procesamientoId);

        if ($referencia === null) {
            return null;
        }

        return DB::transaction(function () use (
            $referencia,
            $procesamientoId,
            $callback
        ) {

            /*
            | Se mantiene el mismo orden de bloqueo:
            | primero el documento y después el procesamiento.
            */

            $documento = Digitalizacion::query()
                ->lockForUpdate()
                ->findOrFail(
                    $referencia->digitalizacion_id
                );

            $proceso = ProcesamientoOcr::query()
                ->lockForUpdate()
                ->findOrFail($procesamientoId);

            return $callback(
                $proceso,
                $documento
            );

        }, 3);
    }
}