<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcesamientoOcr extends Model
{
    use HasFactory;

    protected $table = 'procesamientos_ocr';

    /*
    |--------------------------------------------------------------------------
    | Estados del procesamiento
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_INICIANDO = 'iniciando';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADO_ERROR = 'error';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADOS_ACTIVOS = [

        self::ESTADO_PENDIENTE,

        self::ESTADO_INICIANDO,

        self::ESTADO_PROCESANDO,

    ];

    public const ESTADOS_FINALES = [

        self::ESTADO_COMPLETADO,

        self::ESTADO_ERROR,

        self::ESTADO_CANCELADO,

    ];

    /*
    |--------------------------------------------------------------------------
    | Campos asignables
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        'digitalizacion_id',

        'request_id',

        'proveedor',

        'estado',

        'bloqueo_activo',

        'operacion',

        'intentos',

        'consultas',

        'error',

        'limpieza_pendiente',

        'fecha_inicio',

        'fecha_ultima_consulta',

        'proxima_consulta',

        'fecha_fin',

        'created_by',

    ];

    /*
    |--------------------------------------------------------------------------
    | Valores iniciales
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'estado' => self::ESTADO_PENDIENTE,

        'bloqueo_activo' => true,

        'intentos' => 0,

        'consultas' => 0,

        'limpieza_pendiente' => false,

    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de tipos
    |--------------------------------------------------------------------------
    */

    protected $casts = [

        'bloqueo_activo' => 'boolean',

        'operacion' => 'array',

        'intentos' => 'integer',

        'consultas' => 'integer',

        'limpieza_pendiente' => 'boolean',

        'fecha_inicio' => 'datetime',

        'fecha_ultima_consulta' => 'datetime',

        'proxima_consulta' => 'datetime',

        'fecha_fin' => 'datetime',

    ];

    /*
    |--------------------------------------------------------------------------
    | Información interna del proveedor
    |--------------------------------------------------------------------------
    |
    | No se incluye automáticamente al convertir
    | el modelo en JSON o en un arreglo.
    |
    */

    protected $hidden = [

        'operacion',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Documento digitalizado asociado.
     */
    public function digitalizacion(): BelongsTo
    {
        return $this->belongsTo(
            Digitalizacion::class,
            'digitalizacion_id'
        );
    }

    /**
     * Usuario que solicitó el procesamiento.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Consultas reutilizables
    |--------------------------------------------------------------------------
    */

    /**
     * Procesamientos que permanecen activos.
     */
    public function scopeEnCurso(
        Builder $query
    ): Builder {

        return $query
            ->whereIn(
                'estado',
                self::ESTADOS_ACTIVOS
            )
            ->where('bloqueo_activo', true);
    }

    /**
     * Procesamientos finalizados.
     */
    public function scopeFinalizados(
        Builder $query
    ): Builder {

        return $query->whereIn(
            'estado',
            self::ESTADOS_FINALES
        );
    }

    /**
     * Procesamientos que requieren una consulta
     * al proveedor OCR.
     */
    public function scopePendientesDeConsulta(
        Builder $query
    ): Builder {

        return $query
            ->where(
                'estado',
                self::ESTADO_PROCESANDO
            )
            ->where('bloqueo_activo', true)
            ->whereNotNull('proxima_consulta')
            ->where(
                'proxima_consulta',
                '<=',
                now()
            );
    }

    /**
     * Procesamientos que requieren limpieza
     * de recursos externos.
     */
    public function scopePendientesDeLimpieza(
        Builder $query
    ): Builder {

        return $query
            ->where('limpieza_pendiente', true)
            ->whereIn(
                'estado',
                self::ESTADOS_FINALES
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de consulta de estado
    |--------------------------------------------------------------------------
    */

    /**
     * Determinar si la operación está activa.
     */
    public function estaEnCurso(): bool
    {
        return in_array(
            $this->estado,
            self::ESTADOS_ACTIVOS,
            true
        ) && $this->bloqueo_activo === true;
    }

    /**
     * Determinar si la operación finalizó.
     */
    public function estaFinalizado(): bool
    {
        return in_array(
            $this->estado,
            self::ESTADOS_FINALES,
            true
        );
    }

    /**
     * Determinar si el procesamiento fue exitoso.
     */
    public function fueExitoso(): bool
    {
        return $this->estado
            === self::ESTADO_COMPLETADO;
    }

    /**
     * Determinar si el procesamiento falló.
     */
    public function tieneError(): bool
    {
        return $this->estado
            === self::ESTADO_ERROR;
    }

    /**
     * Obtener la etiqueta visible del estado.
     */
    public function getEstadoLabelAttribute(): string
    {
        return match ($this->estado) {

            self::ESTADO_PENDIENTE =>
                'Pendiente',

            self::ESTADO_INICIANDO =>
                'Iniciando',

            self::ESTADO_PROCESANDO =>
                'Procesando',

            self::ESTADO_COMPLETADO =>
                'Completado',

            self::ESTADO_ERROR =>
                'Error de procesamiento',

            self::ESTADO_CANCELADO =>
                'Cancelado',

            default =>
                'Estado desconocido',

        };
    }
}