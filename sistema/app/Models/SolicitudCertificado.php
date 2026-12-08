<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudCertificado extends Model
{
    protected $table = 'solicitud_certificados';

    protected $fillable = [
        'solicitud_id',
        'certificado_id',
        'observaciones',
        'activo',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Solicitud administrativa
    |--------------------------------------------------------------------------
    */

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(
            Solicitud::class,
            'solicitud_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Certificado histórico
    |--------------------------------------------------------------------------
    */

    public function certificado(): BelongsTo
    {
        return $this->belongsTo(
            Certificado::class,
            'certificado_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Usuario que registró el vínculo
    |--------------------------------------------------------------------------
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
    | Usuario que actualizó el vínculo
    |--------------------------------------------------------------------------
    */

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Vínculos activos
    |--------------------------------------------------------------------------
    */

    public function scopeActivos($query)
    {
        return $query->where(
            'solicitud_certificados.activo',
            true
        );
    }
}