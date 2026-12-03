<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Certificado extends Model
{
    protected $table = 'certificados';

    protected $fillable = [
        'estudiante_id',
        'institucion_educativa_id',
        'nivel_id',
        'ubicacion_id',
        'digitalizacion_id',
        'numero_serie',
        'fecha_emision',
        'observaciones',
        'activo',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'activo' => 'boolean',
        ];
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function institucionEducativa(): BelongsTo
    {
        return $this->belongsTo(
            InstitucionEducativa::class,
            'institucion_educativa_id'
        );
    }

    public function nivel(): BelongsTo
    {
        return $this->belongsTo(Nivel::class);
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    public function digitalizacion(): BelongsTo
    {
        return $this->belongsTo(Digitalizacion::class);
    }

    public function periodos(): HasMany
    {
        return $this->hasMany(CertificadoPeriodo::class);
    }

    public function certificadoActas(): HasMany
    {
        return $this->hasMany(CertificadoActa::class);
    }

    public function actas(): BelongsToMany
    {
        return $this->belongsToMany(
            Acta::class,
            'certificado_actas',
            'certificado_id',
            'acta_id'
        )->withPivot([
            'id',
            'observaciones',
            'activo',
            'created_by',
            'updated_by',
        ])->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}