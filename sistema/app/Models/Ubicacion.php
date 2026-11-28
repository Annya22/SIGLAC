<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ubicacion extends Model
{
    use HasFactory;

    protected $table = 'ubicaciones';

    protected $fillable = [
        'ambiente',
        'estante',
        'caja',
        'descripcion',
        'activo',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ATRIBUTOS CALCULADOS
    |--------------------------------------------------------------------------
    */

    /**
     * Obtener la representación legible de la ubicación física.
     *
     * Este atributo se genera a partir de los campos existentes
     * en la tabla ubicaciones, sin crear una columna adicional.
     */
    protected function codigoUbicacion(): Attribute
    {
        return Attribute::make(

            get: function ($value, array $attributes): string {

                $componentes = [];

                $ambiente = trim(
                    (string) ($attributes['ambiente'] ?? '')
                );

                $estante = trim(
                    (string) ($attributes['estante'] ?? '')
                );

                $caja = trim(
                    (string) ($attributes['caja'] ?? '')
                );

                if ($ambiente !== '') {

                    $componentes[] = 'Ambiente: ' . $ambiente;

                }

                if ($estante !== '') {

                    $componentes[] = 'Estante: ' . $estante;

                }

                if ($caja !== '') {

                    $componentes[] = 'Caja: ' . $caja;

                }

                if (empty($componentes)) {

                    return 'Ubicación sin detalle registrado';

                }

                return implode(' | ', $componentes);

            }

        );
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function actas()
    {
        return $this->hasMany(
            Acta::class,
            'ubicacion_id'
        );
    }

    public function createdBy()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function updatedBy()
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }
}